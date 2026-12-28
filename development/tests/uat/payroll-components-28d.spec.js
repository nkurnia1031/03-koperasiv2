'use strict';

const { createHash } = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('../browser/helpers/page-health');
const {
  loadPayrollUatFixture,
  maskPayrollUatAmounts,
  maskPayrollUatValue,
  readPayrollUatJson
} = require('./payroll-uat-fixture');

const developmentRoot = path.resolve(__dirname, '../..');
const authRoot = path.resolve(__dirname, '../browser/.auth');

const payrollUatFixture = loadPayrollUatFixture();
const periodId = Number(payrollUatFixture.period_id || 0);
const employeeId = Number(payrollUatFixture.employee_id || 0);
const historyPeriodId = Number(payrollUatFixture.PAYROLL_UAT_HISTORY_PERIOD_ID || 0);
const bonusComponentId = Number(payrollUatFixture.PAYROLL_UAT_28D_COMPONENT_ID || 0);
const lateOvertimeId = Number(payrollUatFixture.PAYROLL_UAT_28D_LATE_OVERTIME_ID || 0);

const ADJUSTMENT_AMOUNT = '250000.00';
const ADJUSTMENT_REASON = 'Bonus satu periode uji UAT 28D';
const ADJUSTMENT_DESCRIPTION = 'Bonus proyek sintetis 28D';
const ADJUSTMENT_EVIDENCE = 'DOC-UAT-28D-001';

if (process.env.GITHUB_ACTIONS === 'true') {
  maskPayrollUatValue(ADJUSTMENT_AMOUNT);
}

test.describe('Payroll component checklist 28D @28d', () => {
  test.describe.configure({ mode: 'serial' });

  function authState(role) {
    const defaults = {
      admin: 'tests/browser/.auth/payroll-28d-admin.json',
      bendahara: 'tests/browser/.auth/payroll-28d-bendahara.json',
      denied: 'tests/browser/.auth/payroll-28d-employee-denied.json'
    };
    const environmentNames = {
      admin: 'PAYROLL_UAT_ADMIN_AUTH_FILE',
      bendahara: 'PAYROLL_UAT_BENDAHARA_AUTH_FILE',
      denied: 'PAYROLL_UAT_DENIED_AUTH_FILE'
    };
    const configured = process.env[environmentNames[role]] || defaults[role];
    const resolved = path.resolve(developmentRoot, configured);
    const relativeToAuthRoot = path.relative(authRoot, resolved);

    if (
      relativeToAuthRoot === '' ||
      relativeToAuthRoot === '..' ||
      relativeToAuthRoot.startsWith(`..${path.sep}`) ||
      path.isAbsolute(relativeToAuthRoot)
    ) {
      throw new Error(`${environmentNames[role]} must point to a local session file under tests/browser/.auth.`);
    }
    return resolved;
  }

  function assertPreconditions() {
    const missing = [];
    if (process.env.GITHUB_ACTIONS !== 'true' || process.env.PAYROLL_UAT_CI !== '1') {
      missing.push('the dedicated GitHub Actions payroll UAT job');
    }
    if (process.env.PAYROLL_UAT_AUTH_SCOPE !== '28d') missing.push('PAYROLL_UAT_AUTH_SCOPE=28d');
    if (process.env.PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA !== 'KJPPT_28B_DISPOSABLE_ONLY') {
      missing.push('the confirmed 28B-derived disposable schema');
    }
    if (!/^kjppt_28b_uat_ci_\d{1,16}_\d{1,3}$/.test(process.env.PAYROLL_UAT_TARGET_SCHEMA || '')
      || process.env.DB_NAME !== process.env.PAYROLL_UAT_TARGET_SCHEMA) {
      missing.push('the isolated Actions database target');
    }
    for (const [name, value] of [
      ['PAYROLL_UAT_PERIOD_ID', periodId],
      ['PAYROLL_UAT_EMPLOYEE_ID', employeeId],
      ['PAYROLL_UAT_HISTORY_PERIOD_ID', historyPeriodId],
      ['PAYROLL_UAT_28D_COMPONENT_ID', bonusComponentId],
      ['PAYROLL_UAT_28D_LATE_OVERTIME_ID', lateOvertimeId]
    ]) {
      if (!Number.isSafeInteger(value) || value < 1) missing.push(name);
    }
    for (const role of ['admin', 'bendahara', 'denied']) {
      const statePath = authState(role);
      if (!fs.existsSync(statePath)) missing.push(`${role} session state under tests/browser/.auth`);
    }
    if (missing.length > 0) {
      throw new Error(`BLOCKED: prepare the isolated 28D UAT prerequisites: ${missing.join(', ')}.`);
    }
  }

  test.beforeAll(() => {
    assertPreconditions();
  });

  async function openRolePage(browser, baseURL, testInfo, role) {
    const viewport = testInfo.project.use.viewport || { width: 1440, height: 900 };
    const context = await browser.newContext({
      baseURL,
      storageState: authState(role),
      viewport,
      locale: 'id-ID',
      timezoneId: 'Asia/Jakarta'
    });
    return { context, page: await context.newPage() };
  }

  async function readReview(context, baseURL) {
    const response = await context.request.get(
      new URL(`HRD-Payroll-Review-Api?period_id=${periodId}`, baseURL).toString(),
      { headers: { Accept: 'application/json' } }
    );
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
    const payload = await readPayrollUatJson(response);
    expect(payload.status).toBe(true);
    return payload.data;
  }

  function rowForEmployee(review) {
    const row = (review.rows || []).find(item => Number(item.payroll?.employee_id) === employeeId);
    expect(row, 'The synthetic employee must have one payroll review row.').toBeTruthy();
    return row;
  }

  async function openReview(browser, baseURL, testInfo, role) {
    const opened = await openRolePage(browser, baseURL, testInfo, role);
    const response = await opened.page.goto(`HRD-Payroll-Review?period_id=${periodId}`, { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(opened.page, response, /\/HRD-Payroll-Review(?:$|[?#])/);
    expect(response.request().method()).toBe('GET');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/text\/html/i);
    return opened;
  }

  async function csrfToken(page) {
    return page.evaluate(() => {
      const hidden = document.querySelector('#adjustmentForm input[name="_hrd_csrf"]');
      if (hidden && hidden.value) return hidden.value;
      const script = Array.from(document.scripts).map(item => item.textContent || '').join('\n');
      const match = script.match(/\bconst\s+csrf\s*=\s*("(?:\\.|[^"\\])*")/);
      return match ? JSON.parse(match[1]) : '';
    });
  }

  async function recalculate(page, expectedStatus) {
    const button = page.locator('#recalculatePayroll');
    await expect(button).toBeVisible();
    page.once('dialog', dialog => dialog.accept());
    const responsePromise = page.waitForResponse(response =>
      response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Recalculate')
    );
    await button.click();
    const response = await responsePromise;
    expect(response.request().method()).toBe('POST');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
    const payload = await readPayrollUatJson(response);
    expect(payload.status).toBe(true);
    expect(payload.data.status).toBe(expectedStatus);
    await expect(page.locator('#reviewMessage')).toContainText(expectedStatus === 'complete' ? /revisi payroll baru/i : /revisi incomplete/i);
    return payload.data;
  }

  async function expectHistoricalSlipUnchanged(browser, baseURL, testInfo, originalHashPrefix) {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'admin');
    try {
      const response = await page.goto(`HRD-Payroll-Slip?period_id=${historyPeriodId}`, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, /\/HRD-Payroll-Slip(?:$|[?#])/);
      expect(response.request().method()).toBe('GET');
      expect(response.status()).toBe(200);
      expect(response.headers()['content-type'] || '').toMatch(/text\/html/i);
      const displayedSlipText = await page.locator('.payroll-slip-page').innerText();
      expect(displayedSlipText.includes(originalHashPrefix)).toBe(true);
      return createHash('sha256').update(displayedSlipText).digest('hex');
    } finally {
      await context.close();
    }
  }

  test('Bendahara records one-period adjustment, rejects stale revision, allocates late overtime once, and recalculates immutably', async ({ browser, baseURL }, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chrome', 'Payroll mutations run once against the disposable draft schema.');

    const historyHashPrefix = String(payrollUatFixture.PAYROLL_UAT_28C_HISTORY_SLIP_HASH || '').slice(0, 16);
    const historyBefore = await expectHistoricalSlipUnchanged(browser, baseURL, testInfo, historyHashPrefix);

    const bendahara = await openReview(browser, baseURL, testInfo, 'bendahara');
    const runtimeErrors = monitorRuntimeErrors(bendahara.page);

    try {
      const initialReview = await readReview(bendahara.context, baseURL);
      const initialRow = rowForEmployee(initialReview);
      const initialGross = Number(initialRow.payroll.gross);
      const initialNet = Number(initialRow.payroll.net);
      const initialInputHash = String(initialRow.payroll.input_hash || '');
      maskPayrollUatAmounts({ gross: initialGross, net: initialNet });

      const csrf = await csrfToken(bendahara.page);
      expect(csrf).toBeTruthy();

      const initialRevision = Number(await bendahara.page.locator('#recalculatePayroll').getAttribute('data-expected-revision'));
      expect(initialRevision).toBeGreaterThan(0);

      // 1. Open one-period adjustment modal and submit named catalog bonus adjustment.
      const openModalButton = bendahara.page.locator('button[data-target="#adjustmentModal"]');
      await expect(openModalButton).toBeVisible();
      await openModalButton.click();
      await expect(bendahara.page.locator('#adjustmentModal')).toBeVisible();

      await bendahara.page.locator('#adjustmentForm [name="employee_id"]').selectOption(String(employeeId));
      await bendahara.page.locator('#adjustmentType').selectOption('bonus');
      await bendahara.page.locator('#adjustmentComponent').selectOption(String(bonusComponentId));
      await bendahara.page.locator('#adjustmentTreatment').selectOption('employee_earning');
      await bendahara.page.locator('#adjustmentAmount').fill(ADJUSTMENT_AMOUNT);
      await bendahara.page.locator('#adjustmentDirection').selectOption('earning');
      await bendahara.page.locator('#adjustmentDescription').fill(ADJUSTMENT_DESCRIPTION);
      await bendahara.page.locator('#adjustmentEvidence').fill(ADJUSTMENT_EVIDENCE);
      await bendahara.page.locator('#adjustmentReason').fill(ADJUSTMENT_REASON);

      const createResponsePromise = bendahara.page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Adjustment-Create')
      );
      await bendahara.page.locator('#adjustmentForm button[type="submit"]').click();
      const createResponse = await createResponsePromise;
      expect(createResponse.request().method()).toBe('POST');
      expect(createResponse.status()).toBe(200);
      expect(createResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const createPayload = await readPayrollUatJson(createResponse);
      expect(createPayload.status).toBe(true);
      await expect(bendahara.page.locator('#reviewMessage')).toContainText(/tersimpan|penyesuaian/i);

      // 2. Verify saved adjustment did NOT alter the active payroll snapshot before explicit recalculation.
      const beforeRecalcReview = await readReview(bendahara.context, baseURL);
      const beforeRecalcRow = rowForEmployee(beforeRecalcReview);
      expect(Number(beforeRecalcRow.payroll.gross)).toBe(initialGross);
      expect(Number(beforeRecalcRow.payroll.net)).toBe(initialNet);
      expect(String(beforeRecalcRow.payroll.input_hash || '')).toBe(initialInputHash);
      const savedAdjustment = (beforeRecalcRow.adjustments || []).find(item =>
        String(item.component_code || '') === 'uat_28d_bonus_one_off'
      );
      expect(savedAdjustment).toBeTruthy();
      expect(savedAdjustment.status).toBe('accepted');
      expect(Number(savedAdjustment.amount)).toBe(250000);
      expect(savedAdjustment.reason).toBe(ADJUSTMENT_REASON);
      expect(savedAdjustment.description).toBe(ADJUSTMENT_DESCRIPTION);

      // 3. Stale expected_revision must be rejected without writing a new revision.
      const staleResponse = await bendahara.context.request.post(
        new URL('HRD-Payroll-Recalculate', baseURL).toString(),
        {
          form: {
            _hrd_csrf: csrf,
            period_id: String(periodId),
            expected_revision: String(initialRevision - 1)
          },
          headers: { Accept: 'application/json' }
        }
      );
      expect(staleResponse.status()).toBe(409);
      expect(staleResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const stalePayload = await readPayrollUatJson(staleResponse);
      expect(stalePayload.status).not.toBe(true);
      const afterStaleReview = await readReview(bendahara.context, baseURL);
      expect(String(rowForEmployee(afterStaleReview).payroll.input_hash || '')).toBe(initialInputHash);

      // 4. Select late-approved overtime source and explicitly recalculate to create revision N+1.
      await expect(bendahara.page.locator('#adjustmentModal')).toBeHidden();
      const lateCheckbox = bendahara.page.locator(`#lateOvertime${lateOvertimeId}`);
      const lateLabel = bendahara.page.locator(`label[for="lateOvertime${lateOvertimeId}"]`);
      await expect(lateCheckbox).toBeAttached();
      await expect(lateCheckbox).not.toBeDisabled();
      await expect(lateLabel).toBeVisible();
      await lateLabel.click();
      await expect(lateCheckbox).toBeChecked();

      const secondRun = await recalculate(bendahara.page, 'complete');
      expect(secondRun.revision).toBe(initialRevision + 1);
      expect(secondRun.blockers).toEqual([]);

      // 5. Verify new revision contains the adjustment + late overtime + automated PPh21 TER.
      const afterRecalcReview = await readReview(bendahara.context, baseURL);
      const afterRecalcRow = rowForEmployee(afterRecalcReview);
      expect(String(afterRecalcRow.payroll.input_hash || '')).not.toBe(initialInputHash);

      const adjustmentDetail = (afterRecalcRow.preview.adjusted.details || []).find(detail =>
        String(detail.metadata?.component_code || '') === 'uat_28d_bonus_one_off'
      );
      expect(adjustmentDetail).toBeTruthy();
      expect(Number(adjustmentDetail.amount)).toBe(250000);
      expect(adjustmentDetail.metadata?.adjustment_reason).toBe(ADJUSTMENT_REASON);
      expect(adjustmentDetail.metadata?.adjustment_description).toBe(ADJUSTMENT_DESCRIPTION);

      const adjustmentTrace = (afterRecalcRow.preview.adjusted.formula_trace || []).find(trace =>
        String(trace.component_code || '') === 'uat_28d_bonus_one_off'
      );
      expect(adjustmentTrace).toBeTruthy();
      expect(Number(adjustmentTrace.amount)).toBe(250000);

      const overtimeSource = afterRecalcRow.input.quantity_sources?.approved_overtime_hours_previous_month;
      expect(overtimeSource?.status).toBe('valid');
      expect(Number(overtimeSource?.quantity)).toBe(3); // 1h baseline + 2h late overtime
      expect((overtimeSource?.source_ids || []).map(Number)).toContain(lateOvertimeId);

      const terTrace = (afterRecalcRow.preview.adjusted.formula_trace || []).find(trace =>
        trace.component_code === 'pph21_ter'
      );
      expect(terTrace).toBeTruthy();
      expect(terTrace.source_status).toBe('calculated');

      // 6. Refresh persistence & verify late overtime is now locked/allocated and not double-counted on another recalc.
      const refreshedResponse = await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(bendahara.page, refreshedResponse, /\/HRD-Payroll-Review(?:$|[?#])/);
      expect(refreshedResponse.status()).toBe(200);
      await expect(bendahara.page.locator('#payrollReviewRows')).toContainText(ADJUSTMENT_REASON);
      await expect(bendahara.page.locator('#payrollReviewRows')).toContainText(ADJUSTMENT_DESCRIPTION);
      await expect(bendahara.page.locator('#recalculatePayroll')).toHaveAttribute('data-expected-revision', String(initialRevision + 1));

      const lockedCheckbox = bendahara.page.locator(`#lateOvertime${lateOvertimeId}`);
      await expect(lockedCheckbox).toBeChecked();
      await expect(lockedCheckbox).toBeDisabled();

      const thirdRun = await recalculate(bendahara.page, 'complete');
      expect(thirdRun.revision).toBe(initialRevision + 2);
      const afterThirdReview = await readReview(bendahara.context, baseURL);
      const thirdOvertime = rowForEmployee(afterThirdReview).input.quantity_sources?.approved_overtime_hours_previous_month;
      expect(Number(thirdOvertime?.quantity)).toBe(3); // Still 3h — NOT double-allocated!
      expect(['draft', 'review']).toContain(afterThirdReview.period.status);
      expect(rowForEmployee(afterThirdReview).payroll.status).toBe('draft');

      // 7. Confirm finalization remains disabled and historical slip stayed unchanged.
      const { page: payrollPage, context: adminContext } = await openRolePage(browser, baseURL, testInfo, 'admin');
      try {
        const response = await payrollPage.goto('HRD-Payroll', { waitUntil: 'domcontentloaded' });
        await expectHealthyHtmlPage(payrollPage, response, /\/HRD-Payroll(?:$|[?#])/);
        expect(response.status()).toBe(200);
        await expect(payrollPage.locator('.finalize-payroll')).toHaveCount(0);
      } finally {
        await adminContext.close();
      }

      const historyAfter = await expectHistoricalSlipUnchanged(browser, baseURL, testInfo, historyHashPrefix);
      expect(historyAfter).toBe(historyBefore);
      expect(runtimeErrors).toEqual([]);
    } finally {
      await bendahara.context.close();
    }
  });

  test('employee role is denied from payroll review and adjustment creation', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'denied');
    try {
      const reviewResponse = await page.goto(`HRD-Payroll-Review?period_id=${periodId}`, { waitUntil: 'domcontentloaded' });
      expect(reviewResponse.request().method()).toBe('GET');
      expect(reviewResponse.status()).toBe(403);
      expect(reviewResponse.headers()['content-type'] || '').toMatch(/text\/html/i);

      const adjustmentResponse = await context.request.post(
        new URL('HRD-Payroll-Adjustment-Create', baseURL).toString(),
        {
          form: {
            period_id: String(periodId),
            employee_id: String(employeeId),
            adjustment_type: 'bonus',
            component_id: String(bonusComponentId),
            treatment: 'employee_earning',
            amount: ADJUSTMENT_AMOUNT,
            direction: 'earning',
            description: ADJUSTMENT_DESCRIPTION,
            evidence_reference: ADJUSTMENT_EVIDENCE,
            reason: ADJUSTMENT_REASON
          },
          headers: { Accept: 'application/json' }
        }
      );
      expect(adjustmentResponse.status()).toBe(403);
    } finally {
      await context.close();
    }
  });

  test('28D review with adjustments and revisions is usable at each viewport with visible keyboard focus', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openReview(browser, baseURL, testInfo, 'bendahara');
    try {
      await expectNoHorizontalOverflow(page);
      await expect(page.locator('#payrollReviewRows')).toContainText(ADJUSTMENT_DESCRIPTION);
      await page.keyboard.press('Tab');
      const focused = await page.evaluate(() => {
        const element = document.activeElement;
        if (!element || element === document.body) return null;
        const style = window.getComputedStyle(element);
        return { tag: element.tagName, outlineStyle: style.outlineStyle, boxShadow: style.boxShadow };
      });
      expect(focused).not.toBeNull();
      expect(focused.outlineStyle !== 'none' || focused.boxShadow !== 'none').toBe(true);
    } finally {
      await context.close();
    }
  });
});

'use strict';

const { execFileSync } = require('node:child_process');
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
const fixtureScript = path.join(developmentRoot, 'scripts/uat/PreparePayroll28CUatFixture.php');
const invalidOvertimeSourceId = '2147483647';

const synthetic = {
  baseSalary: 6000000.25,
  positionAllowanceRate: 2.75,
  attendanceRate: 1000.37,
  overtimeRate: 2000.19,
  taxableFixed: 5000.13,
  nonTaxableFixed: 1000.47,
  dailyRate: 500.21,
  percentageRate: 10.25,
  employeeBpjs: 100000.67,
  employerBpjs: 75000.33
};

if (process.env.GITHUB_ACTIONS === 'true') {
  Object.values(synthetic).forEach(maskPayrollUatValue);
  maskPayrollUatValue(invalidOvertimeSourceId);
}

test.describe('Payroll component checklist 28C @28c', () => {
  test.describe.configure({ mode: 'serial' });

  function authState(role) {
    const defaults = {
      admin: 'tests/browser/.auth/payroll-28c-admin.json',
      bendahara: 'tests/browser/.auth/payroll-28c-bendahara.json',
      denied: 'tests/browser/.auth/payroll-28c-employee-denied.json'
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
    if (process.env.PAYROLL_UAT_AUTH_SCOPE !== '28c') missing.push('PAYROLL_UAT_AUTH_SCOPE=28c');
    if (process.env.PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA !== 'KJPPT_28B_DISPOSABLE_ONLY') {
      missing.push('the confirmed 28B-derived disposable schema');
    }
    if (!/^kjppt_28b_uat_ci_\d{1,16}_\d{1,3}$/.test(process.env.PAYROLL_UAT_TARGET_SCHEMA || '')
      || process.env.DB_NAME !== process.env.PAYROLL_UAT_TARGET_SCHEMA) {
      missing.push('the isolated 28B Actions database target');
    }
    for (const [name, value] of [
      ['PAYROLL_UAT_PERIOD_ID', periodId],
      ['PAYROLL_UAT_EMPLOYEE_ID', employeeId],
      ['PAYROLL_UAT_HISTORY_PERIOD_ID', historyPeriodId],
      ['PAYROLL_UAT_28C_BASELINE_RUN_ID', Number(payrollUatFixture.PAYROLL_UAT_28C_BASELINE_RUN_ID || 0)],
      ['PAYROLL_UAT_28C_HISTORY_FINALIZATION_ID', Number(payrollUatFixture.PAYROLL_UAT_28C_HISTORY_FINALIZATION_ID || 0)]
    ]) {
      if (!Number.isSafeInteger(value) || value < 1) missing.push(name);
    }
    if (!process.env.PAYROLL_UAT_FIXTURE_FILE) missing.push('PAYROLL_UAT_FIXTURE_FILE');
    for (const name of [
      'PAYROLL_UAT_28C_BASELINE_INPUT_HASH',
      'PAYROLL_UAT_28C_BASELINE_PAYLOAD_HASH',
      'PAYROLL_UAT_28C_HISTORY_SLIP_HASH'
    ]) {
      if (!/^[a-f0-9]{64}$/i.test(String(payrollUatFixture[name] || ''))) missing.push(name);
    }
    for (const role of ['admin', 'bendahara', 'denied']) {
      const statePath = authState(role);
      if (!fs.existsSync(statePath)) missing.push(`${role} session state under tests/browser/.auth`);
    }
    if (missing.length > 0) {
      throw new Error(`BLOCKED: prepare the isolated 28C UAT prerequisites: ${missing.join(', ')}.`);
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
    expect(response.request().method()).toBe('GET');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
    const payload = await readPayrollUatJson(response);
    expect(payload.status).toBe(true);
    return payload.data;
  }

  function reviewFingerprint(review) {
    return createHash('sha256').update(JSON.stringify((review.rows || []).map(row => ({
      payroll: row.payroll,
      input: row.input
    })))).digest('hex');
  }

  function rowForEmployee(review) {
    const row = (review.rows || []).find(item => Number(item.payroll?.employee_id) === employeeId);
    expect(row, 'The synthetic employee must have one payroll review row.').toBeTruthy();
    return row;
  }

  function componentMap(input) {
    return new Map((input.compensation_items || []).map(item => [item.component_code, item]));
  }

  function roundMoney(value) {
    return Math.round((value + Number.EPSILON) * 100) / 100;
  }

  function rupiah(value) {
    return Number(value).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function percentage(value) {
    return Number(value).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function expectedTaxableGross(input) {
    const paidMinutes = Number(input.paid_minutes || 0);
    const targetMinutes = Number(input.paid_minutes_target || 0);
    expect(targetMinutes).toBeGreaterThan(0);
    const paidBaseSalary = roundMoney(synthetic.baseSalary * Math.min(paidMinutes, targetMinutes) / targetMinutes);
    const attendanceDays = Number(input.quantity_sources?.validated_attendance_days?.quantity || 0);
    const overtimeHours = Number(input.quantity_sources?.approved_overtime_hours_previous_month?.quantity || 0);
    const attendanceEarning = roundMoney(synthetic.attendanceRate * attendanceDays);
    const overtimeEarning = roundMoney(synthetic.overtimeRate * overtimeHours);
    const dailyEarning = roundMoney(synthetic.dailyRate * attendanceDays);
    const percentageEarning = roundMoney(paidBaseSalary * synthetic.percentageRate / 100);

    const taxableGross = roundMoney(
      paidBaseSalary + attendanceEarning + overtimeEarning + synthetic.taxableFixed + dailyEarning + percentageEarning
    );
    maskPayrollUatValue(taxableGross);
    return taxableGross;
  }

  function expectedTotals(input, terRate) {
    const items = componentMap(input);
    const taxableGross = expectedTaxableGross(input);
    const taxAmount = roundMoney(taxableGross * terRate / 100);
    const grossUp = synthetic.employeeBpjs;
    const gross = roundMoney(taxableGross + synthetic.nonTaxableFixed + grossUp);
    const deductions = roundMoney(synthetic.employeeBpjs + taxAmount);

    expect(Number(items.get('base_salary')?.amount)).toBe(synthetic.baseSalary);
    expect(Number(items.get('uat_28c_bpjs_employee')?.amount)).toBe(synthetic.employeeBpjs);
    expect(Number(items.get('uat_28c_bpjs_employer')?.amount)).toBe(synthetic.employerBpjs);
    expect(Number(items.get('uat_28c_taxable_fixed')?.amount)).toBe(synthetic.taxableFixed);
    expect(Number(items.get('uat_28c_nontaxable_fixed')?.amount)).toBe(synthetic.nonTaxableFixed);
    expect(Number(items.get('uat_28c_daily')?.amount)).toBe(synthetic.dailyRate);
    expect(Number(items.get('uat_28c_percentage')?.amount)).toBe(synthetic.percentageRate);

    const expected = {
      taxableGross,
      terRate,
      taxAmount,
      gross,
      deductions,
      net: roundMoney(gross - deductions),
      employerContributions: synthetic.employerBpjs,
      grossUp
    };
    maskPayrollUatAmounts(expected);
    return expected;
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

  async function csrfToken(page) {
    const hiddenValue = await page.locator('#adjustmentForm input[name="_hrd_csrf"]').getAttribute('value').catch(() => null);
    if (hiddenValue) return hiddenValue;
    return page.evaluate(() => {
      const script = Array.from(document.scripts).map(item => item.textContent || '').join('\n');
      const match = script.match(/\bconst\s+csrf\s*=\s*("(?:\\.|[^"\\])*")/);
      return match ? JSON.parse(match[1]) : '';
    });
  }

  function transitionFixture(operation) {
    execFileSync('php', [fixtureScript, `--operation=${operation}`], {
      cwd: developmentRoot,
      env: process.env,
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'pipe'],
      timeout: 20_000
    });
  }

  function expectedTerBracket(taxableGross) {
    maskPayrollUatValue(taxableGross);
    const output = execFileSync('php', [fixtureScript, '--operation=expected-ter-rate'], {
      cwd: developmentRoot,
      env: {
        ...process.env,
        PAYROLL_UAT_28C_EXPECTED_TAXABLE_GROSS: taxableGross.toFixed(2)
      },
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'pipe'],
      timeout: 20_000
    });
    const bracket = JSON.parse(output);
    maskPayrollUatAmounts(bracket);
    expect(Number(bracket.gross_min)).toBeLessThanOrEqual(taxableGross);
    if (bracket.gross_max !== null) expect(Number(bracket.gross_max)).toBeGreaterThanOrEqual(taxableGross);
    return bracket;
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
      expect(displayedSlipText.includes('UAT historical synthetic earning')).toBe(true);
      expect(displayedSlipText.includes('UAT historical synthetic deduction')).toBe(true);
      expect(displayedSlipText.includes('UAT historical synthetic employer contribution')).toBe(true);
      expect(/formula/i.test(displayedSlipText)).toBe(true);
      expect(displayedSlipText.includes('uat_history_earning')).toBe(true);
      expect(displayedSlipText.includes(originalHashPrefix)).toBe(true);
      return createHash('sha256').update(displayedSlipText).digest('hex');
    } finally {
      await context.close();
    }
  }

  async function confirmZeroQuantities(page) {
    let confirmed = 0;
    while (await page.locator('.confirm-zero-quantity').count() > 0) {
      const button = page.locator('.confirm-zero-quantity').first();
      page.once('dialog', dialog => dialog.accept());
      const responsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Zero-Confirm')
      );
      await button.click();
      const response = await responsePromise;
      expect(response.request().method()).toBe('POST');
      expect(response.status()).toBe(200);
      expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
      const payload = await readPayrollUatJson(response);
      expect(payload.status).toBe(true);
      confirmed += 1;
    }
    expect(confirmed).toBeGreaterThan(0);
    await expect(page.locator('#reviewMessage')).toContainText(/kuantitas nol dikonfirmasi/i);
    const calculationRunText = await page.locator('#payrollCalculationRun').innerText();
    expect(/Nol dikonfirmasi oleh aktor #\d+ pada \d{4}-\d{2}-\d{2}/i.test(calculationRunText)).toBe(true);
    return confirmed;
  }

  test('Bendahara recalculates manual components, blocks invalid sources, and confirms valid zero quantities', async ({ browser, baseURL }, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chrome', 'Payroll mutations run once against the disposable draft schema.');
    const bendahara = await openReview(browser, baseURL, testInfo, 'bendahara');
    const runtimeErrors = monitorRuntimeErrors(bendahara.page);

    try {
      const initial = await readReview(bendahara.context, baseURL);
      expect(initial.period.status).toBe('draft');
      const originalFingerprint = reviewFingerprint(initial);
      const csrf = await csrfToken(bendahara.page);
      expect(csrf).toBeTruthy();
      const initialRevision = await bendahara.page.locator('#recalculatePayroll').getAttribute('data-expected-revision');
      expect(Number(initialRevision)).toBeGreaterThan(0);

      const invalidSourceResponse = await bendahara.context.request.post(
        new URL('HRD-Payroll-Recalculate', baseURL).toString(),
        {
          form: {
            _hrd_csrf: csrf,
            period_id: String(periodId),
            expected_revision: initialRevision,
            'late_overtime_source_ids[]': invalidOvertimeSourceId
          },
          headers: { Accept: 'application/json' }
        }
      );
      expect(invalidSourceResponse.request().method()).toBe('POST');
      expect(invalidSourceResponse.status()).toBeGreaterThanOrEqual(400);
      expect(invalidSourceResponse.status()).toBeLessThan(500);
      expect(invalidSourceResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      expect((await readPayrollUatJson(invalidSourceResponse)).status).not.toBe(true);
      expect(reviewFingerprint(await readReview(bendahara.context, baseURL))).toBe(originalFingerprint);

      const firstCalculation = await recalculate(bendahara.page, 'complete');
      expect(firstCalculation.blockers).toEqual([]);
      const calculatedReview = await readReview(bendahara.context, baseURL);
      const row = rowForEmployee(calculatedReview);
      const input = row.input;
      const components = componentMap(input);
      const result = row.preview.adjusted;
      const expectedBasis = expectedTaxableGross(input);
      const expectedBracket = expectedTerBracket(expectedBasis);
      const expected = expectedTotals(input, Number(expectedBracket.rate));

      expect(components.has('base_salary')).toBe(true);
      expect(components.get('base_salary').formula_type).toBe('protected_base_salary');
      expect(components.has('position_allowance')).toBe(false);
      expect(components.get('uat_28c_bpjs_employee').treatment).toBe('employee_deduction');
      expect(components.get('uat_28c_bpjs_employer').treatment).toBe('employer_contribution');
      expect(components.get('uat_28c_taxable_fixed').taxable).toBe(1);
      expect(components.get('uat_28c_nontaxable_fixed').taxable).toBe(0);
      expect(input.quantity_sources.validated_attendance_days.status).toBe('valid');
      expect(input.quantity_sources.approved_overtime_hours_previous_month.status).toBe('valid');
      expect(input.quantity_sources.validated_attendance_days.cutoff).toMatch(/^2026-08-31/);
      expect(input.quantity_sources.approved_overtime_hours_previous_month.source_period).toEqual({ start: '2026-07-01', end: '2026-07-31' });
      expect(Number(input.quantity_sources.validated_attendance_days.quantity)).toBeGreaterThan(0);
      expect(Number(input.quantity_sources.approved_overtime_hours_previous_month.quantity)).toBeGreaterThan(0);
      expect(Number(result.taxable_gross)).toBe(roundMoney(Number(result.taxable_gross)));
      expect(Number(result.net)).toBe(roundMoney(Number(result.net)));

      expect(Number(result.taxable_gross)).toBe(expected.taxableGross);
      expect(Number(result.tax?.rate)).toBe(expected.terRate);
      expect(result.tax?.category).toBe('TK/0');
      expect(Number(result.tax?.amount)).toBe(expected.taxAmount);
      expect(Number(result.gross_up)).toBe(expected.grossUp);
      expect(Number(result.gross)).toBe(expected.gross);
      expect(Number(result.deductions)).toBe(expected.deductions);
      expect(Number(result.net)).toBe(expected.net);
      expect(Number(result.employer_contributions)).toBe(expected.employerContributions);
      expect(Number(result.net)).toBe(Number(result.gross) - Number(result.deductions));
      expect((result.details || []).some(detail => String(detail.source || '').startsWith('bpjs_'))).toBe(false);

      const terTrace = result.formula_trace.find(trace => trace.component_code === 'pph21_ter');
      expect(terTrace).toBeTruthy();
      expect(terTrace.source_status).toBe('calculated');
      expect(Number(terTrace.rate)).toBe(expected.terRate);
      expect(Number(terTrace.source_summary?.rate_percent)).toBe(expected.terRate);
      expect(terTrace.formula).toContain(`${percentage(expected.terRate)}%`);
      expect(terTrace.formula).toContain(rupiah(expected.taxableGross));
      expect(terTrace.formula).toContain(rupiah(expected.taxAmount));

      const employeeBpjsDetail = result.details.find(detail => detail.metadata?.component_code === 'uat_28c_bpjs_employee');
      const employerBpjsDetail = result.details.find(detail => detail.metadata?.component_code === 'uat_28c_bpjs_employer');
      const grossUpDetail = result.details.find(detail => detail.source === 'payroll_gross_up');
      expect(Number(employeeBpjsDetail?.amount)).toBe(-synthetic.employeeBpjs);
      expect(Number(employerBpjsDetail?.amount)).toBe(synthetic.employerBpjs);
      expect(Number(grossUpDetail?.amount)).toBe(synthetic.employeeBpjs);
      expect(grossUpDetail?.metadata?.included_deductions).toHaveLength(1);
      expect(String(grossUpDetail?.metadata?.included_deductions?.[0]?.description || '')).toMatch(/BPJS/i);
      expect(Number(result.taxable_gross)).not.toBe(Number(result.gross));

      const refreshedResponse = await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(bendahara.page, refreshedResponse, /\/HRD-Payroll-Review(?:$|[?#])/);
      expect(refreshedResponse.request().method()).toBe('GET');
      expect(refreshedResponse.status()).toBe(200);
      const traceTable = bendahara.page.locator('.formula-table tbody tr');
      const traceText = await traceTable.allTextContents();
      const renderedTrace = traceText.join('\n');
      for (const code of [
        'base_salary',
        'uat_28c_taxable_fixed',
        'uat_28c_nontaxable_fixed',
        'uat_28c_bpjs_employee',
        'uat_28c_bpjs_employer',
        'overtime_rate',
        'uat_28c_daily',
        'uat_28c_percentage',
        'pph21_ter',
        'payroll_gross_up'
      ]) {
        expect(renderedTrace).toContain(code);
      }
      expect(renderedTrace).toContain(`${percentage(expected.terRate)}%`);
      expect(renderedTrace).toContain(rupiah(expected.taxableGross));
      expect(renderedTrace).toContain(rupiah(expected.taxAmount));
      expect(renderedTrace).not.toMatch(/(?:source|component_code)[^\n]*bpjs_(?:health|jht|jp)|bpjs_(?:health|jht|jp)/i);
      const employerSection = bendahara.page.locator('[aria-label="Kontribusi perusahaan di luar take-home pay"]');
      await expect(employerSection).toContainText(`Rp ${rupiah(synthetic.employerBpjs)}`);
      await expect(bendahara.page.locator('#payrollPeriodStatus')).toContainText(/draft/i);
      await expect(bendahara.page.locator('#payrollReviewRows')).toContainText(rupiah(expected.net));

      transitionFixture('deactivate-base-salary');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      const missingBaseSalaryRun = await recalculate(bendahara.page, 'incomplete');
      expect(missingBaseSalaryRun.blockers.length).toBeGreaterThan(0);
      expect(JSON.stringify(missingBaseSalaryRun.blockers)).toMatch(/base_salary|gaji pokok/i);
      expect(reviewFingerprint(await readReview(bendahara.context, baseURL))).toBe(reviewFingerprint(calculatedReview));
      transitionFixture('activate-base-salary');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await recalculate(bendahara.page, 'complete');

      transitionFixture('enable-position-allowance');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await recalculate(bendahara.page, 'complete');
      const enabledPositionReview = await readReview(bendahara.context, baseURL);
      const enabledPositionRow = rowForEmployee(enabledPositionReview);
      const positionItem = componentMap(enabledPositionRow.input).get('position_allowance');
      expect(positionItem).toBeTruthy();
      expect(positionItem.formula_type).toBe('protected_position_allowance');
      expect(Number(positionItem.amount)).toBe(synthetic.positionAllowanceRate);
      const positionTrace = enabledPositionRow.preview.adjusted.formula_trace.find(trace => trace.component_code === 'position_allowance');
      expect(positionTrace).toBeTruthy();
      expect(positionTrace.formula).toMatch(/percentage.*named_component/i);
      expect(Number(positionTrace.rate)).toBe(synthetic.positionAllowanceRate);
      expect(Number(positionTrace.base_amount)).toBe(roundMoney(synthetic.baseSalary));
      expect(Number(positionTrace.amount)).toBe(roundMoney(synthetic.baseSalary * synthetic.positionAllowanceRate / 100));
      const positionRefresh = await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(bendahara.page, positionRefresh, /\/HRD-Payroll-Review(?:$|[?#])/);
      await bendahara.page.locator('details > summary').filter({ hasText: /Komponen, formula, dan sumber pada revisi aktif/ }).click();
      await expect(bendahara.page.locator('.formula-table')).toContainText('position_allowance');
      await expect(bendahara.page.locator('.formula-table')).toContainText('2,75% × Gaji Pokok');

      const historyHashPrefix = String(payrollUatFixture.PAYROLL_UAT_28C_HISTORY_SLIP_HASH || '').slice(0, 16);
      const historyBefore = await expectHistoricalSlipUnchanged(browser, baseURL, testInfo, historyHashPrefix);

      transitionFixture('activate-invalid-source');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      const invalidQuantityRun = await recalculate(bendahara.page, 'incomplete');
      expect(invalidQuantityRun.blockers.length).toBeGreaterThan(0);
      await expect(bendahara.page.locator('#payrollCalculationRun')).toContainText(/sumber|kuantitas/i);

      transitionFixture('deactivate-invalid-source');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await recalculate(bendahara.page, 'complete');

      transitionFixture('reject-attendance');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      const zeroRun = await recalculate(bendahara.page, 'incomplete');
      expect(zeroRun.blockers.length).toBeGreaterThan(0);
      await expect(bendahara.page.locator('.confirm-zero-quantity').first()).toBeVisible();
      const confirmationCount = await confirmZeroQuantities(bendahara.page);
      expect(confirmationCount).toBeGreaterThan(0);
      await recalculate(bendahara.page, 'complete');

      transitionFixture('accept-attendance');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await recalculate(bendahara.page, 'complete');
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await expect(bendahara.page.locator('#recalculatePayroll')).toBeVisible();
      const finalReview = await readReview(bendahara.context, baseURL);
      expect(['draft', 'review']).toContain(finalReview.period.status);
      expect(rowForEmployee(finalReview).payroll.status).toBe('draft');
      expect(rowForEmployee(finalReview).input.compensation_items.some(item => item.component_code === 'base_salary')).toBe(true);

      const { page: payrollPage, context: adminContext } = await openRolePage(browser, baseURL, testInfo, 'admin');
      try {
        const response = await payrollPage.goto('HRD-Payroll', { waitUntil: 'domcontentloaded' });
        await expectHealthyHtmlPage(payrollPage, response, /\/HRD-Payroll(?:$|[?#])/);
        expect(response.request().method()).toBe('GET');
        expect(response.status()).toBe(200);
        await expect(payrollPage.locator('.finalize-payroll')).toHaveCount(0);
        await expect(payrollPage.locator('#payrollMessage')).toHaveCount(1);
      } finally {
        await adminContext.close();
      }

      const historyAfter = await expectHistoricalSlipUnchanged(browser, baseURL, testInfo, historyHashPrefix);
      expect(historyAfter === historyBefore).toBe(true);
      expect(runtimeErrors).toEqual([]);
    } finally {
      await bendahara.context.close();
    }
  });

  test('employee role is denied from payroll review', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'denied');
    try {
      const response = await page.goto(`HRD-Payroll-Review?period_id=${periodId}`, { waitUntil: 'domcontentloaded' });
      expect(response.request().method()).toBe('GET');
      expect(response.status()).toBe(403);
      expect(response.headers()['content-type'] || '').toMatch(/text\/html/i);
      await expect(page.locator('body')).toContainText(/tidak memiliki akses|akses ditolak|permintaan belum dapat diproses/i);
    } finally {
      await context.close();
    }
  });

  test('draft review is usable at each viewport with visible keyboard focus', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openReview(browser, baseURL, testInfo, 'bendahara');
    try {
      await expectNoHorizontalOverflow(page);
      await expect(page.locator('#payrollPeriodStatus')).toContainText(/draft/i);
      const dimensions = await page.evaluate(() => ({ width: window.innerWidth, documentWidth: document.documentElement.scrollWidth }));
      expect(dimensions.documentWidth).toBeLessThanOrEqual(dimensions.width);
      await page.keyboard.press('Tab');
      expect(await page.evaluate(() => Boolean(document.activeElement && document.activeElement.matches(':focus-visible')))).toBe(true);
      await expect(page.locator('.finalize-payroll')).toHaveCount(0);
    } finally {
      await context.close();
    }
  });

  test('historical slip categories and formula trace remain readable at each viewport', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'admin');
    try {
      const response = await page.goto(`HRD-Payroll-Slip?period_id=${historyPeriodId}`, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, /\/HRD-Payroll-Slip(?:$|[?#])/);
      expect(response.request().method()).toBe('GET');
      expect(response.status()).toBe(200);
      expect(response.headers()['content-type'] || '').toMatch(/text\/html/i);
      await expectNoHorizontalOverflow(page);
      await expect(page.locator('.payroll-slip-page')).toContainText('Pendapatan karyawan');
      await expect(page.locator('.payroll-slip-page')).toContainText('Potongan karyawan');
      await expect(page.locator('.payroll-slip-page')).toContainText('Kontribusi perusahaan');
      await expect(page.locator('.payroll-slip-page')).toContainText('Jejak formula snapshot');
      await page.keyboard.press('Tab');
      expect(await page.evaluate(() => Boolean(document.activeElement && document.activeElement.matches(':focus-visible')))).toBe(true);
    } finally {
      await context.close();
    }
  });
});

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { test, expect } = require('@playwright/test');
const { maskPayrollUatAmounts, readPayrollUatJson } = require('./payroll-uat-fixture');

const developmentRoot = path.resolve(__dirname, '../..');
const authRoot = path.join(developmentRoot, 'tests', 'browser', '.auth');
const disposableSchemaConfirmation = 'KJPPT_28B_DISPOSABLE_ONLY';
const syntheticPdfBuffer = Buffer.from('%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF\n');

const authStates = {
  admin: ['PAYROLL_UAT_ADMIN_AUTH_FILE', 'tests/browser/.auth/hris-75-admin.json'],
  bendahara: ['PAYROLL_UAT_BENDAHARA_AUTH_FILE', 'tests/browser/.auth/hris-75-bendahara.json'],
  employee: ['PAYROLL_UAT_DENIED_AUTH_FILE', 'tests/browser/.auth/hris-75-employee.json'],
  pimpinan: ['PAYROLL_UAT_PIMPINAN_AUTH_FILE', 'tests/browser/.auth/hris-75-pimpinan.json'],
  auditor: ['PAYROLL_UAT_AUDITOR_AUTH_FILE', 'tests/browser/.auth/hris-75-auditor.json']
};

function isWithin(child, parent) {
  const relative = path.relative(parent, child);
  return relative !== '' && relative !== '..' && !relative.startsWith(`..${path.sep}`) && !path.isAbsolute(relative);
}

function loadHris75Fixture() {
  const runId = process.env.GITHUB_RUN_ID || '';
  const runAttempt = process.env.GITHUB_RUN_ATTEMPT || '';
  const targetSchema = process.env.PAYROLL_UAT_TARGET_SCHEMA || '';
  const expectedSchema = `kjppt_28b_uat_ci_${runId}_${runAttempt}`;
  let baseURL;
  try {
    baseURL = new URL(process.env.E2E_BASE_URL || '');
  } catch (_) {
    throw new Error('HRIS #75 E2E requires its guarded local GitHub Actions fixture.');
  }

  if (
    process.env.GITHUB_ACTIONS !== 'true' ||
    process.env.PAYROLL_UAT_CI !== '1' ||
    process.env.HRIS_E2E_75 !== '1' ||
    process.env.PAYROLL_UAT_AUTH_SCOPE !== '75' ||
    process.env.PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA !== disposableSchemaConfirmation ||
    process.env.DB_DRIVER !== 'mysql' ||
    process.env.APP_ENV !== 'development' ||
    process.env.ENV !== 'development' ||
    process.env.DB_HOST !== '127.0.0.1' ||
    !/^\d{1,16}$/.test(runId) ||
    !/^\d{1,3}$/.test(runAttempt) ||
    targetSchema !== expectedSchema ||
    !/^kjppt_28b_uat_ci_\d{1,16}_\d{1,3}$/.test(targetSchema) ||
    baseURL.protocol !== 'http:' ||
    !['localhost', '127.0.0.1', '[::1]'].includes(baseURL.hostname.toLowerCase()) ||
    baseURL.username || baseURL.password || baseURL.search || baseURL.hash
  ) {
    throw new Error('HRIS #75 E2E requires its guarded local GitHub Actions fixture.');
  }

  const runnerTemp = fs.realpathSync(process.env.RUNNER_TEMP || '');
  const configuredFixture = process.env.PAYROLL_UAT_FIXTURE_FILE || '';
  if (!configuredFixture || fs.lstatSync(configuredFixture).isSymbolicLink()) {
    throw new Error('The HRIS #75 fixture must be a regular file in runner temp.');
  }
  const fixturePath = fs.realpathSync(configuredFixture);
  if (path.basename(fixturePath) !== 'payroll-uat-fixture.json' || path.dirname(fixturePath) !== runnerTemp) {
    throw new Error('The HRIS #75 fixture must be a regular file in runner temp.');
  }

  const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
  if (!fixture || typeof fixture !== 'object' || Array.isArray(fixture)) {
    throw new Error('The HRIS #75 fixture is invalid.');
  }
  const requiredIds = [
    'period_id',
    'employee_id',
    'HRIS75_EXISTING_ATTENDANCE_ID',
    'HRIS75_AUTO_VALID_ATTENDANCE_ID',
    'HRIS75_INVALIDATE_ATTENDANCE_ID',
    'HRIS75_HANGING_ATTENDANCE_ID',
    'HRIS75_ANNUAL_LEAVE_REQUEST_ID',
    'HRIS75_SPECIAL_LEAVE_REQUEST_ID',
    'HRIS75_SICK_PERMISSION_ID',
    'HRIS75_UNPAID_PERMISSION_ID',
    'HRIS75_OVERTIME_ID',
    'HRIS75_TRIP_ID',
    'HRIS75_DECEMBER_PERIOD_ID'
  ];
  for (const name of requiredIds) {
    if (!Number.isSafeInteger(Number(fixture[name])) || Number(fixture[name]) < 1) {
      throw new Error(`The HRIS #75 fixture is missing ${name}.`);
    }
  }
  for (const name of ['HRIS75_AUTO_VALID_DATE', 'HRIS75_INVALIDATE_DATE', 'HRIS75_HANGING_DATE', 'HRIS75_TRIP_DATE']) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(String(fixture[name] || ''))) {
      throw new Error(`The HRIS #75 fixture is missing ${name}.`);
    }
  }

  return fixture;
}

function authStatePath(role) {
  const [environmentName, expectedRelativePath] = authStates[role] || [];
  const configuredPath = process.env[environmentName] || '';
  if (configuredPath !== expectedRelativePath) {
    throw new Error(`The HRIS #75 ${role} session is outside its fixed fixture path.`);
  }

  const resolved = path.resolve(developmentRoot, configuredPath);
  const authDirectory = fs.realpathSync(authRoot);
  const realFile = fs.realpathSync(resolved);
  if (!isWithin(realFile, authDirectory) || fs.lstatSync(resolved).isSymbolicLink()) {
    throw new Error(`The HRIS #75 ${role} session is outside tests/browser/.auth.`);
  }

  return realFile;
}

async function openRole(browser, baseURL, role) {
  const context = await browser.newContext({
    baseURL,
    storageState: authStatePath(role),
    locale: 'id-ID',
    timezoneId: 'Asia/Jakarta',
    viewport: { width: 1440, height: 900 }
  });

  return { context, page: await context.newPage() };
}

async function openHtmlPage(page, baseURL, route) {
  const response = await page.goto(new URL(route, baseURL).toString(), { waitUntil: 'domcontentloaded' });
  expect(response).not.toBeNull();
  expect(response.request().method()).toBe('GET');
  expect(response.status(), `${route} returned HTTP ${response.status()}`).toBe(200);
  expect(response.headers()['content-type'] || '').toMatch(/text\/html/i);
  return response;
}

async function extractCsrfToken(page) {
  const hiddenInput = page.locator('input[name="_hrd_csrf"]').first();
  if (await hiddenInput.count()) {
    const val = (await hiddenInput.inputValue()).trim();
    if (val !== '') return val;
  }
  const html = await page.content();
  const match = html.match(/const\s+csrf\s*=\s*"([^"]+)"/) || html.match(/_hrd_csrf["']?\s*[:=]\s*["']([^"']+)["']/);
  expect(match && match[1], 'Unable to extract _hrd_csrf token from rendered HRD page').toBeTruthy();
  return match[1];
}

async function postJsonForm(context, baseURL, route, formFields, expectedStatus = 200) {
  const response = await context.request.post(new URL(route, baseURL).toString(), {
    form: formFields,
    headers: { Accept: 'application/json' }
  });
  expect(response.status(), `POST ${route} returned HTTP ${response.status()}`).toBe(expectedStatus);
  expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
  const payload = await readPayrollUatJson(response);
  if (expectedStatus === 200) {
    expect(payload.status, `POST ${route} JSON status false: ${payload.message || 'unknown'}`).toBe(true);
  } else {
    expect(payload.status).toBe(false);
  }
  return payload;
}

async function assertMutation(responsePromise, route, { parsePayload = true } = {}) {
  const response = await responsePromise;
  expect(response.request().method()).toBe('POST');
  expect(new URL(response.url()).pathname).toContain(route);
  const status = response.status();
  expect(status, `POST ${route} failed with HTTP ${status}`).toBe(200);
  expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
  if (!parsePayload) return null;
  const payload = await response.json();
  maskPayrollUatAmounts(payload);
  expect(payload.status, `POST ${route} returned status=false: ${payload.message || ''}`).toBe(true);
  return payload;
}

async function readReview(context, baseURL, periodId) {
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

async function approvePayroll(roleCtx, baseURL, periodId, requestId) {
  const page = roleCtx.page;
  await openHtmlPage(page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
  const button = page.locator(`.approval-decision[data-request-id="${requestId}"][data-decision="approved"]`);
  await expect(button).toBeVisible();
  page.once('dialog', dialog => dialog.accept());
  const responsePromise = page.waitForResponse(response =>
    response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Approval-Decision')
  );
  await button.click();
  await assertMutation(responsePromise, 'HRD-Payroll-Approval-Decision');
  await expect(page.locator('#reviewMessage')).toContainText(/Keputusan approval payroll berhasil disimpan/i);
}

test('HRIS #75 unified cross-module E2E: attendance, paid leave, trip reimbursement, work-time correction, payroll revisions, slip, export, manual payment, and December guard', async ({ browser, baseURL }) => {
  const fixture = loadHris75Fixture();
  const periodId = Number(fixture.period_id);
  const decemberPeriodId = Number(fixture.HRIS75_DECEMBER_PERIOD_ID);
  const employeeId = Number(fixture.employee_id);
  const invalidateAttendanceId = Number(fixture.HRIS75_INVALIDATE_ATTENDANCE_ID);
  const tripId = Number(fixture.HRIS75_TRIP_ID);
  const runTag = `${process.env.GITHUB_RUN_ID}-${process.env.GITHUB_RUN_ATTEMPT}`;
  const contexts = [];

  try {
    const admin = await openRole(browser, baseURL, 'admin');
    const bendahara = await openRole(browser, baseURL, 'bendahara');
    const pimpinan = await openRole(browser, baseURL, 'pimpinan');
    const auditor = await openRole(browser, baseURL, 'auditor');
    const employee = await openRole(browser, baseURL, 'employee');
    contexts.push(admin.context, bendahara.context, pimpinan.context, auditor.context, employee.context);

    // -------------------------------------------------------------------------
    // 1. Attendance auto-valid check-out + invalidate & restore audit (#72)
    // -------------------------------------------------------------------------
    await openHtmlPage(admin.page, baseURL, 'HRD-Absensi-Management?from=2026-08-01&to=2026-08-31');
    const invalidateBtn = admin.page.locator(`.js-invalidate[data-id="${invalidateAttendanceId}"]`);
    await expect(invalidateBtn).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept('Uji pembatalan keabsahan absensi E2E #75'));
    const invPromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Absensi-Management-Invalidate')
    );
    await invalidateBtn.click();
    await assertMutation(invPromise, 'HRD-Absensi-Management-Invalidate');
    await expect(admin.page.locator('#managementMessage')).toContainText(/dibatalkan/i);

    await openHtmlPage(admin.page, baseURL, 'HRD-Absensi-Management?from=2026-08-01&to=2026-08-31');
    const restoreBtn = admin.page.locator(`.js-restore[data-id="${invalidateAttendanceId}"]`);
    await expect(restoreBtn).toBeVisible();
    const restoreDialogs = [];
    const onRestoreDialog = async (dialog) => {
      restoreDialogs.push(dialog.type());
      if (dialog.type() === 'prompt') {
        await dialog.accept('Dipulihkan untuk uji E2E #75');
      } else {
        await dialog.accept();
      }
    };
    admin.page.on('dialog', onRestoreDialog);
    const restorePromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Absensi-Management-Restore')
    );
    await restoreBtn.click();
    await assertMutation(restorePromise, 'HRD-Absensi-Management-Restore');
    admin.page.off('dialog', onRestoreDialog);
    await expect(admin.page.locator('#managementMessage')).toContainText(/dipulihkan/i);

    // Reload persistence + employee denial on attendance management
    await openHtmlPage(admin.page, baseURL, 'HRD-Absensi-Management?from=2026-08-01&to=2026-08-31');
    await expect(admin.page.locator(`.js-invalidate[data-id="${invalidateAttendanceId}"]`)).toBeVisible();
    const empAttDenied = await employee.context.request.get(new URL('HRD-Absensi-Management', baseURL).toString());
    expect(empAttDenied.status()).toBe(403);

    // -------------------------------------------------------------------------
    // 2. Configurable Paid Leave Master CRUD (#73)
    // -------------------------------------------------------------------------
    await openHtmlPage(admin.page, baseURL, 'HRD-Leave-Management');
    await expect(admin.page.locator('#addLeaveTypeButton')).toBeVisible();
    await admin.page.locator('#addLeaveTypeButton').click();
    await expect(admin.page.locator('#leaveTypeModal')).toBeVisible();
    await admin.page.locator('#leaveTypeCode').fill('paternity_e2e');
    await admin.page.locator('#leaveTypeName').fill('Cuti Istri Melahirkan E2E');
    await admin.page.locator('#leaveTypeCategory').selectOption('special');
    await admin.page.locator('#leaveTypeDefaultDays').fill('2');
    await admin.page.locator('#leaveTypeIsPaid').selectOption('1');
    await admin.page.locator('#leaveTypeDeductsBalance').selectOption('0');
    await admin.page.locator('#leaveTypeRequiresAttachment').selectOption('0');
    await admin.page.locator('#leaveTypeActive').selectOption('1');

    const saveLeaveTypePromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Leave-Type-Save')
    );
    await admin.page.locator('#leaveTypeSubmitButton').click();
    await assertMutation(saveLeaveTypePromise, 'HRD-Leave-Type-Save');

    const customTypeRow = admin.page.locator('#leaveTypesTable tbody tr', { hasText: 'paternity_e2e' });
    await expect(customTypeRow).toBeVisible();
    await expect(customTypeRow).toContainText('Berbayar');
    await expect(customTypeRow).toContainText('Aktif');

    // Toggle off -> verify persistence -> toggle back on
    const toggleOffPromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Leave-Type-Toggle')
    );
    await customTypeRow.locator('.toggle-leave-type').click();
    await assertMutation(toggleOffPromise, 'HRD-Leave-Type-Toggle');
    await openHtmlPage(admin.page, baseURL, 'HRD-Leave-Management');
    const rowAfterOff = admin.page.locator('#leaveTypesTable tbody tr', { hasText: 'paternity_e2e' });
    await expect(rowAfterOff).toContainText('Nonaktif');

    const toggleOnPromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Leave-Type-Toggle')
    );
    await rowAfterOff.locator('.toggle-leave-type').click();
    await assertMutation(toggleOnPromise, 'HRD-Leave-Type-Toggle');
    await openHtmlPage(admin.page, baseURL, 'HRD-Leave-Management');
    await expect(admin.page.locator('#leaveTypesTable tbody tr', { hasText: 'paternity_e2e' })).toContainText('Aktif');

    // Employee denied on leave type master API
    const empLeaveTypeDenied = await employee.context.request.get(
      new URL('HRD-Leave-Types-Api', baseURL).toString(),
      { headers: { Accept: 'application/json' } }
    );
    expect(empLeaveTypeDenied.status()).toBe(403);

    // -------------------------------------------------------------------------
    // 3. BusinessTrip Manual Reimbursement Payment & Role Isolation (#74)
    // -------------------------------------------------------------------------
    const tripTxRef = `TRF-TRIP-E2E75-${runTag}`;
    await openHtmlPage(bendahara.page, baseURL, 'HRD-BusinessTrip-Reimbursements');
    const tripRow = bendahara.page.locator(`tr[data-trip-id="${tripId}"]`);
    await expect(tripRow).toBeVisible();
    await expect(tripRow).toContainText('Belum dibayar');
    await tripRow.locator('.record-trip-reimbursement').click();
    await expect(bendahara.page.locator('#recordReimbursementModal')).toBeVisible();
    await bendahara.page.locator('#reimbursementPaidDate').fill(new Date().toISOString().slice(0, 10));
    await bendahara.page.locator('#reimbursementRef').fill(tripTxRef);
    await bendahara.page.locator('#reimbursementProof').setInputFiles({
      name: 'hris75-trip-reimbursement-proof.pdf',
      mimeType: 'application/pdf',
      buffer: syntheticPdfBuffer
    });
    await bendahara.page.locator('#reimbursementNote').fill('Pembayaran reimbursement terpisah dari payroll E2E #75');

    const tripPayPromise = bendahara.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-BusinessTrip-Reimbursement-Pay')
    );
    await bendahara.page.locator('#recordReimbursementSubmit').click();
    await assertMutation(tripPayPromise, 'HRD-BusinessTrip-Reimbursement-Pay', { parsePayload: false });
    await expect(bendahara.page.locator('#tripReimbursementMessage')).toContainText(/berhasil dicatat/i);

    await openHtmlPage(bendahara.page, baseURL, 'HRD-BusinessTrip-Reimbursements');
    const paidTripRow = bendahara.page.locator(`tr[data-trip-id="${tripId}"]`);
    await expect(paidTripRow).toContainText('Sudah dibayar');
    await expect(paidTripRow).toContainText(tripTxRef);
    await expect(paidTripRow.locator('a[href*="HRD-BusinessTrip-Reimbursement-Proof"]')).toBeVisible();

    // Pimpinan & Auditor read-only view + protected PDF proof + 403 on payout POST
    for (const readonlyRole of [pimpinan, auditor]) {
      await openHtmlPage(readonlyRole.page, baseURL, 'HRD-BusinessTrip-Reimbursements');
      await expect(readonlyRole.page.getByText(/Mode baca \(read-only\)/i)).toBeVisible();
      await expect(readonlyRole.page.locator('.record-trip-reimbursement')).toHaveCount(0);
      const proofRes = await readonlyRole.context.request.get(
        new URL(`HRD-BusinessTrip-Reimbursement-Proof?trip_id=${tripId}`, baseURL).toString()
      );
      expect(proofRes.status()).toBe(200);
      expect(proofRes.headers()['content-type'] || '').toMatch(/application\/pdf/i);
      const deniedPay = await readonlyRole.context.request.post(
        new URL('HRD-BusinessTrip-Reimbursement-Pay', baseURL).toString(),
        { form: { trip_id: String(tripId) }, headers: { Accept: 'application/json' } }
      );
      expect(deniedPay.status()).toBe(403);
    }

    // Employee self-service sees own reimbursement status and is denied on management route
    await openHtmlPage(employee.page, baseURL, `HRD-BusinessTrip-Settlement-Detail?id=${tripId}`);
    await expect(employee.page.getByText('Sudah dibayar').first()).toBeVisible();
    await expect(employee.page.getByText(tripTxRef, { exact: true })).toBeVisible();
    const empTripMgmtDenied = await employee.context.request.get(new URL('HRD-BusinessTrip-Reimbursements', baseURL).toString());
    expect(empTripMgmtDenied.status()).toBe(403);

    // -------------------------------------------------------------------------
    // 4. Salary Components Page + Initial August Payroll Calculate (Rev #1)
    // -------------------------------------------------------------------------
    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll-Components');
    await expect(admin.page.locator('body')).toContainText(/Komponen/i);

    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll');
    const calcBtn = admin.page.locator(`.calculate-payroll[data-id="${periodId}"]`);
    await expect(calcBtn).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const calcPromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Calculate')
    );
    await calcBtn.click();
    const calcRev1 = await assertMutation(calcPromise, 'HRD-Payroll-Calculate');
    expect(calcRev1.data.status).toBe('complete');

    const reviewRev1 = await readReview(admin.context, baseURL, periodId);
    const rowRev1 = reviewRev1.rows.find(row => Number(row.payroll.employee_id) === employeeId);
    expect(rowRev1).toBeTruthy();
    expect(rowRev1.preview?.adjusted?.blockers || []).toEqual([]);
    expect(rowRev1.preview?.adjusted?.can_finalize).toBe(true);

    // Verify paid_minutes sources: 3 auto-valid/restored attendances (1440) + annual & marriage leave (960) + sick (480) + unpaid (0) + trip (480) = 3360
    const paidTimeRev1 = rowRev1.input.quantity_sources.paid_minutes.source_metadata.paid_time;
    expect(paidTimeRev1.sources).toMatchObject({
      attendance: 1440,
      leave: 960,
      permission: 480,
      business_trip: 480
    });
    expect(Number(paidTimeRev1.paid_minutes)).toBe(3360);

    // Verify previous-month approved SPKL overtime present & ZERO trip_verified in payroll details
    const overtimeSrc = rowRev1.input.quantity_sources.approved_overtime_hours_previous_month;
    expect(Number(overtimeSrc.quantity)).toBeGreaterThan(0);
    expect(overtimeSrc.source_ids.map(Number)).toContain(Number(fixture.HRIS75_OVERTIME_ID));
    const rev1Details = Array.isArray(rowRev1.details) ? rowRev1.details : [];
    expect(rev1Details.filter(d => String(d.source_type || '') === 'trip_verified')).toHaveLength(0);

    // -------------------------------------------------------------------------
    // 5. Evidenced Work-Time Correction (#50) + Explicit Recalculate (Rev #2)
    // -------------------------------------------------------------------------
    await openHtmlPage(admin.page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
    const adminReviewCsrf = await extractCsrfToken(admin.page);
    const wtCreate = await postJsonForm(admin.context, baseURL, 'HRD-Payroll-Work-Time-Correction-Create', {
      _hrd_csrf: adminReviewCsrf,
      employee_id: String(employeeId),
      period_id: String(periodId),
      work_date: String(fixture.HRIS75_HANGING_DATE),
      minutes_delta: '240',
      reason: 'Koreksi lupa check-out dengan konfirmasi atasan E2E #75',
      supervisor_confirmation_reference: `SUP-CONF-E2E75-${runTag}`,
      evidence_reference: `DOC-WT-E2E75-${runTag}`
    });
    const wtCorrectionId = Number(wtCreate.data.id);
    expect(wtCorrectionId).toBeGreaterThan(0);

    await openHtmlPage(bendahara.page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
    const bendaharaReviewCsrf = await extractCsrfToken(bendahara.page);
    await postJsonForm(bendahara.context, baseURL, 'HRD-Payroll-Work-Time-Correction-Decide', {
      _hrd_csrf: bendaharaReviewCsrf,
      id: String(wtCorrectionId),
      decision: 'accepted',
      version: '1',
      reason: 'Disetujui sesuai konfirmasi atasan E2E #75'
    });

    const recalcRev2 = await postJsonForm(bendahara.context, baseURL, 'HRD-Payroll-Recalculate', {
      _hrd_csrf: bendaharaReviewCsrf,
      period_id: String(periodId),
      expected_revision: '1'
    });
    expect(recalcRev2.data.status).toBe('complete');

    const reviewRev2 = await readReview(admin.context, baseURL, periodId);
    const rowRev2 = reviewRev2.rows.find(row => Number(row.payroll.employee_id) === employeeId);
    expect(Number(rowRev2.input.paid_minutes)).toBe(3600);
    const referencePayrollId = Number(rowRev2.payroll.id);
    expect(referencePayrollId).toBeGreaterThan(0);

    // -------------------------------------------------------------------------
    // 6. Maker-Checker Approval + Finalization #1
    // -------------------------------------------------------------------------
    await openHtmlPage(admin.page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
    const submitBtn1 = admin.page.locator('#SubmitApproval');
    await expect(submitBtn1).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const subPromise1 = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Review-Submit')
    );
    await submitBtn1.click();
    const sub1 = await assertMutation(subPromise1, 'HRD-Payroll-Review-Submit');
    const requestId1 = Number(sub1.data.request_id);
    expect(requestId1).toBeGreaterThan(0);

    await approvePayroll(bendahara, baseURL, periodId, requestId1);
    await approvePayroll(pimpinan, baseURL, periodId, requestId1);

    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll');
    const finBtn1 = admin.page.locator(`.finalize-payroll[data-id="${periodId}"]`);
    await expect(finBtn1).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const finPromise1 = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Finalize')
    );
    await finBtn1.click();
    const fin1 = await assertMutation(finPromise1, 'HRD-Payroll-Finalize');
    const finalizationId1 = Number(fin1.data.finalization_id);
    expect(finalizationId1).toBeGreaterThan(0);

    // -------------------------------------------------------------------------
    // 7. Employee Final Slip + Transfer Export (CSV/XLSX) + Manual Payroll Payment
    // -------------------------------------------------------------------------
    await openHtmlPage(employee.page, baseURL, `HRD-Payroll-My-Slip?period_id=${periodId}`);
    await expect(employee.page.getByRole('heading', { name: 'Detail Slip Gaji', exact: true })).toBeVisible();
    await expect(employee.page.getByText(/\bFinal\b/)).toBeVisible();
    await expect(employee.page.getByText('Belum dicatat', { exact: true })).toBeVisible();
    await expect(employee.page.locator('body')).not.toContainText('TRIP-E2E75-001');

    // Transfer export CSV & XLSX as Bendahara (before payment is marked paid)
    const csvExport = await bendahara.context.request.get(
      new URL(`HRD-Payroll-Transfer-Export?period_id=${periodId}&format=csv`, baseURL).toString()
    );
    expect(csvExport.status()).toBe(200);
    expect(csvExport.headers()['content-type'] || '').toMatch(/text\/csv/i);
    const csvBody = await csvExport.text();
    expect(csvBody).toContain('990000750001');

    const xlsxExport = await bendahara.context.request.get(
      new URL(`HRD-Payroll-Transfer-Export?period_id=${periodId}&format=xlsx`, baseURL).toString()
    );
    expect(xlsxExport.status()).toBe(200);
    expect(xlsxExport.headers()['content-type'] || '').toMatch(/spreadsheetml|octet-stream/i);
    const xlsxBytes = await xlsxExport.body();
    expect(xlsxBytes.length).toBeGreaterThan(100);
    expect(xlsxBytes[0]).toBe(0x50);
    expect(xlsxBytes[1]).toBe(0x4b);

    // Record manual payroll payment with protected PDF proof
    const payrollTxRef = `HRIS75-PAY-${runTag}`;
    await openHtmlPage(bendahara.page, baseURL, `HRD-Payroll-Payments?period_id=${periodId}`);
    const paymentRow = bendahara.page.locator('tr[data-payment-row]');
    await expect(paymentRow).toHaveCount(1);
    const paymentForm = paymentRow.locator('form[data-payment-form]:not([data-settlement-form])');
    await paymentForm.locator('[data-payment-state]').selectOption('paid');
    await paymentForm.locator('[name="payment_date"]').fill(new Date().toISOString().slice(0, 10));
    await paymentForm.locator('[name="transaction_reference"]').fill(payrollTxRef);
    await paymentForm.locator('[name="proof"]').setInputFiles({
      name: 'hris75-payroll-proof.pdf',
      mimeType: 'application/pdf',
      buffer: syntheticPdfBuffer
    });
    const payRecPromise = bendahara.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Payment-Record')
    );
    await paymentForm.locator('[type="submit"]').click();
    await assertMutation(payRecPromise, 'HRD-Payroll-Payment-Record', { parsePayload: false });
    await expect(bendahara.page.locator('#payrollPaymentMessage')).toContainText(/berhasil dicatat/i);

    await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
    await expect(paymentRow.locator('[data-payment-status]')).toContainText('Sudah dibayar');
    await expect(paymentRow).toContainText(payrollTxRef);

    // -------------------------------------------------------------------------
    // 8. Same-Period Final Revision (post_final_correction -> Reopen -> Rev #3 -> Finalization #2)
    // -------------------------------------------------------------------------
    await openHtmlPage(admin.page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
    const adminPostFinalCsrf = await extractCsrfToken(admin.page);
    const postFinalAdj = await postJsonForm(admin.context, baseURL, 'HRD-Payroll-Adjustment-Create', {
      _hrd_csrf: adminPostFinalCsrf,
      period_id: String(periodId),
      employee_id: String(employeeId),
      adjustment_type: 'post_final_correction',
      direction: 'earning',
      amount: '50000.00',
      reason: 'Koreksi pasca-final periode sama E2E #75',
      evidence_reference: `DOC-REV-E2E75-${runTag}`,
      source_reference: `PAYROLL-REV-E2E75-${runTag}`,
      reference_payroll_id: String(referencePayrollId)
    });
    const postFinalAdjId = Number(postFinalAdj.data.id);
    expect(postFinalAdjId).toBeGreaterThan(0);

    await openHtmlPage(bendahara.page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
    const bendaharaRev3Csrf = await extractCsrfToken(bendahara.page);
    await postJsonForm(bendahara.context, baseURL, 'HRD-Payroll-Adjustment-Review', {
      _hrd_csrf: bendaharaRev3Csrf,
      id: String(postFinalAdjId),
      decision: 'accepted',
      version: '1',
      reason: 'Disetujui untuk revisi final periode sama E2E #75'
    });

    const recalcRev3 = await postJsonForm(bendahara.context, baseURL, 'HRD-Payroll-Recalculate', {
      _hrd_csrf: bendaharaRev3Csrf,
      period_id: String(periodId),
      expected_revision: '2'
    });
    expect(recalcRev3.data.status).toBe('complete');

    await openHtmlPage(admin.page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
    const submitBtn2 = admin.page.locator('#SubmitApproval');
    await expect(submitBtn2).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const subPromise2 = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Review-Submit')
    );
    await submitBtn2.click();
    const sub2 = await assertMutation(subPromise2, 'HRD-Payroll-Review-Submit');
    const requestId2 = Number(sub2.data.request_id);
    expect(requestId2).toBeGreaterThan(requestId1);

    await approvePayroll(bendahara, baseURL, periodId, requestId2);
    await approvePayroll(pimpinan, baseURL, periodId, requestId2);

    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll');
    const finBtn2 = admin.page.locator(`.finalize-payroll[data-id="${periodId}"]`);
    await expect(finBtn2).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const finPromise2 = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Finalize')
    );
    await finBtn2.click();
    const fin2 = await assertMutation(finPromise2, 'HRD-Payroll-Finalize');
    expect(Number(fin2.data.finalization_id)).toBeGreaterThan(finalizationId1);

    // -------------------------------------------------------------------------
    // 9. December Temporary Normal-Rate End-to-End (Calculate -> Approve -> Finalize)
    // -------------------------------------------------------------------------
    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll');
    const decCsrf = await extractCsrfToken(admin.page);
    const decCalc = await postJsonForm(admin.context, baseURL, 'HRD-Payroll-Calculate', {
      _hrd_csrf: decCsrf,
      id: String(decemberPeriodId)
    });
    expect(decCalc.data.status).toBe('complete');

    await openHtmlPage(admin.page, baseURL, `HRD-Payroll-Review?period_id=${decemberPeriodId}`);
    const decSubmitBtn = admin.page.locator('#SubmitApproval');
    await expect(decSubmitBtn).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const decSubPromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Review-Submit')
    );
    await decSubmitBtn.click();
    const decSub = await assertMutation(decSubPromise, 'HRD-Payroll-Review-Submit');
    const decRequestId = Number(decSub.data.request_id);
    expect(decRequestId).toBeGreaterThan(0);

    await approvePayroll(bendahara, baseURL, decemberPeriodId, decRequestId);
    await approvePayroll(pimpinan, baseURL, decemberPeriodId, decRequestId);

    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll');
    const decFinBtn = admin.page.locator(`.finalize-payroll[data-id="${decemberPeriodId}"]`);
    await expect(decFinBtn).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const decFinPromise = admin.page.waitForResponse(res =>
      res.request().method() === 'POST' && res.url().includes('HRD-Payroll-Finalize')
    );
    await decFinBtn.click();
    const decFin = await assertMutation(decFinPromise, 'HRD-Payroll-Finalize');
    expect(Number(decFin.data.finalization_id)).toBeGreaterThan(0);
  } finally {
    await Promise.all(contexts.map(context => context.close()));
  }
});

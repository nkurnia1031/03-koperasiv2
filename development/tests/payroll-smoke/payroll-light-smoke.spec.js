'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { test, expect } = require('@playwright/test');
const { maskPayrollUatAmounts, readPayrollUatJson } = require('../uat/payroll-uat-fixture');

const developmentRoot = path.resolve(__dirname, '../..');
const authRoot = path.join(developmentRoot, 'tests', 'browser', '.auth');
const disposableSchemaConfirmation = 'KJPPT_28B_DISPOSABLE_ONLY';
const authStates = {
  admin: ['PAYROLL_UAT_ADMIN_AUTH_FILE', 'tests/browser/.auth/payroll-56-admin.json'],
  bendahara: ['PAYROLL_UAT_BENDAHARA_AUTH_FILE', 'tests/browser/.auth/payroll-56-bendahara.json'],
  employee: ['PAYROLL_UAT_DENIED_AUTH_FILE', 'tests/browser/.auth/payroll-56-employee.json'],
  pimpinan: ['PAYROLL_UAT_PIMPINAN_AUTH_FILE', 'tests/browser/.auth/payroll-56-pimpinan.json']
};

function isWithin(child, parent) {
  const relative = path.relative(parent, child);
  return relative !== '' && relative !== '..' && !relative.startsWith(`..${path.sep}`) && !path.isAbsolute(relative);
}

function loadSmokeFixture() {
  const runId = process.env.GITHUB_RUN_ID || '';
  const runAttempt = process.env.GITHUB_RUN_ATTEMPT || '';
  const targetSchema = process.env.PAYROLL_UAT_TARGET_SCHEMA || '';
  const expectedSchema = `kjppt_28b_uat_ci_${runId}_${runAttempt}`;
  let baseURL;
  try {
    baseURL = new URL(process.env.E2E_BASE_URL || '');
  } catch (_) {
    throw new Error('Payroll #56 smoke requires its guarded local GitHub Actions fixture.');
  }

  if (
    process.env.GITHUB_ACTIONS !== 'true' ||
    process.env.PAYROLL_UAT_CI !== '1' ||
    process.env.PAYROLL_UAT_LIGHT_SMOKE !== '1' ||
    process.env.PAYROLL_UAT_AUTH_SCOPE !== '56' ||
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
    throw new Error('Payroll #56 smoke requires its guarded local GitHub Actions fixture.');
  }

  const runnerTemp = fs.realpathSync(process.env.RUNNER_TEMP || '');
  const configuredFixture = process.env.PAYROLL_UAT_FIXTURE_FILE || '';
  if (!configuredFixture || fs.lstatSync(configuredFixture).isSymbolicLink()) {
    throw new Error('The payroll #56 fixture must be a regular file in runner temp.');
  }
  const fixturePath = fs.realpathSync(configuredFixture);
  if (path.basename(fixturePath) !== 'payroll-uat-fixture.json' || path.dirname(fixturePath) !== runnerTemp) {
    throw new Error('The payroll #56 fixture must be a regular file in runner temp.');
  }

  const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
  if (!fixture || typeof fixture !== 'object' || Array.isArray(fixture)) {
    throw new Error('The payroll #56 fixture is invalid.');
  }
  for (const name of ['period_id', 'employee_id', 'PAYROLL56_ATTENDANCE_ID', 'PAYROLL56_OVERTIME_ID', 'PAYROLL56_ANNUAL_LEAVE_REQUEST_ID', 'PAYROLL56_ANNUAL_LEAVE_DAY_ID', 'PAYROLL56_SICK_PERMISSION_ID', 'PAYROLL56_UNPAID_PERMISSION_ID']) {
    if (!Number.isSafeInteger(Number(fixture[name])) || Number(fixture[name]) < 1) {
      throw new Error(`The payroll #56 fixture is missing ${name}.`);
    }
  }
  for (const name of ['PAYROLL56_ATTENDANCE_DATE', 'PAYROLL56_ANNUAL_LEAVE_DATE', 'PAYROLL56_SICK_PERMISSION_DATE', 'PAYROLL56_UNPAID_PERMISSION_DATE']) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(String(fixture[name] || ''))) {
      throw new Error(`The payroll #56 fixture is missing ${name}.`);
    }
  }

  return fixture;
}

function authStatePath(role) {
  const [environmentName, expectedRelativePath] = authStates[role] || [];
  const configuredPath = process.env[environmentName] || '';
  if (configuredPath !== expectedRelativePath) {
    throw new Error(`The payroll #56 ${role} session is outside its fixed fixture path.`);
  }

  const resolved = path.resolve(developmentRoot, configuredPath);
  const authDirectory = fs.realpathSync(authRoot);
  const realFile = fs.realpathSync(resolved);
  if (!isWithin(realFile, authDirectory) || fs.lstatSync(resolved).isSymbolicLink()) {
    throw new Error(`The payroll #56 ${role} session is outside tests/browser/.auth.`);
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
  expect(response.status(), `${route} response category: ${responseStatusCategory(response.status())}`).toBe(200);
  expect(response.headers()['content-type'] || '', `${route} response category: ${responseStatusCategory(response.status())}; response type is not HTML`).toMatch(/text\/html/i);
  return response;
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

function responseStatusCategory(status) {
  if (status === 200) return 'success';
  if (status === 401 || status === 403) return 'access_denied';
  if (status === 409) return 'business_conflict';
  if (status === 419) return 'csrf_rejected';
  if (status === 422) return 'validation_rejected';
  if (status >= 500) return 'server_error';
  if (status >= 300 && status < 400) return 'redirected';
  return 'unexpected_response';
}

function safePayrollResponseErrorCode(payload) {
  const message = String(payload?.message || '');
  if (message === 'Data pengajuan approval tidak valid.') return 'invalid_submission_data';
  if (message === 'Workflow untuk jenis pengajuan ini belum tersedia.') return 'workflow_definition_missing';
  return 'unclassified_application_error';
}

function safeMalformedJsonBodyCategory(text) {
  if (typeof text !== 'string') return 'unavailable';
  if (text.trim() === '') return 'empty';
  if (/(?:PHP\s+)?(?:Warning|Deprecated|Notice|Fatal error|Parse error)\b/i.test(text)) {
    return 'php_diagnostic_text';
  }
  if (/^\s*(?:<!doctype\s+html|<html\b|<br\b)/i.test(text)) return 'html_markup';
  if (/^\s*[\[{]/.test(text)) return 'json_shaped_invalid';
  return 'other_text';
}

async function assertMutation(responsePromise, route, { parsePayload = true } = {}) {
  const response = await responsePromise;
  expect(response.request().method()).toBe('POST');
  expect(new URL(response.url()).pathname).toContain(route);
  const status = response.status();
  const category = responseStatusCategory(status);
  const contentType = response.headers()['content-type'] || '';
  const contentTypeCategory = /application\/json/i.test(contentType)
    ? 'json'
    : (/text\/html/i.test(contentType) ? 'html' : (contentType === '' ? 'missing' : 'other'));
  const requestId = response.headers()['x-payroll-uat-debug-request-id'] || '';
  const safeRequestId = /^[a-f0-9]{16}$/.test(requestId) ? requestId : 'unavailable';
  if (!parsePayload) {
    expect(safeRequestId, `${route} response could not be correlated to its CI server diagnostic`).toMatch(/^[a-f0-9]{16}$/);
    expect(status, `${route} response category: ${category}; diagnostic request id: ${safeRequestId}`).toBe(200);
    expect(contentType, `${route} response category: ${category}; response type is not JSON; diagnostic request id: ${safeRequestId}`).toMatch(/application\/json/i);
    return safeRequestId;
  }

  let payload;
  let responseText = null;
  try {
    responseText = await response.text();
    payload = JSON.parse(responseText);
    maskPayrollUatAmounts(payload);
  } catch (_) {
    const errorCode = status === 200 ? 'malformed_success_json' : 'malformed_error_json';
    const bodyCategory = safeMalformedJsonBodyCategory(responseText);
    const failureContext = `${route} response category: ${category}; safe error code: ${errorCode}; body category: ${bodyCategory}; content type category: ${contentTypeCategory}; diagnostic request id: ${safeRequestId}`;
    expect(safeRequestId, `${route} response could not be correlated to its CI server diagnostic`).toMatch(/^[a-f0-9]{16}$/);
    expect(status, failureContext).toBe(200);
    throw new Error(`${failureContext}.`);
  }

  const failureCode = status === 200 ? '' : `; safe error code: ${safePayrollResponseErrorCode(payload)}`;
  expect(status, `${route} response category: ${category}${failureCode}`).toBe(200);
  expect(response.headers()['content-type'] || '', `${route} response category: ${category}; response type is not JSON`).toMatch(/application\/json/i);
  expect(payload.status).toBe(true);
  return payload;
}

async function approvePayroll(context, baseURL, periodId, requestId) {
  const page = context.page;
  const route = `HRD-Payroll-Review?period_id=${periodId}`;
  await openHtmlPage(page, baseURL, route);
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

test('one synthetic payroll journey carries approved sources through final slip and manual payment', async ({ browser, baseURL }) => {
  const fixture = loadSmokeFixture();
  const periodId = Number(fixture.period_id);
  const employeeId = Number(fixture.employee_id);
  const contexts = [];

  try {
    const admin = await openRole(browser, baseURL, 'admin');
    contexts.push(admin.context);
    const bendahara = await openRole(browser, baseURL, 'bendahara');
    contexts.push(bendahara.context);
    const pimpinan = await openRole(browser, baseURL, 'pimpinan');
    contexts.push(pimpinan.context);
    const employee = await openRole(browser, baseURL, 'employee');
    contexts.push(employee.context);

    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll');
    const calculateButton = admin.page.locator(`.calculate-payroll[data-id="${periodId}"]`);
    await expect(calculateButton).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const calculateResponsePromise = admin.page.waitForResponse(response =>
      response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Calculate')
    );
    await calculateButton.click();
    const calculation = await assertMutation(calculateResponsePromise, 'HRD-Payroll-Calculate');
    expect(calculation.data.status).toBe('complete');
    await expect(admin.page.locator('#payrollMessage')).toContainText(/Payroll draft dihitung/i);

    const review = await readReview(admin.context, baseURL, periodId);
    expect(Number(review.period.id)).toBe(periodId);
    expect(review.rows).toHaveLength(1);
    const payrollRow = review.rows.find(row => Number(row.payroll.employee_id) === employeeId);
    expect(payrollRow).toBeTruthy();
    const preview = payrollRow.preview?.adjusted;
    const blockerCodes = Array.isArray(preview?.blockers)
      ? preview.blockers.map(blocker => String(blocker?.code || 'unknown_blocker'))
      : ['review_preview_blockers_unavailable'];
    expect(blockerCodes, `Payroll review blocker codes: ${blockerCodes.join(', ')}`).toEqual([]);
    expect(preview?.can_finalize).toBe(true);
    const paidTime = payrollRow.input.quantity_sources.paid_minutes.source_metadata.paid_time;
    expect(paidTime.sources).toMatchObject({ attendance: 480, leave: 480, permission: 480 });
    expect(Number(paidTime.paid_minutes)).toBe(1440);
    expect(paidTime.source_ids.map(Number)).toEqual(expect.arrayContaining([
      Number(fixture.PAYROLL56_ATTENDANCE_ID),
      Number(fixture.PAYROLL56_ANNUAL_LEAVE_REQUEST_ID),
      Number(fixture.PAYROLL56_ANNUAL_LEAVE_DAY_ID),
      Number(fixture.PAYROLL56_SICK_PERMISSION_ID),
      Number(fixture.PAYROLL56_UNPAID_PERMISSION_ID)
    ]));
    const paidDay = date => paidTime.days.find(day => day.date === date);
    const attendanceDay = paidDay(fixture.PAYROLL56_ATTENDANCE_DATE);
    const leaveDay = paidDay(fixture.PAYROLL56_ANNUAL_LEAVE_DATE);
    const sickDay = paidDay(fixture.PAYROLL56_SICK_PERMISSION_DATE);
    const unpaidDay = paidDay(fixture.PAYROLL56_UNPAID_PERMISSION_DATE);
    expect(attendanceDay).toBeTruthy();
    expect(leaveDay).toBeTruthy();
    expect(sickDay).toBeTruthy();
    expect(unpaidDay).toBeTruthy();
    expect(attendanceDay.attendance_minutes).toBe(480);
    expect(attendanceDay.source_ids.map(Number)).toContain(Number(fixture.PAYROLL56_ATTENDANCE_ID));
    expect(leaveDay.leave_minutes).toBe(480);
    expect(leaveDay.source_ids.map(Number)).toEqual(expect.arrayContaining([
      Number(fixture.PAYROLL56_ANNUAL_LEAVE_REQUEST_ID),
      Number(fixture.PAYROLL56_ANNUAL_LEAVE_DAY_ID)
    ]));
    expect(sickDay.permission_minutes).toBe(480);
    expect(sickDay.source_ids.map(Number)).toContain(Number(fixture.PAYROLL56_SICK_PERMISSION_ID));
    expect(unpaidDay.permission_minutes).toBe(0);
    expect(unpaidDay.source_ids.map(Number)).toContain(Number(fixture.PAYROLL56_UNPAID_PERMISSION_ID));
    const overtime = payrollRow.input.quantity_sources.approved_overtime_hours_previous_month;
    expect(Number(overtime.quantity)).toBeGreaterThan(0);
    expect(overtime.source_ids.map(Number)).toContain(Number(fixture.PAYROLL56_OVERTIME_ID));

    await openHtmlPage(admin.page, baseURL, `HRD-Payroll-Review?period_id=${periodId}`);
    const submitApproval = admin.page.locator('#SubmitApproval');
    await expect(submitApproval).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const submitResponsePromise = admin.page.waitForResponse(response =>
      response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Review-Submit')
    );
    await submitApproval.click();
    const submission = await assertMutation(submitResponsePromise, 'HRD-Payroll-Review-Submit');
    const requestId = Number(submission.data.request_id);
    expect(Number.isSafeInteger(requestId) && requestId > 0).toBe(true);
    await expect(admin.page.locator('#reviewMessage')).toContainText(/dikirim ke alur/i);

    await approvePayroll(bendahara, baseURL, periodId, requestId);
    await approvePayroll(pimpinan, baseURL, periodId, requestId);

    await openHtmlPage(admin.page, baseURL, 'HRD-Payroll');
    const finalizeButton = admin.page.locator(`.finalize-payroll[data-id="${periodId}"]`);
    await expect(finalizeButton).toBeVisible();
    admin.page.once('dialog', dialog => dialog.accept());
    const finalizeResponsePromise = admin.page.waitForResponse(response =>
      response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Finalize')
    );
    await finalizeButton.click();
    const finalization = await assertMutation(finalizeResponsePromise, 'HRD-Payroll-Finalize');
    expect(Number(finalization.data.finalization_id)).toBeGreaterThan(0);
    await expect(admin.page.locator('#payrollMessage')).toContainText(/berhasil difinalkan/i);

    await openHtmlPage(employee.page, baseURL, `HRD-Payroll-My-Slip?period_id=${periodId}`);
    await expect(employee.page.getByRole('heading', { name: 'Detail Slip Gaji', exact: true })).toBeVisible();
    await expect(employee.page.getByText(/Status slip:/)).toBeVisible();
    await expect(employee.page.getByText(/\bFinal\b/)).toBeVisible();
    await expect(employee.page.getByText('Belum dicatat', { exact: true })).toBeVisible();

    await openHtmlPage(bendahara.page, baseURL, `HRD-Payroll-Payments?period_id=${periodId}`);
    const paymentRow = bendahara.page.locator('tr[data-payment-row]');
    await expect(paymentRow).toHaveCount(1);
    const paymentForm = paymentRow.locator('form[data-payment-form]:not([data-settlement-form])');
    await expect(paymentForm).toBeVisible();
    await paymentForm.locator('[data-payment-state]').selectOption('paid');
    await expect(paymentForm.locator('[data-paid-fields]')).toBeVisible();
    await paymentForm.locator('[name="payment_date"]').fill(new Date().toISOString().slice(0, 10));
    await paymentForm.locator('[name="transaction_reference"]').fill(`PAYROLL56-E2E-${process.env.GITHUB_RUN_ID}-${process.env.GITHUB_RUN_ATTEMPT}`);
    await paymentForm.locator('[name="proof"]').setInputFiles({
      name: 'payroll56-synthetic-proof.pdf',
      mimeType: 'application/pdf',
      buffer: Buffer.from('%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF\n')
    });
    const paymentResponsePromise = bendahara.page.waitForResponse(response =>
      response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Payment-Record')
    );
    await paymentForm.locator('[type="submit"]').click();
    // The payment page parses this response in its own fetch handler before navigating;
    // verify the response metadata here and the success feedback/persisted state below.
    const paymentRequestId = await assertMutation(paymentResponsePromise, 'HRD-Payroll-Payment-Record', { parsePayload: false });
    await expect(
      bendahara.page.locator('#payrollPaymentMessage'),
      `Payment success feedback missing; diagnostic request id: ${paymentRequestId}`
    ).toContainText(/Pembayaran payroll berhasil dicatat/i);

    const refreshedPaymentPage = await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
    expect(refreshedPaymentPage).not.toBeNull();
    expect(refreshedPaymentPage.request().method()).toBe('GET');
    expect(refreshedPaymentPage.status()).toBe(200);
    expect(refreshedPaymentPage.headers()['content-type'] || '').toMatch(/text\/html/i);
    await expect(paymentRow.locator('[data-payment-status]')).toContainText('Sudah dibayar');
    await expect(paymentRow.locator('[data-payment-proof] a')).toBeVisible();
    await expect(paymentRow.locator('form[data-payment-form]')).toHaveCount(0);
    await expect(paymentRow).toContainText(`PAYROLL56-E2E-${process.env.GITHUB_RUN_ID}-${process.env.GITHUB_RUN_ATTEMPT}`);
  } finally {
    await Promise.all(contexts.map(context => context.close()));
  }
});

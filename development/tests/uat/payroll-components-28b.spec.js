const { createHash } = require('crypto');
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('../browser/helpers/page-health');
const { loadPayrollUatFixture, readPayrollUatJson } = require('./payroll-uat-fixture');

const developmentRoot = path.resolve(__dirname, '../..');
const authRoot = path.resolve(__dirname, '../browser/.auth');
const disposableDatabaseConfirmation = 'KJPPT_28B_DISPOSABLE_ONLY';

const payrollUatFixture = loadPayrollUatFixture();
const employeeQuery = String(payrollUatFixture.employee_query || '');
const periodId = Number(payrollUatFixture.period_id || 0);
const employeeId = Number(payrollUatFixture.employee_id || 0);
const assignmentComponentId = Number(payrollUatFixture.component_id || 0);
const syntheticAssignmentAmount = String(payrollUatFixture.create_amount || '').trim();
const revisedAssignmentAmount = String(payrollUatFixture.edit_amount || '').trim();

test.describe('Payroll component checklist 28B @28b', () => {
  test.describe.configure({ mode: 'serial' });

  function authState(role) {
    const defaults = {
      admin: 'tests/browser/.auth/admin.json',
      bendahara: 'tests/browser/.auth/payroll-28b-bendahara.json',
      denied: 'tests/browser/.auth/payroll-28b-employee-denied.json'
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
    if (!process.env.PAYROLL_UAT_FIXTURE_FILE) missing.push('PAYROLL_UAT_FIXTURE_FILE');
    if (process.env.PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA !== disposableDatabaseConfirmation) {
      missing.push(`PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA=${disposableDatabaseConfirmation}`);
    }
    if (!Number.isSafeInteger(periodId) || periodId < 1) missing.push('PAYROLL_UAT_PERIOD_ID');
    if (!Number.isSafeInteger(employeeId) || employeeId < 1) missing.push('PAYROLL_UAT_EMPLOYEE_ID');
    if (!Number.isSafeInteger(assignmentComponentId) || assignmentComponentId < 1) missing.push('PAYROLL_UAT_COMPONENT_ID');
    if (!employeeQuery.trim()) missing.push('PAYROLL_UAT_EMPLOYEE_QUERY');
    if (!/^\d+(?:\.\d{1,2})?$/.test(syntheticAssignmentAmount)) missing.push('PAYROLL_UAT_SYNTHETIC_AMOUNT');
    if (!/^\d+(?:\.\d{1,2})?$/.test(revisedAssignmentAmount)) missing.push('PAYROLL_UAT_SYNTHETIC_EDIT_AMOUNT');
    if (syntheticAssignmentAmount === revisedAssignmentAmount) missing.push('different synthetic create/edit amount values');

    for (const role of ['admin', 'bendahara', 'denied']) {
      const statePath = authState(role);
      if (!fs.existsSync(statePath)) missing.push(`${role} session state under tests/browser/.auth`);
    }

    if (missing.length > 0) {
      throw new Error(`BLOCKED: prepare the isolated 28B UAT prerequisites: ${missing.join(', ')}.`);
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
    const url = new URL(`HRD-Payroll-Review-Api?period_id=${periodId}`, baseURL).toString();
    const response = await context.request.get(
      url,
      { headers: { Accept: 'application/json' } }
    );
    expect(response.url()).toBe(url);
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);

    const payload = await readPayrollUatJson(response);
    expect(payload.status).toBe(true);
    return payload.data;
  }

  async function readCatalog(context, page, baseURL) {
    const root = page.locator('[data-payroll-components]');
    const endpoint = await root.getAttribute('data-catalog-api');
    expect(endpoint).toBeTruthy();
    const url = new URL(endpoint, baseURL).toString();
    const response = await context.request.get(url, {
      headers: { Accept: 'application/json' }
    });
    expect(response.url()).toBe(url);
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
    const payload = await readPayrollUatJson(response);
    expect(payload.status).toBe(true);
    const clientCatalog = await page.evaluate(() => window.KJPPT_SALARY_CATALOG || {});
    return {
      ...payload.data,
      formula_definitions: clientCatalog.formula_definitions || {},
      quantity_source_labels: clientCatalog.quantity_source_labels || {}
    };
  }

  async function readEmployeeAssignments(context, page, baseURL) {
    const root = page.locator('[data-payroll-components]');
    const endpoint = await root.getAttribute('data-assignment-api');
    expect(endpoint).toBeTruthy();
    const url = new URL(`${endpoint}?employee_id=${employeeId}`, baseURL).toString();
    const response = await context.request.get(
      url,
      { headers: { Accept: 'application/json' } }
    );
    expect(response.url()).toBe(url);
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
    const payload = await readPayrollUatJson(response);
    expect(payload.status).toBe(true);
    return payload.data;
  }

  async function locatorByAttribute(page, selector, attribute, value) {
    const matchingIndexes = await page.locator(selector).evaluateAll((elements, lookup) =>
      elements.reduce((indexes, element, index) => {
        if (element.getAttribute(lookup.attribute) === String(lookup.value)) indexes.push(index);
        return indexes;
      }, []),
    { attribute, value: String(value) });
    expect(matchingIndexes).toHaveLength(1);
    return page.locator(selector).nth(matchingIndexes[0]);
  }

  async function assignmentDetailItem(page, assignmentId) {
    const items = page.locator('.kj-employee-detail-item');
    const matchingIndexes = await items.evaluateAll((elements, id) =>
      elements.reduce((indexes, element, index) => {
        const matches = Array.from(element.querySelectorAll('[data-assignment-id]'))
          .some(action => action.getAttribute('data-assignment-id') === String(id));
        if (matches) indexes.push(index);
        return indexes;
      }, []),
    String(assignmentId));
    expect(matchingIndexes).toHaveLength(1);
    return items.nth(matchingIndexes[0]);
  }

  async function openOverviewForSyntheticEmployee(page, baseURL) {
    const response = await test.step('Buka halaman komponen payroll', () =>
      page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' })
    );
    await test.step('Verifikasi response HTML halaman komponen', async () => {
      await expectHealthyHtmlPage(page, response, /\/HRD-Payroll-Components(?:$|[?#])/);
      expect(response.request().method()).toBe('GET');
      expect(response.status()).toBe(200);
    });

    const search = page.locator('#payrollOverviewSearch');
    const searchButton = page.locator('#payrollOverviewSearchButton');
    const overviewApi = await page.locator('[data-payroll-components]').getAttribute('data-overview-api');
    expect(overviewApi).toBeTruthy();
    await test.step('Isi pencarian karyawan synthetic', () => search.fill(employeeQuery));
    const overviewResponsePromise = page.waitForResponse(candidate =>
      candidate.request().method() === 'GET' && candidate.url().includes(overviewApi)
    );
    await test.step('Pindahkan fokus keyboard ke tombol pencarian', async () => {
      await search.press('Tab');
      await expect(searchButton).toBeFocused();
      expect(await searchButton.evaluate(element => element.matches(':focus-visible'))).toBe(true);
    });
    await test.step('Kirim pencarian dengan keyboard', () => searchButton.press('Enter'));

    const overviewResponse = await test.step('Terima response API ringkasan karyawan', () => overviewResponsePromise);
    const overviewPayload = await test.step('Verifikasi response JSON dan karyawan synthetic', async () => {
      expect(overviewResponse.status()).toBe(200);
      expect(overviewResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const payload = await readPayrollUatJson(overviewResponse);
      expect(payload.status).toBe(true);
      expect((payload.data.items || []).some(employee => Number(employee.id) === employeeId)).toBe(true);
      return payload;
    });
    return overviewPayload.data;
  }

  async function openSyntheticEmployeeDetails(page) {
    return test.step('Buka rincian komponen karyawan synthetic', async () => {
      const detailButton = await locatorByAttribute(page, '.toggle-employee-detail:visible', 'data-employee-id', employeeId);
      await expect(detailButton).toBeVisible();
      const targetId = await detailButton.getAttribute('data-detail-target');
      expect(Boolean(targetId)).toBe(true);
      await detailButton.focus();
      await page.keyboard.press('Enter');
      await expect(detailButton).toHaveAttribute('aria-expanded', 'true');
      const detail = await locatorByAttribute(page, '.kj-overview-detail-content:visible', 'id', targetId);
      await expect(detail).toBeVisible();
      await expect(detail).toHaveAttribute('data-loaded', '1');
      return detail;
    });
  }

  async function expectRejectedJson(responsePromise, expectedMessage, expectedUrl) {
    const response = await responsePromise;
    expect(response.url()).toBe(expectedUrl);
    expect(response.status()).toBeGreaterThanOrEqual(400);
    expect(response.status()).toBeLessThan(500);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
    const payload = await readPayrollUatJson(response);
    expect(payload.status).not.toBe(true);
    expect(payload.message || '').toMatch(expectedMessage);
    return payload;
  }

  function snapshotFingerprint(review) {
    const snapshotRows = (review.rows || []).map(row => ({
      payroll: row.payroll,
      input: row.input
    }));
    return createHash('sha256').update(JSON.stringify(snapshotRows)).digest('hex');
  }

  function addDays(isoDate, count) {
    const value = new Date(`${isoDate}T00:00:00Z`);
    value.setUTCDate(value.getUTCDate() + count);
    return value.toISOString().slice(0, 10);
  }

  function middleDate(startDate, endDate) {
    const start = new Date(`${startDate}T00:00:00Z`).getTime();
    const end = new Date(`${endDate}T00:00:00Z`).getTime();
    return new Date(start + Math.floor((end - start) / 2)).toISOString().slice(0, 10);
  }

  function todayInJakarta() {
    const values = Object.fromEntries(
      new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
      }).formatToParts(new Date()).map(part => [part.type, part.value])
    );
    return `${values.year}-${values.month}-${values.day}`;
  }

  async function expectJsonMutation(responsePromise, expectedEnabled) {
    const response = await responsePromise;
    expect(response.request().method()).toBe('POST');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
    const payload = await readPayrollUatJson(response);
    expect(payload.status).toBe(true);
    expect(payload.data.is_enabled).toBe(expectedEnabled);
    expect(typeof payload.message).toBe('string');
    return payload;
  }

  test('Bendahara can inspect the synthetic employee summary and details', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'bendahara');
    const runtimeErrors = monitorRuntimeErrors(page);

    try {
      await openOverviewForSyntheticEmployee(page, baseURL);
      const root = page.locator('[data-payroll-components]');
      await expect(root).toHaveAttribute('data-can-manage-components', '1');
      await expect(root).toHaveAttribute('data-can-manage-assignments', '1');

      const employeeDetail = await openSyntheticEmployeeDetails(page);
      const [catalog, assignmentSummary] = await Promise.all([
        readCatalog(context, page, baseURL),
        readEmployeeAssignments(context, page, baseURL)
      ]);
      const detailItems = employeeDetail.locator('.kj-employee-detail-item');
      expect(await detailItems.count()).toBeGreaterThan(0);
      const editButton = employeeDetail.locator('.edit-employee-assignment').first();
      await expect(editButton).toBeVisible();
      const editableItem = editButton.locator('xpath=../..');
      await expect(editableItem).toBeVisible();
      const displayedAssignmentId = await editButton.getAttribute('data-assignment-id');
      const displayedAssignment = (assignmentSummary.assignments || []).find(assignment =>
        String(assignment.id) === String(displayedAssignmentId)
      );
      expect(Boolean(displayedAssignment)).toBe(true);

      const formulaType = String(displayedAssignment.formula_type || String(displayedAssignment.formula_key || 'fixed_monthly').split(':')[0]);
      const formula = (catalog.formula_definitions || {})[formulaType] || {};
      const quantitySource = (catalog.quantity_source_labels || {})[displayedAssignment.quantity_source_code]
        || displayedAssignment.quantity_source_code
        || 'sumber HRIS tervalidasi';
      const baseComponent = (catalog.components || []).find(component =>
        component.code === displayedAssignment.base_component_code || component.component_code === displayedAssignment.base_component_code
      );
      const formulaDescription = String(formula.description || 'Formula tersimpan pada katalog komponen')
        .replace(/\{quantity_source\}/g, quantitySource)
        .replace(/\{base_component\}/g, baseComponent
          ? (baseComponent.name || baseComponent.component_name || displayedAssignment.base_component_code)
          : (displayedAssignment.base_component_code || 'komponen dasar'));
      const formulaBasis = editableItem.locator('.kj-employee-detail-main small').nth(0);
      await expect(formulaBasis).toHaveText(formulaDescription);

      const effectiveStatus = editableItem.locator('.kj-employee-detail-main small').nth(1);
      const effectiveStatusText = (await effectiveStatus.textContent()).trim();
      expect(effectiveStatusText).toContain('Efektif');
      expect(effectiveStatusText).toContain(String(displayedAssignment.effective_from).slice(0, 4));
      expect(effectiveStatusText).toMatch(displayedAssignment.status === 'active' ? /Aktif/ : /Diarsipkan/);

      const displayedAmount = (await editableItem.locator('.kj-employee-detail-main b').textContent()).trim();
      expect(/\d/.test(displayedAmount)).toBe(true);
      expect(Number.isFinite(Number(displayedAssignment.amount))).toBe(true);
      await expect(editableItem.locator('.edit-employee-assignment')).toBeVisible();

      for (const viewport of [
        { width: 1440, height: 900 },
        { width: 1024, height: 768 },
        { width: 390, height: 844 },
        { width: 360, height: 800 }
      ]) {
        await page.setViewportSize(viewport);
        await expectNoHorizontalOverflow(page);
        const search = page.locator('#payrollOverviewSearch');
        const searchButton = page.locator('#payrollOverviewSearchButton');
        await search.focus();
        await page.keyboard.press('Tab');
        await expect(searchButton).toBeFocused();
        expect(await searchButton.evaluate(element => element.matches(':focus-visible'))).toBe(true);
      }

      expect(runtimeErrors, 'Halaman komponen gaji tidak boleh menghasilkan error runtime.').toEqual([]);
    } finally {
      await context.close().catch(() => {});
    }
  });

  test('employee overview renders loading, empty, and server-error states', async ({ browser, baseURL }, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chrome', 'State loading/kosong/error diperiksa satu kali pada project desktop.');
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'bendahara');
    const endpointPattern = /HRD-(?:Payroll-Employee|Karyawan-Salary)-Overview-Api/;

    try {
      let releaseInitialResponse;
      let markInitialRequest;
      const initialResponseGate = new Promise(resolve => { releaseInitialResponse = resolve; });
      const initialRequestSeen = new Promise(resolve => { markInitialRequest = resolve; });
      let initialRequestHandled = false;

      await page.route(endpointPattern, async route => {
        if (initialRequestHandled) {
          await route.continue();
          return;
        }
        initialRequestHandled = true;
        markInitialRequest();
        await initialResponseGate;
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({
            status: true,
            data: { items: [], total: 0, offset: 0, limit: 25, as_of: '2026-10-17' }
          })
        });
      });

      const pageResponse = await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, pageResponse, /\/HRD-Payroll-Components(?:$|[?#])/);
      await initialRequestSeen;
      await expect(page.locator('#payrollOverviewStatus')).toHaveText('Memuat ringkasan karyawan...');
      await expect(page.locator('#payrollOverviewSearchButton')).toBeDisabled();

      const initialResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'GET' && endpointPattern.test(response.url())
      );
      releaseInitialResponse();
      const emptyResponse = await initialResponsePromise;
      expect(emptyResponse.status()).toBe(200);
      expect(emptyResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      await expect(page.locator('#payrollOverviewTableBody')).toContainText('Belum ada karyawan aktif.');
      await expect(page.locator('#payrollOverviewSearchButton')).toBeEnabled();

      await page.unroute(endpointPattern);
      await page.route(endpointPattern, route => route.fulfill({
        status: 503,
        contentType: 'application/json',
        body: JSON.stringify({ status: false, message: 'Ringkasan gagal dimuat.' })
      }));
      await page.locator('#payrollOverviewSearch').fill('UAT-OVERVIEW-ERROR');
      const errorResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'GET' && endpointPattern.test(response.url())
      );
      await page.locator('#payrollOverviewSearchButton').click();
      const errorResponse = await errorResponsePromise;
      expect(errorResponse.status()).toBe(503);
      expect(errorResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      await expect(page.locator('#payrollOverviewStatus')).toHaveText('Ringkasan karyawan tidak dapat dimuat.');
      await expect(page.locator('#payrollOverviewTableBody')).toContainText('Ringkasan gagal dimuat.');
      await expect(page.locator('#payrollComponentsMessage')).toHaveClass(/alert-danger/);
      await expect(page.locator('#payrollComponentsMessage')).toContainText('Ringkasan gagal dimuat.');
    } finally {
      await context.close();
    }
  });

  test('protected defaults reject changes while optional defaults remain manageable', async ({ browser, baseURL }, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chrome', 'Pemeriksaan katalog dijalankan satu kali pada project desktop.');
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'bendahara');

    try {
      const response = await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, /\/HRD-Payroll-Components(?:$|[?#])/);
      await page.locator('#salaryCatalogTabLink').click();

      const catalogBefore = await readCatalog(context, page, baseURL);
      const protectedCodes = ['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'];
      const protectedComponents = protectedCodes.map(code => (catalogBefore.components || []).find(component => component.code === code));
      expect(protectedComponents.every(Boolean)).toBe(true);
      const baseSalary = protectedComponents.find(component => component.code === 'base_salary');
      const dynamicFormulas = Object.entries(catalogBefore.formula_definitions || {}).filter(([, definition]) =>
        definition.dynamic_assignable === true
        && definition.requires_base_component !== true
        && !(definition.quantity_source_codes || []).length
      );
      expect(dynamicFormulas.length).toBeGreaterThan(0);

      const catalogRows = page.locator('#salaryCatalogTable tbody tr');
      for (const component of protectedComponents) {
        const row = catalogRows.filter({ hasText: component.code });
        await expect(row).toHaveCount(1);
        await expect(row.locator('.edit-component, .archive-component, .restore-component')).toHaveCount(0);
        if (component.code === 'base_salary') {
          await expect(row).toContainText('Selalu aktif');
          await expect(row.locator('.global-status-date, .toggle-system-component')).toHaveCount(0);
        } else {
          await expect(row.locator('.global-status-date')).toBeVisible();
          await expect(row.locator('.toggle-system-component')).toBeVisible();
        }
      }

      const csrf = await page.locator('[data-payroll-components]').getAttribute('data-csrf');
      const componentCrudUrl = new URL('HRD-Payroll-Component-CRUD', baseURL).toString();
      for (const component of protectedComponents) {
        const alternativeFormula = dynamicFormulas.find(([formulaType]) => formulaType !== component.formula_type);
        if (!alternativeFormula) throw new Error('Catalog lacks an alternate dynamic formula for a protected default.');
        const mutation = context.request.post(componentCrudUrl, {
          headers: { Accept: 'application/json' },
          multipart: {
            _hrd_csrf: csrf,
            id: String(component.id),
            code: component.code,
            name: component.name,
            category: 'other',
            type: component.type === 'deduction' ? 'earning' : 'deduction',
            taxable: String(component.taxable ?? 0),
            include_in_gross_up: String(component.include_in_gross_up ?? 0),
            recurrence: 'monthly',
            formula_type: alternativeFormula[0],
            quantity_source_code: '',
            base_component_code: '',
            default_amount: String(component.default_amount ?? 0),
            effective_from: todayInJakarta()
          }
        });
        await expectRejectedJson(mutation, /terkunci|tidak dapat diubah/i, componentCrudUrl);
      }

      const archiveUrl = new URL('HRD-Payroll-Component-Archive', baseURL).toString();
      await expectRejectedJson(context.request.post(archiveUrl, {
        headers: { Accept: 'application/json' },
        multipart: { _hrd_csrf: csrf, id: String(baseSalary.id), effective_from: todayInJakarta() }
      }), /wajib sistem.*diarsipkan/i, archiveUrl);
      const toggleSystemUrl = new URL('HRD-Payroll-Component-Toggle-System', baseURL).toString();
      await expectRejectedJson(context.request.post(toggleSystemUrl, {
        headers: { Accept: 'application/json' },
        multipart: { _hrd_csrf: csrf, id: String(baseSalary.id), active: '0', effective_from: todayInJakarta() }
      }), /Gaji Pokok selalu aktif/i, toggleSystemUrl);

      const catalogAfter = await readCatalog(context, page, baseURL);
      const protectedSummary = catalog => protectedCodes.map(code => {
        const component = (catalog.components || []).find(item => item.code === code) || {};
        return {
          code: component.code,
          type: component.type,
          formula_type: component.formula_type,
          active: component.active,
          deleted_at: component.deleted_at,
          is_system_default: component.is_system_default
        };
      });
      expect(protectedSummary(catalogAfter)).toEqual(protectedSummary(catalogBefore));
    } finally {
      await context.close();
    }
  });

  test('Bendahara prevents an invalid assignment without sending a write', async ({ browser, baseURL }, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chrome', 'Validasi form diperiksa satu kali pada project desktop.');
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'bendahara');

    try {
      await openOverviewForSyntheticEmployee(page, baseURL);
      await (await locatorByAttribute(page, '.edit-employee-components:visible', 'data-employee-id', employeeId)).click();
      const form = page.locator('#payrollAssignmentForm');
      await expect(form).toBeVisible();
      const assignmentCrud = await page.locator('[data-payroll-components]').getAttribute('data-assignment-crud');
      let assignmentPosts = 0;
      page.on('request', request => {
        if (request.method() === 'POST' && request.url().includes(assignmentCrud)) assignmentPosts += 1;
      });

      await page.locator('#saveAssignmentButton').click();
      await expect(form.locator('.assignment-component.is-invalid')).toBeVisible();
      expect(assignmentPosts).toBe(0);
    } finally {
      await context.close();
    }
  });

  test('Bendahara can create, revise, archive, and retain a synthetic assignment', async ({ browser, baseURL }, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chrome', 'Operasi assignment berjalan sekali pada project desktop dan schema disposable.');
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'bendahara');

    try {
      await openOverviewForSyntheticEmployee(page, baseURL);
      const root = page.locator('[data-payroll-components]');
      const component = (await readCatalog(context, page, baseURL)).components
        .find(item => Number(item.id) === assignmentComponentId);
      expect(Boolean(component)).toBe(true);
      expect(Number(component.active)).toBe(1);
      expect(component.deleted_at).toBeFalsy();
      expect(Number(component.is_system_default)).toBe(0);
      expect(component.assignment_mode).not.toBe('level');

      const assignmentApi = await root.getAttribute('data-assignment-api');
      const existingResponse = await context.request.get(
        new URL(`${assignmentApi}?employee_id=${employeeId}`, baseURL).toString(),
        { headers: { Accept: 'application/json' } }
      );
      expect(existingResponse.url()).toContain(assignmentApi);
      expect(existingResponse.status()).toBe(200);
      expect(existingResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const existingPayload = await readPayrollUatJson(existingResponse);
      expect(existingPayload.status).toBe(true);
      expect((existingPayload.data.assignments || []).some(assignment =>
        Number(assignment.component_id) === assignmentComponentId && assignment.status === 'active'
      )).toBe(false);

      const effectiveFrom = addDays(todayInJakarta(), 45);
      await (await locatorByAttribute(page, '.edit-employee-components:visible', 'data-employee-id', employeeId)).click();
      const form = page.locator('#payrollAssignmentForm');
      await expect(form).toBeVisible();
      const row = page.locator('#payrollAssignmentRows .kj-assignment-row').first();
      await row.locator('.assignment-component').selectOption(String(assignmentComponentId));
      await row.locator('.assignment-amount').fill(syntheticAssignmentAmount);
      await row.locator('.assignment-from').fill(effectiveFrom);

      const assignmentCrud = await root.getAttribute('data-assignment-crud');
      const createResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes(assignmentCrud)
      );
      await page.locator('#saveAssignmentButton').click();
      const createResponse = await createResponsePromise;
      expect(createResponse.status()).toBe(200);
      expect(createResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const created = await readPayrollUatJson(createResponse);
      expect(created.status).toBe(true);
      expect(created.data.status).toBe('saved');
      const createdId = Number(created.data.assignment_ids?.[0] || 0);
      expect(createdId > 0).toBe(true);
      await expect(page.locator('#payrollComponentsMessage')).toContainText(/berhasil disimpan/i);

      await openSyntheticEmployeeDetails(page);
      const createdItem = await assignmentDetailItem(page, createdId);
      const reviseButton = createdItem.locator('.edit-employee-assignment');
      await expect(reviseButton).toBeVisible();
      await reviseButton.click();
      await expect(form).toBeVisible();
      await page.locator('#payrollAssignmentRows .assignment-amount').fill(revisedAssignmentAmount);

      const revisionResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes(assignmentCrud)
      );
      await page.locator('#saveAssignmentButton').click();
      const revisionResponse = await revisionResponsePromise;
      expect(revisionResponse.status()).toBe(200);
      expect(revisionResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const revised = await readPayrollUatJson(revisionResponse);
      expect(revised.status).toBe(true);
      const revisedId = Number(revised.data.assignment_ids?.[0] || 0);
      expect(revisedId > 0).toBe(true);
      expect(revisedId !== createdId).toBe(true);
      await expect(page.locator('#payrollComponentsMessage')).toContainText(/berhasil disimpan/i);

      await openSyntheticEmployeeDetails(page);
      const revisedItem = await assignmentDetailItem(page, revisedId);
      const revisedArchiveButton = revisedItem.locator('.archive-employee-assignment');
      await expect(revisedArchiveButton).toBeVisible();
      const historyDate = revisedItem.locator('.assignment-archive-date');
      await historyDate.fill(effectiveFrom);
      page.once('dialog', dialog => dialog.accept());
      const archiveRoute = await root.getAttribute('data-assignment-archive');
      const archiveResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes(archiveRoute)
      );
      await revisedArchiveButton.click();
      const archiveResponse = await archiveResponsePromise;
      expect(archiveResponse.status()).toBe(200);
      expect(archiveResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const archived = await readPayrollUatJson(archiveResponse);
      expect(archived.status).toBe(true);
      expect(archived.data.status).toBe('archived');
      await expect(page.locator('#payrollComponentsMessage')).toContainText(/berhasil diarsipkan/i);

      const componentHistory = page.locator('.kj-employee-detail-item').filter({ hasText: component.name });
      await expect(componentHistory).toHaveCount(2);
      expect(await componentHistory.evaluateAll(items => items.every(item => /Diarsipkan/i.test(item.textContent)))).toBe(true);
      await expect(componentHistory.locator('.edit-employee-assignment, .archive-employee-assignment')).toHaveCount(0);

      await page.reload({ waitUntil: 'domcontentloaded' });
      await openOverviewForSyntheticEmployee(page, baseURL);
      const refreshedDetail = await openSyntheticEmployeeDetails(page);
      const persistedHistory = refreshedDetail.locator('.kj-employee-detail-item').filter({ hasText: component.name });
      await expect(persistedHistory).toHaveCount(2);
      expect(await persistedHistory.evaluateAll(items => items.every(item => /Diarsipkan/i.test(item.textContent)))).toBe(true);
      await expect(persistedHistory.locator('.edit-employee-assignment, .archive-employee-assignment')).toHaveCount(0);
    } finally {
      await context.close();
    }
  });

  test('employee role is denied from payroll component management', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'denied');

    try {
      const response = await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
      expect(response).not.toBeNull();
      expect(response.status()).toBe(403);
      expect(response.request().method()).toBe('GET');
      expect(response.headers()['content-type'] || '').toMatch(/text\/html/i);
      await expect(page.getByRole('heading', { name: 'Permintaan belum dapat diproses' })).toBeVisible();
    } finally {
      await context.close();
    }
  });

  test('a mid-period optional default is excluded for the whole period only after explicit calculation', async ({ browser, baseURL }, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chrome', 'Perubahan payroll hanya dijalankan sekali pada project desktop dan schema disposable.');

    const admin = await openRolePage(browser, baseURL, testInfo, 'admin');
    const bendahara = await openRolePage(browser, baseURL, testInfo, 'bendahara');

    try {
      const before = await readReview(admin.context, baseURL);
      expect(before.period.status).toBe('draft');
      expect(before.rows).toHaveLength(1);
      expect(Number(before.rows[0].payroll.employee_id) === employeeId).toBe(true);
      expect(before.period.start_date).toMatch(/^\d{4}-\d{2}-\d{2}$/);
      expect(before.period.end_date).toMatch(/^\d{4}-\d{2}-\d{2}$/);
      expect(before.period.end_date <= todayInJakarta(), 'Fixture period must be complete before today in Asia/Jakarta.').toBe(true);
      expect((before.rows[0].input.compensation_items || []).some(item => item.component_code === 'position_allowance')).toBe(true);

      const disableDate = middleDate(before.period.start_date, before.period.end_date);
      const enableDate = addDays(before.period.end_date, 1);
      expect(enableDate <= todayInJakarta(), 'Fixture period must leave a completed day for restoring the global status.').toBe(true);
      const beforeFingerprint = snapshotFingerprint(before);

      const pageResponse = await bendahara.page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(bendahara.page, pageResponse, /\/HRD-Payroll-Components(?:$|[?#])/);
      await bendahara.page.locator('#salaryCatalogTabLink').click();

      const row = bendahara.page.locator('#salaryCatalogTable tbody tr').filter({ hasText: 'position_allowance' });
      await expect(row.locator('.kj-status')).toHaveText('Aktif global');
      const disableButton = row.locator('.toggle-system-component');
      await expect(disableButton).toHaveAttribute('data-enabled', '0');
      await row.locator('.global-status-date').fill(disableDate);
      bendahara.page.once('dialog', dialog => dialog.accept());
      const disableResponsePromise = bendahara.page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Component-Toggle-System')
      );
      await disableButton.click();
      await expectJsonMutation(disableResponsePromise, false);
      await expect(bendahara.page.locator('#payrollComponentsMessage')).toContainText(/dinonaktifkan/i);

      const afterDisable = await readReview(admin.context, baseURL);
      expect(snapshotFingerprint(afterDisable), 'Saved draft snapshot must remain unchanged after the global disable action.').toBe(beforeFingerprint);
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await bendahara.page.locator('#salaryCatalogTabLink').click();
      await expect(row.locator('.kj-status')).toHaveText('Nonaktif global');

      const payrollResponse = await admin.page.goto('HRD-Payroll', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(admin.page, payrollResponse, /\/HRD-Payroll(?:$|[?#])/);
      const calculateButton = await locatorByAttribute(admin.page, '.calculate-payroll', 'data-id', periodId);
      admin.page.once('dialog', dialog => dialog.accept());
      const calculateResponsePromise = admin.page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Calculate')
      );
      await calculateButton.click();
      const calculateResponse = await calculateResponsePromise;
      expect(calculateResponse.request().method()).toBe('POST');
      expect(calculateResponse.status()).toBe(200);
      expect(calculateResponse.headers()['content-type'] || '').toMatch(/application\/json/i);
      const calculation = await readPayrollUatJson(calculateResponse);
      expect(calculation.status).toBe(true);
      expect(calculation.data.status).toBe('complete');
      await expect(admin.page.locator('#payrollMessage')).toContainText(/dihitung/i);

      const afterCalculation = await readReview(admin.context, baseURL);
      expect(snapshotFingerprint(afterCalculation)).not.toBe(beforeFingerprint);
      expect((afterCalculation.rows[0].input.compensation_items || []).some(item => item.component_code === 'position_allowance')).toBe(false);
      expect((afterCalculation.rows[0].input.formula_trace || []).some(item => item.component_code === 'position_allowance')).toBe(false);
      const recalculatedFingerprint = snapshotFingerprint(afterCalculation);

      const enableButton = row.locator('.toggle-system-component');
      await expect(enableButton).toHaveAttribute('data-enabled', '1');
      await row.locator('.global-status-date').fill(enableDate);
      bendahara.page.once('dialog', dialog => dialog.accept());
      const enableResponsePromise = bendahara.page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().includes('HRD-Payroll-Component-Toggle-System')
      );
      await enableButton.click();
      await expectJsonMutation(enableResponsePromise, true);
      await expect(bendahara.page.locator('#payrollComponentsMessage')).toContainText(/diaktifkan/i);

      const afterEnable = await readReview(admin.context, baseURL);
      expect(snapshotFingerprint(afterEnable), 'Enabling after the payroll period must not mutate its calculated snapshot.').toBe(recalculatedFingerprint);
      await bendahara.page.reload({ waitUntil: 'domcontentloaded' });
      await bendahara.page.locator('#salaryCatalogTabLink').click();
      await expect(row.locator('.kj-status')).toHaveText('Aktif global');
    } finally {
      await admin.context.close();
      await bendahara.context.close();
    }
  });
});

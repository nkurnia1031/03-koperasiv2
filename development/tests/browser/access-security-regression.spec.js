const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');
const { loginWithCredentials } = require('./helpers/session');

test.describe('16F Regresi keamanan dan handoff akses', () => {
  test('akun HRD dengan grant terbatas mendapat dashboard dan ditolak dari route karyawan', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    const credentialsPath = path.resolve(__dirname, '.auth', 'hrd-route-30-credentials.json');
    const credentials = JSON.parse(fs.readFileSync(credentialsPath, 'utf8'));

    await page.context().clearCookies();
    await page.goto('Login', { waitUntil: 'domcontentloaded' });
    await page.evaluate(() => {
      localStorage.clear();
      sessionStorage.clear();
    });
    await page.reload({ waitUntil: 'domcontentloaded' });
    await loginWithCredentials(page, credentials);

    const response = await page.goto('HRD-Dashboard', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/HRD-Dashboard(?:$|[?#])/);
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toContain('text/html');
    await expect(page.locator('#hrdDashboardTitle')).toBeVisible();
    await expectNoHorizontalOverflow(page);
    expect(runtimeErrors, 'HRD Dashboard tidak boleh menghasilkan error runtime').toEqual([]);

    const deniedResponse = await page.goto('HRD-Karyawan', { waitUntil: 'domcontentloaded' });
    expect(deniedResponse.status()).toBe(403);
    expect(deniedResponse.headers()['content-type'] || '').toContain('text/html');
    await expect(page.getByRole('heading', { name: 'Permintaan belum dapat diproses' })).toBeVisible();
  });

  test('Role & Akses tetap HTML, responsif, dan bebas error runtime', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    const response = await page.goto('Access-Role', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/Access-Role(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: 'Role & Akses' }).first()).toBeVisible();
    await expect(page.getByRole('tab', { name: 'Koperasi' })).toBeVisible();
    await expect(page.getByRole('tab', { name: 'HRIS' })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.getByRole('tab', { name: 'HRIS' }).click();
    await expect(page.locator('#accessWorkspaceLabel')).toHaveText('HRIS');
    await expectNoHorizontalOverflow(page);
    expect(runtimeErrors, 'Tidak boleh ada pageerror/console error').toEqual([]);
  });

  test('route API akses mengembalikan envelope JSON, bukan halaman HTML', async ({ page }) => {
    const response = await page.goto('Access-Role-Api?workspace=cooperative', { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBeLessThan(400);
    expect(response.headers()['content-type'] || '').toContain('application/json');
    const payload = await page.evaluate(() => JSON.parse(document.body.innerText));
    expect(payload.status).toBe(true);
    expect(payload.data.workspace).toBe('cooperative');
  });

  test('halaman Upload tetap HTML setelah regresi metadata katalog', async ({ page }) => {
    const response = await page.goto('Upload-data', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/Upload-data(?:$|[?#])/);
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type'] || '').toContain('text/html');
    await expect(page.getByRole('heading', { name: /Upload Data/i })).toBeVisible();
    await expect(page.locator('input[type="file"]')).toHaveAttribute('accept', /xlsx/);
    await expectNoHorizontalOverflow(page);

    const unsupportedMethod = await page.context().request.post(
      new URL('Upload-data', page.url()).toString(),
      { form: {}, maxRedirects: 0 }
    );
    expect(unsupportedMethod.status()).toBe(405);
    expect(unsupportedMethod.headers()['content-type'] || '').toContain('text/html');
  });

  test('API surat keluar tetap JSON dan ekspor tetap menghasilkan file XLSX', async ({ page }) => {
    const listPage = await page.goto('AgendaSuratKeluar', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, listPage, /\/AgendaSuratKeluar(?:$|[?#])/);

    const api = await page.context().request.get(
      new URL('AgendaSuratKeluarApi?limit=0', page.url()).toString()
    );
    expect(api.status()).toBe(200);
    expect(api.headers()['content-type'] || '').toContain('application/json');
    const payload = await api.json();
    expect(payload.status).toBe(true);
    expect(payload.data).toHaveProperty('fields');
    expect(payload.data).toHaveProperty('data');
    expect(payload.data).toHaveProperty('request');

    const download = await page.context().request.get(
      new URL('AgendaSuratKeluar-XLSX?limit=0', page.url()).toString()
    );
    expect(download.status()).toBe(200);
    expect(download.headers()['content-type'] || '').toContain(
      'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    );
    expect(download.headers()['content-disposition'] || '').toMatch(/^attachment;/i);
    expect((await download.body()).subarray(0, 2).toString()).toBe('PK');
  });

  test('route redirect lama Upload dan Logout tetap mengembalikan instruksi redirect', async ({ page }) => {
    const uploadPage = await page.goto('Upload-data', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, uploadPage, /\/Upload-data(?:$|[?#])/);
    const csrfToken = await page.locator('#main-content form input[name="_hrd_csrf"]').inputValue();
    const invalidUpload = await page.context().request.post(
      new URL('Proses-Upload', page.url()).toString(),
      { form: { _hrd_csrf: csrfToken }, maxRedirects: 0 }
    );
    expect(invalidUpload.status()).toBe(200);
    expect(invalidUpload.headers()['content-type'] || '').toContain('text/html');
    const uploadRedirectBody = await invalidUpload.text();
    expect(uploadRedirectBody).toContain('File Excel belum dipilih atau gagal diunggah.');
    expect(uploadRedirectBody).toContain('window.location.href="Upload-data"');

    const guestContext = await page.context().browser().newContext({
      storageState: { cookies: [], origins: [] }
    });
    try {
      const logout = await guestContext.request.get(
        new URL('Logout', page.url()).toString(),
        { maxRedirects: 0 }
      );
      expect(logout.status()).toBe(200);
      expect(logout.headers()['content-type'] || '').toContain('text/html');
      expect(await logout.text()).toContain("location.href = 'Login'");
    } finally {
      await guestContext.close();
    }
  });

  test('route anggota memisahkan pendaftaran publik dan CRUD admin', async ({ page }) => {
    const adminList = await page.goto('Master-Anggota', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, adminList, /\/Master-Anggota(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: /Data Anggota/i }).first()).toBeVisible();

    const adminManageForm = await page.context().request.get(
      new URL('Master-Anggota-Form', page.url()).toString()
    );
    expect(adminManageForm.status()).toBe(200);
    expect(adminManageForm.headers()['content-type'] || '').toContain('text/html');

    const memberApiUrl = new URL('Anggota-Api?limit=0', page.url()).toString();
    const adminApi = await page.context().request.get(memberApiUrl);
    expect(adminApi.status()).toBeLessThan(400);
    expect(adminApi.headers()['content-type'] || '').toContain('application/json');
    const apiPayload = await adminApi.json();
    expect(apiPayload.status).toBe(true);
    expect(apiPayload.data.data).toEqual([]);

    const getDeleteAttempt = await page.context().request.get(
      new URL('Master-Anggota-CRUD?key=1&aksi=delete', page.url()).toString()
    );
    expect(getDeleteAttempt.status()).toBe(405);
    const getVerifyAttempt = await page.context().request.get(
      new URL('Master-Anggota-Verifikasi?key=1', page.url()).toString()
    );
    expect(getVerifyAttempt.status()).toBe(405);
    const verifyWithoutCsrf = await page.context().request.post(
      new URL('Master-Anggota-Verifikasi', page.url()).toString(),
      { form: { key: '1' } }
    );
    expect(verifyWithoutCsrf.status()).toBe(419);
    expect(verifyWithoutCsrf.headers()['content-type'] || '').toContain('text/html');

    const browser = page.context().browser();
    const guestContext = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    try {
      const guestPage = await guestContext.newPage();
      const signupUrl = new URL('Daftar', page.url()).toString();
      const signup = await guestPage.goto(signupUrl, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(guestPage, signup, /\/Daftar(?:$|[?#])/);
      const registrationForm = guestPage.locator('#form-daftar-anggota');
      await expect(registrationForm).toHaveAttribute('action', 'Daftar-Anggota');
      await expect(registrationForm.locator('input[name="_hrd_csrf"]')).not.toHaveValue('');
      const guestCsrfToken = await registrationForm.locator('input[name="_hrd_csrf"]').inputValue();

      const guestVerificationGet = await guestContext.request.get(
        new URL('Master-Anggota-Verifikasi', page.url()).toString(),
        { maxRedirects: 0 }
      );
      expect(guestVerificationGet.status()).toBe(401);

      const guestCrud = await guestContext.request.get(
        new URL('Master-Anggota-CRUD?key=1&aksi=delete', page.url()).toString(),
        { maxRedirects: 0 }
      );
      expect(guestCrud.status()).toBe(401);
      const guestCrudPost = await guestContext.request.post(
        new URL('Master-Anggota-CRUD', page.url()).toString(),
        { form: { _hrd_csrf: guestCsrfToken, key: '1', aksi: 'delete' }, maxRedirects: 0 }
      );
      expect(guestCrudPost.status()).toBe(401);

      const registrationWithoutCsrf = await guestContext.request.post(
        new URL('Daftar-Anggota', page.url()).toString(),
        { form: {} }
      );
      expect(registrationWithoutCsrf.status()).toBe(419);
      expect(registrationWithoutCsrf.headers()['content-type'] || '').toContain('text/html');
    } finally {
      await guestContext.close();
    }

    const adminApiAfterDeniedRequests = await page.context().request.get(memberApiUrl);
    expect(adminApiAfterDeniedRequests.status()).toBeLessThan(400);
    const apiPayloadAfterDeniedRequests = await adminApiAfterDeniedRequests.json();
    expect(apiPayloadAfterDeniedRequests.data.data).toEqual([]);

    await page.reload({ waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: /Data Anggota/i }).first()).toBeVisible();
  });

  test('Admin mengubah anggota sintetis dan perubahan bertahan setelah refresh', async ({ page }, testInfo) => {
    const memberId = Number(process.env.MEMBER_ROUTE_FIXTURE_MEMBER_ID || 0);
    test.skip(!Number.isSafeInteger(memberId) || memberId <= 0, 'Memerlukan fixture anggota sintetis terisolasi.');

    const formResponse = await page.goto(`Master-Anggota-Form?key=${memberId}`, { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, formResponse, /\/Master-Anggota-Form(?:$|[?#])/);

    const nameInput = page.locator('input[name="input[nama]"]');
    await expect(nameInput).toBeVisible();
    const updatedName = `UAT Member 28 ${testInfo.project.name}`;
    await nameInput.fill(updatedName);

    const writeResponsePromise = page.waitForResponse(response => {
      const url = new URL(response.url());
      return response.request().method() === 'POST' && url.pathname.endsWith('/Master-Anggota-CRUD');
    });
    await page.getByRole('button', { name: 'Simpan' }).click();
    const writeResponse = await writeResponsePromise;
    expect(writeResponse.status()).toBe(200);
    expect(writeResponse.headers()['content-type'] || '').toContain('text/html');

    await expect(page).toHaveURL(/\/Master-Anggota(?:$|[?#])/);
    await page.goto(`Master-Anggota-Form?key=${memberId}`, { waitUntil: 'domcontentloaded' });
    await expect(nameInput).toHaveValue(updatedName);
    await page.reload({ waitUntil: 'domcontentloaded' });
    await expect(nameInput).toHaveValue(updatedName);
  });
});

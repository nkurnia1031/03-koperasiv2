const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage } = require('./helpers/page-health');

test.describe.configure({ mode: 'serial' });

async function loginAsSyntheticMember(page) {
  const memberId = Number(process.env.MEMBER_ROUTE_FIXTURE_MEMBER_ID || 0);
  test.skip(!Number.isSafeInteger(memberId) || memberId <= 0, 'Memerlukan fixture anggota sintetis terisolasi.');

  const listResponse = await page.goto('Master-Anggota', { waitUntil: 'domcontentloaded' });
  await expectHealthyHtmlPage(page, listResponse, /\/Master-Anggota(?:$|[?#])/);
  const memberRow = page.locator('#idTable tbody tr').filter({ hasText: 'UAT-MEMBER-28-001' });
  await expect(memberRow).toHaveCount(1);
  page.once('dialog', dialog => dialog.accept());
  await memberRow.locator('form[action="Anggota-Login-As"]').getByRole('button', { name: 'Uji sebagai' }).click();
  await expect(page.locator('.cooperative-impersonation-banner')).toBeVisible();
  return memberId;
}

async function returnToAdmin(page) {
  await page.goto('Beranda', { waitUntil: 'domcontentloaded' });
  const stopForm = page.locator('form[action="Anggota-Stop-Login-As"]');
  if (await stopForm.count()) {
    await stopForm.getByRole('button', { name: /Kembali ke Admin/ }).click();
  }
}

test('anggota dapat menyimpan semua tab profil miliknya sendiri', async ({ page }) => {
  const memberId = Number(process.env.MEMBER_ROUTE_FIXTURE_MEMBER_ID || 0);
  test.skip(!Number.isSafeInteger(memberId) || memberId <= 0, 'Memerlukan fixture anggota sintetis terisolasi.');

  let impersonating = false;
  try {
    await loginAsSyntheticMember(page);
    impersonating = true;

    for (const section of ['pribadi', 'tambahan', 'akun']) {
      const profileResponse = await page.goto(`Profil-Update?sec=${section}`, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, profileResponse, /\/Profil-Update(?:$|[?#])/);
      const profileForm = page.locator('#form-all');
      await expect(profileForm).toHaveAttribute('action', 'Profil-Update-Simpan');
      await expect(profileForm.locator('input[name="key"]')).toHaveValue(String(memberId));
      expect(await profileForm.evaluate(form => form.checkValidity()), `Fixture profil ${section} harus valid`).toBe(true);

      const saveResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname.endsWith('/Profil-Update-Simpan')
      );
      await profileForm.locator('#submitButton').click();
      const saveResponse = await saveResponsePromise;
      expect(saveResponse.status(), `HTTP simpan profil ${section}`).toBeLessThan(400);
      expect(saveResponse.headers()['content-type'] || '', `Response profil ${section} harus HTML`).toContain('text/html');
      await page.waitForURL(/\/Profil(?:$|[?#])/);
    }

    const signaturePage = await page.goto('Profil-Update?sec=tanda_tangan', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, signaturePage, /\/Profil-Update(?:$|[?#])/);
    const signaturePad = page.locator('#profile-signature-pad');
    await expect(signaturePad).toBeVisible();
    const bounds = await signaturePad.boundingBox();
    expect(bounds).not.toBeNull();
    await page.mouse.move(bounds.x + 28, bounds.y + bounds.height * 0.62);
    await page.mouse.down();
    await page.mouse.move(bounds.x + 78, bounds.y + bounds.height * 0.35, { steps: 5 });
    await page.mouse.move(bounds.x + 132, bounds.y + bounds.height * 0.67, { steps: 5 });
    await page.mouse.up();
    await expect(page.locator('#profile-tandaTangan')).not.toHaveValue('');
    await expect(page.locator('#form-all')).toHaveAttribute('action', 'Profil-Update-Simpan');
    await expect(page.locator('#form-all input[name="key"]')).toHaveValue(String(memberId));

    const saveResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname.endsWith('/Profil-Update-Simpan')
    );
    await page.locator('#form-all button[name="aksi"][value="update"]').click();
    const saveResponse = await saveResponsePromise;
    expect(saveResponse.status()).toBeLessThan(400);
    expect(saveResponse.headers()['content-type'] || '').toContain('text/html');
    await page.waitForURL(/\/Profil(?:$|[?#])/);

    const refreshedSignaturePage = await page.goto('Profil-Update?sec=tanda_tangan', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, refreshedSignaturePage, /\/Profil-Update(?:$|[?#])/);
    await expect(page.locator('#profile-signature-preview img')).toBeVisible();
    await page.reload({ waitUntil: 'domcontentloaded' });
    await expect(page.locator('#profile-signature-preview img')).toBeVisible();
  } finally {
    if (impersonating) {
      await returnToAdmin(page);
    }
  }
});

test('anggota dapat membuat saran sendiri dan mengakses tabungan umroh', async ({ page }) => {
  const memberId = Number(process.env.MEMBER_ROUTE_FIXTURE_MEMBER_ID || 0);
  test.skip(!Number.isSafeInteger(memberId) || memberId <= 0, 'Memerlukan fixture anggota sintetis terisolasi.');

  let impersonating = false;
  let suggestionCreated = false;
  const suggestion = `UAT member self-service ${Date.now()}`;

  try {
    await loginAsSyntheticMember(page);
    impersonating = true;

    const suggestionApiPromise = page.waitForResponse(response =>
      response.request().method() === 'GET'
      && new URL(response.url()).pathname.endsWith('/SaranAnggota-Api')
    );
    const suggestionsPage = await page.goto('SaranAnggota', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, suggestionsPage, /\/SaranAnggota(?:$|[?#])/);
    const suggestionApi = await suggestionApiPromise;
    expect(suggestionApi.status(), 'Saran API tidak boleh ditolak oleh gate').toBe(200);
    expect(suggestionApi.headers()['content-type'] || '').toContain('application/json');
    expect((await suggestionApi.json()).status).toBe(true);

    await page.getByRole('link', { name: /Tambah Data/ }).click();
    await expect(page.locator('#saran1')).toBeVisible();
    await page.locator('#saran1').fill(suggestion);
    const suggestionCanvas = page.locator('#ttdAnggota');
    const canvasBounds = await suggestionCanvas.boundingBox();
    expect(canvasBounds).not.toBeNull();
    await page.mouse.move(canvasBounds.x + 24, canvasBounds.y + canvasBounds.height * 0.62);
    await page.mouse.down();
    await page.mouse.move(canvasBounds.x + 80, canvasBounds.y + canvasBounds.height * 0.35, { steps: 5 });
    await page.mouse.move(canvasBounds.x + 140, canvasBounds.y + canvasBounds.height * 0.66, { steps: 5 });
    await page.mouse.up();
    await expect(page.locator('#ttdAnggota1')).not.toHaveValue('');

    const createSuggestionResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname.endsWith('/SaranAnggota-CRUD')
    );
    await page.locator('#submitButton').click();
    const createSuggestionResponse = await createSuggestionResponsePromise;
    expect(createSuggestionResponse.status(), 'HTTP simpan saran anggota').toBeLessThan(400);
    expect(createSuggestionResponse.headers()['content-type'] || '').toContain('application/json');
    const createSuggestionBody = await createSuggestionResponse.json();
    suggestionCreated = createSuggestionBody.status === true;
    expect(createSuggestionBody.status).toBe(true);

    await expect(page.locator('#idTable tbody')).toContainText(suggestion);
    await page.reload({ waitUntil: 'domcontentloaded' });
    await expect(page.locator('#idTable tbody')).toContainText(suggestion);

    const umrohApiPromise = page.waitForResponse(response =>
      response.request().method() === 'GET'
      && new URL(response.url()).pathname.endsWith('/TabunganUmroh-Api')
    );
    const umrohPage = await page.goto('TabunganUmroh', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, umrohPage, /\/TabunganUmroh(?:$|[?#])/);
    const umrohApi = await umrohApiPromise;
    expect(umrohApi.status(), 'Tabungan Umroh API tidak boleh ditolak oleh gate').toBe(200);
    expect(umrohApi.headers()['content-type'] || '').toContain('application/json');
    expect((await umrohApi.json()).status).toBe(true);

    const invalidCommitPromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname.endsWith('/TabunganUmroh-Komit')
    );
    await page.evaluate(async () => {
      await axiosInstance.post('TabunganUmroh-Komit', new FormData());
    });
    const invalidCommit = await invalidCommitPromise;
    expect(invalidCommit.status(), 'Validasi komitmen harus dijangkau setelah melewati permission gate').toBe(200);
    expect(invalidCommit.headers()['content-type'] || '').toContain('application/json');
    const invalidCommitBody = await invalidCommit.json();
    expect(invalidCommitBody.status).toBe(false);
    expect(invalidCommitBody.message).toContain('Pilih paket');
  } finally {
    if (suggestionCreated && !page.isClosed()) {
      try {
        const cleanupListPromise = page.waitForResponse(response =>
          response.request().method() === 'GET'
          && new URL(response.url()).pathname.endsWith('/SaranAnggota-Api')
        );
        await page.goto('SaranAnggota', { waitUntil: 'domcontentloaded' });
        await cleanupListPromise;
        const row = page.locator('#idTable tbody tr').filter({ hasText: suggestion });
        if (await row.count()) {
          page.once('dialog', dialog => dialog.accept());
          const cleanupResponsePromise = page.waitForResponse(response =>
            response.request().method() === 'DELETE'
            && new URL(response.url()).pathname.endsWith('/SaranAnggota-CRUD'),
            { timeout: 5000 }
          );
          await row.getByRole('link', { name: 'Hapus' }).click();
          const cleanupResponse = await cleanupResponsePromise;
          expect(cleanupResponse.status(), 'Cleanup saran sintetis anggota').toBeLessThan(400);
          expect((await cleanupResponse.json()).status).toBe(true);
        }
      } catch (error) {
        test.info().annotations.push({
          type: 'fixture-cleanup',
          description: `Saran sintetis mungkin tertinggal di schema disposable: ${error.message}`
        });
      }
    }

    if (impersonating) {
      await returnToAdmin(page);
    }
  }
});

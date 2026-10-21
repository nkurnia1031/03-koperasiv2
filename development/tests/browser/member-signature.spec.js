const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage } = require('./helpers/page-health');

test('anggota dapat menyimpan tanda tangan profil miliknya sendiri', async ({ page }) => {
  const memberId = Number(process.env.MEMBER_ROUTE_FIXTURE_MEMBER_ID || 0);
  test.skip(!Number.isSafeInteger(memberId) || memberId <= 0, 'Memerlukan fixture anggota sintetis terisolasi.');

  let impersonating = false;
  try {
    const listResponse = await page.goto('Master-Anggota', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, listResponse, /\/Master-Anggota(?:$|[?#])/);
    const memberRow = page.locator('#idTable tbody tr').filter({ hasText: 'UAT-MEMBER-28-001' });
    await expect(memberRow).toHaveCount(1);
    page.once('dialog', dialog => dialog.accept());
    await memberRow.locator('form[action="Anggota-Login-As"]').getByRole('button', { name: 'Uji sebagai' }).click();
    impersonating = true;
    await expect(page.locator('.cooperative-impersonation-banner')).toBeVisible();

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
      await page.goto('Beranda', { waitUntil: 'domcontentloaded' });
      const stopForm = page.locator('form[action="Anggota-Stop-Login-As"]');
      if (await stopForm.count()) {
        await stopForm.getByRole('button', { name: /Kembali ke Admin/ }).click();
      }
    }
  }
});

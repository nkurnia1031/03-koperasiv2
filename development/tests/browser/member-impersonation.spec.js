const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

test.describe('Login-as anggota koperasi — local dev', () => {
  test('admin masuk sebagai anggota sintetis, akses tetap terbatas, lalu pulih ke Admin', async ({ page }) => {
    const memberId = Number(process.env.MEMBER_ROUTE_FIXTURE_MEMBER_ID || 0);
    test.skip(!Number.isSafeInteger(memberId) || memberId <= 0, 'Memerlukan fixture anggota sintetis terisolasi.');

    const runtimeErrors = monitorRuntimeErrors(page);
    const listResponse = await page.goto('Master-Anggota', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, listResponse, /\/Master-Anggota(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: /Data anggota/i }).first()).toBeVisible();
    await expectNoHorizontalOverflow(page);

    const memberRow = page.locator('#idTable tbody tr').filter({ hasText: 'UAT-MEMBER-28-001' });
    await expect(memberRow).toHaveCount(1);
    const loginAsForm = memberRow.locator('form[action="Anggota-Login-As"]');
    const loginAsButton = loginAsForm.getByRole('button', { name: 'Uji sebagai' });
    await expect(loginAsButton).toBeVisible();
    await expect(loginAsButton).toBeEnabled();

    const memberIdInput = loginAsForm.locator('input[name="key"]');
    const csrfInput = loginAsForm.locator('input[name="_hrd_csrf"]');
    const csrfToken = await csrfInput.inputValue();
    expect(csrfToken).not.toBe('');

    const outsideHostList = await page.context().request.get(
      new URL('Master-Anggota', page.url()).toString(),
      { headers: { host: 'koperasi.example.invalid' }, maxRedirects: 0 }
    );
    expect(outsideHostList.status()).toBe(200);
    expect(outsideHostList.headers()['content-type'] || '').toContain('text/html');
    expect(await outsideHostList.text()).not.toContain('action="Anggota-Login-As"');

    const outsideHostStart = await page.context().request.post(
      new URL('Anggota-Login-As', page.url()).toString(),
      {
        headers: { host: 'koperasi.example.invalid' },
        form: { _hrd_csrf: csrfToken, key: await memberIdInput.inputValue() },
        maxRedirects: 0
      }
    );
    expect(outsideHostStart.status()).toBe(403);
    expect(outsideHostStart.headers()['content-type'] || '').toContain('text/html');
    expect(await outsideHostStart.text()).toContain('hanya tersedia pada development lokal');
    await expect(page.locator('.cooperative-impersonation-banner')).toHaveCount(0);

    let impersonating = false;
    try {
      page.once('dialog', dialog => dialog.accept());
      await loginAsButton.focus();
      await expect(loginAsButton).toBeFocused();
      const startResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname.endsWith('/Anggota-Login-As')
      );
      const memberPageResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'GET'
        && new URL(response.url()).pathname.endsWith('/Beranda')
      );
      await page.keyboard.press('Enter');
      const startResponse = await startResponsePromise;
      expect(startResponse.status()).toBe(303);
      expect(startResponse.headers()['content-type'] || '').toMatch(/text\/html|^$/);
      impersonating = true;
      const memberPageResponse = await memberPageResponsePromise;

      await expectHealthyHtmlPage(page, memberPageResponse, /\/Beranda(?:$|[?#])/);
      const banner = page.locator('.cooperative-impersonation-banner');
      await expect(banner).toBeVisible();
      await expect(banner).toContainText('Mode uji local dev');
      await expect(banner).toContainText('UAT Member 28');
      await expectNoHorizontalOverflow(page);
      await expect(page.locator('nav[aria-label="Navigasi koperasi"] a[href="Master-Anggota"]')).toHaveCount(0);

      const refreshedMemberPage = await page.reload({ waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, refreshedMemberPage, /\/Beranda(?:$|[?#])/);
      await expect(page.locator('.cooperative-impersonation-banner')).toBeVisible();

      const outsideHostMemberPage = await page.context().request.get(
        new URL('Beranda', page.url()).toString(),
        { headers: { host: 'koperasi.example.invalid' } }
      );
      expect(outsideHostMemberPage.status()).toBe(200);
      expect(await outsideHostMemberPage.text()).not.toContain('cooperative-impersonation-banner');

      const stopForm = page.locator('form[action="Anggota-Stop-Login-As"]');
      const outsideHostStop = await page.context().request.post(
        new URL('Anggota-Stop-Login-As', page.url()).toString(),
        {
          headers: { host: 'koperasi.example.invalid' },
          form: { _hrd_csrf: await stopForm.locator('input[name="_hrd_csrf"]').inputValue() },
          maxRedirects: 0
        }
      );
      expect(outsideHostStop.status()).toBe(403);
      expect(outsideHostStop.headers()['content-type'] || '').toContain('text/html');
      expect(await outsideHostStop.text()).toContain('hanya tersedia pada development lokal');
      await expect(page.locator('.cooperative-impersonation-banner')).toBeVisible();

      const adminRouteAsMember = await page.goto('Master-Anggota', { waitUntil: 'domcontentloaded' });
      expect(adminRouteAsMember.status()).toBe(403);
      expect(adminRouteAsMember.headers()['content-type'] || '').toContain('text/html');

      const memberPageAfterDenial = await page.goto('Beranda', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, memberPageAfterDenial, /\/Beranda(?:$|[?#])/);
      await expect(page.locator('.cooperative-impersonation-banner')).toBeVisible();

      await expect(stopForm.getByRole('button', { name: /Kembali ke Admin/ })).toBeVisible();
      const stopResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname.endsWith('/Anggota-Stop-Login-As')
      );
      const adminPageResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'GET'
        && new URL(response.url()).pathname.endsWith('/Master-Anggota')
      );
      await stopForm.getByRole('button', { name: /Kembali ke Admin/ }).click();
      const stopResponse = await stopResponsePromise;
      expect(stopResponse.status()).toBe(303);
      expect(stopResponse.headers()['content-type'] || '').toMatch(/text\/html|^$/);
      impersonating = false;
      const adminPageResponse = await adminPageResponsePromise;

      await expectHealthyHtmlPage(page, adminPageResponse, /\/Master-Anggota(?:$|[?#])/);
      await expect(page.locator('.cooperative-impersonation-banner')).toHaveCount(0);
      await expect(page.getByRole('heading', { name: /Data anggota/i }).first()).toBeVisible();

      await page.setViewportSize({ width: 390, height: 844 });
      const refreshedAdminPage = await page.reload({ waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, refreshedAdminPage, /\/Master-Anggota(?:$|[?#])/);
      await expectNoHorizontalOverflow(page);
      await expect(memberRow.getByRole('button', { name: 'Uji sebagai' })).toBeVisible();
      const expectedAdminRouteDenials = runtimeErrors.filter(error =>
        error.includes('/Master-Anggota') && error.includes('status of 403 (Forbidden)')
      );
      expect(expectedAdminRouteDenials).toHaveLength(1);
      const unexpectedRuntimeErrors = runtimeErrors.filter(error => {
        const expectedAdminRouteDenial = error.includes('/Master-Anggota')
          && error.includes('status of 403 (Forbidden)');
        const missingOptionalFavicon = error.includes('/favicon.ico')
          && error.includes('status of 404 (Not Found)');
        return !expectedAdminRouteDenial && !missingOptionalFavicon;
      });
      expect(unexpectedRuntimeErrors, 'Tidak boleh ada error runtime selain respons akses yang memang ditolak').toEqual([]);
    } finally {
      if (impersonating) {
        try {
          if (!page.url().endsWith('/Beranda')) {
            await page.goto('Beranda', { waitUntil: 'domcontentloaded', timeout: 5_000 });
          }
          const returnButton = page.locator('form[action="Anggota-Stop-Login-As"] button');
          if (await returnButton.isVisible()) {
            await returnButton.click({ timeout: 5_000 });
          }
        } catch {
          // Preserve the original Playwright failure; the dedicated fixture session is disposable.
        }
      }
    }
  });
});

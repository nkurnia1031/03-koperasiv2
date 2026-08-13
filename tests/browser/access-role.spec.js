const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage, expectNoHorizontalOverflow, monitorRuntimeErrors } = require('./helpers/page-health');

test.describe('16D Role & Akses', () => {
  test('admin dapat melihat role, mengganti workspace, dan membuka detail', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    const response = await page.goto('Access-Role', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/Access-Role(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: 'Role & Akses' }).first()).toBeVisible();
    await expect(page.getByRole('tab', { name: 'Koperasi' })).toBeVisible();
    await expect(page.getByRole('button', { name: /Pilih role/ }).first()).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.getByRole('tab', { name: 'HRIS' }).click();
    await expect(page.locator('#accessWorkspaceLabel')).toHaveText('HRIS');
    await expectNoHorizontalOverflow(page);

    await page.getByRole('tab', { name: 'Koperasi' }).click();
    await expect(page.locator('#accessWorkspaceLabel')).toHaveText('Koperasi');
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript pada halaman Role & Akses').toEqual([]);
  });

  test('admin dapat membuat lalu mengarsipkan role custom', async ({ page }) => {
    const response = await page.goto('Access-Role', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/Access-Role(?:$|[?#])/);
    const code = 'e2e_access_' + Date.now().toString().slice(-8);
    await page.getByRole('button', { name: 'Role baru' }).click();
    await page.locator('#accessRoleCode').fill(code);
    await page.locator('#accessRoleName').fill('E2E Role Akses');
    await page.getByRole('button', { name: 'Simpan perubahan' }).click();
    await expect(page.getByText('Role dan permission berhasil disimpan.')).toBeVisible();
    const roleButton = page.getByRole('button', { name: 'Pilih role E2E Role Akses' });
    await expect(roleButton).toBeVisible();
    await roleButton.click();
    page.once('dialog', dialog => dialog.accept());
    await page.getByRole('button', { name: 'Arsipkan' }).click();
    await expect(page.getByText('Role berhasil diarsipkan.')).toBeVisible({ timeout: 10_000 });
  });
});

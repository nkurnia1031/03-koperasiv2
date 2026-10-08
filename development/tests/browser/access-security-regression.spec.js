const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

test.describe('16F Regresi keamanan dan handoff akses', () => {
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
    await expect(page.getByRole('heading', { name: /Upload Data/i })).toBeVisible();
    await expect(page.locator('input[type="file"]')).toHaveAttribute('accept', /xlsx/);
    await expectNoHorizontalOverflow(page);
  });
});

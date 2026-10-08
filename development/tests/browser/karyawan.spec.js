const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectInsideViewport,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

test.describe('Modul Karyawan @karyawan', () => {
  let runtimeErrors;

  test.beforeEach(async ({ page }) => {
    runtimeErrors = monitorRuntimeErrors(page);
  });

  test.afterEach(async () => {
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript di halaman').toEqual([]);
  });

  test('index tetap HTML, navigasi utuh, dan tidak overflow', async ({ page }, testInfo) => {
    const response = await page.goto('HRD-Karyawan', { waitUntil: 'domcontentloaded' });

    await expectHealthyHtmlPage(page, response, /\/HRD-Karyawan(?:$|[?#])/);
    await expect(page.getByText('HRIS KJPPT', { exact: false }).first()).toBeVisible();
    await expect(page.getByRole('heading', { name: /Karyawan/i }).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /Tambah Karyawan/i })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.screenshot({
      path: testInfo.outputPath(`karyawan-index-${testInfo.project.name}.png`),
      fullPage: true
    });
  });

  test('modal tambah dapat digunakan dan footer selalu terlihat', async ({ page }, testInfo) => {
    await page.goto('HRD-Karyawan', { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: /Karyawan/i }).first()).toBeVisible();
    await page.getByRole('button', { name: /Tambah Karyawan/i }).click();

    const modal = page.locator('#employeeModal');
    const footer = modal.locator('.modal-footer');
    await expect(modal).toBeVisible();
    await expect(modal.getByRole('heading', { name: /Tambah Karyawan/i })).toBeVisible();
    await expectInsideViewport(footer);

    await modal.getByRole('button', { name: /Simpan Karyawan/i }).click();
    await expect(modal.locator('.was-validated')).toBeVisible();
    await expect(modal.locator(':invalid').first()).toBeVisible();
    await expectInsideViewport(footer);

    await page.screenshot({
      path: testInfo.outputPath(`karyawan-modal-validasi-${testInfo.project.name}.png`),
      fullPage: false
    });
  });
});

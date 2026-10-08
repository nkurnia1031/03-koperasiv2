const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

const employeeRoutes = [
  ['HRD-ESS', /Beranda Saya/i],
  ['HRD-Absensi', /Absensi Saya/i],
  ['HRD-Leave', /Cuti dan Izin/i],
  ['HRD-Overtime', /Lembur/i],
  ['HRD-BusinessTrip', /Perjalanan Dinas/i]
];

test.describe('14D Employee Self Service @14d', () => {
  let runtimeErrors;

  test.beforeEach(async ({ page }) => {
    runtimeErrors = monitorRuntimeErrors(page);
  });

  test.afterEach(async () => {
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript di halaman ESS').toEqual([]);
  });

  test('route ESS tetap HTML dan tidak overflow', async ({ page }) => {
    for (const [route, heading] of employeeRoutes) {
      const response = await page.goto(route, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, new RegExp(`/${route}(?:$|[?#])`));
      await expect(page.getByRole('heading', { name: heading }).first()).toBeVisible();
      await expectNoHorizontalOverflow(page);
    }
  });

  test('navigasi mobile menyediakan aksi utama ESS', async ({ page }) => {
    await page.goto('HRD-ESS', { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('link', { name: /Absensi/i }).first()).toBeVisible();

    // Di mobile, menu sekunder memang berada di drawer agar bottom navigation
    // tetap ringkas. Buka drawer sebelum memeriksa tautan ESS lainnya.
    if ((page.viewportSize()?.width || 0) < 768) {
      await page.getByRole('button', { name: /Buka semua menu/i }).click();
    }

    await expect(page.getByRole('link', { name: /Cuti & Izin/i }).first()).toBeVisible();
    await expect(page.getByRole('link', { name: /Lembur/i }).first()).toBeVisible();
    await expect(page.getByRole('link', { name: /Perjalanan Dinas/i }).first()).toBeVisible();
    await expectNoHorizontalOverflow(page);
  });
});

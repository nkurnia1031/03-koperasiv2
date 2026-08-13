const { test, expect } = require('@playwright/test');
const { expectNoHorizontalOverflow, expectHealthyHtmlPage, monitorRuntimeErrors } = require('./helpers/page-health');

const htmlRoutes = [
  ['HRD-Dashboard', /HRIS KJPPT/i],
  ['HRD-ESS', /Beranda Saya/i],
  ['HRD-Absensi', /Absensi Saya/i],
  ['HRD-Karyawan', /Data Karyawan/i],
  ['HRD-Approval', /Approval HRD/i],
  ['Beranda', /Beranda/i],
  ['Simpanan', /Simpanan Anggota/i],
  ['TabunganUmrohAdmin', /Tabungan Umroh Anggota/i]
];

const jsonRoutes = ['HRD-Karyawan-Api', 'HRD-Reporting-Attendance-Api', 'Simpanan-Api'];

test.describe('14H redesign regression @14h', () => {
  let runtimeErrors;

  test.beforeEach(async ({ page }) => { runtimeErrors = monitorRuntimeErrors(page); });
  test.afterEach(async () => {
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript/console pada regresi redesign').toEqual([]);
  });

  test('halaman utama tetap HTML dan tidak overflow', async ({ page }) => {
    for (const [route, heading] of htmlRoutes) {
      const response = await page.goto(route, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, new RegExp(`/${route}(?:$|[?#])`));
      await expect(page.getByRole('heading', { name: heading }).first()).toBeVisible();
      await expectNoHorizontalOverflow(page);
    }
  });

  test('endpoint API tetap JSON', async ({ request }) => {
    for (const route of jsonRoutes) {
      const response = await request.get(route, { headers: { Accept: 'application/json' } });
      expect(response.status(), `${route} harus merespons sukses`).toBeLessThan(400);
      expect(response.headers()['content-type'] || '', `${route} harus JSON`).toContain('application/json');
      const payload = await response.json();
      expect(payload).toHaveProperty('status');
      expect(payload).toHaveProperty('message');
      expect(payload).toHaveProperty('data');
      expect(payload).toHaveProperty('errors');
    }
  });

  test('state reduced motion dan alt text bermakna tersedia', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('HRD-ESS', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.kj-skip-link')).toHaveCount(1);
    const checks = await page.evaluate(() => ({
      missingAlt: [...document.images].filter(image => !image.alt.trim()).length,
      viewportWidth: document.documentElement.clientWidth,
      scrollWidth: Math.max(document.documentElement.scrollWidth, document.body.scrollWidth)
    }));
    expect(checks.missingAlt).toBe(0);
    expect(checks.scrollWidth).toBeLessThanOrEqual(checks.viewportWidth + 2);
  });
});

const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

const routes = [
  ['HRD-Dashboard', /HRIS KJPPT/i],
  ['HRD-Karyawan', /Data Karyawan/i],
  ['HRD-Organisasi', /Organisasi/i],
  ['HRD-Approval', /Approval HRD/i],
  ['HRD-Payroll', /Payroll/i],
  ['HRD-Reporting', /Dashboard & Laporan HRD/i]
];

test.describe('14E HRIS admin @14e', () => {
  let runtimeErrors;

  test.beforeEach(async ({ page }) => { runtimeErrors = monitorRuntimeErrors(page); });
  test.afterEach(async () => {
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript pada halaman admin HRIS').toEqual([]);
  });

  test('route admin tetap HTML, bernavigasi, dan tidak overflow', async ({ page }) => {
    for (const [route, heading] of routes) {
      const response = await page.goto(route, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, new RegExp(`/${route}(?:$|[?#])`));
      await expect(page.getByRole('heading', { name: heading }).first()).toBeVisible();
      await expectNoHorizontalOverflow(page);
    }
  });
});

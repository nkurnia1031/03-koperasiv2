const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage, expectNoHorizontalOverflow } = require('./helpers/page-health');

const employeeOnlyRoutes = [
  'HRD-ESS',
  'HRD-ESS-Profile',
  'HRD-ESS-Downloads',
  'HRD-Absensi',
  'HRD-BusinessTrip',
  'HRD-Overtime',
  'HRD-Leave',
  'HRD-Payroll-My-Slips'
];

test('superadmin sees HRD management navigation without employee-only entries', async ({ page }) => {
  test.skip(
    !process.env.E2E_ADMIN_AUTH_FILE,
    'Set E2E_ADMIN_AUTH_FILE to the persisted superadmin browser state before running this spec.'
  );

  const response = await page.goto('HRD-Dashboard', { waitUntil: 'domcontentloaded' });
  await expectHealthyHtmlPage(page, response, /\/HRD-Dashboard(?:$|[?#])/);
  await expect(page.getByRole('heading', { name: /HRIS KJPPT/i }).first()).toBeVisible();

  const sidebar = page.locator('#hrisSidebarMenu');
  const bottomNav = page.locator('.hris-bottom-nav');
  for (const route of employeeOnlyRoutes) {
    await expect(sidebar.locator(`a[href="${route}"]`), `${route} must be absent from the sidebar`).toHaveCount(0);
    await expect(bottomNav.locator(`a[href="${route}"]`), `${route} must be absent from mobile navigation`).toHaveCount(0);
  }

  for (const route of ['HRD-Dashboard', 'HRD-Karyawan', 'HRD-ESS-Documents-Admin', 'HRD-Absensi-Management']) {
    await expect(sidebar.locator(`a[href="${route}"]`), `${route} management menu must remain`).toHaveCount(1);
  }

  await expectNoHorizontalOverflow(page);
  await page.setViewportSize({ width: 390, height: 844 });
  await expectNoHorizontalOverflow(page);
  await expect(bottomNav.locator('a[href="HRD-Dashboard"]')).toHaveCount(1);
  await expect(bottomNav.locator('a[href="HRD-Karyawan"]')).toHaveCount(1);
});

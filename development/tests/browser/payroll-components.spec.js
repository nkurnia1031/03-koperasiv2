const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

test.describe('20E payroll components @20e', () => {
  let runtimeErrors;

  test.beforeEach(async ({ page }) => { runtimeErrors = monitorRuntimeErrors(page); });
  test.afterEach(async () => {
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript pada halaman komponen gaji').toEqual([]);
  });

  test('halaman management tetap HTML dan menyediakan alur pilih karyawan', async ({ page }) => {
    const response = await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/HRD-Payroll-Components(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: 'Atur komponen gaji karyawan' })).toBeVisible();
    await expect(page.locator('#payrollEmployeeSelect option')).not.toHaveCount(1);
    await expectNoHorizontalOverflow(page);

    const employeeId = await page.locator('#payrollEmployeeSelect option').nth(1).getAttribute('value');
    expect(employeeId).toBeTruthy();
    await page.locator('#payrollEmployeeSelect').selectOption(employeeId);
    await expect(page.locator('#payrollEmployeeWorkspace')).toBeVisible();
    await expect(page.getByText('Pendapatan tetap', { exact: true })).toBeVisible();
    await expect(page.getByText('BPJS & Jamsostek', { exact: true })).toBeVisible();
  });

  test('form memberi validasi dan dapat menambah baris komponen', async ({ page }) => {
    await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
    await page.locator('#payrollEmployeeSelect').selectOption({ index: 1 });
    await expect(page.locator('#payrollEmployeeWorkspace')).toBeVisible();
    await expectNoHorizontalOverflow(page);
    await page.locator('#addAssignmentButton').click();
    await expect(page.locator('.kj-assignment-row')).toHaveCount(2);
    await page.locator('#saveAssignmentButton').evaluate(button => button.form.requestSubmit(button));
    await expect(page.locator('.kj-assignment-row').first()).toContainText('Pilih komponen.');
    await expect(page.locator('.kj-assignment-row').nth(1)).toContainText('Pilih komponen.');
  });
});

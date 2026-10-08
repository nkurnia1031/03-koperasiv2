const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

test.describe('20F payroll components regression @20f', () => {
  let runtimeErrors;

  test.beforeEach(async ({ page }) => { runtimeErrors = monitorRuntimeErrors(page); });
  test.afterEach(async () => {
    expect(runtimeErrors, 'Tidak boleh ada page error pada regression komponen gaji').toEqual([]);
  });

  test('route halaman tetap HTML dan API tetap JSON', async ({ page }) => {
    const response = await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/HRD-Payroll-Components(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: 'Atur komponen gaji karyawan' })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    const apiResult = await page.evaluate(async () => {
      const apiResponse = await fetch('HRD-Payroll-Components-Api', {
        headers: { Accept: 'application/json' }
      });
      return {
        status: apiResponse.status,
        contentType: apiResponse.headers.get('content-type') || '',
        payload: await apiResponse.json()
      };
    });
    expect(apiResult.status).toBe(200);
    expect(apiResult.contentType).toMatch(/application\/json/i);
    expect(apiResult.payload).toMatchObject({ status: true });
  });

  test('modal master memberi pesan validasi dekat field', async ({ page }) => {
    await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
    await page.getByRole('button', { name: 'Tambah level' }).first().click();
    const modal = page.locator('#salaryLevelModal');
    await expect(modal).toBeVisible();
    await modal.locator('button[type="submit"]').click();
    await expect(modal).toContainText('Bagian ini wajib diisi.');
    await expect(modal.locator('#salaryLevelCode').locator('xpath=..')).toContainText('Bagian ini wajib diisi.');
    await expect(modal.locator('#salaryLevelName').locator('xpath=..')).toContainText('Bagian ini wajib diisi.');
    await expect(modal.locator('#salaryLevelAmount').locator('xpath=..')).toContainText('Bagian ini wajib diisi.');
  });

  test('workspace karyawan dapat dibuka dan memiliki state ringkasan', async ({ page }) => {
    await page.goto('HRD-Payroll-Components', { waitUntil: 'domcontentloaded' });
    const employeeSelect = page.locator('#payrollEmployeeSelect');
    await expect(employeeSelect.locator('option')).not.toHaveCount(1);
    await employeeSelect.selectOption({ index: 1 });
    await expect(page.locator('#payrollEmployeeWorkspace')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Pendapatan tetap' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'BPJS & Jamsostek' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Riwayat perubahan' })).toBeVisible();
    await expectNoHorizontalOverflow(page);
  });
});

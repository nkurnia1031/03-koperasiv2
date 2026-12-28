const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage, expectNoHorizontalOverflow, monitorRuntimeErrors } = require('./helpers/page-health');

test.describe('HRIS-102 Estimasi SK Dinas, Tab Klaim Reimburse & Panduan', () => {
  test('halaman dinas menampilkan stepper, tab Klaim Reimburse, estimasi real-time di modal, dan panduan dapat dibuka', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);

    const response = await page.goto('HRD-BusinessTrip?tab=reimburse', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/HRD-BusinessTrip/);
    await expect(page.getByRole('heading', { name: /Perjalanan Dinas/ })).toBeVisible();
    await expect(page.locator('.kj-trip-stepper')).toBeVisible();
    await expect(page.getByRole('tab', { name: /Klaim Reimburse Dinas/ })).toHaveAttribute('aria-selected', 'true');
    await expect(page.locator('#paneReimburseTrips')).toBeVisible();
    await expectNoHorizontalOverflow(page);

    const createButton = page.getByRole('button', { name: /Ajukan perjalanan/i });
    if (await createButton.count()) {
      await createButton.click();
      await expect(page.locator('#tripEstimatePanel')).toBeVisible();
      await expect(page.locator('#tripEstimatePanel')).toContainText('Estimasi Diterima Karyawan (Reimburse)');
      await expect(page.locator('#tripEstimatePanel')).toContainText('Dipesan & Diinput Admin (Bukan Reimburse)');

      await page.locator('#tripStart').fill('2026-12-10');
      await page.locator('#tripEnd').fill('2026-12-12');
      await expect(page.locator('#tripEstimateDurationBadge')).toHaveText('3 hari / 2 malam');
      await page.getByRole('button', { name: 'Batal' }).click();
    }

    const guideResponse = await page.goto('HRD-Guide-Detail?key=hrd-business-trip-reimburse', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, guideResponse, /\/HRD-Guide-Detail/);
    await expect(page.locator('body')).toContainText('Panduan estimasi SK & klaim reimburse (deklarasi) dinas');
    await expect(page.locator('video source[src*="panduan-dinas-reimburse.mp4"]')).toHaveCount(1);
    await expectNoHorizontalOverflow(page);

    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoHorizontalOverflow(page);
    expect(runtimeErrors, 'Halaman Perjalanan Dinas & Panduan tidak boleh menghasilkan error JS').toEqual([]);
  });
});

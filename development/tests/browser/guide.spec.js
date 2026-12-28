const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage, expectNoHorizontalOverflow, monitorRuntimeErrors } = require('./helpers/page-health');

const publishedGuides = [
  { id: 'hrd-dashboard', title: 'Mengenal halaman HRIS', hasVideo: true },
  { id: 'hrd-attendance', title: 'Cara melakukan absensi', hasVideo: true },
  { id: 'hrd-overtime', title: 'Cara mengajukan dan menyetujui lembur', hasVideo: true },
  { id: 'hrd-business-trip', title: 'Cara mengajukan dinas dan laporan biaya', hasVideo: true },
  { id: 'hrd-business-trip-reimburse', title: 'Pembayaran Reimbursement Dinas', hasVideo: true },
  { id: 'hrd-payroll-workflow', title: 'Alur payroll dari draft sampai pembayaran', hasVideo: true },
  { id: 'hrd-payroll-calendar', title: 'Cara mengelola kalender payroll', hasVideo: true },
  { id: 'coop-shu', title: 'Cara memeriksa status SHU', hasVideo: false },
];

test.describe('18F regresi panduan pengguna @18f', () => {
  test('index, pencarian, seluruh detail tanpa screenshot, video, dan status tetap HTML serta responsif', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    const indexResponse = await page.goto('HRD-Guide', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, indexResponse, /\/HRD-Guide(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: 'Temukan cara menggunakan aplikasi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: /\d+ panduan/ })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.getByRole('textbox', { name: 'Cari panduan' }).fill('absensi');
    await page.getByRole('button', { name: /Cari/ }).click();
    await expect(page.getByRole('heading', { name: 'Cara melakukan absensi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: '1 panduan' })).toBeVisible();

    await page.getByRole('link', { name: 'Buka panduan' }).click();
    await expect(page).toHaveURL(/\/HRD-Guide-Detail\?key=hrd-attendance/);
    await expect(page.getByRole('heading', { name: 'Buka halaman Absensi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Siapkan kamera' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Siapkan lokasi perangkat' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Periksa ringkasan dan riwayat' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Buka Absensi' })).toHaveAttribute('href', 'HRD-Absensi');
    await expectNoHorizontalOverflow(page);

    for (const guide of publishedGuides) {
      const response = await page.goto(`HRD-Guide-Detail?key=${guide.id}`, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, /\/HRD-Guide-Detail\?key=/);
      await expect(page.getByRole('heading', { name: guide.title, exact: true }).first()).toBeVisible();

      await expect(page.locator('figure.guide-step__figure, img.guide-step__image')).toHaveCount(0);
      await expect(page.locator('.guide-step')).not.toHaveCount(0);
      await expect(page.locator('.guide-step__result')).not.toHaveCount(0);
      await expect(page.locator('.guide-next')).toBeVisible();

      if (guide.hasVideo) {
        const videoSource = page.locator('video source[type="video/mp4"]');
        await expect(videoSource).toHaveCount(1);
        await expect(videoSource).toHaveAttribute('src', /\.mp4$/);
      }

      await expectNoHorizontalOverflow(page);
    }

    expect(runtimeErrors).toEqual([]);
  });
});

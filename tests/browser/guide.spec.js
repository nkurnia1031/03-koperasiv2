const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage, expectNoHorizontalOverflow } = require('./helpers/page-health');

test.describe('18C panduan pengguna @18c', () => {
  test('daftar, pencarian, dan detail panduan tetap HTML dan responsif', async ({ page }) => {
    const indexResponse = await page.goto('HRD-Guide', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, indexResponse, /\/HRD-Guide(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: 'Temukan cara menggunakan aplikasi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: '6 panduan' })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.getByRole('textbox', { name: 'Cari panduan' }).fill('absensi');
    await page.getByRole('button', { name: /Cari/ }).click();
    await expect(page.getByRole('heading', { name: 'Cara melakukan absensi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: '1 panduan' })).toBeVisible();

    await page.getByRole('link', { name: 'Buka panduan' }).click();
    await expect(page).toHaveURL(/\/HRD-Guide-Detail\?key=hrd-attendance/);
    await expect(page.getByRole('heading', { name: 'Izinkan kamera' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Izinkan lokasi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Ambil foto' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Pilih Absen Masuk atau Absen Pulang' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Tunggu konfirmasi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Lihat riwayat absensi' })).toBeVisible();
    await expect(page.locator('img.guide-step__image')).toHaveCount(8);
    await expect(page.getByRole('img', { name: 'Kotak penanda menunjukkan area foto webcam bukti absensi.' })).toBeVisible();
    await expect(page.locator('source[srcset$="02-izin-kamera.mobile.png"]')).toHaveAttribute('srcset', /02-izin-kamera\.mobile\.png$/);
    await expect(page.locator('source[srcset$="03-izin-lokasi.mobile.png"]')).toHaveAttribute('srcset', /03-izin-lokasi\.mobile\.png$/);
    await expect(page.locator('img[src$="01-izin-kamera-lokasi.desktop.png"]')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Kalau mengalami kendala' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Buka Absensi' })).toHaveAttribute('href', 'HRD-Absensi');
    await expectNoHorizontalOverflow(page);
  });
});

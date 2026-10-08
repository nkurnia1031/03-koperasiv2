const { test, expect } = require('@playwright/test');
const { expectHealthyHtmlPage, expectNoHorizontalOverflow, monitorRuntimeErrors } = require('./helpers/page-health');

const publishedGuides = [
  { id: 'hrd-dashboard', title: 'Mengenal halaman HRIS', screenshots: 3 },
  { id: 'hrd-attendance', title: 'Cara melakukan absensi', screenshots: 8 },
];

test.describe('18F regresi panduan pengguna @18f', () => {
  test('index, pencarian, seluruh detail, asset, dan status tetap HTML serta responsif', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    const indexResponse = await page.goto('HRD-Guide', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, indexResponse, /\/HRD-Guide(?:$|[?#])/);
    await expect(page.getByRole('heading', { name: 'Temukan cara menggunakan aplikasi' })).toBeVisible();
    await expect(page.getByRole('heading', { name: '11 panduan' })).toBeVisible();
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

    for (const guide of publishedGuides) {
      const response = await page.goto(`HRD-Guide-Detail?key=${guide.id}`, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, /\/HRD-Guide-Detail\?key=/);
      await expect(page.getByRole('heading', { name: guide.title, exact: true }).first()).toBeVisible();

      const images = page.locator('img.guide-step__image');
      const sources = page.locator('source[media="(max-width: 767px)"]');
      await expect(images).toHaveCount(guide.screenshots);
      await expect(sources).toHaveCount(guide.screenshots);

      if (guide.screenshots > 0) {
        const assetState = await page.locator('picture').evaluateAll((pictures) => pictures.map((picture) => {
          const source = picture.querySelector('source');
          const image = picture.querySelector('img');
          return {
            mobile: source?.getAttribute('srcset') || '',
            desktop: image?.getAttribute('src') || '',
            alt: image?.getAttribute('alt') || '',
            loaded: Boolean(image?.complete && image?.naturalWidth > 0),
          };
        }));

        expect(assetState).toHaveLength(guide.screenshots);
        for (const asset of assetState) {
          expect(asset.mobile).toMatch(/\.mobile\.png$/);
          expect(asset.desktop).toMatch(/\.desktop\.png$/);
          expect(asset.alt.length).toBeGreaterThan(0);
          expect(asset.loaded).toBe(true);
        }
      } else {
        await expect(page.locator('body')).toContainText('belum tersedia');
      }

      await expectNoHorizontalOverflow(page);
    }

    expect(runtimeErrors).toEqual([]);
  });
});

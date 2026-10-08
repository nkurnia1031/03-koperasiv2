const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

const routes = [
  ['Beranda', /Beranda/i],
  ['Master-Anggota', /Data Anggota/i],
  ['Pegawai', /Buku Daftar Pegawai/i],
  ['Pengurus', /Data Pengurus/i],
  ['Simpanan', /Simpanan Anggota/i],
  ['PaketUmroh', /Paket Umroh/i],
  ['JadwalUmroh', /Jadwal Keberangkatan Umroh/i],
  ['TabunganUmrohAdmin', /Tabungan Umroh Anggota/i]
];

test.describe('14G koperasi admin @14g', () => {
  let runtimeErrors;

  test.beforeEach(async ({ page }) => { runtimeErrors = monitorRuntimeErrors(page); });
  test.afterEach(async () => {
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript pada halaman admin koperasi').toEqual([]);
  });

  test('route operasional tetap HTML dan tidak overflow pada viewport admin', async ({ page }) => {
    for (const [route, heading] of routes) {
      const response = await page.goto(route, { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, response, new RegExp(`/${route}(?:$|[?#])`));
      await expect(page.getByRole('heading', { name: heading }).first()).toBeVisible();
      await expectNoHorizontalOverflow(page);
    }
  });
});

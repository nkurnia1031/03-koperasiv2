const fs = require('fs');
const { test, expect } = require('@playwright/test');
const {
  adminAuthFile,
  ensureAuthDirectory,
  isAuthenticated,
  loginAsAdmin
} = require('./helpers/session');

test('simpan atau perbarui sesi Admin', async ({ browser, baseURL }) => {
  ensureAuthDirectory();
  const hasStoredState = fs.existsSync(adminAuthFile);
  const context = await browser.newContext({
    baseURL,
    storageState: hasStoredState ? adminAuthFile : undefined
  });
  const page = await context.newPage();

  await page.goto('HRD-Karyawan', { waitUntil: 'domcontentloaded' });
  if (!(await isAuthenticated(page))) {
    await loginAsAdmin(page);
    await page.goto('HRD-Karyawan', { waitUntil: 'domcontentloaded' });
  }

  await expect(page).toHaveURL(/\/HRD-Karyawan(?:$|[?#])/);
  await expect(page.getByRole('heading', { name: /Karyawan/i }).first()).toBeVisible();
  await context.storageState({ path: adminAuthFile });
  await context.close();
});

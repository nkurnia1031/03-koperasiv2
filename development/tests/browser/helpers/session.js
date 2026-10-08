const fs = require('fs');
const path = require('path');

const authDirectory = path.resolve(__dirname, '..', '.auth');
const adminAuthFile = path.join(authDirectory, 'admin.json');

function ensureAuthDirectory() {
  fs.mkdirSync(authDirectory, { recursive: true });
}

async function isAuthenticated(page) {
  const url = page.url();
  if (/\/(Login|OTPLogin)(?:$|[/?#])/i.test(url)) return false;

  const body = await page.locator('body').innerText().catch(() => '');
  return !/Silakan login terlebih dahulu|Nomor Pekerja|Masuk ke akun|Permintaan belum dapat diproses|Akses ditolak/i.test(body);
}

async function loginAsAdmin(page) {
  const username = process.env.E2E_ADMIN_USERNAME;
  const password = process.env.E2E_ADMIN_PASSWORD;

  if (!username || !password) {
    throw new Error(
      'Sesi Admin belum tersedia atau sudah kedaluwarsa. Jalankan browser:auth dengan E2E_ADMIN_USERNAME dan E2E_ADMIN_PASSWORD.'
    );
  }

  await page.goto('Login', { waitUntil: 'domcontentloaded' });
  await page.locator('#exampleInputEmail').fill(username);
  await page.locator('#exampleInputpass').fill(password);

  const loginButton = page.getByRole('button', { name: /^Login$/ }).last();
  await loginButton.waitFor({ state: 'visible' });
  await loginButton.click();
  await page.waitForURL(url => !/\/(Login|OTPLogin)(?:$|[/?#])/i.test(url.pathname), { timeout: 20_000 });
}

module.exports = {
  adminAuthFile,
  ensureAuthDirectory,
  isAuthenticated,
  loginAsAdmin
};

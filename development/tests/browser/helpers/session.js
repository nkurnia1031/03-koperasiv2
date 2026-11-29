const fs = require('fs');
const path = require('path');

const authDirectory = path.resolve(__dirname, '..', '.auth');
const adminAuthFile = path.resolve(
  process.env.E2E_ADMIN_AUTH_FILE || path.join(authDirectory, 'admin.json')
);

function ensureAuthDirectory() {
  fs.mkdirSync(authDirectory, { recursive: true });
}

async function isAuthenticated(page) {
  const url = page.url();
  if (/\/(Login|OTPLogin)(?:$|[/?#])/i.test(url)) return false;

  const body = await page.locator('body').innerText().catch(() => '');
  return !/Silakan login terlebih dahulu|Nomor Pekerja|Masuk ke akun|Permintaan belum dapat diproses|Akses ditolak/i.test(body);
}

async function loginAsAdmin(page, credentialOverride = null) {
  const credentialFile = process.env.E2E_ADMIN_CREDENTIALS_FILE;
  const localCredentials = credentialOverride || (credentialFile && fs.existsSync(path.resolve(credentialFile))
    ? JSON.parse(fs.readFileSync(path.resolve(credentialFile), 'utf8'))
    : {});
  const username = credentialOverride?.username || process.env.E2E_ADMIN_USERNAME || localCredentials.username;
  const password = credentialOverride?.password || process.env.E2E_ADMIN_PASSWORD || localCredentials.password;

  if (!username || !password) {
    throw new Error(
      'Kredensial login test belum tersedia. Jalankan fixture browser sesuai scope-nya.'
    );
  }

  await page.goto('Login', { waitUntil: 'domcontentloaded' });
  await page.locator('#exampleInputEmail').fill(username);
  await page.locator('#exampleInputpass').fill(password);

  const browserDiagnostics = { posts: [], crossOriginLoginTargets: [], pageErrors: [] };
  page.on('request', request => {
    if (request.method() !== 'POST') return;
    try {
      const url = new URL(request.url());
      browserDiagnostics.posts.push(`${url.host}${url.pathname}`);
    } catch (_) {
      // Ignore malformed or non-HTTP request URLs.
    }
  });
  page.on('pageerror', error => browserDiagnostics.pageErrors.push(`${error.name}: ${error.message}`));
  const localOrigin = new URL(page.url()).origin;
  await page.route('**/ProsesLogin', route => {
    const requestOrigin = new URL(route.request().url()).origin;
    if (requestOrigin !== localOrigin) {
      browserDiagnostics.crossOriginLoginTargets.push(requestOrigin);
      return route.abort('blockedbyclient');
    }
    return route.continue();
  });
  await page.evaluate(() => {
    const form = document.querySelector('#exampleInputEmail')?.closest('form');
    if (form) {
      window.__loginFormSubmitCount = 0;
      form.addEventListener('submit', () => { window.__loginFormSubmitCount += 1; });
    }
  });

  const turnstileBypassed = await page.evaluate(() => window.KJPPT_TURNSTILE_BYPASSED === true);
  if (!turnstileBypassed) {
    throw new Error('Local login fixture did not enable the expected Turnstile bypass.');
  }

  const loginButton = page.getByRole('button', { name: /^Login$/ }).last();
  await loginButton.waitFor({ state: 'visible' });
  if (!(await loginButton.isEnabled())) {
    throw new Error('Login button is disabled although the local Turnstile bypass is enabled.');
  }

  const loginResponsePromise = page.waitForResponse(
    response => new URL(response.url()).pathname.endsWith('/ProsesLogin'),
    { timeout: 20_000 }
  ).catch(() => null);
  await loginButton.click();

  const loginResponse = await loginResponsePromise;
  if (!loginResponse) {
    const formSubmitCount = await page.evaluate(() => window.__loginFormSubmitCount || 0);
    throw new Error(
      `Login form did not receive a response from ProsesLogin within 20 seconds ` +
      `(form submits: ${formSubmitCount}; POST targets: ${browserDiagnostics.posts.join(', ') || 'none'}; ` +
      `cross-origin login targets blocked: ${browserDiagnostics.crossOriginLoginTargets.join(', ') || 'none'}; ` +
      `page errors: ${browserDiagnostics.pageErrors.join(' | ') || 'none'}).`
    );
  }

  const responseContentType = loginResponse.headers()['content-type'] || '';
  const responseBody = await loginResponse.text();
  let loginPayload = null;
  let responseParsedAsJson = false;
  try {
    loginPayload = JSON.parse(responseBody);
    responseParsedAsJson = true;
  } catch (_) {
    // The status and content type below are enough to diagnose a non-JSON response.
  }
  if (!loginResponse.ok() || loginPayload?.status !== true) {
    const responseMediaType = responseContentType.split(';', 1)[0].trim().toLowerCase();
    const safeMediaType = ['application/json', 'text/html', 'text/plain'].includes(responseMediaType)
      ? responseMediaType
      : 'other';
    const exceptionType = responseBody.match(/\bUncaught\s+(TypeError|PDOException|RuntimeException|Error|Exception)\b/i)?.[1];
    const failureCategory = exceptionType
      ? `server exception type ${exceptionType}`
      : /\bSQLSTATE\[[A-Z0-9]+\]/i.test(responseBody)
        ? 'server database failure'
        : /\b(?:Warning|Notice|Deprecated|Fatal error)\b/i.test(responseBody)
          ? 'PHP diagnostic in response'
          : safeMediaType === 'application/json' && !responseParsedAsJson
            ? 'malformed JSON response'
            : !responseParsedAsJson
              ? `unexpected ${safeMediaType} response`
              : 'application response rejected';
    throw new Error(`ProsesLogin returned HTTP ${loginResponse.status()}: login response was not accepted (${failureCategory})`);
  }

  await page.waitForURL(url => !/\/(Login|OTPLogin)(?:$|[/?#])/i.test(url.pathname), { timeout: 20_000 });
}

module.exports = {
  adminAuthFile,
  ensureAuthDirectory,
  isAuthenticated,
  loginAsAdmin,
  loginWithCredentials: loginAsAdmin
};

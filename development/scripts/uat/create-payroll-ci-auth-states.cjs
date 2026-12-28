'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const { loginWithCredentials } = require('../../tests/browser/helpers/session');

const developmentRoot = fs.realpathSync(path.resolve(__dirname, '../..'));
const authRoot = path.join(developmentRoot, 'tests', 'browser', '.auth');
const baseUrl = process.env.E2E_BASE_URL;
const authScope = process.env.PAYROLL_UAT_AUTH_SCOPE || '28b';
const stateFilesByScope = {
  '28b': {
    admin: 'admin.json',
    bendahara: 'payroll-28b-bendahara.json',
    denied: 'payroll-28b-employee-denied.json'
  },
  '28c': {
    admin: 'payroll-28c-admin.json',
    bendahara: 'payroll-28c-bendahara.json',
    denied: 'payroll-28c-employee-denied.json'
  },
  '28d': {
    admin: 'payroll-28d-admin.json',
    bendahara: 'payroll-28d-bendahara.json',
    denied: 'payroll-28d-employee-denied.json'
  },
  '56': {
    admin: 'payroll-56-admin.json',
    bendahara: 'payroll-56-bendahara.json',
    denied: 'payroll-56-employee.json',
    pimpinan: 'payroll-56-pimpinan.json'
  },
  '75': {
    admin: 'hris-75-admin.json',
    bendahara: 'hris-75-bendahara.json',
    denied: 'hris-75-employee.json',
    pimpinan: 'hris-75-pimpinan.json',
    auditor: 'hris-75-auditor.json'
  }
};
const stateFiles = stateFilesByScope[authScope];
const identities = [
  {
    username: process.env.PAYROLL_UAT_ADMIN_LOGIN,
    password: process.env.PAYROLL_UAT_ADMIN_PASSWORD,
    environmentPath: 'PAYROLL_UAT_ADMIN_AUTH_FILE',
    file: stateFiles?.admin
  },
  {
    username: process.env.PAYROLL_UAT_BENDAHARA_LOGIN,
    password: process.env.PAYROLL_UAT_BENDAHARA_PASSWORD,
    environmentPath: 'PAYROLL_UAT_BENDAHARA_AUTH_FILE',
    file: stateFiles?.bendahara
  },
  {
    username: 'UAT-EMP-EMPLOYEE',
    password: process.env.PAYROLL_UAT_EMPLOYEE_PASSWORD,
    environmentPath: 'PAYROLL_UAT_DENIED_AUTH_FILE',
    file: stateFiles?.denied
  },
  ...(stateFiles?.pimpinan ? [{
    username: process.env.PAYROLL_UAT_PIMPINAN_LOGIN,
    password: process.env.PAYROLL_UAT_PIMPINAN_PASSWORD,
    environmentPath: 'PAYROLL_UAT_PIMPINAN_AUTH_FILE',
    file: stateFiles.pimpinan
  }] : []),
  ...(stateFiles?.auditor ? [{
    username: process.env.PAYROLL_UAT_AUDITOR_LOGIN,
    password: process.env.PAYROLL_UAT_AUDITOR_PASSWORD,
    environmentPath: 'PAYROLL_UAT_AUDITOR_AUTH_FILE',
    file: stateFiles.auditor
  }] : [])
];

function isWithin(child, parent) {
  const relative = path.relative(parent, child);
  return relative !== '' && relative !== '..' && !relative.startsWith(`..${path.sep}`) && !path.isAbsolute(relative);
}

let parsedBaseUrl;
try {
  parsedBaseUrl = new URL(baseUrl);
} catch (_) {
  parsedBaseUrl = null;
}

if (process.env.GITHUB_ACTIONS !== 'true' || process.env.PAYROLL_UAT_CI !== '1') {
  throw new Error('Payroll UAT auth states can only be created by the GitHub Actions fixture job.');
}
if (!stateFiles) throw new Error('Payroll UAT auth-state scope is not an approved fixture.');
if (
  !parsedBaseUrl ||
  parsedBaseUrl.protocol !== 'http:' ||
  !['localhost', '127.0.0.1', '[::1]'].includes(parsedBaseUrl.hostname.toLowerCase()) ||
  parsedBaseUrl.username || parsedBaseUrl.password || parsedBaseUrl.search || parsedBaseUrl.hash
) {
  throw new Error('Payroll UAT auth states require the configured local application URL.');
}
for (const identity of identities) {
  if (!identity.username || !identity.password) throw new Error('A generated synthetic payroll identity is missing.');
  if (!identity.file || process.env[identity.environmentPath] !== `tests/browser/.auth/${identity.file}`) {
    throw new Error('A payroll UAT auth-state path is outside the fixed fixture contract.');
  }
}

fs.mkdirSync(authRoot, { recursive: true, mode: 0o700 });
const resolvedAuthRoot = fs.realpathSync(authRoot);
if (!isWithin(resolvedAuthRoot, developmentRoot)) throw new Error('Payroll UAT auth directory resolved outside the workspace.');

const createdFiles = [];

async function main() {
  const browser = await chromium.launch({ headless: true, args: ['--no-proxy-server'] });
  try {
    for (const identity of identities) {
      const file = path.join(authRoot, identity.file);
      if (fs.existsSync(file)) throw new Error('Refusing to overwrite an existing browser session state.');

      const context = await browser.newContext({ baseURL: parsedBaseUrl.toString() });
      try {
        const page = await context.newPage();
        await loginWithCredentials(page, { username: identity.username, password: identity.password });
        await context.storageState({ path: file });
        fs.chmodSync(file, 0o600);
        createdFiles.push(file);
      } finally {
        await context.close();
      }
    }
    process.stdout.write(`${identities.length} synthetic payroll browser states created in the runner workspace.\n`);
  } finally {
    await browser.close();
  }
}

main().catch(error => {
  for (const file of createdFiles) fs.rmSync(file, { force: true });
  process.stderr.write(`Unable to create synthetic payroll UAT sessions: ${error.message}\n`);
  process.exitCode = 1;
});

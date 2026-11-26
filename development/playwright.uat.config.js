const { URL } = require('node:url');
const baseConfig = require('./playwright.config');

const baseURL = new URL(
  process.env.E2E_BASE_URL || 'http://localhost/2024/panel.koperasi-ppt.com'
);
const localHosts = new Set(['localhost', '127.0.0.1', '[::1]']);

if (
  baseURL.protocol !== 'http:' ||
  !localHosts.has(baseURL.hostname.toLowerCase()) ||
  baseURL.username ||
  baseURL.password ||
  baseURL.search ||
  baseURL.hash
) {
  throw new Error(
    'Payroll UAT Playwright only accepts an HTTP localhost URL without credentials, query, or fragment.'
  );
}

baseURL.pathname = `${baseURL.pathname.replace(/\/+$/, '')}/`;

module.exports = {
  ...baseConfig,
  testDir: './tests/uat',
  outputDir: './test-results/uat-playwright',
  reporter: [
    ['list'],
    ['html', { outputFolder: 'playwright-report/uat-playwright', open: 'never' }]
  ],
  use: {
    ...baseConfig.use,
    channel: undefined,
    baseURL: baseURL.toString(),
    screenshot: 'off',
    video: 'off',
    trace: 'off'
  }
};

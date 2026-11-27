'use strict';

const { URL } = require('node:url');
const baseConfig = require('./playwright.config');

const baseURL = new URL(process.env.E2E_BASE_URL || 'http://localhost/2024/panel.koperasi-ppt.com');
const localHosts = new Set(['localhost', '127.0.0.1', '[::1]']);

if (
  baseURL.protocol !== 'http:' ||
  !localHosts.has(baseURL.hostname.toLowerCase()) ||
  baseURL.username ||
  baseURL.password ||
  baseURL.search ||
  baseURL.hash
) {
  throw new Error('Payroll light smoke only accepts an HTTP localhost URL without credentials, query, or fragment.');
}

baseURL.pathname = `${baseURL.pathname.replace(/\/+$/, '')}/`;

module.exports = {
  ...baseConfig,
  testDir: './tests/payroll-smoke',
  outputDir: './test-results/payroll-light-smoke',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 90_000,
  expect: { timeout: 10_000 },
  reporter: [['list']],
  use: {
    ...baseConfig.use,
    channel: undefined,
    baseURL: baseURL.toString(),
    storageState: undefined,
    screenshot: 'off',
    video: 'off',
    trace: 'off'
  },
  projects: [{
    name: 'payroll-light-smoke',
    use: { viewport: { width: 1440, height: 900 } }
  }]
};

'use strict';

const { URL } = require('node:url');
const baseConfig = require('./playwright.config');

const baseURL = new URL(process.env.E2E_BASE_URL || 'http://127.0.0.1:8080');
const localHosts = new Set(['localhost', '127.0.0.1', '[::1]']);

if (
  baseURL.protocol !== 'http:' ||
  !localHosts.has(baseURL.hostname.toLowerCase()) ||
  baseURL.username ||
  baseURL.password ||
  baseURL.search ||
  baseURL.hash
) {
  throw new Error('HRIS #75 unified E2E only accepts an HTTP localhost URL without credentials, query, or fragment.');
}

baseURL.pathname = `${baseURL.pathname.replace(/\/+$/, '')}/`;

module.exports = {
  ...baseConfig,
  testDir: './tests/uat',
  testMatch: /hris-75-unified-e2e\.spec\.js/,
  outputDir: './test-results/hris-75-e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 120_000,
  expect: { timeout: 12_000 },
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
    name: 'hris-75-unified-e2e',
    use: { viewport: { width: 1440, height: 900 } }
  }]
};

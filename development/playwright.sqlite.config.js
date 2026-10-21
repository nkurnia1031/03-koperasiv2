const { defineConfig } = require('@playwright/test');
const { validateRuntimeEnvironment } = require('./scripts/e2e/sqlite-run-context.cjs');
const path = require('node:path');

const runtime = validateRuntimeEnvironment(process.env, {
  repositoryRoot: path.resolve(__dirname, '..')
});

module.exports = defineConfig({
  testDir: './tests',
  testMatch: ['e2e/sqlite-runtime.spec.js', 'uat/sqlite/**/*.spec.js'],
  outputDir: path.join(runtime.outputDirectory, 'test-results'),
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 45_000,
  expect: { timeout: 8_000 },
  reporter: 'list',
  use: {
    baseURL: runtime.baseURL,
    browserName: 'chromium',
    headless: true,
    locale: 'id-ID',
    timezoneId: 'Asia/Jakarta',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure'
  }
});

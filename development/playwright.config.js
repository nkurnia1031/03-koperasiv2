const { defineConfig, devices } = require('@playwright/test');
const path = require('path');

const baseURL = `${(process.env.E2E_BASE_URL || 'http://localhost/2024/panel.koperasi-ppt.com').replace(/\/$/, '')}/`;
const authFile = path.resolve(
  process.env.E2E_ADMIN_AUTH_FILE || path.join(__dirname, 'tests', 'browser', '.auth', 'admin.json')
);
const launchOptions = process.env.E2E_NO_PROXY === 'true' ? { args: ['--no-proxy-server'] } : undefined;

module.exports = defineConfig({
  testDir: './tests/browser',
  outputDir: './test-results/artifacts',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 45_000,
  expect: { timeout: 8_000 },
  reporter: [
    ['list'],
    ['html', { outputFolder: 'playwright-report', open: 'never' }]
  ],
  use: {
    baseURL,
    channel: process.env.E2E_BROWSER_CHANNEL || 'chrome',
    locale: 'id-ID',
    timezoneId: 'Asia/Jakarta',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
    ...(launchOptions ? { launchOptions } : {})
  },
  projects: [
    {
      name: 'auth',
      testMatch: /auth\.setup\.spec\.js/,
      use: { viewport: { width: 1440, height: 900 } }
    },
    {
      name: 'desktop-chrome',
      testIgnore: /auth\.setup\.spec\.js/,
      use: {
        storageState: authFile,
        viewport: { width: 1440, height: 900 }
      }
    },
    {
      name: 'tablet-chrome',
      testIgnore: /auth\.setup\.spec\.js/,
      use: {
        storageState: authFile,
        viewport: { width: 1024, height: 768 }
      }
    },
    {
      name: 'mobile-chrome',
      testIgnore: /auth\.setup\.spec\.js/,
      use: {
        ...devices['Pixel 7'],
        storageState: authFile
      }
    }
  ]
});

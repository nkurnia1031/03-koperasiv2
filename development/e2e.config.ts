import type { E2EConfig } from 'e2e';
import { web } from '@e2e-dev/web';

const defaultBaseUrl = 'http://localhost/2024/panel.koperasi-ppt.com';
const baseUrl = new URL(process.env.E2E_BASE_URL || defaultBaseUrl);
const localHosts = new Set(['localhost', '127.0.0.1', '[::1]']);

if (
  baseUrl.protocol !== 'http:' ||
  !localHosts.has(baseUrl.hostname.toLowerCase()) ||
  baseUrl.username ||
  baseUrl.password ||
  baseUrl.search ||
  baseUrl.hash
) {
  throw new Error(
    'UAT e2e only accepts an HTTP localhost URL without credentials, query, or fragment.'
  );
}

baseUrl.pathname = `${baseUrl.pathname.replace(/\/+$/, '')}/`;

export default {
  tests: 'tests/uat/**/*.e2e.ts',
  targets: [
    {
      name: 'local-chromium',
      engine: web(),
      app: { url: baseUrl.toString() },
    },
  ],
  workers: 1,
  retries: 0,
  cache: 'off',
  output: 'test-results/e2e',
  trace: 'retain-on-failure',
} satisfies E2EConfig;

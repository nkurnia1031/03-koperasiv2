const fs = require('node:fs');
const path = require('node:path');
const { test, expect } = require('@playwright/test');

const developmentRoot = path.resolve(__dirname, '../..');
const authRoot = path.resolve(__dirname, '../browser/.auth');
const disposableConfirmation = 'KJPPT_28B_DISPOSABLE_ONLY';

function authState(role) {
  const environmentNames = {
    admin: 'PAYROLL_UAT_ADMIN_AUTH_FILE',
    denied: 'PAYROLL_UAT_DENIED_AUTH_FILE',
    pimpinan: 'PAYROLL_UAT_PIMPINAN_AUTH_FILE'
  };
  const defaults = {
    admin: 'tests/browser/.auth/payroll-56-admin.json',
    denied: 'tests/browser/.auth/payroll-56-employee.json',
    pimpinan: 'tests/browser/.auth/payroll-56-pimpinan.json'
  };
  const configured = process.env[environmentNames[role]] || defaults[role];
  const resolved = path.resolve(developmentRoot, configured);
  const relative = path.relative(authRoot, resolved);
  if (relative === '' || relative === '..' || relative.startsWith(`..${path.sep}`) || path.isAbsolute(relative)) {
    throw new Error(`${environmentNames[role]} must point inside tests/browser/.auth.`);
  }
  return resolved;
}

function assertPreconditions() {
  if (
    process.env.GITHUB_ACTIONS !== 'true' ||
    process.env.PAYROLL_UAT_CI !== '1' ||
    process.env.PAYROLL_RELEASE_GATE_CI !== '1' ||
    process.env.PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA !== disposableConfirmation
  ) {
    throw new Error('Payroll release gate UAT requires its guarded disposable GitHub Actions job.');
  }
  for (const role of ['admin', 'pimpinan', 'denied']) {
    if (!fs.existsSync(authState(role))) throw new Error(`The synthetic ${role} session state is unavailable.`);
  }
}

async function openRolePage(browser, baseURL, testInfo, role) {
  const context = await browser.newContext({
    baseURL,
    storageState: authState(role),
    viewport: testInfo.project.use.viewport || { width: 1440, height: 900 },
    locale: 'id-ID',
    timezoneId: 'Asia/Jakarta'
  });
  return { context, page: await context.newPage() };
}

async function expectJsonPost(responsePromise) {
  const response = await responsePromise;
  expect(response.request().method()).toBe('POST');
  expect(response.headers()['content-type'] || '').toMatch(/application\/json/i);
  return response;
}

test.describe('Payroll production release gate @payroll-release-gate', () => {
  test.describe.configure({ mode: 'serial' });

  test.beforeAll(() => {
    assertPreconditions();
  });

  test('admin records evidence, re-accepts and activates only the current snapshot', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'admin');
    try {
      const pageResponse = await page.goto('HRD-Payroll-Release-Gate', { waitUntil: 'domcontentloaded' });
      expect(pageResponse.request().method()).toBe('GET');
      expect(pageResponse.status()).toBe(200);
      expect(pageResponse.headers()['content-type'] || '').toMatch(/text\/html/i);
      await expect(page.locator('.badge').filter({ hasText: 'Aktif' }).first()).toBeVisible();

      await page.locator('#releaseEvidenceKey').selectOption('parallel_run');
      await page.locator('#releaseEvidenceStatus').selectOption('accepted');
      await page.locator('#releaseEvidenceReference').fill('http://evidence.example.invalid/payroll56/release-invalid');
      const invalidResponsePromise = page.waitForResponse(response => response.url().includes('HRD-Payroll-Release-Evidence'));
      await page.getByRole('button', { name: 'Catat bukti' }).click();
      const invalidResponse = await expectJsonPost(invalidResponsePromise);
      expect(invalidResponse.status()).toBe(422);
      await expect(page.locator('#payrollReleaseMessage')).toContainText(/HTTPS/i);

      await page.locator('#releaseEvidenceStatus').selectOption('failed');
      await page.locator('#releaseEvidenceReference').fill('https://evidence.example.invalid/payroll56/release-failed');
      const failedResponsePromise = page.waitForResponse(response => response.url().includes('HRD-Payroll-Release-Evidence'));
      const failedEvidenceResult = expectJsonPost(failedResponsePromise).then(async response => ({
        response,
        gateState: (await response.json()).data.status,
      }));
      const failedGateReload = page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 8000 });
      const failedGateTransition = Promise.all([failedEvidenceResult, failedGateReload]);
      const failedSubmit = page.getByRole('button', { name: 'Catat bukti' }).click();
      const [[{ response: failedResponse, gateState: failedGateState }, failedGatePageResponse]] = await Promise.all([
        failedGateTransition,
        failedSubmit,
      ]);
      expect(failedResponse.status()).toBe(200);
      expect(failedGateState.ready).toBe(false);
      expect(failedGateState.accepted).toBe(false);
      expect(failedGateState.active).toBe(false);
      expect(failedGateState.evidence.parallel_run.status).toBe('failed');
      expect(failedGateState.blockers.map(blocker => blocker.evidence_key)).toContain('parallel_run');
      expect(failedGatePageResponse?.request().method()).toBe('GET');
      expect(failedGatePageResponse?.status()).toBe(200);
      await expect(page.getByText('Belum siap', { exact: true })).toBeVisible();
      await expect(
        page.getByRole('region', { name: 'Bukti yang wajib tersedia' }).getByText('Gagal', { exact: true }),
      ).toBeVisible();
      await expect(page.getByText('Finalisasi payroll tetap fail-closed.')).toBeVisible();
      await expect(page.locator('[data-release-action="accept"]')).toBeDisabled();

      const blockedLeader = await openRolePage(browser, baseURL, testInfo, 'pimpinan');
      try {
        await blockedLeader.page.goto('HRD-Payroll-Release-Gate', { waitUntil: 'domcontentloaded' });
        await expect(blockedLeader.page.locator('[data-release-action="accept"]')).toBeDisabled();
      } finally {
        await blockedLeader.context.close();
      }

      await page.locator('#releaseEvidenceKey').selectOption('parallel_run');
      await page.locator('#releaseEvidenceStatus').selectOption('accepted');
      await page.locator('#releaseEvidenceReference').fill('https://evidence.example.invalid/payroll56/release-accepted');
      const acceptedEvidencePromise = page.waitForResponse(response => response.url().includes('HRD-Payroll-Release-Evidence'));
      const acceptedEvidenceResult = expectJsonPost(acceptedEvidencePromise).then(async response => ({
        response,
        gateState: (await response.json()).data.status,
      }));
      const acceptedGateReload = page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 8000 });
      const acceptedGateTransition = Promise.all([
        acceptedEvidenceResult,
        acceptedGateReload,
      ]);
      const acceptedSubmit = page.getByRole('button', { name: 'Catat bukti' }).click();
      const [[{ response: acceptedEvidenceResponse, gateState: acceptedGateState }, acceptedGatePageResponse]] = await Promise.all([
        acceptedGateTransition,
        acceptedSubmit,
      ]);
      expect(acceptedEvidenceResponse.status()).toBe(200);
      expect(acceptedGateState.ready).toBe(true);
      expect(acceptedGateState.accepted).toBe(false);
      expect(acceptedGateState.active).toBe(false);
      expect(acceptedGateState.evidence.parallel_run.status).toBe('accepted');
      expect(acceptedGateState.blockers).toEqual([]);
      expect(acceptedGatePageResponse?.request().method()).toBe('GET');
      expect(acceptedGatePageResponse?.status()).toBe(200);
      expect(acceptedGatePageResponse?.headers()['content-type'] || '').toMatch(/text\/html/i);
      await expect(page.getByText('Siap ditinjau', { exact: true })).toBeVisible();
      await expect(page.getByText(/finalisasi tetap fail-closed sampai aktivasi/i)).toBeVisible();

      const leader = await openRolePage(browser, baseURL, testInfo, 'pimpinan');
      try {
        const leaderResponse = await leader.page.goto('HRD-Payroll-Release-Gate', { waitUntil: 'domcontentloaded' });
        expect(leaderResponse.status()).toBe(200);
        await expect(leader.page.locator('#releaseEvidenceForm')).toHaveCount(0);
        await expect(leader.page.locator('[data-release-action="accept"]')).toBeEnabled();
        leader.page.once('dialog', dialog => dialog.accept());
        const acceptancePromise = leader.page.waitForResponse(response => response.url().includes('HRD-Payroll-Release-Accept'));
        await leader.page.locator('[data-release-action="accept"]').click();
        const acceptanceResponse = await expectJsonPost(acceptancePromise);
        expect(acceptanceResponse.status()).toBe(200);
        await expect(leader.page.getByText(/Gate diterima pada/)).toBeVisible();
      } finally {
        await leader.context.close();
      }
      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(page.getByText(/Gate diterima pada/)).toBeVisible();
      await expect(page.locator('[data-release-action="activate"]')).toBeEnabled();

      page.once('dialog', dialog => dialog.accept());
      const activationPromise = page.waitForResponse(response => response.url().includes('HRD-Payroll-Release-Activate'));
      await page.locator('[data-release-action="activate"]').click();
      const activationResponse = await expectJsonPost(activationPromise);
      expect(activationResponse.status()).toBe(200);
      await expect(page.locator('.badge').filter({ hasText: 'Aktif' }).first()).toBeVisible();

      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(page.getByText(/Finalisasi payroll produksi aktif sejak/)).toBeVisible();
      await expect(page.locator('a[href="https://evidence.example.invalid/payroll56/release-accepted"]')).toBeVisible();
    } finally {
      await context.close();
    }
  });

  test('employee role is denied from the production release gate', async ({ browser, baseURL }, testInfo) => {
    const { context, page } = await openRolePage(browser, baseURL, testInfo, 'denied');
    try {
      const response = await page.goto('HRD-Payroll-Release-Gate', { waitUntil: 'domcontentloaded' });
      expect(response.request().method()).toBe('GET');
      expect(response.status()).toBe(403);
      expect(response.headers()['content-type'] || '').toMatch(/text\/html/i);
      await expect(page.locator('body')).toContainText(/tidak memiliki akses|akses ditolak|permintaan belum dapat diproses/i);
    } finally {
      await context.close();
    }
  });
});

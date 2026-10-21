const { expect, test } = require('@playwright/test');
const { sessionRequest } = require('../../../e2e/helpers/synthetic-session');
const { memberFixtureState, provisionMemberFixture } = require('./member-fixture');

let memberFixture;

test.beforeAll(() => {
  memberFixture = provisionMemberFixture();
});

test('cooperative member can commit an Umrah savings plan and invalid requests leave it empty', async ({ page }) => {
  await page.goto('/Login', { waitUntil: 'domcontentloaded' });
  const sessionSetup = await sessionRequest(page, 'POST', { role_code: 'cooperative_member' });
  expect(sessionSetup.status).toBe(200);
  expect(sessionSetup.body.actor_id).toBe(memberFixture.actor_id);

  const apiResponsePromise = page.waitForResponse(response =>
    response.request().method() === 'GET'
    && new URL(response.url()).pathname.endsWith('/TabunganUmroh-Api')
  );
  const pageResponse = await page.goto('/TabunganUmroh', { waitUntil: 'domcontentloaded' });
  expect(pageResponse.status()).toBe(200);
  expect(pageResponse.headers()['content-type'] || '').toContain('text/html');
  const apiResponse = await apiResponsePromise;
  expect(apiResponse.status()).toBe(200);
  expect(apiResponse.headers()['content-type'] || '').toContain('application/json');
  const initialBody = await apiResponse.json();
  expect(initialBody.status).toBe(true);
  expect(initialBody.data.paket).toHaveLength(1);
  expect(initialBody.data.tabungan).toBeNull();
  const ownershipBeforeCommit = memberFixtureState('umrah-ownership');
  expect(ownershipBeforeCommit.own_active_count).toBe(0);
  expect(ownershipBeforeCommit.other_plan_owner_id).toBe(900001);
  expect(ownershipBeforeCommit.other_plan_status).toBe('Aktif');

  const invalidCommit = await page.evaluate(async () => {
    const response = await axiosInstance.post('TabunganUmroh-Komit', new FormData());
    return {
      status: response.status,
      contentType: response.headers['content-type'] || '',
      body: response.data
    };
  });
  expect(invalidCommit.status).toBe(200);
  expect(invalidCommit.contentType).toContain('application/json');
  expect(invalidCommit.body.status).toBe(false);
  expect(invalidCommit.body.message).toContain('Pilih paket');

  const afterInvalid = await page.evaluate(async () => {
    const response = await axiosInstance.get('TabunganUmroh-Api');
    return { status: response.status, body: response.data };
  });
  expect(afterInvalid.status).toBe(200);
  expect(afterInvalid.body.status).toBe(true);
  expect(afterInvalid.body.data.tabungan).toBeNull();

  await page.getByRole('button', { name: 'Simulasikan' }).click();
  const downPayment = page.locator('#umroh-simulator input[aria-describedby="uangMukaHelp"]');
  await downPayment.fill('0');
  await expect(page.locator('#umroh-simulator')).toContainText('Uang muka masih kurang');
  await expect(page.getByRole('button', { name: 'Pilih Paket Ini' })).toBeDisabled();
  await downPayment.fill('100000');
  await expect(page.getByRole('button', { name: 'Pilih Paket Ini' })).toBeEnabled();

  const commitResponsePromise = page.waitForResponse(response =>
    response.request().method() === 'POST'
    && new URL(response.url()).pathname.endsWith('/TabunganUmroh-Komit')
  );
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', { name: 'Pilih Paket Ini' }).click();
  const commitResponse = await commitResponsePromise;
  expect(commitResponse.status()).toBe(200);
  expect(commitResponse.headers()['content-type'] || '').toContain('application/json');
  expect(commitResponse.request().headers()['x-hrd-csrf']).toBeTruthy();
  await page.waitForURL(/\/TabunganUmroh-Progres(?:$|[?#])/, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('body')).toContainText('Progress Tabungan');
  await page.reload({ waitUntil: 'domcontentloaded' });
  await expect(page.locator('body')).toContainText('Synthetic Umroh Package');
  const persisted = await page.evaluate(async () => {
    const response = await fetch('TabunganUmroh-Api', { credentials: 'same-origin' });
    return {
      status: response.status,
      contentType: response.headers.get('content-type') || '',
      body: await response.json()
    };
  });
  expect(persisted.status).toBe(200);
  expect(persisted.contentType).toContain('application/json');
  expect(persisted.body.status).toBe(true);
  expect(persisted.body.data.tabungan.status).toBe('Aktif');
  expect(persisted.body.data.tabungan.idPaketUmroh).toBe(1);
  const ownershipAfterCommit = memberFixtureState('umrah-ownership');
  expect(ownershipAfterCommit.own_active_count).toBe(1);
  expect(ownershipAfterCommit.other_plan_owner_id).toBe(900001);
  expect(ownershipAfterCommit.other_plan_status).toBe('Aktif');
});

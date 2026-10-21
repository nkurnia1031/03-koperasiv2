const { expect, test } = require('@playwright/test');
const { sessionRequest } = require('../../../e2e/helpers/synthetic-session');
const { provisionMemberFixture } = require('./member-fixture');

let memberFixture;

test.beforeAll(() => {
  memberFixture = provisionMemberFixture();
});

test('cooperative member can submit their suggestion and cannot edit another member suggestion', async ({ page }) => {
  await page.goto('/Login', { waitUntil: 'domcontentloaded' });
  const sessionSetup = await sessionRequest(page, 'POST', { role_code: 'cooperative_member' });
  expect(sessionSetup.status).toBe(200);
  expect(sessionSetup.body.actor_id).toBe(memberFixture.actor_id);

  const suggestion = `Synthetic member suggestion ${Date.now()}`;
  const suggestionPage = await page.goto('/SaranAnggota', { waitUntil: 'domcontentloaded' });
  expect(suggestionPage.status()).toBe(200);
  expect(suggestionPage.headers()['content-type'] || '').toContain('text/html');

  const listResponsePromise = page.waitForResponse(response =>
    response.request().method() === 'GET'
    && new URL(response.url()).pathname.endsWith('/SaranAnggota-Api')
  );
  await page.getByRole('link', { name: /Tambah Data/ }).click();
  const listResponse = await listResponsePromise;
  expect(listResponse.status()).toBe(200);
  expect(listResponse.headers()['content-type'] || '').toContain('application/json');

  await page.locator('#saran1').fill(suggestion);
  const canvas = page.locator('#ttdAnggota');
  await expect(canvas).toBeVisible();
  const bounds = await canvas.boundingBox();
  expect(bounds).not.toBeNull();
  await page.mouse.move(bounds.x + 24, bounds.y + bounds.height * 0.62);
  await page.mouse.down();
  await page.mouse.move(bounds.x + 80, bounds.y + bounds.height * 0.35, { steps: 5 });
  await page.mouse.move(bounds.x + 140, bounds.y + bounds.height * 0.66, { steps: 5 });
  await page.mouse.up();
  await expect(page.locator('#ttdAnggota1')).not.toHaveValue('');

  const createResponsePromise = page.waitForResponse(response =>
    response.request().method() === 'POST'
    && new URL(response.url()).pathname.endsWith('/SaranAnggota-CRUD')
  );
  await page.locator('#submitButton').click();
  const createResponse = await createResponsePromise;
  expect(createResponse.status()).toBe(200);
  expect(createResponse.headers()['content-type'] || '').toContain('application/json');
  expect(createResponse.request().headers()['x-hrd-csrf']).toBeTruthy();
  const createBody = await createResponse.json();
  expect(createBody.status).toBe(true);
  expect(createBody.data.msg).toContain('ditambahkan');
  await expect(page.locator('.toastjs-container[aria-hidden="false"]')).toContainText(createBody.data.msg);
  await expect(page.locator('#idTable tbody')).toContainText(suggestion);

  await page.evaluate(() => {
    const root = document.querySelector('#app');
    const component = root && root.__vue_app__ && root.__vue_app__._instance && root.__vue_app__._instance.proxy;
    if (!component || typeof component.EditData !== 'function' || typeof component.onSubmit !== 'function') {
      throw new Error('The Saran Anggota form handlers are not available for the denial journey.');
    }
    const records = component.data.all();
    const index = records.findIndex(record => String(record.idSaranAnggota) === '980001');
    if (index < 0) {
      throw new Error('The synthetic other-member suggestion is missing from the page data.');
    }
    component.EditData(index);
  });
  await expect(page.locator('#form-input')).toBeVisible();
  const deniedResponsePromise = page.waitForResponse(response =>
    response.request().method() === 'POST'
    && new URL(response.url()).pathname.endsWith('/SaranAnggota-CRUD')
  );
  await page.evaluate(() => {
    const component = document.querySelector('#app').__vue_app__._instance.proxy;
    component.onSubmit(new Event('submit'));
  });
  const denied = await deniedResponsePromise;
  expect(denied.status()).toBe(200);
  expect(denied.headers()['content-type'] || '').toContain('application/json');
  const deniedBody = await denied.json();
  expect(deniedBody.status).toBe(false);
  expect(deniedBody.data.msg).toMatch(/tidak memiliki izin/i);
  await expect(page.locator('.toastjs-container[aria-hidden="false"]').filter({ hasText: /tidak memiliki izin/i })).toBeVisible();

  const refreshedApiPromise = page.waitForResponse(response =>
    response.request().method() === 'GET'
    && new URL(response.url()).pathname.endsWith('/SaranAnggota-Api')
  );
  await page.reload({ waitUntil: 'domcontentloaded' });
  const refreshedApi = await refreshedApiPromise;
  expect(refreshedApi.status()).toBe(200);
  await expect(page.locator('#idTable tbody')).toContainText(suggestion);
  await expect(page.locator('#idTable tbody')).toContainText('Synthetic other-member suggestion');
  await expect(page.locator('#idTable tbody')).not.toContainText('Unauthorized member suggestion edit');
});

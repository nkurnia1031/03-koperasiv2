const { expect, test } = require('@playwright/test');
const {
  createSyntheticSession,
  readSyntheticSession,
  sessionRequest
} = require('./helpers/synthetic-session');

test('the real Login entrypoint uses this run’s synthetic SQLite fixture', async ({ page }) => {
  const appOrigin = new URL(process.env.KJPPT_SQLITE_E2E_BASE_URL).origin;
  await page.route('**/*', (route) => {
    const requestOrigin = new URL(route.request().url()).origin;
    return requestOrigin === appOrigin ? route.continue() : route.abort();
  });

  const response = await page.goto('/Login', { waitUntil: 'domcontentloaded' });

  expect(response).not.toBeNull();
  expect(response.status()).toBe(200);
  expect(response.headers()['content-type']).toContain('text/html');
  expect(response.headers()['x-kjppt-test-database-driver']).toBe('sqlite');
  expect(response.headers()['x-kjppt-test-run-id']).toBe(process.env.KJPPT_SQLITE_E2E_RUN_ID);
  expect(response.headers()['x-kjppt-test-schema-version']).toBe('1');
  expect(Number(response.headers()['x-kjppt-test-fixture-actors'])).toBeGreaterThan(0);
  await expect(page.locator('body')).toContainText('Login');

  const reloaded = await page.reload({ waitUntil: 'domcontentloaded' });
  expect(reloaded).not.toBeNull();
  expect(reloaded.status()).toBe(200);
  expect(reloaded.headers()['x-kjppt-test-run-id']).toBe(process.env.KJPPT_SQLITE_E2E_RUN_ID);
});

test('a test-only bootstrap creates a synthetic PHP session without real credentials', async ({ page }) => {
  const appOrigin = new URL(process.env.KJPPT_SQLITE_E2E_BASE_URL).origin;
  await page.route('**/*', (route) => {
    const requestOrigin = new URL(route.request().url()).origin;
    return requestOrigin === appOrigin ? route.continue() : route.abort();
  });
  await page.goto('/Login', { waitUntil: 'domcontentloaded' });

  const badMethod = await sessionRequest(page, 'PUT', { role_code: 'cooperative_member' });
  expect(badMethod.status).toBe(405);
  const badToken = await sessionRequest(page, 'GET', undefined, 'invalid-run-token');
  expect(badToken.status).toBe(403);
  expect((await sessionRequest(page, 'GET')).status).toBe(401);
  expect((await sessionRequest(page, 'POST', { role_code: 'real_person' })).status).toBe(404);

  const created = await createSyntheticSession(page, 'cooperative_member');
  expect(created.role_code).toBe('cooperative_member');
  expect(created.actor_name).toMatch(/^Synthetic /);
  expect(created.actor_number).toMatch(/^SYNTHETIC-/);

  const persisted = await readSyntheticSession(page);
  expect(persisted.role_codes).toContain('cooperative_member');
  expect(persisted.actor_id).toBe(created.actor_id);
  expect(await page.context().cookies(appOrigin)).toEqual(expect.arrayContaining([
    expect.objectContaining({ name: 'PHPSESSID' })
  ]));
});

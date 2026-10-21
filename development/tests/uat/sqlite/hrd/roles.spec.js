const fs = require('node:fs');
const path = require('node:path');
const { expect, test } = require('@playwright/test');
const { createSyntheticSession, readSyntheticSession } = require('../../../e2e/helpers/synthetic-session');
const { hrdRoleCatalog, prepareHrdOwnershipFixture, provisionHrdRoleFixture, readHrdSessionState } = require('./hrd-role-fixture');

const coverage = JSON.parse(fs.readFileSync(path.join(__dirname, 'hrd-role-coverage.json'), 'utf8'));
const expectedRoleCodes = Object.keys(coverage.roles).sort();
let catalog;

test.beforeAll(() => {
  catalog = hrdRoleCatalog();
  provisionHrdRoleFixture();
});

function catalogRoute(routeName) {
  const route = catalog.routes[routeName];
  expect(route, 'Route ' + routeName + ' must exist in the live registry.').toBeDefined();
  return route;
}

async function startSyntheticSession(page, roleCode) {
  const login = await page.goto('/Login', { waitUntil: 'domcontentloaded' });
  expect(login).not.toBeNull();
  expect(login.status()).toBe(200);

  const session = await createSyntheticSession(page, roleCode);
  expect(session.role_code).toBe(roleCode);
  expect(session.actor_id).toBeGreaterThan(0);

  const active = await readSyntheticSession(page);
  expect(active.actor_id).toBe(session.actor_id);
  expect(active.role_codes).toContain(roleCode);
  return session;
}

async function readSessionState(page) {
  const cookies = await page.context().cookies(process.env.KJPPT_SQLITE_E2E_BASE_URL);
  const sessionCookie = cookies.find(cookie => cookie.name === 'PHPSESSID');
  expect(sessionCookie, 'The synthetic application session must be present.').toBeDefined();
  return readHrdSessionState(sessionCookie.value);
}

test('coverage manifest follows the live HRD role seed and maps each role to allowed and denied routes', () => {
  expect(catalog.roles).toEqual(expectedRoleCodes);
  expect(catalog.seed_role_codes).toEqual(expectedRoleCodes);
  expect(catalog.fixture_role_codes).toEqual(expect.arrayContaining(expectedRoleCodes));
  expect(catalog.super_admin_seeded).toBe(true);

  for (const roleCode of expectedRoleCodes) {
    const mapping = coverage.roles[roleCode];
    expect(mapping.allowed, roleCode + ' needs one allowed HRD journey.').toBeTruthy();
    expect(mapping.denied, roleCode + ' needs one denied HRD journey.').toBeTruthy();
    const allowed = catalogRoute(mapping.allowed);
    expect(['active', 'migrated']).toContain(allowed.status);
    expect(allowed.workspace).toBe('hrd');
    if (roleCode !== 'super_admin') {
      expect(catalog.permissions[allowed.permission] || []).toContain(roleCode);
    }

    if (mapping.denied === '__blocked_protected_get__') {
      expect(catalog.blocked_protected_get_route.method).toBe('GET');
    } else {
      expect(['active', 'migrated']).toContain(catalogRoute(mapping.denied).status);
      expect(catalogRoute(mapping.denied).workspace).toBe('hrd');
      expect(catalog.permissions[catalogRoute(mapping.denied).permission] || []).not.toContain(roleCode);
    }
  }

  for (const entry of Object.values(coverage.workspace_navigation)) {
    const routeName = entry.route;
    expect(catalogRoute(routeName).workspace).toBe('hrd');
    expect(Object.hasOwn(catalog.permissions, catalogRoute(routeName).permission)).toBe(true);
    const probe = catalogRoute(entry.probe_route);
    expect(probe.workspace).toBe('hrd');
    expect(probe.response).toBe('html');
  }
});

for (const roleCode of expectedRoleCodes) {
  const mapping = coverage.roles[roleCode];

  test(roleCode + ' enters HRD, sees only granted workspace menus, and receives the expected deny response', async ({ page }) => {
    const session = await startSyntheticSession(page, roleCode);
    const guideResponse = await page.goto('/HRD-Guide', { waitUntil: 'domcontentloaded' });
    expect(guideResponse).not.toBeNull();
    expect(guideResponse.status()).toBe(200);
    await expect(page.locator('body')).toContainText(/Panduan Penggunaan/i);

    for (const [workspace, entry] of Object.entries(coverage.workspace_navigation)) {
      const routeName = entry.route;
      const permission = catalogRoute(routeName).permission;
      const expectedVisible = roleCode === 'super_admin'
        ? entry.super_admin_visible
        : (catalog.permissions[permission] || []).includes(roleCode);
      const link = page.locator('a[href="' + routeName + '"]').first();
      if (expectedVisible) {
        await expect(link, roleCode + ' should see the ' + workspace + ' entry granted by ' + permission + '.').toBeVisible();
        const probeRoute = entry.probe_route;
        const probePermission = catalogRoute(probeRoute).permission;
        if (roleCode !== 'super_admin') {
          expect(catalog.permissions[probePermission] || []).toContain(roleCode);
        }
        const response = await page.goto('/' + encodeURIComponent(probeRoute), { waitUntil: 'domcontentloaded' });
        expect(response, roleCode + ' should reach the ' + workspace + ' route.').not.toBeNull();
        expect(response.status()).toBe(200);
        expect(response.headers()['content-type'] || '').toContain('text/html');
        await expect(page.locator('body')).toContainText(new RegExp(entry.body_text, 'i'));
      } else {
        await expect(link, roleCode + ' should not see the ungranted ' + workspace + ' entry.').toHaveCount(0);
      }
    }

    const token = (await readSessionState(page)).csrf_token;
    const missingCsrf = await page.request.post('/Workspace-Switch', {
      form: { workspace: 'hrd', _hrd_csrf: 'invalid-synthetic-csrf' },
      maxRedirects: 0
    });
    expect(missingCsrf.status()).toBe(419);
    expect(missingCsrf.headers()['content-type'] || '').toContain('text/html');
    expect(await missingCsrf.text()).toMatch(/token keamanan/i);

    const switched = await page.request.post('/Workspace-Switch', {
      form: { workspace: 'hrd', _hrd_csrf: token },
      maxRedirects: 0
    });
    expect(switched.status()).toBe(303);
    expect(switched.headers()['location']).toMatch(/HRD-Dashboard$/);

    const persisted = await readSessionState(page);
    expect(persisted.actor_id).toBe(session.actor_id);
    expect(persisted.role_codes).toContain(roleCode);
    expect(persisted.workspace).toBe('hrd');

    const reloadedGuide = await page.goto('/HRD-Guide', { waitUntil: 'domcontentloaded' });
    expect(reloadedGuide).not.toBeNull();
    expect(reloadedGuide.status()).toBe(200);
    await expect(page.locator('body')).toContainText(/Panduan Penggunaan/i);
    expect((await readSyntheticSession(page)).role_codes).toContain(roleCode);

    if (mapping.denied === '__blocked_protected_get__') {
      const blocked = catalog.blocked_protected_get_route;
      expect(blocked.status).toBe('blocked');
      const response = await page.goto('/' + encodeURIComponent(blocked.route), { waitUntil: 'domcontentloaded' });
      expect(response).not.toBeNull();
      expect(response.status()).toBe(403);
      expect(response.headers()['content-type'] || '').toContain('text/html');
      await expect(page.locator('body')).toContainText(/Permintaan belum dapat diproses/i);
    } else {
      const deniedRoute = catalogRoute(mapping.denied);
      const denied = await page.goto('/' + encodeURIComponent(mapping.denied), { waitUntil: 'domcontentloaded' });
      expect(denied).not.toBeNull();
      expect(denied.status()).toBe(403);
      expect(denied.headers()['content-type'] || '').toContain('text/html');
      await expect(page.locator('body')).toContainText(/Permintaan belum dapat diproses|izin/i);
      expect(deniedRoute.response).toBe('html');
    }
  });
}

test('superadmin bypasses permission while authentication, method, CSRF, session context, and blocked routes remain enforced', async ({ browser, page }) => {
  const anonymousContext = await browser.newContext({ baseURL: process.env.KJPPT_SQLITE_E2E_BASE_URL });
  const anonymous = await anonymousContext.newPage();
  try {
    const unauthenticated = await anonymous.request.get('/HRD-Guide', { maxRedirects: 0 });
    expect(unauthenticated.status()).toBe(302);
    expect(unauthenticated.headers()['location']).toMatch(/Login$/);
  } finally {
    await anonymousContext.close();
  }

  const session = await startSyntheticSession(page, 'super_admin');
  expect((await readSyntheticSession(page)).role_codes).toEqual(['super_admin']);
  expect(catalog.permissions['hrd.guide.view']).not.toContain('super_admin');

  const allowed = await page.goto('/HRD-Guide', { waitUntil: 'domcontentloaded' });
  expect(allowed).not.toBeNull();
  expect(allowed.status()).toBe(200);
  await expect(page.locator('body')).toContainText(/Panduan Penggunaan/i);

  const wrongMethod = await page.request.post('/HRD-Guide', { maxRedirects: 0 });
  expect(wrongMethod.status()).toBe(405);
  expect(wrongMethod.headers()['content-type'] || '').toContain('text/html');

  const blocked = catalog.blocked_protected_get_route;
  const blockedResponse = await page.goto('/' + encodeURIComponent(blocked.route), { waitUntil: 'domcontentloaded' });
  expect(blockedResponse).not.toBeNull();
  expect(blockedResponse.status()).toBe(403);
  await expect(page.locator('body')).toContainText(/Permintaan belum dapat diproses/i);

  const token = (await readSessionState(page)).csrf_token;
  const stopWithoutImpersonation = await page.request.post('/HRD-Karyawan-Stop-Impersonation', {
    form: { _hrd_csrf: token },
    maxRedirects: 0
  });
  expect(stopWithoutImpersonation.status()).toBe(422);
  expect(await stopWithoutImpersonation.text()).toMatch(/login-as tidak ditemukan|sudah berakhir/i);

  const persisted = await readSessionState(page);
  expect(persisted.actor_id).toBe(session.actor_id);
  expect(persisted.role_codes).toEqual(['super_admin']);
  expect(persisted.hrd_impersonation).toBe(false);

  const ownershipFixture = prepareHrdOwnershipFixture();
  const otherEmployeeDocument = await page.request.get(
    '/HRD-ESS-Document-Download?id=' + encodeURIComponent(String(ownershipFixture.foreign_document_id)),
    { maxRedirects: 0 }
  );
  expect(otherEmployeeDocument.status()).toBe(422);
  expect(await otherEmployeeDocument.text()).toMatch(/tidak ditemukan atau tidak dapat diakses/i);
});

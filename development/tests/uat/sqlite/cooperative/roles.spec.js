const fs = require('node:fs');
const path = require('node:path');
const { expect, test } = require('@playwright/test');
const { createSyntheticSession, readSyntheticSession } = require('../../../e2e/helpers/synthetic-session');
const {
  cooperativeRoleCatalog,
  cooperativeRoleProfileState,
  memberFixtureState,
  provisionCooperativeRoleFixture
} = require('./cooperative-role-fixture');

const coverage = JSON.parse(fs.readFileSync(path.join(__dirname, 'cooperative-role-coverage.json'), 'utf8'));
const expectedRoleCodes = Object.keys(coverage.roles).sort();
let domainFixture;
let catalog;

test.beforeAll(() => {
  domainFixture = provisionCooperativeRoleFixture();
  catalog = cooperativeRoleCatalog();
});

function catalogRoute(routeName) {
  const route = catalog.routes[routeName];
  expect(route, 'Route ' + routeName + ' must exist in the live registry.').toBeDefined();
  return route;
}

async function startSyntheticSession(page, roleCode) {
  await page.goto('/Login', { waitUntil: 'domcontentloaded' });
  const session = await createSyntheticSession(page, roleCode);
  expect(session.role_code).toBe(roleCode);
  expect(session.actor_id).toBeGreaterThan(0);
  const activeSession = await readSyntheticSession(page);
  expect(activeSession.actor_id).toBe(session.actor_id);
  expect(activeSession.role_codes).toContain(roleCode);
  return session;
}

async function readCsrfToken(page) {
  await page.goto('/Daftar', { waitUntil: 'domcontentloaded' });
  const token = await page.evaluate(() => (
    document.querySelector('#form-daftar-anggota input[name="_hrd_csrf"]')?.value
    || document.querySelector('input[name="_hrd_csrf"]')?.value
    || document.querySelector('meta[name="csrf-token"]')?.content
    || window.axios?.defaults?.headers?.common?.['X-HRD-CSRF']
    || ''
  ));
  expect(token, 'The public registration page must expose the active session CSRF token.').not.toBe('');
  return token;
}

async function submitProfileUpdate(page, actorId, csrfToken, value) {
  return page.evaluate(async ({ targetId, token, fieldValue }) => {
    const form = new URLSearchParams();
    form.set('key', String(targetId));
    form.set('aksi', 'update');
    form.set('input[namaIbuKandung]', fieldValue);
    form.set('_hrd_csrf', token);
    const response = await fetch('/Profil-Update-Simpan', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: form.toString()
    });
    return {
      status: response.status,
      contentType: response.headers.get('content-type') || '',
      body: await response.text()
    };
  }, { targetId: actorId, token: csrfToken, fieldValue: value });
}

test('role coverage manifest maps every seeded non-member cooperative role and a protected blocked route', () => {
  expect(catalog.roles).toEqual(expectedRoleCodes);
  expect(catalog.fixture_role_codes, 'Every seeded cooperative role must exist in the isolated SQLite fixture.').toEqual(
    expect.arrayContaining(expectedRoleCodes)
  );
  expect(catalog.super_admin_seeded).toBe(true);
  expect(catalog.blocked_protected_get_route.route).toBeTruthy();

  for (const roleCode of expectedRoleCodes) {
    const mapping = coverage.roles[roleCode];
    expect(mapping.allowed, roleCode + ' needs one allowed journey.').toBeTruthy();
    expect(mapping.denied, roleCode + ' needs one denied journey.').toBeTruthy();
    expect(['active', 'migrated']).toContain(catalogRoute(mapping.allowed).status);
    expect(catalogRoute(mapping.allowed).workspace).toBe('cooperative');
    expect(['active', 'migrated']).toContain(catalogRoute(mapping.denied).status);
    expect(catalogRoute(mapping.denied).workspace).toBe('cooperative');
  }
});

for (const roleCode of expectedRoleCodes) {
  const mapping = coverage.roles[roleCode];

  test(roleCode + ' reaches its allowed cooperative workflow and is denied the migration route', async ({ page }) => {
    const session = await startSyntheticSession(page, roleCode);

    if (roleCode === 'cooperative_bendahara') {
      const csrfToken = await readCsrfToken(page);
      const changedValue = 'Synthetic Bendahara ' + Date.now();
      const response = await submitProfileUpdate(page, session.actor_id, csrfToken, changedValue);
      expect(response.status).toBeLessThan(400);
      expect(response.contentType).toContain('text/html');
      expect(response.body).toMatch(/location\.href=['"][^'"]+['"]/);

      const feedbackPage = await page.goto('/Daftar', { waitUntil: 'domcontentloaded' });
      expect(feedbackPage).not.toBeNull();
      expect(feedbackPage.status()).toBe(200);
      await expect(page.locator('body')).toContainText(/berhasil/i);

      const reopenedPage = await page.reload({ waitUntil: 'domcontentloaded' });
      expect(reopenedPage).not.toBeNull();
      expect(reopenedPage.status()).toBe(200);
      const persisted = cooperativeRoleProfileState(roleCode);
      expect(persisted.actor_id).toBe(session.actor_id);
      expect(persisted.namaIbuKandung).toBe(changedValue);
    } else if (roleCode === 'cooperative_access_manager') {
      const response = await page.goto('/' + encodeURIComponent(mapping.allowed), { waitUntil: 'domcontentloaded' });
      expect(response).not.toBeNull();
      expect(response.status()).toBe(200);
      expect(response.headers()['content-type'] || '').toContain('text/html');
      await expect(page.locator('body')).toContainText(/role\s*&\s*akses koperasi|peran\s*&\s*akses koperasi/i);
    } else {
      const response = await page.goto('/' + encodeURIComponent(mapping.allowed), { waitUntil: 'domcontentloaded' });
      expect(response).not.toBeNull();
      expect(response.status()).toBe(200);
      expect(response.headers()['content-type'] || '').toContain('text/html');
      await expect(page.locator('body')).toContainText(/anggota/i);
      const menuLink = page.locator('a[href="Master-Anggota"], a[href="/Master-Anggota"], a[href$="/Master-Anggota"]').first();
      await expect(menuLink).toBeVisible();
    }

    const deniedResponse = await page.goto('/' + encodeURIComponent(mapping.denied), { waitUntil: 'domcontentloaded' });
    expect(deniedResponse).not.toBeNull();
    expect(deniedResponse.status()).toBe(403);
    expect(deniedResponse.headers()['content-type'] || '').toContain('text/html');
    await expect(page.locator('body')).toContainText(/permintaan belum dapat diproses|izin/i);
  });
}

test('superadmin reaches cooperative management while authentication, method, CSRF, ownership, and blocked-route checks remain active', async ({ page }) => {
  const anonymousResponse = await page.goto('/Anggota', { waitUntil: 'domcontentloaded' });
  expect(anonymousResponse).not.toBeNull();
  expect(anonymousResponse.status()).toBe(401);
  expect(anonymousResponse.headers()['content-type'] || '').toContain('text/html');
  await expect(page.locator('body')).toContainText(/silakan login/i);

  const session = await startSyntheticSession(page, 'super_admin');
  const activeSession = await readSyntheticSession(page);
  expect(activeSession.role_codes).toEqual(['super_admin']);
  expect(catalogRoute('Anggota').default_role_codes).not.toContain('super_admin');

  const allowedResponse = await page.goto('/Anggota', { waitUntil: 'domcontentloaded' });
  expect(allowedResponse).not.toBeNull();
  expect(allowedResponse.status()).toBe(200);
  expect(allowedResponse.headers()['content-type'] || '').toContain('text/html');
  await expect(page.locator('body')).toContainText(/anggota/i);
  await expect(page.locator('a[href="Master-Anggota"], a[href="/Master-Anggota"], a[href$="/Master-Anggota"]').first()).toBeVisible();

  const wrongMethod = await page.evaluate(async () => {
    const response = await fetch('/Anggota', { method: 'POST', credentials: 'same-origin' });
    return { status: response.status, contentType: response.headers.get('content-type') || '' };
  });
  expect(wrongMethod.status).toBe(405);
  expect(wrongMethod.contentType).toContain('text/html');

  const blockedRoute = catalog.blocked_protected_get_route;
  const blockedResponse = await page.goto('/' + encodeURIComponent(blockedRoute.route), { waitUntil: 'domcontentloaded' });
  expect(blockedResponse).not.toBeNull();
  expect(blockedResponse.status()).toBe(403);
  expect(blockedResponse.headers()['content-type'] || '').toContain('text/html');
  await expect(page.locator('body')).toContainText(/permintaan belum dapat diproses/i);

  const invalidCsrf = await submitProfileUpdate(page, domainFixture.other_member_id, 'invalid-synthetic-csrf', 'Must remain unchanged');
  expect(invalidCsrf.status).toBe(419);
  expect(invalidCsrf.contentType).toContain('text/html');
  expect(invalidCsrf.body).toMatch(/token keamanan/i);

  const csrfToken = await readCsrfToken(page);
  const ownedRouteResponse = await submitProfileUpdate(page, domainFixture.other_member_id, csrfToken, 'Unauthorized synthetic superadmin edit');
  expect(ownedRouteResponse.status).toBe(403);
  expect(ownedRouteResponse.contentType).toContain('text/html');
  expect(ownedRouteResponse.body).toContain("location.href='Profil'");
  const ownershipFeedback = await page.goto('/Profil', { waitUntil: 'domcontentloaded' });
  expect(ownershipFeedback).not.toBeNull();
  expect(ownershipFeedback.status()).toBe(200);
  await expect(page.locator('body')).toContainText(/Anda tidak memiliki izin/i);
  expect(memberFixtureState('other-profile').namaIbuKandung).toBe('Ibu Sintetis');
});

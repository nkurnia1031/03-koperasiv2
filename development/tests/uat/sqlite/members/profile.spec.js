const fs = require('node:fs');
const path = require('node:path');
const { expect, test } = require('@playwright/test');
const { sessionRequest } = require('../../../e2e/helpers/synthetic-session');
const { memberFixtureState, memberRoleCodes, provisionMemberFixture } = require('./member-fixture');

const coverage = JSON.parse(fs.readFileSync(path.join(__dirname, 'member-role-coverage.json'), 'utf8'));
const expectedRoleCodes = Object.keys(coverage.roles).sort();
let memberFixture;

test.beforeAll(() => {
  memberFixture = provisionMemberFixture();
});

test('member role coverage manifest includes every current member role code', () => {
  expect(memberRoleCodes()).toEqual(expectedRoleCodes);
  for (const code of expectedRoleCodes) {
    expect(coverage.roles[code].allowed.length, `${code} needs an allowed journey`).toBeGreaterThan(0);
    expect(coverage.roles[code].denied.length, `${code} needs a denied journey`).toBeGreaterThan(0);
  }
});

test('cooperative member can update their profile and cannot update another member profile', async ({ page }) => {
  await page.goto('/Login', { waitUntil: 'domcontentloaded' });
  const sessionSetup = await sessionRequest(page, 'POST', { role_code: 'cooperative_member' });
  expect(sessionSetup.status, `Synthetic session setup response: ${JSON.stringify(sessionSetup.body)}`).toBe(200);
  const session = sessionSetup.body;
  expect(session.actor_id).toBe(memberFixture.actor_id);
  const profileResponse = await page.goto('/Profil-Update?sec=tambahan', { waitUntil: 'domcontentloaded' });
  expect(profileResponse).not.toBeNull();
  expect(profileResponse.status()).toBe(200);
  expect(profileResponse.headers()['content-type'] || '').toContain('text/html');
  expect(await page.locator('body').innerText()).toContain('Update Profil');
  await expect(page.locator('#form-all input[name="key"]')).toHaveValue(String(session.actor_id));
  await expect(page.locator('[data-profile-required-note]')).toHaveText(
    'Semua kolom pada tab Informasi Tambahan wajib diisi untuk menyimpan profil.'
  );
  const field = page.getByLabel('Nama Ibu Kandung');
  await expect(field).toHaveAttribute('required', '');

  const changedValue = `Synthetic mother ${Date.now()}`;
  await field.fill(changedValue);
  const invalidControls = await page.locator('#form-all').evaluate(form =>
    [...form.elements].filter(control => !control.checkValidity()).map(control => ({
      name: control.name,
      value: control.value,
      message: control.validationMessage
    }))
  );
  expect(invalidControls, `Profile form validation failures: ${JSON.stringify(invalidControls)}`).toEqual([]);
  const savePromise = page.waitForResponse(response =>
    response.request().method() === 'POST'
    && new URL(response.url()).pathname.endsWith('/Profil-Update-Simpan')
  );
  await page.locator('#form-all #submitButton').click();
  const saveResponse = await savePromise;
  expect(saveResponse.status()).toBeLessThan(400);
  expect(saveResponse.headers()['content-type'] || '').toContain('text/html');
  await page.waitForURL(/\/Profil(?:$|[?#])/, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('body')).toContainText('Berhasil');

  const persistedResponse = await page.goto('/Profil-Update?sec=tambahan', { waitUntil: 'domcontentloaded' });
  expect(persistedResponse.status()).toBe(200);
  await expect(page.locator('[name="input[namaIbuKandung]"]')).toHaveValue(changedValue);
  await page.reload({ waitUntil: 'domcontentloaded' });
  await expect(page.locator('[name="input[namaIbuKandung]"]')).toHaveValue(changedValue);

  const csrf = await page.locator('input[name="_hrd_csrf"]').inputValue();
  const deniedResponse = await page.evaluate(async ({ targetMemberId, csrfToken }) => {
    const form = new FormData();
    form.set('key', String(targetMemberId));
    form.set('aksi', 'update');
    form.set('input[namaIbuKandung]', 'Unauthorized synthetic edit');
    form.set('input[tandaTangan]', '');
    form.set('_hrd_csrf', csrfToken);
    const response = await fetch('/Profil-Update-Simpan', {
      method: 'POST',
      credentials: 'same-origin',
      body: form
    });
    return {
      status: response.status,
      contentType: response.headers.get('content-type') || '',
      body: await response.text()
    };
  }, { targetMemberId: 900001, csrfToken: csrf });
  expect(deniedResponse.status).toBe(403);
  expect(deniedResponse.contentType).toContain('text/html');
  const deniedProfilePage = await page.goto('/Profil', { waitUntil: 'domcontentloaded' });
  expect(deniedProfilePage.status()).toBe(200);
  await expect(page.locator('body')).toContainText('Anda tidak memiliki izin');
  expect(memberFixtureState('other-profile').namaIbuKandung).toBe('Ibu Sintetis');
});

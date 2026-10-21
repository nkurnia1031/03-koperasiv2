const { expect, test } = require('@playwright/test');
const { sessionRequest } = require('../../../e2e/helpers/synthetic-session');
const { memberFixtureState, provisionMemberFixture } = require('./member-fixture');

let memberFixture;

test.beforeAll(() => {
  memberFixture = provisionMemberFixture();
});

test('cooperative member can replace their signature but cannot change another member signature', async ({ page }) => {
  await page.goto('/Login', { waitUntil: 'domcontentloaded' });
  const sessionSetup = await sessionRequest(page, 'POST', { role_code: 'cooperative_member' });
  expect(sessionSetup.status).toBe(200);
  expect(sessionSetup.body.actor_id).toBe(memberFixture.actor_id);

  const signaturePage = await page.goto('/Profil-Update?sec=tanda_tangan', { waitUntil: 'domcontentloaded' });
  expect(signaturePage).not.toBeNull();
  expect(signaturePage.status()).toBe(200);
  expect(signaturePage.headers()['content-type'] || '').toContain('text/html');

  const signaturePad = page.locator('#profile-signature-pad');
  await expect(signaturePad).toBeVisible();
  const bounds = await signaturePad.boundingBox();
  expect(bounds).not.toBeNull();
  await page.mouse.move(bounds.x + 28, bounds.y + bounds.height * 0.62);
  await page.mouse.down();
  await page.mouse.move(bounds.x + 78, bounds.y + bounds.height * 0.35, { steps: 5 });
  await page.mouse.move(bounds.x + 132, bounds.y + bounds.height * 0.67, { steps: 5 });
  await page.mouse.up();
  await expect(page.locator('#profile-tandaTangan')).not.toHaveValue('');

  const saveResponsePromise = page.waitForResponse(response =>
    response.request().method() === 'POST'
    && new URL(response.url()).pathname.endsWith('/Profil-Update-Simpan')
  );
  await page.locator('#form-all button[name="aksi"][value="update"]').click();
  const saveResponse = await saveResponsePromise;
  expect(saveResponse.status()).toBeLessThan(400);
  expect(saveResponse.headers()['content-type'] || '').toContain('text/html');
  await page.waitForURL(/\/Profil(?:$|[?#])/);
  await expect(page.locator('body')).toContainText('Berhasil');

  const refreshedPage = await page.goto('/Profil-Update?sec=tanda_tangan', { waitUntil: 'domcontentloaded' });
  expect(refreshedPage.status()).toBe(200);
  await expect(page.locator('#profile-signature-preview img')).toBeVisible();
  await page.reload({ waitUntil: 'domcontentloaded' });
  await expect(page.locator('#profile-signature-preview img')).toBeVisible();

  expect(memberFixtureState('other-signature').signatureIsSet).toBe(false);
  const csrfToken = await page.locator('input[name="_hrd_csrf"]').inputValue();
  const denied = await page.evaluate(async csrf => {
    const form = new FormData();
    form.set('key', '900001');
    form.set('aksi', 'update');
    form.set('input[tandaTangan]', 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=');
    form.set('_hrd_csrf', csrf);
    const response = await fetch('/Profil-Update-Simpan', {
      method: 'POST',
      credentials: 'same-origin',
      body: form
    });
    return {
      status: response.status,
      contentType: response.headers.get('content-type') || ''
    };
  }, csrfToken);
  expect(denied.status).toBe(403);
  expect(denied.contentType).toContain('text/html');
  const deniedProfilePage = await page.goto('/Profil', { waitUntil: 'domcontentloaded' });
  expect(deniedProfilePage.status()).toBe(200);
  await expect(page.locator('body')).toContainText('Anda tidak memiliki izin');
  expect(memberFixtureState('other-signature').signatureIsSet).toBe(false);
});

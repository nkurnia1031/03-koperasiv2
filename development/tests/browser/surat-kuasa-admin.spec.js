const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

test.use({ screenshot: 'off', trace: 'off', video: 'off' });

const adminRoute = 'SuratKuasaOnline';
const campaignReadRoute = 'SuratKuasaOnline-AdminCampaigns';
const campaignWriteRoute = 'SuratKuasaOnline-AdminCampaigns-Write';
const meetingTypesReadRoute = 'SuratKuasaOnline-AdminMeetingTypes';
const meetingTypeWriteRoute = 'SuratKuasaOnline-AdminMeetingTypes-Write';

function matchesRoute(response, route, method) {
  return response.url().includes(route) && response.request().method() === method;
}

async function expectJsonResponse(response, status) {
  expect(response.status()).toBe(status);
  expect(response.headers()['content-type']).toContain('application/json');
}

async function setSyntheticAdminSession(page) {
  const response = await page.goto('/__test/surat-kuasa/session/90', { waitUntil: 'commit' });
  expect(response.status(), 'local fixture accepts only the synthetic Admin actor').toBe(200);
}

async function setSyntheticSuperAdminSession(page) {
  const response = await page.goto('/__test/surat-kuasa/session/0', { waitUntil: 'commit' });
  expect(response.status(), 'local fixture accepts only the whitelisted synthetic superadmin id 0').toBe(200);
}

test.describe('Surat Kuasa Admin campaign management', () => {
  test('lets an active superadmin load Admin campaigns and meeting types', async ({ page }) => {
    test.skip(test.info().project.name !== 'desktop-chrome', 'Access regression runs once in the desktop project.');

    await setSyntheticSuperAdminSession(page);

    const campaignsResponse = await page.request.get(campaignReadRoute);
    const campaigns = await campaignsResponse.json();
    expect(campaignsResponse.status(), campaigns.message).toBe(200);
    expect(campaignsResponse.headers()['content-type']).toContain('application/json');
    expect(campaigns.status).toBe(true);
    expect(campaigns.data.campaigns.length).toBeGreaterThan(0);

    const meetingTypesResponse = await page.request.get(meetingTypesReadRoute);
    await expectJsonResponse(meetingTypesResponse, 200);
    const meetingTypes = await meetingTypesResponse.json();
    expect(meetingTypes.status).toBe(true);
    expect(meetingTypes.data.meeting_types.length).toBe(4);

    const navigation = await page.goto(adminRoute, { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, navigation, /\/SuratKuasaOnline(?:$|[?#])/);
    await expect(page.locator('#campaignForm')).toBeVisible();

    const memberSession = await page.goto('/__test/surat-kuasa/session/1', { waitUntil: 'commit' });
    expect(memberSession.status(), 'local fixture accepts the synthetic member actor').toBe(200);
    await page.goto(adminRoute, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.sk-member')).toBeVisible();
    await expect(page.locator('#campaignForm')).toHaveCount(0);
    const memberCampaignsResponse = await page.evaluate(async route => {
      const response = await fetch(route, { headers: { Accept: 'application/json' } });
      return {
        status: response.status,
        contentType: response.headers.get('content-type'),
        body: await response.text()
      };
    }, campaignReadRoute);
    expect(memberCampaignsResponse.status).toBe(200);
    expect(memberCampaignsResponse.contentType).toContain('text/html');
    expect(memberCampaignsResponse.body).toContain("location.href = 'Logout'");
  });

  test('supports tagged meeting types, campaign CRUD, audit history, archive, and responsive layout', async ({ page }) => {
    test.skip(test.info().project.name !== 'desktop-chrome', 'CRUD data is created once in the serial desktop project.');

    const runtimeErrors = monitorRuntimeErrors(page);
    await setSyntheticAdminSession(page);
    const campaignsLoad = page.waitForResponse(response => matchesRoute(response, campaignReadRoute, 'GET'));
    const meetingTypesLoad = page.waitForResponse(response => response.url().includes('SuratKuasaOnline-AdminMeetingTypes') && response.request().method() === 'GET');
    const navigation = await page.goto(adminRoute, { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, navigation, /\/SuratKuasaOnline(?:$|[?#])/);
    const campaignsResponse = await campaignsLoad;
    await expectJsonResponse(campaignsResponse, 200);
    const initialCampaigns = await campaignsResponse.json();
    const legacyRat = initialCampaigns.data.campaigns.find(campaign =>
      campaign.source === 'legacy_backfill' && Number(campaign.campaign_year) === 2024
    );
    expect(legacyRat, 'fixture includes an approved RAT campaign from the legacy backfill').toBeTruthy();
    await expectJsonResponse(await meetingTypesLoad, 200);
    await expect(page.getByRole('heading', { name: 'Surat Kuasa Online', exact: true })).toBeVisible();
    await expect(page.locator('#letterBody')).toHaveValue(/{{meeting_name}}/);
    await expect(page.locator('#letterBody')).toHaveValue(/{{campaign_year}}/);
    await expect(page.locator('#letterBody')).toHaveValue(/tahun buku {{campaign_year}}/);
    await expect(page.locator('#letterBody')).toHaveValue(/Tata Tertib {{meeting_name}}/);
    await expect(page.locator('#letterBody')).toHaveValue(/MENYETUJUI segala Keputusan {{meeting_name}} Tahun Buku/);
    await expect(page.locator('#letterBody')).not.toHaveValue(/\(RAT\)/);

    const csrf = await page.locator('#campaignForm input[name="_hrd_csrf"]').getAttribute('value');
    const prefix = `QA-PW-${Date.now()}`;
    const meetingName = `${prefix}-Meeting`;
    const firstYear = 2094;
    const secondYear = 2095;
    let meetingTypeId = null;
    const campaignIds = [];
    let cleaned = false;

    const selectMeetingType = async () => {
      await page.locator('.select2-selection--single').click();
      const option = page.getByRole('option', { name: meetingName, exact: true });
      await expect(option).toBeVisible();
      await option.click();
    };

    const createCampaign = async (year, bodyText) => {
      await selectMeetingType();
      await page.locator('#campaignYear').fill(String(year));
      await page.locator('#letterTitle').fill(`Surat Uji ${prefix}`);
      await page.locator('#letterBody').fill(bodyText);
      const responsePromise = page.waitForResponse(response => matchesRoute(response, campaignWriteRoute, 'POST'));
      await page.getByRole('button', { name: 'Buat campaign' }).click();
      return responsePromise;
    };

    try {
      const approvedCampaignId = Number(legacyRat.id);
      const approvedCampaignRow = page.locator(`tr[data-campaign-id="${approvedCampaignId}"]`);
      const approvedCampaignLabel = `${legacyRat.meeting_name} ${legacyRat.campaign_year}`;
      await expect(approvedCampaignRow.locator('td').nth(2)).toContainText(/^1\/5/);
      await page.getByRole('button', { name: `Edit ${approvedCampaignLabel}` }).click();
      await page.locator('#letterBody').fill('Perubahan Admin setelah persetujuan tersimpan {{meeting_name}} {{campaign_year}}');
      const campaignReloadPromise = page.waitForResponse(response => matchesRoute(response, campaignReadRoute, 'GET'));
      const meetingTypesReloadPromise = page.waitForResponse(response => matchesRoute(response, meetingTypesReadRoute, 'GET'));
      const approvedEditResponsePromise = page.waitForResponse(response => matchesRoute(response, campaignWriteRoute, 'POST'));
      await page.getByRole('button', { name: 'Simpan perubahan' }).click();
      const approvedEditResponse = await approvedEditResponsePromise;
      await expectJsonResponse(approvedEditResponse, 200);
      expect((await approvedEditResponse.json()).status).toBe(true);
      const [campaignReload, meetingTypesReload] = await Promise.all([campaignReloadPromise, meetingTypesReloadPromise]);
      await expectJsonResponse(campaignReload, 200);
      await expectJsonResponse(meetingTypesReload, 200);
      await expect(approvedCampaignRow.locator('td').nth(2)).toContainText(/^1\/5/);

      await page.getByRole('button', { name: `Riwayat ${approvedCampaignLabel}` }).click();
      const approvedHistory = page.locator('#campaign-history-title').locator('xpath=../..');
      await expect(approvedHistory).toContainText('Campaign diperbarui');
      await expect(approvedHistory).toContainText('Perubahan Admin setelah persetujuan tersimpan');

      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(approvedCampaignRow).toBeVisible();
      await expect(approvedCampaignRow.locator('td').nth(2)).toContainText(/^1\/5/);
      await page.getByRole('button', { name: `Riwayat ${approvedCampaignLabel}` }).click();
      await expect(page.locator('#campaign-history-title').locator('xpath=../..')).toContainText('Perubahan Admin setelah persetujuan tersimpan');

      page.once('dialog', dialog => dialog.accept());
      const approvedArchiveResponsePromise = page.waitForResponse(response => matchesRoute(response, campaignWriteRoute, 'POST'));
      await page.getByRole('button', { name: `Arsipkan ${approvedCampaignLabel}` }).click();
      const approvedArchiveResponse = await approvedArchiveResponsePromise;
      await expectJsonResponse(approvedArchiveResponse, 200);
      expect((await approvedArchiveResponse.json()).status).toBe(true);
      await expect(approvedCampaignRow).toContainText('Diarsipkan');
      await expect(approvedCampaignRow.locator('td').nth(2)).toContainText(/^1\/5/);
      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(approvedCampaignRow).toContainText('Diarsipkan');
      await expect(approvedCampaignRow.locator('td').nth(2)).toContainText(/^1\/5/);

      const createMeetingResponse = page.waitForResponse(response => matchesRoute(response, meetingTypeWriteRoute, 'POST'));
      await page.locator('.select2-selection--single').click();
      const search = page.locator('.select2-container--open .select2-search__field');
      await search.fill(meetingName);
      const createOption = page.getByRole('option', { name: `Tambah jenis rapat: ${meetingName}` });
      await expect(createOption).toBeVisible();
      await createOption.click();
      const createdMeetingResponse = await createMeetingResponse;
      await expectJsonResponse(createdMeetingResponse, 200);
      const createdMeeting = await createdMeetingResponse.json();
      expect(createdMeeting.status).toBe(true);
      meetingTypeId = Number(createdMeeting.data.meeting_type_id);
      expect(meetingTypeId).toBeGreaterThan(0);

      await expect(page.locator('#skMeetingType')).toHaveValue(String(meetingTypeId));

      const firstCreateResponse = await createCampaign(firstYear, `Isi uji {{meeting_name}} ${firstYear}`);
      await expectJsonResponse(firstCreateResponse, 200);
      const firstCreated = await firstCreateResponse.json();
      expect(firstCreated.status).toBe(true);
      const firstCampaignId = Number(firstCreated.data.campaign_id);
      campaignIds.push(firstCampaignId);

      const firstRow = page.locator(`tr[data-campaign-id="${firstCampaignId}"]`);
      await expect(firstRow).toContainText(meetingName);
      await expect(firstRow).toContainText(String(firstYear));
      await expect(firstRow.locator('td').nth(2)).toContainText(/^0\/\d+/);

      await page.getByRole('button', { name: `Edit ${meetingName} ${firstYear}` }).click();
      await page.locator('#letterBody').fill(`Isi uji edit {{meeting_name}} ${firstYear}`);
      const editResponsePromise = page.waitForResponse(response => matchesRoute(response, campaignWriteRoute, 'POST'));
      await page.getByRole('button', { name: 'Simpan perubahan' }).click();
      const editResponse = await editResponsePromise;
      await expectJsonResponse(editResponse, 200);
      expect((await editResponse.json()).status).toBe(true);

      await page.getByRole('button', { name: `Riwayat ${meetingName} ${firstYear}` }).click();
      const history = page.locator('#campaign-history-title').locator('xpath=../..');
      await expect(history).toContainText('Campaign dibuat');
      await expect(history).toContainText('Campaign diperbarui');
      await expect(history).toContainText(`Isi uji edit {{meeting_name}} ${firstYear}`);
      await expect(history).toContainText('Sebelum:');
      await expect(history).toContainText('Sesudah:');

      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(page.locator(`tr[data-campaign-id="${firstCampaignId}"]`)).toBeVisible();
      await page.getByRole('button', { name: `Riwayat ${meetingName} ${firstYear}` }).click();
      await expect(page.locator('#campaign-history-title').locator('xpath=../..')).toContainText(`Isi uji edit {{meeting_name}} ${firstYear}`);

      expect(runtimeErrors).toEqual([]);
      const runtimeErrorsBeforeDuplicate = runtimeErrors.length;
      const duplicateResponse = await createCampaign(firstYear, `Duplicate ${prefix}`);
      await expectJsonResponse(duplicateResponse, 409);
      await expect(page.locator('[role="alert"]')).toContainText(/sudah terdaftar|sudah digunakan|periode/i);
      expect(runtimeErrors.splice(runtimeErrorsBeforeDuplicate)).toEqual([
        'console: Failed to load resource: the server responded with a status of 409 (Conflict)'
      ]);

      const secondCreateResponse = await createCampaign(secondYear, `Isi uji {{meeting_name}} ${secondYear}`);
      await expectJsonResponse(secondCreateResponse, 200);
      const secondCreated = await secondCreateResponse.json();
      expect(secondCreated.status).toBe(true);
      const secondCampaignId = Number(secondCreated.data.campaign_id);
      campaignIds.push(secondCampaignId);
      expect(campaignIds).toHaveLength(2);
      expect(new Set(campaignIds).size).toBe(2);

      const secondRow = page.locator(`tr[data-campaign-id="${secondCampaignId}"]`);
      await expect(secondRow).toContainText(meetingName);
      await expect(secondRow.locator('td').nth(2)).toContainText(/^0\/\d+/);

      const manager = page.locator('.sk-type-manager');
      await manager.locator('summary').click();
      await expect(manager).toHaveJSProperty('open', true);
      const meetingTypeRow = manager.locator(`tbody tr[data-meeting-type-id="${meetingTypeId}"]`);
      await expect(meetingTypeRow).toBeVisible();
      const usedTypeState = await meetingTypeRow.evaluate(row => ({
        campaignCount: row.cells[1]?.textContent?.trim(),
        nameDisabled: row.querySelector('input')?.disabled,
        canDelete: Array.from(row.querySelectorAll('button')).some(button => button.textContent?.trim() === 'Hapus')
      }));
      expect(usedTypeState).toEqual({ campaignCount: '2 campaign', nameDisabled: true, canDelete: false });

      page.once('dialog', dialog => dialog.accept());
      const archiveResponsePromise = page.waitForResponse(response => matchesRoute(response, campaignWriteRoute, 'POST'));
      await page.getByRole('button', { name: `Arsipkan ${meetingName} ${secondYear}` }).click();
      const archiveResponse = await archiveResponsePromise;
      await expectJsonResponse(archiveResponse, 200);
      expect((await archiveResponse.json()).status).toBe(true);
      await expect(page.locator(`tr[data-campaign-id="${secondCampaignId}"]`)).toContainText('Diarsipkan');

      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(page.locator(`tr[data-campaign-id="${firstCampaignId}"]`)).toBeVisible();
      await expect(page.locator(`tr[data-campaign-id="${secondCampaignId}"]`)).toContainText('Diarsipkan');

      await page.setViewportSize({ width: 390, height: 844 });
      await expectNoHorizontalOverflow(page);

      for (const campaignId of campaignIds) {
        const row = page.locator(`tr[data-campaign-id="${campaignId}"]`);
        await expect(row).toBeVisible();
        const meeting = await row.locator('td').first().innerText();
        const year = await row.locator('td').nth(1).innerText();
        page.once('dialog', dialog => dialog.accept());
        const deleteResponsePromise = page.waitForResponse(response => matchesRoute(response, campaignWriteRoute, 'POST'));
        await page.getByRole('button', { name: `Hapus ${meeting} ${year}` }).click();
        const deleteResponse = await deleteResponsePromise;
        await expectJsonResponse(deleteResponse, 200);
        const deletedCampaign = await deleteResponse.json();
        expect(deletedCampaign.status).toBe(true);
        expect(Number(deletedCampaign.data.campaign_id)).toBe(campaignId);
        await expect(page.locator(`tr[data-campaign-id="${campaignId}"]`)).toHaveCount(0);
      }

      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(page.locator('[data-testid="campaign-table"]')).toBeVisible();
      const meetingTypesResponse = await page.request.get(meetingTypesReadRoute, { headers: { Accept: 'application/json' } });
      await expectJsonResponse(meetingTypesResponse, 200);
      const meetingTypesPayload = await meetingTypesResponse.json();
      const persistedMeetingType = meetingTypesPayload.data.meeting_types.find(type => Number(type.id) === meetingTypeId);
      expect(persistedMeetingType).toBeTruthy();
      expect(Number(persistedMeetingType.campaign_count)).toBe(0);
      await manager.locator('summary').click();
      const remainingType = manager.locator(`tbody tr[data-meeting-type-id="${meetingTypeId}"]`);
      await expect(remainingType.locator('td').nth(1)).toHaveText('0 campaign');
      page.once('dialog', dialog => dialog.accept());
      const deleteTypePromise = page.waitForResponse(response => matchesRoute(response, meetingTypeWriteRoute, 'POST'));
      await remainingType.getByRole('button', { name: 'Hapus' }).click();
      const deleteTypeResponse = await deleteTypePromise;
      await expectJsonResponse(deleteTypeResponse, 200);
      expect((await deleteTypeResponse.json()).status).toBe(true);
      cleaned = true;
      expect(runtimeErrors).toEqual([]);
    } finally {
      if (!cleaned && csrf) {
        for (const campaignId of campaignIds) {
          await page.request.post(campaignWriteRoute, {
            form: { _hrd_csrf: csrf, action: 'delete', campaign_id: String(campaignId) }
          }).catch(() => {});
        }
        if (meetingTypeId) {
          await page.request.post(meetingTypeWriteRoute, {
            form: { _hrd_csrf: csrf, action: 'delete', meeting_type_id: String(meetingTypeId) }
          }).catch(() => {});
        }
      }
    }
  });

  test('requires authentication and a valid CSRF token for Admin writes', async ({ browser, page, baseURL }) => {
    test.skip(test.info().project.name !== 'desktop-chrome', 'Security checks run once in the serial desktop project.');

    const guestContext = await browser.newContext({
      baseURL,
      storageState: { cookies: [], origins: [] },
      viewport: { width: 390, height: 844 }
    });
    try {
      const guestResponse = await guestContext.request.get(campaignReadRoute, {
        headers: { Accept: 'text/html' }
      });
      expect(guestResponse.status()).toBe(200);
      expect(guestResponse.headers()['content-type']).toContain('text/html');
      expect(await guestResponse.text()).toContain("location.href = 'Logout'");
    } finally {
      await guestContext.close();
    }

    await setSyntheticAdminSession(page);
    await page.goto(adminRoute, { waitUntil: 'domcontentloaded' });
    const missingCsrf = await page.request.post(campaignWriteRoute, {
      form: { action: 'create', meeting_type_id: '1', campaign_year: '2099', letter_title: 'Invalid', letter_body: 'Invalid' },
      headers: { Accept: 'application/json' }
    });
    await expectJsonResponse(missingCsrf, 419);

    const legacyWrite = await page.request.post('SuratKuasaOnline-CRUD', {
      form: { 'input[idAnggota]': '1', 'input[ttd]': 'must-not-be-written' },
      headers: { Accept: 'application/json' }
    });
    await expectJsonResponse(legacyWrite, 410);
    expect((await legacyWrite.json()).errors).toContain('legacy_write_disabled');
  });

  test('keeps the campaign and meeting-type tables usable at desktop, tablet, and mobile widths', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    await setSyntheticAdminSession(page);
    const campaignsLoad = page.waitForResponse(response => matchesRoute(response, campaignReadRoute, 'GET'));
    const meetingTypesLoad = page.waitForResponse(response => response.url().includes('SuratKuasaOnline-AdminMeetingTypes') && response.request().method() === 'GET');
    const response = await page.goto(adminRoute, { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/SuratKuasaOnline(?:$|[?#])/);
    await expectJsonResponse(await campaignsLoad, 200);
    await expectJsonResponse(await meetingTypesLoad, 200);
    await expect(page.getByRole('heading', { name: 'Surat Kuasa Online', exact: true })).toBeVisible();
    await expect(page.locator('[data-testid="campaign-table"]')).toBeVisible();

    for (const width of [320, 375, 390, 768, 1024, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      await expectNoHorizontalOverflow(page);
      await expect(page.getByRole('heading', { name: 'Surat Kuasa Online', exact: true })).toBeVisible();
      await expect(page.locator('[data-testid="campaign-table"]')).toBeVisible();
    }
    expect(runtimeErrors).toEqual([]);
  });
});

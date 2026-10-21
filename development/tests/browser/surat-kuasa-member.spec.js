const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow
} = require('./helpers/page-health');

test.use({ screenshot: 'off', trace: 'off', video: 'off' });

const campaignReadRoute = 'SuratKuasaOnline-AdminCampaigns';
const campaignWriteRoute = 'SuratKuasaOnline-AdminCampaigns-Write';
const memberCampaignsRoute = 'SuratKuasaOnline-MemberCampaigns';
const memberHistoryRoute = 'SuratKuasaOnline-MemberHistory';
const memberApproveRoute = 'SuratKuasaOnline-MemberApprove';

function matchesRoute(response, route, method) {
  return response.url().includes(route) && response.request().method() === method;
}

async function expectJsonResponse(response, status) {
  expect(response.status()).toBe(status);
  expect(response.headers()['content-type']).toContain('application/json');
}

async function setSyntheticActor(context, origin, memberId) {
  const response = await context.request.get(origin + '/__test/surat-kuasa/session/' + memberId);
  expect(response.status(), 'local fixture accepts only scoped synthetic actors').toBe(200);
  await expect(response.text()).resolves.toBe('Synthetic test session configured.');
}

async function openSyntheticActor(browser, origin, memberId, viewport = { width: 1440, height: 900 }) {
  const context = await browser.newContext({
    baseURL: origin + '/',
    viewport,
    reducedMotion: 'reduce'
  });
  await setSyntheticActor(context, origin, memberId);
  return { context, page: await context.newPage() };
}

async function memberCsrfToken(page) {
  return page.evaluate(() => {
    const script = Array.from(document.scripts).find(item =>
      item.textContent.includes('SuratKuasaOnline-MemberApprove')
    );
    const match = script && script.textContent.match(/csrf:\s*("(?:[^"\\]|\\.)*")/);
    return match ? JSON.parse(match[1]) : '';
  });
}

test.describe('Surat Kuasa member consent and history', () => {
  test('integrates consent, immutable approved print, edit history, archive, and cohort denial', async ({ browser }) => {
    test.skip(test.info().project.name !== 'desktop-chrome', 'The serial create/approve/edit/archive flow runs once on desktop.');
    test.setTimeout(90_000);

    const baseURL = test.info().project.use.baseURL || process.env.E2E_BASE_URL;
    const origin = new URL(baseURL).origin;
    const actor = await openSyntheticActor(browser, origin, 90);
    const page = actor.page;
    try {
      const initialCampaignsPromise = page.waitForResponse(response =>
        matchesRoute(response, campaignReadRoute, 'GET')
      );
      const initialTypesPromise = page.waitForResponse(response =>
        response.url().includes('SuratKuasaOnline-AdminMeetingTypes')
        && response.request().method() === 'GET'
      );
      const adminNavigation = await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, adminNavigation, /\/SuratKuasaOnline(?:$|[?#])/);
      await expectJsonResponse(await initialCampaignsPromise, 200);
      const initialTypesResponse = await initialTypesPromise;
      await expectJsonResponse(initialTypesResponse, 200);
      expect((await initialTypesResponse.json()).data.meeting_types.length).toBeGreaterThan(0);

      const prefix = 'QA-MEMBER-PW-' + Date.now();
      const meetingName = prefix + '-Meeting';
      const year = 2091;
      const initialBody = 'Pengantar ' + prefix + ' untuk {{meeting_name}} tahun {{campaign_year}}\n\nKetentuan akhir ' + prefix;
      const updatedBody = 'Pengantar baru ' + prefix + ' untuk {{meeting_name}} tahun {{campaign_year}}\n\nKetentuan baru ' + prefix;

      await page.locator('.select2-selection--single').click();
      await page.locator('.select2-container--open .select2-search__field').fill(meetingName);
      const typeWritePromise = page.waitForResponse(response =>
        matchesRoute(response, 'SuratKuasaOnline-AdminMeetingTypes-Write', 'POST')
      );
      await page.getByRole('option', { name: 'Tambah jenis rapat: ' + meetingName }).click();
      const typeWriteResponse = await typeWritePromise;
      await expectJsonResponse(typeWriteResponse, 200);
      const typeWriteResult = await typeWriteResponse.json();
      expect(typeWriteResult.status).toBe(true);
      await expect(page.locator('#skMeetingType')).toHaveValue(String(typeWriteResult.data.meeting_type_id));

      await page.locator('#campaignYear').fill(String(year));
      await page.locator('#letterTitle').fill('Surat Kuasa ' + prefix);
      await page.locator('#letterBody').fill(initialBody);
      const createResponsePromise = page.waitForResponse(response =>
        matchesRoute(response, campaignWriteRoute, 'POST')
      );
      await page.getByRole('button', { name: 'Buat campaign' }).click();
      const createResponse = await createResponsePromise;
      await expectJsonResponse(createResponse, 200);
      const createResult = await createResponse.json();
      expect(createResult.status).toBe(true);
      const campaignId = Number(createResult.data.campaign_id);
      expect(campaignId).toBeGreaterThan(0);
      const adminRow = page.locator('tr[data-campaign-id="' + campaignId + '"]');
      await expect(adminRow).toContainText(meetingName);
      await expect(adminRow).toContainText(String(year));
      await expect(adminRow.locator('td').nth(2)).toContainText(/^0\/\d+/);

      await setSyntheticActor(actor.context, origin, 1);
      const memberListPromise = page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      const memberNavigation = await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(page, memberNavigation, /\/SuratKuasaOnline(?:$|[?#])/);
      await expect(page.locator('.sk-member')).toBeVisible();
      const memberListResponse = await memberListPromise;
      await expectJsonResponse(memberListResponse, 200);
      const memberList = await memberListResponse.json();
      expect(memberList.status).toBe(true);
      expect(memberList.data.campaigns.some(campaign => Number(campaign.id) === campaignId)).toBe(true);
      const pendingCount = memberList.data.campaigns.filter(campaign =>
        campaign.member_status === 'pending' && campaign.status === 'open'
      ).length;
      expect(pendingCount).toBeGreaterThan(0);
      await expect(page.locator('.pending-reminder')).toContainText(
        pendingCount + ' surat menunggu persetujuan'
      );

      const memberCampaign = page.locator('[data-campaign-id="' + campaignId + '"]');
      await expect(memberCampaign).toContainText('Belum disetujui');
      await memberCampaign.getByRole('button', { name: 'Tinjau surat ' + meetingName + ' ' + year }).click();
      await expect(page.locator('#member-letter-preview')).toContainText(
        'Pengantar ' + prefix + ' untuk ' + meetingName + ' tahun ' + year
      );
      await expect(page.locator('#member-letter-preview')).toContainText('Ketentuan akhir ' + prefix);
      await expect(page.locator('#member-letter-preview')).toContainText('QA Member 001');
      const openingPrecedesIdentity = await page.evaluate(() => {
        const opening = document.querySelector('[data-testid="letter-opening"]');
        const identity = document.querySelector('.identity-table');
        return Boolean(opening && identity
          && (opening.compareDocumentPosition(identity) & Node.DOCUMENT_POSITION_FOLLOWING));
      });
      expect(openingPrecedesIdentity).toBe(true);
      await expect(page.locator('#member-submit-consent')).toBeDisabled();
      await page.locator('#member-consent').check();
      const approveResponsePromise = page.waitForResponse(response =>
        matchesRoute(response, memberApproveRoute, 'POST')
      );
      const approvedListPromise = page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      await page.locator('#member-submit-consent').click();
      const approveResponse = await approveResponsePromise;
      await expectJsonResponse(approveResponse, 200);
      const approveResult = await approveResponse.json();
      expect(approveResult.status).toBe(true);
      const approvalNumber = approveResult.data.approval_no;
      expect(approvalNumber).toMatch(/^\d{3}\/SK-A\/\d{2}\/\d{4}$/);
      const approvedListResponse = await approvedListPromise;
      await expectJsonResponse(approvedListResponse, 200);
      const approvedList = await approvedListResponse.json();
      const approvedCampaign = approvedList.data.campaigns.find(campaign => Number(campaign.id) === campaignId);
      expect(approvedCampaign.member_status).toBe('approved');
      expect(approvedCampaign.approval_no).toBe(approvalNumber);
      expect(approvedCampaign.signature_snapshot).toBe('qa-signature-001');
      await expect(page.getByRole('status').filter({ hasText: approvalNumber })).toBeVisible();

      const persistedListPromise = page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      await page.reload({ waitUntil: 'domcontentloaded' });
      await expectJsonResponse(await persistedListPromise, 200);
      const approvedCard = page.locator('[data-campaign-id="' + campaignId + '"]');
      await expect(approvedCard).toContainText(approvalNumber);
      await approvedCard.getByRole('button', { name: 'Lihat & cetak ' + meetingName + ' ' + year }).click();
      await expect(page.locator('[data-testid="approved-letter-number"]')).toContainText(approvalNumber);
      await expect(page.locator('#member-letter-preview')).toContainText('Ketentuan akhir ' + prefix);

      await setSyntheticActor(actor.context, origin, 90);
      const editCampaignsPromise = page.waitForResponse(response =>
        matchesRoute(response, campaignReadRoute, 'GET')
      );
      await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectJsonResponse(await editCampaignsPromise, 200);
      await expect(page.getByRole('button', { name: 'Edit ' + meetingName + ' ' + year })).toBeVisible();
      await page.getByRole('button', { name: 'Edit ' + meetingName + ' ' + year }).click();
      await page.locator('#letterBody').fill(updatedBody);
      const editResponsePromise = page.waitForResponse(response =>
        matchesRoute(response, campaignWriteRoute, 'POST')
      );
      await page.getByRole('button', { name: 'Simpan perubahan' }).click();
      const editResponse = await editResponsePromise;
      await expectJsonResponse(editResponse, 200);
      expect((await editResponse.json()).status).toBe(true);
      await expect(adminRow.locator('td').nth(2)).toContainText(/^1\/\d+/);

      await setSyntheticActor(actor.context, origin, 1);
      const updatedMemberListPromise = page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectJsonResponse(await updatedMemberListPromise, 200);
      const approvedCardAfterEdit = page.locator('[data-campaign-id="' + campaignId + '"]');
      await approvedCardAfterEdit.getByRole('button', { name: 'Lihat & cetak ' + meetingName + ' ' + year }).click();
      await expect(page.locator('#member-letter-preview')).toContainText('Ketentuan akhir ' + prefix);
      await expect(page.locator('#member-letter-preview')).not.toContainText('Ketentuan baru ' + prefix);
      await expect(page.locator('[data-testid="approved-letter-number"]')).toContainText(approvalNumber);
      const historyResponsePromise = page.waitForResponse(response =>
        matchesRoute(response, memberHistoryRoute, 'GET')
      );
      await page.getByRole('button', { name: 'Lihat riwayat perubahan' }).click();
      const historyResponse = await historyResponsePromise;
      await expectJsonResponse(historyResponse, 200);
      const historyResult = await historyResponse.json();
      expect(historyResult.status).toBe(true);
      expect(historyResult.data.history.some(entry => entry.event_type === 'updated')).toBe(true);
      const historySection = page.getByRole('region', { name: 'Riwayat perubahan surat' });
      await expect(historySection).toContainText('Ketentuan baru ' + prefix);
      await expect(historySection).toContainText('Sebelum:');
      await expect(historySection).toContainText('Sesudah:');
      await expect(historySection).toContainText(/hubungi Pengurus/i);

      await setSyntheticActor(actor.context, origin, 2);
      const memberTwoListPromise = page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectJsonResponse(await memberTwoListPromise, 200);
      const memberTwoCampaign = page.locator('[data-campaign-id="' + campaignId + '"]');
      await expect(memberTwoCampaign).toContainText('Belum disetujui');
      await memberTwoCampaign.getByRole('button', { name: 'Tinjau surat ' + meetingName + ' ' + year }).click();
      await page.locator('#member-consent').check();
      const memberTwoCsrf = await memberCsrfToken(page);
      expect(memberTwoCsrf).not.toBe('');

      await setSyntheticActor(actor.context, origin, 90);
      const archiveCampaignsPromise = page.waitForResponse(response =>
        matchesRoute(response, campaignReadRoute, 'GET')
      );
      await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectJsonResponse(await archiveCampaignsPromise, 200);
      page.once('dialog', dialog => dialog.accept());
      const archiveResponsePromise = page.waitForResponse(response =>
        matchesRoute(response, campaignWriteRoute, 'POST')
      );
      await page.getByRole('button', { name: 'Arsipkan ' + meetingName + ' ' + year }).click();
      const archiveResponse = await archiveResponsePromise;
      await expectJsonResponse(archiveResponse, 200);
      expect((await archiveResponse.json()).status).toBe(true);
      await expect(adminRow).toContainText('Diarsipkan');
      await expect(adminRow.locator('td').nth(2)).toContainText(/^1\/\d+/);

      await setSyntheticActor(actor.context, origin, 2);
      const archivedApproval = await actor.context.request.post(
        origin + '/SuratKuasaOnline-MemberApprove',
        {
          headers: { Accept: 'application/json' },
          form: { _hrd_csrf: memberTwoCsrf, campaign_id: String(campaignId), consent: '1' }
        }
      );
      await expectJsonResponse(archivedApproval, 404);
      await expect(archivedApproval.json()).resolves.toMatchObject({ status: false, data: null });

      await setSyntheticActor(actor.context, origin, 1);
      const archivedMemberListPromise = page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectJsonResponse(await archivedMemberListPromise, 200);
      const archivedApprovedCard = page.locator('[data-campaign-id="' + campaignId + '"]');
      await expect(archivedApprovedCard).toContainText('Sudah disetujui · diarsipkan');
      await archivedApprovedCard.getByRole('button', { name: 'Lihat & cetak ' + meetingName + ' ' + year }).click();
      await expect(page.locator('[data-testid="approved-letter-number"]')).toContainText(approvalNumber);
      await page.getByRole('button', { name: 'Lihat riwayat perubahan' }).click();
      await expect(page.getByRole('region', { name: 'Riwayat perubahan surat' })).toContainText('Ketentuan baru ' + prefix);

      await page.emulateMedia({ media: 'print' });
      const stylesheets = await page.locator('style').allTextContents();
      expect(stylesheets.join('\n')).toContain('@page { size: A4; margin: 2.5cm 2cm 2.5cm 3cm; }');
      const printState = await page.locator('#member-letter-preview').evaluate(element => {
        const bounds = element.getBoundingClientRect();
        const signature = element.querySelector('.signature-block').getBoundingClientRect();
        const controls = document.querySelector('.screen-only');
        return {
          width: bounds.width,
          signatureInsideLetter: signature.bottom <= bounds.bottom + 1,
          controlsHidden: getComputedStyle(controls).display === 'none'
        };
      });
      expect(printState.width).toBeGreaterThan(0);
      expect(printState.signatureInsideLetter).toBe(true);
      expect(printState.controlsHidden).toBe(true);
      const pdf = await page.pdf({ format: 'A4' });
      expect(pdf.subarray(0, 4).toString()).toBe('%PDF');
      const printedPageCount = (pdf.toString('latin1').match(/\/Type\s*\/Page\b/g) || []).length;
      expect(printedPageCount).toBe(1);

      await setSyntheticActor(actor.context, origin, 6);
      const outsiderListPromise = page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      await page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectJsonResponse(await outsiderListPromise, 200);
      await expect(page.locator('[data-campaign-id="' + campaignId + '"]')).toHaveCount(0);
      const guessedHistory = await actor.context.request.get(
        origin + '/SuratKuasaOnline-MemberHistory?campaign_id=' + campaignId,
        { headers: { Accept: 'application/json' } }
      );
      await expectJsonResponse(guessedHistory, 404);
      const deniedPayload = await guessedHistory.json();
      expect(deniedPayload.data).toBeNull();
      expect(JSON.stringify(deniedPayload)).not.toContain(updatedBody);
    } finally {
      await actor.context.close();
    }
  });

  test('keeps member campaign list usable without horizontal overflow at every viewport', async ({ browser }) => {
    const baseURL = test.info().project.use.baseURL || process.env.E2E_BASE_URL;
    const origin = new URL(baseURL).origin;
    const member = await openSyntheticActor(browser, origin, 1, test.info().project.use.viewport);
    try {
      const listPromise = member.page.waitForResponse(response =>
        matchesRoute(response, memberCampaignsRoute, 'GET')
      );
      const navigation = await member.page.goto(origin + '/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
      await expectHealthyHtmlPage(member.page, navigation, /\/SuratKuasaOnline(?:$|[?#])/);
      await expectJsonResponse(await listPromise, 200);
      await expect(member.page.getByRole('heading', { name: 'Daftar rapat dan tahun' })).toBeVisible();
      await expectNoHorizontalOverflow(member.page);
      const pendingBadge = member.page.locator('.pending-reminder');
      if (await pendingBadge.count()) {
        expect(await pendingBadge.evaluate(element => getComputedStyle(element).animationName)).toBe('none');
      }
    } finally {
      await member.context.close();
    }
  });
});

const { expect, test } = require('@playwright/test');
const fs = require('node:fs');
const { inflateSync } = require('node:zlib');
const { createSyntheticSession } = require('../../../e2e/helpers/synthetic-session');
const { provisionCooperativeRoleFixture } = require('../cooperative/cooperative-role-fixture');
const { provisionSuratKuasaFixture } = require('./surat-kuasa-fixture');

const campaignsRoute = 'SuratKuasaOnline-AdminCampaigns';
const approvalsRoute = 'SuratKuasaOnline-AdminApprovals';
const printRoute = 'SuratKuasaOnline-AdminApprovalPrint';
const pdfRoute = 'SuratKuasaOnline-AdminApprovalPdf';
const revokeRoute = 'SuratKuasaOnline-AdminApprovalRevoke';
let fixture;

function extractPdfText(buffer) {
  const source = buffer.toString('latin1');
  const contents = [];
  for (const match of source.matchAll(/stream\r?\n([\s\S]*?)\r?\nendstream/g)) {
    const encoded = Buffer.from(match[1], 'latin1');
    try { contents.push(inflateSync(encoded).toString('latin1')); } catch (_) { contents.push(match[1]); }
  }
  return contents.join('\n');
}

async function tabUntilFocused(page, locator, maxTabs = 8) {
  for (let index = 0; index < maxTabs; index += 1) {
    if (await locator.evaluate(element => element === document.activeElement)) return;
    await page.keyboard.press('Tab');
  }
  await expect(locator).toBeFocused();
}

test.beforeAll(() => {
  provisionCooperativeRoleFixture();
  fixture = provisionSuratKuasaFixture();
});

test('Admin downloads the saved approval PDF and opens its print preview in a responsive modal', async ({ page }) => {
  test.setTimeout(90000);
  const sessionSetup = await page.request.post(
    new URL('/__sqlite-e2e/session', process.env.KJPPT_SQLITE_E2E_BASE_URL).toString(),
    {
      headers: { 'X-KJPPT-SQLite-E2E-Token': process.env.KJPPT_SQLITE_E2E_RUN_ID },
      data: { role_code: 'cooperative_admin' }
    }
  );
  expect(sessionSetup.status()).toBe(200);
  const bootstrapSession = await sessionSetup.json();
  expect(bootstrapSession.role_code).toBe('cooperative_admin');
  expect(Number.isInteger(bootstrapSession.actor_id)).toBe(true);

  const campaignsResponsePromise = page.waitForResponse(response =>
    response.url().includes(campaignsRoute) && response.request().method() === 'GET'
  );
  const navigation = await page.goto('/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
  expect(navigation).not.toBeNull();
  expect(navigation.status()).toBe(200);
  const campaignsResponse = await campaignsResponsePromise;
  expect(campaignsResponse.status()).toBe(200);
  expect(campaignsResponse.headers()['content-type'] || '').toContain('application/json');

  const row = page.locator(`tr[data-campaign-id="${fixture.campaign_id}"]`);
  await expect(row.locator('td').nth(2)).toContainText('4/5');
  await expect(row.getByText('Arsip saja', { exact: true })).toHaveCount(0);
  await expect(page.getByText(/Campaign yang sudah memiliki persetujuan tidak dapat dihapus/i)).toBeVisible();

  const openRoster = row.getByTestId('campaign-approvals-open');
  await expect(openRoster).toBeVisible({ timeout: 2000 });
  const approvalsResponsePromise = page.waitForResponse(response =>
    response.url().includes(approvalsRoute) && response.request().method() === 'GET'
  );
  await openRoster.click();
  const approvalsResponse = await approvalsResponsePromise;
  expect(approvalsResponse.status()).toBe(200);
  expect(approvalsResponse.headers()['content-type'] || '').toContain('application/json');

  const approvalsPayload = await approvalsResponse.json();
  expect(approvalsPayload.status).toBe(true);
  const approvals = approvalsPayload.data.approvals;
  expect(approvals).toHaveLength(4);
  expect(approvals.map(approval => approval.member_name)).toEqual([
    'Anggota Uji 01',
    'Anggota Uji 02',
    'Anggota Uji 03',
    'Anggota Uji 04',
  ]);
  expect(approvals.every(approval => approval.signature_snapshot === undefined && approval.member_address === undefined)).toBe(true);

  const label = `Rapat Anggota Khusus ${fixture.campaign_year}`;
  const firstApprovalNo = `001/SK-A/${fixture.approval_period}`;
  const lastApprovalNo = `004/SK-A/${fixture.approval_period}`;
  const roster = page.getByRole('region', { name: `Anggota yang sudah menyetujui ${label}` });
  await expect(roster.locator('tbody tr')).toHaveCount(4);
  await expect(roster).toContainText('SYN-KJ-0001');
  await expect(roster).toContainText(lastApprovalNo);

  const originalUrl = page.url();
  const originalPageCount = page.context().pages().length;
  await page.context().addInitScript(() => {
    window.__printCalls = 0;
    window.print = () => { window.__printCalls += 1; };
  });
  const previewResponsePromise = page.waitForResponse(response => response.url().includes(printRoute));
  const previewTrigger = roster.getByTestId('approval-preview-open-91001');
  await previewTrigger.click();
  const previewResponse = await previewResponsePromise;
  const previewHtml = await previewResponse.text();
  expect(previewResponse.status()).toBe(200);
  expect(previewResponse.headers()['content-type'] || '').toContain('text/html');
  expect(previewHtml).toContain('approved-letter-number');
  const previewModal = page.getByTestId('approval-preview-modal');
  await expect(previewModal).toBeVisible();
  const previewHeaderClose = page.locator('#approval-preview-close');
  const previewFooterClose = page.getByTestId('approval-preview-close');
  await expect(previewHeaderClose).toBeFocused();
  const previewPrintButton = page.getByTestId('approval-preview-print');
  await tabUntilFocused(page, previewPrintButton);
  await page.keyboard.press('Tab');
  await expect(previewFooterClose).toBeFocused();
  await page.keyboard.press('Shift+Tab');
  await expect(previewPrintButton).toBeFocused();
  const printFrame = page.frameLocator('#approval-preview-frame');
  await expect(printFrame.locator('[data-testid="approved-letter-number"]')).toContainText(firstApprovalNo);
  await expect(printFrame.locator('[data-testid="approved-member-name"]')).toHaveText('Anggota Uji 01');
  await expect(printFrame.locator('.letter-body')).toContainText(`tahun buku ${fixture.campaign_year}`);
  const signature = printFrame.locator('.signature-image');
  await expect(signature).toBeVisible();
  await expect.poll(() => signature.evaluate(image => image.complete && image.naturalWidth > 0)).toBe(true);
  await expect(printFrame.locator('.letterhead img')).toHaveCount(2);
  await expect.poll(() => printFrame.locator('.letterhead img').evaluateAll(images => images.every(image => image.complete && image.naturalWidth > 0))).toBe(true);
  await expect(printFrame.locator('.letterhead img').first()).toHaveCSS('width', '83px');
  await expect(printFrame.locator('.cooperative-name')).toHaveCSS('font-size', '32px');
  await expect(printFrame.locator('.cooperative-name')).toHaveCSS('font-family', /Times New Roman/);
  await expect(printFrame.locator('.letter-sheet')).toHaveCSS('font-family', /Arial/);
  await expect(printFrame.locator('.letter-body')).toHaveCSS('font-family', /Arial/);
  await expect(printFrame.locator('.identity-table')).toHaveCSS('font-family', /Arial/);
  await expect(printFrame.locator('.signature-block')).toHaveCSS('font-family', /Arial/);
  await expect(printFrame.locator('.address-line span')).toHaveCount(2);
  await expect(printFrame.locator('.address-line')).toContainText(/Facs\. 0765-31532\s+Website:/);
  const addressTypography = await printFrame.locator('.address-line').evaluate(element => {
    const styles = getComputedStyle(element);
    return { fontFamily: styles.fontFamily, fontSize: Number.parseFloat(styles.fontSize) };
  });
  expect(addressTypography.fontFamily).toContain('Arial Narrow');
  expect(addressTypography.fontSize).toBeCloseTo(13.333, 2);
  const printButton = page.getByTestId('approval-preview-print');
  await expect(printButton).toBeVisible();
  const printStyles = await printFrame.locator('style').allTextContents();
  const combinedPrintStyles = printStyles.join('\n');
  expect(combinedPrintStyles).not.toMatch(/@page\s*\{[^}]*\b(?:size|margin)\s*:/i);
  await page.emulateMedia({ media: 'print' });
  await expect(printFrame.locator('.letter-sheet')).toHaveCSS('visibility', 'visible');
  await expect(printFrame.locator('.letter-sheet')).toHaveCSS('font-size', '16px');
  await expect(printFrame.locator('.letter-sheet')).toHaveCSS('line-height', '24px');
  await page.emulateMedia({ media: 'screen' });
  await printButton.click();
  await expect.poll(() => printFrame.locator('body').evaluate(() => window.__printCalls)).toBe(1);
  expect(page.url()).toBe(originalUrl);
  expect(page.context().pages()).toHaveLength(originalPageCount);

  await previewFooterClose.click();
  await expect(previewModal).toBeHidden();
  await expect(previewTrigger).toBeFocused();
  await expect(page).toHaveURL(originalUrl);

  const pdfResponsePromise = page.waitForResponse(response =>
    response.url().includes(pdfRoute) && response.request().method() === 'GET'
  );
  const downloadPromise = page.waitForEvent('download', { timeout: 15000 }).catch(() => null);
  await roster.getByTestId('approval-pdf-download-91001').click();
  const pdfResponse = await pdfResponsePromise;
  const download = await downloadPromise;
  expect(download, 'The PDF attachment response should trigger a browser download.').not.toBeNull();
  expect(pdfResponse.status()).toBe(200);
  expect(pdfResponse.headers()['content-type'] || '').toContain('application/pdf');
  expect(pdfResponse.headers()['content-disposition'] || '').toMatch(/^attachment; filename="surat-kuasa-approval-91001-001-SK-A-\d{2}-\d{4}\.pdf"$/);
  expect(download.suggestedFilename()).toMatch(/^surat-kuasa-approval-91001-001-SK-A-\d{2}-\d{4}\.pdf$/);
  const downloadedFilePath = await download.path();
  expect(downloadedFilePath).not.toBeNull();
  const pdfBytes = fs.readFileSync(downloadedFilePath);
  expect(pdfBytes.length).toBeGreaterThan(1000);
  expect(pdfBytes.toString('latin1').startsWith('%PDF-')).toBe(true);
  const pdfDocument = pdfBytes.toString('latin1');
  expect(pdfDocument).toMatch(/\/Type\s*\/Page\b/);
  const mediaBox = pdfDocument.match(/\/MediaBox\s*\[\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)\s*\]/);
  expect(mediaBox?.slice(1)).toEqual(['0.000', '0.000', '595.280', '841.890']);
  const pdfText = extractPdfText(pdfBytes);
  expect(pdfText).toContain('Anggota Uji 01');
  expect(pdfText).toContain(firstApprovalNo);
  expect(pdfText).toContain(`tahun buku ${fixture.campaign_year}`);
  expect(pdfText).toMatch(/Facs\. 0765-31532[\s\S]*Website:/);

  const chromePrintPage = await page.context().newPage();
  const chromePreviewResponse = await chromePrintPage.goto(`${printRoute}?approval_id=91001`, { waitUntil: 'load' });
  expect(chromePreviewResponse.status()).toBe(200);
  await expect(chromePrintPage.locator('.letter-body')).toContainText(`tahun buku ${fixture.campaign_year}`);
  await expect(chromePrintPage.locator('[data-testid="approved-member-name"]')).toHaveText('Anggota Uji 01');
  const chromePrintPdf = await chromePrintPage.pdf({
    format: 'A4',
    printBackground: true,
    margin: { top: '10mm', right: '10mm', bottom: '10mm', left: '10mm' },
  });
  const chromePrintBytes = Buffer.from(chromePrintPdf);
  const chromePrintSource = chromePrintBytes.toString('latin1');
  expect(chromePrintSource.startsWith('%PDF-')).toBe(true);
  expect(chromePrintSource.match(/\/Type\s*\/Page\b/g) || []).toHaveLength(1);
  const chromeMediaBox = chromePrintSource.match(/\/MediaBox\s*\[\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)\s*\]/);
  expect(chromeMediaBox).not.toBeNull();
  expect(Number(chromeMediaBox[3])).toBeGreaterThan(594);
  expect(Number(chromeMediaBox[3])).toBeLessThan(597);
  expect(Number(chromeMediaBox[4])).toBeGreaterThan(840);
  expect(Number(chromeMediaBox[4])).toBeLessThan(844);
  await chromePrintPage.close();

  const missingPdfResponse = await page.request.get(`${pdfRoute}?approval_id=999999`);
  expect(missingPdfResponse.status()).toBe(404);
  expect(missingPdfResponse.headers()['content-type'] || '').toContain('text/html');
  const missingPdfBody = await missingPdfResponse.body();
  expect(missingPdfBody.toString('utf8')).toContain('Persetujuan surat tidak ditemukan.');
  expect(missingPdfBody.toString('latin1').startsWith('%PDF-')).toBe(false);

  const partialSnapshotPage = await page.context().newPage();
  const partialPreviewResponse = await partialSnapshotPage.goto(
    `${printRoute}?approval_id=${fixture.partial_approval_id}`,
    { waitUntil: 'load' }
  );
  expect(partialPreviewResponse.status()).toBe(200);
  await expect(partialSnapshotPage.getByRole('alert')).toHaveCount(0);
  await expect(partialSnapshotPage.locator('[data-testid="approved-letter"]')).toBeVisible();
  await expect(partialSnapshotPage.locator('[data-testid="approved-letter-body"]')).toBeEmpty();
  await expect(partialSnapshotPage.locator('[data-testid="approved-member-name"]')).toBeEmpty();
  const partialPreviewText = await partialSnapshotPage.locator('body').innerText();
  expect(partialPreviewText).not.toContain('Profil berubah setelah approval');
  expect(partialPreviewText).not.toContain('Isi campaign yang berubah setelah approval.');
  const partialPdfResponse = await partialSnapshotPage.request.get(`${pdfRoute}?approval_id=${fixture.partial_approval_id}`);
  expect(partialPdfResponse.status()).toBe(200);
  expect(partialPdfResponse.headers()['content-type'] || '').toContain('application/pdf');
  const partialPdfBytes = await partialPdfResponse.body();
  expect(partialPdfBytes.length).toBeGreaterThan(1000);
  expect(partialPdfBytes.toString('latin1').startsWith('%PDF-')).toBe(true);
  const partialPdfText = extractPdfText(partialPdfBytes);
  expect(partialPdfText).not.toContain('Profil berubah setelah approval');
  expect(partialPdfText).not.toContain('Isi campaign yang berubah setelah approval.');
  await partialSnapshotPage.close();

  await page.setViewportSize({ width: 390, height: 844 });
  await roster.getByTestId('approval-preview-open-91001').click();
  await expect(previewModal).toBeVisible();
  const dialogBox = await previewModal.locator('.modal-dialog').boundingBox();
  expect(dialogBox).not.toBeNull();
  expect(dialogBox.x).toBeGreaterThanOrEqual(8);
  expect(dialogBox.x + dialogBox.width).toBeLessThanOrEqual(382);
  expect(dialogBox.width).toBeGreaterThanOrEqual(370);
  const previewMetrics = await printFrame.locator('.letter-sheet').evaluate(sheet => {
    const frameWidth = document.documentElement.clientWidth;
    const sheetBox = sheet.getBoundingClientRect();
    return {
      frameWidth,
      frameScrollWidth: document.documentElement.scrollWidth,
      sheetLeft: sheetBox.left,
      sheetRight: sheetBox.right,
      sheetWidth: sheetBox.width,
      sheetScale: Number(getComputedStyle(sheet).transform.match(/matrix\(([^,]+)/)?.[1] || 1),
    };
  });
  expect(previewMetrics.frameScrollWidth).toBeLessThanOrEqual(previewMetrics.frameWidth);
  expect(previewMetrics.sheetLeft).toBeGreaterThanOrEqual(-1);
  expect(previewMetrics.sheetRight).toBeLessThanOrEqual(previewMetrics.frameWidth + 1);
  expect(previewMetrics.sheetWidth).toBeLessThanOrEqual(previewMetrics.frameWidth);
  expect(previewMetrics.sheetScale).toBeLessThan(1);
  await expect(page.getByTestId('approval-preview-print')).toBeVisible();
  await expect(page.getByTestId('approval-preview-close')).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
  await page.getByTestId('approval-preview-close').click();
  await expect(previewModal).toBeHidden();
  expect(page.url()).toBe(originalUrl);

  await page.reload({ waitUntil: 'domcontentloaded' });
  const reloadedRow = page.locator(`tr[data-campaign-id="${fixture.campaign_id}"]`);
  await expect(reloadedRow.locator('td').nth(2)).toContainText('4/5');
  await reloadedRow.getByTestId('campaign-approvals-open').click();
  await expect(page.getByRole('region', { name: `Anggota yang sudah menyetujui ${label}` }).locator('tbody tr')).toHaveCount(4);

  await createSyntheticSession(page, 'cooperative_member');
  const listDenied = await page.request.get(`${approvalsRoute}?campaign_id=${fixture.campaign_id}`);
  expect(listDenied.status()).toBe(403);
  expect(await listDenied.text()).not.toContain('Anggota Uji 01');

  const printDenied = await page.request.get(`${printRoute}?approval_id=91001`);
  expect(printDenied.status()).toBe(403);
  expect(await printDenied.text()).not.toContain('Anggota Uji 01');
  const pdfDenied = await page.request.get(`${pdfRoute}?approval_id=91001`);
  expect(pdfDenied.status()).toBe(403);
  expect(await pdfDenied.text()).not.toContain('Anggota Uji 01');

  const memberNavigation = await page.goto('/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
  expect(memberNavigation).not.toBeNull();
  expect(memberNavigation.status()).toBe(200);
  const memberPrintStyles = (await page.locator('style').allTextContents()).join('\n');
  expect(memberPrintStyles).not.toMatch(/@page\s*\{[^}]*\b(?:size|margin)\s*:/i);
  expect(memberPrintStyles).toMatch(/font-size:\s*12pt;\s*line-height:\s*1\.5;/s);
  expect(memberPrintStyles).toMatch(/\.sk-member \.letter-sheet \.sk-letterhead\s*>\s*\.col-12\s*,\s*\.sk-member \.letter-sheet \.sk-letterhead \.tes2\s*\{\s*zoom:\s*1\s*!important;/s);
  expect(memberPrintStyles).toMatch(/\.sk-member \.letter-sheet \.sk-letterhead \.tes2\s*\{[^}]*zoom:\s*1\s*!important;/s);
  expect(memberPrintStyles).not.toMatch(/zoom:\s*\.65\s*!important/i);

  const adminSession = await createSyntheticSession(page, 'cooperative_admin');
  const adminNavigation = await page.goto('/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
  expect(adminNavigation.status()).toBe(200);
  const adminCampaign = page.locator(`tr[data-campaign-id="${fixture.campaign_id}"]`);
  await expect(adminCampaign.locator('td').nth(2)).toContainText('4/5');
  await adminCampaign.getByTestId('campaign-approvals-open').click();
  const approvalRow = page.getByRole('region', { name: `Anggota yang sudah menyetujui ${label}` })
    .locator('tbody tr').filter({ hasText: firstApprovalNo });
  await expect(approvalRow).toHaveCount(1);
  await approvalRow.getByTestId('approval-revoke-open-91001').click();
  const reason = page.getByTestId('approval-revoke-reason-91001');
  await expect(reason).toHaveAttribute('required', '');
  await expect(reason).toHaveAttribute('maxlength', '1000');
  expect(await reason.evaluate(input => input.checkValidity())).toBe(false);
  await reason.fill('Persetujuan perlu dikoreksi oleh pengurus.');

  page.once('dialog', dialog => dialog.accept());
  const revokeResponsePromise = page.waitForResponse(response =>
    response.url().includes(revokeRoute) && response.request().method() === 'POST'
  );
  await page.getByTestId('approval-revoke-submit-91001').click();
  const revokeResponse = await revokeResponsePromise;
  expect(revokeResponse.status()).toBe(200);
  expect(revokeResponse.headers()['content-type'] || '').toContain('application/json');
  const revokePayload = await revokeResponse.json();
  expect(revokePayload.status).toBe(true);
  expect(revokePayload.data.revocation.approval_no).toBe(firstApprovalNo);
  expect(revokePayload.data.revocation.revoked_by).toBe(adminSession.actor_id);
  expect(revokePayload.data.revocation.reason).toBe('Persetujuan perlu dikoreksi oleh pengurus.');

  await expect(adminCampaign.locator('td').nth(2)).toContainText('3/5');
  const activeRoster = page.getByRole('region', { name: `Anggota yang sudah menyetujui ${label}` });
  await expect(activeRoster.locator('tbody tr')).toHaveCount(3);
  await expect(activeRoster).not.toContainText(firstApprovalNo);
  await expect(adminCampaign.getByRole('button', { name: /^Hapus/ })).toHaveCount(0);
  await adminCampaign.getByRole('button', { name: /^Riwayat/ }).click();
  const history = page.getByRole('region', { name: /Riwayat Rapat Anggota Khusus/ });
  await expect(history).toContainText('Persetujuan anggota dicabut');
  await expect(history).toContainText('Persetujuan perlu dikoreksi oleh pengurus.');
  await expect(history).toContainText(adminSession.actor_name);
  const originalApprovalEvent = history.getByTestId('approval-history-event-91001');
  await expect(originalApprovalEvent).toContainText('approval-91001');
  await expect(originalApprovalEvent).not.toContainText('Campaign tidak menerima persetujuan baru.');
  await expect(history.getByTestId('approval-history-status-91001')).toHaveText('Dicabut');

  await page.reload({ waitUntil: 'domcontentloaded' });
  const reloadedCampaign = page.locator(`tr[data-campaign-id="${fixture.campaign_id}"]`);
  await expect(reloadedCampaign.locator('td').nth(2)).toContainText('3/5');
  await reloadedCampaign.getByRole('button', { name: /^Riwayat/ }).click();
  await expect(page.getByRole('region', { name: /Riwayat Rapat Anggota Khusus/ }))
    .toContainText('Persetujuan perlu dikoreksi oleh pengurus.');
  await expect(page.getByRole('region', { name: /Riwayat Rapat Anggota Khusus/ }).getByTestId('approval-history-event-91001'))
    .toContainText('approval-91001');

  const memberSession = await createSyntheticSession(page, 'cooperative_member');
  expect(memberSession.actor_id).toBe(fixture.member_id);
  const memberPage = await page.goto('/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
  expect(memberPage.status()).toBe(200);
  const memberCampaignCard = page.locator(`[data-campaign-id="${fixture.campaign_id}"]`);
  await expect(memberCampaignCard).toContainText('Belum disetujui');
  await memberCampaignCard.getByRole('button', { name: /Tinjau surat/ }).click();
  await page.getByLabel(/Saya telah membaca pratinjau surat/).check();
  const reapprovalResponsePromise = page.waitForResponse(response =>
    response.url().includes('SuratKuasaOnline-MemberApprove') && response.request().method() === 'POST'
  );
  await page.getByRole('button', { name: 'Setujui surat kuasa' }).click();
  const reapprovalResponse = await reapprovalResponsePromise;
  const reapprovalPayload = await reapprovalResponse.json();
  expect(reapprovalResponse.status(), JSON.stringify(reapprovalPayload)).toBe(200);
  expect(reapprovalResponse.headers()['content-type'] || '').toContain('application/json');
  expect(reapprovalPayload.status).toBe(true);
  await expect(memberCampaignCard).toContainText('Sudah disetujui');
  await expect(memberCampaignCard).toContainText(firstApprovalNo);

  await createSyntheticSession(page, 'cooperative_admin');
  const adminAfterReapproval = await page.goto('/SuratKuasaOnline', { waitUntil: 'domcontentloaded' });
  expect(adminAfterReapproval.status()).toBe(200);
  const campaignAfterReapproval = page.locator(`tr[data-campaign-id="${fixture.campaign_id}"]`);
  await expect(campaignAfterReapproval).toBeVisible();
  await expect(campaignAfterReapproval.getByRole('button', { name: /^Riwayat/ })).toBeVisible();
  await campaignAfterReapproval.getByRole('button', { name: /^Riwayat/ }).click();
  const finalHistory = page.getByRole('region', { name: /Riwayat Rapat Anggota Khusus/ });
  const reusedNumberEvents = finalHistory.locator('[data-testid^="approval-history-event-"]')
    .filter({ hasText: firstApprovalNo });
  await expect(reusedNumberEvents).toHaveCount(2);
  const reusedNumberEventText = (await reusedNumberEvents.allTextContents()).join('\n');
  expect(reusedNumberEventText).toContain('approval-91001');
  expect(reusedNumberEventText).toContain('Dicabut');
  expect(reusedNumberEventText).toContain('Aktif');

  await createSyntheticSession(page, 'cooperative_member');
  const unauthorizedRevoke = await page.request.post(revokeRoute, {
    multipart: { campaign_id: String(fixture.campaign_id), approval_id: '91003', reason: 'Tidak berwenang' }
  });
  expect(unauthorizedRevoke.status()).toBe(403);
});

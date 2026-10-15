const { test, expect } = require('@playwright/test');
const { spawnSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const repoRoot = path.resolve(__dirname, '../../..');
const deniedUserState = path.join(__dirname, '.auth', 'overtime-export-denied.json');
const xlsxMime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
test.use({ video: 'off' });

function inspectWorkbook(filePath) {
  const phpCode = [
    "require 'vendor/autoload.php';",
    '$book = PhpOffice\\PhpSpreadsheet\\IOFactory::load($argv[1]);',
    "$summary = $book->getSheetByName('Ringkasan Bulanan');",
    "$details = $book->getSheetByName('Rincian Pengajuan');",
    '$requestNumbers = [];',
    'for ($row = 6; $row <= $details->getHighestDataRow(); $row++) { $value = $details->getCell("A{$row}")->getValue(); if ($value !== null && $value !== "") $requestNumbers[] = (string) $value; }',
    'echo json_encode(["sheets" => $book->getSheetNames(), "filter" => $summary->getCell("A2")->getValue(), "summaryHeaders" => $summary->rangeToArray("A5:I5", null, true, false)[0], "detailHeaders" => $details->rangeToArray("A5:J5", null, true, false)[0], "requestNumbers" => $requestNumbers], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);'
  ].join(' ');
  const result = spawnSync(process.env.PHP_BINARY || 'php', ['-r', phpCode, '--', filePath], {
    cwd: repoRoot,
    encoding: 'utf8',
    windowsHide: true
  });

  if (result.status !== 0) throw new Error('Workbook unduhan tidak dapat dibuka oleh PhpSpreadsheet.');
  return JSON.parse(result.stdout);
}

test.describe('HRD overtime Excel export', () => {
  test('manager downloads a workbook matching active filters and management rows', async ({ page }) => {
    await page.goto('HRD-Overtime-Management', { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: /manajemen lembur/i }).first()).toBeVisible();

    const from = '2026-09-01';
    const to = '2026-09-30';
    const employeeId = await page.locator('#overtimeEmployeeFilter option').evaluateAll(options => options.find(option => option.value)?.value || '');
    const justificationCode = await page.locator('#overtimeJustificationFilter option').evaluateAll(options => options.find(option => option.value)?.value || '');
    expect(employeeId, 'Fixture karyawan untuk filter ekspor harus tersedia').not.toBe('');
    expect(justificationCode, 'Fixture justifikasi untuk filter ekspor harus tersedia').not.toBe('');

    await page.locator('#overtimeFrom').fill(from);
    await page.locator('#overtimeTo').fill(to);
    await page.locator('#overtimeEmployeeFilter').selectOption(employeeId);
    await page.locator('#overtimeJustificationFilter').selectOption(justificationCode);

    const dataResponsePromise = page.waitForResponse(response => response.url().includes('HRD-Overtime-Management-Data'));
    await page.getByRole('button', { name: /terapkan filter/i }).click();
    const dataResponse = await dataResponsePromise;
    expect(dataResponse.status()).toBe(200);
    const managementPayload = await dataResponse.json();
    expect(managementPayload.status).toBeTruthy();
    const expectedRequests = (managementPayload.data?.records || []).map(record => String(record.request_number)).sort();

    const downloadResponsePromise = page.waitForResponse(response => response.url().includes('HRD-Overtime-Management-XLSX'));
    const downloadPromise = page.waitForEvent('download');
    await page.getByRole('button', { name: /ekspor excel/i }).click();
    const [download, response] = await Promise.all([downloadPromise, downloadResponsePromise]);

    expect(response.request().method()).toBe('GET');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toContain(xlsxMime);
    expect(response.headers()['content-disposition']).toContain('rekap-lembur-2026-09-01-2026-09-30.xlsx');
    const requestUrl = new URL(response.url());
    expect(requestUrl.searchParams.get('from')).toBe(from);
    expect(requestUrl.searchParams.get('to')).toBe(to);
    expect(requestUrl.searchParams.get('employee_ids[]')).toBe(employeeId);
    expect(requestUrl.searchParams.get('justification_codes[]')).toBe(justificationCode);
    expect(download.suggestedFilename()).toBe('rekap-lembur-2026-09-01-2026-09-30.xlsx');

    const downloadedPath = await download.path();
    expect(fs.statSync(downloadedPath).size).toBeGreaterThan(1000);
    expect(fs.readFileSync(downloadedPath).subarray(0, 2).toString()).toBe('PK');
    const workbook = inspectWorkbook(downloadedPath);
    expect(workbook.sheets).toEqual(['Ringkasan Bulanan', 'Rincian Pengajuan']);
    expect(workbook.filter).toContain(`Rentang: ${from} s.d. ${to}`);
    expect(workbook.filter).toContain('Karyawan: ');
    expect(workbook.filter).toContain('Justifikasi: ');
    expect(workbook.summaryHeaders).toContain('Biaya disetujui (Rp)');
    expect(workbook.summaryHeaders).toContain('Estimasi pending (Rp)');
    expect(workbook.detailHeaders).toContain('No. pengajuan');
    expect(workbook.requestNumbers.sort()).toEqual(expectedRequests);
  });

  test('UAT employee without management permission cannot download a workbook', async ({ browser, baseURL }) => {
    expect(
      fs.existsSync(deniedUserState),
      'Session karyawan UAT untuk jalur denied wajib tersedia; jangan melewati pemeriksaan permission.'
    ).toBe(true);
    const context = await browser.newContext({ baseURL, storageState: deniedUserState });

    try {
      const employeePage = await context.newPage();
      const pageResponse = await employeePage.goto('HRD-Overtime', { waitUntil: 'domcontentloaded' });
      expect(pageResponse?.status()).toBe(200);
      await expect(employeePage.getByRole('heading', { name: /lembur/i }).first()).toBeVisible();

      const response = await context.request.get('HRD-Overtime-Management-XLSX?from=2026-09-01&to=2026-09-30', {
        maxRedirects: 0,
        headers: { Accept: xlsxMime }
      });
      expect([302, 303, 401, 403]).toContain(response.status());
      expect(response.headers()['content-type'] || '').not.toContain(xlsxMime);
      expect(response.headers()['content-disposition'] || '').not.toContain('.xlsx');
    } finally {
      await context.close();
    }
  });

  test('guest cannot download a workbook', async ({ browser, baseURL }) => {
    const context = await browser.newContext({
      baseURL,
      storageState: { cookies: [], origins: [] }
    });

    try {
      const response = await context.request.get('HRD-Overtime-Management-XLSX?from=2026-09-01&to=2026-09-30', {
        maxRedirects: 0,
        headers: { Accept: xlsxMime }
      });
      expect([302, 303, 401, 403]).toContain(response.status());
      expect(response.headers()['content-type'] || '').not.toContain(xlsxMime);
      expect(response.headers()['content-disposition'] || '').not.toContain('.xlsx');
    } finally {
      await context.close();
    }
  });

  test('rejects export periods longer than the management limit', async ({ page }) => {
    const response = await page.goto('HRD-Overtime-Management-XLSX?from=2025-01-01&to=2026-09-30', {
      waitUntil: 'domcontentloaded'
    });

    expect(response?.status()).toBe(422);
    expect(response?.headers()['content-type'] || '').not.toContain(xlsxMime);
    expect(response?.headers()['content-disposition'] || '').not.toContain('.xlsx');
    await expect(page.getByRole('heading', { name: 'Permintaan belum dapat diproses' })).toBeVisible();
    await expect(page.getByText(/maksimal 367 hari/i)).toBeVisible();
  });

  test('rejects a malformed calendar date without returning a workbook', async ({ page }) => {
    const response = await page.goto('HRD-Overtime-Management-XLSX?from=2026-02-30&to=2026-03-01', {
      waitUntil: 'domcontentloaded'
    });

    expect(response?.status()).toBe(422);
    expect(response?.headers()['content-type'] || '').not.toContain(xlsxMime);
    expect(response?.headers()['content-disposition'] || '').not.toContain('.xlsx');
    await expect(page.getByRole('heading', { name: 'Permintaan belum dapat diproses' })).toBeVisible();
    await expect(page.getByText(/rentang tanggal rekap lembur tidak valid/i)).toBeVisible();
  });
});

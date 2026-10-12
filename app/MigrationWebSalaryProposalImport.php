<?php

declare(strict_types=1);

namespace app;

use app\HRD\Modules\Payroll\Import\SalaryProposalImportPlanner;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;
use ZipArchive;

/** Private workbook staging and merge orchestration for Migration-Web. */
final class MigrationWebSalaryProposalImport
{
    private const PAYLOAD_VERSION = 2;
    private const FILE_NAME = 'salary-proposal-import.json';
    private const MAX_UPLOAD_BYTES = 15 * 1024 * 1024;
    private const SALARY_SHEET = 'Drafter Remunerasi KJPPT 2026';
    private const TARIFF_SHEET = 'TARIF DINAS';
    /** @var resource|null */
    private static $activeStagingLock = null;

    /** @return array{staged:bool,row_count:int,matched_count:int,new_count:int,worker_number_match_count:int,name_match_count:int,name_mismatch_count:int,name_mismatch_rows:list<int>,skipped_count:int,skipped_rows:list<int>,skipped:list<array{code:string,rows:list<int>}>,tariff_count:int,created_at:?string,valid:bool} */
    public static function status(): array
    {
        $empty = [
            'staged' => false,
            'row_count' => 0,
            'matched_count' => 0,
            'new_count' => 0,
            'worker_number_match_count' => 0,
            'name_match_count' => 0,
            'name_mismatch_count' => 0,
            'name_mismatch_rows' => [],
            'skipped_count' => 0,
            'skipped_rows' => [],
            'skipped' => [],
            'tariff_count' => 0,
            'created_at' => null,
            'valid' => false,
        ];
        $lock = null;
        try {
            $lock = self::acquireStagingLock(false, LOCK_SH);
            if ($lock === null) {
                return $empty;
            }
            $path = self::payloadPath(false);
            if ($path === null || !is_file($path)) {
                return $empty;
            }
            $envelope = self::readEnvelope($path);
            $preview = $envelope['payload']['preview'] ?? [];
            if ((int) ($envelope['payload']['version'] ?? 0) !== self::PAYLOAD_VERSION) {
                return $empty;
            }
            $skipped = [];
            foreach (is_array($preview['skipped'] ?? null) ? $preview['skipped'] : [] as $item) {
                if (!is_array($item) || !is_string($item['code'] ?? null) || !is_array($item['rows'] ?? null)) {
                    continue;
                }
                $skipped[] = ['code' => $item['code'], 'rows' => array_values(array_map('intval', $item['rows']))];
            }
            return [
                'staged' => true,
                'row_count' => (int) ($preview['row_count'] ?? 0),
                'matched_count' => (int) ($preview['matched_count'] ?? 0),
                'new_count' => (int) ($preview['new_count'] ?? 0),
                'worker_number_match_count' => (int) ($preview['worker_number_match_count'] ?? 0),
                'name_match_count' => (int) ($preview['name_match_count'] ?? 0),
                'name_mismatch_count' => (int) ($preview['name_mismatch_count'] ?? 0),
                'name_mismatch_rows' => array_values(array_map('intval', is_array($preview['name_mismatch_rows'] ?? null) ? $preview['name_mismatch_rows'] : [])),
                'skipped_count' => (int) ($preview['skipped_count'] ?? 0),
                'skipped_rows' => array_values(array_map('intval', is_array($preview['skipped_rows'] ?? null) ? $preview['skipped_rows'] : [])),
                'skipped' => $skipped,
                'tariff_count' => (int) ($preview['tariff_count'] ?? 0),
                'created_at' => is_string($envelope['payload']['created_at'] ?? null) ? $envelope['payload']['created_at'] : null,
                'valid' => true,
            ];
        } catch (Throwable) {
            return $empty;
        } finally {
            self::releaseStagingLock($lock);
        }
    }

    /**
     * @param array<string,mixed> $upload PHP upload entry
     * @return array{staged:bool,row_count:int,matched_count:int,new_count:int,worker_number_match_count:int,name_match_count:int,name_mismatch_count:int,name_mismatch_rows:list<int>,skipped_count:int,skipped_rows:list<int>,tariff_count:int,skipped:list<array{code:string,rows:list<int>}>,conflicts:list<array{code:string,rows:list<int>}>}
     */
    public static function previewUpload(array $upload, object $connection): array
    {
        try {
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Workbook upload tidak berhasil diterima.');
            }
            $path = (string) ($upload['tmp_name'] ?? '');
            $name = (string) ($upload['name'] ?? '');
            $size = (int) ($upload['size'] ?? 0);
            if ($path === '' || !is_uploaded_file($path)) {
                throw new RuntimeException('Workbook upload tidak valid.');
            }
            if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'xlsx' || $size < 1 || $size > self::MAX_UPLOAD_BYTES || (int) filesize($path) !== $size) {
                throw new RuntimeException('Unggah satu workbook XLSX dengan ukuran maksimal 15 MB.');
            }
            $workbookData = self::parseWorkbook($path);
            $rows = $workbookData['employees'];
            $tariffs = $workbookData['tariffs'];
            $planner = new SalaryProposalImportPlanner();
            $plan = $planner->preflight($rows, static function (string $sql, array $params) use ($connection): array {
                $result = $connection->run($sql, ...$params);
                return is_array($result) ? $result : [];
            });
            if ($plan['conflicts'] !== []) {
                self::clearStaged();
                return [
                    'staged' => false,
                    ...self::previewResult($plan, count($tariffs)),
                    'conflicts' => $plan['conflicts'],
                ];
            }

            $preview = $plan['summary'];
            $preview['tariff_count'] = count($tariffs);
            $preview['skipped'] = $plan['skipped'];
            $payload = [
                'version' => self::PAYLOAD_VERSION,
                'created_at' => gmdate('c'),
                'preview' => $preview,
                'employees' => $rows,
                'tariffs' => $tariffs,
            ];
            self::writePayload($payload);
            return [
                'staged' => true,
                ...self::previewResult($plan, count($tariffs)),
                'conflicts' => [],
            ];
        } catch (Throwable $exception) {
            self::clearStaged();
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }
            throw new RuntimeException('Workbook tidak dapat divalidasi. Pastikan formatnya sesuai template usulan gaji dan tarif dinas.');
        }
    }

    /** @return array{hash:string,payload:array<string,mixed>} */
    public static function stagedPayload(): array
    {
        $lock = self::acquireStagingLock(false, LOCK_EX);
        if ($lock === null) {
            throw new RuntimeException('Workbook usulan gaji belum disiapkan melalui Migration-Web.');
        }
        try {
            $path = self::payloadPath(false);
            if ($path === null || !is_file($path)) {
                throw new RuntimeException('Workbook usulan gaji belum disiapkan melalui Migration-Web.');
            }
            $envelope = self::readEnvelope($path);
            $payload = $envelope['payload'] ?? null;
            if (
                !is_array($payload)
                || (int) ($payload['version'] ?? 0) !== self::PAYLOAD_VERSION
                || !is_array($payload['employees'] ?? null)
                || $payload['employees'] === []
                || !is_array($payload['tariffs'] ?? null)
                || !is_array($payload['preview'] ?? null)
            ) {
                throw new RuntimeException('Payload import tidak valid. Unggah ulang workbook melalui Migration-Web.');
            }
            self::$activeStagingLock = $lock;
            $lock = null;
            return ['hash' => hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''), 'payload' => $payload];
        } finally {
            self::releaseStagingLock($lock);
        }
    }

    public static function clearAfterSuccess(string $expectedHash): void
    {
        $lock = self::$activeStagingLock ?? self::acquireStagingLock(false, LOCK_EX);
        try {
            $path = self::payloadPath(false);
            if ($path === null || !is_file($path)) {
                throw new RuntimeException('Payload import privat tidak ditemukan untuk penghapusan pasca-migration.');
            }
            $envelope = self::readEnvelope($path);
            $payload = $envelope['payload'] ?? [];
            $hash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
            if (!hash_equals($expectedHash, $hash)) {
                throw new RuntimeException('Payload import berubah saat migration berjalan. File privat dipertahankan untuk pemeriksaan.');
            }
            if (!@unlink($path) && is_file($path)) {
                throw new RuntimeException('Payload import privat belum berhasil dihapus setelah migration.');
            }
        } finally {
            self::releaseStagingLock($lock);
            self::$activeStagingLock = null;
        }
    }

    public static function releaseActiveStagingLock(): void
    {
        self::releaseStagingLock(self::$activeStagingLock);
        self::$activeStagingLock = null;
    }

    public static function clearStaged(): void
    {
        $lock = self::acquireStagingLock(false, LOCK_EX);
        if ($lock === null) {
            return;
        }
        try {
            $path = self::payloadPath(false);
            if ($path !== null && is_file($path) && !@unlink($path) && is_file($path)) {
                throw new RuntimeException('Payload staging sebelumnya belum dapat dihapus. Tidak ada import baru yang disiapkan.');
            }
        } finally {
            self::releaseStagingLock($lock);
        }
    }

    /** @return array{employees:list<array<string,mixed>>,tariffs:array<string,float|null>} */
    public static function parseWorkbook(string $path): array
    {
        if (!is_file($path) || filesize($path) < 4 || filesize($path) > self::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Ukuran workbook tidak valid.');
        }
        $signature = file_get_contents($path, false, null, 0, 4);
        if ($signature !== "PK\x03\x04") {
            throw new RuntimeException('Workbook harus berupa file XLSX.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Struktur workbook XLSX tidak valid.');
        }
        if ($zip->numFiles > 2000) {
            $zip->close();
            throw new RuntimeException('Workbook berisi terlalu banyak bagian.');
        }
        $expandedBytes = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = strtolower(str_replace('\\', '/', (string) $zip->getNameIndex($index)));
            $stat = $zip->statIndex($index);
            $expandedBytes += (int) ($stat['size'] ?? 0);
            if ($expandedBytes > 80 * 1024 * 1024) {
                $zip->close();
                throw new RuntimeException('Workbook terlalu besar setelah dibuka.');
            }
            if (str_contains($entry, 'vbaproject.bin') || str_starts_with($entry, '../') || str_contains($entry, '/../') || str_starts_with($entry, '/')) {
                $zip->close();
                throw new RuntimeException('Workbook berisi bagian yang tidak didukung.');
            }
        }
        $zip->close();

        $reader = IOFactory::createReader('Xlsx');
        if (!$reader->canRead($path)) {
            throw new RuntimeException('Workbook XLSX tidak dapat dibaca.');
        }
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        $sheetNames = $reader->listWorksheetNames($path);
        $requiredSheetNames = [];
        foreach ($sheetNames as $sheetName) {
            $normalizedName = trim($sheetName);
            if (!in_array($normalizedName, [self::SALARY_SHEET, self::TARIFF_SHEET], true)) {
                continue;
            }
            if (isset($requiredSheetNames[$normalizedName])) {
                throw new RuntimeException('Workbook memuat nama sheet yang ambigu.');
            }
            $requiredSheetNames[$normalizedName] = $sheetName;
        }
        if (!isset($requiredSheetNames[self::SALARY_SHEET], $requiredSheetNames[self::TARIFF_SHEET])) {
            throw new RuntimeException('Workbook tidak memuat sheet usulan gaji dan tarif dinas.');
        }
        $reader->setLoadSheetsOnly(array_values($requiredSheetNames));
        $book = $reader->load($path);
        try {
            $salarySheet = $book->getSheetByName($requiredSheetNames[self::SALARY_SHEET]);
            $tariffSheet = $book->getSheetByName($requiredSheetNames[self::TARIFF_SHEET]);
            if ($salarySheet === null || $tariffSheet === null) {
                throw new RuntimeException('Workbook tidak memuat sheet usulan gaji dan tarif dinas.');
            }
            $headers = [
                'B5' => 'namakaryawan', 'C5' => 'lulusan', 'D5' => 'nopek', 'E5' => 'jabatan',
                'I5' => 'bsupahsetelahkenaikan', 'K5' => 'tunjanganjabatan',
                'L5' => 'tunjangankehadiran', 'N5' => 'tariflemburjam',
            ];
            foreach ($headers as $cell => $expected) {
                if (self::headerValue($salarySheet->getCell($cell)->getFormattedValue()) !== $expected) {
                    throw new RuntimeException('Header workbook tidak sesuai dengan template usulan gaji.');
                }
            }

            $highestRow = min((int) $salarySheet->getHighestRow(), 1000);
            $rows = [];
            for ($rowIndex = 6; $rowIndex <= $highestRow; $rowIndex++) {
                $name = trim((string) $salarySheet->getCell('B' . $rowIndex)->getFormattedValue());
                $workerNumber = trim((string) $salarySheet->getCell('D' . $rowIndex)->getFormattedValue());
                if ($name === '' && $workerNumber === '') {
                    if ($rows !== []) {
                        break;
                    }
                    continue;
                }
                $education = trim((string) $salarySheet->getCell('C' . $rowIndex)->getFormattedValue());
                $position = trim((string) $salarySheet->getCell('E' . $rowIndex)->getFormattedValue());
                if ($name === '' || $workerNumber === '' || $education === '' || $position === '') {
                    throw new RuntimeException('Data karyawan tidak lengkap pada baris ' . $rowIndex . '.');
                }
                if (!preg_match('/^[0-9A-Za-z._-]{1,40}$/', $workerNumber)) {
                    throw new RuntimeException('Format nomor pekerja tidak valid pada baris ' . $rowIndex . '.');
                }
                $rows[] = [
                    'source_row' => $rowIndex,
                    'name' => $name,
                    'worker_number' => $workerNumber,
                    'education' => $education,
                    'position' => $position,
                    'base_salary' => self::amount($salarySheet, 'I' . $rowIndex, $rowIndex),
                    'position_allowance' => self::amount($salarySheet, 'K' . $rowIndex, $rowIndex),
                    'attendance_allowance' => self::amount($salarySheet, 'L' . $rowIndex, $rowIndex),
                    'overtime_hourly_rate' => self::amount($salarySheet, 'N' . $rowIndex, $rowIndex),
                ];
            }
            if ($rows === []) {
                throw new RuntimeException('Workbook tidak berisi baris karyawan.');
            }
            return [
                'employees' => $rows,
                'tariffs' => self::parseTariffs($tariffSheet),
            ];
        } finally {
            $book->disconnectWorksheets();
        }
    }

    /** @return array<string,float|null> */
    private static function parseTariffs(object $sheet): array
    {
        $expectedHeaders = [
            'B4' => 'no',
            'C4' => 'item',
            'D4' => 'price',
            'E4' => 'departure',
            'F4' => 'activity',
            'G4' => 'arrival',
        ];
        foreach ($expectedHeaders as $coordinate => $expected) {
            $actual = self::headerValue($sheet->getCell($coordinate)->getFormattedValue());
            if (!str_starts_with($actual, $expected)) {
                throw new RuntimeException('Header sheet tarif dinas tidak sesuai dengan template.');
            }
        }

        $amountCodes = ['transport', 'daily_allowance', 'laundry', 'hotel_employee'];
        $found = [];
        $highestRow = min((int) $sheet->getHighestRow(), 300);
        for ($rowIndex = 5; $rowIndex <= $highestRow; $rowIndex++) {
            $item = trim((string) $sheet->getCell('C' . $rowIndex)->getFormattedValue());
            if ($item === '') {
                if ($found !== []) {
                    break;
                }
                continue;
            }
            $searchText = self::headerValue(implode(' ', [
                $item,
                (string) $sheet->getCell('E' . $rowIndex)->getFormattedValue(),
                (string) $sheet->getCell('F' . $rowIndex)->getFormattedValue(),
                (string) $sheet->getCell('G' . $rowIndex)->getFormattedValue(),
            ]));
            $code = self::tariffCode($searchText);
            if ($code === null) {
                continue;
            }
            if (isset($found[$code])) {
                throw new RuntimeException('Jenis tarif dinas berulang pada baris ' . $rowIndex . '.');
            }

            $amount = null;
            if (in_array($code, $amountCodes, true)) {
                $amount = self::amount($sheet, 'D' . $rowIndex, $rowIndex);
                if ($amount <= 0) {
                    throw new RuntimeException('Tarif dinas tidak valid pada baris ' . $rowIndex . '.');
                }
            }
            $found[$code] = $amount;
        }

        $requiredCodes = [
            'transport',
            'daily_allowance',
            'laundry',
            'hotel_employee',
            'air_economy',
            'rail_executive',
            'grab_airport_hotel',
        ];
        $missing = array_values(array_diff($requiredCodes, array_keys($found)));
        if ($missing !== []) {
            throw new RuntimeException('Sheet tarif dinas belum memuat seluruh jenis tarif template.');
        }

        $ordered = [];
        foreach ($requiredCodes as $code) {
            $ordered[$code] = $found[$code];
        }
        return $ordered;
    }

    private static function tariffCode(string $normalizedText): ?string
    {
        if (str_contains($normalizedText, 'grab')) {
            return 'grab_airport_hotel';
        }
        if (str_contains($normalizedText, 'uangharian') || str_contains($normalizedText, 'dailyallowance')) {
            return 'daily_allowance';
        }
        if (str_contains($normalizedText, 'laundry')) {
            return 'laundry';
        }
        if (str_contains($normalizedText, 'hotel')) {
            return 'hotel_employee';
        }
        if (str_contains($normalizedText, 'pesawat') || str_contains($normalizedText, 'airfare')) {
            return 'air_economy';
        }
        if (str_contains($normalizedText, 'kereta') || str_contains($normalizedText, 'rail')) {
            return 'rail_executive';
        }
        if (str_contains($normalizedText, 'transport') || str_contains($normalizedText, 'angkutan')) {
            return 'transport';
        }
        return null;
    }

    /** @param array{items:list<array<string,mixed>>,summary:array<string,mixed>,skipped:list<array{code:string,rows:list<int>}>} $plan
     * @return array{row_count:int,matched_count:int,new_count:int,worker_number_match_count:int,name_match_count:int,name_mismatch_count:int,name_mismatch_rows:list<int>,skipped_count:int,skipped_rows:list<int>,tariff_count:int,skipped:list<array{code:string,rows:list<int>}>}
     */
    private static function previewResult(array $plan, int $tariffCount): array
    {
        return [
            'row_count' => (int) $plan['summary']['row_count'],
            'matched_count' => (int) $plan['summary']['matched_count'],
            'new_count' => (int) $plan['summary']['new_count'],
            'worker_number_match_count' => (int) $plan['summary']['worker_number_match_count'],
            'name_match_count' => (int) $plan['summary']['name_match_count'],
            'name_mismatch_count' => (int) $plan['summary']['name_mismatch_count'],
            'name_mismatch_rows' => $plan['summary']['name_mismatch_rows'],
            'skipped_count' => (int) $plan['summary']['skipped_count'],
            'skipped_rows' => $plan['summary']['skipped_rows'],
            'tariff_count' => $tariffCount,
            'skipped' => $plan['skipped'],
        ];
    }

    /** @param array<string,mixed> $payload */
    private static function writePayload(array $payload): void
    {
        $directory = self::payloadDirectory(true);
        $lock = self::acquireStagingLock(true, LOCK_EX);
        if ($lock === null) {
            throw new RuntimeException('Folder staging privat tidak tersedia.');
        }
        try {
            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $envelope = json_encode([
                'payload' => $payload,
                'signature' => hash_hmac('sha256', $json, self::migrationSecret()),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $path = $directory . DIRECTORY_SEPARATOR . self::FILE_NAME;
            if (is_link($path)) {
                throw new RuntimeException('Payload staging privat tidak valid.');
            }
            $temporary = $path . '.' . bin2hex(random_bytes(8)) . '.tmp';
            if (file_put_contents($temporary, $envelope, LOCK_EX) === false) {
                throw new RuntimeException('Payload privat belum dapat disimpan.');
            }
            @chmod($temporary, 0600);
            if (!@rename($temporary, $path)) {
                @unlink($temporary);
                throw new RuntimeException('Payload privat belum dapat disimpan.');
            }
            @chmod($path, 0600);
        } finally {
            self::releaseStagingLock($lock);
        }
    }

    /** @return resource|null */
    private static function acquireStagingLock(bool $create, int $operation): mixed
    {
        $directory = self::payloadDirectory($create);
        if ($directory === null) {
            return null;
        }
        $path = $directory . DIRECTORY_SEPARATOR . 'salary-proposal-import.lock';
        if (is_link($path)) {
            throw new RuntimeException('File lock staging privat tidak valid.');
        }
        $handle = @fopen($path, 'c+b');
        if (!is_resource($handle)) {
            throw new RuntimeException('File lock staging privat tidak dapat dibuka.');
        }
        @chmod($path, 0600);
        if (!flock($handle, $operation)) {
            fclose($handle);
            throw new RuntimeException('File lock staging privat tidak dapat dikunci.');
        }
        return $handle;
    }

    /** @param resource|null $handle */
    private static function releaseStagingLock(mixed $handle): void
    {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /** @return array<string,mixed> */
    private static function readEnvelope(string $path): array
    {
        if (is_link($path) || !is_file($path)) {
            throw new RuntimeException('Payload staging privat tidak valid.');
        }
        $contents = file_get_contents($path);
        $envelope = is_string($contents) ? json_decode($contents, true) : null;
        if (!is_array($envelope) || !is_array($envelope['payload'] ?? null) || !is_string($envelope['signature'] ?? null)) {
            throw new RuntimeException('Payload import privat tidak valid.');
        }
        $json = json_encode($envelope['payload'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $expected = hash_hmac('sha256', $json, self::migrationSecret());
        if (!hash_equals($expected, $envelope['signature'])) {
            throw new RuntimeException('Tanda tangan payload import tidak valid.');
        }
        return $envelope;
    }

    private static function payloadPath(bool $create): ?string
    {
        $directory = self::payloadDirectory($create);
        return $directory === null ? null : $directory . DIRECTORY_SEPARATOR . self::FILE_NAME;
    }

    private static function payloadDirectory(bool $create): ?string
    {
        $root = realpath(dirname(__DIR__));
        if (!is_string($root)) {
            throw new RuntimeException('Folder aplikasi tidak dapat diverifikasi.');
        }
        $configured = trim((string) ($_ENV['MIGRATION_WEB_BACKUP_DIR'] ?? getenv('MIGRATION_WEB_BACKUP_DIR') ?: ''));
        $environment = strtolower(trim((string) ($_ENV['ENV'] ?? getenv('ENV') ?: 'production')));
        if ($configured === '') {
            if (!in_array($environment, ['development', 'local'], true)) {
                return null;
            }
            $configured = dirname($root) . DIRECTORY_SEPARATOR . 'migration-backups';
        }
        $configured = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured);
        if (!preg_match('/^(?:[A-Za-z]:\\\\|\\\\\\\\|\/)/', $configured)) {
            $configured = $root . DIRECTORY_SEPARATOR . $configured;
        }
        $absolute = rtrim($configured, '\\/');
        $normalizedRoot = strtolower(rtrim($root, '\\/') . DIRECTORY_SEPARATOR);
        if (str_starts_with(strtolower($absolute . DIRECTORY_SEPARATOR), $normalizedRoot)) {
            throw new RuntimeException('Folder staging harus berada di luar web root.');
        }
        $directory = $absolute . DIRECTORY_SEPARATOR . 'hris-import';
        if (!$create && !is_dir($directory)) {
            return null;
        }
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder staging privat tidak dapat dibuat.');
        }
        @chmod($directory, 0700);
        $resolvedDirectory = realpath($directory);
        if (!is_string($resolvedDirectory)) {
            throw new RuntimeException('Folder staging privat tidak dapat diverifikasi.');
        }
        $canonicalRootPrefix = strtolower(rtrim($root, '\\/') . DIRECTORY_SEPARATOR);
        if (str_starts_with(strtolower(rtrim($resolvedDirectory, '\\/') . DIRECTORY_SEPARATOR), $canonicalRootPrefix)) {
            throw new RuntimeException('Folder staging harus berada di luar web root.');
        }
        return $resolvedDirectory;
    }

    private static function migrationSecret(): string
    {
        $secret = (string) ($_ENV['MIGRATION_WEB_SECRET'] ?? getenv('MIGRATION_WEB_SECRET') ?: '');
        if (strlen($secret) < 32) {
            throw new RuntimeException('Runner Migration-Web belum memiliki kunci staging yang valid.');
        }
        return $secret;
    }

    private static function headerValue(mixed $value): string
    {
        $value = function_exists('mb_strtolower') ? mb_strtolower(trim((string) $value), 'UTF-8') : strtolower(trim((string) $value));
        return preg_replace('/[^\pL\pN]+/u', '', $value) ?? '';
    }

    private static function amount(object $sheet, string $coordinate, int $rowIndex): float
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->isFormula() ? $cell->getCalculatedValue() : $cell->getValue();
        if (is_numeric($value)) {
            $amount = (float) $value;
        } else {
            $value = trim((string) $cell->getFormattedValue());
            $value = preg_replace('/[^0-9,.-]/u', '', $value) ?? '';
            if (str_contains($value, ',') && str_contains($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } elseif (substr_count($value, '.') > 1) {
                $last = strrpos($value, '.');
                $value = str_replace('.', '', substr($value, 0, $last)) . substr($value, $last);
            } elseif (str_contains($value, ',')) {
                $value = str_replace(',', '.', $value);
            }
            if ($value === '' || !is_numeric($value)) {
                throw new RuntimeException('Nominal tidak valid pada baris ' . $rowIndex . '.');
            }
            $amount = (float) $value;
        }
        if (!is_finite($amount) || $amount < 0 || $amount > 1000000000000) {
            throw new RuntimeException('Nominal di luar rentang pada baris ' . $rowIndex . '.');
        }
        return round($amount, 2);
    }
}

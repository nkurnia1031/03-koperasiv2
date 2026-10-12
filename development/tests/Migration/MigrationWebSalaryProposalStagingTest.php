<?php

declare(strict_types=1);

namespace Tests\Migration;

use app\MigrationWebSalaryProposalImport;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

final class MigrationWebSalaryProposalStagingTest extends TestCase
{
    private string $backupDirectory;
    private array $previousEnvironment = [];

    protected function setUp(): void
    {
        $this->backupDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'migration-import-test-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->backupDirectory, 0700, true));
        $this->setEnvironment('ENV', 'local');
        $this->setEnvironment('MIGRATION_WEB_BACKUP_DIR', $this->backupDirectory);
        $this->setEnvironment('MIGRATION_WEB_SECRET', str_repeat('s', 48));
    }

    protected function tearDown(): void
    {
        MigrationWebSalaryProposalImport::releaseActiveStagingLock();
        try {
            MigrationWebSalaryProposalImport::clearStaged();
        } catch (RuntimeException) {
            // The test removes only its own unique private temp directory below.
        }
        $stagingDirectory = $this->backupDirectory . DIRECTORY_SEPARATOR . 'hris-import';
        @unlink($stagingDirectory . DIRECTORY_SEPARATOR . 'salary-proposal-import.json');
        @unlink($stagingDirectory . DIRECTORY_SEPARATOR . 'salary-proposal-import.lock');
        @rmdir($stagingDirectory);
        @rmdir($this->backupDirectory);
        foreach ($this->previousEnvironment as $key => [$wasSet, $value, $serverValue]) {
            if ($wasSet) {
                $_ENV[$key] = $value;
            } else {
                unset($_ENV[$key]);
            }
            if ($serverValue === false) {
                putenv($key);
            } else {
                putenv($key . '=' . $serverValue);
            }
        }
    }

    public function testPrivatePayloadIsSignedReadableAndRemovedAfterSuccess(): void
    {
        $payload = $this->payload();
        $this->writePayload($payload);

        $status = MigrationWebSalaryProposalImport::status();
        self::assertTrue($status['staged']);
        self::assertSame(2, $status['row_count']);
        self::assertSame(1, $status['matched_count']);
        self::assertSame(1, $status['new_count']);
        self::assertSame(1, $status['worker_number_match_count']);
        self::assertSame(1, $status['skipped_count']);
        self::assertSame([9], $status['skipped_rows']);
        self::assertSame(7, $status['tariff_count']);
        self::assertSame([['code' => 'worker_number_owned_by_cooperative_member', 'rows' => [9]]], $status['skipped']);

        $staged = MigrationWebSalaryProposalImport::stagedPayload();
        self::assertSame($payload, $staged['payload']);
        self::assertNotSame('', $staged['hash']);
        MigrationWebSalaryProposalImport::clearAfterSuccess($staged['hash']);

        self::assertFalse(MigrationWebSalaryProposalImport::status()['staged']);
        self::assertFileDoesNotExist($this->stagingFile());
    }

    public function testInvalidUploadRemovesPreviouslyStagedPayload(): void
    {
        $this->writePayload($this->payload());
        $fakeUpload = tempnam($this->backupDirectory, 'upload-');
        self::assertIsString($fakeUpload);
        file_put_contents($fakeUpload, 'synthetic fixture');

        try {
            MigrationWebSalaryProposalImport::previewUpload([
                'error' => UPLOAD_ERR_OK,
                'tmp_name' => $fakeUpload,
                'name' => 'synthetic.xlsx',
                'size' => filesize($fakeUpload),
            ], new class {
                public function run(string $sql, mixed ...$params): array
                {
                    return [];
                }
            });
            self::fail('Path fixture lokal bukan HTTP upload yang sah.');
        } catch (RuntimeException $exception) {
            self::assertSame('Workbook upload tidak valid.', $exception->getMessage());
        } finally {
            @unlink($fakeUpload);
        }

        self::assertFalse(MigrationWebSalaryProposalImport::status()['staged']);
        self::assertFileDoesNotExist($this->stagingFile());
    }

    /** @param array<string,mixed> $payload */
    private function writePayload(array $payload): void
    {
        $method = new ReflectionMethod(MigrationWebSalaryProposalImport::class, 'writePayload');
        $method->setAccessible(true);
        $method->invoke(null, $payload);
        $privateDirectory = realpath($this->backupDirectory . DIRECTORY_SEPARATOR . 'hris-import');
        $projectRoot = realpath(dirname(__DIR__, 3));
        self::assertIsString($privateDirectory);
        self::assertIsString($projectRoot);
        self::assertFalse(str_starts_with(strtolower($privateDirectory . DIRECTORY_SEPARATOR), strtolower($projectRoot . DIRECTORY_SEPARATOR)));
        self::assertFileExists($this->stagingFile());
    }

    private function stagingFile(): string
    {
        return $this->backupDirectory . DIRECTORY_SEPARATOR . 'hris-import' . DIRECTORY_SEPARATOR . 'salary-proposal-import.json';
    }

    /** @return array<string,mixed> */
    private function payload(): array
    {
        return [
            'version' => 2,
            'created_at' => '2026-10-10T00:00:00Z',
            'preview' => [
                'row_count' => 2,
                'matched_count' => 1,
                'new_count' => 1,
                'worker_number_match_count' => 1,
                'name_match_count' => 0,
                'skipped_count' => 1,
                'skipped_rows' => [9],
                'skipped' => [['code' => 'worker_number_owned_by_cooperative_member', 'rows' => [9]]],
                'tariff_count' => 7,
            ],
            'employees' => [
                [
                    'source_row' => 6,
                    'name' => 'Synthetic UAT Employee',
                    'worker_number' => 'UAT-SYNTHETIC-001',
                    'education' => 'Synthetic Diploma',
                    'position' => 'Synthetic Role',
                    'base_salary' => 1000000,
                    'position_allowance' => 100000,
                    'attendance_allowance' => 50000,
                    'overtime_hourly_rate' => 25000,
                ],
                [
                    'source_row' => 9,
                    'name' => 'Synthetic cooperative member row',
                    'worker_number' => 'UAT-MEMBER-009',
                    'education' => 'Synthetic Diploma',
                    'position' => 'Synthetic Role',
                    'base_salary' => 900000,
                    'position_allowance' => 90000,
                    'attendance_allowance' => 45000,
                    'overtime_hourly_rate' => 22500,
                ],
            ],
            'tariffs' => [
                'transport' => 250000,
                'daily_allowance' => 100000,
                'laundry' => 25000,
                'hotel_employee' => 650000,
                'air_economy' => null,
                'rail_executive' => null,
                'grab_airport_hotel' => null,
            ],
        ];
    }

    private function setEnvironment(string $key, string $value): void
    {
        if (!array_key_exists($key, $this->previousEnvironment)) {
            $this->previousEnvironment[$key] = [array_key_exists($key, $_ENV), $_ENV[$key] ?? null, getenv($key)];
        }
        $_ENV[$key] = $value;
        putenv($key . '=' . $value);
    }
}

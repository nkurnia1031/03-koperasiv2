<?php

declare(strict_types=1);

namespace Tests\Migration;

use app\MigrationDatabaseBackup;
use app\MigrationWebException;
use app\MigrationWebRunner;
use PHPUnit\Framework\TestCase;

final class MigrationWebSafetyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $environment = [];

    protected function setUp(): void
    {
        foreach (['MIGRATION_WEB_ENABLED', 'MIGRATION_WEB_SECRET', 'MIGRATION_WEB_BACKUP_DIR', 'MIGRATION_WEB_MYSQLDUMP', 'MIGRATION_WEB_MYSQL', 'HRD_DEMO_FIXTURES_ENABLED', 'ENV', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
            $this->environment[$key] = $_ENV[$key] ?? getenv($key) ?: null;
        }
        $_ENV['MIGRATION_WEB_ENABLED'] = 'false';
        $_ENV['MIGRATION_WEB_SECRET'] = '';
        $_ENV['ENV'] = 'testing';
        $_ENV['DB_NAME'] = 'test_db';
        $_ENV['DB_USER'] = 'root';
        $_ENV['DB_PASS'] = '';
    }

    protected function tearDown(): void
    {
        foreach ($this->environment as $key => $value) {
            if ($value === null) {
                unset($_ENV[$key]);
                putenv($key);
            } else {
                $_ENV[$key] = $value;
                putenv($key . '=' . (string) $value);
            }
        }
    }

    public function testDisabledRunnerDoesNotExposeMigrationStatus(): void
    {
        $runner = new MigrationWebRunner(dirname(__DIR__, 2));
        self::assertFalse($runner->status()['enabled']);
    }

    public function testBackupRejectsWebRootDirectory(): void
    {
        $_ENV['MIGRATION_WEB_BACKUP_DIR'] = dirname(__DIR__, 2);
        $backup = new MigrationDatabaseBackup(dirname(__DIR__, 2));

        self::assertFalse($backup->preflight()['ready']);
    }

    public function testDownloadRejectsPathTraversal(): void
    {
        $_ENV['MIGRATION_WEB_BACKUP_DIR'] = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-migration-test';
        $backup = new MigrationDatabaseBackup(dirname(__DIR__, 2));

        $this->expectException(MigrationWebException::class);
        $backup->downloadPath('../database.sql');
    }

    public function testBackupPreflightWritesCopyableDiagnosticLog(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-migration-diagnostic-' . bin2hex(random_bytes(4));
        $_ENV['MIGRATION_WEB_BACKUP_DIR'] = $directory;
        $_ENV['MIGRATION_WEB_MYSQLDUMP'] = $directory . DIRECTORY_SEPARATOR . 'missing-mysqldump';
        $_ENV['MIGRATION_WEB_MYSQL'] = $directory . DIRECTORY_SEPARATOR . 'missing-mysql';

        try {
            $backup = new MigrationDatabaseBackup(dirname(__DIR__, 2));
            $result = $backup->preflight();
            $diagnostic = $result['diagnostic'] ?? null;

            self::assertFalse($result['ready']);
            self::assertIsArray($diagnostic);
            self::assertTrue($diagnostic['logged']);
            self::assertStringContainsString('KJPPT Migration Web Diagnostic', $diagnostic['copy_text']);
            self::assertStringContainsString('secret/password: not included', $diagnostic['copy_text']);
            self::assertFileExists($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostics.jsonl');
            self::assertFileExists($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostic-latest.json');
            self::assertSame($diagnostic['diagnostic_id'], $backup->latestDiagnostic()['diagnostic_id']);
        } finally {
            @unlink($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostics.jsonl');
            @unlink($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostic-latest.json');
            @rmdir($directory);
        }
    }

    public function testMigrationFailureWritesCopyableDiagnosticLog(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-migration-failure-' . bin2hex(random_bytes(4));
        $_ENV['MIGRATION_WEB_BACKUP_DIR'] = $directory;

        try {
            $backup = new MigrationDatabaseBackup(dirname(__DIR__, 2));
            $diagnostic = $backup->recordFailure(
                'migration.migrate',
                new \PDOException("SQLSTATE[42S02]: Table 'demo_missing' doesn't exist; password=should-not-leak"),
                0,
                ['operation_id' => 'migration-test', 'backup_id' => 'backup-test']
            );

            self::assertTrue($diagnostic['logged']);
            self::assertSame('migration.migrate', $diagnostic['stage']);
            self::assertStringContainsString('demo_missing', $diagnostic['copy_text']);
            self::assertStringNotContainsString('should-not-leak', $diagnostic['copy_text']);
            self::assertFileExists($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostics.jsonl');
            self::assertFileExists($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostic-latest.json');
        } finally {
            @unlink($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostics.jsonl');
            @unlink($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostic-latest.json');
            @rmdir($directory);
        }
    }

    public function testLatestDiagnosticAdvancesWithoutDeletingHistory(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-migration-latest-' . bin2hex(random_bytes(4));
        $_ENV['MIGRATION_WEB_BACKUP_DIR'] = $directory;

        try {
            $backup = new MigrationDatabaseBackup(dirname(__DIR__, 2));
            $first = $backup->recordFailure('migration.first', new \RuntimeException('first failure'));
            $second = $backup->recordFailure('migration.second', new \RuntimeException('second failure'));
            $lines = file($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostics.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            self::assertCount(2, $lines ?: []);
            self::assertNotSame($first['diagnostic_id'], $second['diagnostic_id']);
            self::assertSame($second['diagnostic_id'], $backup->latestDiagnostic()['diagnostic_id']);
        } finally {
            @unlink($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostics.jsonl');
            @unlink($directory . DIRECTORY_SEPARATOR . 'migration-web-diagnostic-latest.json');
            @rmdir($directory);
        }
    }

    public function testLeaveMigrationEscapesMariaDbPortionIdentifier(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 2) . '/db/migrations/20260810061000_hr_leave.php');
        $fixture = file_get_contents(dirname(__DIR__, 2) . '/db/migrations/20260813010000_hr_demo_fixtures.php');

        self::assertIsString($migration);
        self::assertIsString($fixture);
        self::assertStringContainsString('`portion` VARCHAR(20)', $migration);
        self::assertStringContainsString('UNIQUE KEY uq_hr_leave_day (request_id, leave_date, `portion`)', $migration);
        self::assertStringContainsString('`request_id`,`leave_date`,`portion`,`minutes`', $fixture);
    }

    public function testDemoFixtureMigrationRequiresExplicitOptIn(): void
    {
        $path = dirname(__DIR__, 2) . '/db/migrations/20260813010000_hr_demo_fixtures.php';
        $source = file_get_contents($path);
        self::assertIsString($source);
        self::assertStringContainsString('if (!$this->demoFixturesEnabled())', $source);
        self::assertStringContainsString('HRD_DEMO_FIXTURES_ENABLED', $source);
        self::assertStringContainsString('private function seedDemoAccounts()', $source);
        self::assertStringContainsString('noAnggota', $source);
        self::assertStringContainsString('random_bytes(32)', $source);

        require_once $path;
        $reflection = new \ReflectionClass('HrDemoFixtures');
        $migration = $reflection->newInstanceWithoutConstructor();
        $policy = $reflection->getMethod('demoFixturesEnabled');
        $policy->setAccessible(true);

        $_ENV['ENV'] = 'production';
        unset($_ENV['HRD_DEMO_FIXTURES_ENABLED']);
        self::assertFalse($policy->invoke($migration));

        $_ENV['ENV'] = 'development';
        self::assertFalse($policy->invoke($migration));

        $_ENV['HRD_DEMO_FIXTURES_ENABLED'] = 'true';
        self::assertTrue($policy->invoke($migration));

        $_ENV['HRD_DEMO_FIXTURES_ENABLED'] = 'false';
        self::assertFalse($policy->invoke($migration));
    }
}

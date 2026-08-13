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
        foreach (['MIGRATION_WEB_ENABLED', 'MIGRATION_WEB_SECRET', 'MIGRATION_WEB_BACKUP_DIR', 'ENV', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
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
}

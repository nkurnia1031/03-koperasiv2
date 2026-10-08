<?php

declare(strict_types=1);

namespace Tests\HRD\Integration;

use app\HRD\Kernel\ModuleRegistry;
use ParagonIE\EasyDB\Factory;
use PDO;
use PHPUnit\Framework\TestCase;

final class PermissionManifestDatabaseTest extends TestCase
{
    public function testEveryManifestPermissionWasSeededByMigrations(): void
    {
        $databaseName = trim((string) getenv('KJPPT_TEST_DB_NAME'));
        if ($databaseName === '') {
            self::markTestSkipped('Set KJPPT_TEST_DB_NAME untuk menjalankan verifikasi permission pada database lokal.');
        }

        if (!preg_match('/^[A-Za-z0-9_]+$/', $databaseName)) {
            self::fail('KJPPT_TEST_DB_NAME hanya boleh berisi nama database yang aman.');
        }

        $host = trim((string) (getenv('KJPPT_TEST_DB_HOST') ?: 'localhost'));
        $user = (string) (getenv('KJPPT_TEST_DB_USER') ?: 'root');
        $password = (string) (getenv('KJPPT_TEST_DB_PASS') ?: '');

        try {
            $db = Factory::fromArray([
                'mysql:host=' . $host . ';dbname=' . $databaseName, $user, $password,
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database integrasi tidak tersedia: ' . $exception->getMessage());
        }

        $declared = [];
        foreach ((new ModuleRegistry())->all() as $module) {
            array_push($declared, ...$module['permissions']);
        }
        sort($declared);
        $seeded = array_map(
            static fn (object $row): string => (string) $row->code,
            $db->run("SELECT code FROM hr_permissions WHERE is_active = 1 ORDER BY code") ?: []
        );

        self::assertSame([], array_values(array_diff($declared, $seeded)), 'Ada permission manifest yang belum disediakan migration.');
    }
}

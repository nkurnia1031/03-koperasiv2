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
        try {
            $db = Factory::fromArray([
                'mysql:host=localhost;dbname=testing_db', 'root', '',
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database testing_db tidak tersedia: ' . $exception->getMessage());
        }

        $declared = [];
        foreach ((new ModuleRegistry())->all() as $module) {
            array_push($declared, ...$module['permissions']);
        }
        sort($declared);
        $seeded = array_map(
            static fn (object $row): string => (string) $row->code,
            $db->run("SELECT code FROM hr_permissions WHERE code LIKE 'hrd.%' ORDER BY code") ?: []
        );

        self::assertSame([], array_values(array_diff($declared, $seeded)), 'Ada permission manifest yang belum disediakan migration.');
    }
}

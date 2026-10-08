<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\AccessPermissionGate;
use ParagonIE\EasyDB\Factory;
use PDO;
use PHPUnit\Framework\TestCase;

final class UmrohPermissionDatabaseTest extends TestCase
{
    public function testMemberRoleUsesSelfServicePermissionsWithoutAdminUmrohPermissions(): void
    {
        try {
            $db = Factory::fromArray([
                'mysql:host=localhost;dbname=testing_db', 'root', '',
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database testing_db tidak tersedia: ' . $exception->getMessage());
        }

        $codes = array_map(
            static fn (object $row): string => (string) $row->code,
            $db->run(
                "SELECT p.code
                 FROM hr_role_permissions rp
                 JOIN hr_roles r ON r.id = rp.role_id
                 JOIN hr_permissions p ON p.id = rp.permission_id
                 WHERE r.code = 'cooperative_member' AND p.code LIKE 'coop.umroh.%'
                 ORDER BY p.code"
            ) ?: []
        );

        self::assertContains('coop.umroh.view', $codes);
        self::assertContains('coop.umroh.member.view', $codes);
        self::assertContains('coop.umroh.member.manage', $codes);
        self::assertContains('coop.umroh.member.approve', $codes);
        self::assertContains('coop.umroh.brochure.view', $codes);
        self::assertNotContains('coop.umroh.manage', $codes);
        self::assertNotContains('coop.umroh.approve', $codes);
        self::assertNotContains('coop.umroh.export', $codes);
    }

    public function testMemberCannotHardDeleteUmrohPackageOrSchedule(): void
    {
        try {
            $db = Factory::fromArray([
                'mysql:host=localhost;dbname=testing_db', 'root', '',
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database testing_db tidak tersedia: ' . $exception->getMessage());
        }

        $memberId = $db->single(
            "SELECT ar.idAnggota
             FROM hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             WHERE r.code = 'cooperative_member'
               AND ar.effective_until IS NULL
             ORDER BY ar.idAnggota
             LIMIT 1"
        );
        if (!$memberId) {
            self::markTestSkipped('Tidak ada assignment cooperative_member pada database testing.');
        }

        $gate = new AccessPermissionGate($db);
        self::assertTrue($gate->allows((int) $memberId, 'coop.umroh.member.manage'));
        self::assertFalse($gate->allows((int) $memberId, 'coop.umroh.package.hard_delete'));
        self::assertFalse($gate->allows((int) $memberId, 'coop.umroh.schedule.hard_delete'));
    }
}

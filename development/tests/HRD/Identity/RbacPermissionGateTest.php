<?php

declare(strict_types=1);

namespace Tests\HRD\Identity;

use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use PHPUnit\Framework\TestCase;

final class RbacPermissionGateTest extends TestCase
{
    public function testLegacyAdminZeroIsAllowedOnlyWhenDatabaseConfirmsAdmin(): void
    {
        $admin = new RbacPermissionGate(new LegacyPermissionConnection('Admin'));
        $member = new RbacPermissionGate(new LegacyPermissionConnection('Anggota'));

        self::assertTrue($admin->allows(0, 'hrd.workspace.access'));
        self::assertFalse($member->allows(0, 'hrd.workspace.access'));
    }
}

final class LegacyPermissionConnection
{
    public function __construct(private readonly string $level) {}

    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'FROM anggota')) {
            return $this->level === 'Admin' ? [(object) ['ok' => 1]] : [];
        }

        return [];
    }
}

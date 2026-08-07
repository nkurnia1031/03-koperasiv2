<?php

declare(strict_types=1);

namespace Tests\HRD\Identity;

use app\HRD\Kernel\ModuleRegistry;
use app\HRD\Modules\Identity\Services\LegacyLevelAdapter;
use PHPUnit\Framework\TestCase;

final class IdentityContractTest extends TestCase
{
    public function testLegacyLevelAdapterIsConservative(): void
    {
        $adapter = new LegacyLevelAdapter();
        self::assertSame('super_admin', $adapter->roleForLegacyLevel('Admin'));
        self::assertSame('manager', $adapter->roleForLegacyLevel('Management'));
        self::assertSame('manager', $adapter->roleForLegacyLevel('Manajemen'));
        self::assertNull($adapter->roleForLegacyLevel('Anggota'));
    }

    public function testIdentityManifestIsDiscoverableAndOwnsItsRoutes(): void
    {
        $modules = (new ModuleRegistry(dirname(__DIR__, 3) . '/app/HRD/Modules'))->all();
        $identity = collect($modules)->firstWhere('name', 'identity');
        self::assertNotNull($identity);
        self::assertArrayHasKey('HRD-Identity-Employees', $identity['routes']);
        self::assertContains('hrd.role.manage', $identity['permissions']);
    }
}

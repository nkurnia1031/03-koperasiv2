<?php

declare(strict_types=1);

namespace Tests\HRD\MasterData;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class MasterDataContractTest extends TestCase
{
    public function testMasterDataManifestIsDiscoverable(): void
    {
        $modules = (new ModuleRegistry(dirname(__DIR__, 3) . '/app/HRD/Modules'))->all();
        $module = collect($modules)->firstWhere('name', 'master-data');
        self::assertNotNull($module);
        self::assertContains('hrd.assignment.manage', $module['permissions']);
        self::assertArrayHasKey('HRD-MasterData-Assignment', $module['routes']);
        self::assertArrayHasKey('HRD-Organisasi', $module['routes']);
        self::assertArrayHasKey('HRD-Organisasi-Restore', $module['routes']);
        self::assertSame('HRD-Organisasi', $module['navigation'][0]['route']);
    }
}

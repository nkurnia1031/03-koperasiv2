<?php

declare(strict_types=1);

namespace Tests\DemoReadiness;

use app\DemoReadinessCatalog;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;

final class DemoReadinessCatalogTest extends TestCase
{
    public function testOperationalRolesReceiveGapSummary(): void
    {
        $summary = DemoReadinessCatalog::summary(new DemoReadinessPermissionGate([
            'coop.demo.readiness.view' => true,
        ]), 42);

        self::assertGreaterThan(0, $summary['total_gap']);
        self::assertNotEmpty($summary['items']);
        self::assertContains('partial', array_column($summary['items'], 'status'));
    }

    public function testRegularEmployeeDoesNotReceiveInternalGapDetails(): void
    {
        self::assertSame([], DemoReadinessCatalog::forAudience(new DemoReadinessPermissionGate([]), 42));
    }

    public function testHrdOperationalRoleUsesItsWorkspacePermission(): void
    {
        $summary = DemoReadinessCatalog::summary(new DemoReadinessPermissionGate([
            'hrd.demo.readiness.view' => true,
        ]), 42);

        self::assertNotEmpty($summary['items']);
    }

    public function testPublicCopyIsActionableForDemoUsers(): void
    {
        $items = DemoReadinessCatalog::forAudience(new DemoReadinessPermissionGate([
            'coop.demo.readiness.view' => true,
        ]), 42);
        $publicCopy = implode(' ', array_map(static fn (array $item): string => implode(' ', [
            (string) $item['public_ready'],
            (string) $item['public_gap'],
            (string) $item['public_recommendation'],
        ]), $items));

        self::assertStringNotContainsString('partial', strtolower($publicCopy));
        self::assertStringNotContainsString('retention', strtolower($publicCopy));
        self::assertStringNotContainsString('fixture', strtolower($publicCopy));
        self::assertStringContainsString('Anda dapat', $publicCopy);
    }

    public function testReadinessPanelLivesOnMigrationWebOnlyAndRemovesLegacyDemoBannerWording(): void
    {
        $root = dirname(__DIR__, 3);
        $coopDashboard = (string) file_get_contents($root . '/views/Pages/Dashboard/Index.blade.php');
        $hrdDashboard = (string) file_get_contents($root . '/views/Pages/HRD/Workspace/Dashboard.blade.php');
        $migrationWeb = (string) file_get_contents($root . '/views/Pages/Migration/Web.blade.php');

        self::assertStringNotContainsString('Komponen.DemoReadiness', $coopDashboard);
        self::assertStringNotContainsString('Komponen.DemoReadiness', $hrdDashboard);
        self::assertStringContainsString("@include('Komponen.DemoReadiness')", $migrationWeb);

        $cacheDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'demo-readiness-' . bin2hex(random_bytes(4));
        mkdir($cacheDir, 0777, true);
        try {
            $blade = new \eftec\bladeone\BladeOne($root . DIRECTORY_SEPARATOR . 'views', $cacheDir, \eftec\bladeone\BladeOne::MODE_DEBUG);
            $summary = DemoReadinessCatalog::summary(new DemoReadinessPermissionGate(['hrd.demo.readiness.view' => true]), 1);
            $rendered = $blade->run('Komponen.DemoReadiness', ['demoReadiness' => $summary]);

            self::assertStringNotContainsString('Demo masih dalam tahap penyempurnaan', $rendered);
            self::assertStringContainsString('Status kesiapan modul (catatan rilis)', $rendered);
            self::assertStringContainsString('Release Gate #54', $rendered);
            self::assertStringContainsString('Diperbarui ' . $summary['updated_at'], $rendered);

            $emptyRendered = trim($blade->run('Komponen.DemoReadiness', ['demoReadiness' => DemoReadinessCatalog::emptySummary()]));
            self::assertSame('', $emptyRendered);
        } finally {
            foreach (scandir($cacheDir) ?: [] as $file) {
                if ($file !== '.' && $file !== '..') {
                    @unlink($cacheDir . DIRECTORY_SEPARATOR . $file);
                }
            }
            @rmdir($cacheDir);
        }
    }
}

final class DemoReadinessPermissionGate implements PermissionGate
{
    /** @param array<string, bool> $permissions */
    public function __construct(private readonly array $permissions)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        return $this->permissions[$permission] ?? false;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}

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

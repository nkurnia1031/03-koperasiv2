<?php

declare(strict_types=1);

namespace Tests\DemoReadiness;

use app\DemoReadinessCatalog;
use PHPUnit\Framework\TestCase;

final class DemoReadinessCatalogTest extends TestCase
{
    public function testOperationalRolesReceiveGapSummary(): void
    {
        $summary = DemoReadinessCatalog::summary('Admin');

        self::assertGreaterThan(0, $summary['total_gap']);
        self::assertNotEmpty($summary['items']);
        self::assertContains('partial', array_column($summary['items'], 'status'));
    }

    public function testRegularEmployeeDoesNotReceiveInternalGapDetails(): void
    {
        self::assertSame([], DemoReadinessCatalog::forAudience('Karyawan'));
    }

    public function testPublicCopyIsActionableForDemoUsers(): void
    {
        $items = DemoReadinessCatalog::forAudience('Admin');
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

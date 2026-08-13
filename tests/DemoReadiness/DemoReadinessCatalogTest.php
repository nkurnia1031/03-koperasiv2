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
}

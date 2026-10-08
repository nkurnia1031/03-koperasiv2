<?php

declare(strict_types=1);

namespace Tests\HRD\Reporting;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class ReportingContractTest extends TestCase
{
    public function testReportingManifestSeparatesHtmlAndJsonRoutes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $reporting = current(array_filter($modules, static fn(array $module): bool => $module['name'] === 'reporting'));
        self::assertIsArray($reporting);
        self::assertSame('html', $reporting['routes']['HRD-Reporting']['response']);
        self::assertSame('json', $reporting['routes']['HRD-Reporting-Attendance-Api']['response']);
        self::assertSame('file', $reporting['routes']['HRD-Reporting-Attendance-XLSX']['response']);
        self::assertSame('hrd.report.export', $reporting['routes']['HRD-Reporting-Attendance-XLSX']['permission']);
        self::assertSame('hrd.dashboard.view', $reporting['navigation'][0]['permission']);
    }
}

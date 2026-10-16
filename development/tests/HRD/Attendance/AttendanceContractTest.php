<?php

declare(strict_types=1);

namespace Tests\HRD\Attendance;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class AttendanceContractTest extends TestCase
{
    public function testAttendanceManifestPublishesHtmlAndMutationRoutes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $attendance = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'attendance'));

        self::assertIsArray($attendance);
        self::assertSame('html', $attendance['routes']['HRD-Absensi']['response']);
        self::assertSame('hrd.attendance.view', $attendance['routes']['HRD-Absensi-Management']['permission']);
        self::assertSame(['POST'], $attendance['routes']['HRD-Absensi-Management-Invalidate']['methods']);
        self::assertSame(['POST'], $attendance['routes']['HRD-Absensi-Management-Location']['methods']);
        self::assertSame('file', $attendance['routes']['HRD-Absensi-Management-Photo']['response']);
        self::assertSame(['POST'], $attendance['routes']['HRD-Absensi-CheckIn']['methods']);
        $managementNavigation = current(array_filter($attendance['navigation'], static fn (array $item): bool => $item['route'] === 'HRD-Absensi-Management'));
        $employeeNavigation = current(array_filter($attendance['navigation'], static fn (array $item): bool => $item['route'] === 'HRD-Absensi'));
        self::assertSame('hrd.attendance.view', $managementNavigation['permission']);
        self::assertSame('employee', $employeeNavigation['audience']);
        self::assertSame('hrd.attendance.self', $employeeNavigation['permission']);
    }

    public function testManagementViewDecisionUsesTheCentralGateForZeroIdSuperAdmin(): void
    {
        $source = file_get_contents(dirname(__DIR__, 4) . '/app/HRD/Modules/Attendance/Controllers/AttendanceController.php');
        self::assertIsString($source);
        self::assertStringContainsString('->allows($actorId, \'hrd.attendance.view\')', $source);
        self::assertStringNotContainsString('$actorId > 0 &&', $source);
    }
}

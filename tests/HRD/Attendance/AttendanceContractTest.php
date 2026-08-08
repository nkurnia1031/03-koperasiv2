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
        self::assertSame(['POST'], $attendance['routes']['HRD-Absensi-CheckIn']['methods']);
        self::assertSame('hrd.attendance.self', $attendance['navigation'][0]['permission']);
    }
}

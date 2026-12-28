<?php

declare(strict_types=1);

namespace Tests\HRD\Leave;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class LeaveContractTest extends TestCase
{
    public function testLeaveManifestPublishesHtmlAndMutationRoutes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $leave = current(array_filter($modules, static fn(array $module): bool => $module['name'] === 'leave'));
        self::assertIsArray($leave);
        self::assertSame('html', $leave['routes']['HRD-Leave']['response']);
        self::assertSame(['POST'], $leave['routes']['HRD-Leave-Submit']['methods']);
        self::assertSame(['POST'], $leave['routes']['HRD-Leave-Update']['methods']);
        self::assertSame(['GET'], $leave['routes']['HRD-Leave-Preview-Api']['methods']);
        self::assertSame(['GET'], $leave['routes']['HRD-Leave-Employee-Summary']['methods']);
        self::assertSame('json', $leave['routes']['HRD-Leave-Employee-Summary']['response']);
        self::assertSame('hrd.leave.manage', $leave['routes']['HRD-Leave-Employee-Summary']['permission']);
        self::assertSame(['GET'], $leave['routes']['HRD-Leave-Types-Api']['methods']);
        self::assertSame('hrd.leave.type.manage', $leave['routes']['HRD-Leave-Types-Api']['permission']);
        self::assertSame(['POST'], $leave['routes']['HRD-Leave-Type-Save']['methods']);
        self::assertSame('hrd.leave.type.manage', $leave['routes']['HRD-Leave-Type-Save']['permission']);
        self::assertSame(['POST'], $leave['routes']['HRD-Leave-Type-Toggle']['methods']);
        self::assertSame('hrd.leave.type.manage', $leave['routes']['HRD-Leave-Type-Toggle']['permission']);
        self::assertSame('json', $leave['routes']['HRD-Permission-Submit']['response']);
        self::assertSame('hrd.permission.self', $leave['routes']['HRD-Permission-Submit']['permission']);
        self::assertSame(['POST'], $leave['routes']['HRD-Permission-Update']['methods']);
        self::assertSame('hrd.leave.self', $leave['navigation'][0]['permission']);
    }
}

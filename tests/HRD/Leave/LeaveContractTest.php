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
        self::assertSame('hrd.leave.self', $leave['navigation'][0]['permission']);
    }
}

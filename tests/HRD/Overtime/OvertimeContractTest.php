<?php

declare(strict_types=1);

namespace Tests\HRD\Overtime;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class OvertimeContractTest extends TestCase
{
    public function testOvertimeManifestPublishesSelfServiceRoutes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $module = current(array_filter($modules, static fn(array $item): bool => $item['name'] === 'overtime'));
        self::assertIsArray($module);
        self::assertSame('html', $module['routes']['HRD-Overtime']['response']);
        self::assertSame(['POST'], $module['routes']['HRD-Overtime-Submit']['methods']);
        self::assertSame(['POST'], $module['routes']['HRD-Overtime-Order']['methods']);
        self::assertSame('hrd.overtime.rule.manage', $module['routes']['HRD-Overtime-Limit']['permission']);
        self::assertSame('hrd.overtime.self', $module['navigation'][0]['permission']);
    }
}

<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class PayrollContractTest extends TestCase
{
    public function testPayrollManifestPublishesGuardedFinalizationRoute(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn(array $module): bool => $module['name'] === 'payroll'));
        self::assertIsArray($payroll);
        self::assertSame('html', $payroll['routes']['HRD-Payroll']['response']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Calculate']['methods']);
        self::assertSame('hrd.payroll.recalculate', $payroll['routes']['HRD-Payroll-Recalculate']['permission']);
        self::assertSame('hrd.payroll.zero.confirm', $payroll['routes']['HRD-Payroll-Zero-Confirm']['permission']);
        self::assertSame('html', $payroll['routes']['HRD-Payroll-Calendar']['response']);
        self::assertSame('json', $payroll['routes']['HRD-Payroll-Calendar-Api']['response']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Calendar-Override']['methods']);
        self::assertSame('hrd.payroll.finalize', $payroll['routes']['HRD-Payroll-Finalize']['permission']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Finalize']['methods']);
    }

    public function testRevisionRoutesArePublishedInTheRuntimePermissionCatalog(): void
    {
        $catalog = require dirname(__DIR__, 4) . '/app/Access/route-permission-matrix.php';
        $routes = array_column($catalog['routes'], null, 'route');

        self::assertSame('hrd.payroll.recalculate', $routes['HRD-Payroll-Recalculate']['permission']);
        self::assertSame('hrd.payroll.zero.confirm', $routes['HRD-Payroll-Zero-Confirm']['permission']);
        self::assertSame($catalog['summary']['total'], count($catalog['routes']));
    }
}

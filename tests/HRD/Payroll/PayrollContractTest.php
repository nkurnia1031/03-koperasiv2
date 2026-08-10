<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class PayrollContractTest extends TestCase
{
    public function testPayrollManifestOnlyPublishesDraftPreparationRoutes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn(array $module): bool => $module['name'] === 'payroll'));
        self::assertIsArray($payroll);
        self::assertSame('html', $payroll['routes']['HRD-Payroll']['response']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Calculate']['methods']);
        self::assertArrayNotHasKey('HRD-Payroll-Finalize', $payroll['routes']);
    }
}

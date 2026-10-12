<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceContext;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceProvider;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceRegistry;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceResult;
use PHPUnit\Framework\TestCase;

final class PayrollQuantitySourceRegistryTest extends TestCase
{
    public function testAllowlistedProviderReturnsAuditableQuantityContract(): void
    {
        $registry = new PayrollQuantitySourceRegistry([new RegistryTestQuantityProvider()]);
        $result = $registry->resolve('validated_attendance_days', new PayrollQuantitySourceContext(
            employeeId: 21,
            periodStart: '2026-09-01',
            periodEnd: '2026-09-30',
            cutoff: '2026-09-30 23:59:59'
        ))->toArray();

        self::assertSame('valid', $result['status']);
        self::assertSame('day', $result['unit']);
        self::assertSame(19.0, $result['quantity']);
        self::assertSame(['start' => '2026-09-01', 'end' => '2026-09-30'], $result['source_period']);
        self::assertSame([501, 502], $result['source_ids']);
        self::assertSame('2026-09-30 23:59:59', $result['cutoff']);
        self::assertSame('2026-09-30 20:00:00', $result['validated_at']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $result['source_hash']);
        self::assertSame('validated_attendance_days', $result['source_metadata']['source_code']);
        self::assertSame(21, $result['source_metadata']['employee_id']);
    }

    public function testSourceHashIsBoundToEmployeeSoZeroConfirmationCannotBeReplayedAcrossEmployees(): void
    {
        $registry = new PayrollQuantitySourceRegistry([new RegistryTestQuantityProvider()]);
        $first = $registry->resolve('validated_attendance_days', new PayrollQuantitySourceContext(21, '2026-09-01', '2026-09-30', '2026-09-30'))->toArray();
        $second = $registry->resolve('validated_attendance_days', new PayrollQuantitySourceContext(22, '2026-09-01', '2026-09-30', '2026-09-30'))->toArray();

        self::assertNotSame($first['source_hash'], $second['source_hash']);
    }

    public function testUnregisteredSourceIsUnavailableInsteadOfGuessingQuantity(): void
    {
        $registry = new PayrollQuantitySourceRegistry([new RegistryTestQuantityProvider()]);
        $result = $registry->resolve('unknown_external_metric', new PayrollQuantitySourceContext(
            employeeId: 21,
            periodStart: '2026-09-01',
            periodEnd: '2026-09-30',
            cutoff: '2026-09-30 23:59:59'
        ))->toArray();

        self::assertSame('unavailable', $result['status']);
        self::assertNull($result['quantity']);
        self::assertSame('source_not_allowlisted', $result['reason']);
    }
}

final class RegistryTestQuantityProvider implements PayrollQuantitySourceProvider
{
    public function code(): string
    {
        return 'validated_attendance_days';
    }

    public function resolve(PayrollQuantitySourceContext $context): PayrollQuantitySourceResult
    {
        return PayrollQuantitySourceResult::valid(
            unit: 'day',
            quantity: 19,
            sourcePeriod: ['start' => $context->periodStart, 'end' => $context->periodEnd],
            sourceIds: [501, 502],
            cutoff: $context->cutoff,
            validatedAt: '2026-09-30 20:00:00'
        );
    }
}

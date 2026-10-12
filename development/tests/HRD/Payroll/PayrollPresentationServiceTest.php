<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\PayrollPresentationService;
use PHPUnit\Framework\TestCase;

final class PayrollPresentationServiceTest extends TestCase
{
    public function testZeroConfirmationActionUsesTheIncompleteSnapshotAndShowsPersistedConfirmation(): void
    {
        $connection = new PayrollPresentationFakeConnection();
        $service = new PayrollPresentationService(new PayrollRepository($connection));

        $presentation = $service->calculationRunsForPeriod(12);
        $action = $presentation['latest_employees'][8]['zero_confirmation_actions'][0];

        self::assertSame(4, $action['revision']);
        self::assertSame('attendance_allowance', $action['component_code']);
        self::assertSame('validated_attendance_days', $action['source_code']);
        self::assertSame(str_repeat('a', 64), $action['source_hash']);
        self::assertTrue($action['confirmed']);
        self::assertSame(77, $action['confirmed_by']);
        self::assertSame('2026-10-12 11:30:00', $action['confirmed_at']);
    }
}

final class PayrollPresentationFakeConnection
{
    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [(object) ['active_calculation_run_id' => null]];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_runs')) {
            return [(object) [
                'id' => 23,
                'revision_no' => 4,
                'status' => 'incomplete',
                'operation' => 'initial',
                'requested_at' => '2026-10-12 10:00:00',
                'completed_at' => '2026-10-12 10:00:02',
                'source_hash' => str_repeat('b', 64),
                'blockers_payload' => '[]',
            ]];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_run_employees')) {
            return [(object) [
                'employee_id' => 8,
                'status' => 'incomplete',
                'gross' => 0,
                'deductions' => 0,
                'net' => 0,
                'employer_contributions' => 0,
                'captured_at' => '2026-10-12 10:00:02',
                'source_hash' => str_repeat('c', 64),
                'input_payload' => json_encode([
                    'compensation_items' => [[
                        'component_code' => 'attendance_allowance',
                        'component_name' => 'Tunjangan Kehadiran',
                        'quantity_source_code' => 'validated_attendance_days',
                    ]],
                    'quantity_sources' => [
                        'validated_attendance_days' => [
                            'status' => 'valid',
                            'quantity' => 0,
                            'unit' => 'day',
                            'source_period' => ['start' => '2026-10-01', 'end' => '2026-10-31'],
                            'source_hash' => str_repeat('a', 64),
                        ],
                    ],
                ], JSON_THROW_ON_ERROR),
                'details_payload' => '{}',
                'blockers_payload' => json_encode([[
                    'code' => 'zero_quantity_confirmation_required',
                    'component_code' => 'attendance_allowance',
                    'source_code' => 'validated_attendance_days',
                    'source_hash' => str_repeat('a', 64),
                ]], JSON_THROW_ON_ERROR),
            ]];
        }
        if (str_contains($sql, 'FROM hr_payroll_zero_confirmations')) {
            return [(object) [
                'component_code' => 'attendance_allowance',
                'source_code' => 'validated_attendance_days',
                'source_hash' => str_repeat('a', 64),
                'actor_id' => 77,
                'confirmed_at' => '2026-10-12 11:30:00',
            ]];
        }

        return [];
    }
}

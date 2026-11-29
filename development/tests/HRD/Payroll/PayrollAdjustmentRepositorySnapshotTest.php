<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use PHPUnit\Framework\TestCase;

final class PayrollAdjustmentRepositorySnapshotTest extends TestCase
{
    public function testSnapshottedInputRestoresQuantitySourcesForPayrollReview(): void
    {
        $quantitySources = [
            'paid_minutes' => [
                'unit' => 'minute',
                'quantity' => 1440,
                'source_ids' => [501, 502, 503],
                'source_metadata' => [
                    'paid_time' => [
                        'paid_minutes' => 1440,
                        'sources' => ['attendance' => 480, 'leave' => 480, 'permission' => 480],
                    ],
                ],
            ],
            'approved_overtime_hours_previous_month' => [
                'unit' => 'hour',
                'quantity' => 2,
                'source_ids' => [801],
            ],
        ];
        $repository = new PayrollAdjustmentRepository(new PayrollAdjustmentSnapshotConnection($quantitySources));

        $input = $repository->snapshottedInput(77);

        self::assertSame($quantitySources, $input['quantity_sources']);
    }
}

final class PayrollAdjustmentSnapshotConnection
{
    /** @param array<string, mixed> $quantitySources */
    public function __construct(private readonly array $quantitySources)
    {
    }

    /** @return list<object> */
    public function run(string $query, mixed ...$parameters): array
    {
        if (str_contains($query, 'SELECT active_calculation_run_id')) {
            return [(object) ['active_calculation_run_id' => 21]];
        }

        if (str_contains($query, 'SELECT source,payload FROM hr_payroll_input_snapshots')) {
            return [
                (object) [
                    'source' => 'employee_compensation',
                    'payload' => json_encode([
                        'items' => [],
                        'quantity_sources' => $this->quantitySources,
                        'attendance_minutes' => 480,
                        'paid_minutes' => 1440,
                        'paid_minutes_target' => 9600,
                    ], JSON_THROW_ON_ERROR),
                ],
            ];
        }

        if (str_contains($query, 'FROM hr_payroll_details')) {
            return [];
        }

        throw new \LogicException('Unexpected payroll snapshot repository query.');
    }
}

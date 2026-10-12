<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\EffectiveCompensationResolver;
use PHPUnit\Framework\TestCase;

final class EffectiveCompensationResolverTest extends TestCase
{
    public function testSelectsLatestVersionEffectiveInsidePayrollPeriodAndReportsEveryMissingRequiredComponent(): void
    {
        $resolved = (new EffectiveCompensationResolver())->resolve(
            (object) ['id' => 21],
            [
                $this->assignment(101, 'base_salary', '2026-01-01', '1000000.00'),
                $this->assignment(102, 'base_salary', '2026-09-15', '1200000.00', null, 11),
                $this->assignment(104, 'base_salary', '2026-09-15', '1300000.00', null, 12),
                $this->assignment(103, 'base_salary', '2026-10-01', '1500000.00'),
            ],
            '2026-09-01',
            '2026-09-30'
        );

        self::assertSame([104], array_column($resolved['items'], 'assignment_id'));
        self::assertSame(12, $resolved['items'][0]['component_version_id']);
        self::assertSame(['position_allowance', 'attendance_allowance', 'overtime_rate'], $resolved['missing_components']);
        self::assertFalse($resolved['is_complete']);
        self::assertTrue($resolved['missing_base_salary'] === false);
    }

    public function testRejectsAssignmentsOutsideThePayrollPeriod(): void
    {
        $resolved = (new EffectiveCompensationResolver())->resolve(
            (object) ['id' => 21],
            [
                $this->assignment(101, 'base_salary', '2026-01-01', '1000000.00', '2026-08-31'),
                $this->assignment(102, 'base_salary', '2026-10-01', '1500000.00'),
            ],
            '2026-09-01',
            '2026-09-30'
        );

        self::assertSame([], $resolved['items']);
        self::assertContains('base_salary', $resolved['missing_components']);
    }

    private function assignment(int $id, string $code, string $effectiveFrom, string $amount, ?string $effectiveUntil = null, ?int $componentVersionId = null): object
    {
        return (object) [
            'assignment_id' => $id,
            'component_id' => 1,
            'component_code' => $code,
            'component_name' => $code,
            'category' => $code,
            'type' => 'earning',
            'amount' => $amount,
            'effective_from' => $effectiveFrom,
            'effective_until' => $effectiveUntil,
            'treatment' => 'employee_earning',
            'is_fixed' => 1,
            'formula_type' => 'protected_base_salary',
            'component_version_id' => $componentVersionId,
        ];
    }
}

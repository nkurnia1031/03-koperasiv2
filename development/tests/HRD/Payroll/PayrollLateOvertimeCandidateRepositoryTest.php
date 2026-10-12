<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use PHPUnit\Framework\TestCase;

final class PayrollLateOvertimeCandidateRepositoryTest extends TestCase
{
    public function testCandidatesAreLatePreviousMonthSourcesAndKeepAllocationsForTheTargetPeriod(): void
    {
        $connection = new PayrollLateOvertimeCandidateFakeConnection();
        $repository = new PayrollRepository($connection);

        $rows = $repository->lateApprovedOvertimeCandidatesForPeriod((object) [
            'id' => 44,
            'start_date' => '2026-10-01',
            'attendance_cutoff' => '2026-10-03',
        ]);

        self::assertCount(1, $rows);
        self::assertSame(701, (int) $rows[0]->id);
        self::assertSame('EMP-008', $rows[0]->employee_number);
        self::assertSame(['2026-09-01', '2026-09-30', '2026-10-03 23:59:59', 44], $connection->parameters);
        self::assertStringContainsString("r.status='approved'", $connection->sql);
        self::assertStringContainsString('r.approved_at>?', $connection->sql);
        self::assertStringContainsString('(a.overtime_id IS NULL OR a.target_period_id=?)', $connection->sql);
        self::assertStringContainsString("e.employment_status='active'", $connection->sql);
    }
}

final class PayrollLateOvertimeCandidateFakeConnection
{
    public string $sql = '';
    public array $parameters = [];

    public function run(string $sql, mixed ...$parameters): array
    {
        $this->sql = $sql;
        $this->parameters = $parameters;

        return [(object) [
            'id' => 701,
            'employee_id' => 8,
            'employee_number' => 'EMP-008',
            'work_date' => '2026-09-18',
            'approved_at' => '2026-10-04 09:00:00',
            'eligible_minutes' => 90,
        ]];
    }
}

<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components\Assignment;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Payroll\Components\Assignment\Repositories\SalaryAssignmentRepository;
use app\HRD\Modules\Payroll\Components\Assignment\Services\SalaryAssignmentService;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class SalaryAssignmentServiceTest extends TestCase
{
    public function testLevelAssignmentCopiesTheEffectiveLevelAmount(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->component = (object) [
            'id' => 7,
            'code' => 'base_salary',
            'type' => 'earning',
            'category' => 'base_salary',
            'assignment_mode' => 'level',
            'default_amount' => '0.00',
            'active' => 1,
            'deleted_at' => null,
        ];
        $connection->level = (object) [
            'id' => 8,
            'component_id' => 7,
            'amount' => '1250000.50',
            'active' => 1,
            'deleted_at' => null,
        ];
        $service = $this->service($connection);

        $result = $service->save([
            'employee_id' => 21,
            'assignments' => [[
                'component_id' => 7,
                'level_id' => 8,
                'effective_from' => '2026-09-01',
            ]],
        ], 1);

        self::assertSame([501], $result['ids']);
        self::assertSame('1250000.50', $connection->inserts[0]['data']['amount']);
        self::assertSame(8, $connection->inserts[0]['data']['level_id']);
        self::assertSame('employee_earning', $connection->inserts[0]['data']['treatment']);
        self::assertSame('salary_compensation', $connection->inserts[1]['data']['aggregate_type']);
    }

    public function testSameIdempotencyKeyDoesNotCreateASecondAssignment(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->component = $this->employeeAmountComponent();
        $service = $this->service($connection);
        $input = [
            'employee_id' => 21,
            'idempotency_key' => 'demo-request-1',
            'assignments' => [[
                'component_id' => 9,
                'amount' => '50000',
                'treatment' => 'employee_deduction',
                'effective_from' => '2026-09-01',
            ]],
        ];

        $first = $service->save($input, 1);
        $insertCount = count($connection->inserts);
        $second = $service->save($input, 1);

        self::assertSame([501], $first['ids']);
        self::assertSame([501], $second['ids']);
        self::assertSame($insertCount, count($connection->inserts));
    }

    public function testAppendRejectsOverlappingAssignmentWithoutWriting(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->component = $this->employeeAmountComponent();
        $connection->overlaps = [(object) ['id' => 401, 'effective_from' => '2026-08-01', 'effective_until' => null, 'status' => 'active']];
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        try {
            $service->save([
                'employee_id' => 21,
                'assignments' => [[
                    'component_id' => 9,
                    'amount' => '50000',
                    'effective_from' => '2026-09-01',
                ]],
            ], 1);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    private function service(SalaryAssignmentFakeConnection $connection): SalaryAssignmentService
    {
        return new SalaryAssignmentService(
            $connection,
            new SalaryAssignmentRepository($connection),
            new SalaryComponentRepository($connection),
            new TransactionManager($connection)
        );
    }

    private function employeeAmountComponent(): object
    {
        return (object) [
            'id' => 9,
            'code' => 'bpjs',
            'type' => 'deduction',
            'category' => 'bpjs',
            'assignment_mode' => 'employee_amount',
            'default_amount' => '0.00',
            'active' => 1,
            'deleted_at' => null,
        ];
    }
}

final class SalaryAssignmentFakeConnection
{
    /** @var list<array<string,mixed>> */
    public array $inserts = [];
    public ?object $component = null;
    public ?object $level = null;
    /** @var list<object> */
    public array $overlaps = [];
    public ?object $idempotent = null;
    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_employees e')) {
            return [(object) ['id' => 21, 'idAnggota' => 1, 'employee_number' => 'EMP-21', 'employment_status' => 'active', 'join_date' => '2026-01-01', 'nama' => 'Demo', 'email' => 'demo@example.test', 'nomorPekerja' => 'EMP-21', 'noAnggota' => null]];
        }
        if (str_contains($sql, 'FROM hr_salary_components WHERE id = ?')) {
            return $this->component ? [$this->component] : [];
        }
        if (str_contains($sql, 'FROM hr_salary_component_levels WHERE id = ?')) {
            return $this->level ? [$this->level] : [];
        }
        if (str_contains($sql, 'idempotency_key')) {
            return $this->idempotent ? [$this->idempotent] : [];
        }
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [];
        }
        if (str_contains($sql, 'FROM hr_employee_compensations')) {
            if (str_contains($sql, 'effective_from <= ?')) {
                return $this->overlaps;
            }
            return [];
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
        if ($table === 'hr_employee_compensations') {
            $this->idempotent = (object) array_merge($data, ['id' => 501]);
        }
    }

    public function update(string $table, array $data, array $where): void
    {
    }

    public function lastInsertId(): int
    {
        return 501;
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
    }

    public function commit(): void
    {
        $this->transaction = false;
    }

    public function rollBack(): void
    {
        $this->transaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }
}

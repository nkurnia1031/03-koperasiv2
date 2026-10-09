<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Modules\Payroll\Components\Services\SalaryComponentService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class SalaryComponentServiceTest extends TestCase
{
    public function testLevelComponentIsSavedWithLevelModeAndAudit(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $id = $service->saveComponent([
            'code' => 'position_allowance_test',
            'name' => 'Tunjangan Jabatan Test',
            'category' => 'position_allowance',
            'taxable' => '1',
        ], 1);

        self::assertSame(101, $id);
        self::assertSame('level', $connection->inserts[0]['data']['assignment_mode']);
        self::assertSame('earning', $connection->inserts[0]['data']['type']);
        self::assertSame('hr_audit_logs', $connection->inserts[1]['table']);
    }

    public function testDuplicateComponentCodeIsRejectedBeforeWrite(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->duplicateComponent = (object) ['id' => 7, 'code' => 'bpjs'];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrConflictException::class);
        $service->saveComponent(['code' => 'bpjs', 'name' => 'BPJS', 'category' => 'bpjs'], 1);
    }

    public function testDeductionCanBeMarkedForGrossUpAndIsAudited(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $service->saveComponent([
            'code' => 'bpjs_test',
            'name' => 'BPJS Test',
            'category' => 'bpjs',
            'include_in_gross_up' => '1',
        ], 1);

        self::assertSame('deduction', $connection->inserts[0]['data']['type']);
        self::assertSame(1, $connection->inserts[0]['data']['include_in_gross_up']);
        self::assertStringContainsString('"include_in_gross_up":1', $connection->inserts[1]['data']['after_payload']);
    }

    public function testGrossUpCannotBeEnabledForAnEarningComponent(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrValidationException::class);
        $service->saveComponent([
            'code' => 'meal_allowance_test',
            'name' => 'Tunjangan Makan Test',
            'category' => 'other',
            'type' => 'earning',
            'include_in_gross_up' => '1',
        ], 1);
    }

    public function testLevelIsSavedWithExactDecimalAndSeparateAuditAggregate(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->component = (object) ['id' => 7, 'category' => 'base_salary', 'deleted_at' => null];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $id = $service->saveLevel([
            'component_id' => 7,
            'level_code' => 'level-1',
            'level_name' => 'Level 1',
            'amount' => '1250000.5',
            'effective_from' => '2026-01-01',
        ], 1);

        self::assertSame(101, $id);
        self::assertSame('1250000.50', $connection->inserts[0]['data']['amount']);
        self::assertSame('salary_component_level', $connection->inserts[1]['data']['aggregate_type']);
    }
}

final class SalaryComponentFakeConnection
{
    /** @var list<array<string,mixed>> */
    public array $inserts = [];
    public ?object $duplicateComponent = null;
    public ?object $component = null;
    public ?object $level = null;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_salary_components WHERE id = ?')) {
            return $this->component ? [$this->component] : [];
        }
        if (str_contains($sql, 'FROM hr_salary_component_levels WHERE id = ?')) {
            return $this->level ? [$this->level] : [];
        }
        if (str_contains($sql, 'WHERE code = ?')) {
            return $this->duplicateComponent ? [$this->duplicateComponent] : [];
        }
        if (str_contains($sql, 'WHERE id = ?')) {
            return [];
        }
        if (str_contains($sql, 'hr_employee_compensations')) {
            return [(object) ['compensations' => 0, 'payroll_details' => 0]];
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
    }

    public function update(string $table, array $data, array $where): void
    {
    }

    public function lastInsertId(): int
    {
        return 101;
    }

    public function beginTransaction(): void
    {
    }

    public function commit(): void
    {
    }

    public function inTransaction(): bool
    {
        return false;
    }
}

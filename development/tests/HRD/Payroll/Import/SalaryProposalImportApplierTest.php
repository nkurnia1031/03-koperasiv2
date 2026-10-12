<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Import;

use app\HRD\Modules\Payroll\Import\SalaryProposalImportApplier;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class SalaryProposalImportApplierTest extends TestCase
{
    public function testExistingAccountMergeChangesEducationWithoutChangingNameOrNopek(): void
    {
        $migration = new SalaryProposalImportMigrationFake([]);
        $method = new ReflectionMethod(SalaryProposalImportApplier::class, 'updateExistingAccountEducation');
        $method->setAccessible(true);
        $method->invoke(new SalaryProposalImportApplier(), $migration, 101, 'Diploma UAT');

        self::assertCount(1, $migration->executions);
        self::assertStringContainsString('UPDATE anggota SET pendidikan=', $migration->executions[0]['sql']);
        self::assertStringNotContainsString('nomorPekerja', $migration->executions[0]['sql']);
        self::assertStringNotContainsString('nama=', $migration->executions[0]['sql']);
        self::assertSame('Diploma UAT', $migration->executions[0]['params'][0]);
        self::assertSame(101, $migration->executions[0]['params'][2]);
    }

    public function testTripDefaultsUseWorkbookUnitPricesAndPreserveActiveState(): void
    {
        $migration = new SalaryProposalImportMigrationFake([
            'trip_default_ids' => [
                'initial-transport' => 1,
                'initial-daily_allowance' => 2,
                'initial-laundry' => 3,
                'initial-hotel_employee' => 4,
                'initial-air_economy' => 5,
                'initial-rail_executive' => 6,
                'proposal-2026-grab-airport-hotel' => 7,
            ],
        ]);
        $tariffs = [
            'transport' => 275000.0,
            'daily_allowance' => 110000.0,
            'laundry' => 30000.0,
            'hotel_employee' => 700000.0,
            'air_economy' => null,
            'rail_executive' => null,
            'grab_airport_hotel' => null,
        ];

        $method = new ReflectionMethod(SalaryProposalImportApplier::class, 'upsertTripDefaults');
        $method->setAccessible(true);
        $method->invoke(new SalaryProposalImportApplier(), $migration, $tariffs);

        self::assertCount(7, $migration->executions);
        self::assertSame([275000.0, 110000.0, 30000.0, 700000.0], array_slice(array_map(
            static fn (array $execution): mixed => $execution['params'][3],
            $migration->executions
        ), 0, 4));
        foreach ($migration->executions as $execution) {
            self::assertStringNotContainsString('active=', $execution['sql']);
        }
    }

    public function testSalaryCatalogUpsertKeepsAnInactiveWorkbookDefaultInactive(): void
    {
        $migration = new SalaryProposalImportMigrationFake([
            'salary_components' => [
                'base_salary' => (object) ['id' => 10, 'active' => 0, 'deleted_at' => null],
                'position_allowance' => (object) ['id' => 11, 'active' => 1, 'deleted_at' => null],
                'attendance_allowance' => (object) ['id' => 12, 'active' => 1, 'deleted_at' => null],
                'overtime_rate' => (object) ['id' => 13, 'active' => 1, 'deleted_at' => null],
            ],
        ]);

        $method = new ReflectionMethod(SalaryProposalImportApplier::class, 'upsertSalaryComponents');
        $method->setAccessible(true);
        $ids = $method->invoke(new SalaryProposalImportApplier(), $migration);

        self::assertSame([
            'base_salary' => 10,
            'position_allowance' => 11,
            'attendance_allowance' => 12,
            'overtime_rate' => 13,
        ], $ids);
        self::assertCount(4, $migration->executions);
        self::assertSame(0, $migration->executions[0]['params'][7]);
        self::assertStringContainsString('active=?', $migration->executions[0]['sql']);
    }

    public function testOnlyTheFourWorkbookSalaryComponentsAreMarkedAsProtectedDefaults(): void
    {
        $migration = new SalaryProposalImportMigrationFake([]);
        $method = new ReflectionMethod(SalaryProposalImportApplier::class, 'markBuiltInComponents');
        $method->setAccessible(true);
        $method->invoke(new SalaryProposalImportApplier(), $migration);

        self::assertCount(1, $migration->executions);
        $sql = $migration->executions[0]['sql'];
        foreach (['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'] as $code) {
            self::assertStringContainsString($code, $sql);
        }
        foreach (['bpjs', 'jamsostek', 'regular_income_gross_up'] as $code) {
            self::assertStringNotContainsString($code, $sql);
        }
    }

    public function testPositionImportFillsUntilTheFirstFutureAssignmentWithoutOverwritingIt(): void
    {
        $migration = new SalaryProposalImportMigrationFake([
            'position_assignments' => [(object) [
                'id' => 1,
                'employee_id' => 101,
                'position_id' => 301,
                'effective_from' => '2026-03-01',
                'effective_until' => null,
                'status' => 'active',
            ]],
            'schedule' => (object) ['id' => 401],
        ]);

        $method = new ReflectionMethod(SalaryProposalImportApplier::class, 'mergePositionAssignment');
        $method->setAccessible(true);
        $method->invoke(new SalaryProposalImportApplier(), $migration, 101, 302);

        self::assertCount(1, $migration->executions);
        self::assertSame([
            101,
            302,
            401,
            '2026-01-01',
            '2026-02-28',
        ], $migration->executions[0]['params']);
        self::assertStringContainsString('effective_until', $migration->executions[0]['sql']);
    }

    public function testSalaryImportFillsUntilTheFirstFutureAssignmentWithoutOverwritingIt(): void
    {
        $migration = new SalaryProposalImportMigrationFake([
            'salary_assignments' => [(object) [
                'id' => 2,
                'employee_id' => 101,
                'component_id' => 501,
                'effective_from' => '2026-03-01',
                'effective_until' => null,
                'status' => 'active',
            ]],
        ]);

        $method = new ReflectionMethod(SalaryProposalImportApplier::class, 'upsertCompensation');
        $method->setAccessible(true);
        $method->invoke(new SalaryProposalImportApplier(), $migration, 101, 501, null, 1000000);

        self::assertCount(1, $migration->executions);
        $insert = $migration->executions[0];
        self::assertStringContainsString('INSERT INTO `hr_employee_compensations`', $insert['sql']);
        preg_match('/\(([^)]+)\) VALUES/', $insert['sql'], $matches);
        $columns = array_map(static fn (string $column): string => trim($column, " `\t\n\r\0\x0B"), explode(',', $matches[1] ?? ''));
        $values = array_combine($columns, $insert['params']);

        self::assertSame('2026-01-01', $values['effective_from']);
        self::assertSame('2026-02-28', $values['effective_until']);
    }
}

final class SalaryProposalImportMigrationFake
{
    /** @var list<array{sql:string,params:list<mixed>}> */
    public array $executions = [];

    public function __construct(private readonly array $fixture)
    {
    }

    public function query(string $sql, array $params = []): SalaryProposalImportMigrationResultFake
    {
        if (str_contains($sql, 'FROM hr_salary_components WHERE code=?')) {
            $component = $this->fixture['salary_components'][$params[0] ?? ''] ?? null;
            return new SalaryProposalImportMigrationResultFake([], $component);
        }
        if (str_contains($sql, 'FROM hr_business_trip_expense_defaults') && str_contains($sql, 'WHERE seed_key=?')) {
            $id = $this->fixture['trip_default_ids'][$params[0] ?? ''] ?? null;
            return new SalaryProposalImportMigrationResultFake([], $id === null ? null : (object) ['id' => $id]);
        }
        if (str_contains($sql, 'FROM hr_employee_assignments')) {
            return new SalaryProposalImportMigrationResultFake($this->fixture['position_assignments'] ?? []);
        }
        if (str_contains($sql, 'FROM hr_employee_compensations')) {
            return new SalaryProposalImportMigrationResultFake($this->fixture['salary_assignments'] ?? []);
        }
        if (str_contains($sql, 'FROM hr_work_schedules')) {
            return new SalaryProposalImportMigrationResultFake([], $this->fixture['schedule'] ?? null);
        }

        throw new \RuntimeException('Unexpected migration query in test.');
    }

    public function execute(string $sql, array $params = []): void
    {
        $this->executions[] = ['sql' => $sql, 'params' => array_values($params)];
    }
}

final class SalaryProposalImportMigrationResultFake
{
    public function __construct(private readonly array $rows, private readonly object|null $row = null)
    {
    }

    public function fetchAll(int $mode = \PDO::FETCH_DEFAULT): array
    {
        return $this->rows;
    }

    public function fetch(int $mode = \PDO::FETCH_DEFAULT): object|false
    {
        return $this->row ?? false;
    }
}

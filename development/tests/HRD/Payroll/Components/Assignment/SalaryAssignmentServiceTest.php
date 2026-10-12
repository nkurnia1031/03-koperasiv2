<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components\Assignment;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Assignment\Repositories\SalaryAssignmentRepository;
use app\HRD\Modules\Payroll\Components\Assignment\Services\SalaryAssignmentService;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class SalaryAssignmentServiceTest extends TestCase
{
    public function testLevelAssignmentIsProposedWithoutWritingLiveCompensation(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->component = (object) [
            'id' => 7,
            'code' => 'custom_salary',
            'type' => 'earning',
            'category' => 'other',
            'assignment_mode' => 'level',
            'formula_type' => 'fixed_monthly',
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

        self::assertSame(501, $result['proposal_id']);
        self::assertSame('draft', $result['status']);
        self::assertSame('hr_salary_component_changes', $connection->inserts[0]['table']);
        self::assertSame('assignment_batch', $connection->inserts[0]['data']['proposal_type']);
        self::assertSame('hr_audit_logs', $connection->inserts[1]['table']);
        self::assertSame('hr.payroll.component_change.proposed', $connection->inserts[1]['data']['event_name']);
        $proposal = json_decode($connection->inserts[0]['data']['payload'], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('1250000.50', $proposal['assignments'][0]['amount']);
        self::assertSame(8, $proposal['assignments'][0]['level_id']);
        self::assertSame('employee_earning', $proposal['assignments'][0]['treatment']);
        $versionLookup = array_search(true, array_map(
            static fn (string $sql): bool => str_contains($sql, "proposal_type='catalog_version'"),
            $connection->queries
        ), true);
        self::assertNotFalse($versionLookup);
        self::assertSame([7, '2026-09-01'], $connection->parameters[$versionLookup]);
        self::assertSame([], array_filter($connection->inserts, static fn (array $insert): bool => $insert['table'] === 'hr_employee_compensations'));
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

        self::assertSame(501, $first['proposal_id']);
        self::assertSame(501, $second['proposal_id']);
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

    public function testAssignmentCannotOverrideTheCatalogFormula(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->component = $this->employeeAmountComponent();
        $service = $this->service($connection);

        $this->expectException(HrValidationException::class);
        try {
            $service->save([
                'employee_id' => 21,
                'assignments' => [[
                    'component_id' => 9,
                    'amount' => '50000',
                    'formula_key' => 'arbitrary_formula',
                    'effective_from' => '2026-09-01',
                ]],
            ], 1);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testBatchRejectsOverlappingAssignmentsForTheSameComponent(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->component = $this->employeeAmountComponent();
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        try {
            $service->save([
                'employee_id' => 21,
                'assignments' => [
                    ['component_id' => 9, 'amount' => '50000', 'effective_from' => '2026-09-01', 'effective_until' => '2026-09-30'],
                    ['component_id' => 9, 'amount' => '55000', 'effective_from' => '2026-09-15'],
                ],
            ], 1);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testOverviewGroupsEffectiveAssignmentsAndIncludesEmployeesWithoutComponents(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->overviewEmployees = [
            (object) ['id' => 21, 'nama' => 'Ayu UAT', 'employee_number' => 'EMP-21', 'nomorPekerja' => 'WK-21'],
            (object) ['id' => 22, 'nama' => 'Bima UAT', 'employee_number' => 'EMP-22', 'nomorPekerja' => 'WK-22'],
        ];
        $connection->overviewTotal = 2;
        $connection->overviewAssignments = [
            $this->overviewAssignment(21, 'base_salary', 'Gaji pokok', 'earning', 'employee_earning', 0, '1200000', '2020-01-01', null, 'Staff 1'),
            $this->overviewAssignment(21, 'loan', 'Angsuran', 'deduction', 'employee_deduction', 0, '25000', '2020-01-01'),
            $this->overviewAssignment(21, 'bpjs_employee', 'BPJS Karyawan', 'deduction', 'employee_deduction', 1, '50000', '2020-01-01'),
            $this->overviewAssignment(21, 'bpjs_company', 'BPJS Perusahaan', 'deduction', 'employer_contribution', 1, '75000', '2020-01-01'),
            $this->overviewAssignment(21, 'expired', 'Komponen lama', 'earning', 'employee_earning', 0, '90000', '2020-01-01', '2020-01-31'),
            $this->overviewAssignment(21, 'future', 'Komponen mendatang', 'earning', 'employee_earning', 0, '95000', '2099-01-01'),
        ];

        $overview = $this->service($connection)->overview(['q' => '', 'limit' => 25, 'offset' => 0]);

        self::assertSame(2, $overview['total']);
        self::assertCount(2, $overview['items']);
        self::assertCount(1, $overview['items'][0]['groups']['income']);
        self::assertSame('Staff 1', $overview['items'][0]['groups']['income'][0]->level_name);
        self::assertCount(1, $overview['items'][0]['groups']['deductions']);
        self::assertSame('loan', $overview['items'][0]['groups']['deductions'][0]->component_code);
        self::assertCount(1, $overview['items'][0]['groups']['gross_up']);
        self::assertSame('bpjs_employee', $overview['items'][0]['groups']['gross_up'][0]->component_code);
        self::assertCount(1, $overview['items'][0]['groups']['contributions']);
        self::assertSame('bpjs_company', $overview['items'][0]['groups']['contributions'][0]->component_code);
        self::assertSame([], $overview['items'][1]['groups']['income']);
        self::assertSame([], $overview['items'][1]['groups']['deductions']);
        self::assertSame([], $overview['items'][1]['groups']['gross_up']);
        self::assertSame([], $overview['items'][1]['groups']['contributions']);

        $assignmentSql = implode("\n", array_filter($connection->queries, static fn (string $query): bool => str_contains($query, 'FROM hr_employee_compensations ec') && str_contains($query, ' IN (')));
        self::assertStringContainsString('ec.status = ?', $assignmentSql);
        self::assertStringContainsString('ec.effective_from <= ?', $assignmentSql);
        self::assertStringContainsString('COALESCE(ec.effective_until, ?) >= ?', $assignmentSql);
    }

    public function testOverviewUsesTwentyFiveRowsAndAppliesSearchAndOffset(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->overviewEmployees = [
            (object) ['id' => 46, 'nama' => 'Karyawan 26 UAT', 'employee_number' => 'EMP-26', 'nomorPekerja' => 'WK-26'],
        ];
        $connection->overviewTotal = 26;

        $overview = $this->service($connection)->overview([
            'q' => 'UAT',
            'limit' => 25,
            'offset' => 25,
        ]);

        self::assertSame(26, $overview['total']);
        self::assertSame(25, $overview['limit']);
        self::assertSame(25, $overview['offset']);
        self::assertSame('UAT', $overview['q']);
        self::assertCount(1, $overview['items']);
        self::assertSame(46, $overview['items'][0]['id']);
        self::assertStringContainsString('LIMIT 25 OFFSET 25', $connection->queries[0]);
        self::assertSame('UAT', $connection->parameters[0][1]);
        self::assertSame('%UAT%', $connection->parameters[0][2]);
    }

    public function testOverviewRejectsPageSizeAboveTwentyFive(): void
    {
        $connection = new SalaryAssignmentFakeConnection();

        try {
            $this->service($connection)->overview(['limit' => 26, 'offset' => 0]);
            self::fail('Page size above 25 must be rejected.');
        } catch (HrValidationException $exception) {
            self::assertSame('Parameter halaman tidak valid.', $exception->getMessage());
        }

        self::assertSame([], $connection->queries);
    }

    public function testOverviewReturnsEmptyPageWithoutFetchingAssignments(): void
    {
        $connection = new SalaryAssignmentFakeConnection();
        $connection->overviewTotal = 0;

        $overview = $this->service($connection)->overview([
            'q' => 'NO-MATCH',
            'limit' => 25,
            'offset' => 25,
        ]);

        self::assertSame([], $overview['items']);
        self::assertSame(0, $overview['total']);
        self::assertSame('NO-MATCH', $overview['q']);
        self::assertSame(25, $overview['offset']);
        self::assertSame([], array_filter(
            $connection->queries,
            static fn (string $query): bool => str_contains($query, 'FROM hr_employee_compensations ec') && str_contains($query, ' IN (')
        ));
    }

    private function overviewAssignment(
        int $employeeId,
        string $code,
        string $name,
        string $type,
        string $treatment,
        int $grossUp,
        string $amount,
        string $from,
        ?string $until = null,
        ?string $levelName = null
    ): object {
        return (object) [
            'id' => 1,
            'employee_id' => $employeeId,
            'component_code' => $code,
            'component_name' => $name,
            'category' => $code === 'base_salary' ? 'base_salary' : 'other',
            'type' => $type,
            'treatment' => $treatment,
            'include_in_gross_up' => $grossUp,
            'amount' => $amount,
            'effective_from' => $from,
            'effective_until' => $until,
            'status' => 'active',
            'level_name' => $levelName,
        ];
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
            'formula_type' => 'fixed_monthly',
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
    /** @var list<object> */
    public array $overviewEmployees = [];
    /** @var list<object> */
    public array $overviewAssignments = [];
    public int $overviewTotal = 0;
    /** @var list<string> */
    public array $queries = [];
    /** @var list<list<mixed>> */
    public array $parameters = [];
    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        $this->queries[] = $sql;
        $this->parameters[] = $params;
        if (str_contains($sql, 'COUNT(*) total') && str_contains($sql, 'FROM hr_employees e')) {
            return [(object) ['total' => $this->overviewTotal]];
        }
        if (str_contains($sql, 'FROM hr_employees e') && str_contains($sql, ' OFFSET ')) {
            return $this->overviewEmployees;
        }
        if (str_contains($sql, 'FROM hr_employee_compensations ec') && str_contains($sql, ' IN (')) {
            $ids = array_map('intval', array_slice($params, 0, max(0, count($params) - 4)));
            $asOf = (string) ($params[count($ids) + 1] ?? date('Y-m-d'));
            return array_values(array_filter($this->overviewAssignments, static function (object $assignment) use ($ids, $asOf): bool {
                return in_array((int) $assignment->employee_id, $ids, true)
                    && (string) $assignment->status === 'active'
                    && (string) $assignment->effective_from <= $asOf
                    && ($assignment->effective_until === null || (string) $assignment->effective_until >= $asOf);
            }));
        }
        if (str_contains($sql, 'FROM hr_employees e')) {
            return [(object) ['id' => 21, 'idAnggota' => 1, 'employee_number' => 'EMP-21', 'employment_status' => 'active', 'join_date' => '2026-01-01', 'nama' => 'Demo', 'email' => 'demo@example.test', 'nomorPekerja' => 'EMP-21', 'noAnggota' => null]];
        }
        if (str_contains($sql, 'FROM hr_salary_components c WHERE c.id = ?') || str_contains($sql, 'FROM hr_salary_components WHERE id = ?')) {
            return $this->component ? [$this->component] : [];
        }
        if (str_contains($sql, "proposal_type='catalog_version'")) {
            $payload = array_merge(get_object_vars($this->component ?? (object) []), ['active' => 1]);
            return [(object) ['id' => 31, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR)]];
        }
        if (str_contains($sql, 'FROM hr_salary_component_levels WHERE id = ?')) {
            return $this->level ? [$this->level] : [];
        }
        if (str_contains($sql, 'hr_salary_component_changes') && str_contains($sql, 'idempotency_key')) {
            return $this->idempotent ? [$this->idempotent] : [];
        }
        if (str_contains($sql, 'FROM hr_salary_component_changes WHERE component_code=')) {
            return [];
        }
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [];
        }
        if (str_contains($sql, 'FROM hr_employee_compensations')) {
            if (str_contains($sql, 'effective_from <= ?') || str_contains($sql, 'effective_from<=?')) {
                return $this->overlaps;
            }
            return [];
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
        if ($table === 'hr_salary_component_changes') {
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

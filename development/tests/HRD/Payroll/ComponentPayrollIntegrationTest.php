<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\EffectiveCompensationResolver;
use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class ComponentPayrollIntegrationTest extends TestCase
{
    public function testAssignmentComponentsUseTheRightPayrollBuckets(): void
    {
        $employee = (object) [
            'id' => 21,
            'ptkp_status' => '0',
        ];
        $resolved = (new EffectiveCompensationResolver())->resolve($employee, $this->assignments(), '2026-09-01');
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => $resolved['items'],
            'assigned_contribution_categories' => $resolved['assigned_contribution_categories'],
            'shortage_base' => $resolved['shortage_base'],
        ], [
            'bpjs' => [
                'enabled' => true,
                'health_employee_rate' => 1,
                'jht_employee_rate' => 2,
                'jp_employee_rate' => 1,
            ],
        ]);

        self::assertSame(2100000.0, $result['gross']);
        self::assertSame(100000.0, $result['deductions']);
        self::assertSame(2000000.0, $result['net']);
        self::assertSame(50000.0, $result['employer_contributions']);
        self::assertSame(100000.0, $result['gross_up']);
        self::assertSame(4, count(array_filter($result['details'], static fn (array $detail): bool => $detail['source'] === 'salary_compensation')));
        self::assertSame(0, count(array_filter($result['details'], static fn (array $detail): bool => $detail['source'] === 'legacy_compensation')));
        self::assertSame(1, count(array_filter($result['details'], static fn (array $detail): bool => ($detail['metadata']['classification'] ?? '') === 'employer_contribution')));
    }

    public function testPayrollServiceSnapshotsAssignmentsAndKeepsRecalculationIdempotent(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments());
        $repository = new PayrollRepository($connection);
        $service = new PayrollService($connection, $repository, new TransactionManager($connection));

        self::assertSame(1, $service->calculate(4));
        $firstHash = $connection->payroll['input_hash'];
        self::assertSame(1, $service->calculate(4));

        self::assertSame($firstHash, $connection->payroll['input_hash']);
        self::assertCount(5, $connection->details);
        self::assertCount(4, $connection->snapshots);
        self::assertSame(5, count(array_filter($connection->details, static fn (array $detail): bool => $detail['source_type'] === 'salary_compensation' || $detail['source_type'] === 'payroll_gross_up')));
        self::assertSame(0, count(array_filter($connection->details, static fn (array $detail): bool => $detail['source_type'] === 'legacy_compensation')));
        self::assertSame(1, $connection->details[0]['component_id']);
        self::assertSame(101, $connection->details[0]['source_id']);
        self::assertSame(2100000.0, (float) $connection->payroll['gross']);
        self::assertSame(2000000.0, (float) $connection->payroll['net']);
        self::assertSame('payroll_gross_up', $connection->details[count($connection->details) - 1]['source_type']);

        $payload = json_decode((string) $connection->snapshots[0]['payload'], true);
        self::assertSame('2026-09-01', $payload['as_of_date']);
        self::assertSame(4, count($payload['items']));
        self::assertSame('100000.00', $payload['items'][1]['amount']);
        self::assertSame(1, $payload['items'][1]['include_in_gross_up']);
    }

    public function testCustomOtherAssignmentDoesNotSilentlyDropLegacyAllowances(): void
    {
        $employee = (object) ['ptkp_status' => '0'];
        $customOther = (object) [
            'assignment_id' => 105,
            'component_id' => 5,
            'amount' => '100000.00',
            'treatment' => 'employee_earning',
            'effective_from' => '2026-01-01',
            'effective_until' => null,
            'component_code' => 'meal_allowance',
            'component_name' => 'Tunjangan Makan',
            'category' => 'other',
            'type' => 'earning',
            'taxable' => 1,
            'is_fixed' => 0,
        ];
        $resolved = (new EffectiveCompensationResolver())->resolve($employee, [$customOther], '2026-09-01');
        $codes = array_column($resolved['items'], 'component_code');

        self::assertContains('meal_allowance', $codes);
        self::assertNotContains('fixed_allowance', $codes);
        self::assertNotContains('other_allowance', $codes);
        self::assertSame('0.00', $resolved['shortage_base']);
        self::assertTrue($resolved['missing_base_salary']);
    }

    public function testPolicyContributionIsAppliedPerCategoryWhenOnlyBpjsIsAssigned(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                ['component_id' => 1, 'component_code' => 'base_salary', 'component_name' => 'Gaji Pokok', 'category' => 'base_salary', 'type' => 'earning', 'amount' => '1000000', 'treatment' => 'employee_earning'],
                ['component_id' => 2, 'component_code' => 'bpjs', 'component_name' => 'BPJS', 'category' => 'bpjs', 'type' => 'deduction', 'amount' => '100000', 'treatment' => 'employee_deduction'],
            ],
            'assigned_contribution_categories' => ['bpjs' => true, 'jamsostek' => false],
        ], [
            'bpjs' => ['enabled' => true, 'health_employee_rate' => 1, 'jht_employee_rate' => 2, 'jp_employee_rate' => 1],
        ]);

        self::assertSame(130000.0, $result['deductions']);
        self::assertSame(30000.0, $result['gross_up']);
        self::assertNotContains('bpjs_health_employee_rate', array_column($result['details'], 'source'));
        self::assertContains('bpjs_jht_employee_rate', array_column($result['details'], 'source'));
        self::assertContains('bpjs_jp_employee_rate', array_column($result['details'], 'source'));
    }

    public function testResolverBlocksWhenNoBaseAssignmentIsEffective(): void
    {
        $employee = (object) ['ptkp_status' => '0'];
        $resolved = (new EffectiveCompensationResolver())->resolve($employee, [], '2026-09-01');
        $result = (new PayrollCalculator())->calculate(['compensation_items' => $resolved['items']], []);

        self::assertSame(0.0, $result['gross']);
        self::assertTrue($resolved['missing_base_salary']);
        self::assertArrayNotHasKey('legacy_fallback', $resolved['snapshot']);
    }

    /** @return list<object> */
    private function assignments(): array
    {
        return [
            (object) [
                'assignment_id' => 101,
                'employee_id' => 21,
                'component_id' => 1,
                'level_id' => 11,
                'amount' => '1500000.00',
                'treatment' => 'employee_earning',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'base_salary',
                'component_name' => 'Gaji Pokok',
                'category' => 'base_salary',
                'type' => 'earning',
                'taxable' => 1,
                'is_fixed' => 1,
                'level_code' => 'L1',
                'level_name' => 'Level 1',
            ],
            (object) [
                'assignment_id' => 102,
                'employee_id' => 21,
                'component_id' => 2,
                'level_id' => null,
                'amount' => '100000.00',
                'treatment' => 'employee_deduction',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'bpjs',
                'component_name' => 'BPJS',
                'category' => 'bpjs',
                'type' => 'deduction',
                'taxable' => 0,
                'include_in_gross_up' => 1,
                'is_fixed' => 0,
                'level_code' => null,
                'level_name' => null,
            ],
            (object) [
                'assignment_id' => 103,
                'employee_id' => 21,
                'component_id' => 3,
                'level_id' => null,
                'amount' => '50000.00',
                'treatment' => 'employer_contribution',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'jamsostek',
                'component_name' => 'Jamsostek',
                'category' => 'jamsostek',
                'type' => 'deduction',
                'taxable' => 0,
                'include_in_gross_up' => 1,
                'is_fixed' => 0,
                'level_code' => null,
                'level_name' => null,
            ],
            (object) [
                'assignment_id' => 104,
                'employee_id' => 21,
                'component_id' => 4,
                'level_id' => 14,
                'amount' => '500000.00',
                'treatment' => 'employee_earning',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'position_allowance',
                'component_name' => 'Tunjangan Jabatan',
                'category' => 'position_allowance',
                'type' => 'earning',
                'taxable' => 1,
                'is_fixed' => 1,
                'level_code' => 'J1',
                'level_name' => 'Jabatan 1',
            ],
        ];
    }
}

final class ComponentPayrollFakeConnection
{
    /** @var list<object> */
    private array $assignments;
    /** @var array<string,mixed> */
    public array $payroll = [];
    /** @var list<array<string,mixed>> */
    public array $details = [];
    /** @var list<array<string,mixed>> */
    public array $snapshots = [];
    private bool $transaction = false;
    private int $lastId = 800;

    /** @param list<object> $assignments */
    public function __construct(array $assignments)
    {
        $this->assignments = $assignments;
    }

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'SELECT * FROM hr_payroll_periods')) {
            return [(object) ['id' => 4, 'policy_id' => 7, 'status' => 'draft', 'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'attendance_cutoff' => '2026-09-30', 'payment_date' => '2026-10-25', 'version' => 1]];
        }
        if (str_contains($sql, 'SELECT config FROM hr_payroll_policies')) {
            return [(object) ['config' => json_encode(['bpjs' => ['enabled' => true, 'health_employee_rate' => 1, 'jht_employee_rate' => 2, 'jp_employee_rate' => 1]])]];
        }
        if (str_contains($sql, 'SELECT id,idAnggota,employee_number,ptkp_status')) {
            return [(object) ['id' => 21, 'idAnggota' => 1, 'employee_number' => 'EMP-21', 'ptkp_status' => '0']];
        }
        if (str_contains($sql, 'FROM hr_employee_compensations ec')) {
            return $this->assignments;
        }
        if (str_contains($sql, 'FROM hr_attendances')) {
            $rows = [];
            for ($day = new \DateTimeImmutable('2026-09-01'); $day <= new \DateTimeImmutable('2026-09-30'); $day = $day->modify('+1 day')) {
                if ((int) $day->format('N') <= 5) {
                    $rows[] = (object) ['work_date' => $day->format('Y-m-d'), 'minutes' => 480];
                }
            }
            return $rows;
        }
        if (str_contains($sql, 'COALESCE(SUM(effective_work_minutes)')) {
            return [(object) ['minutes' => 0]];
        }
        if (str_contains($sql, 'SELECT * FROM hr_payrolls WHERE')) {
            return $this->payroll === [] ? [] : [(object) $this->payroll];
        }
        return [];
    }

    public function insert(string $table, array $data): void
    {
        $id = ++$this->lastId;
        if ($table === 'hr_payrolls') {
            $this->payroll = array_merge($data, ['id' => $id]);
        }
        if ($table === 'hr_payroll_details') {
            $this->details[] = $data;
        }
        if ($table === 'hr_payroll_input_snapshots') {
            $this->snapshots[] = $data;
        }
    }

    public function update(string $table, array $data, array $where): void
    {
        if ($table === 'hr_payrolls' && $this->payroll !== []) {
            $this->payroll = array_merge($this->payroll, $data);
        }
    }

    public function delete(string $table, array $where): void
    {
        if ($table === 'hr_payroll_details') {
            $this->details = [];
        }
        if ($table === 'hr_payroll_input_snapshots') {
            $this->snapshots = [];
        }
    }

    public function lastInsertId(): int
    {
        return $this->lastId;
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

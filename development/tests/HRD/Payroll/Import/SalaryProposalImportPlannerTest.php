<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Import;

use app\HRD\Modules\Payroll\Import\SalaryProposalImportPlanner;
use PHPUnit\Framework\TestCase;

final class SalaryProposalImportPlannerTest extends TestCase
{
    public function testExistingEmployeeIsMatchedAndExistingHrisNumberIsPreserved(): void
    {
        $planner = new SalaryProposalImportPlanner();
        $rows = [$this->row(6, 'UAT Person One', 'NP-001')];
        $plan = $planner->preflight($rows, $this->fetcher([
            'accounts' => [(object) ['idAnggota' => 31, 'nama' => '  UAT   PERSON ONE ', 'nomorPekerja' => 'NP-OLD', 'level' => 'Karyawan']],
            'employees' => [(object) ['id' => 44, 'idAnggota' => 31, 'employee_number' => 'HRIS-EXISTING', 'employment_status' => 'active', 'deleted_at' => null]],
        ]));

        self::assertSame([], $plan['conflicts']);
        self::assertSame(31, $plan['items'][0]['account_id']);
        self::assertSame(44, $plan['items'][0]['employee_id']);
        self::assertSame('HRIS-EXISTING', $plan['items'][0]['employee_number']);
        self::assertSame(1, $plan['summary']['matched_count']);
    }

    public function testNewEmployeeUsesPendingAccountPlanAndHrisNumberFromNopek(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(7, 'UAT Person Two', 'NP-002')],
            $this->fetcher()
        );

        self::assertSame([], $plan['conflicts']);
        self::assertNull($plan['items'][0]['account_id']);
        self::assertTrue($plan['items'][0]['new_account']);
        self::assertTrue($plan['items'][0]['new_employee_profile']);
        self::assertSame('HRIS-NP-002', $plan['items'][0]['employee_number']);
        self::assertSame(1, $plan['summary']['new_count']);
    }

    public function testDuplicateSourceNopekStopsBeforeDatabaseReads(): void
    {
        $readCount = 0;
        $fetch = static function (string $sql, array $params) use (&$readCount): array {
            $readCount++;
            return [];
        };

        $plan = (new SalaryProposalImportPlanner())->preflight([
            $this->row(6, 'UAT Duplicate', 'NP-003'),
            $this->row(7, 'uat   duplicate', 'NP-003'),
        ], $fetch);

        self::assertSame(0, $readCount);
        self::assertSame([['code' => 'duplicate_source_worker_number', 'rows' => [6, 7]]], $plan['conflicts']);
    }

    public function testNopekMatchTakesPriorityOverAnotherAccountMatchedByName(): void
    {
        $rows = [$this->row(8, 'UAT Person Three', 'NP-004')];
        $plan = (new SalaryProposalImportPlanner())->preflight($rows, $this->fetcher([
            'accounts' => [
                (object) ['idAnggota' => 1, 'nama' => 'UAT Person Three', 'nomorPekerja' => 'NP-OLD-A', 'level' => 'Karyawan'],
                (object) ['idAnggota' => 3, 'nama' => 'Nopek Owner Different Name', 'nomorPekerja' => 'np-004', 'level' => 'Karyawan'],
            ],
            'employees' => [
                (object) ['id' => 11, 'idAnggota' => 1, 'employee_number' => 'HRIS-11', 'employment_status' => 'active', 'deleted_at' => null],
                (object) ['id' => 33, 'idAnggota' => 3, 'employee_number' => 'HRIS-33', 'employment_status' => 'active', 'deleted_at' => null],
            ],
        ]));

        self::assertSame([], $plan['conflicts']);
        self::assertSame(3, $plan['items'][0]['account_id']);
        self::assertSame(33, $plan['items'][0]['employee_id']);
        self::assertSame('worker_number', $plan['items'][0]['match_method']);
        self::assertSame(['worker_number_name_mismatch'], $plan['items'][0]['notices']);
        self::assertSame(1, $plan['summary']['worker_number_match_count']);
        self::assertSame(0, $plan['summary']['name_match_count']);
        self::assertSame(1, $plan['summary']['name_mismatch_count']);
        self::assertSame([8], $plan['summary']['name_mismatch_rows']);
    }

    public function testMatchingNopekOwnsTheAccountEvenWhenSourceNamesWouldSwapTheBatch(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight([
            $this->row(12, 'UAT Batch Person One', 'NP-BATCH-B'),
            $this->row(13, 'UAT Batch Person Two', 'NP-BATCH-A'),
        ], $this->fetcher([
            'accounts' => [
                (object) ['idAnggota' => 0, 'nama' => 'UAT Batch Person One', 'nomorPekerja' => 'NP-BATCH-A', 'level' => 'Karyawan'],
                (object) ['idAnggota' => 42, 'nama' => 'UAT Batch Person Two', 'nomorPekerja' => 'NP-BATCH-B', 'level' => 'Karyawan'],
            ],
            'employees' => [
                (object) ['id' => 51, 'idAnggota' => 0, 'employee_number' => 'HRIS-51', 'employment_status' => 'active', 'deleted_at' => null],
                (object) ['id' => 52, 'idAnggota' => 42, 'employee_number' => 'HRIS-52', 'employment_status' => 'active', 'deleted_at' => null],
            ],
        ]));

        self::assertSame([], $plan['conflicts']);
        self::assertSame([42, 0], array_column($plan['items'], 'account_id'));
        self::assertSame(['worker_number', 'worker_number'], array_column($plan['items'], 'match_method'));
    }

    public function testNopekOwnedByCooperativeMemberWithoutHrisProfileSkipsOnlyThatRow(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight([
            $this->row(14, 'Name Matches Existing Employee', 'NP-MEMBER'),
            $this->row(15, 'New UAT Employee', 'NP-NEW'),
        ], $this->fetcher([
                'accounts' => [
                    (object) ['idAnggota' => 43, 'nama' => 'Name Matches Existing Employee', 'nomorPekerja' => 'NP-OLD-43', 'level' => 'Karyawan'],
                    (object) ['idAnggota' => 44, 'nama' => 'Cooperative Member', 'nomorPekerja' => 'NP-MEMBER', 'level' => 'Anggota'],
                ],
                'employees' => [(object) ['id' => 53, 'idAnggota' => 43, 'employee_number' => 'HRIS-53', 'employment_status' => 'active', 'deleted_at' => null]],
            ])
        );

        self::assertSame([], $plan['conflicts']);
        self::assertSame([['code' => 'worker_number_owned_by_cooperative_member', 'rows' => [14]]], $plan['skipped']);
        self::assertSame([null], array_column($plan['items'], 'account_id'));
        self::assertSame([15], array_column($plan['items'], 'source_row'));
        self::assertSame(1, $plan['summary']['skipped_count']);
        self::assertSame([14], $plan['summary']['skipped_rows']);
    }

    public function testNameFallbackMatchesUniqueHrisEmployeeAndPreservesItsNopek(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(9, '  UAT   Name Match ', 'NP-SOURCE')],
            $this->fetcher([
                'accounts' => [(object) ['idAnggota' => 19, 'nama' => 'uat name match', 'nomorPekerja' => 'NP-EXISTING', 'level' => 'Karyawan']],
                'employees' => [(object) ['id' => 29, 'idAnggota' => 19, 'employee_number' => 'HRIS-29', 'employment_status' => 'active', 'deleted_at' => null]],
            ])
        );

        self::assertSame([], $plan['conflicts']);
        self::assertSame(19, $plan['items'][0]['account_id']);
        self::assertSame(29, $plan['items'][0]['employee_id']);
        self::assertSame('name', $plan['items'][0]['match_method']);
        self::assertSame(1, $plan['summary']['name_match_count']);
    }

    public function testNameFallbackAmbiguityAndMultipleRowsSelectingSameAccountAreFatal(): void
    {
        $ambiguous = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(9, 'UAT Ambiguous Name', 'NP-A')],
            $this->fetcher([
                'accounts' => [
                    (object) ['idAnggota' => 19, 'nama' => 'UAT Ambiguous Name', 'nomorPekerja' => 'NP-19', 'level' => 'Karyawan'],
                    (object) ['idAnggota' => 20, 'nama' => 'UAT Ambiguous Name', 'nomorPekerja' => 'NP-20', 'level' => 'Karyawan'],
                ],
                'employees' => [
                    (object) ['id' => 29, 'idAnggota' => 19, 'employee_number' => 'HRIS-29', 'employment_status' => 'active', 'deleted_at' => null],
                    (object) ['id' => 30, 'idAnggota' => 20, 'employee_number' => 'HRIS-30', 'employment_status' => 'active', 'deleted_at' => null],
                ],
            ])
        );
        self::assertSame([['code' => 'name_matches_multiple_accounts', 'rows' => [9]]], $ambiguous['conflicts']);

        $duplicateSelection = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(10, 'UAT Same Employee', 'NP-DIFF-A'), $this->row(11, 'uat same employee', 'NP-DIFF-B')],
            $this->fetcher([
                'accounts' => [(object) ['idAnggota' => 21, 'nama' => 'UAT Same Employee', 'nomorPekerja' => 'NP-21', 'level' => 'Karyawan']],
                'employees' => [(object) ['id' => 31, 'idAnggota' => 21, 'employee_number' => 'HRIS-31', 'employment_status' => 'active', 'deleted_at' => null]],
            ])
        );
        self::assertSame([['code' => 'account_selected_by_multiple_rows', 'rows' => [10, 11]]], $duplicateSelection['conflicts']);
    }

    public function testOnlyTheAffectedEmployeesPayrollLockBlocksImport(): void
    {
        $rows = [
            $this->row(6, 'UAT Person Four', 'NP-005'),
            $this->row(7, 'UAT Person Five', 'NP-006'),
        ];
        $plan = (new SalaryProposalImportPlanner())->preflight($rows, $this->fetcher([
            'accounts' => [
                (object) ['idAnggota' => 11, 'nama' => 'UAT Person Four', 'nomorPekerja' => 'NP-005', 'level' => 'Karyawan'],
                (object) ['idAnggota' => 12, 'nama' => 'UAT Person Five', 'nomorPekerja' => 'NP-006', 'level' => 'Karyawan'],
            ],
            'employees' => [
                (object) ['id' => 21, 'idAnggota' => 11, 'employee_number' => 'HRIS-21', 'employment_status' => 'active', 'deleted_at' => null],
                (object) ['id' => 22, 'idAnggota' => 12, 'employee_number' => 'HRIS-22', 'employment_status' => 'active', 'deleted_at' => null],
            ],
            'locked_payrolls' => [(object) ['employee_id' => 22]],
        ]));

        self::assertSame([['code' => 'locked_payroll_period_intersection', 'rows' => [7]]], $plan['conflicts']);
    }

    public function testSequentialFuturePositionAssignmentsDoNotConflictWithImportDate(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(12, 'UAT Position Timeline', 'NP-012')],
            $this->fetcher([
                'accounts' => [(object) ['idAnggota' => 71, 'nama' => 'UAT Position Timeline', 'nomorPekerja' => 'NP-012', 'level' => 'Karyawan']],
                'employees' => [(object) ['id' => 72, 'idAnggota' => 71, 'employee_number' => 'HRIS-72', 'employment_status' => 'active', 'deleted_at' => null]],
                'positions' => [(object) ['id' => 73, 'code' => 'UAT-POSITION', 'name' => 'Jabatan UAT', 'active' => 1, 'deleted_at' => null]],
                'assignments' => [
                    (object) ['id' => 1, 'employee_id' => 72, 'position_id' => 73, 'effective_from' => '2026-03-01', 'effective_until' => '2026-08-30', 'status' => 'active'],
                    (object) ['id' => 2, 'employee_id' => 72, 'position_id' => 73, 'effective_from' => '2026-08-31', 'effective_until' => null, 'status' => 'active'],
                ],
            ])
        );

        self::assertNotContains('position_assignment_date_conflict', array_column($plan['conflicts'], 'code'));
    }

    public function testSequentialFutureSalaryAssignmentsDoNotConflictWithImportDate(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(13, 'UAT Salary Timeline', 'NP-013')],
            $this->fetcher([
                'accounts' => [(object) ['idAnggota' => 81, 'nama' => 'UAT Salary Timeline', 'nomorPekerja' => 'NP-013', 'level' => 'Karyawan']],
                'employees' => [(object) ['id' => 82, 'idAnggota' => 81, 'employee_number' => 'HRIS-82', 'employment_status' => 'active', 'deleted_at' => null]],
                'compensations' => [
                    (object) ['id' => 1, 'employee_id' => 82, 'effective_from' => '2026-03-01', 'effective_until' => '2026-08-30', 'status' => 'active', 'amount' => '1000000.00', 'level_id' => null, 'treatment' => 'employee_earning', 'component_code' => 'base_salary'],
                    (object) ['id' => 2, 'employee_id' => 82, 'effective_from' => '2026-08-31', 'effective_until' => null, 'status' => 'active', 'amount' => '1000000.00', 'level_id' => null, 'treatment' => 'employee_earning', 'component_code' => 'base_salary'],
                ],
            ])
        );

        self::assertNotContains('salary_assignment_date_conflict', array_column($plan['conflicts'], 'code'));
    }

    public function testOverlappingFutureAssignmentIntervalsRemainConflicts(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(14, 'UAT Overlapping Timeline', 'NP-014')],
            $this->fetcher([
                'accounts' => [(object) ['idAnggota' => 91, 'nama' => 'UAT Overlapping Timeline', 'nomorPekerja' => 'NP-014', 'level' => 'Karyawan']],
                'employees' => [(object) ['id' => 92, 'idAnggota' => 91, 'employee_number' => 'HRIS-92', 'employment_status' => 'active', 'deleted_at' => null]],
                'positions' => [(object) ['id' => 93, 'code' => 'UAT-POSITION', 'name' => 'Jabatan UAT', 'active' => 1, 'deleted_at' => null]],
                'assignments' => [
                    (object) ['id' => 1, 'employee_id' => 92, 'position_id' => 93, 'effective_from' => '2026-03-01', 'effective_until' => '2026-08-31', 'status' => 'active'],
                    (object) ['id' => 2, 'employee_id' => 92, 'position_id' => 93, 'effective_from' => '2026-08-31', 'effective_until' => null, 'status' => 'active'],
                ],
            ])
        );

        self::assertContains('position_assignment_date_conflict', array_column($plan['conflicts'], 'code'));
    }

    public function testAnActiveCustomTariffWithTheSameDefaultScopeBlocksBeforeWrites(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(10, 'UAT Person Six', 'NP-008')],
            $this->fetcher([
                'trip_defaults' => [(object) [
                    'code' => 'hotel_employee',
                    'role_code' => 'employee',
                    'transport_mode' => null,
                    'transport_class' => null,
                    'effective_until' => null,
                ]],
            ])
        );

        self::assertSame([['code' => 'system_trip_tariff_code_conflict', 'rows' => []]], $plan['conflicts']);
    }

    public function testMultipleHrisProfilesForOneAccountBlockTheMerge(): void
    {
        $plan = (new SalaryProposalImportPlanner())->preflight(
            [$this->row(11, 'UAT Person Seven', 'NP-009')],
            $this->fetcher([
                'accounts' => [(object) ['idAnggota' => 17, 'nama' => 'UAT Person Seven', 'nomorPekerja' => 'NP-009', 'level' => 'Karyawan']],
                'employees' => [
                    (object) ['id' => 31, 'idAnggota' => 17, 'employee_number' => 'HR-031', 'employment_status' => 'active', 'deleted_at' => null],
                    (object) ['id' => 32, 'idAnggota' => 17, 'employee_number' => 'HR-032', 'employment_status' => 'active', 'deleted_at' => null],
                ],
            ])
        );

        self::assertSame([['code' => 'account_has_multiple_employee_profiles', 'rows' => [11]]], $plan['conflicts']);
    }

    /** @return array<string,mixed> */
    private function row(int $sourceRow, string $name, string $workerNumber): array
    {
        return [
            'source_row' => $sourceRow,
            'name' => $name,
            'worker_number' => $workerNumber,
            'education' => 'Sarjana UAT',
            'position' => 'Jabatan UAT',
            'base_salary' => 1000000,
            'position_allowance' => 100000,
            'attendance_allowance' => 50000,
            'overtime_hourly_rate' => 25000,
        ];
    }

    /** @param array<string,mixed> $fixture */
    private function fetcher(array $fixture = []): \Closure
    {
        return static function (string $sql, array $params) use ($fixture): array {
            if (str_contains($sql, 'FROM anggota')) {
                return $fixture['accounts'] ?? [];
            }
            if (str_contains($sql, 'FROM hr_employees')) {
                return $fixture['employees'] ?? [];
            }
            if (str_contains($sql, 'FROM hr_positions')) {
                return $fixture['positions'] ?? [];
            }
            if (str_contains($sql, 'FROM hr_business_trip_expense_defaults')) {
                return $fixture['trip_defaults'] ?? [];
            }
            if (str_contains($sql, 'FROM hr_payrolls payroll')) {
                return $fixture['locked_payrolls'] ?? [];
            }
            if (str_contains($sql, 'FROM hr_employee_compensations ec')) {
                return $fixture['compensations'] ?? [];
            }
            if (str_contains($sql, 'FROM hr_employee_assignments')) {
                return $fixture['assignments'] ?? [];
            }
            return [];
        };
    }
}

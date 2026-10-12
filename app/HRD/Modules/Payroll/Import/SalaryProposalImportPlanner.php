<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Import;

/**
 * Resolves an uploaded proposal against current HRIS records without writing.
 * Returned diagnostics intentionally contain row numbers and codes only.
 */
final class SalaryProposalImportPlanner
{
    public const EFFECTIVE_FROM = '2026-01-01';

    /**
     * @param list<array<string, mixed>> $rows
     * @param callable(string, list<mixed>): array $fetch
     * @return array{items:list<array<string,mixed>>,summary:array<string,mixed>,conflicts:list<array{code:string,rows:list<int>}>,skipped:list<array{code:string,rows:list<int>}>}
     */
    public function preflight(array $rows, callable $fetch): array
    {
        $conflicts = [];
        $skipped = [];
        $sourceNopeks = [];
        foreach ($rows as $row) {
            $rowNumber = (int) ($row['source_row'] ?? 0);
            $workerNumber = $this->normalizeIdentifier((string) ($row['worker_number'] ?? ''));
            if ($workerNumber !== '') {
                $sourceNopeks[$workerNumber][] = $rowNumber;
            }
        }
        foreach ($sourceNopeks as $rowNumbers) {
            if (count($rowNumbers) > 1) {
                $conflicts[] = ['code' => 'duplicate_source_worker_number', 'rows' => array_values($rowNumbers)];
            }
        }
        if ($conflicts !== []) {
            return $this->result([], $rows, $conflicts, $skipped);
        }

        $accounts = $this->objects($fetch('SELECT idAnggota,nama,nomorPekerja,level FROM anggota', []));
        $employees = $this->objects($fetch('SELECT id,idAnggota,employee_number,employment_status,deleted_at FROM hr_employees', []));
        $accountsByName = [];
        $accountsByWorker = [];
        $employeeByAccount = [];
        $duplicateEmployeeAccounts = [];
        $employeeNumbers = [];
        foreach ($accounts as $account) {
            $accountsByName[self::normalizeName((string) ($account->nama ?? ''))][] = $account;
            $number = $this->normalizeIdentifier((string) ($account->nomorPekerja ?? ''));
            if ($number !== '') {
                $accountsByWorker[$number][] = $account;
            }
        }
        foreach ($employees as $employee) {
            $accountId = (int) ($employee->idAnggota ?? 0);
            if (isset($employeeByAccount[$accountId])) {
                $duplicateEmployeeAccounts[$accountId] = true;
            }
            $employeeByAccount[$accountId] = $employee;
            $employeeNumbers[strtolower(trim((string) ($employee->employee_number ?? '')))][] = $employee;
        }

        $items = [];
        $selectedRowsByAccount = [];
        foreach ($rows as $row) {
            $rowNumber = (int) $row['source_row'];
            $nameKey = self::normalizeName((string) $row['name']);
            $workerNumber = trim((string) $row['worker_number']);
            $workerKey = $this->normalizeIdentifier($workerNumber);
            $workerOwners = $accountsByWorker[$workerKey] ?? [];
            $account = null;
            $employee = null;
            $matchMethod = 'new';
            $notices = [];

            if (count($workerOwners) > 1) {
                $conflicts[] = ['code' => 'worker_number_matches_multiple_accounts', 'rows' => [$rowNumber]];
            } elseif (count($workerOwners) === 1) {
                $account = $workerOwners[0];
                $accountId = (int) $account->idAnggota;
                $employee = $employeeByAccount[$accountId] ?? null;
                $matchMethod = 'worker_number';
                if ($employee === null) {
                    if (strcasecmp(trim((string) ($account->level ?? '')), 'Karyawan') !== 0) {
                        $skipped[] = ['code' => 'worker_number_owned_by_cooperative_member', 'rows' => [$rowNumber]];
                        continue;
                    }
                    $conflicts[] = ['code' => 'worker_number_account_missing_employee_profile', 'rows' => [$rowNumber]];
                } else {
                    if (isset($duplicateEmployeeAccounts[$accountId])) {
                        $conflicts[] = ['code' => 'account_has_multiple_employee_profiles', 'rows' => [$rowNumber]];
                    }
                    if (!empty($employee->deleted_at)) {
                        $conflicts[] = ['code' => 'employee_profile_archived', 'rows' => [$rowNumber]];
                    } elseif ((string) ($employee->employment_status ?? '') !== 'active') {
                        $conflicts[] = ['code' => 'employee_not_active', 'rows' => [$rowNumber]];
                    }
                    if (self::normalizeName((string) ($account->nama ?? '')) !== $nameKey) {
                        $notices[] = 'worker_number_name_mismatch';
                    }
                }
            } else {
                $hrisMatches = array_values(array_filter(
                    $accountsByName[$nameKey] ?? [],
                    static fn (object $candidate): bool => isset($employeeByAccount[(int) $candidate->idAnggota])
                ));
                if (count($hrisMatches) > 1) {
                    $conflicts[] = ['code' => 'name_matches_multiple_accounts', 'rows' => [$rowNumber]];
                } elseif (count($hrisMatches) === 1) {
                    $account = $hrisMatches[0];
                    $accountId = (int) $account->idAnggota;
                    $employee = $employeeByAccount[$accountId];
                    $matchMethod = 'name';
                    if (isset($duplicateEmployeeAccounts[$accountId])) {
                        $conflicts[] = ['code' => 'account_has_multiple_employee_profiles', 'rows' => [$rowNumber]];
                    }
                    if (!empty($employee->deleted_at)) {
                        $conflicts[] = ['code' => 'employee_profile_archived', 'rows' => [$rowNumber]];
                    } elseif ((string) ($employee->employment_status ?? '') !== 'active') {
                        $conflicts[] = ['code' => 'employee_not_active', 'rows' => [$rowNumber]];
                    }
                }
            }

            if ($account !== null) {
                $selectedRowsByAccount[(int) $account->idAnggota][] = $rowNumber;
            }

            $employeeNumber = $employee !== null
                ? (string) $employee->employee_number
                : 'HRIS-' . $workerNumber;
            foreach ($employeeNumbers[strtolower(trim($employeeNumber))] ?? [] as $owner) {
                if ($employee === null || (int) $owner->id !== (int) $employee->id) {
                    $conflicts[] = ['code' => 'employee_number_conflict', 'rows' => [$rowNumber]];
                    break;
                }
            }

            $items[] = [
                'source_row' => $rowNumber,
                'account_id' => $account !== null ? (int) $account->idAnggota : null,
                'employee_id' => $employee !== null ? (int) $employee->id : null,
                'new_account' => $account === null,
                'new_employee_profile' => $employee === null,
                'employee_number' => $employeeNumber,
                'match_method' => $matchMethod,
                'notices' => $notices,
                'row' => $row,
            ];
        }

        foreach ($selectedRowsByAccount as $rowNumbers) {
            if (count($rowNumbers) > 1) {
                $conflicts[] = ['code' => 'account_selected_by_multiple_rows', 'rows' => $rowNumbers];
            }
        }

        $positionRows = $this->objects($fetch('SELECT id,code,name,active,deleted_at FROM hr_positions', []));
        $positionsByName = [];
        foreach ($positionRows as $position) {
            $positionsByName[self::normalizeName((string) ($position->name ?? ''))][] = $position;
        }
        foreach ($items as $index => $item) {
            $key = self::normalizeName((string) ($item['row']['position'] ?? ''));
            $matches = $positionsByName[$key] ?? [];
            if (count($matches) > 1) {
                $conflicts[] = ['code' => 'position_matches_multiple_records', 'rows' => [(int) $item['source_row']]];
            } elseif (count($matches) === 1 && ((int) ($matches[0]->active ?? 0) !== 1 || !empty($matches[0]->deleted_at))) {
                $conflicts[] = ['code' => 'position_is_inactive', 'rows' => [(int) $item['source_row']]];
            } else {
                $items[$index]['position_id'] = count($matches) === 1 ? (int) $matches[0]->id : null;
            }
        }

        $tripDefaults = $this->objects($fetch(
            "SELECT code,role_code,transport_mode,transport_class,effective_from,effective_until
             FROM hr_business_trip_expense_defaults
             WHERE code IN ('transport','daily_allowance','laundry','hotel_employee','air_economy','rail_executive','grab_airport_hotel')
               AND seed_key IS NULL AND active=1 AND archived_at IS NULL",
            []
        ));
        $systemTripScopes = [
            'transport' => ['', '', ''],
            'daily_allowance' => ['', '', ''],
            'laundry' => ['', '', ''],
            'hotel_employee' => ['employee', '', ''],
            'air_economy' => ['', 'air', 'economy'],
            'rail_executive' => ['', 'rail', 'executive'],
            'grab_airport_hotel' => ['employee', 'grab', ''],
        ];
        $today = date('Y-m-d');
        foreach ($tripDefaults as $default) {
            $expectedScope = $systemTripScopes[(string) ($default->code ?? '')] ?? null;
            if ($expectedScope === null) {
                continue;
            }
            $actualScope = [
                strtolower(trim((string) ($default->role_code ?? ''))),
                strtolower(trim((string) ($default->transport_mode ?? ''))),
                strtolower(trim((string) ($default->transport_class ?? ''))),
            ];
            $until = trim((string) ($default->effective_until ?? ''));
            if ($actualScope === $expectedScope && ($until === '' || $until >= $today)) {
                $conflicts[] = ['code' => 'system_trip_tariff_code_conflict', 'rows' => []];
                break;
            }
        }

        $employeeIds = array_values(array_unique(array_filter(array_map(
            static fn (array $item): ?int => $item['employee_id'] === null ? null : (int) $item['employee_id'],
            $items
        ))));
        if ($employeeIds !== []) {
            $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
            $lockedPayrolls = $this->objects($fetch(
                "SELECT DISTINCT payroll.employee_id
                 FROM hr_payrolls payroll
                 JOIN hr_payroll_periods period ON period.id=payroll.period_id
                 WHERE payroll.employee_id IN ({$placeholders}) AND period.end_date >= ?
                   AND (period.status IN ('approved','finalized','locked') OR payroll.status IN ('approved','final','locked'))",
                array_merge($employeeIds, [self::EFFECTIVE_FROM])
            ));
            $lockedEmployeeIds = array_fill_keys(array_map(static fn (object $row): int => (int) $row->employee_id, $lockedPayrolls), true);
            $compensations = $this->objects($fetch(
                "SELECT ec.id,ec.employee_id,ec.effective_from,ec.effective_until,ec.status,ec.amount,ec.level_id,ec.treatment,c.code component_code
                 FROM hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id
                 WHERE ec.employee_id IN ({$placeholders}) AND ec.status='active'
                   AND c.code IN ('base_salary','position_allowance','attendance_allowance','overtime_rate')
                   AND ec.effective_from <= '9999-12-31' AND COALESCE(ec.effective_until,'9999-12-31') >= ?
                 ORDER BY ec.employee_id, c.code, ec.effective_from, ec.id",
                array_merge($employeeIds, [self::EFFECTIVE_FROM])
            ));
            $compensationsByKey = [];
            foreach ($compensations as $compensation) {
                $compensationsByKey[(int) $compensation->employee_id . ':' . (string) $compensation->component_code][] = $compensation;
            }
            $assignments = $this->objects($fetch(
                "SELECT * FROM hr_employee_assignments WHERE employee_id IN ({$placeholders}) AND status='active'
                   AND effective_from <= '9999-12-31' AND COALESCE(effective_until,'9999-12-31') >= ?
                 ORDER BY employee_id,effective_from,id",
                array_merge($employeeIds, [self::EFFECTIVE_FROM])
            ));
            $assignmentsByEmployee = [];
            foreach ($assignments as $assignment) {
                $assignmentsByEmployee[(int) $assignment->employee_id][] = $assignment;
            }
            foreach ($items as $item) {
                if ($item['employee_id'] === null) {
                    continue;
                }
                $rowNumber = (int) $item['source_row'];
                if (isset($lockedEmployeeIds[(int) $item['employee_id']])) {
                    $conflicts[] = ['code' => 'locked_payroll_period_intersection', 'rows' => [$rowNumber]];
                }
                foreach (['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'] as $code) {
                    $overlaps = $compensationsByKey[(int) $item['employee_id'] . ':' . $code] ?? [];
                    if (SalaryProposalAssignmentTimeline::resolve($overlaps, self::EFFECTIVE_FROM)['conflict']) {
                        $conflicts[] = ['code' => 'salary_assignment_date_conflict', 'rows' => [$rowNumber]];
                        break;
                    }
                }
                $employeeAssignments = $assignmentsByEmployee[(int) $item['employee_id']] ?? [];
                if (SalaryProposalAssignmentTimeline::resolve($employeeAssignments, self::EFFECTIVE_FROM)['conflict']) {
                    $conflicts[] = ['code' => 'position_assignment_date_conflict', 'rows' => [$rowNumber]];
                }
            }
        }

        $conflicts = $this->mergeConflicts($conflicts);
        return $this->result($items, $rows, $conflicts, $skipped);
    }

    public static function normalizeName(string $value): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if (class_exists(\Normalizer::class)) {
            $value = \Normalizer::normalize($value, \Normalizer::FORM_C) ?: $value;
        }
        return function_exists('mb_convert_case')
            ? mb_convert_case($value, MB_CASE_FOLD, 'UTF-8')
            : strtolower($value);
    }

    private function normalizeIdentifier(string $value): string
    {
        return strtoupper(trim($value));
    }

    /** @return array{items:list<array<string,mixed>>,summary:array<string,mixed>,conflicts:list<array{code:string,rows:list<int>}>,skipped:list<array{code:string,rows:list<int>}>} */
    private function result(array $items, array $rows, array $conflicts, array $skipped): array
    {
        $matched = 0;
        $new = 0;
        $nopekMatches = 0;
        $nameMatches = 0;
        $nameMismatchRows = [];
        foreach ($items as $item) {
            if (!($item['new_account'] ?? false)) {
                $matched++;
                if (($item['match_method'] ?? '') === 'worker_number') {
                    $nopekMatches++;
                } elseif (($item['match_method'] ?? '') === 'name') {
                    $nameMatches++;
                }
                if (in_array('worker_number_name_mismatch', $item['notices'] ?? [], true)) {
                    $nameMismatchRows[] = (int) $item['source_row'];
                }
            } else {
                $new++;
            }
        }
        $skipped = $this->mergeConflicts($skipped);
        $skippedRows = array_values(array_unique(array_merge(...array_map(
            static fn (array $item): array => $item['rows'],
            $skipped
        ) ?: [[]])));
        sort($skippedRows, SORT_NUMERIC);
        return [
            'items' => array_values($items),
            'summary' => [
                'row_count' => count($rows),
                'matched_count' => $matched,
                'new_count' => $new,
                'worker_number_match_count' => $nopekMatches,
                'name_match_count' => $nameMatches,
                'name_mismatch_count' => count($nameMismatchRows),
                'name_mismatch_rows' => $nameMismatchRows,
                'skipped_count' => count($skippedRows),
                'skipped_rows' => $skippedRows,
            ],
            'conflicts' => $this->mergeConflicts($conflicts),
            'skipped' => $skipped,
        ];
    }

    /** @return list<object> */
    private function objects(array $rows): array
    {
        return array_map(static fn (mixed $row): object => is_object($row) ? $row : (object) $row, $rows);
    }

    /** @param list<array{code:string,rows:list<int>}> $conflicts @return list<array{code:string,rows:list<int>}> */
    private function mergeConflicts(array $conflicts): array
    {
        $merged = [];
        foreach ($conflicts as $conflict) {
            $code = (string) ($conflict['code'] ?? 'conflict');
            $merged[$code] = array_merge($merged[$code] ?? [], array_map('intval', $conflict['rows'] ?? []));
        }
        ksort($merged);
        $result = [];
        foreach ($merged as $code => $rows) {
            $rows = array_values(array_unique($rows));
            sort($rows, SORT_NUMERIC);
            $result[] = ['code' => $code, 'rows' => $rows];
        }
        return $result;
    }
}

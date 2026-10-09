<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Assignment\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Assignment\Repositories\SalaryAssignmentRepository;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Support\TransactionManager;

final class SalaryAssignmentService
{
    private const LEVEL_CATEGORIES = ['base_salary', 'position_allowance', 'transport_allowance'];
    private const CONTRIBUTION_CATEGORIES = ['bpjs', 'jamsostek'];
    private const HOURLY_CATEGORIES = ['overtime'];

    public function __construct(
        private readonly object $connection,
        private readonly SalaryAssignmentRepository $assignments,
        private readonly SalaryComponentRepository $components,
        private readonly TransactionManager $transactions
    ) {
    }

    /** @return array<string, mixed> */
    public function summary(int $employeeId): array
    {
        $employee = $this->assignments->employee($employeeId);
        if ($employee === null) {
            throw new HrValidationException('Karyawan aktif tidak ditemukan.', ['employee_id' => ['Pilih karyawan yang masih aktif.']]);
        }

        return [
            'employee' => $employee,
            'assignments' => $this->assignments->assignments($employeeId),
            'components' => $this->components->components(false),
            'levels' => $this->components->levels(),
            'presets' => $this->presets(),
        ];
    }

    /** @return array{items:list<object>,total:int,limit:int,offset:int} */
    public function employeeOptions(array $input): array
    {
        $query = trim((string) ($input['q'] ?? $input['search'] ?? ''));
        $limit = $this->boundedInt($input['limit'] ?? 25, 1, 50, 'limit');
        $offset = $this->boundedInt($input['offset'] ?? 0, 0, 1000000, 'offset');

        return [
            'items' => $this->assignments->employees($query, $limit, $offset),
            'total' => $this->assignments->employeeCount($query),
            'limit' => $limit,
            'offset' => $offset,
        ];
    }

    /** @return array{items:list<array<string,mixed>>,total:int,limit:int,offset:int,q:string,as_of:string} */
    public function overview(array $input): array
    {
        $query = trim((string) ($input['q'] ?? $input['search'] ?? ''));
        $limit = $this->boundedInt($input['limit'] ?? 25, 1, 25, 'limit');
        $offset = $this->boundedInt($input['offset'] ?? 0, 0, 1000000, 'offset');
        $asOf = date('Y-m-d');
        $employees = $this->assignments->overviewEmployees($query, $limit, $offset);
        $employeeIds = array_map(static fn (object $employee): int => (int) $employee->id, $employees);
        $items = [];
        foreach ($employees as $employee) {
            $id = (int) $employee->id;
            $items[$id] = [
                'id' => $id,
                'nama' => (string) ($employee->nama ?? ''),
                'employee_number' => (string) ($employee->employee_number ?? ''),
                'nomorPekerja' => (string) ($employee->nomorPekerja ?? ''),
                'groups' => [
                    'income' => [],
                    'deductions' => [],
                    'gross_up' => [],
                    'contributions' => [],
                ],
            ];
        }

        foreach ($this->assignments->effectiveAssignmentsForEmployees($employeeIds, $asOf) as $assignment) {
            $employeeId = (int) ($assignment->employee_id ?? 0);
            if (!isset($items[$employeeId])) {
                continue;
            }

            $treatment = (string) ($assignment->treatment ?? 'employee_earning');
            if ($treatment === 'employer_contribution') {
                $group = 'contributions';
            } elseif ($treatment === 'employee_deduction' || (string) ($assignment->type ?? '') === 'deduction') {
                $group = (int) ($assignment->include_in_gross_up ?? 0) === 1 ? 'gross_up' : 'deductions';
            } else {
                $group = 'income';
            }

            $items[$employeeId]['groups'][$group][] = $assignment;
        }

        return [
            'items' => array_values($items),
            'total' => $this->assignments->overviewEmployeeCount($query),
            'limit' => $limit,
            'offset' => $offset,
            'q' => $query,
            'as_of' => $asOf,
        ];
    }

    /** @return array{employee_id:int,ids:list<int>,assignments:list<object>} */
    public function save(array $input, int $actorId): array
    {
        $employeeId = $this->positiveInt($input['employee_id'] ?? null, 'employee_id');
        if ($employeeId === null) {
            throw new HrValidationException('Karyawan belum dipilih.', ['employee_id' => ['Pilih karyawan aktif.']]);
        }

        $items = $input['assignments'] ?? [$input];
        if (!is_array($items) || $items === [] || count($items) > 50) {
            throw new HrValidationException('Daftar assignment tidak valid.', ['assignments' => ['Kirim satu sampai 50 assignment.']]);
        }
        if (array_is_list($items) === false) {
            $items = [$items];
        }

        $defaultOperation = (string) ($input['operation'] ?? 'append');
        if (!in_array($defaultOperation, ['append', 'replace'], true)) {
            throw new HrValidationException('Mode penyimpanan tidak valid.', ['operation' => ['Gunakan append atau replace.']]);
        }
        $requestKey = $this->requestKey($input['idempotency_key'] ?? null);

        return $this->transactions->run(function () use ($employeeId, $items, $defaultOperation, $requestKey, $actorId): array {
            $employee = $this->assignments->employee($employeeId);
            if ($employee === null) {
                throw new HrValidationException('Karyawan aktif tidak ditemukan.', ['employee_id' => ['Pilih karyawan yang masih aktif.']]);
            }

            $ids = [];
            foreach (array_values($items) as $index => $item) {
                if (!is_array($item)) {
                    throw new HrValidationException('Format assignment tidak valid.', ['assignments' => ['Setiap item harus berupa object.']]);
                }
                $operation = (string) ($item['operation'] ?? $defaultOperation);
                if (!in_array($operation, ['append', 'replace'], true)) {
                    throw new HrValidationException('Mode penyimpanan assignment tidak valid.');
                }

                $normalized = $this->normalize($item);
                $idempotencyKey = $this->storedIdempotencyKey(
                    $requestKey ?? $this->requestKey($item['idempotency_key'] ?? null),
                    $normalized,
                    $index
                );
                $payloadHash = hash('sha256', json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

                if ($idempotencyKey !== null) {
                    $previous = $this->assignments->byIdempotency($employeeId, $idempotencyKey);
                    if ($previous !== null) {
                        if ((string) $previous->idempotency_hash !== $payloadHash) {
                            throw new HrConflictException('Kunci idempotensi sudah dipakai untuk data assignment yang berbeda.');
                        }
                        $ids[] = (int) $previous->id;
                        continue;
                    }
                }

                $existingId = $normalized['id'];
                $existing = $existingId !== null
                    ? $this->assignments->assignment($existingId, $employeeId, true)
                    : null;
                if ($existingId !== null && $existing === null) {
                    throw new HrValidationException('Assignment tidak ditemukan pada karyawan terpilih.', ['id' => ['Data assignment tidak valid.']]);
                }
                if ($existing && (string) $existing->status !== 'active') {
                    throw new HrConflictException('Assignment yang sudah dibatalkan tidak dapat diubah. Buat assignment baru.');
                }
                if ($existing && (int) $existing->component_id !== $normalized['component_id']) {
                    throw new HrValidationException('Komponen assignment tidak dapat dipindahkan. Buat assignment baru.');
                }
                if ($existing && $this->assignments->lockedPayrollPeriod((string) $existing->effective_from, $existing->effective_until)) {
                    throw new HrConflictException('Assignment sudah masuk periode payroll yang diproses atau dikunci.');
                }
                if ($this->assignments->lockedPayrollPeriod($normalized['effective_from'], $normalized['effective_until'])) {
                    throw new HrConflictException('Tanggal assignment masuk periode payroll yang diproses atau dikunci.');
                }

                $overlaps = $this->assignments->overlappingAssignments(
                    $employeeId,
                    $normalized['component_id'],
                    $normalized['treatment'],
                    $normalized['effective_from'],
                    $normalized['effective_until'],
                    $existingId,
                    true
                );
                if ($overlaps !== [] && $operation === 'append') {
                    throw new HrConflictException('Tanggal assignment bertumpang tindih dengan data yang sudah aktif. Gunakan tanggal lain atau mode replace.');
                }
                if ($overlaps !== []) {
                    $this->replaceOverlaps($overlaps, $normalized['effective_from'], $actorId);
                }

                $record = [
                    'employee_id' => $employeeId,
                    'component_id' => $normalized['component_id'],
                    'level_id' => $normalized['level_id'],
                    'amount' => $normalized['amount'],
                    'formula_key' => $normalized['formula_key'],
                    'treatment' => $normalized['treatment'],
                    'effective_from' => $normalized['effective_from'],
                    'effective_until' => $normalized['effective_until'],
                    'status' => 'active',
                ];
                if ($idempotencyKey !== null) {
                    $record['idempotency_key'] = $idempotencyKey;
                    $record['idempotency_hash'] = $payloadHash;
                }

                if ($existing) {
                    $this->connection->update('hr_employee_compensations', $record, ['id' => $existingId]);
                    $assignmentId = $existingId;
                    $event = 'hr.payroll.compensation.updated';
                    $before = get_object_vars($existing);
                } else {
                    $this->connection->insert('hr_employee_compensations', $record);
                    $assignmentId = (int) $this->connection->lastInsertId();
                    $event = 'hr.payroll.compensation.created';
                    $before = null;
                }
                $this->audit($actorId, $event, $assignmentId, $before, $record);
                $ids[] = $assignmentId;
            }

            return [
                'employee_id' => $employeeId,
                'ids' => $ids,
                'assignments' => $this->assignments->assignments($employeeId),
            ];
        });
    }

    public function archive(int $employeeId, int $assignmentId, int $actorId): void
    {
        $this->transactions->run(function () use ($employeeId, $assignmentId, $actorId): void {
            $assignment = $this->assignments->assignment($assignmentId, $employeeId, true);
            if ($assignment === null) {
                throw new HrValidationException('Assignment tidak ditemukan.');
            }
            if ((string) $assignment->status !== 'active') {
                return;
            }
            if ((string) $assignment->effective_from <= date('Y-m-d')) {
                throw new HrConflictException('Assignment yang sudah berjalan tidak dapat dibatalkan dari menu ini.');
            }
            if ($this->assignments->lockedPayrollPeriod((string) $assignment->effective_from, $assignment->effective_until)) {
                throw new HrConflictException('Assignment sudah masuk periode payroll yang diproses atau dikunci.');
            }

            $data = ['status' => 'cancelled'];
            $this->connection->update('hr_employee_compensations', $data, ['id' => $assignmentId]);
            $this->audit($actorId, 'hr.payroll.compensation.cancelled', $assignmentId, get_object_vars($assignment), $data);
        });
    }

    /** @return list<array{component_id:int,component_code:string,component_name:string,amount:string,usage_count:int}> */
    private function presets(): array
    {
        $grouped = [];
        foreach ($this->assignments->frequentAmounts() as $row) {
            $componentId = (int) $row->component_id;
            if (count($grouped[$componentId] ?? []) >= 3) {
                continue;
            }
            $grouped[$componentId][] = [
                'component_id' => $componentId,
                'component_code' => (string) $row->component_code,
                'component_name' => (string) $row->component_name,
                'amount' => (string) $row->amount,
                'usage_count' => (int) $row->usage_count,
            ];
        }

        return array_merge(...array_values($grouped ?: [[]]));
    }

    /** @return array{id:?int,component_id:int,level_id:?int,amount:string,formula_key:?string,treatment:string,effective_from:string,effective_until:?string} */
    private function normalize(array $input): array
    {
        $id = $this->positiveInt($input['id'] ?? null, 'id');
        $componentId = $this->positiveInt($input['component_id'] ?? null, 'component_id');
        if ($componentId === null) {
            throw new HrValidationException('Komponen belum dipilih.', ['component_id' => ['Pilih komponen gaji.']]);
        }
        $component = $this->components->component($componentId);
        if ($component === null || $component->deleted_at !== null || (int) $component->active !== 1) {
            throw new HrValidationException('Komponen gaji tidak tersedia.', ['component_id' => ['Pilih komponen yang aktif.']]);
        }

        $levelId = $this->positiveInt($input['level_id'] ?? null, 'level_id');
        $amount = null;
        $treatment = '';
        if ((string) $component->assignment_mode === 'level') {
            if ($levelId === null) {
                throw new HrValidationException('Level belum dipilih.', ['level_id' => ['Pilih level gaji.']]);
            }
            $level = $this->components->level($levelId);
            if ($level === null || $level->deleted_at !== null || (int) $level->active !== 1 || (int) $level->component_id !== $componentId) {
                throw new HrValidationException('Level gaji tidak sesuai dengan komponen.', ['level_id' => ['Pilih level dari komponen yang sama.']]);
            }
            $amount = $this->decimal($level->amount, 'amount');
            $treatment = 'employee_earning';
        } else {
            if ($levelId !== null) {
                throw new HrValidationException('Komponen nominal karyawan tidak menggunakan level.', ['level_id' => ['Kosongkan level untuk komponen ini.']]);
            }
            $amount = $this->decimal($input['amount'] ?? $component->default_amount, 'amount');
            $defaultTreatment = $component->type === 'deduction' ? 'employee_deduction' : 'employee_earning';
            $treatment = trim((string) ($input['treatment'] ?? $defaultTreatment));
            $allowed = in_array((string) $component->category, self::CONTRIBUTION_CATEGORIES, true)
                ? ['employee_deduction', 'employer_contribution']
                : ['employee_earning', 'employee_deduction'];
            if (!in_array($treatment, $allowed, true)) {
                throw new HrValidationException('Perlakuan nominal tidak valid.', ['treatment' => ['Pilih perlakuan yang tersedia.']]);
            }
            if (in_array((string) $component->category, self::HOURLY_CATEGORIES, true) && $treatment !== 'employee_earning') {
                throw new HrValidationException('Komponen upah lembur harus menjadi pendapatan karyawan.', ['treatment' => ['Gunakan perlakuan pendapatan karyawan.']]);
            }
        }

        $from = $this->date($input['effective_from'] ?? null, 'effective_from');
        $until = $this->nullableDate($input['effective_until'] ?? null, 'effective_until');
        if ($until !== null && $until < $from) {
            throw new HrValidationException('Tanggal akhir tidak boleh sebelum tanggal mulai.', ['effective_until' => ['Periksa rentang tanggal.']]);
        }
        $formulaKey = trim((string) ($input['formula_key'] ?? ''));
        if ($formulaKey !== '' && (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $formulaKey))) {
            throw new HrValidationException('Formula assignment tidak valid.', ['formula_key' => ['Gunakan karakter sederhana maksimal 80 karakter.']]);
        }

        return [
            'id' => $id,
            'component_id' => $componentId,
            'level_id' => $levelId,
            'amount' => $amount,
            'formula_key' => $formulaKey === '' ? null : $formulaKey,
            'treatment' => $treatment,
            'effective_from' => $from,
            'effective_until' => $until,
        ];
    }

    /** @param list<object> $overlaps */
    private function replaceOverlaps(array $overlaps, string $newFrom, int $actorId): void
    {
        foreach ($overlaps as $overlap) {
            if ($this->assignments->lockedPayrollPeriod((string) $overlap->effective_from, $overlap->effective_until)) {
                throw new HrConflictException('Assignment lama masuk periode payroll yang diproses atau dikunci.');
            }
            $before = get_object_vars($overlap);
            if ((string) $overlap->effective_from < $newFrom) {
                $data = ['effective_until' => date('Y-m-d', strtotime($newFrom . ' -1 day'))];
            } else {
                $data = ['status' => 'cancelled'];
            }
            $this->connection->update('hr_employee_compensations', $data, ['id' => (int) $overlap->id]);
            $this->audit($actorId, 'hr.payroll.compensation.replaced', (int) $overlap->id, $before, $data);
        }
    }

    private function audit(int $actorId, string $event, int $assignmentId, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'salary_compensation',
            'aggregate_id' => $assignmentId,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function requestKey(mixed $value): ?string
    {
        $key = trim((string) $value);
        if ($key === '') {
            return null;
        }
        if (strlen($key) > 120) {
            throw new HrValidationException('Kunci idempotensi terlalu panjang.', ['idempotency_key' => ['Maksimal 120 karakter.']]);
        }

        return $key;
    }

    /** @param array<string,mixed> $normalized */
    private function storedIdempotencyKey(?string $requestKey, array $normalized, int $index): ?string
    {
        if ($requestKey === null) {
            return null;
        }
        return hash('sha256', $requestKey . '|' . $index . '|' . $normalized['component_id'] . '|' . $normalized['treatment'] . '|' . $normalized['effective_from'] . '|' . ($normalized['id'] ?? 'new'));
    }

    private function decimal(mixed $value, string $field): string
    {
        $raw = trim((string) $value);
        if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $raw)) {
            throw new HrValidationException('Nominal assignment tidak valid.', [$field => ['Masukkan nominal nol atau lebih dengan maksimal dua desimal.']]);
        }
        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
        $whole = ltrim($whole, '0');
        return ($whole === '' ? '0' : $whole) . '.' . str_pad($fraction, 2, '0');
    }

    private function date(mixed $value, string $field): string
    {
        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new HrValidationException('Tanggal assignment tidak valid.', [$field => ['Gunakan format YYYY-MM-DD.']]);
        }
        return $date;
    }

    private function nullableDate(mixed $value, string $field): ?string
    {
        $date = trim((string) $value);
        return $date === '' ? null : $this->date($date, $field);
    }

    private function positiveInt(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new HrValidationException('Identitas data tidak valid.', [$field => ['Gunakan ID angka yang valid.']]);
        }
        return (int) $id;
    }

    private function boundedInt(mixed $value, int $minimum, int $maximum, string $field): int
    {
        $parsed = filter_var($value, FILTER_VALIDATE_INT);
        if ($parsed === false || $parsed < $minimum || $parsed > $maximum) {
            throw new HrValidationException('Parameter halaman tidak valid.', [$field => ["Gunakan angka {$minimum} sampai {$maximum}."]]);
        }
        return (int) $parsed;
    }
}

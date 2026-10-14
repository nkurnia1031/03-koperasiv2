<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Assignment\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Assignment\Repositories\SalaryAssignmentRepository;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentChangeRepository;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
use app\HRD\Support\TransactionManager;

final class SalaryAssignmentService
{
    private readonly SalaryComponentChangeRepository $changes;

    public function __construct(
        private readonly object $connection,
        private readonly SalaryAssignmentRepository $assignments,
        private readonly SalaryComponentRepository $components,
        private readonly TransactionManager $transactions,
        ?SalaryComponentChangeRepository $changes = null
    ) {
        $this->changes = $changes ?? new SalaryComponentChangeRepository($connection);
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
        $globalStatuses = $this->components->globalStatuses($asOf);
        $employees = $this->assignments->overviewEmployees($query, $limit, $offset);
        $items = [];
        foreach ($employees as $employee) {
            $id = (int) $employee->id;
            $items[$id] = [
                'id' => $id,
                'nama' => (string) ($employee->nama ?? ''),
                'employee_number' => (string) ($employee->employee_number ?? ''),
                'nomorPekerja' => (string) ($employee->nomorPekerja ?? ''),
                'summary' => [
                    'income' => ['count' => 0, 'monthly_count' => 0, 'monthly_total' => '0.00', 'variable_count' => 0],
                    'deductions' => ['count' => 0, 'monthly_count' => 0, 'monthly_total' => '0.00', 'variable_count' => 0],
                    'gross_up' => ['count' => 0, 'monthly_count' => 0, 'monthly_total' => '0.00', 'variable_count' => 0],
                    'contributions' => ['count' => 0, 'monthly_count' => 0, 'monthly_total' => '0.00', 'variable_count' => 0],
                ],
                'missing_components' => [],
                'status' => 'Lengkap',
                'has_base_salary' => false,
            ];
        }

        $employeeIds = array_keys($items);
        $assignedCodes = [];
        foreach ($this->assignments->effectiveAssignmentsForEmployees($employeeIds, $asOf) as $assignment) {
            $employeeId = (int) ($assignment->employee_id ?? 0);
            if (!isset($items[$employeeId])) {
                continue;
            }
            $code = (string) ($assignment->component_code ?? '');
            $assignedCodes[$employeeId][$code] = true;
            if ($code === 'base_salary' && (float) ($assignment->amount ?? 0) > 0) {
                $items[$employeeId]['has_base_salary'] = true;
            }

            $treatment = (string) ($assignment->treatment ?? 'employee_earning');
            if ($treatment === 'employer_contribution') {
                $group = 'contributions';
            } elseif ($treatment === 'employee_deduction' || (string) ($assignment->type ?? '') === 'deduction') {
                $group = (int) ($assignment->include_in_gross_up ?? 0) === 1 ? 'gross_up' : 'deductions';
            } else {
                $group = 'income';
            }
            $bucket = &$items[$employeeId]['summary'][$group];
            $bucket['count']++;
            $formulaType = (string) ($assignment->formula_type ?? '');
            $isMonthly = $code === 'base_salary' || $formulaType === 'fixed_monthly';
            if ($isMonthly) {
                $bucket['monthly_count']++;
                $bucket['monthly_total'] = number_format((float) $bucket['monthly_total'] + (float) ($assignment->amount ?? 0), 2, '.', '');
            } else {
                $bucket['variable_count']++;
            }
            unset($bucket);
        }

        foreach ($items as $employeeId => &$item) {
            foreach (['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'] as $code) {
                $globallyEnabled = $code === 'base_salary' || (bool) ($globalStatuses[$code]['is_enabled'] ?? true);
                $hasAssignment = isset($assignedCodes[$employeeId][$code]);
                if ($globallyEnabled && (!$hasAssignment || ($code === 'base_salary' && !$item['has_base_salary']))) {
                    $item['missing_components'][] = $code;
                }
            }
            unset($item['has_base_salary']);
            if ($item['missing_components'] !== []) {
                $item['status'] = 'Belum lengkap';
            }
        }
        unset($item);

        return [
            'items' => array_values($items),
            'total' => $this->assignments->overviewEmployeeCount($query),
            'limit' => $limit,
            'offset' => $offset,
            'q' => $query,
            'as_of' => $asOf,
        ];
    }

    /** @return array{employee_id:int,proposal_id:int,status:string,assignments:list<object>} */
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

            $normalizedItems = [];
            $existingByIndex = [];
            $overlapsByIndex = [];
            foreach (array_values($items) as $index => $item) {
                if (!is_array($item)) {
                    throw new HrValidationException('Format assignment tidak valid.', ['assignments' => ['Setiap item harus berupa object.']]);
                }
                $operation = (string) ($item['operation'] ?? $defaultOperation);
                if (!in_array($operation, ['append', 'replace'], true)) {
                    throw new HrValidationException('Mode penyimpanan assignment tidak valid.');
                }

                $normalized = $this->normalize($item);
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

                $existingByIndex[$index] = $existing;
                $normalized['operation'] = $operation;
                $normalizedItems[] = $normalized;
            }

            for ($left = 0, $count = count($normalizedItems); $left < $count; $left++) {
                for ($right = $left + 1; $right < $count; $right++) {
                    $first = $normalizedItems[$left];
                    $second = $normalizedItems[$right];
                    if ($first['component_id'] !== $second['component_id']) {
                        continue;
                    }
                    $firstEnd = $first['effective_until'] ?? '9999-12-31';
                    $secondEnd = $second['effective_until'] ?? '9999-12-31';
                    if ($first['effective_from'] <= $secondEnd && $second['effective_from'] <= $firstEnd) {
                        throw new HrConflictException('Satu proposal tidak boleh memiliki assignment komponen dengan rentang tanggal yang saling bertumpang tindih.');
                    }
                }
            }

            $payload = ['employee_id' => $employeeId, 'operation' => $defaultOperation, 'assignments' => $normalizedItems];
            $payloadHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $storedKey = $requestKey === null ? null : hash('sha256', $requestKey);
            if ($storedKey !== null) {
                $existingKeys = [];
                foreach ($normalizedItems as $index => $_item) {
                    $assignmentKey = hash('sha256', 'salary-assignment:' . $storedKey . ':' . $index);
                    $previous = $this->assignments->byIdempotency($employeeId, $assignmentKey);
                    if ($previous !== null) {
                        if (!hash_equals((string) ($previous->idempotency_hash ?? ''), $payloadHash)) {
                            throw new HrConflictException('Kunci idempotensi sudah dipakai untuk assignment yang berbeda.');
                        }
                        $existingKeys[] = (int) $previous->id;
                    }
                }
                if (count($existingKeys) === count($normalizedItems)) {
                    return [
                        'employee_id' => $employeeId,
                        'status' => 'saved',
                        'assignment_ids' => $existingKeys,
                        'assignments' => $this->assignments->assignments($employeeId),
                    ];
                }
                if ($existingKeys !== []) {
                    throw new HrConflictException('Penyimpanan assignment sebelumnya hanya tercatat sebagian; periksa data sebelum mencoba ulang.');
                }
            }

            foreach ($normalizedItems as $index => $normalized) {
                $overlaps = $this->assignments->overlappingComponentAssignments(
                    $employeeId,
                    $normalized['component_id'],
                    $normalized['effective_from'],
                    $normalized['effective_until'],
                    $normalized['id'],
                    true
                );
                if ($overlaps !== [] && $normalized['operation'] === 'append') {
                    throw new HrConflictException('Tanggal assignment bertumpang tindih dengan data yang sudah aktif. Gunakan tanggal lain atau mode replace.');
                }
                $overlapsByIndex[$index] = $overlaps;
            }

            $oldRowReplacements = [];
            foreach ($normalizedItems as $index => $item) {
                $existing = $existingByIndex[$index] ?? null;
                $oldRows = $existing !== null
                    ? [$existing]
                    : (($item['operation'] ?? 'append') === 'replace' ? ($overlapsByIndex[$index] ?? []) : []);
                foreach ($oldRows as $old) {
                    $oldId = (int) $old->id;
                    $replacementFrom = (string) $item['effective_from'];
                    if (!isset($oldRowReplacements[$oldId]) || $replacementFrom < $oldRowReplacements[$oldId]['effective_from']) {
                        $oldRowReplacements[$oldId] = [
                            'assignment' => $old,
                            'effective_from' => $replacementFrom,
                        ];
                    }
                }
            }

            foreach ($oldRowReplacements as $oldId => $replacement) {
                $old = $replacement['assignment'];
                $oldBefore = get_object_vars($old);
                $oldFrom = (string) $old->effective_from;
                $oldUntil = $old->effective_until === null ? null : (string) $old->effective_until;
                $replacementFrom = $replacement['effective_from'];
                if ($oldFrom < $replacementFrom) {
                    $previousDay = date('Y-m-d', strtotime($replacementFrom . ' -1 day'));
                    if ($oldUntil === null || $oldUntil >= $previousDay) {
                        $oldAfter = ['effective_until' => $previousDay];
                    } else {
                        continue;
                    }
                } else {
                    $oldAfter = ['status' => 'cancelled'];
                }
                $this->connection->update('hr_employee_compensations', $oldAfter, ['id' => $oldId]);
                $this->audit($actorId, 'hr.payroll.compensation.replaced', $oldId, $oldBefore, $oldAfter);
            }

            $assignmentIds = [];
            foreach ($normalizedItems as $index => $item) {

                $version = $this->changes->catalogVersionForDate($item['component_id'], $item['effective_from']);
                if ($version === null) {
                    throw new HrConflictException('Versi katalog efektif tidak ditemukan saat menyimpan assignment.');
                }
                $indexKey = $storedKey === null ? null : hash('sha256', 'salary-assignment:' . $storedKey . ':' . $index);
                $row = [
                    'employee_id' => $employeeId,
                    'component_id' => $item['component_id'],
                    'component_version_id' => (int) $version->id,
                    'level_id' => $item['level_id'],
                    'amount' => $item['amount'],
                    'formula_key' => $item['formula_key'],
                    'treatment' => $item['treatment'],
                    'effective_from' => $item['effective_from'],
                    'effective_until' => $item['effective_until'],
                    'status' => 'active',
                    'idempotency_key' => $indexKey,
                    'idempotency_hash' => $indexKey === null ? null : $payloadHash,
                    'proposal_id' => null,
                    'created_by' => $actorId,
                    'approved_by' => null,
                    'approved_at' => null,
                ];
                $this->connection->insert('hr_employee_compensations', $row);
                $assignmentId = (int) $this->connection->lastInsertId();
                $assignmentIds[] = $assignmentId;
                $this->audit($actorId, 'hr.payroll.compensation.saved', $assignmentId, $existing === null ? null : get_object_vars($existing), $row + ['id' => $assignmentId]);
            }

            return [
                'employee_id' => $employeeId,
                'status' => 'saved',
                'assignment_ids' => $assignmentIds,
                'assignments' => $this->assignments->assignments($employeeId),
            ];
        });
    }

    public function archive(int $employeeId, int $assignmentId, string $effectiveFrom, int $actorId): int
    {
        $from = $this->date($effectiveFrom, 'effective_from');

        return (int) $this->transactions->run(function () use ($employeeId, $assignmentId, $from, $actorId): int {
            $assignment = $this->assignments->assignment($assignmentId, $employeeId, true);
            if ($assignment === null) {
                throw new HrValidationException('Assignment tidak ditemukan.');
            }
            if (in_array((string) $assignment->component_code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true)) {
                throw new HrConflictException('Assignment komponen wajib tidak dapat diarsipkan. Usulkan perubahan nilainya melalui assignment baru.');
            }
            if ((string) $assignment->status !== 'active') {
                throw new HrConflictException('Assignment sudah tidak aktif.');
            }
            $until = $assignment->effective_until === null ? null : (string) $assignment->effective_until;
            if ($until !== null && $from > $until) {
                throw new HrValidationException('Tanggal efektif pengarsipan berada di luar rentang assignment.', ['effective_from' => ['Pilih tanggal di dalam rentang assignment aktif.']]);
            }
            if ($this->assignments->lockedPayrollPeriod((string) $assignment->effective_from, $assignment->effective_until)) {
                throw new HrConflictException('Assignment sudah masuk periode payroll yang diproses atau dikunci.');
            }

            $before = get_object_vars($assignment);
            if ($from <= (string) $assignment->effective_from) {
                $after = ['status' => 'cancelled'];
            } else {
                $after = ['effective_until' => date('Y-m-d', strtotime($from . ' -1 day'))];
            }
            $this->connection->update('hr_employee_compensations', $after, ['id' => $assignmentId, 'employee_id' => $employeeId]);
            $this->audit($actorId, 'hr.payroll.compensation.archived', $assignmentId, $before, $after + ['effective_from' => $from]);

            return $assignmentId;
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

        $from = $this->date($input['effective_from'] ?? null, 'effective_from');
        $until = $this->nullableDate($input['effective_until'] ?? null, 'effective_until');
        if ($until !== null && $until < $from) {
            throw new HrValidationException('Tanggal akhir tidak boleh sebelum tanggal mulai.', ['effective_until' => ['Periksa rentang tanggal.']]);
        }
        $catalogVersion = $this->changes->catalogVersionForDate($componentId, $from);
        if ($catalogVersion === null) {
            throw new HrConflictException('Komponen belum memiliki versi katalog yang disetujui untuk tanggal efektif ini.');
        }
        $versionPayload = json_decode((string) $catalogVersion->payload, true);
        if (!is_array($versionPayload)) {
            throw new HrConflictException('Versi katalog efektif tidak dapat dibaca.');
        }
        if ((int) ($versionPayload['active'] ?? 1) !== 1) {
            throw new HrValidationException('Komponen tidak aktif pada tanggal assignment.', ['component_id' => ['Pilih tanggal setelah tanggal mulai versi komponen yang aktif.']]);
        }
        $component = (object) array_merge(get_object_vars($component), $versionPayload);

        $protectedFormula = SalaryComponentFormulaCatalog::protectedFormulaForComponentCode((string) $component->code);
        $formulaType = trim((string) ($component->formula_type ?? ''));
        if ($formulaType === '') {
            $formulaType = $protectedFormula ?? SalaryComponentFormulaCatalog::defaultAssignmentTypeForBasis((string) ($component->calculation_basis ?? 'monthly'));
        }
        if ($protectedFormula !== null && $formulaType !== $protectedFormula) {
            throw new HrConflictException('Formula komponen wajib belum dikonfigurasi dengan benar.');
        }
        if ($protectedFormula === null && !in_array($formulaType, SalaryComponentFormulaCatalog::dynamicAssignmentTypes(), true)) {
            throw new HrValidationException('Formula komponen tidak tersedia.', ['component_id' => ['Komponen harus memakai formula katalog yang diizinkan.']]);
        }
        if ($protectedFormula !== null && $this->positiveInt($input['level_id'] ?? null, 'level_id') !== null) {
            throw new HrValidationException('Komponen wajib tidak menggunakan level.', ['level_id' => ['Kosongkan level untuk komponen wajib.']]);
        }

        $levelId = $protectedFormula !== null ? null : $this->positiveInt($input['level_id'] ?? null, 'level_id');
        $amount = null;
        $treatment = '';
        if ($protectedFormula === null && (string) $component->assignment_mode === 'level') {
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
            $allowed = ['employee_earning', 'employee_deduction', 'employer_contribution'];
            if (!in_array($treatment, $allowed, true)) {
                throw new HrValidationException('Perlakuan nominal tidak valid.', ['treatment' => ['Pilih perlakuan yang tersedia.']]);
            }
            if ($protectedFormula !== null && $treatment !== 'employee_earning') {
                throw new HrValidationException('Komponen wajib harus menjadi pendapatan karyawan.', ['treatment' => ['Gunakan perlakuan pendapatan karyawan.']]);
            }
        }

        $sourceCode = trim((string) ($component->quantity_source_code ?? ''));
        $protectedSource = $protectedFormula === null
            ? null
            : (string) (SalaryComponentFormulaCatalog::forType($protectedFormula)['default_quantity_source_code'] ?? '');
        if ($protectedSource !== null && $sourceCode !== $protectedSource) {
            throw new HrConflictException('Sumber formula komponen wajib tidak sesuai kontrak sistem.');
        }
        $allowedSources = SalaryComponentFormulaCatalog::quantitySourceCodesFor($formulaType);
        if ($protectedFormula === null && $allowedSources !== [] && !SalaryComponentFormulaCatalog::allowsQuantitySource($formulaType, $sourceCode)) {
            throw new HrValidationException('Sumber kuantitas belum tersedia atau tidak diizinkan.', ['component_id' => ['Komponen belum memiliki sumber HRIS tervalidasi.']]);
        }
        $formulaDefinition = SalaryComponentFormulaCatalog::forType($formulaType);
        $baseCode = trim((string) ($component->base_component_code ?? $formulaDefinition['default_base_component_code'] ?? ''));
        if (($formulaDefinition['requires_base_component'] ?? false) === true) {
            if ($baseCode === '') {
                throw new HrValidationException('Formula persentase belum memiliki komponen dasar.', ['component_id' => ['Pilih komponen dasar melalui katalog.']]);
            }
            if (($formulaDefinition['amount_kind'] ?? '') === 'percentage' && (float) $amount > 100) {
                throw new HrValidationException('Tarif persentase tidak valid.', ['amount' => ['Masukkan persentase antara 0 sampai 100.']]);
            }
        }
        if ((int) ($component->include_in_gross_up ?? 0) === 1 && $treatment !== 'employee_deduction') {
            throw new HrValidationException('Komponen gross-up harus menjadi potongan karyawan.', ['treatment' => ['Pilih potongan karyawan untuk komponen gross-up.']]);
        }
        $formulaKey = SalaryComponentFormulaCatalog::assignmentFormulaKey($formulaType, $baseCode);
        $requestedFormulaKey = trim((string) ($input['formula_key'] ?? ''));
        if ($requestedFormulaKey !== '' && $requestedFormulaKey !== $formulaKey) {
            throw new HrValidationException('Formula assignment ditentukan katalog dan tidak dapat diganti dari form.', ['formula_key' => ['Pilih formula melalui komponen katalog.']]);
        }

        return [
            'id' => $id,
            'component_id' => $componentId,
            'level_id' => $levelId,
            'amount' => $amount,
            'formula_key' => $formulaKey,
            'treatment' => $treatment,
            'effective_from' => $from,
            'effective_until' => $until,
        ];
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

    /** @return list<array<string,mixed>> */
    private function decodeAssignments(mixed $payload): array
    {
        $decoded = json_decode((string) $payload, true);
        return is_array($decoded) && is_array($decoded['assignments'] ?? null) ? $decoded['assignments'] : [];
    }

    /** @param array<string,mixed>|null $before @param array<string,mixed> $after */
    private function auditProposal(int $actorId, int $proposalId, string $event, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'salary_component_change',
            'aggregate_id' => $proposalId,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @param array<string,mixed>|null $before @param array<string,mixed> $after */
    private function audit(int $actorId, string $event, int $assignmentId, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'salary_compensation',
            'aggregate_id' => $assignmentId,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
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

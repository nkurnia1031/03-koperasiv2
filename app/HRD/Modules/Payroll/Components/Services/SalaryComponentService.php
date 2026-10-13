<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentChangeRepository;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Support\TransactionManager;

final class SalaryComponentService
{
    private const LEVEL_CATEGORIES = ['base_salary', 'position_allowance', 'transport_allowance'];
    private const EMPLOYEE_AMOUNT_CATEGORIES = ['bpjs', 'jamsostek', 'other', 'overtime', 'regular_income_gross_up'];
    private readonly SalaryComponentChangeRepository $changes;

    public function __construct(
        private readonly object $connection,
        private readonly SalaryComponentRepository $repository,
        private readonly TransactionManager $transactions,
        ?SalaryComponentChangeRepository $changes = null
    ) {
        $this->changes = $changes ?? new SalaryComponentChangeRepository($connection);
    }

    /** @return array{components:list<object>,levels:list<object>,pending_component_changes:array<string,array{proposal_id:int,proposal_type:string,status:string,requested_by:int}>,pending_catalog_changes:list<array{proposal_id:int,component_id:?int,proposal_type:string,status:string,requested_by:int}>} */
    public function catalog(bool $includeArchived = false): array
    {
        $pendingCatalogChanges = $this->changes->pendingCatalogChanges();
        $pendingComponents = [];
        foreach ($pendingCatalogChanges as $change) {
            $componentId = (int) ($change['component_id'] ?? 0);
            if ($componentId <= 0 || isset($pendingComponents[(string) $componentId])) {
                continue;
            }
            $pendingComponents[(string) $componentId] = [
                'proposal_id' => $change['proposal_id'],
                'proposal_type' => $change['proposal_type'],
                'status' => $change['status'],
                'requested_by' => $change['requested_by'],
            ];
        }

        return [
            'components' => $this->repository->components($includeArchived),
            'levels' => $this->repository->levels(null, $includeArchived),
            'pending_component_changes' => $pendingComponents,
            'pending_catalog_changes' => $pendingCatalogChanges,
        ];
    }

    /** @return list<array{event_type:string,reference:string,before_status:string,after_status:string,actor:string,recorded_at:string,source:string}> */
    public function archiveHistory(int $limit = 25, int $offset = 0): array
    {
        return $this->repository->archiveHistory($limit, $offset);
    }

    public function archiveHistoryCount(): int
    {
        return $this->repository->archiveHistoryCount();
    }

    /** @return array{components:list<object>,levels:list<object>} */
    public function options(): array
    {
        $components = array_values(array_filter(
            $this->repository->components(false),
            static fn (object $component): bool => (int) ($component->active ?? 0) === 1
        ));
        return [
            'components' => $components,
            'levels' => $this->repository->levels(),
        ];
    }

    public function saveComponent(array $input, int $actorId): int
    {
        $id = $this->positiveInt($input['id'] ?? null, 'id');
        $code = $this->code($input['code'] ?? null);
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new HrValidationException('Nama komponen wajib diisi dan maksimal 120 karakter.', ['name' => ['Isi nama komponen dengan benar.']]);
        }

        $category = (string) ($input['category'] ?? 'other');
        if (!in_array($category, [...self::LEVEL_CATEGORIES, ...self::EMPLOYEE_AMOUNT_CATEGORIES], true)) {
            throw new HrValidationException('Kategori komponen tidak valid.', ['category' => ['Pilih kategori yang tersedia.']]);
        }
        $assignmentMode = 'employee_amount';
        $requestedType = (string) ($input['type'] ?? 'earning');
        $type = in_array($category, ['bpjs', 'jamsostek'], true)
            ? 'deduction'
            : (in_array($requestedType, ['earning', 'deduction'], true) ? $requestedType : 'earning');
        if (in_array($category, [...self::LEVEL_CATEGORIES, 'overtime'], true)) {
            $type = 'earning';
        }
        $formulaType = trim((string) ($input['formula_type'] ?? SalaryComponentFormulaCatalog::defaultAssignmentTypeForCategory($category)));
        $formulaDefinition = SalaryComponentFormulaCatalog::forType($formulaType);
        if (empty($formulaDefinition['dynamic_assignable'])) {
            throw new HrValidationException('Rumus komponen tidak tersedia.', ['formula_type' => ['Pilih nominal bulanan, tarif per jam, tarif per hari, atau persentase.']]);
        }
        $calculationBasis = (string) ($formulaDefinition['calculation_basis'] ?? '');
        if ($calculationBasis === '') {
            throw new HrValidationException('Basis hitung rumus komponen belum tersedia.');
        }
        $taxable = $this->boolean($input['taxable'] ?? false);
        $includeInGrossUp = $this->boolean($input['include_in_gross_up'] ?? false);
        if ($includeInGrossUp && $type !== 'deduction') {
            throw new HrValidationException('Hanya komponen potongan yang dapat dimasukkan ke gross-up.', ['include_in_gross_up' => ['Pilih jenis Potongan untuk menggunakan gross-up.']]);
        }
        if ((string) ($input['recurrence'] ?? 'monthly') !== 'monthly') {
            throw new HrValidationException('Komponen gaji hanya mendukung pembayaran berulang bulanan. Bonus satu kali memakai alur payroll terpisah.', ['recurrence' => ['Gunakan alur payroll satu kali untuk bonus atau insentif.']]);
        }
        $quantitySourceCode = trim((string) ($input['quantity_source_code'] ?? ''));
        $allowedQuantitySourceCodes = (array) ($formulaDefinition['quantity_source_codes'] ?? []);
        if ($allowedQuantitySourceCodes !== [] && !in_array($quantitySourceCode, $allowedQuantitySourceCodes, true)) {
            throw new HrValidationException('Sumber kuantitas tidak tersedia untuk rumus ini.', ['quantity_source_code' => ['Pilih sumber HRIS tervalidasi yang diizinkan.']]);
        }
        if ($allowedQuantitySourceCodes === [] && $quantitySourceCode !== '') {
            throw new HrValidationException('Rumus ini tidak menggunakan sumber kuantitas.', ['quantity_source_code' => ['Kosongkan sumber kuantitas untuk nominal bulanan atau persentase.']]);
        }
        $baseComponentCode = strtolower(trim((string) ($input['base_component_code'] ?? '')));
        if (!empty($formulaDefinition['requires_base_component'])) {
            if ($baseComponentCode === '' || $baseComponentCode === $code) {
                throw new HrValidationException('Komponen dasar persentase tidak valid.', ['base_component_code' => ['Pilih komponen dasar bernama yang berbeda dari komponen ini.']]);
            }
            $baseComponent = $this->repository->componentByCode($baseComponentCode, $id);
            if ($baseComponent === null || $baseComponent->deleted_at !== null) {
                throw new HrValidationException('Komponen dasar persentase tidak ditemukan.', ['base_component_code' => ['Pilih komponen dasar yang tersedia.']]);
            }
        } elseif ($baseComponentCode !== '') {
            throw new HrValidationException('Rumus ini tidak menggunakan komponen dasar persentase.', ['base_component_code' => ['Kosongkan komponen dasar untuk rumus selain persentase.']]);
        }
        $isFixed = (bool) ($formulaDefinition['default_is_fixed'] ?? false);
        $defaultAmount = $this->amount($input['default_amount'] ?? 0, 'default_amount');
        $active = $category === 'regular_income_gross_up' ? 0 : 1;
        $effectiveFrom = $this->date($input['effective_from'] ?? null, 'effective_from');
        $existing = $id !== null ? $this->repository->component($id) : null;
        if ($id !== null && $existing === null) {
            throw new HrValidationException('Komponen gaji tidak ditemukan.');
        }
        if ($existing && $existing->deleted_at !== null) {
            throw new HrValidationException('Komponen gaji sudah diarsipkan. Pulihkan terlebih dahulu sebelum mengubahnya.');
        }
        if ($existing && ((int) ($existing->is_system_default ?? 0) === 1 || in_array((string) $existing->code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true))) {
            throw new HrConflictException('Komponen wajib sistem terkunci dan rumusnya tidak dapat diubah.');
        }
        if ($id === null && in_array($code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true)) {
            throw new HrConflictException('Kode komponen wajib sistem sudah dicadangkan.');
        }
        $data = [
            'id' => $id,
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'taxable' => $taxable ? 1 : 0,
            'include_in_gross_up' => $includeInGrossUp ? 1 : 0,
            'is_fixed' => $isFixed ? 1 : 0,
            'default_amount' => $defaultAmount,
            'category' => $category,
            'assignment_mode' => $assignmentMode,
            'calculation_basis' => $calculationBasis,
            'formula_type' => $formulaType,
            'quantity_source_code' => $quantitySourceCode === '' ? null : $quantitySourceCode,
            'base_component_code' => $baseComponentCode === '' ? null : $baseComponentCode,
            'active' => $active,
            'deleted_at' => null,
        ];
        $key = $this->idempotencyKey($input['idempotency_key'] ?? null);
        $before = $existing ? $this->auditData($existing) : null;

        return $this->stageProposal(
            $existing ? 'catalog_update' : 'catalog_create',
            $id,
            $code,
            null,
            $effectiveFrom,
            $data,
            $before,
            $actorId,
            $key
        );
    }

    public function saveLevel(array $input, int $actorId): int
    {
        $id = $this->positiveInt($input['id'] ?? null, 'id');
        $componentId = $this->positiveInt($input['component_id'] ?? null, 'component_id');
        if ($componentId === null) {
            throw new HrValidationException('Komponen level belum dipilih.', ['component_id' => ['Pilih komponen gaji.']]);
        }
        $code = $this->levelCode($input['level_code'] ?? null);
        $name = trim((string) ($input['level_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new HrValidationException('Nama level wajib diisi dan maksimal 120 karakter.', ['level_name' => ['Isi nama level dengan benar.']]);
        }
        $amount = $this->amount($input['amount'] ?? null, 'amount');
        $from = $this->date($input['effective_from'] ?? null, 'effective_from');
        $until = $this->nullableDate($input['effective_until'] ?? null, 'effective_until');
        if ($until !== null && $until < $from) {
            throw new HrValidationException('Tanggal akhir level tidak boleh sebelum tanggal mulai.', ['effective_until' => ['Periksa rentang tanggal.']]);
        }
        $sortOrder = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
        if ($sortOrder === false || $sortOrder < 0 || $sortOrder > 32767) {
            throw new HrValidationException('Urutan level tidak valid.', ['sort_order' => ['Gunakan angka antara 0 sampai 32767.']]);
        }

        $component = $this->repository->component($componentId);
        if ($component === null || $component->deleted_at !== null) {
            throw new HrValidationException('Komponen gaji tidak ditemukan atau sudah diarsipkan.');
        }
        if ((int) ($component->is_system_default ?? 0) === 1 || in_array((string) $component->code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true)) {
            throw new HrConflictException('Level komponen wajib sistem terkunci; gunakan formula wajib yang telah ditetapkan.');
        }
        if (!in_array((string) $component->category, self::LEVEL_CATEGORIES, true)) {
            throw new HrValidationException('Komponen terpilih tidak menggunakan level.');
        }

        $existing = $id !== null ? $this->repository->level($id) : null;
        if ($id !== null && ($existing === null || (int) $existing->component_id !== $componentId)) {
            throw new HrValidationException('Level gaji tidak ditemukan pada komponen terpilih.');
        }
        if ($existing && $existing->deleted_at !== null) {
            throw new HrValidationException('Level gaji sudah diarsipkan. Pulihkan terlebih dahulu sebelum mengubahnya.');
        }
        if ($existing && (string) $existing->level_code !== $code) {
            throw new HrValidationException('Kode level yang sudah tersimpan tidak dapat diubah.');
        }
        $payload = [
            'id' => $id,
            'component_id' => $componentId,
            'level_code' => $code,
            'level_name' => $name,
            'amount' => $amount,
            'effective_from' => $from,
            'effective_until' => $until,
            'sort_order' => $sortOrder,
            'active' => 1,
            'deleted_at' => null,
        ];

        return $this->stageProposal(
            $existing ? 'catalog_level_update' : 'catalog_level_create',
            $componentId,
            (string) $component->code,
            null,
            $from,
            $payload,
            $existing ? $this->auditData($existing) : null,
            $actorId,
            $this->idempotencyKey($input['idempotency_key'] ?? null)
        );
    }

    public function archiveComponent(int $id, string $effectiveFrom, int $actorId): int
    {
        $component = $this->repository->component($id);
        if ($component === null) {
            throw new HrValidationException('Komponen gaji tidak ditemukan.');
        }
        if ((int) ($component->is_system_default ?? 0) === 1 || in_array((string) $component->code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true)) {
            throw new HrConflictException('Komponen wajib sistem tidak dapat diarsipkan.');
        }
        $from = $this->date($effectiveFrom, 'effective_from');

        return $this->stageProposal(
            'catalog_archive', $id, (string) $component->code, null, $from,
            ['id' => $id, 'active' => 0, 'deleted_at' => 'archived'],
            $this->auditData($component), $actorId, null
        );
    }

    public function restoreComponent(int $id, string $effectiveFrom, int $actorId): int
    {
        $component = $this->repository->component($id);
        if ($component === null) {
            throw new HrValidationException('Komponen gaji tidak ditemukan.');
        }
        if ((int) ($component->is_system_default ?? 0) === 1 || in_array((string) $component->code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true)) {
            throw new HrConflictException('Komponen bawaan sistem dikelola melalui aksi aktif/nonaktif.');
        }
        if ((string) $component->category === 'regular_income_gross_up') {
            throw new HrConflictException('Regular income gross up masih dicadangkan dan belum dapat diaktifkan.');
        }
        $from = $this->date($effectiveFrom, 'effective_from');

        return $this->stageProposal(
            'catalog_restore', $id, (string) $component->code, null, $from,
            ['id' => $id, 'active' => 1, 'deleted_at' => null],
            $this->auditData($component), $actorId, null
        );
    }

    public function proposeSystemDefaultActivation(int $id, string $effectiveFrom, int $actorId): int
    {
        $component = $this->repository->component($id);
        if ($component === null || ((int) ($component->is_system_default ?? 0) !== 1 && !in_array((string) $component->code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true))) {
            throw new HrValidationException('Komponen bawaan sistem tidak ditemukan.');
        }
        if ((int) $component->active === 1 && $component->deleted_at === null) {
            throw new HrConflictException('Komponen wajib sistem sudah aktif.');
        }
        $from = $this->date($effectiveFrom, 'effective_from');
        $draftProposalId = $this->changes->draftSystemActivationProposalId($id);
        if ($draftProposalId !== null) {
            return $draftProposalId;
        }

        return $this->stageProposal(
            'catalog_system_activate',
            $id,
            (string) $component->code,
            null,
            $from,
            ['id' => $id, 'active' => 1, 'deleted_at' => null],
            $this->auditData($component),
            $actorId,
            null
        );
    }

    public function archiveLevel(int $id, string $effectiveFrom, int $actorId): int
    {
        $level = $this->repository->level($id);
        if ($level === null) {
            throw new HrValidationException('Level gaji tidak ditemukan.');
        }
        $this->assertLevelEditable($level);
        $component = $this->repository->component((int) $level->component_id);
        if ($component === null) {
            throw new HrValidationException('Komponen untuk level tidak ditemukan.');
        }

        return $this->stageProposal(
            'catalog_level_archive', (int) $component->id, (string) $component->code, null,
            $this->date($effectiveFrom, 'effective_from'),
            ['id' => $id, 'active' => 0, 'deleted_at' => 'archived'],
            $this->auditData($level), $actorId, null
        );
    }

    public function restoreLevel(int $id, string $effectiveFrom, int $actorId): int
    {
        $level = $this->repository->level($id);
        if ($level === null) {
            throw new HrValidationException('Level gaji tidak ditemukan.');
        }
        $this->assertLevelEditable($level);
        $component = $this->repository->component((int) $level->component_id);
        if ($component === null) {
            throw new HrValidationException('Komponen untuk level tidak ditemukan.');
        }

        return $this->stageProposal(
            'catalog_level_restore', (int) $component->id, (string) $component->code, null,
            $this->date($effectiveFrom, 'effective_from'),
            ['id' => $id, 'active' => 1, 'deleted_at' => null],
            $this->auditData($level), $actorId, null
        );
    }

    private function audit(int $actorId, string $event, int $aggregateId, ?array $before, array $after, string $aggregateType = 'salary_component'): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @param array<string,mixed> $payload */
    private function stageProposal(
        string $proposalType,
        ?int $componentId,
        string $componentCode,
        ?int $employeeId,
        string $effectiveFrom,
        array $payload,
        ?array $before,
        int $actorId,
        ?string $idempotencyKey
    ): int {
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $idempotencyHash = hash('sha256', json_encode([
            'proposal_type' => $proposalType,
            'component_id' => $componentId,
            'component_code' => $componentCode,
            'employee_id' => $employeeId,
            'effective_from' => $effectiveFrom,
            'payload' => $payload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $storedIdempotencyKey = $idempotencyKey === null ? null : hash('sha256', $idempotencyKey);

        if ($storedIdempotencyKey !== null) {
            $existing = $this->changes->byIdempotencyKey($storedIdempotencyKey);
            if ($existing !== null) {
                if (!hash_equals((string) $existing->idempotency_hash, $idempotencyHash)) {
                    throw new HrConflictException('Kunci idempotensi sudah digunakan untuk perubahan yang berbeda.');
                }
                return (int) $existing->id;
            }
        }

        if ($componentId !== null && $this->changes->hasPendingComponent($componentId)) {
            throw new HrConflictException('Sudah ada perubahan katalog komponen ini yang menunggu keputusan.');
        }
        if (in_array($proposalType, ['catalog_create', 'catalog_update'], true)) {
            if ($this->repository->componentByCode($componentCode, $componentId)) {
                throw new HrConflictException('Kode komponen gaji sudah digunakan.');
            }
            if ($this->changes->hasPendingComponentCode($componentCode)) {
                throw new HrConflictException('Sudah ada perubahan katalog untuk kode komponen ini yang menunggu keputusan.');
            }
        }
        if (in_array($proposalType, ['catalog_level_create', 'catalog_level_update'], true)
            && $this->repository->overlappingLevel(
                (int) ($payload['component_id'] ?? $componentId),
                (string) ($payload['level_code'] ?? ''),
                $effectiveFrom,
                isset($payload['effective_until']) ? (string) $payload['effective_until'] : null,
                isset($payload['id']) ? (int) $payload['id'] : null
            )) {
            throw new HrConflictException('Rentang tanggal level bertumpang tindih dengan versi yang sudah ada.');
        }

        return (int) $this->transactions->run(function () use (
            $proposalType, $componentId, $componentCode, $employeeId, $effectiveFrom,
            $before, $payloadJson, $payload, $actorId, $storedIdempotencyKey, $idempotencyHash
        ): int {
            $proposalId = $this->changes->create([
                'proposal_type' => $proposalType,
                'component_id' => $componentId,
                'component_code' => $componentCode,
                'employee_id' => $employeeId,
                'version_no' => null,
                'effective_from' => $effectiveFrom,
                'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'payload' => $payloadJson,
                'status' => 'draft',
                'requested_by' => $actorId,
                'workflow_request_id' => null,
                'idempotency_key' => $storedIdempotencyKey,
                'idempotency_hash' => $storedIdempotencyKey === null ? null : $idempotencyHash,
                'decided_by' => null,
                'decided_at' => null,
            ]);
            $this->audit(
                $actorId,
                'hr.payroll.component_change.proposed',
                $proposalId,
                $before,
                ['proposal_type' => $proposalType, 'effective_from' => $effectiveFrom, 'status' => 'draft', 'payload' => $payload],
                'salary_component_change'
            );

            return $proposalId;
        });
    }

    private function idempotencyKey(mixed $value): ?string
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

    private function assertLevelEditable(object $level): void
    {
        $component = $this->repository->component((int) ($level->component_id ?? 0));
        if ($component !== null && ((int) ($component->is_system_default ?? 0) === 1 || in_array((string) $component->code, SalaryComponentFormulaCatalog::protectedComponentCodes(), true))) {
            throw new HrConflictException('Level komponen bawaan sistem terkunci. Gunakan migration lanjutan untuk koreksi katalog.');
        }
    }

    /** @return array<string,mixed> */
    private function auditData(object $row): array
    {
        return get_object_vars($row);
    }

    private function code(mixed $value): string
    {
        $code = strtolower(trim((string) $value));
        if (!preg_match('/^[a-z][a-z0-9_]{2,59}$/', $code)) {
            throw new HrValidationException('Kode komponen tidak valid.', ['code' => ['Gunakan huruf kecil, angka, dan garis bawah.']]);
        }

        return $code;
    }

    private function levelCode(mixed $value): string
    {
        $code = strtolower(trim((string) $value));
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,59}$/', $code)) {
            throw new HrValidationException('Kode level tidak valid.', ['level_code' => ['Gunakan kode level yang sederhana.']]);
        }

        return $code;
    }

    private function amount(mixed $value, string $field): string
    {
        $raw = trim((string) $value);
        if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $raw)) {
            throw new HrValidationException('Nominal komponen tidak valid.', [$field => ['Masukkan nominal nol atau lebih.']]);
        }

        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;

        return $whole . '.' . str_pad($fraction, 2, '0');
    }

    private function date(mixed $value, string $field): string
    {
        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new HrValidationException('Tanggal efektif tidak valid.', [$field => ['Periksa format tanggal.']]);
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

    private function boolean(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }
}

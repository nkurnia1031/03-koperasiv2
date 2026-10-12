<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
use app\HRD\Modules\Payroll\Components\Assignment\Repositories\SalaryAssignmentRepository;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentChangeRepository;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;

final class SalaryComponentChangeApprovalHandler implements ApprovalDecisionHandler
{
    private readonly SalaryComponentChangeRepository $changes;
    private readonly SalaryAssignmentRepository $assignments;

    public function __construct(private readonly object $connection)
    {
        $this->changes = new SalaryComponentChangeRepository($connection);
        $this->assignments = new SalaryAssignmentRepository($connection);
    }

    public function entityType(): string
    {
        return 'payroll_component_change';
    }

    public function synchronize(ApprovalDecision $decision): void
    {
        if ($decision->entityType !== $this->entityType()
            || !in_array($decision->status, ['approved', 'rejected', 'returned'], true)) {
            throw new HrConflictException('Keputusan workflow perubahan komponen tidak valid.');
        }

        $proposal = $this->changes->proposal($decision->entityId, true);
        if ($proposal === null || (int) ($proposal->workflow_request_id ?? 0) !== $decision->requestId) {
            throw new HrConflictException('Proposal komponen tidak ditemukan atau tidak terhubung dengan workflow ini.');
        }
        if ((string) $proposal->status === $decision->status) {
            return;
        }
        if ((string) $proposal->status !== 'submitted') {
            throw new HrConflictException('Status proposal komponen sudah berubah. Muat ulang inbox approval.');
        }

        $effect = null;
        if ($decision->status === 'approved') {
            $effect = $this->apply($proposal, $decision);
        }

        $this->connection->update('hr_salary_component_changes', [
            'status' => $decision->status,
            'decided_by' => $decision->actorId,
            'decided_at' => $decision->occurredAt,
        ], ['id' => $decision->entityId, 'workflow_request_id' => $decision->requestId]);

        $this->audit(
            $decision->actorId,
            'hr.payroll.component_change.' . $decision->status,
            'salary_component_change',
            $decision->entityId,
            $this->decodeNullable($proposal->before_payload ?? null),
            [
                'status' => $decision->status,
                'requested_by' => (int) $proposal->requested_by,
                'decided_by' => $decision->actorId,
                'decided_at' => $decision->occurredAt,
                'proposal_type' => (string) $proposal->proposal_type,
                'payload' => $this->decode($proposal->payload),
                'effect' => $effect,
            ]
        );
    }

    /** @return array<string,mixed>|null */
    private function apply(object $proposal, ApprovalDecision $decision): ?array
    {
        return match ((string) $proposal->proposal_type) {
            'catalog_create', 'catalog_update', 'catalog_archive', 'catalog_restore', 'catalog_system_activate' => $this->applyCatalog($proposal, $decision),
            'catalog_level_create', 'catalog_level_update', 'catalog_level_archive', 'catalog_level_restore' => $this->applyLevel($proposal, $decision),
            'assignment_batch' => $this->applyAssignments($proposal, $decision),
            'assignment_archive' => $this->applyAssignmentArchive($proposal, $decision),
            default => throw new HrConflictException('Jenis proposal payroll tidak didukung oleh handler approval.'),
        };
    }

    /** @return array<string,mixed> */
    private function applyCatalog(object $proposal, ApprovalDecision $decision): array
    {
        $type = (string) $proposal->proposal_type;
        $payload = $this->decode($proposal->payload);
        $componentId = (int) ($proposal->component_id ?? $payload['id'] ?? 0);
        $before = $componentId > 0 ? $this->component($componentId, true) : null;
        $effectiveState = null;

        if ($type === 'catalog_create') {
            $this->validateCatalogPayload($payload, (string) $proposal->effective_from);
            if ($this->first($this->connection->run('SELECT id FROM hr_salary_components WHERE code=? LIMIT 1 FOR UPDATE', (string) $payload['code'])) !== null) {
                throw new HrConflictException('Kode komponen sudah dipakai proposal lain yang lebih dahulu disetujui.');
            }
            unset($payload['id']);
            $payload['is_system_default'] = 0;
            $this->connection->insert('hr_salary_components', $payload);
            $componentId = (int) $this->connection->lastInsertId();
        } elseif ($type === 'catalog_update') {
            $this->assertEditableComponent($before);
            $this->validateCatalogPayload($payload, (string) $proposal->effective_from);
            if ($this->first($this->connection->run(
                'SELECT id FROM hr_salary_components WHERE code=? AND id<>? LIMIT 1 FOR UPDATE',
                (string) $payload['code'],
                $componentId
            )) !== null) {
                throw new HrConflictException('Kode komponen sudah dipakai proposal lain yang lebih dahulu disetujui.');
            }
            unset($payload['id'], $payload['is_system_default']);
            $this->connection->update('hr_salary_components', $payload, ['id' => $componentId]);
        } elseif ($type === 'catalog_system_activate') {
            $this->assertSystemActivationPayload($before, $payload, $componentId, (string) $proposal->component_code);
            $effectiveState = 1;
            $this->connection->update('hr_salary_components', [
                'active' => 1,
                'deleted_at' => null,
            ], ['id' => $componentId]);
            $payload = ['id' => $componentId, 'active' => 1, 'deleted_at' => null];
        } else {
            $this->assertEditableComponent($before);
            $effectiveState = (int) ($payload['active'] ?? ($type === 'catalog_restore' ? 1 : 0));
            $effectiveDeletedAt = $effectiveState === 1 ? null : (string) $proposal->effective_from . ' 00:00:00';
            $writeState = $effectiveState;
            $writeDeletedAt = $effectiveDeletedAt;
            if ((string) $proposal->effective_from > date('Y-m-d') && $effectiveState === 0) {
                $writeState = (int) $before->active;
                $writeDeletedAt = $before->deleted_at;
            }
            $this->connection->update('hr_salary_components', [
                'active' => $writeState,
                'deleted_at' => $writeDeletedAt,
            ], ['id' => $componentId]);
            $payload = [
                'id' => $componentId,
                'active' => $effectiveState,
                'deleted_at' => $effectiveDeletedAt,
            ];
        }

        if ($componentId <= 0) {
            throw new HrConflictException('Komponen hasil approval tidak memiliki identitas valid.');
        }
        $component = $this->component($componentId, true);
        if ($component === null) {
            throw new HrConflictException('Komponen hasil approval tidak ditemukan setelah perubahan.');
        }

        $versionPayload = get_object_vars($component);
        unset($versionPayload['id'], $versionPayload['is_system_default'], $versionPayload['created_at'], $versionPayload['updated_at']);
        if ($effectiveState !== null) {
            $versionPayload['active'] = $effectiveState;
            $versionPayload['deleted_at'] = $effectiveState === 1 ? null : (string) $proposal->effective_from . ' 00:00:00';
        }
        $version = $this->changes->nextCatalogVersion($componentId);
        $this->connection->insert('hr_salary_component_changes', [
            'proposal_type' => 'catalog_version',
            'component_id' => $componentId,
            'component_code' => (string) $component->code,
            'employee_id' => null,
            'version_no' => $version,
            'effective_from' => (string) $proposal->effective_from,
            'before_payload' => $before === null ? null : json_encode($this->publicComponent($before), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'payload' => json_encode($versionPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'source_proposal_id' => (int) $proposal->id,
            'status' => 'approved',
            'requested_by' => (int) $proposal->requested_by,
            'workflow_request_id' => null,
            'idempotency_key' => null,
            'idempotency_hash' => null,
            'decided_by' => $decision->actorId,
            'decided_at' => $decision->occurredAt,
        ]);

        $this->connection->update('hr_salary_component_changes', ['component_id' => $componentId], ['id' => (int) $proposal->id]);
        $this->audit(
            $decision->actorId,
            'hr.payroll.component.catalog.approved',
            'salary_component',
            $componentId,
            $before === null ? null : $this->publicComponent($before),
            ['effective_from' => (string) $proposal->effective_from, 'version_no' => $version, 'component' => $this->publicComponent($component)]
        );

        return ['component_id' => $componentId, 'version_no' => $version];
    }

    /** @return array<string,mixed> */
    private function applyLevel(object $proposal, ApprovalDecision $decision): array
    {
        $payload = $this->decode($proposal->payload);
        $component = $this->component((int) $proposal->component_id, true);
        $this->assertEditableComponent($component);
        $levelId = (int) ($payload['id'] ?? 0);
        $before = $levelId > 0 ? $this->first($this->connection->run(
            'SELECT * FROM hr_salary_component_levels WHERE id=? AND component_id=? LIMIT 1 FOR UPDATE',
            $levelId,
            (int) $proposal->component_id
        )) : null;

        if (str_ends_with((string) $proposal->proposal_type, '_create')) {
            unset($payload['id']);
            $this->connection->insert('hr_salary_component_levels', $payload);
            $levelId = (int) $this->connection->lastInsertId();
        } elseif (str_ends_with((string) $proposal->proposal_type, '_update')) {
            if ($before === null) {
                throw new HrConflictException('Level yang akan diubah sudah tidak ditemukan.');
            }
            unset($payload['id'], $payload['component_id']);
            $this->connection->update('hr_salary_component_levels', $payload, ['id' => $levelId, 'component_id' => (int) $proposal->component_id]);
        } else {
            if ($before === null) {
                throw new HrConflictException('Level yang akan diarsipkan atau dipulihkan sudah tidak ditemukan.');
            }
            $active = (int) ($payload['active'] ?? 0);
            $this->connection->update('hr_salary_component_levels', [
                'active' => $active,
                'deleted_at' => $active === 1 ? null : $decision->occurredAt,
            ], ['id' => $levelId, 'component_id' => (int) $proposal->component_id]);
        }

        $after = $levelId > 0 ? $this->first($this->connection->run('SELECT * FROM hr_salary_component_levels WHERE id=? LIMIT 1', $levelId)) : null;
        $this->audit(
            $decision->actorId,
            'hr.payroll.component.level.approved',
            'salary_component_level',
            $levelId,
            $before === null ? null : get_object_vars($before),
            ['effective_from' => (string) $proposal->effective_from, 'level' => $after ? get_object_vars($after) : $payload]
        );

        return ['level_id' => $levelId];
    }

    /** @return array<string,mixed> */
    private function applyAssignments(object $proposal, ApprovalDecision $decision): array
    {
        $payload = $this->decode($proposal->payload);
        $employeeId = (int) ($payload['employee_id'] ?? $proposal->employee_id ?? 0);
        $employee = $this->first($this->connection->run(
            'SELECT id FROM hr_employees WHERE id=? AND deleted_at IS NULL AND employment_status=? LIMIT 1 FOR UPDATE',
            $employeeId,
            'active'
        ));
        if ($employee === null) {
            throw new HrConflictException('Karyawan assignment sudah tidak aktif atau tidak ditemukan.');
        }

        $applied = [];
        foreach (array_values($payload['assignments'] ?? []) as $index => $item) {
            if (!is_array($item)) {
                throw new HrConflictException('Isi assignment proposal tidak valid.');
            }
            $componentId = (int) ($item['component_id'] ?? 0);
            $component = $this->component($componentId, true);
            if ($component === null) {
                throw new HrConflictException('Komponen assignment tidak ditemukan.');
            }
            $version = $this->changes->catalogVersionForDate($componentId, (string) ($item['effective_from'] ?? ''));
            if ($version === null) {
                throw new HrConflictException('Versi katalog yang efektif pada tanggal assignment tidak tersedia.');
            }
            $versionPayload = $this->decode($version->payload);
            if ((int) ($versionPayload['active'] ?? 1) !== 1) {
                throw new HrConflictException('Komponen tidak aktif pada tanggal assignment yang diminta.');
            }
            $this->validateAssignmentItem($item, $versionPayload);

            $existingId = (int) ($item['id'] ?? 0);
            $existing = $existingId > 0 ? $this->assignments->assignment($existingId, $employeeId, true) : null;
            if ($existingId > 0 && ($existing === null || (string) $existing->status !== 'active')) {
                throw new HrConflictException('Assignment yang akan diganti sudah tidak aktif atau tidak ditemukan.');
            }
            if ($existing && (int) $existing->component_id !== $componentId) {
                throw new HrConflictException('Komponen assignment berubah setelah proposal dibuat.');
            }
            if ($existing && $this->assignments->lockedPayrollPeriod((string) $existing->effective_from, $existing->effective_until)) {
                throw new HrConflictException('Assignment lama masuk periode payroll yang diproses atau dikunci.');
            }
            if ($this->assignments->lockedPayrollPeriod((string) $item['effective_from'], $item['effective_until'] ?? null)) {
                throw new HrConflictException('Tanggal assignment masuk periode payroll yang diproses atau dikunci.');
            }

            $overlaps = $this->assignments->overlappingComponentAssignments(
                $employeeId,
                $componentId,
                (string) $item['effective_from'],
                $item['effective_until'] ?? null,
                $existingId ?: null,
                true
            );
            $operation = (string) ($item['operation'] ?? $payload['operation'] ?? 'append');
            if ($overlaps !== [] && $operation !== 'replace') {
                throw new HrConflictException('Assignment lain sudah berlaku pada rentang yang diminta. Buat proposal replace yang baru.');
            }
            if (($existing !== null || $operation === 'replace') && ($existing !== null || $overlaps !== [])) {
                foreach (array_merge($existing ? [$existing] : [], $overlaps) as $old) {
                    if ($this->assignments->lockedPayrollPeriod((string) $old->effective_from, $old->effective_until)) {
                        throw new HrConflictException('Assignment lama masuk periode payroll yang diproses atau dikunci.');
                    }
                    $oldBefore = get_object_vars($old);
                    $newFrom = (string) $item['effective_from'];
                    $oldFrom = (string) $old->effective_from;
                    $oldUntil = $old->effective_until === null ? null : (string) $old->effective_until;
                    if ($oldFrom < $newFrom) {
                        $previousDay = date('Y-m-d', strtotime($newFrom . ' -1 day'));
                        $oldAfter = $oldUntil !== null && $oldUntil < $previousDay
                            ? null
                            : ['effective_until' => $previousDay];
                    } else {
                        $oldAfter = ['status' => 'cancelled'];
                    }
                    if ($oldAfter !== null) {
                        $this->connection->update('hr_employee_compensations', $oldAfter, ['id' => (int) $old->id]);
                        $this->audit($decision->actorId, 'hr.payroll.compensation.replaced', 'salary_compensation', (int) $old->id, $oldBefore, $oldAfter);
                    }
                }
            }

            $row = [
                'employee_id' => $employeeId,
                'component_id' => $componentId,
                'component_version_id' => (int) $version->id,
                'level_id' => $item['level_id'] ?? null,
                'amount' => (string) $item['amount'],
                'formula_key' => $item['formula_key'] ?? null,
                'treatment' => (string) $item['treatment'],
                'effective_from' => (string) $item['effective_from'],
                'effective_until' => $item['effective_until'] ?? null,
                'status' => 'active',
                'idempotency_key' => hash('sha256', 'salary-component-proposal:' . (int) $proposal->id . ':' . $index),
                'idempotency_hash' => hash('sha256', json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
                'proposal_id' => (int) $proposal->id,
                'created_by' => (int) $proposal->requested_by,
                'approved_by' => $decision->actorId,
                'approved_at' => $decision->occurredAt,
            ];
            $this->connection->insert('hr_employee_compensations', $row);
            $assignmentId = (int) $this->connection->lastInsertId();
            $this->audit($decision->actorId, 'hr.payroll.compensation.approved', 'salary_compensation', $assignmentId, null, $row);
            $applied[] = ['assignment_id' => $assignmentId, 'component_id' => $componentId, 'component_version_id' => (int) $version->id];
        }

        return ['employee_id' => $employeeId, 'assignments' => $applied];
    }

    /** @return array<string,mixed> */
    private function applyAssignmentArchive(object $proposal, ApprovalDecision $decision): array
    {
        $payload = $this->decode($proposal->payload);
        $employeeId = (int) ($payload['employee_id'] ?? 0);
        $assignmentId = (int) ($payload['assignment_id'] ?? 0);
        $assignment = $this->assignments->assignment($assignmentId, $employeeId, true);
        if ($assignment === null || (string) $assignment->status !== 'active') {
            throw new HrConflictException('Assignment sudah tidak aktif atau tidak ditemukan.');
        }
        if (SalaryComponentFormulaCatalog::protectedFormulaForComponentCode((string) $assignment->component_code) !== null) {
            throw new HrConflictException('Assignment komponen wajib tidak dapat diarsipkan.');
        }
        if ((string) $assignment->effective_from <= date('Y-m-d')
            || $this->assignments->lockedPayrollPeriod((string) $assignment->effective_from, $assignment->effective_until)) {
            throw new HrConflictException('Hanya assignment mendatang yang belum masuk payroll terkunci yang dapat dibatalkan.');
        }
        $before = get_object_vars($assignment);
        $this->connection->update('hr_employee_compensations', ['status' => 'cancelled'], ['id' => $assignmentId, 'employee_id' => $employeeId]);
        $this->audit($decision->actorId, 'hr.payroll.compensation.cancelled', 'salary_compensation', $assignmentId, $before, ['status' => 'cancelled']);

        return ['employee_id' => $employeeId, 'assignment_id' => $assignmentId, 'status' => 'cancelled'];
    }

    /** @param array<string,mixed> $payload */
    private function validateCatalogPayload(array $payload, string $effectiveFrom): void
    {
        if (!in_array((string) ($payload['formula_type'] ?? ''), SalaryComponentFormulaCatalog::dynamicAssignmentTypes(), true)) {
            throw new HrConflictException('Formula katalog tidak lagi termasuk menu formula yang disetujui.');
        }
        $type = (string) ($payload['type'] ?? '');
        if (!in_array($type, ['earning', 'deduction'], true)) {
            throw new HrConflictException('Perlakuan katalog tidak valid.');
        }
        if ((int) ($payload['include_in_gross_up'] ?? 0) === 1 && $type !== 'deduction') {
            throw new HrConflictException('Gross-up hanya dapat diaktifkan pada komponen deduction.');
        }
        $formula = (string) $payload['formula_type'];
        $source = trim((string) ($payload['quantity_source_code'] ?? ''));
        $allowedSources = SalaryComponentFormulaCatalog::quantitySourceCodesFor($formula);
        if ($allowedSources !== [] && !in_array($source, $allowedSources, true)) {
            throw new HrConflictException('Sumber kuantitas katalog tidak termasuk allowlist HRIS.');
        }
        if ($allowedSources === [] && $source !== '') {
            throw new HrConflictException('Formula katalog ini tidak dapat menyimpan sumber kuantitas.');
        }
        if ($formula === 'percentage') {
            $baseCode = trim((string) ($payload['base_component_code'] ?? ''));
            if ($baseCode === '' || $baseCode === (string) ($payload['code'] ?? '')) {
                throw new HrConflictException('Formula persentase harus menunjuk komponen dasar bernama yang berbeda dari dirinya.');
            }
            $base = $this->first($this->connection->run(
                'SELECT id FROM hr_salary_components WHERE code=? AND active=1 AND deleted_at IS NULL LIMIT 1 FOR UPDATE',
                $baseCode
            ));
            if ($base === null) {
                throw new HrConflictException('Komponen dasar persentase tidak aktif ketika proposal disetujui.');
            }
            $baseVersion = $this->changes->catalogVersionForDate((int) $base->id, $effectiveFrom);
            $basePayload = $baseVersion === null ? [] : $this->decode($baseVersion->payload);
            if ($baseVersion === null || (int) ($basePayload['active'] ?? 1) !== 1) {
                throw new HrConflictException('Komponen dasar persentase tidak memiliki versi aktif pada tanggal efektif proposal.');
            }
        }
    }

    /** @param array<string,mixed> $item @param array<string,mixed> $component */
    private function validateAssignmentItem(array $item, array $component): void
    {
        $code = (string) ($component['code'] ?? '');
        $formula = (string) ($component['formula_type'] ?? '');
        $protectedFormula = SalaryComponentFormulaCatalog::protectedFormulaForComponentCode($code);
        if ($protectedFormula !== null) {
            if ($formula !== $protectedFormula || (string) $item['treatment'] !== 'employee_earning') {
                throw new HrConflictException('Formula atau perlakuan komponen wajib tidak sesuai kontrak sistem.');
            }
        } elseif (!in_array($formula, SalaryComponentFormulaCatalog::dynamicAssignmentTypes(), true)) {
            throw new HrConflictException('Formula komponen assignment tidak tersedia.');
        }
        if ((int) ($component['include_in_gross_up'] ?? 0) === 1 && (string) $item['treatment'] !== 'employee_deduction') {
            throw new HrConflictException('Komponen gross-up harus ditugaskan sebagai potongan karyawan.');
        }
        if (!in_array((string) $item['treatment'], ['employee_earning', 'employee_deduction', 'employer_contribution'], true)) {
            throw new HrConflictException('Perlakuan assignment tidak termasuk pilihan yang diizinkan.');
        }
        $source = (string) ($component['quantity_source_code'] ?? '');
        $allowedSources = SalaryComponentFormulaCatalog::quantitySourceCodesFor($formula);
        if (($allowedSources !== [] && !in_array($source, $allowedSources, true))
            || ($allowedSources === [] && $source !== '')) {
            throw new HrConflictException($protectedFormula !== null
                ? 'Sumber formula komponen wajib tidak sesuai kontrak sistem.'
                : 'Sumber kuantitas assignment tidak termasuk allowlist HRIS.');
        }
        $amount = (string) ($item['amount'] ?? '');
        if (!preg_match('/^\d{1,12}\.\d{2}$/D', $amount)) {
            throw new HrConflictException('Tarif assignment harus berupa angka nonnegatif dengan dua angka desimal.');
        }
        $expectedFormulaKey = SalaryComponentFormulaCatalog::assignmentFormulaKey(
            $formula,
            (string) ($component['base_component_code'] ?? '')
        );
        if ((string) ($item['formula_key'] ?? '') !== $expectedFormulaKey) {
            throw new HrConflictException('Formula assignment tidak cocok dengan versi katalog yang disetujui.');
        }
        if (in_array($formula, ['percentage', 'protected_position_allowance'], true)) {
            $rate = (float) ($item['amount'] ?? -1);
            if ($rate < 0 || $rate > 100) {
                throw new HrConflictException('Nilai persentase assignment harus antara 0 sampai 100.');
            }
            $baseCode = (string) ($component['base_component_code'] ?? '');
            if ($baseCode === '') {
                throw new HrConflictException('Assignment persentase tidak memiliki komponen dasar bernama.');
            }
        }
    }

    private function assertEditableComponent(?object $component): void
    {
        if ($component === null) {
            throw new HrConflictException('Komponen yang menjadi dasar proposal sudah tidak ditemukan.');
        }
        if ((int) ($component->is_system_default ?? 0) === 1
            || SalaryComponentFormulaCatalog::protectedFormulaForComponentCode((string) ($component->code ?? '')) !== null) {
            throw new HrConflictException('Komponen wajib sistem terlindungi dari perubahan katalog dinamis.');
        }
    }

    /** @param array<string,mixed> $payload */
    private function assertSystemActivationPayload(?object $component, array $payload, int $componentId, string $proposalCode): void
    {
        $componentCode = (string) ($component->code ?? '');
        if ($component === null
            || SalaryComponentFormulaCatalog::protectedFormulaForComponentCode($componentCode) === null
            || $componentCode !== $proposalCode) {
            throw new HrConflictException('Proposal hanya dapat mengaktifkan kembali komponen wajib sistem yang terlindungi.');
        }
        if ((int) ($payload['id'] ?? 0) !== $componentId
            || (int) ($payload['active'] ?? 0) !== 1
            || !array_key_exists('deleted_at', $payload)
            || $payload['deleted_at'] !== null
            || count($payload) !== 3) {
            throw new HrConflictException('Payload aktivasi komponen wajib sistem tidak valid.');
        }
    }

    private function component(int $componentId, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_salary_components WHERE id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        return $this->first($this->connection->run($sql, $componentId));
    }

    /** @return array<string,mixed> */
    private function publicComponent(object $component): array
    {
        $data = get_object_vars($component);
        unset($data['created_at'], $data['updated_at']);
        return $data;
    }

    private function audit(int $actorId, string $event, string $aggregateType, int $aggregateId, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return array<string,mixed> */
    private function decode(mixed $json): array
    {
        $decoded = json_decode((string) $json, true);
        if (!is_array($decoded)) {
            throw new HrConflictException('Payload proposal payroll tidak dapat dibaca.');
        }
        return $decoded;
    }

    /** @return array<string,mixed>|null */
    private function decodeNullable(mixed $json): ?array
    {
        return $json === null || $json === '' ? null : $this->decode($json);
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}

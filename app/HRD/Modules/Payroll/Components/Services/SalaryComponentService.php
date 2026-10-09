<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Support\TransactionManager;

final class SalaryComponentService
{
    private const LEVEL_CATEGORIES = ['base_salary', 'position_allowance', 'transport_allowance'];
    private const EMPLOYEE_AMOUNT_CATEGORIES = ['bpjs', 'jamsostek', 'other', 'overtime', 'regular_income_gross_up'];

    public function __construct(
        private readonly object $connection,
        private readonly SalaryComponentRepository $repository,
        private readonly TransactionManager $transactions
    ) {
    }

    /** @return array{components:list<object>,levels:list<object>} */
    public function catalog(bool $includeArchived = false): array
    {
        return [
            'components' => $this->repository->components($includeArchived),
            'levels' => $this->repository->levels(null, $includeArchived),
        ];
    }

    /** @return array{components:list<object>,levels:list<object>} */
    public function options(): array
    {
        return [
            'components' => $this->repository->components(false),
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
        $assignmentMode = in_array($category, self::LEVEL_CATEGORIES, true) ? 'level' : 'employee_amount';
        $requestedType = (string) ($input['type'] ?? 'earning');
        $type = in_array($category, ['bpjs', 'jamsostek'], true)
            ? 'deduction'
            : (in_array($requestedType, ['earning', 'deduction'], true) ? $requestedType : 'earning');
        if (in_array($category, [...self::LEVEL_CATEGORIES, 'overtime'], true)) {
            $type = 'earning';
        }
        $calculationBasis = $category === 'overtime' ? 'hourly' : 'monthly';
        $taxable = $this->boolean($input['taxable'] ?? false);
        $includeInGrossUp = $this->boolean($input['include_in_gross_up'] ?? false);
        if ($includeInGrossUp && $type !== 'deduction') {
            throw new HrValidationException('Hanya komponen potongan yang dapat dimasukkan ke gross-up.', ['include_in_gross_up' => ['Pilih jenis Potongan untuk menggunakan gross-up.']]);
        }
        $isFixed = $this->boolean($input['is_fixed'] ?? true);
        $defaultAmount = $this->amount($input['default_amount'] ?? 0, 'default_amount');
        $active = $category === 'regular_income_gross_up' ? 0 : 1;

        return (int) $this->transactions->run(function () use ($id, $code, $name, $category, $assignmentMode, $calculationBasis, $type, $taxable, $includeInGrossUp, $isFixed, $defaultAmount, $active, $actorId): int {
            $existing = $id !== null ? $this->repository->component($id) : null;
            if ($id !== null && $existing === null) {
                throw new HrValidationException('Komponen gaji tidak ditemukan.');
            }
            if ($existing && $existing->deleted_at !== null) {
                throw new HrValidationException('Komponen gaji sudah diarsipkan. Pulihkan terlebih dahulu sebelum mengubahnya.');
            }
            $usage = $existing ? $this->repository->usage($id) : ['compensations' => 0, 'payroll_details' => 0];
            if ($existing && $usage['payroll_details'] > 0) {
                throw new HrConflictException('Komponen gaji sudah dipakai payroll. Arsipkan lalu buat komponen baru agar histori tetap konsisten.');
            }
            if ($this->repository->componentByCode($code, $id)) {
                throw new HrConflictException('Kode komponen gaji sudah digunakan.');
            }
            if ($existing && (string) $existing->category !== $category && $usage['compensations'] > 0) {
                throw new HrConflictException('Kategori komponen tidak dapat diubah karena sudah dipakai karyawan.');
            }

            $data = [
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
                'active' => $active,
                'deleted_at' => null,
            ];
            if ($existing) {
                $this->connection->update('hr_salary_components', $data, ['id' => $id]);
                $componentId = $id;
                $event = 'hr.payroll.component.updated';
                $before = $this->auditData($existing);
            } else {
                $this->connection->insert('hr_salary_components', $data);
                $componentId = (int) $this->connection->lastInsertId();
                $event = 'hr.payroll.component.created';
                $before = null;
            }
            $this->audit($actorId, $event, $componentId, $before, $data);

            return $componentId;
        });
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

        return (int) $this->transactions->run(function () use ($id, $componentId, $code, $name, $amount, $from, $until, $sortOrder, $actorId): int {
            $component = $this->repository->component($componentId);
            if ($component === null || $component->deleted_at !== null) {
                throw new HrValidationException('Komponen gaji tidak ditemukan atau sudah diarsipkan.');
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
            if ($this->repository->overlappingLevel($componentId, $code, $from, $until, $id)) {
                throw new HrConflictException('Rentang tanggal level bertumpang tindih dengan versi yang sudah ada.');
            }

            $data = [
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
            if ($existing) {
                $this->connection->update('hr_salary_component_levels', $data, ['id' => $id]);
                $levelId = $id;
                $event = 'hr.payroll.component.level.updated';
                $before = $this->auditData($existing);
            } else {
                $this->connection->insert('hr_salary_component_levels', $data);
                $levelId = (int) $this->connection->lastInsertId();
                $event = 'hr.payroll.component.level.created';
                $before = null;
            }
            $this->audit($actorId, $event, $levelId, $before, $data, 'salary_component_level');

            return $levelId;
        });
    }

    public function archiveComponent(int $id, int $actorId): void
    {
        $component = $this->repository->component($id);
        if ($component === null) {
            throw new HrValidationException('Komponen gaji tidak ditemukan.');
        }
        if ($component->deleted_at !== null) {
            return;
        }
        $this->transactions->run(function () use ($id, $actorId, $component): void {
            $data = ['active' => 0, 'deleted_at' => date('Y-m-d H:i:s')];
            $this->connection->update('hr_salary_components', $data, ['id' => $id]);
            $this->audit($actorId, 'hr.payroll.component.archived', $id, $this->auditData($component), $data);
        });
    }

    public function restoreComponent(int $id, int $actorId): void
    {
        $component = $this->repository->component($id);
        if ($component === null) {
            throw new HrValidationException('Komponen gaji tidak ditemukan.');
        }
        if ((string) $component->category === 'regular_income_gross_up') {
            throw new HrConflictException('Regular income gross up masih dicadangkan dan belum dapat diaktifkan.');
        }
        if ($component->deleted_at === null && (int) $component->active === 1) {
            return;
        }
        $this->transactions->run(function () use ($id, $actorId, $component): void {
            $data = ['active' => 1, 'deleted_at' => null];
            $this->connection->update('hr_salary_components', $data, ['id' => $id]);
            $this->audit($actorId, 'hr.payroll.component.restored', $id, $this->auditData($component), $data);
        });
    }

    public function archiveLevel(int $id, int $actorId): void
    {
        $level = $this->repository->level($id);
        if ($level === null) {
            throw new HrValidationException('Level gaji tidak ditemukan.');
        }
        if ($level->deleted_at !== null) {
            return;
        }
        $this->transactions->run(function () use ($id, $actorId, $level): void {
            $data = ['active' => 0, 'deleted_at' => date('Y-m-d H:i:s')];
            $this->connection->update('hr_salary_component_levels', $data, ['id' => $id]);
            $this->audit($actorId, 'hr.payroll.component.level.archived', $id, $this->auditData($level), $data, 'salary_component_level');
        });
    }

    public function restoreLevel(int $id, int $actorId): void
    {
        $level = $this->repository->level($id);
        if ($level === null) {
            throw new HrValidationException('Level gaji tidak ditemukan.');
        }
        if ($level->deleted_at === null && (int) $level->active === 1) {
            return;
        }
        $this->transactions->run(function () use ($id, $actorId, $level): void {
            $data = ['active' => 1, 'deleted_at' => null];
            $this->connection->update('hr_salary_component_levels', $data, ['id' => $id]);
            $this->audit($actorId, 'hr.payroll.component.level.restored', $id, $this->auditData($level), $data, 'salary_component_level');
        });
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

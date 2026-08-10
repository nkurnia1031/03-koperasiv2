<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Support\TransactionManager;

final class AssignmentService
{
    public function __construct(private readonly object $connection, private readonly TransactionManager $transactions) {}

    public function assign(array $input, int $actorId): int
    {
        $employee = (int) ($input['employee_id'] ?? 0); $from = (string) ($input['effective_from'] ?? ''); $until = $input['effective_until'] ?? null;
        if ($employee < 1 || $from === '') throw new HrValidationException('Karyawan dan tanggal mulai wajib diisi.');
        if ($until !== null && $until !== '' && $until < $from) throw new HrValidationException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        if (empty($this->connection->run('SELECT id FROM hr_employees WHERE id=? AND deleted_at IS NULL LIMIT 1', $employee))) throw new HrValidationException('Karyawan tidak ditemukan atau sudah diarsipkan.');
        if ($this->connection->run('SELECT id FROM hr_employee_assignments WHERE employee_id=? AND effective_from <= COALESCE(?, \'9999-12-31\') AND COALESCE(effective_until, \'9999-12-31\') >= ? LIMIT 1', $employee, $until ?: '9999-12-31', $from)) throw new HrConflictException('Rentang assignment bertabrakan dengan histori aktif.');
        $supervisor = !empty($input['supervisor_employee_id']) ? (int) $input['supervisor_employee_id'] : null;
        if ($supervisor === $employee) throw new HrValidationException('Karyawan tidak boleh menjadi atasan dirinya sendiri.');
        if ($supervisor !== null) {
            if (empty($this->connection->run('SELECT id FROM hr_employees WHERE id=? AND deleted_at IS NULL LIMIT 1', $supervisor))) throw new HrValidationException('Atasan tidak ditemukan atau sudah diarsipkan.');
            $this->assertNoSupervisorCycle($employee, $supervisor);
        }
        $this->assertReference('department_id', 'hr_departments', $input['department_id'] ?? null, 'Departemen');
        $this->assertReference('position_id', 'hr_positions', $input['position_id'] ?? null, 'Jabatan');
        $this->assertReference('grade_id', 'hr_grades', $input['grade_id'] ?? null, 'Grade');
        $this->assertReference('location_id', 'hr_work_locations', $input['location_id'] ?? null, 'Lokasi kerja');
        $this->assertReference('schedule_id', 'hr_work_schedules', $input['schedule_id'] ?? null, 'Jadwal kerja');
        return (int) $this->transactions->run(function () use ($input, $employee, $from, $until, $supervisor): int {
            $this->connection->insert('hr_employee_assignments', [
                'employee_id'=>$employee, 'department_id'=>$input['department_id'] ?? null, 'position_id'=>$input['position_id'] ?? null,
                'grade_id'=>$input['grade_id'] ?? null, 'location_id'=>$input['location_id'] ?? null, 'supervisor_employee_id'=>$supervisor,
                'schedule_id'=>$input['schedule_id'] ?? null, 'effective_from'=>$from, 'effective_until'=>$until ?: null,
                'employment_type'=>$input['employment_type'] ?? 'permanent', 'status'=>$input['status'] ?? 'active',
            ]);
            return (int) $this->connection->lastInsertId();
        });
    }

    private function assertReference(string $field, string $table, mixed $value, string $label): void
    {
        if ($value === null || $value === '') return;
        $id = (int) $value;
        if ($id < 1 || empty($this->connection->run("SELECT id FROM {$table} WHERE id=? AND active=1 AND deleted_at IS NULL LIMIT 1", $id))) {
            throw new HrValidationException("{$label} tidak ditemukan atau sudah diarsipkan.", [$field => ["{$label} tidak valid."]]);
        }
    }

    private function assertNoSupervisorCycle(int $employee, int $supervisor): void
    {
        $seen = [];
        while ($supervisor > 0) {
            if ($supervisor === $employee || isset($seen[$supervisor])) throw new HrConflictException('Struktur atasan membentuk siklus.');
            $seen[$supervisor] = true;
            $rows = $this->connection->run(
                'SELECT supervisor_employee_id FROM hr_employee_assignments WHERE employee_id=?
                 AND effective_from <= CURRENT_DATE() AND (effective_until IS NULL OR effective_until >= CURRENT_DATE())
                 ORDER BY effective_from DESC, id DESC LIMIT 1',
                $supervisor
            );
            $supervisor = !empty($rows) ? (int) ($rows[0]->supervisor_employee_id ?? 0) : 0;
        }
    }
}

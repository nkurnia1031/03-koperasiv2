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
        if ($this->connection->run('SELECT id FROM hr_employee_assignments WHERE employee_id=? AND effective_from <= COALESCE(?, \'9999-12-31\') AND COALESCE(effective_until, \'9999-12-31\') >= ? LIMIT 1', $employee, $until ?: '9999-12-31', $from)) throw new HrConflictException('Rentang assignment bertabrakan dengan histori aktif.');
        $supervisor = !empty($input['supervisor_employee_id']) ? (int) $input['supervisor_employee_id'] : null;
        if ($supervisor === $employee) throw new HrValidationException('Karyawan tidak boleh menjadi atasan dirinya sendiri.');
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
}

<?php

declare(strict_types=1);

namespace app\HRD\Modules\ESS\Repositories;

final class EssRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    public function employeeForActor(int $actorId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, e.employment_type, e.employment_status, e.join_date,
                    a.nama, a.email, a.nomorPekerja, a.noTelepon, a.tempatLahir birth_place, a.tanggalLahir birth_date, a.foto,
                    a.alamat, a.kelurahan, a.kecamatan, a.kota, a.kodePos,
                    a.namaIbuKandung, a.namaAhliWaris, a.hubunganAhliWaris,
                    a.statusPerkawinan, a.statusTempatTinggal, a.jk, a.agama, a.pendidikan,
                    e.emergency_name, e.emergency_phone,
                    d.name department_name, p.name position_name, g.name grade_name, s.name schedule_name
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             LEFT JOIN hr_employee_assignments x ON x.id = (
                SELECT ax.id FROM hr_employee_assignments ax WHERE ax.employee_id = e.id
                AND ax.effective_from <= CURRENT_DATE()
                AND (ax.effective_until IS NULL OR ax.effective_until >= CURRENT_DATE())
                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
             )
             LEFT JOIN hr_departments d ON d.id = x.department_id
             LEFT JOIN hr_positions p ON p.id = x.position_id
             LEFT JOIN hr_grades g ON g.id = x.grade_id
             LEFT JOIN hr_work_schedules s ON s.id = x.schedule_id
             WHERE e.idAnggota = ? AND e.deleted_at IS NULL
               AND e.employment_status NOT IN (\'resigned\', \'retired\') LIMIT 1',
            $actorId
        ));
    }

    /**
     * Return the actor's own profile, including fields that should not be
     * included in the general ESS home/document employee summary.
     */
    public function profileForActor(int $actorId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, e.employment_type, e.employment_status, e.join_date,
                    e.bank_name, e.bank_account_number, e.bank_account_holder,
                    a.nama, a.email, a.nomorPekerja, a.noKTP, a.npwp, a.noTelepon,
                    a.tempatLahir birth_place, a.tanggalLahir birth_date, a.foto,
                    a.alamat, a.kelurahan, a.kecamatan, a.kota, a.kodePos,
                    a.namaIbuKandung, a.namaAhliWaris,
                    a.statusPerkawinan, a.statusTempatTinggal, a.jk, a.agama, a.pendidikan,
                    e.emergency_name, e.emergency_phone,
                    d.name department_name, p.name position_name, g.name grade_name, s.name schedule_name
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             LEFT JOIN hr_employee_assignments x ON x.id = (
                SELECT ax.id FROM hr_employee_assignments ax WHERE ax.employee_id = e.id
                AND ax.effective_from <= CURRENT_DATE()
                AND (ax.effective_until IS NULL OR ax.effective_until >= CURRENT_DATE())
                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
             )
             LEFT JOIN hr_departments d ON d.id = x.department_id
             LEFT JOIN hr_positions p ON p.id = x.position_id
             LEFT JOIN hr_grades g ON g.id = x.grade_id
             LEFT JOIN hr_work_schedules s ON s.id = x.schedule_id
             WHERE e.idAnggota = ? AND e.deleted_at IS NULL
               AND e.employment_status NOT IN (\'resigned\', \'retired\') LIMIT 1',
            $actorId
        ));
    }

    public function today(int $employeeId, string $date): ?object
    {
        return $this->first($this->connection->run(
            'SELECT work_date, check_in_at, check_out_at, status, late_minutes, early_leave_minutes, effective_work_minutes
             FROM hr_attendances WHERE employee_id = ? AND work_date = ? LIMIT 1',
            $employeeId,
            $date
        ));
    }

    /** @return list<object> */
    public function leaveBalances(int $employeeId, int $year): array
    {
        return $this->connection->run(
            'SELECT t.name, t.code, (b.opening + b.earned + b.adjusted - b.used - b.reserved) available
             FROM hr_leave_balances b JOIN hr_leave_types t ON t.id = b.leave_type_id
             WHERE b.employee_id = ? AND b.year = ? AND t.deleted_at IS NULL ORDER BY t.name',
            $employeeId,
            $year
        ) ?: [];
    }

    /** @return array<string, int> */
    public function activeRequestCounts(int $employeeId): array
    {
        return [
            'leave' => $this->count('SELECT COUNT(*) total FROM hr_leave_requests WHERE employee_id = ? AND status IN (\'submitted\', \'in_progress\', \'approved\')', $employeeId),
            'overtime' => $this->count('SELECT COUNT(*) total FROM hr_overtime_requests WHERE employee_id = ? AND status IN (\'submitted\', \'in_approval\', \'approved\')', $employeeId),
            'trip' => $this->count('SELECT COUNT(*) total FROM hr_business_trips WHERE employee_id = ? AND status IN (\'submitted\', \'in_approval\', \'approved\', \'ongoing\')', $employeeId),
        ];
    }

    public function latestPayroll(int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            "SELECT p.status, p.finalized_at, period.code period_code, period.payment_date
             FROM hr_payrolls p
             JOIN hr_payroll_periods period ON period.id = p.period_id AND period.status = 'finalized'
             JOIN hr_payroll_slips slip ON slip.payroll_id = p.id AND slip.status = 'final'
             JOIN hr_payroll_finalizations finalization ON finalization.id = slip.finalization_id
             WHERE p.employee_id = ? AND p.status = 'final'
             ORDER BY period.end_date DESC, p.id DESC LIMIT 1",
            $employeeId
        ));
    }

    private function count(string $sql, int $employeeId): int
    {
        return (int) ($this->first($this->connection->run($sql, $employeeId))->total ?? 0);
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}

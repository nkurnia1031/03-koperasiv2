<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Repositories;

final class LeaveRepository
{
    public function __construct(private readonly object $connection) {}

    public function employee(int $actorId): ?object { return $this->first($this->connection->run("SELECT e.* FROM hr_employees e WHERE e.idAnggota=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1", $actorId)); }
    public function type(string $code): ?object { return $this->first($this->connection->run('SELECT * FROM hr_leave_types WHERE code=? AND active=1 AND deleted_at IS NULL LIMIT 1', $code)); }
    public function activeTypes(): array { return $this->connection->run('SELECT id, code, name, category, requires_attachment, deducts_balance FROM hr_leave_types WHERE active=1 AND deleted_at IS NULL ORDER BY name') ?: []; }
    public function policy(int $typeId, string $employmentType, string $date): ?object { return $this->first($this->connection->run('SELECT * FROM hr_leave_policies WHERE leave_type_id=? AND active=1 AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?) AND (employment_type IS NULL OR employment_type=?) ORDER BY employment_type IS NOT NULL DESC, effective_from DESC LIMIT 1', $typeId, $date, $date, $employmentType)); }
    public function balance(int $employeeId, int $typeId, int $year, bool $lock=false): ?object { $sql='SELECT * FROM hr_leave_balances WHERE employee_id=? AND leave_type_id=? AND year=? LIMIT 1'; if ($lock) $sql.=' FOR UPDATE'; return $this->first($this->connection->run($sql, $employeeId, $typeId, $year)); }
    public function overlaps(int $employeeId, string $start, string $end): bool { return !empty($this->connection->run("SELECT id FROM hr_leave_requests WHERE employee_id=? AND status IN ('submitted','in_progress','approved') AND start_date<=? AND end_date>=? LIMIT 1", $employeeId, $end, $start)); }
    public function requests(int $employeeId): array { return $this->connection->run('SELECT r.*, t.name type_name FROM hr_leave_requests r JOIN hr_leave_types t ON t.id=r.leave_type_id WHERE r.employee_id=? ORDER BY r.start_date DESC, r.id DESC LIMIT 50', $employeeId) ?: []; }
    public function permissions(int $employeeId): array { return $this->connection->run('SELECT * FROM hr_permission_requests WHERE employee_id=? ORDER BY permission_date DESC, id DESC LIMIT 50', $employeeId) ?: []; }
    public function permissionOverlaps(int $employeeId, string $date): bool { return !empty($this->connection->run("SELECT id FROM hr_permission_requests WHERE employee_id=? AND permission_date=? AND status IN ('submitted','in_progress','approved') LIMIT 1", $employeeId, $date)); }
    public function findPermission(int $id, int $employeeId, bool $lock=false): ?object { $sql='SELECT * FROM hr_permission_requests WHERE id=? AND employee_id=? LIMIT 1'; if ($lock) $sql.=' FOR UPDATE'; return $this->first($this->connection->run($sql, $id, $employeeId)); }
    public function findRequest(int $id, int $employeeId, bool $lock=false): ?object { $sql='SELECT r.*, t.deducts_balance FROM hr_leave_requests r JOIN hr_leave_types t ON t.id=r.leave_type_id WHERE r.id=? AND r.employee_id=? LIMIT 1'; if ($lock) $sql.=' FOR UPDATE'; return $this->first($this->connection->run($sql, $id, $employeeId)); }
    public function workday(string $date, ?int $locationId): bool
    {
        $holiday = $this->connection->run('SELECT id FROM hr_holidays WHERE holiday_date=? AND active=1 AND deleted_at IS NULL AND (location_id IS NULL OR location_id=?) LIMIT 1', $date, $locationId);
        if (!empty($holiday)) return false;
        $weekday = (int) (new \DateTimeImmutable($date))->format('N');
        if ($locationId === null) return $weekday <= 5;
        return $weekday <= 5;
    }
    private function first(mixed $rows): ?object { $row=is_array($rows)?($rows[0]??null):null; return is_object($row)?$row:(is_array($row)?(object)$row:null); }
}

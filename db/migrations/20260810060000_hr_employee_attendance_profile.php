<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrEmployeeAttendanceProfile extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
ALTER TABLE hr_employees
    ADD COLUMN employment_type ENUM('permanent','contract','intern') NOT NULL DEFAULT 'permanent' AFTER employee_number,
    ADD COLUMN bpjs_health_number VARCHAR(80) NULL AFTER tax_status,
    ADD COLUMN bpjs_employment_number VARCHAR(80) NULL AFTER bpjs_health_number,
    ADD COLUMN bank_name VARCHAR(120) NULL AFTER bpjs_employment_number,
    ADD COLUMN bank_account_number VARCHAR(100) NULL AFTER bank_name,
    ADD COLUMN bank_account_holder VARCHAR(160) NULL AFTER bank_account_number,
    ADD COLUMN base_salary DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER bank_account_holder,
    ADD COLUMN fixed_allowance DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER base_salary,
    ADD COLUMN other_allowance DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER fixed_allowance
SQL);

        $this->execute(<<<'SQL'
UPDATE hr_employees
SET employment_type = CASE
        WHEN employment_status = 'intern' THEN 'intern'
        WHEN employment_status IN ('contract', 'probation') THEN 'contract'
        ELSE 'permanent'
    END,
    employment_status = CASE
        WHEN employment_status IN ('intern', 'contract', 'probation') THEN 'active'
        ELSE employment_status
    END
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE hr_attendances
    ADD COLUMN scheduled_start_at DATETIME NULL AFTER schedule_snapshot,
    ADD COLUMN scheduled_end_at DATETIME NULL AFTER scheduled_start_at,
    ADD COLUMN break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER scheduled_end_at,
    ADD COLUMN late_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN early_leave_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER late_minutes,
    ADD COLUMN effective_work_minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER work_minutes,
    ADD COLUMN overtime_evidence_minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER effective_work_minutes
SQL);
        $this->execute('UPDATE hr_attendances SET effective_work_minutes = work_minutes WHERE effective_work_minutes = 0 AND work_minutes > 0');

        $this->execute(<<<'SQL'
ALTER TABLE hr_attendance_logs
    ADD COLUMN photo_path VARCHAR(500) NULL AFTER accuracy_meter,
    ADD COLUMN geofence_status VARCHAR(30) NOT NULL DEFAULT 'not_configured' AFTER photo_path,
    ADD COLUMN distance_meter DECIMAL(10,2) NULL AFTER geofence_status,
    ADD COLUMN device_id_hash CHAR(64) NULL AFTER user_agent_hash,
    ADD COLUMN qr_action VARCHAR(20) NULL AFTER device_id_hash
SQL);

        foreach (range(1, 7) as $rank) {
            $code = (string) $rank;
            $this->execute(
                'INSERT INTO hr_grades (code, name, sort_order, active) VALUES (?, ?, ?, 1) '
                . 'ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order)',
                [$code, 'Grade ' . $code, $rank]
            );
        }

        $this->execute(<<<'SQL'
INSERT INTO hr_work_schedules
    (code, name, start_time, end_time, break_minutes, tolerance_minutes, crosses_midnight, active)
VALUES ('NORMAL-0800', 'Jadwal Normal Senin-Jumat', '08:00:00', '17:00:00', 60, 10, 0, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name), start_time = VALUES(start_time), end_time = VALUES(end_time),
    break_minutes = VALUES(break_minutes), tolerance_minutes = VALUES(tolerance_minutes), active = 1
SQL);

        $this->execute(<<<'SQL'
INSERT INTO hr_schedule_days (schedule_id, weekday, is_workday, start_time, end_time, break_minutes)
SELECT s.id, d.weekday, 1, '08:00:00', '17:00:00', 60
FROM hr_work_schedules s
JOIN (SELECT 1 weekday UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) d
WHERE s.code = 'NORMAL-0800'
ON DUPLICATE KEY UPDATE is_workday = 1, start_time = VALUES(start_time), end_time = VALUES(end_time), break_minutes = VALUES(break_minutes)
SQL);

        $this->execute(<<<'SQL'
INSERT INTO hr_employee_assignments
    (employee_id, schedule_id, effective_from, employment_type, status)
SELECT e.id, s.id, COALESCE(e.join_date, CURRENT_DATE()), e.employment_type, e.employment_status
FROM hr_employees e
JOIN hr_work_schedules s ON s.code = 'NORMAL-0800'
WHERE e.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM hr_employee_assignments a
      WHERE a.employee_id = e.id
        AND a.effective_from <= CURRENT_DATE()
        AND (a.effective_until IS NULL OR a.effective_until >= CURRENT_DATE())
  )
SQL);
    }

    public function down(): void
    {
        $this->execute(<<<'SQL'
ALTER TABLE hr_attendance_logs
    DROP COLUMN qr_action,
    DROP COLUMN device_id_hash,
    DROP COLUMN distance_meter,
    DROP COLUMN geofence_status,
    DROP COLUMN photo_path
SQL);
        $this->execute(<<<'SQL'
ALTER TABLE hr_attendances
    DROP COLUMN overtime_evidence_minutes,
    DROP COLUMN effective_work_minutes,
    DROP COLUMN early_leave_minutes,
    DROP COLUMN late_minutes,
    DROP COLUMN break_minutes,
    DROP COLUMN scheduled_end_at,
    DROP COLUMN scheduled_start_at
SQL);
        $this->execute(<<<'SQL'
ALTER TABLE hr_employees
    DROP COLUMN other_allowance,
    DROP COLUMN fixed_allowance,
    DROP COLUMN base_salary,
    DROP COLUMN bank_account_holder,
    DROP COLUMN bank_account_number,
    DROP COLUMN bank_name,
    DROP COLUMN bpjs_employment_number,
    DROP COLUMN bpjs_health_number,
    DROP COLUMN employment_type
SQL);

        $this->execute(<<<'SQL'
DELETE d FROM hr_schedule_days d
JOIN hr_work_schedules s ON s.id = d.schedule_id
WHERE s.code = 'NORMAL-0800'
  AND NOT EXISTS (SELECT 1 FROM hr_employee_assignments a WHERE a.schedule_id = s.id)
  AND NOT EXISTS (SELECT 1 FROM hr_attendances a WHERE a.schedule_id = s.id)
SQL);
        $this->execute(<<<'SQL'
DELETE s FROM hr_work_schedules s
WHERE s.code = 'NORMAL-0800'
  AND NOT EXISTS (SELECT 1 FROM hr_employee_assignments a WHERE a.schedule_id = s.id)
  AND NOT EXISTS (SELECT 1 FROM hr_attendances a WHERE a.schedule_id = s.id)
SQL);
        $this->execute(<<<'SQL'
DELETE g FROM hr_grades g
WHERE g.code IN ('1','2','3','4','5','6','7')
  AND NOT EXISTS (SELECT 1 FROM hr_employee_assignments a WHERE a.grade_id = g.id)
SQL);
    }
}

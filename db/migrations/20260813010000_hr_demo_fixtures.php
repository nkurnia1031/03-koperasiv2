<?php

declare(strict_types=1);

/**
 * Synthetic HRIS data for local/demo environments.
 *
 * The seed is deliberately opt-in in every environment. Production must be
 * able to apply all schema migrations without receiving synthetic UAT accounts
 * or demo transactions.
 *
 * When enabled, missing UAT accounts are created as non-member demo accounts.
 * Existing non-member UAT accounts are reused; member accounts are rejected to
 * preserve the conflict-of-interest boundary. Every synthetic row uses a DEMO
 * marker and can be removed safely with `phinx rollback -e development` for
 * this migration. Demo accounts are retained on rollback because they may have
 * been used after provisioning.
 */
final class HrDemoFixtures extends \Phinx\Migration\AbstractMigration
{
    private const PREFIX = 'DEMO-';

    public function up(): void
    {
        if (!$this->demoFixturesEnabled()) {
            return;
        }

        $this->assertPrerequisites();
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_demo_fixture_registry (
    fixture_key VARCHAR(120) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fixture_key),
    KEY idx_hr_demo_fixture_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute('START TRANSACTION');
        try {
            $this->seedMasters();
            $this->seedDemoAccounts();
            $this->seedAttendance();
            $this->seedLeaveAndPermission();
            $this->seedOvertime();
            $this->seedBusinessTrips();
            $this->seedPayroll();
            $this->seedWorkflowInbox();
            $this->seedNotificationsAndAudit();
            $this->execute('COMMIT');
        } catch (Throwable $exception) {
            $this->execute('ROLLBACK');
            throw $exception;
        }
    }

    public function down(): void
    {
        if (!$this->tableExists('hr_demo_fixture_registry')) {
            return;
        }

        $this->execute('START TRANSACTION');
        try {
            $this->execute("DELETE FROM hr_leave_days WHERE request_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='leave_request')");
            $this->execute("DELETE FROM hr_leave_requests WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='leave_request')");
            $this->execute("DELETE FROM hr_permission_requests WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='permission_request')");
            $this->execute("DELETE FROM hr_leave_balances WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='leave_balance')");

            $this->execute("DELETE FROM hr_overtime_calculations WHERE overtime_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='overtime_request')");
            $this->execute("DELETE FROM hr_overtime_requests WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='overtime_request')");
            $this->execute("DELETE FROM hr_overtime_orders WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='overtime_order')");

            $this->execute("DELETE FROM hr_attendance_logs WHERE attendance_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='attendance')");
            $this->execute("DELETE FROM hr_attendances WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='attendance')");

            $this->execute("DELETE FROM hr_business_trip_expenses WHERE settlement_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='settlement')");
            $this->execute("DELETE FROM hr_business_trip_settlement_history WHERE settlement_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='settlement')");
            $this->execute("DELETE FROM hr_business_trip_settlements WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='settlement')");
            $this->execute("DELETE FROM hr_business_trip_routes WHERE trip_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='business_trip')");
            $this->execute("DELETE FROM hr_business_trip_cost_plans WHERE trip_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='business_trip')");
            $this->execute("DELETE FROM hr_business_trips WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='business_trip')");

            $this->execute("DELETE FROM hr_approval_decisions WHERE request_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='approval_request')");
            $this->execute("DELETE FROM hr_approval_requests WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='approval_request')");

            $this->execute("DELETE FROM hr_payroll_input_snapshots WHERE payroll_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='payroll')");
            $this->execute("DELETE FROM hr_payroll_details WHERE payroll_id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='payroll')");
            $this->execute("DELETE FROM hr_payrolls WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='payroll')");
            $this->execute("DELETE FROM hr_payroll_periods WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='payroll_period')");
            $this->execute("DELETE FROM hr_payroll_policies WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='payroll_policy')");
            $this->execute("DELETE FROM hr_employee_compensations WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='compensation')");

            $this->execute("DELETE FROM hr_notifications WHERE title LIKE 'Demo HRIS:%'");
            $this->execute("DELETE FROM hr_outbox_events WHERE event_name='hr.demo.fixture.seeded'");
            $this->execute("DELETE FROM hr_audit_logs WHERE event_name='hr.demo.fixture.seeded'");

            $this->execute("DELETE ar FROM hr_account_roles ar JOIN hr_demo_fixture_registry r ON r.entity_id=ar.id WHERE r.entity_type='account_role'");
            $this->execute("DELETE ea FROM hr_employee_assignments ea JOIN hr_demo_fixture_registry r ON r.entity_id=ea.id WHERE r.entity_type='assignment'");
            $this->execute("DELETE FROM hr_employees WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='employee')");
            $this->execute("DELETE FROM verifikasi WHERE idVerifikasi IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='verification')");

            $this->execute("DELETE sd FROM hr_schedule_days sd JOIN hr_demo_fixture_registry r ON r.entity_id=sd.schedule_id WHERE r.entity_type='schedule'");
            $this->execute("DELETE FROM hr_work_schedules WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='schedule')");
            $this->execute("DELETE FROM hr_work_locations WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='location')");
            $this->execute("DELETE FROM hr_positions WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='position')");
            $this->execute("DELETE FROM hr_departments WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='department')");
            $this->execute("DELETE FROM hr_grades WHERE id IN (SELECT entity_id FROM hr_demo_fixture_registry WHERE entity_type='grade')");
            $this->execute('DROP TABLE hr_demo_fixture_registry');
            $this->execute('COMMIT');
        } catch (Throwable $exception) {
            $this->execute('ROLLBACK');
            throw $exception;
        }
    }

    private function assertPrerequisites(): void
    {
        foreach (['hr_employees', 'hr_work_schedules', 'hr_leave_types', 'hr_overtime_rules', 'hr_workflow_definitions', 'hr_payroll_policies'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Fixture demo membutuhkan tabel {$table}. Jalankan migration HRD terlebih dahulu.");
            }
        }
        foreach (['anggota', 'verifikasi', 'hr_roles', 'hr_account_roles', 'hr_employee_assignments'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Fixture demo membutuhkan tabel {$table}. Jalankan migration HRD terlebih dahulu.");
            }
        }
    }

    private function demoFixturesEnabled(): bool
    {
        $configured = $this->environmentValue('HRD_DEMO_FIXTURES_ENABLED');
        return $configured !== '' && filter_var($configured, FILTER_VALIDATE_BOOLEAN);
    }

    private function environmentValue(string $key, string $default = ''): string
    {
        $value = $_ENV[$key] ?? getenv($key);
        if (!is_string($value) || trim($value) === '') {
            return $default;
        }

        return trim($value, " \t\n\r\0\x0B'\"");
    }

    private function seedDemoAccounts(): void
    {
        $actorId = $this->adminActorId();
        $scheduleId = $this->idBy("SELECT id FROM hr_work_schedules WHERE code='DEMO-0800' AND deleted_at IS NULL LIMIT 1");

        foreach ($this->demoAccountDefinitions() as $definition) {
            $accountId = $this->ensureDemoAccount($definition);
            $this->ensureDemoVerification($accountId, $actorId, $definition['key']);
            $employeeId = $this->ensureDemoEmployee($accountId, $definition);
            $this->ensureDemoAssignment($employeeId, $scheduleId, $definition['join_date'], $definition['key']);
            $this->ensureDemoRole($accountId, 'employee', $actorId, $definition['key']);
            $this->ensureDemoRole($accountId, $definition['role'], $actorId, $definition['key']);
        }
    }

    /** @return list<array{key:string,role:string,name:string,worker_number:string,employee_number:string,email:string,join_date:string}> */
    private function demoAccountDefinitions(): array
    {
        $roles = [
            ['employee', 'Karyawan'],
            ['manager', 'Manager'],
            ['ketua', 'Ketua'],
            ['bendahara', 'Bendahara'],
            ['payroll_admin', 'Admin Payroll'],
            ['auditor', 'Auditor'],
        ];
        $definitions = [];
        foreach ($roles as [$role, $label]) {
            $key = strtoupper(str_replace('_', '-', $role));
            $definitions[] = [
                'key' => $key,
                'role' => $role,
                'name' => 'UAT ' . $label,
                'worker_number' => 'UAT-' . $key,
                'employee_number' => 'UAT-EMP-' . $key,
                'email' => 'uat.' . strtolower(str_replace('-', '.', $key)) . '@example.invalid',
                'join_date' => '2026-01-01',
            ];
        }
        return $definitions;
    }

    /** @param array{key:string,role:string,name:string,worker_number:string,employee_number:string,email:string,join_date:string} $definition */
    private function ensureDemoAccount(array $definition): int
    {
        $statement = $this->query('SELECT idAnggota, noAnggota FROM anggota WHERE nomorPekerja='.$this->quote($definition['worker_number']).' LIMIT 1');
        $row = $statement->fetch();
        if (is_array($row)) {
            if ($row['noAnggota'] !== null) {
                throw new RuntimeException('Konflik kepentingan: akun '.$definition['worker_number'].' sudah merupakan anggota koperasi.');
            }
            return (int) $row['idAnggota'];
        }

        $now = date('Y-m-d H:i:s');
        $password = bin2hex(random_bytes(32));
        $this->execute(
            'INSERT INTO anggota (noAnggota,nama,email,nomorPekerja,password,level,created_at,updated_at) VALUES (NULL,?,?,?,?,?,?,?)',
            [$definition['name'], $definition['email'], $definition['worker_number'], password_hash($password, PASSWORD_DEFAULT), 'Karyawan', $now, $now]
        );
        $accountId = (int) $this->getAdapter()->getConnection()->lastInsertId();
        $this->record('DEMO-ACCOUNT-'.$definition['key'], 'account', $accountId);
        return $accountId;
    }

    private function adminActorId(): int
    {
        $id = $this->query("SELECT idAnggota FROM anggota WHERE LOWER(level)='admin' ORDER BY idAnggota LIMIT 1")->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('Akun Admin diperlukan untuk membuat audit dan role fixture demo.');
        }
        return (int) $id;
    }

    private function ensureDemoVerification(int $accountId, int $actorId, string $key): void
    {
        $existing = $this->query("SELECT idVerifikasi FROM verifikasi WHERE idAnggota={$accountId} LIMIT 1")->fetchColumn();
        if ($existing !== false) return;
        $now = date('Y-m-d H:i:s');
        $this->execute('INSERT INTO verifikasi (idAnggota,oleh,created_at,updated_at) VALUES (?,?,?,?)', [$accountId, $actorId, $now, $now]);
        $id = (int) $this->getAdapter()->getConnection()->lastInsertId();
        $this->record('DEMO-VERIFICATION-'.$key, 'verification', $id);
    }

    /** @param array{key:string,role:string,name:string,worker_number:string,employee_number:string,email:string,join_date:string} $definition */
    private function ensureDemoEmployee(int $accountId, array $definition): int
    {
        $statement = $this->query("SELECT id, deleted_at FROM hr_employees WHERE idAnggota={$accountId} LIMIT 1");
        $row = $statement->fetch();
        if (is_array($row)) {
            if ($row['deleted_at'] !== null) {
                throw new RuntimeException('Employee fixture terarsip, pemulihan manual diperlukan: '.$definition['key']);
            }
            return (int) $row['id'];
        }

        $this->execute('INSERT INTO hr_employees (idAnggota,employee_number,employment_status,join_date) VALUES (?,?,?,?)', [$accountId, $definition['employee_number'], 'active', $definition['join_date']]);
        $employeeId = (int) $this->getAdapter()->getConnection()->lastInsertId();
        $this->record('DEMO-EMPLOYEE-'.$definition['key'], 'employee', $employeeId);
        return $employeeId;
    }

    private function ensureDemoAssignment(int $employeeId, int $scheduleId, string $effectiveFrom, string $key): void
    {
        $existing = $this->query("SELECT id FROM hr_employee_assignments WHERE employee_id={$employeeId} AND effective_until IS NULL LIMIT 1")->fetchColumn();
        if ($existing !== false) return;
        $this->execute('INSERT INTO hr_employee_assignments (employee_id,schedule_id,effective_from,employment_type,status) VALUES (?,?,?,\'permanent\',\'active\')', [$employeeId, $scheduleId, $effectiveFrom]);
        $assignmentId = (int) $this->getAdapter()->getConnection()->lastInsertId();
        $this->record('DEMO-ASSIGNMENT-'.$key, 'assignment', $assignmentId);
    }

    private function ensureDemoRole(int $accountId, string $roleCode, int $actorId, string $key): void
    {
        $roleId = $this->idBy("SELECT id FROM hr_roles WHERE code=".$this->quote($roleCode)." AND is_active=1 AND deleted_at IS NULL LIMIT 1");
        $existing = $this->query("SELECT id FROM hr_account_roles WHERE idAnggota={$accountId} AND role_id={$roleId} AND effective_until IS NULL LIMIT 1")->fetchColumn();
        if ($existing !== false) return;
        $this->execute('INSERT INTO hr_account_roles (idAnggota,role_id,effective_from,effective_until,assigned_by) VALUES (?,?,CURRENT_DATE(),NULL,?)', [$accountId, $roleId, $actorId]);
        $assignmentId = (int) $this->getAdapter()->getConnection()->lastInsertId();
        $this->record('DEMO-ROLE-'.$key.'-'.$roleCode, 'account_role', $assignmentId);
    }

    private function seedMasters(): void
    {
        $department = $this->master('department', 'DEMO-HRD', "INSERT INTO hr_departments(code,name,active) VALUES ('DEMO-HRD','Demo Human Resources',1)");
        $this->master('grade', 'DEMO-G1', "INSERT INTO hr_grades(code,name,sort_order,active) VALUES ('DEMO-G1','Demo Grade 1',1,1)");
        $this->master('position', 'DEMO-STAFF', "INSERT INTO hr_positions(code,name,department_id,level_rank,active) VALUES ('DEMO-STAFF','Staff Demo',{$department},1,1)");
        $this->master('location', 'DEMO-KJPPT', "INSERT INTO hr_work_locations(code,name,address,latitude,longitude,geofence_radius_meter,timezone,active) VALUES ('DEMO-KJPPT','Kantor Demo KJPPT','Kantor pusat KJPPT',1.4927000,103.7414000,250,'Asia/Jakarta',1)");
        $schedule = $this->master('schedule', 'DEMO-0800', "INSERT INTO hr_work_schedules(code,name,start_time,end_time,break_minutes,tolerance_minutes,crosses_midnight,active) VALUES ('DEMO-0800','Demo Senin-Jumat','08:00:00','17:00:00',60,10,0,1)");
        for ($weekday = 1; $weekday <= 5; $weekday++) {
            $this->execute('INSERT IGNORE INTO hr_schedule_days(schedule_id,weekday,is_workday,start_time,end_time,break_minutes) VALUES (?,?,?,?,?,?)', [$schedule, $weekday, 1, '08:00:00', '17:00:00', 60]);
        }
    }

    private function seedAttendance(): void
    {
        $today = $this->today();
        $now = date('Y-m-d H:i:s');
        $employees = $this->demoEmployees();
        $states = [
            'EMPLOYEE' => ['08:12:00', '17:00:00', 'present', 12, 0, 465, 465, 120],
            'MANAGER' => ['08:00:00', '17:00:00', 'present', 0, 0, 480, 480, 0],
            'KETUA' => ['08:05:00', '16:45:00', 'present', 5, 15, 460, 460, 0],
            'BENDAHARA' => [null, null, 'absent', 0, 0, 0, 0, 0],
            'PAYROLL-ADMIN' => ['08:03:00', '17:00:00', 'present', 3, 0, 477, 477, 0],
            'AUDITOR' => [null, null, 'absent', 0, 0, 0, 0, 0],
        ];
        foreach ($states as $suffix => $state) {
            if (!isset($employees[$suffix]) || $this->registryId('attendance', 'DEMO-ATT-'.$suffix)) continue;
            $schedule = $this->idBy("SELECT id FROM hr_work_schedules WHERE code='DEMO-0800' LIMIT 1");
            $in = $state[0] ? $today.' '.$state[0] : null;
            $out = $state[1] ? $today.' '.$state[1] : null;
            $this->execute('INSERT INTO hr_attendances(employee_id,work_date,schedule_id,schedule_snapshot,scheduled_start_at,scheduled_end_at,break_minutes,check_in_at,check_out_at,status,late_minutes,early_leave_minutes,work_minutes,effective_work_minutes,overtime_evidence_minutes,calculation_version) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$employees[$suffix], $today, $schedule, json_encode(['code'=>'DEMO-0800','start'=>'08:00','end'=>'17:00','break_minutes'=>60]), $today.' 08:00:00', $today.' 17:00:00', 60, $in, $out, $state[2], $state[3], $state[4], $state[5], $state[6], $state[7], 'demo-2026.08']);
            $attendance = (int) $this->query("SELECT id FROM hr_attendances WHERE employee_id={$employees[$suffix]} AND work_date='{$today}' LIMIT 1")->fetchColumn();
            $this->record('DEMO-ATT-'.$suffix, 'attendance', $attendance);
            if ($in) $this->execute('INSERT INTO hr_attendance_logs(attendance_id,event,server_at,device_at,latitude,longitude,accuracy_meter,source,actor_id,ip_address,user_agent_hash,device_id_hash,metadata) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', [$attendance, 'check_in', $in, $in, 1.4927000, 103.7414000, 12, 'demo_seed', $this->accountFor($suffix), '127.0.0.1', hash('sha256', 'demo-browser'), hash('sha256', 'demo-device-'.$suffix), json_encode(['fixture'=>true])]);
            if ($out) $this->execute('INSERT INTO hr_attendance_logs(attendance_id,event,server_at,device_at,latitude,longitude,accuracy_meter,source,actor_id,ip_address,user_agent_hash,device_id_hash,metadata) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', [$attendance, 'check_out', $out, $out, 1.4927000, 103.7414000, 12, 'demo_seed', $this->accountFor($suffix), '127.0.0.1', hash('sha256', 'demo-browser'), hash('sha256', 'demo-device-'.$suffix), json_encode(['fixture'=>true])]);
        }
    }

    private function seedLeaveAndPermission(): void
    {
        $employee = $this->demoEmployees()['EMPLOYEE'];
        $annual = $this->idBy("SELECT id FROM hr_leave_types WHERE code='annual' LIMIT 1");
        $balanceEmployee = $this->demoEmployees()['MANAGER'];
        if (!$this->registryId('leave_balance', 'DEMO-BALANCE-MANAGER')) {
            $this->execute('INSERT INTO hr_leave_balances(employee_id,leave_type_id,year,opening,earned,used,reserved,adjusted,version) VALUES (?,?,?,?,?,?,?,?,?)', [$balanceEmployee, $annual, (int) date('Y'), 12, 0, 2, 0, 0, 1]);
            $this->record('DEMO-BALANCE-MANAGER', 'leave_balance', (int) $this->query("SELECT id FROM hr_leave_balances WHERE employee_id={$balanceEmployee} AND leave_type_id={$annual} AND year=".(int)date('Y')." LIMIT 1")->fetchColumn());
        }
        if (!$this->registryId('leave_request', 'DEMO-LEAVE-APPROVED')) {
            $today = $this->today();
            $this->execute('INSERT INTO hr_leave_requests(employee_id,leave_type_id,start_date,end_date,requested_days,reason,status,submitted_at) VALUES (?,?,?,?,?,?,?,?)', [$employee, $annual, $today, date('Y-m-d', strtotime($today.' +1 day')), 2, 'DEMO-LEAVE-APPROVED: cuti demo untuk dashboard', 'approved', date('Y-m-d H:i:s')]);
            $id = (int) $this->query('SELECT id FROM hr_leave_requests WHERE reason LIKE \'DEMO-LEAVE-APPROVED:%\' ORDER BY id DESC LIMIT 1')->fetchColumn();
            $this->record('DEMO-LEAVE-APPROVED', 'leave_request', $id);
            $this->execute('INSERT INTO hr_leave_days(`request_id`,`leave_date`,`portion`,`minutes`) VALUES (?,?,?,?),(?,?,?,?)', [$id, $today, 'full', 480, $id, date('Y-m-d', strtotime($today.' +1 day')), 'full', 480]);
        }
        if (!$this->registryId('leave_request', 'DEMO-LEAVE-PENDING')) {
            $today = $this->today();
            $sick = $this->idBy("SELECT id FROM hr_leave_types WHERE code='sick' LIMIT 1");
            $start = date('Y-m-d', strtotime($today.' +3 day'));
            $end = date('Y-m-d', strtotime($today.' +3 day'));
            $this->execute('INSERT INTO hr_leave_requests(employee_id,leave_type_id,start_date,end_date,requested_days,reason,status,submitted_at) VALUES (?,?,?,?,?,?,?,?)', [$employee, $sick, $start, $end, 1, 'DEMO-LEAVE-PENDING: cuti sakit contoh untuk inbox approval', 'in_progress', date('Y-m-d H:i:s')]);
            $id = (int) $this->query("SELECT id FROM hr_leave_requests WHERE reason LIKE 'DEMO-LEAVE-PENDING:%' ORDER BY id DESC LIMIT 1")->fetchColumn();
            $this->record('DEMO-LEAVE-PENDING', 'leave_request', $id);
        }
        if (!$this->registryId('permission_request', 'DEMO-PERMISSION-LATE')) {
            $today = $this->today();
            $this->execute('INSERT INTO hr_permission_requests(employee_id,kind,permission_date,start_at,end_at,reason,status,submitted_at) VALUES (?,?,?,?,?,?,?,?)', [$employee, 'late', $today, $today.' 08:00:00', $today.' 09:00:00', 'DEMO-PERMISSION-LATE: izin terlambat untuk contoh', 'submitted', date('Y-m-d H:i:s')]);
            $id = (int) $this->query("SELECT id FROM hr_permission_requests WHERE reason LIKE 'DEMO-PERMISSION-LATE:%' ORDER BY id DESC LIMIT 1")->fetchColumn();
            $this->record('DEMO-PERMISSION-LATE', 'permission_request', $id);
        }
    }

    private function seedOvertime(): void
    {
        $employee = $this->demoEmployees()['EMPLOYEE'];
        if ($this->registryId('overtime_order', 'DEMO-OT-ORDER')) return;
        $today = $this->today();
        $this->execute('INSERT INTO hr_overtime_orders(order_number,employee_id,work_date,description,issued_by,status) VALUES (?,?,?,?,?,?)', ['DEMO-OT-ORDER', $employee, $today, 'DEMO-OT-ORDER: penyelesaian laporan bulanan', $this->accountFor('MANAGER'), 'approved']);
        $order = (int) $this->query("SELECT id FROM hr_overtime_orders WHERE order_number='DEMO-OT-ORDER' LIMIT 1")->fetchColumn();
        $this->record('DEMO-OT-ORDER', 'overtime_order', $order);
        $attendance = $this->registryId('attendance', 'DEMO-ATT-EMPLOYEE');
        $this->execute('INSERT INTO hr_overtime_requests(request_number,employee_id,order_id,work_date,planned_start,planned_end,actual_minutes,reason,project,evidence_notes,attendance_id,status,submitted_at,approved_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', ['DEMO-OT-REQUEST', $employee, $order, $today, $today.' 17:00:00', $today.' 19:00:00', 120, 'DEMO-OT-REQUEST: lembur contoh untuk laporan', 'Dashboard demo', 'Bukti absensi demo 120 menit', $attendance, 'approved', date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
        $request = (int) $this->query("SELECT id FROM hr_overtime_requests WHERE request_number='DEMO-OT-REQUEST' LIMIT 1")->fetchColumn();
        $this->record('DEMO-OT-REQUEST', 'overtime_request', $request);
        $this->execute('INSERT INTO hr_overtime_calculations(overtime_id,rule_snapshot,eligible_minutes,base_amount,amount,calculated_at,calculation_version) VALUES (?,?,?,?,?,?,?)', [$request, json_encode(['fixture'=>'DEMO','multiplier'=>1.5]), 120, 150000, 225000, date('Y-m-d H:i:s'), 'demo-2026.08']);
    }

    private function seedBusinessTrips(): void
    {
        $employee = $this->demoEmployees()['EMPLOYEE'];
        if ($this->registryId('business_trip', 'DEMO-TRIP-ONGOING')) return;
        $today = $this->today();
        $end = date('Y-m-d', strtotime($today.' +2 day'));
        $this->execute('INSERT INTO hr_business_trips(trip_number,trip_name,employee_id,purpose,trip_type,route_type,start_date,end_date,origin,destination,transport_mode,transport_land,hotel_plan,status,advance_amount,approved_at,claim_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', ['DEMO-TRIP-ONGOING','Dinas Klien Demo',$employee,'DEMO-TRIP-ONGOING: kunjungan kerja contoh','domestic','single',$today,$end,'KJPPT','Kantor Mitra Demo','Darat','Mobil operasional','Hotel Demo','ongoing',500000,date('Y-m-d H:i:s'),'not_ready']);
        $trip = (int) $this->query("SELECT id FROM hr_business_trips WHERE trip_number='DEMO-TRIP-ONGOING' LIMIT 1")->fetchColumn();
        $this->record('DEMO-TRIP-ONGOING', 'business_trip', $trip);
        $this->execute('INSERT INTO hr_business_trip_routes(trip_id,sequence_no,origin,destination,transport_mode,distance_km) VALUES (?,?,?,?,?,?)', [$trip, 1, 'KJPPT', 'Kantor Mitra Demo', 'Darat', 18.5]);
        $this->execute('INSERT INTO hr_business_trip_cost_plans(trip_id,expense_type,description,quantity,unit_amount,planned_amount) VALUES (?,?,?,?,?,?)', [$trip, 'transport', 'Transport lokal demo', 1, 150000, 150000]);

            $this->execute('INSERT INTO hr_business_trips(trip_number,trip_name,employee_id,purpose,trip_type,route_type,start_date,end_date,origin,destination,transport_mode,transport_land,status,advance_amount,approved_at,completed_at,claim_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', ['DEMO-TRIP-SETTLED','Settlement Demo',$employee,'DEMO-TRIP-SETTLED: contoh settlement terverifikasi','domestic','single',date('Y-m-d', strtotime($today.' -10 day')),date('Y-m-d', strtotime($today.' -9 day')),'KJPPT','Kantor Cabang Demo','Darat','Mobil operasional','settled',300000,date('Y-m-d H:i:s', strtotime($today.' -10 day')),date('Y-m-d H:i:s', strtotime($today.' -9 day')),'verified']);
        $settled = (int) $this->query("SELECT id FROM hr_business_trips WHERE trip_number='DEMO-TRIP-SETTLED' LIMIT 1")->fetchColumn();
        $this->record('DEMO-TRIP-SETTLED', 'business_trip', $settled);
        $this->execute('INSERT INTO hr_business_trip_settlements(trip_id,submitted_at,verified_by,verified_at,total_expense,advance_amount,payable_to_employee,refundable_by_employee,status,note) VALUES (?,?,?,?,?,?,?,?,?,?)', [$settled, date('Y-m-d H:i:s', strtotime($today.' -8 day')), $this->accountFor('BENDAHARA'), date('Y-m-d H:i:s', strtotime($today.' -7 day')), 275000, 300000, 0, 25000, 'verified', 'DEMO settlement terverifikasi; refund Rp25.000']);
        $settlement = (int) $this->query("SELECT id FROM hr_business_trip_settlements WHERE trip_id={$settled} LIMIT 1")->fetchColumn();
        $this->record('DEMO-SETTLED', 'settlement', $settlement);
        $this->execute('INSERT INTO hr_business_trip_expenses(settlement_id,expense_type,description,quantity,unit_amount,total_amount,currency,receipt_path,occurred_on) VALUES (?,?,?,?,?,?,?,?,?),(?,?,?,?,?,?,?,?,?)', [$settlement, 'transport', 'Tiket perjalanan demo', 1, 200000, 200000, 'IDR', 'demo://receipt/transport', date('Y-m-d', strtotime($today.' -10 day')), $settlement, 'meal', 'Konsumsi perjalanan demo', 1, 75000, 75000, 'IDR', 'demo://receipt/meal', date('Y-m-d', strtotime($today.' -9 day'))]);
    }

    private function seedPayroll(): void
    {
        $policyKey = 'DEMO-PAY-POLICY';
        if (!$this->registryId('payroll_policy', $policyKey)) {
            $config = json_encode(['production_enabled'=>false,'finalization_enabled'=>false,'bpjs'=>['enabled'=>true,'health_employee_rate'=>1,'health_wage_cap'=>12000000],'pph21'=>['enabled'=>false],'shortage_deduction'=>['enabled'=>true,'target_minutes'=>10380,'hourly_divisor'=>173]], JSON_UNESCAPED_UNICODE);
            $this->execute('INSERT INTO hr_payroll_policies(code,version,effective_from,config) VALUES (?,?,?,?)', [$policyKey, 1, date('Y-m-01', strtotime('-1 month')), $config]);
            $policy = (int) $this->query("SELECT id FROM hr_payroll_policies WHERE code='{$policyKey}' LIMIT 1")->fetchColumn();
            $this->record($policyKey, 'payroll_policy', $policy);
        }
        $policy = $this->registryId('payroll_policy', $policyKey);
        if (!$this->registryId('payroll_period', 'DEMO-PAY-2026-07')) {
            $this->execute('INSERT INTO hr_payroll_periods(code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version) VALUES (?,?,?,?,?,?,?,?)', ['DEMO-PAY-2026-07', date('Y-m-01', strtotime('-1 month')), date('Y-m-t', strtotime('-1 month')), date('Y-m-t', strtotime('-1 month')), date('Y-m-05'), 'review', $policy, 1]);
            $period = (int) $this->query("SELECT id FROM hr_payroll_periods WHERE code='DEMO-PAY-2026-07' LIMIT 1")->fetchColumn();
            $this->record('DEMO-PAY-2026-07', 'payroll_period', $period);
        }
        $period = $this->registryId('payroll_period', 'DEMO-PAY-2026-07');
        foreach (['EMPLOYEE'=>6000000,'MANAGER'=>8500000] as $suffix => $gross) {
            $key = 'DEMO-PAY-'.$suffix;
            if ($this->registryId('payroll', $key)) continue;
            $employee = $this->demoEmployees()[$suffix];
            $hash = hash('sha256', $key.'|'.$gross);
            $this->execute('INSERT INTO hr_payrolls(period_id,employee_id,gross,deductions,net,status,input_hash,calculated_at) VALUES (?,?,?,?,?,?,?,?)', [$period, $employee, $gross, 60000, $gross-60000, 'draft', $hash, date('Y-m-d H:i:s')]);
            $payroll = (int) $this->query("SELECT id FROM hr_payrolls WHERE period_id={$period} AND employee_id={$employee} LIMIT 1")->fetchColumn();
            $this->record($key, 'payroll', $payroll);
            $this->execute('INSERT INTO hr_payroll_details(payroll_id,source_type,description,quantity,rate,amount,metadata) VALUES (?,?,?,?,?,?,?)', [$payroll, 'demo_salary', 'Gaji pokok demo', 1, $gross, $gross, json_encode(['fixture'=>true])]);
            $this->execute('INSERT INTO hr_payroll_details(payroll_id,source_type,description,quantity,rate,amount,metadata) VALUES (?,?,?,?,?,?,?)', [$payroll, 'bpjs_health_employee', 'BPJS Kesehatan pekerja demo', 1, 60000, -60000, json_encode(['fixture'=>true])]);
            $this->execute('INSERT INTO hr_payroll_input_snapshots(payroll_id,source,payload,source_hash,captured_at) VALUES (?,?,?,?,?)', [$payroll, 'demo_compensation', json_encode(['gross'=>$gross,'deductions'=>60000]), hash('sha256', $key), date('Y-m-d H:i:s')]);
        }
    }

    private function seedWorkflowInbox(): void
    {
        $leave = $this->registryId('leave_request', 'DEMO-LEAVE-PENDING');
        if ($leave && !$this->registryId('approval_request', 'DEMO-APPROVAL-LEAVE')) {
            $definition = $this->idBy("SELECT id FROM hr_workflow_definitions WHERE entity_type='leave' AND active=1 ORDER BY version DESC LIMIT 1");
            $this->execute('INSERT INTO hr_approval_requests(entity_type,entity_id,definition_id,requester_id,status,current_sequence,submitted_at,correlation_id) VALUES (?,?,?,?,?,?,?,?)', ['leave', $leave, $definition, $this->accountFor('EMPLOYEE'), 'in_progress', 1, date('Y-m-d H:i:s'), 'demo-approval-leave-20260813']);
            $request = (int) $this->query("SELECT id FROM hr_approval_requests WHERE correlation_id='demo-approval-leave-20260813' LIMIT 1")->fetchColumn();
            $this->record('DEMO-APPROVAL-LEAVE', 'approval_request', $request);
            $this->execute('UPDATE hr_leave_requests SET approval_request_id=? WHERE id=?', [$request, $leave]);
        }
    }

    private function seedNotificationsAndAudit(): void
    {
        $employeeAccount = $this->accountFor('EMPLOYEE');
        $managerAccount = $this->accountFor('MANAGER');
        foreach ([[$employeeAccount, 'Demo HRIS: Ringkasan absensi', 'Data demo absensi hari ini siap dilihat.', 'HRD-Absensi'], [$managerAccount, 'Demo HRIS: Persetujuan menunggu', 'Ada contoh pengajuan yang menunggu review Manager.', 'HRD-Approval']] as $notification) {
            $exists = (int) $this->query("SELECT COUNT(*) FROM hr_notifications WHERE recipient_id={$notification[0]} AND title=".$this->quote($notification[1]))->fetchColumn();
            if (!$exists) $this->execute('INSERT INTO hr_notifications(recipient_id,type,title,message,route,payload,created_at) VALUES (?,?,?,?,?,?,?)', [$notification[0], 'demo_fixture', $notification[1], $notification[2], $notification[3], json_encode(['fixture'=>true]), date('Y-m-d H:i:s')]);
        }
        $this->execute('INSERT INTO hr_audit_logs(actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at) SELECT ?,?,?,?,?,?,?,? WHERE NOT EXISTS (SELECT 1 FROM hr_audit_logs WHERE event_name=\'hr.demo.fixture.seeded\')', [$this->accountFor('MANAGER'), 'hr.demo.fixture.seeded', 'demo_fixture', 1, 'demo-audit-20260813', null, json_encode(['fixture'=>'DEMO','modules'=>['attendance','leave','overtime','trip','payroll']]), date('Y-m-d H:i:s')]);
        $this->execute('INSERT INTO hr_outbox_events(event_id,event_name,aggregate_type,aggregate_id,correlation_id,payload,occurred_at,attempts) SELECT UUID(),?,?,?,?,?,?,? WHERE NOT EXISTS (SELECT 1 FROM hr_outbox_events WHERE event_name=\'hr.demo.fixture.seeded\')', ['hr.demo.fixture.seeded', 'demo_fixture', 1, 'demo-outbox-20260813', json_encode(['fixture'=>true]), date('Y-m-d H:i:s'), 0]);
    }

    /** @return array<string,int> */
    private function demoEmployees(): array
    {
        $out = [];
        foreach (['EMPLOYEE','MANAGER','KETUA','BENDAHARA','PAYROLL-ADMIN','AUDITOR'] as $suffix) {
            $id = $this->idBy("SELECT id FROM hr_employees WHERE employee_number='UAT-EMP-{$suffix}' AND deleted_at IS NULL LIMIT 1");
            if ($id) $out[$suffix] = $id;
        }
        return $out;
    }

    private function accountFor(string $suffix): int
    {
        return $this->idBy("SELECT idAnggota FROM hr_employees WHERE employee_number='UAT-EMP-{$suffix}' LIMIT 1");
    }

    private function master(string $type, string $code, string $insert): int
    {
        $key = self::PREFIX.$type.'-'.$code;
        $existing = $this->registryId($type, $key);
        if ($existing) return $existing;
        $this->execute($insert);
        $table = ['department'=>'hr_departments','grade'=>'hr_grades','position'=>'hr_positions','location'=>'hr_work_locations','schedule'=>'hr_work_schedules'][$type];
        $id = $this->idBy("SELECT id FROM {$table} WHERE code='{$code}' LIMIT 1");
        $this->record($key, $type, $id);
        return $id;
    }

    private function record(string $key, string $type, int $id): void
    {
        $this->execute('INSERT INTO hr_demo_fixture_registry(fixture_key,entity_type,entity_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE entity_id=VALUES(entity_id)', [$key, $type, $id]);
    }

    private function registryId(string $type, string $key): ?int
    {
        $quoted = $this->quote($key);
        $value = $this->query("SELECT entity_id FROM hr_demo_fixture_registry WHERE fixture_key={$quoted} LIMIT 1")->fetchColumn();
        return $value === false ? null : (int) $value;
    }

    private function idBy(string $sql): int
    {
        $value = $this->query($sql)->fetchColumn();
        if ($value === false || $value === null) throw new RuntimeException('Fixture query tidak menemukan data: '.$sql);
        return (int) $value;
    }

    private function quote(string $value): string
    {
        return "'".str_replace("'", "''", $value)."'";
    }

    private function tableExists(string $table): bool
    {
        $value = $this->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=".$this->quote($table))->fetchColumn();
        return (int) $value > 0;
    }

    private function today(): string
    {
        return (string) $this->query('SELECT CURRENT_DATE')->fetchColumn();
    }
}

<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Support\DataUrlImageStorage;
use app\HRD\Support\TransactionManager;

final class EmployeeIdentityService
{
    public function __construct(
        private readonly object $connection,
        private readonly IdentityRepository $identities,
        private readonly TransactionManager $transactions,
        private readonly RbacPermissionGate $gate,
        private readonly ?DataUrlImageStorage $images = null,
        private readonly ?PasswordChangeNotifier $passwordNotifier = null
    ) {
    }

    public function linkExistingAccount(int|string $idAnggota, array $input, int $actorId): int
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $input = (new EmployeeInputValidator())->existingAccount(array_merge($input, ['idAnggota' => $idAnggota]));
        $idAnggota = (int) $input['idAnggota'];
        $account = $this->identities->findAccount($idAnggota);
        if (!$account) {
            throw new HrValidationException('Akun anggota tidak ditemukan.', ['idAnggota' => ['Akun tidak valid.']]);
        }
        if ($this->identities->findEmployee($idAnggota)) {
            throw new HrConflictException('Akun tersebut sudah terhubung sebagai karyawan.');
        }
        $number = (string) $input['employee_number'];
        if ($this->identities->findEmployeeByNumber($number)) {
            throw new HrConflictException('Nomor karyawan sudah digunakan.');
        }

        $photo = $this->storeProfilePhoto($input, $number);
        try {
            return (int) $this->transactions->run(function () use ($idAnggota, $input, $number, $actorId, $photo): int {
                $this->updateSharedIdentity($idAnggota, $input, $photo);
                $this->connection->insert('hr_employees', $this->employeeRecord($idAnggota, $input, $number));
                $employeeId = (int) $this->connection->lastInsertId();
                $this->saveAssignment($employeeId, $input);
                $this->ensureEmployeeRole($idAnggota, $actorId);
                return $employeeId;
            });
        } catch (\Throwable $exception) {
            $this->imageStorage()->delete($photo);
            throw $exception;
        }
    }

    public function createNonMemberAccount(array $input, int $actorId): int
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $input = (new EmployeeInputValidator())->newAccount($input);
        $errors = [];
        if ($this->identities->findAccountByWorkerNumber((string) $input['worker_number'])) {
            $errors['worker_number'][] = 'Nomor pekerja sudah digunakan.';
        }
        if ($this->identities->findAccountByEmail((string) $input['email'])) {
            $errors['email'][] = 'Email sudah digunakan.';
        }
        if ($this->identities->findEmployeeByNumber((string) $input['employee_number'])) {
            $errors['employee_number'][] = 'Nomor karyawan sudah digunakan.';
        }
        if ($errors !== []) {
            throw new HrValidationException('Data karyawan sudah terdaftar.', $errors);
        }

        $photo = $this->storeProfilePhoto($input, (string) $input['employee_number']);
        try {
            return (int) $this->transactions->run(function () use ($input, $actorId, $photo): int {
            $now = date('Y-m-d H:i:s');
            $this->connection->insert('anggota', [
                'noAnggota' => null,
                'nama' => $input['name'],
                'email' => $input['email'],
                'nomorPekerja' => $input['worker_number'],
                'noTelepon' => $input['phone'],
                'noKTP' => $input['national_id'],
                'npwp' => $input['npwp'],
                'tempatLahir' => $input['birth_place'],
                'tanggalLahir' => $input['birth_date'],
                'foto' => $photo,
                'password' => password_hash((string) $input['password'], PASSWORD_DEFAULT),
                'level' => 'Karyawan',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $accountId = (int) $this->connection->lastInsertId();
            $this->connection->insert('verifikasi', [
                'idAnggota' => $accountId,
                'oleh' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->connection->insert('hr_employees', $this->employeeRecord($accountId, $input, (string) $input['employee_number']));
            $employeeId = (int) $this->connection->lastInsertId();
            $this->saveAssignment($employeeId, $input);
            $this->ensureEmployeeRole($accountId, $actorId);

            return $employeeId;
            });
        } catch (\Throwable $exception) {
            $this->imageStorage()->delete($photo);
            throw $exception;
        }
    }

    public function updateEmployee(int $employeeId, array $input, int $actorId): bool
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $existing = $this->identities->findEmployeeById($employeeId);
        if (!$existing) throw new HrValidationException('Karyawan tidak ditemukan.', ['employee_id' => ['Data tidak valid.']]);
        $input = (new EmployeeInputValidator())->update($input);
        $byWorkerNumber = $this->identities->findAccountByWorkerNumber((string) $input['worker_number'], (int) $existing->idAnggota);
        if ($byWorkerNumber) {
            throw new HrValidationException('Nomor pekerja sudah digunakan.', ['worker_number' => ['Gunakan nomor pekerja lain.']]);
        }
        $byNumber = $this->identities->findEmployeeByNumber((string) $input['employee_number']);
        if ($byNumber && (int) $byNumber->id !== $employeeId) {
            throw new HrValidationException('Nomor karyawan sudah digunakan.', ['employee_number' => ['Gunakan nomor lain.']]);
        }
        $byEmail = $this->identities->findAccountByEmail((string) $input['email']);
        if ($byEmail && (int) $byEmail->idAnggota !== (int) $existing->idAnggota) {
            throw new HrValidationException('Email sudah digunakan.', ['email' => ['Gunakan email lain.']]);
        }

        $newPhoto = $this->storeProfilePhoto($input, (string) $input['employee_number']);
        try {
            $this->transactions->run(function () use ($existing, $employeeId, $input, $newPhoto): void {
                $account = [
                    'nama' => $input['name'], 'email' => $input['email'], 'noTelepon' => $input['phone'],
                    'nomorPekerja' => $input['worker_number'],
                    'noKTP' => $input['national_id'], 'npwp' => $input['npwp'],
                    'tempatLahir' => $input['birth_place'], 'tanggalLahir' => $input['birth_date'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($input['password'] !== '') $account['password'] = password_hash($input['password'], PASSWORD_DEFAULT);
                if ($newPhoto) $account['foto'] = $newPhoto;
                $this->connection->update('anggota', $account, ['idAnggota' => (int) $existing->idAnggota]);
                $record = $this->employeeRecord((int) $existing->idAnggota, $input, (string) $input['employee_number']);
                unset($record['idAnggota'], $record['ptkp_status']);
                $this->connection->update('hr_employees', $record, ['id' => $employeeId]);
                $this->saveAssignment($employeeId, $input);
            });
        } catch (\Throwable $exception) {
            $this->imageStorage()->delete($newPhoto);
            throw $exception;
        }
        if ($newPhoto && !empty($existing->foto) && $existing->foto !== $newPhoto) {
            $this->imageStorage()->delete((string) $existing->foto);
        }
        if ($input['password'] === '') return false;
        try {
            return ($this->passwordNotifier ?? new EmailPasswordChangeNotifier())->notify(
                (string) $input['email'],
                (string) $input['name']
            );
        } catch (\Throwable $exception) {
            error_log('[HRD password notification] ' . $exception->getMessage());
            return false;
        }
    }

    public function activatePendingAccount(int $employeeId, string $email, string $phone, int $actorId): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $employee = $this->identities->findEmployeeById($employeeId);
        if (!$employee) {
            throw new HrValidationException('Karyawan tidak ditemukan.');
        }
        if ((string) ($employee->login_status ?? 'active') !== 'pending') {
            throw new HrConflictException('Akun karyawan tidak sedang menunggu aktivasi.');
        }
        if ((string) ($employee->employment_status ?? '') !== 'active') {
            throw new HrConflictException('Akun karyawan nonaktif tidak dapat diaktifkan.');
        }

        $email = strtolower(trim($email));
        $phone = trim($phone);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            throw new HrValidationException('Gunakan email yang valid.', ['email' => ['Email wajib diisi dan harus valid.']]);
        }
        if (!preg_match('/^[0-9+() .-]{7,30}$/', $phone)) {
            throw new HrValidationException('Gunakan nomor kontak yang valid.', ['phone' => ['Nomor kontak wajib diisi dan harus valid.']]);
        }
        $emailOwner = $this->identities->findAccountByEmail($email);
        if ($emailOwner && (int) $emailOwner->idAnggota !== (int) $employee->idAnggota) {
            throw new HrConflictException('Email sudah digunakan akun lain.');
        }

        $this->transactions->run(function () use ($employee, $employeeId, $email, $phone, $actorId): void {
            $now = date('Y-m-d H:i:s');
            $unusablePassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $this->connection->update('anggota', [
                'email' => $email,
                'noTelepon' => $phone,
                'password' => $unusablePassword,
                'login_status' => 'active',
                'updated_at' => $now,
            ], ['idAnggota' => (int) $employee->idAnggota]);

            $verification = $this->connection->run('SELECT idAnggota FROM verifikasi WHERE idAnggota=? LIMIT 1', (int) $employee->idAnggota);
            if (empty($verification)) {
                $this->connection->insert('verifikasi', [
                    'idAnggota' => (int) $employee->idAnggota,
                    'oleh' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $this->auditLifecycle($actorId, $employeeId, 'hr.employee.login_activated', [
                'login_status' => 'pending',
            ], [
                'login_status' => 'active',
                'contacts_completed' => true,
                'password_reset_required' => true,
            ]);
        });
    }

    public function separateEmployee(int $employeeId, string $status, string $endDate, int $actorId): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        if (!in_array($status, ['resigned', 'retired'], true)) {
            throw new HrValidationException('Pilih status resign atau pensiun.');
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $endDate);
        if (!$date || $date->format('Y-m-d') !== $endDate || $endDate > date('Y-m-d')) {
            throw new HrValidationException('Tanggal akhir kerja harus tanggal yang valid dan tidak boleh di masa depan.', ['end_date' => ['Pilih tanggal hari ini atau tanggal sebelumnya.']]);
        }
        $employee = $this->identities->findEmployeeById($employeeId);
        if (!$employee) throw new HrValidationException('Karyawan tidak ditemukan.');
        if ((int) $employee->idAnggota === $actorId) throw new HrConflictException('Akun yang sedang digunakan tidak dapat mengakhiri akses HRIS-nya sendiri.');
        if (!empty($employee->join_date) && $endDate < (string) $employee->join_date) {
            throw new HrValidationException('Tanggal akhir kerja tidak boleh sebelum tanggal masuk.', ['end_date' => ['Tanggal akhir kerja harus sama atau setelah tanggal masuk.']]);
        }
        if (in_array((string) $employee->employment_status, ['resigned', 'retired'], true)) {
            throw new HrConflictException('Status akhir kerja sudah pernah ditetapkan.');
        }

        $this->transactions->run(function () use ($employee, $employeeId, $actorId, $status, $endDate): void {
            $this->connection->update('hr_employees', [
                'employment_status' => $status,
                'end_date' => $endDate,
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['id' => $employeeId]);
            $this->closeAssignments($employeeId, $endDate);
            $this->revokeHrisRoles((int) $employee->idAnggota);
            $this->auditLifecycle($actorId, $employeeId, 'hr.employee.separated', [
                'employment_status' => (string) $employee->employment_status,
                'end_date' => $employee->end_date ?? null,
            ], [
                'employment_status' => $status,
                'end_date' => $endDate,
                'hris_roles_revoked' => true,
            ]);
        });
    }

    public function archiveEmployee(int $employeeId, int $actorId): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $employee = $this->identities->findEmployeeById($employeeId);
        if (!$employee) throw new HrValidationException('Karyawan tidak ditemukan atau sudah diarsipkan.');
        if ((int) $employee->idAnggota === $actorId) throw new HrConflictException('Akun yang sedang digunakan tidak dapat mengarsipkan profilnya sendiri.');

        $this->transactions->run(function () use ($employee, $employeeId, $actorId): void {
            $now = date('Y-m-d H:i:s');
            $this->connection->update('hr_employees', ['deleted_at' => $now, 'updated_at' => $now], ['id' => $employeeId]);
            $this->closeAssignments($employeeId, date('Y-m-d'));
            $this->revokeHrisRoles((int) $employee->idAnggota);
            $this->auditLifecycle($actorId, $employeeId, 'hr.employee.archived', [
                'deleted_at' => $employee->deleted_at ?? null,
                'employment_status' => (string) $employee->employment_status,
            ], [
                'deleted_at' => $now,
                'account_preserved' => true,
                'history_preserved' => true,
                'hris_roles_revoked' => true,
            ]);
        });
    }

    private function closeAssignments(int $employeeId, string $endDate): void
    {
        $this->connection->run(
            'UPDATE hr_employee_assignments SET status = \'inactive\', effective_until = ?
             WHERE employee_id = ? AND effective_from <= ?
             AND (effective_until IS NULL OR effective_until >= ?)',
            $endDate,
            $employeeId,
            $endDate,
            $endDate
        );
    }

    private function revokeHrisRoles(int $accountId): void
    {
        $revokedThrough = (new \DateTimeImmutable('today'))->modify('-1 day')->format('Y-m-d');
        $this->connection->run(
            'UPDATE hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             SET ar.effective_until = ?
             WHERE ar.idAnggota = ? AND r.workspace = \'hrd\'
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())',
            $revokedThrough,
            $accountId
        );
    }

    private function auditLifecycle(int $actorId, int $employeeId, string $event, array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'employee',
            'aggregate_id' => $employeeId,
            'correlation_id' => null,
            'before_payload' => json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @param list<int> $employeeIds */
    public function bulkUpdateStatus(array $employeeIds, string $status, int $actorId): int
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        if (!in_array($status, ['active', 'inactive'], true)) throw new HrValidationException('Status karyawan tidak valid.');
        $ids = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) throw new HrValidationException('Pilih minimal satu karyawan.');
        $count = 0;
        $this->transactions->run(function () use ($ids, $status, $actorId, &$count): void {
            foreach ($ids as $employeeId) {
                $employee = $this->identities->findEmployeeById($employeeId);
                if (!$employee) continue;
                if ($status === 'inactive' && (int) $employee->idAnggota === $actorId) throw new HrConflictException('Akun Admin yang sedang digunakan tidak dapat dinonaktifkan.');
                $this->connection->update('hr_employees', ['employment_status' => $status], ['id' => $employeeId]);
                $this->connection->update('hr_employee_assignments', ['status' => $status], ['employee_id' => $employeeId]);
                $this->connection->insert('hr_audit_logs', ['actor_id' => $actorId, 'event_name' => 'hr.employee.status_changed', 'aggregate_type' => 'employee', 'aggregate_id' => $employeeId, 'before_payload' => json_encode(['employment_status' => $employee->employment_status]), 'after_payload' => json_encode(['employment_status' => $status]), 'created_at' => date('Y-m-d H:i:s')]);
                $count++;
            }
        });
        if ($count < 1) throw new HrValidationException('Karyawan yang dipilih tidak ditemukan.');
        return $count;
    }

    public function assignRole(int $idAnggota, string $roleCode, int $actorId, string $effectiveFrom, ?string $effectiveUntil = null): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.role.manage');
        if ($idAnggota === $actorId && $roleCode === 'super_admin') {
            throw new HrConflictException('Akun tidak boleh menaikkan hak aksesnya sendiri.');
        }
        $this->connection->run('INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
            SELECT ?, id, ?, ?, ? FROM hr_roles WHERE code = ?', $idAnggota, $roleCode === '' ? $effectiveFrom : $effectiveFrom, $effectiveUntil, $actorId, $roleCode);
    }

    public function revokeRole(int $roleAssignmentId, int $actorId): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.role.manage');
        $this->connection->update('hr_account_roles', ['effective_until' => date('Y-m-d')], ['id' => $roleAssignmentId]);
    }

    private function ensureEmployeeRole(int $idAnggota, int $actorId): void
    {
        $this->connection->run(
            'INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
             SELECT ?, r.id, CURRENT_DATE(), NULL, ? FROM hr_roles r
             WHERE r.code = \'employee\' AND NOT EXISTS (
                 SELECT 1 FROM hr_account_roles ar WHERE ar.idAnggota = ? AND ar.role_id = r.id
                 AND ar.effective_from <= CURRENT_DATE()
                 AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())
             )',
            $idAnggota,
            $actorId,
            $idAnggota
        );
    }

    /** @return array<string, mixed> */
    private function employeeRecord(int $accountId, array $input, string $number): array
    {
        return [
            'idAnggota' => $accountId, 'employee_number' => $number,
            'employment_type' => $input['employment_type'], 'employment_status' => $input['employment_status'],
            'join_date' => $input['join_date'], 'end_date' => $input['end_date'],
            'emergency_name' => $input['emergency_name'], 'emergency_phone' => $input['emergency_phone'],
            'ptkp_status' => '', 'bpjs_health_number' => $input['bpjs_health_number'],
            'bpjs_employment_number' => $input['bpjs_employment_number'], 'bank_name' => $input['bank_name'],
            'bank_account_number' => $input['bank_account_number'], 'bank_account_holder' => $input['bank_account_holder'],
        ];
    }

    private function saveAssignment(int $employeeId, array $input): void
    {
        $scheduleId = $input['schedule_id'] ?? null;
        if (!$scheduleId) {
            $row = $this->connection->run("SELECT id FROM hr_work_schedules WHERE code='NORMAL-0800' AND deleted_at IS NULL LIMIT 1");
            $scheduleId = isset($row[0]) ? (int) $row[0]->id : null;
        }
        $hasAssignment = array_filter([
            $input['department_id'] ?? null, $input['position_id'] ?? null, $input['grade_id'] ?? null,
            $input['location_id'] ?? null, $scheduleId,
        ]) !== [];
        if (!$hasAssignment) return;

        $current = $this->connection->run(
            'SELECT id FROM hr_employee_assignments WHERE employee_id=? AND effective_from <= CURRENT_DATE() '
            . 'AND (effective_until IS NULL OR effective_until >= CURRENT_DATE()) ORDER BY effective_from DESC, id DESC LIMIT 1',
            $employeeId
        );
        $record = [
            'department_id' => $input['department_id'] ?? null, 'position_id' => $input['position_id'] ?? null,
            'grade_id' => $input['grade_id'] ?? null, 'location_id' => $input['location_id'] ?? null,
            'schedule_id' => $scheduleId, 'employment_type' => $input['employment_type'],
            'status' => $input['employment_status'],
        ];
        if (!empty($current[0])) {
            $this->connection->update('hr_employee_assignments', $record, ['id' => (int) $current[0]->id]);
            return;
        }
        $this->connection->insert('hr_employee_assignments', array_merge($record, [
            'employee_id' => $employeeId, 'effective_from' => $input['join_date'], 'effective_until' => null,
        ]));
    }

    private function updateSharedIdentity(int $accountId, array $input, ?string $photo): void
    {
        $record = [];
        foreach (['worker_number' => 'nomorPekerja', 'phone' => 'noTelepon', 'national_id' => 'noKTP', 'npwp' => 'npwp', 'birth_place' => 'tempatLahir', 'birth_date' => 'tanggalLahir'] as $source => $target) {
            if (array_key_exists($source, $input)) $record[$target] = $input[$source];
        }
        if ($photo) $record['foto'] = $photo;
        if ($record !== []) $this->connection->update('anggota', $record, ['idAnggota' => $accountId]);
    }

    private function storeProfilePhoto(array $input, string $number): ?string
    {
        return $this->imageStorage()->store(
            $input['profile_photo_data'] ?? null,
            'assets/img/hrd/employees',
            'employee-' . $number
        );
    }

    private function imageStorage(): DataUrlImageStorage
    {
        return $this->images ?? new DataUrlImageStorage();
    }
}

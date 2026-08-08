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
        private readonly ?DataUrlImageStorage $images = null
    ) {
    }

    public function linkExistingAccount(int $idAnggota, array $input, int $actorId): int
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $input = (new EmployeeInputValidator())->existingAccount(array_merge($input, ['idAnggota' => $idAnggota]));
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

    public function updateEmployee(int $employeeId, array $input, int $actorId): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $existing = $this->identities->findEmployeeById($employeeId);
        if (!$existing) throw new HrValidationException('Karyawan tidak ditemukan.', ['employee_id' => ['Data tidak valid.']]);
        $input = (new EmployeeInputValidator())->update($input);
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
                    'noKTP' => $input['national_id'], 'npwp' => $input['npwp'], 'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($newPhoto) $account['foto'] = $newPhoto;
                $this->connection->update('anggota', $account, ['idAnggota' => (int) $existing->idAnggota]);
                $record = $this->employeeRecord((int) $existing->idAnggota, $input, (string) $input['employee_number']);
                unset($record['idAnggota']);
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
            'tax_status' => $input['tax_status'], 'bpjs_health_number' => $input['bpjs_health_number'],
            'bpjs_employment_number' => $input['bpjs_employment_number'], 'bank_name' => $input['bank_name'],
            'bank_account_number' => $input['bank_account_number'], 'bank_account_holder' => $input['bank_account_holder'],
            'base_salary' => $input['base_salary'], 'fixed_allowance' => $input['fixed_allowance'],
            'other_allowance' => $input['other_allowance'],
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
        foreach (['phone' => 'noTelepon', 'national_id' => 'noKTP', 'npwp' => 'npwp'] as $source => $target) {
            if (!empty($input[$source])) $record[$target] = $input[$source];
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

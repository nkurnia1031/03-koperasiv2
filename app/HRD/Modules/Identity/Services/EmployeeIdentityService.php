<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Support\TransactionManager;

final class EmployeeIdentityService
{
    public function __construct(
        private readonly object $connection,
        private readonly IdentityRepository $identities,
        private readonly TransactionManager $transactions,
        private readonly RbacPermissionGate $gate
    ) {
    }

    public function linkExistingAccount(int $idAnggota, array $input, int $actorId): int
    {
        $this->gate->assertAllowed($actorId, 'hrd.employee.manage');
        $account = $this->identities->findAccount($idAnggota);
        if (!$account) {
            throw new HrValidationException('Akun anggota tidak ditemukan.', ['idAnggota' => ['Akun tidak valid.']]);
        }
        if ($this->identities->findEmployee($idAnggota)) {
            throw new HrConflictException('Akun tersebut sudah terhubung sebagai karyawan.');
        }
        $number = trim((string) ($input['employee_number'] ?? ''));
        if ($number === '') {
            throw new HrValidationException('Nomor karyawan wajib diisi.', ['employee_number' => ['Nomor karyawan wajib diisi.']]);
        }
        if ($this->identities->findEmployeeByNumber($number)) {
            throw new HrConflictException('Nomor karyawan sudah digunakan.');
        }

        return (int) $this->transactions->run(function () use ($idAnggota, $input, $number): int {
            $this->connection->insert('hr_employees', [
                'idAnggota' => $idAnggota,
                'employee_number' => $number,
                'employment_status' => $input['employment_status'] ?? 'active',
                'join_date' => $input['join_date'] ?? null,
                'end_date' => $input['end_date'] ?? null,
                'emergency_name' => $input['emergency_name'] ?? null,
                'emergency_phone' => $input['emergency_phone'] ?? null,
                'tax_status' => $input['tax_status'] ?? null,
            ]);
            return (int) $this->connection->lastInsertId();
        });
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
}

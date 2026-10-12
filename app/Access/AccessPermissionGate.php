<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;

final class AccessPermissionGate implements PermissionGate
{
    public function __construct(
        private readonly object $connection
    ) {
    }

    public function allows(int $actorId, string $permission): bool
    {
        if ($actorId >= 0) {
            $superAdminResolver = new SuperAdminResolver($this->connection);
            if ($superAdminResolver->isSuperAdmin($actorId)) {
                return true;
            }
            if (
                $permission === 'coop.system.migration'
                && $superAdminResolver->canUseMigrationAsBootstrapAdmin($actorId)
            ) {
                return true;
            }
        }

        if ($actorId > 0 && $this->isSeparatedEmployeeDeniedFromHris($actorId, $permission)) {
            return false;
        }

        // Self-service endpoints are scoped to the signed-in employee and stay
        // available for legacy employee accounts that predate role seeding.
        if ($actorId > 0 && $permission === 'hrd.ess.self' && $this->isHrisEmployee($actorId)) {
            return true;
        }

        $assignment = $this->connection->run(
            "SELECT ar.id, r.code role_code, r.workspace role_workspace, p.workspace permission_workspace
             FROM hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             JOIN hr_role_permissions rp ON rp.role_id = r.id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE ar.idAnggota = ? AND p.code = ?
               AND r.is_active = 1 AND p.is_active = 1
               AND (r.workspace = 'global' OR r.workspace = p.workspace)
               AND ar.effective_from <= CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())
               AND (r.deleted_at IS NULL OR r.deleted_at = '0000-00-00 00:00:00')
             LIMIT 1",
            $actorId,
            $permission
        );
        if (!empty($assignment)) {
            return true;
        }

        // Assignment aktif yang tidak memiliki permission adalah penolakan eksplisit.
        // Fallback legacy hanya berlaku ketika belum ada assignment sama sekali.
        $hasAssignment = $this->connection->run(
            'SELECT 1 FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             WHERE ar.idAnggota = ? AND r.is_active = 1
               AND ar.effective_from <= CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())
               AND (r.deleted_at IS NULL OR r.deleted_at = \'0000-00-00 00:00:00\') LIMIT 1',
            $actorId
        );
        if (
            !empty($hasAssignment)
            || AccessConfig::dynamicAuthorizationEnabled()
            || AccessConfig::dynamicAuthorizationGroups() !== []
        ) {
            return false;
        }

        return $this->allowsLegacy($actorId, $permission);
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return (new SuperAdminResolver($this->connection))->isSuperAdmin($actorId);
    }

    private function isSeparatedEmployeeDeniedFromHris(int $actorId, string $permission): bool
    {
        $blocked = $this->connection->run(
            "SELECT 1
             FROM hr_permissions p
             JOIN hr_employees e ON e.idAnggota = ?
             WHERE p.code = ? AND p.workspace = 'hrd'
               AND (e.deleted_at IS NOT NULL OR e.employment_status IN ('resigned', 'retired'))
             LIMIT 1",
            $actorId,
            $permission
        );

        return !empty($blocked);
    }

    private function isHrisEmployee(int $actorId): bool
    {
        $employee = $this->connection->run(
            "SELECT 1
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             WHERE e.idAnggota = ? AND e.deleted_at IS NULL
               AND e.employment_status NOT IN ('resigned', 'retired')
               AND COALESCE(TRIM(a.noAnggota), '') = ''
             LIMIT 1",
            $actorId
        );

        return !empty($employee);
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new HrAuthorizationException('Anda tidak memiliki izin untuk tindakan ini.');
        }
    }

    private function allowsLegacy(int $actorId, string $permission): bool
    {
        if ($actorId === 0) {
            $rows = $this->connection->run(
                "SELECT 1 FROM anggota WHERE idAnggota = 0 AND LOWER(level) = 'admin' LIMIT 1"
            );
            return !empty($rows);
        }

        $rows = $this->connection->run(
            'SELECT level, noAnggota FROM anggota WHERE idAnggota = ? LIMIT 1',
            $actorId
        );
        $account = $rows[0] ?? null;
        if (is_array($account)) {
            $account = (object) $account;
        }
        if (!is_object($account)) {
            return false;
        }

        $level = strtolower(trim((string) ($account->level ?? '')));
        if ($level === 'admin') {
            return true;
        }

        // Adapter ini hanya untuk rollback. Route yang sudah diaktifkan melalui
        // feature flag tetap harus memiliki assignment dinamis.
        $roleCodes = str_starts_with($permission, 'coop.')
            ? match ($level) {
                'admin' => ['cooperative_admin'],
                'ketua' => ['cooperative_ketua'],
                'wakil ketua' => ['cooperative_wakil_ketua'],
                'sekretaris' => ['cooperative_sekretaris'],
                'bendahara i' => ['cooperative_bendahara_1', 'cooperative_bendahara'],
                'bendahara ii' => ['cooperative_bendahara_2', 'cooperative_bendahara'],
                'bendahara' => ['cooperative_bendahara'],
                'pengawas' => ['cooperative_pengawas'],
                'management', 'manajemen' => ['cooperative_management'],
                'anggota' => !empty($account->noAnggota) ? ['cooperative_member'] : [],
                default => [],
            }
            : match ($level) {
                'management', 'manajemen' => ['manager'],
                'karyawan', 'employee' => ['employee'],
                'ketua' => ['ketua'],
                'bendahara', 'bendahara i', 'bendahara ii' => ['bendahara'],
                default => [],
            };
        if ($roleCodes === []) {
            return false;
        }

        foreach ($roleCodes as $roleCode) {
            if (!empty($this->connection->run(
                'SELECT 1 FROM hr_roles r JOIN hr_role_permissions rp ON rp.role_id = r.id
                 JOIN hr_permissions p ON p.id = rp.permission_id
                 WHERE r.code = ? AND p.code = ? AND r.is_active = 1 AND p.is_active = 1 LIMIT 1',
                $roleCode,
                $permission
            ))) {
                return true;
            }
        }

        return false;
    }
}

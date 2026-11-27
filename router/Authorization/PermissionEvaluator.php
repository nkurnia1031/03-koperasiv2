<?php

declare(strict_types=1);

namespace router\Authorization;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Contracts\RoleAuthorizationGate;

/** Central RBAC evaluator used by cooperative and HRD adapters. */
final class PermissionEvaluator implements PermissionGate, RoleAuthorizationGate
{
    public function __construct(private readonly object $connection)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        $this->recordPayrollUatPermissionStage($permission, 'evaluation_start');
        if ($actorId > 0) {
            $this->recordPayrollUatPermissionStage($permission, 'employee_separation_check_start');
            $separatedEmployeeDenied = $this->isSeparatedEmployeeDeniedFromHris($actorId, $permission);
            $this->recordPayrollUatPermissionStage($permission, 'employee_separation_check_complete');
            if ($separatedEmployeeDenied) {
                $this->recordPayrollUatPermissionStage($permission, 'evaluation_denied');
                return false;
            }
        }

        if ($actorId >= 0) {
            $superAdminResolver = new SuperAdminResolver($this->connection);
            $this->recordPayrollUatPermissionStage($permission, 'superadmin_check_start');
            $isSuperAdmin = $superAdminResolver->isSuperAdmin($actorId);
            $this->recordPayrollUatPermissionStage($permission, 'superadmin_check_complete');
            if ($permission === 'coop.access.manage') {
                return $isSuperAdmin
                    || $this->hasActiveRole($actorId, 'cooperative_access_manager');
            }
            if ($isSuperAdmin) {
                $this->recordPayrollUatPermissionStage($permission, 'evaluation_allowed_superadmin');
                return true;
            }
            if (
                $permission === 'coop.system.migration'
                && $superAdminResolver->canUseMigrationAsBootstrapAdmin($actorId)
            ) {
                return true;
            }
        }

        // Self-service endpoints stay available to active legacy employee accounts without seeded roles.
        if ($actorId > 0 && $permission === 'hrd.ess.self' && $this->isHrisEmployee($actorId)) {
            return true;
        }

        $this->recordPayrollUatPermissionStage($permission, 'role_permission_query_start');
        $assignment = $this->connection->run(
            "SELECT ar.id, r.code role_code, r.workspace role_workspace, p.workspace permission_workspace
             FROM hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             JOIN hr_role_permissions rp ON rp.role_id = r.id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE ar.idAnggota = ? AND p.code = ?
               AND r.is_active = 1 AND p.is_active = 1
               AND (r.workspace = 'global' OR r.workspace = p.workspace)
               AND ar.effective_from <= CURRENT_DATE
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE)
               AND (
                    p.workspace <> 'cooperative'
                    OR NOT EXISTS (
                        SELECT 1 FROM access_audit_logs revoked
                        WHERE revoked.target_type = 'account_role'
                          AND revoked.target_id = ar.id
                          AND revoked.action = 'assignment.revoked'
                    )
               )
               AND (r.deleted_at IS NULL OR CAST(r.deleted_at AS CHAR) = '0000-00-00 00:00:00')
             LIMIT 1",
            $actorId,
            $permission
        );
        $this->recordPayrollUatPermissionStage($permission, 'role_permission_query_complete');
        if (!empty($assignment)) {
            $this->recordPayrollUatPermissionStage($permission, 'evaluation_allowed_role');
            return true;
        }

        $this->recordPayrollUatPermissionStage($permission, 'evaluation_denied');
        return false;
    }

    private function recordPayrollUatPermissionStage(string $permission, string $stage): void
    {
        if ($permission !== 'hrd.payroll.component.view'
            || getenv('PAYROLL_UAT_CI') !== '1'
            || getenv('PAYROLL_UAT_PAGE_DEBUG') !== '1'
            || !in_array($stage, [
                'evaluation_start',
                'employee_separation_check_start',
                'employee_separation_check_complete',
                'superadmin_check_start',
                'superadmin_check_complete',
                'role_permission_query_start',
                'role_permission_query_complete',
                'evaluation_allowed_superadmin',
                'evaluation_allowed_role',
                'evaluation_denied',
            ], true)) {
            return;
        }

        error_log('[DEBUG-P28B-20261127] permission_evaluator_stage=' . $stage);
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return (new SuperAdminResolver($this->connection))->isSuperAdmin($actorId);
    }

    public function allowsRole(int $actorId, string $roleCode): bool
    {
        $roleCode = trim($roleCode);
        if ($roleCode === '' || preg_match('/^[a-z0-9_]+$/D', $roleCode) !== 1 || $actorId < 0) {
            return false;
        }

        if ($actorId > 0 && $this->isSeparatedEmployeeDeniedFromHris($actorId, 'hrd.workflow.manage')) {
            return false;
        }

        if ($this->isSuperAdmin($actorId)) {
            return true;
        }

        return in_array($roleCode, $this->roleCodesForActor($actorId), true);
    }

    public function roleCodesForActor(int $actorId): array
    {
        if ($actorId <= 0 || $this->isSeparatedEmployeeDeniedFromHris($actorId, 'hrd.workflow.manage')) {
            return [];
        }

        $rows = $this->connection->run(
            "SELECT r.code
             FROM hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             WHERE ar.idAnggota = ?
               AND r.is_active = 1
               AND (r.deleted_at IS NULL OR CAST(r.deleted_at AS CHAR) = '0000-00-00 00:00:00')
               AND (r.workspace = 'hrd' OR r.workspace = 'global')
               AND ar.effective_from <= CURRENT_DATE
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE)",
            $actorId
        );

        $codes = array_map(static fn ($row): string => (string) ($row->code ?? ''), $rows ?: []);
        return array_values(array_unique(array_filter($codes, static fn (string $code): bool => $code !== '')));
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

    private function hasActiveRole(int $actorId, string $roleCode): bool
    {
        if ($actorId <= 0) {
            return false;
        }
        $rows = $this->connection->run(
            'SELECT 1 FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             WHERE ar.idAnggota = ? AND r.code = ? AND r.workspace = \'cooperative\'
               AND r.is_active = 1 AND r.deleted_at IS NULL AND ar.effective_from <= CURRENT_DATE
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE)
               AND NOT EXISTS (
                   SELECT 1 FROM access_audit_logs revoked
                   WHERE revoked.target_type = \'account_role\'
                     AND revoked.target_id = ar.id
                     AND revoked.action = \'assignment.revoked\'
               ) LIMIT 1',
            $actorId,
            $roleCode
        );
        return !empty($rows);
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

}

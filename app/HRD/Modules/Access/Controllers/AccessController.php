<?php

declare(strict_types=1);

namespace app\HRD\Modules\Access\Controllers;

use app\Access\AccessAuditLogger;
use app\Access\AccessPermissionGate;
use app\Access\AccountRoleService;
use app\Access\Repositories\AccessRepository;
use app\Access\RoleService;
use app\DB;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Http\HrdController;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\JsonResponder;

final class AccessController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Role & Akses',
            'view' => 'Pages.Access.Index',
            'route' => 'Access-Role',
            'icon' => 'fa fa-user-shield',
        ];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $db = DB::con();
        $gate = new AccessPermissionGate($db);
        $actorId = $this->actorId($session);

        return [
            'csrf' => (new CsrfGuard())->token(),
            'canManageRoles' => $gate->allows($actorId, 'access.role.manage'),
            'canAssignRoles' => $gate->allows($actorId, 'access.assignment.manage'),
            'canViewAudit' => $gate->allows($actorId, 'access.audit.view'),
            'initialWorkspace' => 'cooperative',
        ];
    }

    public function RoleApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $workspace = $this->workspace($input['workspace'] ?? null);
        $repository = new AccessRepository(DB::con());
        $canAssign = (new AccessPermissionGate(DB::con()))->allows($this->actorId($session), 'access.assignment.manage');
        $roles = $repository->listRoles($workspace, $this->boolean($input['include_archived'] ?? false));
        $assignments = $repository->listAssignments($workspace);
        $rolePermissions = [];
        foreach ($roles as $role) {
            $roleId = (int) ($role->id ?? 0);
            $rolePermissions[$roleId] = $repository->permissionCodesForRole($roleId);
        }

        $data = [
            'workspace' => $workspace,
            'roles' => array_map(static function (mixed $role) use ($rolePermissions): array {
                $row = is_object($role) ? get_object_vars($role) : (array) $role;
                $row['permission_codes'] = $rolePermissions[(int) ($row['id'] ?? 0)] ?? [];
                return $row;
            }, $roles),
            'assignments' => $assignments,
            'accounts' => $canAssign ? $repository->listAccounts($workspace) : [],
        ];

        return (new JsonResponder())->success($data, 'Data role berhasil dimuat.');
    }

    public function PermissionApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $workspace = $this->workspace($input['workspace'] ?? null);
        $rows = (new AccessRepository(DB::con()))->listPermissions(
            $this->actorId($session),
            $workspace,
            (string) ($input['q'] ?? '')
        );

        return (new JsonResponder())->success([
            'workspace' => $workspace,
            'permissions' => $rows,
        ], 'Katalog permission berhasil dimuat.');
    }

    public function RoleCrud(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $service = $this->roleService();
        $id = (int) ($input['id'] ?? $input['role_id'] ?? 0);
        $workspace = $this->workspace($input['workspace'] ?? null);
        if ($id > 0) {
            $expectedCode = isset($input['original_code']) && is_string($input['original_code']) ? $input['original_code'] : null;
            $expectedName = isset($input['original_name']) && is_string($input['original_name']) ? $input['original_name'] : null;
            $service->updateCustom($this->actorId($session), $id, (string) ($input['code'] ?? ''), (string) ($input['name'] ?? ''), $workspace, $expectedCode, $expectedName);
            return (new JsonResponder())->success(['role_id' => $id], 'Role berhasil diperbarui.');
        }

        $roleId = $service->create($this->actorId($session), (string) ($input['code'] ?? ''), (string) ($input['name'] ?? ''), $workspace);
        return (new JsonResponder())->success(['role_id' => $roleId], 'Role berhasil dibuat.');
    }

    public function RolePermissions(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $roleId = (int) ($input['role_id'] ?? $input['id'] ?? 0);
        if ($roleId < 1) {
            throw new HrValidationException('Role tujuan belum dipilih.', ['role_id' => ['Pilih role terlebih dahulu.']]);
        }

        $codes = $input['permissions'] ?? $input['permission_codes'] ?? [];
        if (is_string($codes)) {
            $decoded = json_decode($codes, true);
            $codes = is_array($decoded) ? $decoded : preg_split('/[,\s]+/', $codes, -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!is_array($codes)) {
            $codes = [];
        }
        $codes = array_values(array_unique(array_filter(array_map('strval', $codes))));
        $expectedCodes = $input['expected_permissions'] ?? null;
        if (is_string($expectedCodes)) {
            $decodedExpected = json_decode($expectedCodes, true);
            $expectedCodes = is_array($decodedExpected) ? $decodedExpected : null;
        }
        if (!is_array($expectedCodes)) {
            $expectedCodes = null;
        }
        $repository = new AccessRepository(DB::con());
        $allowed = array_column(array_map(static fn (mixed $row): array => is_object($row) ? get_object_vars($row) : (array) $row, $repository->listPermissions($this->actorId($session), null)), 'code');
        $unknown = array_values(array_diff($codes, $allowed));
        if ($unknown !== []) {
            throw new HrValidationException('Ada permission yang tidak boleh Anda delegasikan.', ['permissions' => $unknown]);
        }

        $this->roleService()->replacePermissions($this->actorId($session), $roleId, $codes, $expectedCodes);
        return (new JsonResponder())->success(['role_id' => $roleId, 'permissions' => $codes], 'Permission role berhasil disimpan.');
    }

    public function AccountRoles(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST'));
        if ($method === 'DELETE') {
            $assignmentId = (int) ($input['assignment_id'] ?? $input['id'] ?? 0);
            if ($assignmentId < 1) {
                throw new HrValidationException('Assignment belum dipilih.', ['assignment_id' => ['Pilih assignment yang akan dicabut.']]);
            }
            $this->accountRoleService()->revoke($this->actorId($session), $assignmentId);
            return (new JsonResponder())->success(['assignment_id' => $assignmentId], 'Assignment berhasil dicabut.');
        }

        $targetId = (int) ($input['account_id'] ?? $input['idAnggota'] ?? 0);
        $roleCode = trim((string) ($input['role_code'] ?? $input['role'] ?? ''));
        if ($targetId < 1 || $roleCode === '') {
            throw new HrValidationException('Akun dan role wajib dipilih.', [
                'account_id' => ['Pilih akun.'],
                'role_code' => ['Pilih role.'],
            ]);
        }
        $id = $this->accountRoleService()->assign(
            $this->actorId($session),
            $targetId,
            $roleCode,
            (string) ($input['effective_from'] ?: date('Y-m-d')),
            (($input['effective_until'] ?? '') !== '') ? (string) $input['effective_until'] : null
        );

        return (new JsonResponder())->success(['assignment_id' => $id], 'Role berhasil diberikan kepada akun.');
    }

    public function ArchiveRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = (int) ($this->value($request, 'role_id') ?? $this->value($request, 'id') ?? 0);
        $this->roleService()->archive($this->actorId($session), $id);
        return (new JsonResponder())->success(['role_id' => $id], 'Role berhasil diarsipkan.');
    }

    public function RestoreRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = (int) ($this->value($request, 'role_id') ?? $this->value($request, 'id') ?? 0);
        $this->roleService()->restore($this->actorId($session), $id);
        return (new JsonResponder())->success(['role_id' => $id], 'Role berhasil dipulihkan.');
    }

    public function AuditApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $workspace = $this->workspace($input['workspace'] ?? null);
        return (new JsonResponder())->success([
            'workspace' => $workspace,
            'logs' => (new AccessRepository(DB::con()))->listAudit($workspace, (int) ($input['limit'] ?? 50)),
        ], 'Audit akses berhasil dimuat.');
    }

    private function roleService(): RoleService
    {
        $db = DB::con();
        return new RoleService($db, null, new AccessAuditLogger($db));
    }

    private function accountRoleService(): AccountRoleService
    {
        $db = DB::con();
        return new AccountRoleService($db, null, new AccessAuditLogger($db));
    }

    private function workspace(mixed $workspace): string
    {
        return in_array($workspace, ['cooperative', 'hrd'], true) ? (string) $workspace : 'cooperative';
    }

    private function boolean(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }
}

<?php

declare(strict_types=1);

namespace app\Access\Repositories;

final class AccessRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    /** @return list<object> */
    public function listRoles(?string $workspace = null, bool $includeArchived = false): array
    {
        $where = [];
        $parameters = [];
        if (in_array($workspace, ['cooperative', 'hrd'], true)) {
            $where[] = '(r.workspace = ? OR r.workspace = \'global\')';
            $parameters[] = $workspace;
        }
        if (!$includeArchived) {
            $where[] = 'r.is_active = 1 AND r.deleted_at IS NULL';
        }

        $sql = 'SELECT r.id, r.code, r.name, r.workspace, r.is_system, r.is_active, r.deleted_at,
                       (SELECT COUNT(*) FROM hr_account_roles ar
                        WHERE ar.role_id = r.id AND ar.effective_from <= CURRENT_DATE()
                          AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())
                          AND (r.workspace <> \'cooperative\' OR NOT EXISTS (
                              SELECT 1 FROM access_audit_logs revoked
                              WHERE revoked.target_type = \'account_role\'
                                AND revoked.target_id = ar.id
                                AND revoked.action = \'assignment.revoked\'
                          ))) active_accounts
                FROM hr_roles r'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY r.is_system DESC, r.name ASC';

        return $this->connection->run($sql, ...$parameters) ?: [];
    }

    /** @return list<object> Cooperative roles only; management roles remain appointment-only. */
    public function listCooperativeRoles(bool $includeArchived = false): array
    {
        $where = ["r.workspace = 'cooperative'", "r.code <> 'cooperative_access_manager'"];
        if (!$includeArchived) {
            $where[] = 'r.is_active = 1 AND r.deleted_at IS NULL';
        }

        return $this->connection->run(
            'SELECT r.id, r.code, r.name, r.workspace, r.is_system, r.is_active, r.deleted_at,
                    (SELECT COUNT(*) FROM hr_account_roles ar
                     WHERE ar.role_id = r.id AND ar.effective_from <= CURRENT_DATE
                       AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE)
                       AND NOT EXISTS (
                           SELECT 1 FROM access_audit_logs revoked
                           WHERE revoked.target_type = \'account_role\'
                             AND revoked.target_id = ar.id
                             AND revoked.action = \'assignment.revoked\'
                       )) active_accounts
             FROM hr_roles r WHERE ' . implode(' AND ', $where) . ' ORDER BY r.is_system DESC, r.name ASC'
        ) ?: [];
    }

    public function findRole(int $roleId): ?object
    {
        return $this->first($this->connection->run('SELECT id, code, name, workspace, is_system, is_active, deleted_at FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
    }

    /** @return list<string> */
    public function permissionCodesForRole(int $roleId): array
    {
        $rows = $this->connection->run(
            'SELECT p.code FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? AND p.is_active = 1 ORDER BY p.sort_order, p.code',
            $roleId
        ) ?: [];
        return array_values(array_map(static fn (mixed $row): string => (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? '')), $rows));
    }

    /** @return list<string> */
    public function cooperativePermissionCodesForRole(int $roleId): array
    {
        $rows = $this->connection->run(
            "SELECT p.code FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ? AND p.is_active = 1 AND p.workspace = 'cooperative'
               AND p.code NOT IN ('coop.access.manage', 'coop.system.migration', 'coop.member.impersonate')
             ORDER BY p.sort_order, p.code",
            $roleId
        ) ?: [];
        return array_values(array_map(static fn (mixed $row): string => (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? '')), $rows));
    }

    /** @return list<object> */
    public function listPermissions(int $actorId, ?string $workspace = null, string $search = ''): array
    {
        $allowed = $this->actorPermissionCodes($actorId);
        if ($allowed === []) {
            return [];
        }

        $where = ['p.is_active = 1', "p.code <> 'coop.access.manage'"];
        $parameters = [];
        if (in_array($workspace, ['cooperative', 'hrd'], true)) {
            $where[] = '(p.workspace = ? OR p.workspace = \'global\')';
            $parameters[] = $workspace;
        }
        $search = trim($search);
        if ($search !== '') {
            $where[] = '(p.code LIKE ? OR p.name LIKE ? OR p.group_label LIKE ?)';
            $like = '%' . $search . '%';
            array_push($parameters, $like, $like, $like);
        }

        $rows = $this->connection->run(
            'SELECT p.id, p.code, p.name, p.description, p.workspace, p.module, p.group_label, p.risk_level, p.sort_order, p.is_system
             FROM hr_permissions p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.sort_order, p.group_label, p.name',
            ...$parameters
        ) ?: [];

        return array_values(array_filter($rows, function (mixed $row) use ($allowed): bool {
            $code = (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? ''));
            return in_array($code, $allowed, true);
        }));
    }

    /** @return list<object> */
    public function listCooperativePermissions(int $actorId, string $search = ''): array
    {
        $allowed = $this->actorPermissionCodes($actorId);
        if ($allowed === []) {
            return [];
        }

        $where = [
            "p.is_active = 1",
            "p.workspace = 'cooperative'",
            "p.code NOT IN ('coop.access.manage', 'coop.system.migration', 'coop.member.impersonate')",
        ];
        $parameters = [];
        $search = trim($search);
        if ($search !== '') {
            $where[] = '(p.code LIKE ? OR p.name LIKE ? OR p.group_label LIKE ?)';
            $like = '%' . $search . '%';
            array_push($parameters, $like, $like, $like);
        }

        $rows = $this->connection->run(
            'SELECT p.id, p.code, p.name, p.description, p.workspace, p.module, p.group_label, p.risk_level, p.sort_order, p.is_system
             FROM hr_permissions p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.sort_order, p.group_label, p.name',
            ...$parameters
        ) ?: [];

        return array_values(array_filter($rows, static function (mixed $row) use ($allowed): bool {
            $code = (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? ''));
            return in_array($code, $allowed, true);
        }));
    }

    /** @return list<string> */
    public function actorPermissionCodes(int $actorId): array
    {
        $rows = $this->connection->run(
            'SELECT DISTINCT p.code
             FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             JOIN hr_role_permissions rp ON rp.role_id = r.id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE ar.idAnggota = ? AND r.is_active = 1 AND r.deleted_at IS NULL AND p.is_active = 1
               AND ar.effective_from <= CURRENT_DATE
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE)
               AND (p.workspace <> \'cooperative\' OR NOT EXISTS (
                   SELECT 1 FROM access_audit_logs revoked
                   WHERE revoked.target_type = \'account_role\'
                     AND revoked.target_id = ar.id
                     AND revoked.action = \'assignment.revoked\'
               ))',
            $actorId
        ) ?: [];
        return array_values(array_unique(array_map(static fn (mixed $row): string => (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? '')), $rows)));
    }

    /** @return list<object> */
    public function listAccounts(?string $workspace = null, string $search = ''): array
    {
        $where = ['1 = 1'];
        $parameters = [];
        if ($workspace === 'hrd') {
            $where[] = 'e.id IS NOT NULL AND e.deleted_at IS NULL AND (a.noAnggota IS NULL OR a.noAnggota = \'\')';
        }
        $search = trim($search);
        if ($search !== '') {
            $where[] = '(a.nama LIKE ? OR a.email LIKE ? OR a.nomorPekerja LIKE ?)';
            $like = '%' . $search . '%';
            array_push($parameters, $like, $like, $like);
        }

        return $this->connection->run(
            'SELECT a.idAnggota, a.nama, a.nomorPekerja, e.employee_number
             FROM anggota a LEFT JOIN hr_employees e ON e.idAnggota = a.idAnggota
             WHERE ' . implode(' AND ', $where) . ' ORDER BY a.nama ASC LIMIT 100',
            ...$parameters
        ) ?: [];
    }

    /** @return list<object> Shared identities without exposing HRIS employee fields. */
    public function listCooperativeAccounts(string $search = ''): array
    {
        $parameters = [];
        $where = [];
        $search = trim($search);
        if ($search !== '') {
            $where[] = '(a.nama LIKE ? OR a.noAnggota LIKE ?)';
            $like = '%' . $search . '%';
            array_push($parameters, $like, $like);
        }

        return $this->connection->run(
            'SELECT a.idAnggota, a.nama FROM anggota a'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY a.nama ASC LIMIT 100',
            ...$parameters
        ) ?: [];
    }

    /**
     * Paginated account search for AJAX account pickers.
     *
     * @return array{
     *     items: list<array{id: int, nama: string, nomorPekerja: string, label: string}>,
     *     page: int,
     *     per_page: int,
     *     has_more: bool
     * }
     */
    public function searchAccountsPage(?string $workspace = null, string $search = '', int $page = 1, int $perPage = 10): array
    {
        if ($workspace !== 'hrd') {
            return $this->searchCooperativeAccountsPage($search, $page, $perPage);
        }

        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;
        $limit = $perPage + 1;

        $where = ['e.id IS NOT NULL', 'e.deleted_at IS NULL', '(a.noAnggota IS NULL OR a.noAnggota = \'\')'];
        $parameters = [];
        $search = trim($search);
        if ($search !== '') {
            $where[] = '(a.nama LIKE ? OR a.nomorPekerja LIKE ?)';
            $like = '%' . $search . '%';
            array_push($parameters, $like, $like);
        }

        $rows = $this->connection->run(
            'SELECT a.idAnggota, a.nama, a.nomorPekerja
             FROM anggota a
             LEFT JOIN hr_employees e ON e.idAnggota = a.idAnggota
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.nama ASC, a.idAnggota ASC
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            ...$parameters
        ) ?: [];

        $hasMore = count($rows) > $perPage;
        $slice = array_slice($rows, 0, $perPage);

        return [
            'items' => array_values(array_map([$this, 'formatAccountOption'], $slice)),
            'page' => $page,
            'per_page' => $perPage,
            'has_more' => $hasMore,
        ];
    }

    /**
     * Paginated cooperative account search using login Nopek without exposing HRIS employee tables.
     *
     * @return array{
     *     items: list<array{id: int, nama: string, nomorPekerja: string, label: string}>,
     *     page: int,
     *     per_page: int,
     *     has_more: bool
     * }
     */
    public function searchCooperativeAccountsPage(string $search = '', int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;
        $limit = $perPage + 1;

        $where = [];
        $parameters = [];
        $search = trim($search);
        if ($search !== '') {
            $where[] = '(a.nama LIKE ? OR a.nomorPekerja LIKE ?)';
            $like = '%' . $search . '%';
            array_push($parameters, $like, $like);
        }

        $rows = $this->connection->run(
            'SELECT a.idAnggota, a.nama, a.nomorPekerja
             FROM anggota a'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY a.nama ASC, a.idAnggota ASC
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            ...$parameters
        ) ?: [];

        $hasMore = count($rows) > $perPage;
        $slice = array_slice($rows, 0, $perPage);

        return [
            'items' => array_values(array_map([$this, 'formatAccountOption'], $slice)),
            'page' => $page,
            'per_page' => $perPage,
            'has_more' => $hasMore,
        ];
    }

    /** @return array{id: int, nama: string, nomorPekerja: string, label: string} */
    private function formatAccountOption(mixed $row): array
    {
        $id = (int) (is_object($row) ? ($row->idAnggota ?? 0) : ($row['idAnggota'] ?? 0));
        $nama = trim((string) (is_object($row) ? ($row->nama ?? '') : ($row['nama'] ?? '')));
        $nopek = trim((string) (is_object($row) ? ($row->nomorPekerja ?? '') : ($row['nomorPekerja'] ?? '')));
        $displayName = $nama !== '' ? $nama : ('Akun #' . $id);
        $label = $nopek !== '' ? ($displayName . ' · ' . $nopek) : ($displayName . ' · Tanpa Nopek');

        return [
            'id' => $id,
            'nama' => $displayName,
            'nomorPekerja' => $nopek,
            'label' => $label,
        ];
    }

    /** @return list<object> */
    public function listAssignments(?string $workspace = null, ?int $roleId = null): array
    {
        $where = [
            'ar.effective_from <= CURRENT_DATE',
            '(ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE)',
            'r.is_active = 1',
            'r.deleted_at IS NULL',
        ];
        $parameters = [];
        if (in_array($workspace, ['cooperative', 'hrd'], true)) {
            $where[] = '(r.workspace = ? OR r.workspace = \'global\')';
            $parameters[] = $workspace;
        }
        if ($roleId !== null && $roleId > 0) {
            $where[] = 'r.id = ?';
            $parameters[] = $roleId;
        }

        return $this->connection->run(
            'SELECT ar.id, ar.idAnggota, ar.effective_from, ar.effective_until,
                    r.id role_id, r.code role_code, r.name role_name, r.workspace,
                    a.nama, a.nomorPekerja,
                    e.employee_number
             FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             JOIN anggota a ON a.idAnggota = ar.idAnggota
             LEFT JOIN hr_employees e ON e.idAnggota = a.idAnggota
             WHERE ' . implode(' AND ', $where) . ' ORDER BY a.nama, r.name',
            ...$parameters
        ) ?: [];
    }

    /** @return list<object> Cooperative assignments without HRIS identity fields or access-manager appointments. */
    public function listCooperativeAssignments(?int $roleId = null): array
    {
        $where = [
            "r.workspace = 'cooperative'",
            "r.code <> 'cooperative_access_manager'",
            'r.is_active = 1',
            'r.deleted_at IS NULL',
        ];
        $parameters = [];
        if ($roleId !== null && $roleId > 0) {
            $where[] = 'r.id = ?';
            $parameters[] = $roleId;
        }

        return $this->connection->run(
            "SELECT ar.id, ar.idAnggota, ar.effective_from, ar.effective_until,
                    CASE
                        WHEN EXISTS (
                            SELECT 1 FROM access_audit_logs revoked
                            WHERE revoked.target_type = 'account_role'
                              AND revoked.target_id = ar.id
                              AND revoked.action = 'assignment.revoked'
                        ) AND ar.effective_from <= CURRENT_DATE THEN 'ended'
                        WHEN EXISTS (
                            SELECT 1 FROM access_audit_logs revoked
                            WHERE revoked.target_type = 'account_role'
                              AND revoked.target_id = ar.id
                              AND revoked.action = 'assignment.revoked'
                        ) THEN 'cancelled'
                        WHEN ar.effective_from > CURRENT_DATE
                             AND ar.effective_until IS NOT NULL
                             AND ar.effective_until < ar.effective_from THEN 'cancelled'
                        WHEN ar.effective_from > CURRENT_DATE THEN 'scheduled'
                        WHEN ar.effective_until IS NOT NULL AND ar.effective_until < CURRENT_DATE THEN 'ended'
                        ELSE 'active'
                    END assignment_status,
                    r.id role_id, r.code role_code, r.name role_name, r.workspace, a.nama
             FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             JOIN anggota a ON a.idAnggota = ar.idAnggota
             WHERE " . implode(' AND ', $where) . ' ORDER BY a.nama, r.name, ar.effective_from DESC, ar.id DESC',
            ...$parameters
        ) ?: [];
    }

    /** @return list<object> */
    public function listAudit(?string $workspace = null, int $limit = 50): array
    {
        $limit = max(1, min($limit, 200));
        $where = [];
        $parameters = [];
        if (in_array($workspace, ['cooperative', 'hrd'], true)) {
            $where[] = '(l.workspace = ? OR l.workspace = \'global\')';
            $parameters[] = $workspace;
        }
        return $this->connection->run(
            'SELECT l.id, l.workspace, l.action, l.target_type, l.target_id, l.before_payload, l.after_payload,
                    l.created_at, a.nama actor_name
             FROM access_audit_logs l LEFT JOIN anggota a ON a.idAnggota = l.actor_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . $limit,
            ...$parameters
        ) ?: [];
    }

    /** @return list<object> */
    public function listCooperativeAudit(int $limit = 50): array
    {
        $limit = max(1, min($limit, 200));
        return $this->connection->run(
            "SELECT l.id, l.workspace, l.actor_id, l.action, l.target_type, l.target_id,
                    l.before_payload, l.after_payload, l.created_at, a.nama actor_name
             FROM access_audit_logs l LEFT JOIN anggota a ON a.idAnggota = l.actor_id
             WHERE l.workspace = 'cooperative'
             ORDER BY l.created_at DESC, l.id DESC LIMIT " . $limit
        ) ?: [];
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}

<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;

final class RbacPermissionGate implements PermissionGate
{
    public function __construct(private readonly object $connection)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        $rows = $this->connection->run(
            'SELECT 1 FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             JOIN hr_role_permissions rp ON rp.role_id = r.id JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE ar.idAnggota = ? AND p.code = ? AND ar.effective_from <= CURRENT_DATE()
             AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE()) LIMIT 1',
            $actorId,
            $permission
        );
        if (!empty($rows)) return true;

        // Akun Admin legacy pada deployment lama memakai idAnggota = 0 dan
        // belum memiliki baris hr_account_roles. Tetap validasi level dari
        // database sebelum memberi akses penuh sebagai super admin transisi.
        if ($actorId === 0) {
            $legacyAdmin = $this->connection->run(
                'SELECT 1 FROM anggota WHERE idAnggota = 0 AND LOWER(level) = \'admin\' LIMIT 1'
            );
            return !empty($legacyAdmin);
        }

        return false;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new HrAuthorizationException('Anda tidak memiliki izin untuk tindakan HRD ini.');
        }
    }
}

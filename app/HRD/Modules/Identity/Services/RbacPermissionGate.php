<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\Access\AccessPermissionGate;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Contracts\RoleAuthorizationGate;

final class RbacPermissionGate implements PermissionGate, RoleAuthorizationGate
{
    private readonly AccessPermissionGate $accessPermissionGate;

    public function __construct(object $connection)
    {
        $this->accessPermissionGate = new AccessPermissionGate($connection);
    }

    public function allows(int $actorId, string $permission): bool
    {
        return $this->accessPermissionGate->allows($actorId, $permission);
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new HrAuthorizationException('Anda tidak memiliki izin untuk tindakan HRD ini.');
        }
    }

    public function allowsRole(int $actorId, string $roleCode): bool
    {
        return $this->accessPermissionGate->allowsRole($actorId, $roleCode);
    }

    public function roleCodesForActor(int $actorId): array
    {
        return $this->accessPermissionGate->roleCodesForActor($actorId);
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return $this->accessPermissionGate->isSuperAdmin($actorId);
    }
}

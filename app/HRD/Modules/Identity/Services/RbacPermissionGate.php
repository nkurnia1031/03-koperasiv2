<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\Access\AccessPermissionGate;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;

final class RbacPermissionGate implements PermissionGate
{
    public function __construct(private readonly object $connection)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        return (new AccessPermissionGate($this->connection))->allows($actorId, $permission);
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new HrAuthorizationException('Anda tidak memiliki izin untuk tindakan HRD ini.');
        }
    }
}

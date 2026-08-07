<?php

declare(strict_types=1);

namespace app\HRD\Contracts;

interface PermissionGate
{
    public function allows(int $actorId, string $permission): bool;

    public function assertAllowed(int $actorId, string $permission): void;
}

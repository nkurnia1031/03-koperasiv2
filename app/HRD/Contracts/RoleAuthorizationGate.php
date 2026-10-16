<?php

declare(strict_types=1);

namespace app\HRD\Contracts;

/** Central, dynamic role membership check for workflow steps with a configured approver role. */
interface RoleAuthorizationGate
{
    public function allowsRole(int $actorId, string $roleCode): bool;

    /** @return list<string> Active HRD/global roles assigned to this actor. */
    public function roleCodesForActor(int $actorId): array;

    public function isSuperAdmin(int $actorId): bool;
}

<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Contracts\PermissionGate;
use router\Authorization\PermissionEvaluator;

/** Compatibility adapter; permission decisions live in the root router package. */
final class AccessPermissionGate implements PermissionGate
{
    private readonly PermissionEvaluator $evaluator;

    public function __construct(object $connection)
    {
        $this->evaluator = new PermissionEvaluator($connection);
    }

    public function allows(int $actorId, string $permission): bool
    {
        return $this->evaluator->allows($actorId, $permission);
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return $this->evaluator->isSuperAdmin($actorId);
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        $this->evaluator->assertAllowed($actorId, $permission);
    }
}

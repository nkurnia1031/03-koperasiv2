<?php

declare(strict_types=1);

namespace app\Access;

use router\Authorization\SuperAdminResolver as RouterSuperAdminResolver;

/** Compatibility adapter; superadmin identity resolution lives under /router. */
final class SuperAdminResolver
{
    /** @var list<string> */
    public const BOOTSTRAP_WORKER_NUMBERS = RouterSuperAdminResolver::BOOTSTRAP_WORKER_NUMBERS;

    private readonly RouterSuperAdminResolver $resolver;

    public function __construct(object $connection)
    {
        $this->resolver = new RouterSuperAdminResolver($connection);
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return $this->resolver->isSuperAdmin($actorId);
    }

    public function hasActiveSuperAdmin(): ?bool
    {
        return $this->resolver->hasActiveSuperAdmin();
    }

    public function canUseMigrationAsBootstrapAdmin(int $actorId): bool
    {
        return $this->resolver->canUseMigrationAsBootstrapAdmin($actorId);
    }

    public function canAccessMigration(int $actorId): bool
    {
        return $this->resolver->canAccessMigration($actorId);
    }

    public function loginStatusColumnExists(): ?bool
    {
        return $this->resolver->loginStatusColumnExists();
    }
}

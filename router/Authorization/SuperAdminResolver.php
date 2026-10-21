<?php

declare(strict_types=1);

namespace router\Authorization;

use Throwable;

final class SuperAdminResolver
{
    /** @var list<string> */
    public const BOOTSTRAP_WORKER_NUMBERS = ['000000', '111111'];

    private bool $loginStatusChecked = false;
    private ?bool $loginStatusColumnExists = null;
    private bool $whitelistTableChecked = false;
    private ?bool $whitelistTableExists = null;

    public function __construct(private readonly object $connection)
    {
    }

    public function isSuperAdmin(int $actorId): bool
    {
        if ($actorId < 0) {
            return false;
        }

        $hasLoginStatus = $this->loginStatusColumnExists();
        if ($hasLoginStatus === null) {
            return false;
        }

        try {
            $rows = $this->connection->run(
                'SELECT 1
                 FROM anggota a
                 JOIN hr_superadmin_whitelist w
                   ON w.nomorPekerja = TRIM(a.nomorPekerja)
                  AND (
                        w.idAnggota = a.idAnggota
                        OR (w.idAnggota IS NULL
                        AND (SELECT COUNT(*) FROM anggota worker_match
                             WHERE TRIM(worker_match.nomorPekerja) = w.nomorPekerja) = 1)
                    )
                 WHERE a.idAnggota = ? AND w.is_active = 1'
                    . ($hasLoginStatus ? " AND a.login_status = 'active'" : '') . '
                 LIMIT 1',
                $actorId
            );

            return !empty($rows);
        } catch (Throwable) {
            if ($this->whitelistTableExists() !== false) {
                return false;
            }

            return $this->isUniqueActiveBootstrapIdentity($actorId, $hasLoginStatus);
        }
    }

    public function hasActiveSuperAdmin(): ?bool
    {
        $tableExists = $this->whitelistTableExists();
        if ($tableExists === false) {
            return false;
        }
        if ($tableExists === null) {
            return null;
        }

        $hasLoginStatus = $this->loginStatusColumnExists();
        if ($hasLoginStatus === null) {
            return null;
        }

        try {
            $rows = $this->connection->run(
                'SELECT 1
                 FROM hr_superadmin_whitelist w
                 JOIN anggota a
                   ON TRIM(a.nomorPekerja) = w.nomorPekerja
                  AND (w.idAnggota IS NULL OR a.idAnggota = w.idAnggota)
                 WHERE w.is_active = 1'
                    . ($hasLoginStatus ? " AND a.login_status = 'active'" : '') . '
                   AND (w.idAnggota IS NOT NULL OR (
                        SELECT COUNT(*) FROM anggota worker_match
                        WHERE TRIM(worker_match.nomorPekerja) = w.nomorPekerja
                   ) = 1)
                 LIMIT 1'
            );

            return !empty($rows);
        } catch (Throwable) {
            return null;
        }
    }

    public function canUseMigrationAsBootstrapAdmin(int $actorId): bool
    {
        if ($actorId < 0 || $this->hasActiveSuperAdmin() !== false) {
            return false;
        }

        $hasLoginStatus = $this->loginStatusColumnExists();
        if ($hasLoginStatus === null) {
            return false;
        }

        try {
            $rows = $this->connection->run(
                'SELECT level' . ($hasLoginStatus ? ', login_status' : '') . '
                 FROM anggota WHERE idAnggota = ? LIMIT 1',
                $actorId
            );
            $account = $this->first($rows);

            return $account !== null
                && strtolower(trim((string) ($account->level ?? ''))) === 'admin'
                && (!$hasLoginStatus || strtolower(trim((string) ($account->login_status ?? ''))) === 'active');
        } catch (Throwable) {
            return false;
        }
    }

    public function canAccessMigration(int $actorId): bool
    {
        return $this->isSuperAdmin($actorId) || $this->canUseMigrationAsBootstrapAdmin($actorId);
    }

    public function loginStatusColumnExists(): ?bool
    {
        if ($this->loginStatusChecked) {
            return $this->loginStatusColumnExists;
        }
        $this->loginStatusChecked = true;

        try {
            if ($this->isSqlite()) {
                $columns = $this->connection->run('PRAGMA table_info(anggota)');
                foreach ($columns ?: [] as $column) {
                    if ((string) ($column->name ?? '') === 'login_status') {
                        return $this->loginStatusColumnExists = true;
                    }
                }

                return $this->loginStatusColumnExists = false;
            }

            $rows = $this->connection->run(
                "SELECT 1 FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'anggota'
                   AND column_name = 'login_status' LIMIT 1"
            );
            return $this->loginStatusColumnExists = !empty($rows);
        } catch (Throwable) {
            return $this->loginStatusColumnExists = null;
        }
    }

    private function whitelistTableExists(): ?bool
    {
        if ($this->whitelistTableChecked) {
            return $this->whitelistTableExists;
        }
        $this->whitelistTableChecked = true;

        try {
            if ($this->isSqlite()) {
                $rows = $this->connection->run(
                    "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ? LIMIT 1",
                    'hr_superadmin_whitelist'
                );
                return $this->whitelistTableExists = !empty($rows);
            }

            $rows = $this->connection->run(
                "SELECT 1 FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = 'hr_superadmin_whitelist' LIMIT 1"
            );
            return $this->whitelistTableExists = !empty($rows);
        } catch (Throwable) {
            return $this->whitelistTableExists = null;
        }
    }

    private function isSqlite(): bool
    {
        if (!method_exists($this->connection, 'getDriver')) {
            return false;
        }

        try {
            return strtolower((string) $this->connection->getDriver()) === 'sqlite';
        } catch (Throwable) {
            return false;
        }
    }

    private function isUniqueActiveBootstrapIdentity(int $actorId, bool $hasLoginStatus): bool
    {
        try {
            $rows = $this->connection->run(
                'SELECT TRIM(nomorPekerja) AS nomorPekerja'
                    . ($hasLoginStatus ? ', login_status' : '') . '
                 FROM anggota WHERE idAnggota = ? LIMIT 1',
                $actorId
            );
            $account = $this->first($rows);
            if ($account === null || ($hasLoginStatus && strtolower(trim((string) ($account->login_status ?? ''))) !== 'active')) {
                return false;
            }

            $workerNumber = trim((string) ($account->nomorPekerja ?? ''));
            if (!in_array($workerNumber, self::BOOTSTRAP_WORKER_NUMBERS, true)) {
                return false;
            }

            $matches = $this->connection->run(
                'SELECT idAnggota FROM anggota WHERE TRIM(nomorPekerja) = ? ORDER BY idAnggota LIMIT 2',
                $workerNumber
            );
            if (!is_array($matches) || count($matches) !== 1) {
                return false;
            }

            $onlyMatch = $this->first($matches);
            return (int) ($onlyMatch->idAnggota ?? 0) === $actorId;
        } catch (Throwable) {
            return false;
        }
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        if (is_array($row)) {
            return (object) $row;
        }
        return is_object($row) ? $row : null;
    }
}

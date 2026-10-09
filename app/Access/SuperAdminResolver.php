<?php

declare(strict_types=1);

namespace app\Access;

use Throwable;

final class SuperAdminResolver
{
    /** @var list<string> */
    public const BOOTSTRAP_WORKER_NUMBERS = ['000000', '111111'];

    public function __construct(private readonly object $connection)
    {
    }

    public function isSuperAdmin(int $actorId): bool
    {
        if ($actorId <= 0) {
            return false;
        }

        try {
            return !empty($this->connection->run(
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
                 WHERE a.idAnggota = ? AND w.is_active = 1
                 LIMIT 1',
                $actorId
            ));
        } catch (Throwable) {
            // Bootstrap identities are accepted only before the whitelist table
            // exists. If a deployed table is present but a lookup fails, fail closed.
            try {
                $tableRows = $this->connection->run(
                    'SELECT 1 FROM information_schema.tables
                     WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1',
                    'hr_superadmin_whitelist'
                );
            } catch (Throwable) {
                return false;
            }

            if (!empty($tableRows)) {
                return false;
            }

            try {
                // Permit migration bootstrap only when the worker number resolves
                // to exactly one identity, and it is the authenticated account.
                $rows = $this->connection->run(
                    'SELECT TRIM(nomorPekerja) AS nomorPekerja FROM anggota WHERE idAnggota = ? LIMIT 1',
                    $actorId
                );
                $account = $this->first($rows);
                if ($account === null) {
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

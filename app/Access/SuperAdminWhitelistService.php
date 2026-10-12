<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Support\TransactionManager;
use Throwable;

final class SuperAdminWhitelistService
{
    public function __construct(private readonly object $connection)
    {
    }

    /** @return array{ready: bool, entries: list<array<string, mixed>>, active_entries: list<array<string, mixed>>, effective_active_count: int} */
    public function overview(): array
    {
        try {
            $hasLoginStatus = (new SuperAdminResolver($this->connection))->loginStatusColumnExists();
            if ($hasLoginStatus === null) {
                throw new \RuntimeException('Account status schema cannot be resolved.');
            }

            $matchCondition = 'TRIM(a.nomorPekerja) = w.nomorPekerja
                               AND (w.idAnggota IS NULL OR a.idAnggota = w.idAnggota)';
            $rows = $this->connection->run(
                'SELECT w.nomorPekerja, w.is_active, w.created_at, w.revoked_at,
                        CASE WHEN (SELECT COUNT(*) FROM anggota a WHERE ' . $matchCondition . ') = 1
                             THEN 1 ELSE 0 END AS account_linked,
                        CASE WHEN (SELECT COUNT(*) FROM anggota a WHERE ' . $matchCondition . ') = 1
                                  AND (SELECT COUNT(*) FROM anggota a WHERE ' . $matchCondition
                    . ($hasLoginStatus ? " AND a.login_status = 'active'" : '') . ') = 1
                             THEN 1 ELSE 0 END AS account_active
                 FROM hr_superadmin_whitelist w
                 ORDER BY w.is_active DESC, w.nomorPekerja ASC'
            );
            $entries = array_map(function (mixed $row): array {
                $item = is_object($row) ? get_object_vars($row) : (is_array($row) ? $row : []);

                return [
                    'nomorPekerja' => (string) ($item['nomorPekerja'] ?? ''),
                    'is_active' => (int) ($item['is_active'] ?? 0) === 1,
                    'account_linked' => (int) ($item['account_linked'] ?? 0) === 1,
                    'account_active' => (int) ($item['account_active'] ?? 0) === 1,
                    'created_at' => (string) ($item['created_at'] ?? ''),
                    'revoked_at' => (string) ($item['revoked_at'] ?? ''),
                ];
            }, is_array($rows) ? $rows : []);
            $activeEntries = array_values(array_filter($entries, static fn (array $entry): bool => $entry['is_active']));
            $effectiveActiveCount = count(array_filter(
                $activeEntries,
                static fn (array $entry): bool => $entry['account_active']
            ));

            return [
                'ready' => true,
                'entries' => $entries,
                'active_entries' => $activeEntries,
                'effective_active_count' => $effectiveActiveCount,
            ];
        } catch (Throwable) {
            $bootstrapEntries = array_map(static fn (string $workerNumber): array => [
                'nomorPekerja' => $workerNumber,
                'is_active' => true,
                'account_linked' => false,
                'account_active' => false,
                'created_at' => '',
                'revoked_at' => '',
                'bootstrap' => true,
            ], SuperAdminResolver::BOOTSTRAP_WORKER_NUMBERS);

            return [
                'ready' => false,
                'entries' => $bootstrapEntries,
                'active_entries' => $bootstrapEntries,
                'effective_active_count' => 0,
            ];
        }
    }

    public function add(string $workerNumber, int $actorId): void
    {
        $workerNumber = $this->normalizeWorkerNumber($workerNumber);
        $accountId = $this->uniqueAccountId($workerNumber);
        $this->assertTableReady();

        (new TransactionManager($this->connection))->run(function () use ($workerNumber, $accountId, $actorId): void {
            $existing = $this->first($this->connection->run(
                'SELECT id, idAnggota, is_active FROM hr_superadmin_whitelist WHERE nomorPekerja = ? LIMIT 1 FOR UPDATE',
                $workerNumber
            ));

            if ($existing !== null && (int) ($existing->is_active ?? 0) === 1) {
                if ((int) ($existing->idAnggota ?? 0) === $accountId) {
                    throw new SuperAdminWhitelistException('Nomor pekerja tersebut sudah aktif sebagai superadmin.', 409);
                }
                if ((int) ($existing->idAnggota ?? 0) > 0) {
                    throw new SuperAdminWhitelistException('Nomor pekerja aktif sudah terikat ke akun lain. Cabut lebih dahulu sebelum mengikat ulang.', 409);
                }
            }

            if ($existing === null) {
                $this->connection->run(
                    'INSERT INTO hr_superadmin_whitelist (nomorPekerja, idAnggota, is_active, created_by, created_at, revoked_by, revoked_at)
                     VALUES (?, ?, 1, ?, NOW(), NULL, NULL)',
                    $workerNumber,
                    $accountId,
                    $actorId
                );
            } else {
                $this->connection->run(
                    'UPDATE hr_superadmin_whitelist
                     SET idAnggota = ?, is_active = 1, created_by = ?, created_at = NOW(), revoked_by = NULL, revoked_at = NULL
                     WHERE id = ?',
                    $accountId,
                    $actorId,
                    (int) $existing->id
                );
            }

            (new AccessAuditLogger($this->connection))->record(
                $actorId,
                'global',
                'superadmin.whitelist.added',
                'superadmin_whitelist',
                $workerNumber,
                $existing === null ? null : ['active' => (int) ($existing->is_active ?? 0) === 1],
                ['active' => true]
            );
        });
    }

    public function revoke(string $workerNumber, int $actorId): void
    {
        $workerNumber = $this->normalizeWorkerNumber($workerNumber);
        $this->assertTableReady();
        $hasLoginStatus = (new SuperAdminResolver($this->connection))->loginStatusColumnExists();
        if ($hasLoginStatus === null) {
            throw new SuperAdminWhitelistException('Status akun belum dapat diverifikasi. Coba lagi setelah koneksi pulih.', 503);
        }

        (new TransactionManager($this->connection))->run(function () use ($workerNumber, $actorId, $hasLoginStatus): void {
            $existing = $this->first($this->connection->run(
                'SELECT id, is_active FROM hr_superadmin_whitelist WHERE nomorPekerja = ? LIMIT 1 FOR UPDATE',
                $workerNumber
            ));
            if ($existing === null || (int) ($existing->is_active ?? 0) !== 1) {
                throw new SuperAdminWhitelistException('Nomor pekerja tersebut tidak sedang aktif di whitelist.', 404);
            }

            $effectiveAdmins = $this->connection->run(
                'SELECT w.id
                 FROM hr_superadmin_whitelist w
                 WHERE w.is_active = 1
                   AND (
                       SELECT COUNT(*) FROM anggota a
                       WHERE TRIM(a.nomorPekerja) = w.nomorPekerja
                         AND (w.idAnggota IS NULL OR a.idAnggota = w.idAnggota)
                   ) = 1
                   AND (' . ($hasLoginStatus
                    ? "(SELECT COUNT(*) FROM anggota a WHERE TRIM(a.nomorPekerja) = w.nomorPekerja AND (w.idAnggota IS NULL OR a.idAnggota = w.idAnggota) AND a.login_status = 'active') = 1"
                    : '1 = 1') . ')
                 FOR UPDATE'
            );
            $effectiveAdminIds = array_map(
                static fn (mixed $row): int => (int) ((is_object($row) ? $row->id : (is_array($row) ? ($row['id'] ?? 0) : 0))),
                is_array($effectiveAdmins) ? $effectiveAdmins : []
            );
            if (
                in_array((int) $existing->id, $effectiveAdminIds, true)
                && count($effectiveAdminIds) <= 1
            ) {
                throw new SuperAdminWhitelistException('Superadmin aktif terakhir tidak dapat dicabut.', 409);
            }

            $this->connection->run(
                'UPDATE hr_superadmin_whitelist SET is_active = 0, revoked_by = ?, revoked_at = NOW() WHERE id = ?',
                $actorId,
                (int) $existing->id
            );

            (new AccessAuditLogger($this->connection))->record(
                $actorId,
                'global',
                'superadmin.whitelist.revoked',
                'superadmin_whitelist',
                $workerNumber,
                ['active' => true],
                ['active' => false]
            );
        });
    }

    private function uniqueAccountId(string $workerNumber): int
    {
        $hasLoginStatus = (new SuperAdminResolver($this->connection))->loginStatusColumnExists();
        if ($hasLoginStatus === null) {
            throw new SuperAdminWhitelistException('Status akun belum dapat diverifikasi. Coba lagi setelah koneksi pulih.', 503);
        }

        $rows = $this->connection->run(
            'SELECT idAnggota' . ($hasLoginStatus ? ', login_status' : '')
                . ' FROM anggota WHERE TRIM(nomorPekerja) = ? ORDER BY idAnggota LIMIT 2',
            $workerNumber
        );
        if (!is_array($rows) || count($rows) !== 1) {
            throw new SuperAdminWhitelistException('Nomor pekerja harus mengarah ke tepat satu akun terdaftar.', 422);
        }

        $account = $this->first($rows);
        $accountId = (int) ($account->idAnggota ?? 0);
        if ($accountId <= 0) {
            throw new SuperAdminWhitelistException('Akun untuk nomor pekerja tersebut tidak valid.', 422);
        }
        if ($hasLoginStatus && strtolower(trim((string) ($account->login_status ?? ''))) !== 'active') {
            throw new SuperAdminWhitelistException('Pilih akun yang masih aktif untuk menjadi superadmin.', 422);
        }

        return $accountId;
    }

    private function normalizeWorkerNumber(string $workerNumber): string
    {
        $workerNumber = trim($workerNumber);
        if ($workerNumber === '' || strlen($workerNumber) > 64 || preg_match('/[\x00-\x20\x7f]/', $workerNumber) === 1) {
            throw new SuperAdminWhitelistException('Masukkan nomor pekerja yang valid.', 422);
        }

        return $workerNumber;
    }

    private function assertTableReady(): void
    {
        try {
            $this->connection->run('SELECT 1 FROM hr_superadmin_whitelist LIMIT 0');
        } catch (Throwable) {
            throw new SuperAdminWhitelistException('Tabel whitelist belum tersedia. Jalankan migration whitelist terlebih dahulu.', 503);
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

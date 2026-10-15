<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\AccessPermissionGate;
use app\Access\SuperAdminResolver;
use PHPUnit\Framework\TestCase;

final class SuperAdminBootstrapAccessTest extends TestCase
{
    public function testInactiveOrUnlinkedWhitelistRowsDoNotBlockAdminBootstrap(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->accounts = [
            ['idAnggota' => 10, 'nomorPekerja' => '100010', 'level' => 'Admin', 'login_status' => 'active'],
            ['idAnggota' => 20, 'nomorPekerja' => '100020', 'level' => 'Karyawan', 'login_status' => 'inactive'],
        ];
        $connection->whitelist = [
            ['nomorPekerja' => '100020', 'idAnggota' => 20, 'is_active' => 1],
            ['nomorPekerja' => '999999', 'idAnggota' => null, 'is_active' => 1],
        ];
        $resolver = new SuperAdminResolver($connection);

        self::assertFalse($resolver->isSuperAdmin(20));
        self::assertFalse($resolver->hasActiveSuperAdmin());
        self::assertTrue($resolver->canUseMigrationAsBootstrapAdmin(10));
        self::assertContains(true, array_map(
            static fn (string $query): bool => str_contains($query, "a.login_status = 'active'"),
            $connection->queries
        ));
    }

    public function testActiveLinkedWhitelistEntryClosesAdminBootstrap(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->accounts = [
            ['idAnggota' => 10, 'nomorPekerja' => '100010', 'level' => 'Admin', 'login_status' => 'active'],
            ['idAnggota' => 20, 'nomorPekerja' => '100020', 'level' => 'Karyawan', 'login_status' => 'active'],
        ];
        $connection->whitelist = [
            ['nomorPekerja' => '100020', 'idAnggota' => 20, 'is_active' => 1],
        ];
        $resolver = new SuperAdminResolver($connection);

        self::assertTrue($resolver->hasActiveSuperAdmin());
        self::assertTrue($resolver->isSuperAdmin(20));
        self::assertFalse($resolver->canUseMigrationAsBootstrapAdmin(10));
    }

    public function testNonAdminAndInactiveAdminCannotUseBootstrapWindow(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->accounts = [
            ['idAnggota' => 10, 'nomorPekerja' => '100010', 'level' => 'Admin', 'login_status' => 'inactive'],
            ['idAnggota' => 20, 'nomorPekerja' => '100020', 'level' => 'Karyawan', 'login_status' => 'active'],
        ];
        $resolver = new SuperAdminResolver($connection);

        self::assertFalse($resolver->canUseMigrationAsBootstrapAdmin(10));
        self::assertFalse($resolver->canUseMigrationAsBootstrapAdmin(20));
        self::assertFalse($resolver->canUseMigrationAsBootstrapAdmin(0));
    }

    public function testActiveAdminCanBootstrapWhenWhitelistTableDoesNotExist(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->whitelistTable = false;
        $connection->accounts = [
            ['idAnggota' => 10, 'nomorPekerja' => '100010', 'level' => 'Admin', 'login_status' => 'active'],
        ];

        self::assertTrue((new SuperAdminResolver($connection))->canUseMigrationAsBootstrapAdmin(10));
    }

    public function testBootstrapFailsClosedWhenAccountStatusCannotBeChecked(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->failLoginStatusInspection = true;
        $connection->accounts = [
            ['idAnggota' => 10, 'nomorPekerja' => '100010', 'level' => 'Admin', 'login_status' => 'active'],
        ];

        self::assertNull((new SuperAdminResolver($connection))->hasActiveSuperAdmin());
        self::assertFalse((new SuperAdminResolver($connection))->canUseMigrationAsBootstrapAdmin(10));
    }

    public function testMigrationPermissionUsesBootstrapAdminOnlyForMigrationPermission(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->accounts = [
            ['idAnggota' => 10, 'nomorPekerja' => '100010', 'level' => 'Admin', 'login_status' => 'active'],
        ];
        $originalEnv = $_ENV['ACCESS_DYNAMIC_AUTHORIZATION'] ?? null;
        $originalServer = $_SERVER['ACCESS_DYNAMIC_AUTHORIZATION'] ?? null;
        $originalProcess = getenv('ACCESS_DYNAMIC_AUTHORIZATION');
        $_ENV['ACCESS_DYNAMIC_AUTHORIZATION'] = 'true';

        try {
            $gate = new AccessPermissionGate($connection);
            self::assertTrue($gate->allows(10, 'coop.system.migration'));
            self::assertFalse($gate->allows(10, 'coop.members.view'));
        } finally {
            if ($originalEnv === null) {
                unset($_ENV['ACCESS_DYNAMIC_AUTHORIZATION']);
            } else {
                $_ENV['ACCESS_DYNAMIC_AUTHORIZATION'] = $originalEnv;
            }
            if ($originalServer === null) {
                unset($_SERVER['ACCESS_DYNAMIC_AUTHORIZATION']);
            } else {
                $_SERVER['ACCESS_DYNAMIC_AUTHORIZATION'] = $originalServer;
            }
            if ($originalProcess === false) {
                putenv('ACCESS_DYNAMIC_AUTHORIZATION');
            } else {
                putenv('ACCESS_DYNAMIC_AUTHORIZATION=' . $originalProcess);
            }
        }
    }

    public function testCentralRouterEvaluatorAllowsSuperAdminUnknownPermissionCode(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->accounts = [
            ['idAnggota' => 20, 'nomorPekerja' => '100020', 'level' => 'Karyawan', 'login_status' => 'active'],
        ];
        $connection->whitelist = [
            ['nomorPekerja' => '100020', 'idAnggota' => 20, 'is_active' => 1],
        ];

        $gate = new \router\Authorization\PermissionEvaluator($connection);

        self::assertTrue($gate->allows(20, 'feature.permission.added_later'));
        self::assertTrue($gate->allows(20, 'permission_not_in_role_catalog'));
    }

    public function testMissingAccountStatusColumnKeepsLegacyAccountsEligible(): void
    {
        $connection = new SuperAdminBootstrapFakeConnection();
        $connection->loginStatusColumn = false;
        $connection->accounts = [
            ['idAnggota' => 10, 'nomorPekerja' => '100010', 'level' => 'Admin'],
            ['idAnggota' => 20, 'nomorPekerja' => '100020', 'level' => 'Karyawan'],
        ];
        $connection->whitelist = [
            ['nomorPekerja' => '100020', 'idAnggota' => 20, 'is_active' => 1],
        ];
        $resolver = new SuperAdminResolver($connection);

        self::assertTrue($resolver->hasActiveSuperAdmin());
        self::assertTrue($resolver->isSuperAdmin(20));
        self::assertFalse($resolver->canUseMigrationAsBootstrapAdmin(10));
    }
}

final class SuperAdminBootstrapFakeConnection
{
    /** @var list<array<string, mixed>> */
    public array $accounts = [];

    /** @var list<array<string, mixed>> */
    public array $whitelist = [];

    public bool $whitelistTable = true;
    public bool $loginStatusColumn = true;
    public bool $failLoginStatusInspection = false;

    /** @var list<string> */
    public array $queries = [];

    /** @return list<object> */
    public function run(string $sql, mixed ...$parameters): array
    {
        $this->queries[] = $sql;
        if (str_contains($sql, 'information_schema.columns')) {
            if ($this->failLoginStatusInspection) {
                throw new \RuntimeException('Schema inspection unavailable.');
            }
            return $this->loginStatusColumn ? [(object) ['found' => 1]] : [];
        }
        if (str_contains($sql, 'information_schema.tables')) {
            return $this->whitelistTable ? [(object) ['found' => 1]] : [];
        }
        if (str_contains($sql, 'FROM anggota a') && str_contains($sql, 'JOIN hr_superadmin_whitelist w')) {
            if (!$this->whitelistTable) {
                throw new \RuntimeException('Whitelist table missing.');
            }
            $actorId = (int) ($parameters[0] ?? 0);
            foreach ($this->whitelist as $entry) {
                if ((int) ($entry['is_active'] ?? 0) !== 1) {
                    continue;
                }
                foreach ($this->accounts as $account) {
                    if ((int) ($account['idAnggota'] ?? 0) !== $actorId || !$this->matchesEntry($entry, $account)) {
                        continue;
                    }
                    if ($this->loginStatusColumn && ($account['login_status'] ?? null) !== 'active') {
                        continue;
                    }
                    return [(object) ['found' => 1]];
                }
            }
            return [];
        }
        if (str_contains($sql, 'FROM hr_superadmin_whitelist w') && str_contains($sql, 'JOIN anggota a')) {
            foreach ($this->whitelist as $entry) {
                if ((int) ($entry['is_active'] ?? 0) !== 1) {
                    continue;
                }
                $matches = array_values(array_filter($this->accounts, fn (array $account): bool => $this->matchesEntry($entry, $account)));
                if (count($matches) !== 1) {
                    continue;
                }
                if ($this->loginStatusColumn && ($matches[0]['login_status'] ?? null) !== 'active') {
                    continue;
                }
                return [(object) ['found' => 1]];
            }
            return [];
        }
        if (str_contains($sql, 'FROM anggota WHERE idAnggota = ?')) {
            $actorId = (int) ($parameters[0] ?? 0);
            foreach ($this->accounts as $account) {
                if ((int) ($account['idAnggota'] ?? 0) !== $actorId) {
                    continue;
                }
                if (str_contains($sql, 'SELECT level')) {
                    return [(object) $account];
                }
                return [(object) [
                    'nomorPekerja' => $account['nomorPekerja'] ?? '',
                    'login_status' => $account['login_status'] ?? null,
                ]];
            }
            return [];
        }
        if (str_contains($sql, 'FROM anggota WHERE TRIM(nomorPekerja) = ?')) {
            $workerNumber = (string) ($parameters[0] ?? '');
            $matches = array_values(array_filter(
                $this->accounts,
                static fn (array $account): bool => trim((string) ($account['nomorPekerja'] ?? '')) === $workerNumber
            ));
            return array_map(static fn (array $account): object => (object) ['idAnggota' => $account['idAnggota']], $matches);
        }

        return [];
    }

    /** @param array<string, mixed> $entry @param array<string, mixed> $account */
    private function matchesEntry(array $entry, array $account): bool
    {
        if (trim((string) ($entry['nomorPekerja'] ?? '')) !== trim((string) ($account['nomorPekerja'] ?? ''))) {
            return false;
        }
        if (($entry['idAnggota'] ?? null) !== null) {
            return (int) $entry['idAnggota'] === (int) ($account['idAnggota'] ?? 0);
        }

        $sameWorkerNumber = array_filter(
            $this->accounts,
            static fn (array $candidate): bool => trim((string) ($candidate['nomorPekerja'] ?? '')) === trim((string) ($entry['nomorPekerja'] ?? ''))
        );
        return count($sameWorkerNumber) === 1;
    }
}

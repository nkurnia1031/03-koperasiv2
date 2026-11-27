<?php

declare(strict_types=1);

namespace Tests\HRD\Identity;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Modules\Identity\Services\EmployeeIdentityService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class EmployeeLifecycleServiceTest extends TestCase
{
    public function testResignationRevokesHrisRolesAndKeepsSharedAccount(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();
        $this->service($connection)->separateEmployee(5, 'resigned', date('Y-m-d'), 99);

        self::assertSame('resigned', $this->updatedEmployee($connection)['employment_status']);
        self::assertSame(date('Y-m-d'), $this->updatedEmployee($connection)['end_date']);
        self::assertTrue($this->hasHrisRoleRevocation($connection));
        self::assertFalse($this->hasUpdate($connection, 'anggota'));
        self::assertSame('hr.employee.separated', $connection->inserts[0]['data']['event_name']);
    }

    public function testArchiveSoftDeletesOnlyHrisProfileAndPreservesHistory(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();
        $this->service($connection)->archiveEmployee(5, 99);

        self::assertNotEmpty($this->updatedEmployee($connection)['deleted_at']);
        self::assertTrue($this->hasHrisRoleRevocation($connection));
        self::assertFalse($this->hasUpdate($connection, 'anggota'));
        self::assertSame('hr.employee.archived', $connection->inserts[0]['data']['event_name']);
        self::assertFalse($this->hasQuery($connection, 'DELETE FROM'));
    }

    public function testAdminCannotArchiveOwnSharedAccount(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();
        $connection->employee->idAnggota = 99;
        try {
            $this->service($connection)->archiveEmployee(5, 99);
            self::fail('Arsip mandiri seharusnya ditolak.');
        } catch (HrConflictException) {
            self::assertSame(0, $connection->transactionStarts);
            self::assertSame([], $connection->updates);
        }
    }

    public function testWorkerNumberCannotBeReusedByAnotherAccountOnEdit(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();
        $connection->duplicateWorkerNumber = true;
        try {
            $this->service($connection)->updateEmployee(5, [
                'name' => 'Karyawan Demo', 'email' => 'demo@example.test', 'worker_number' => 'WK-USED',
                'employee_number' => 'HR-005', 'employment_status' => 'active', 'employment_type' => 'permanent',
                'join_date' => '2020-01-01',
            ], 99);
            self::fail('Nomor pekerja duplikat seharusnya ditolak.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('worker_number', $exception->errors());
            $lookup = array_values(array_filter($connection->queries, static fn(array $query): bool => str_contains($query['sql'], 'nomorPekerja = ?')))[0];
            self::assertSame(['WK-USED', 7], $lookup['parameters']);
            self::assertSame([], $connection->updates);
        }
    }

    public function testEmployeeEditCannotChangePtkpStatusThroughIdentityPermission(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();

        try {
            $this->service($connection)->updateEmployee(5, [
                'name' => 'Karyawan Demo', 'email' => 'demo@example.test', 'worker_number' => 'WK-005',
                'employee_number' => 'HR-005', 'employment_status' => 'active', 'employment_type' => 'permanent',
                'join_date' => '2020-01-01', 'ptkp_status' => '0',
            ], 99);
            self::fail('Status PTKP tidak boleh diubah dengan permission identitas karyawan.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('ptkp_status', $exception->errors());
            self::assertSame([], $connection->updates);
        }
    }

    public function testOrdinaryEmployeeEditPreservesPtkpForTheAuditedTaxPath(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();
        $connection->employee->ptkp_status = 'TK/0';

        $this->service($connection)->updateEmployee(5, [
            'name' => 'Karyawan Demo', 'email' => 'demo@example.test', 'worker_number' => 'WK-005',
            'employee_number' => 'HR-005', 'employment_status' => 'active', 'employment_type' => 'permanent',
            'join_date' => '2020-01-01',
        ], 99);

        self::assertArrayNotHasKey('ptkp_status', $this->updatedEmployee($connection));
    }

    public function testPendingAccountActivationStoresContactsAndOnlyAuditsStatus(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();
        $connection->employee->login_status = 'pending';
        $this->service($connection)->activatePendingAccount(5, 'new@example.test', '+6281234567', 99);

        $accountUpdate = array_values(array_filter($connection->updates, static fn (array $update): bool => $update['table'] === 'anggota'))[0];
        self::assertSame('new@example.test', $accountUpdate['data']['email']);
        self::assertSame('+6281234567', $accountUpdate['data']['noTelepon']);
        self::assertSame('active', $accountUpdate['data']['login_status']);
        self::assertNotSame('', $accountUpdate['data']['password']);

        $audit = array_values(array_filter($connection->inserts, static fn (array $insert): bool => $insert['table'] === 'hr_audit_logs'))[0]['data'];
        self::assertStringContainsString('"contacts_completed":true', (string) $audit['after_payload']);
        self::assertStringNotContainsString('new@example.test', (string) $audit['after_payload']);
        self::assertStringNotContainsString('+6281234567', (string) $audit['after_payload']);
    }

    public function testPendingAccountCannotBeActivatedForInactiveEmployee(): void
    {
        $connection = new EmployeeLifecycleFakeConnection();
        $connection->employee->login_status = 'pending';
        $connection->employee->employment_status = 'resigned';

        try {
            $this->service($connection)->activatePendingAccount(5, 'new@example.test', '+6281234567', 99);
            self::fail('Akun karyawan nonaktif seharusnya tidak dapat diaktifkan.');
        } catch (HrConflictException) {
            self::assertSame([], $connection->updates);
            self::assertSame(0, $connection->transactionStarts);
        }
    }

    private function service(EmployeeLifecycleFakeConnection $connection): EmployeeIdentityService
    {
        return new EmployeeIdentityService(
            $connection,
            new IdentityRepository($connection),
            new TransactionManager($connection),
            new RbacPermissionGate($connection)
        );
    }

    private function updatedEmployee(EmployeeLifecycleFakeConnection $connection): array
    {
        foreach ($connection->updates as $update) if ($update['table'] === 'hr_employees') return $update['data'];
        self::fail('hr_employees tidak diperbarui.');
    }

    private function hasUpdate(EmployeeLifecycleFakeConnection $connection, string $table): bool
    {
        foreach ($connection->updates as $update) if ($update['table'] === $table) return true;
        return false;
    }

    private function hasQuery(EmployeeLifecycleFakeConnection $connection, string $fragment): bool
    {
        foreach ($connection->queries as $query) if (str_contains($query['sql'], $fragment)) return true;
        return false;
    }

    private function hasHrisRoleRevocation(EmployeeLifecycleFakeConnection $connection): bool
    {
        foreach ($connection->queries as $query) {
            if (!str_contains($query['sql'], 'UPDATE hr_account_roles ar')) continue;
            if (!str_contains($query['sql'], "r.workspace = 'hrd'")) continue;
            return true;
        }
        return false;
    }
}

final class EmployeeLifecycleFakeConnection
{
    public object $employee;
    public bool $duplicateWorkerNumber = false;
    public int $transactionStarts = 0;
    public array $queries = [];
    public array $updates = [];
    public array $inserts = [];
    private bool $transaction = false;

    public function __construct()
    {
        $this->employee = (object) [
            'id' => 5, 'idAnggota' => 7, 'employee_number' => 'HR-005', 'employment_status' => 'active',
            'join_date' => '2020-01-01', 'end_date' => null, 'deleted_at' => null, 'ptkp_status' => 'TK/0',
        ];
    }

    public function run(string $sql, mixed ...$parameters): array
    {
        $this->queries[] = ['sql' => $sql, 'parameters' => $parameters];
        if (str_contains($sql, 'SELECT ar.id, r.code role_code')) return [(object) ['id' => 1]];
        if (str_contains($sql, 'SELECT e.*, a.nama') && str_contains($sql, 'WHERE e.id = ?')) return [$this->employee];
        if (str_contains($sql, 'SELECT idAnggota FROM anggota WHERE nomorPekerja = ?')) {
            return $this->duplicateWorkerNumber ? [(object) ['idAnggota' => 8]] : [];
        }
        if (str_contains($sql, 'SELECT idAnggota FROM anggota WHERE LOWER(email)')) return [];
        if (str_contains($sql, 'SELECT * FROM hr_employees WHERE employee_number')) return [];
        return [];
    }

    public function update(string $table, array $data, array $where): bool
    {
        $this->updates[] = ['table' => $table, 'data' => $data, 'where' => $where];
        return true;
    }

    public function insert(string $table, array $data): bool
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
        return true;
    }

    public function beginTransaction(): bool { $this->transactionStarts++; $this->transaction = true; return true; }
    public function commit(): bool { $this->transaction = false; return true; }
    public function rollBack(): bool { $this->transaction = false; return true; }
    public function inTransaction(): bool { return $this->transaction; }
}

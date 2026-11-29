<?php

declare(strict_types=1);

namespace Tests\HRD\ESS;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\ESS\Repositories\EssRepository;
use app\HRD\Modules\ESS\Services\EmployeeDocumentService;
use app\HRD\Modules\ESS\Services\EmployeeProfileService;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class EmployeePrivacyServiceTest extends TestCase
{
    public function testProfileUpdateIsActorBoundAndOmitsEmploymentSensitiveFields(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        $permissions = new EmployeePrivacyFakePermissionGate();
        $profile = new EmployeeProfileService($connection, new EssRepository($connection), new TransactionManager($connection), $permissions);
        $profile->updateOwnProfile(7, [
            'name' => 'Nama Baru', 'email' => 'baru@example.test', 'phone' => '+628111111111',
            'birth_place' => 'Bandung', 'birth_date' => '1990-01-02',
            'address' => 'Jalan Merdeka 1', 'village' => 'Merdeka', 'district' => 'Tengah',
            'city' => 'Bandung', 'postal_code' => '40111', 'mother_name' => 'Ibu Demo',
            'heir_name' => 'Ahli Demo', 'heir_relationship' => 'Saudara',
            'marital_status' => 'Belum Menikah', 'residence_status' => 'Milik sendiri',
            'gender' => 'Perempuan', 'religion' => 'Islam', 'education' => 'S1',
            'emergency_name' => 'Kontak Darurat', 'emergency_phone' => '081222222222',
            'employee_number' => 'MALICIOUS-1', 'worker_number' => 'MALICIOUS-2',
            'national_id' => '3273010201900001', 'npwp' => '12.345.678.9-012.345',
            'bank_name' => 'Bank UAT', 'bank_account_number' => '9876543210', 'bank_account_holder' => 'Nama UAT',
            'heir_relationship' => 'Nilai ini diabaikan oleh profil mandiri',
        ]);

        self::assertSame(7, $permissions->lastActor);
        self::assertSame('hrd.ess.self', $permissions->lastPermission);
        $accountUpdate = $this->updateFor($connection, 'anggota');
        self::assertSame('Nama Baru', $accountUpdate['nama']);
        self::assertSame('baru@example.test', $accountUpdate['email']);
        self::assertSame('Jalan Merdeka 1', $accountUpdate['alamat']);
        self::assertSame('40111', $accountUpdate['kodePos']);
        self::assertSame('3273010201900001', $accountUpdate['noKTP']);
        self::assertSame('12.345.678.9-012.345', $accountUpdate['npwp']);
        self::assertSame('S1', $accountUpdate['pendidikan']);
        self::assertArrayNotHasKey('hubunganAhliWaris', $accountUpdate);
        self::assertArrayNotHasKey('nomorPekerja', $accountUpdate);
        self::assertArrayNotHasKey('employee_number', $accountUpdate);
        self::assertSame(['idAnggota' => 7], $this->whereFor($connection, 'anggota'));
        $employeeUpdate = $this->updateFor($connection, 'hr_employees');
        self::assertSame('Bank UAT', $employeeUpdate['bank_name']);
        self::assertSame('9876543210', $employeeUpdate['bank_account_number']);
        self::assertSame('Nama UAT', $employeeUpdate['bank_account_holder']);
        self::assertSame(['id' => 10], $this->whereFor($connection, 'hr_employees'));
        self::assertSame('hr.employee.profile_updated', $connection->inserts[0]['data']['event_name']);
        $auditPayload = $connection->inserts[0]['data']['after_payload'];
        self::assertStringContainsString('national_id', $auditPayload);
        self::assertStringContainsString('bank_account_number', $auditPayload);
        self::assertStringNotContainsString('3273010201900001', $auditPayload);
        self::assertStringNotContainsString('9876543210', $auditPayload);
    }

    public function testProfileLoadsSensitiveValuesOnlyFromActorScopedProfileQuery(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        $permissions = new EmployeePrivacyFakePermissionGate();
        $profile = new EmployeeProfileService($connection, new EssRepository($connection), new TransactionManager($connection), $permissions);

        $profile->profile(7);

        self::assertSame(7, $permissions->lastActor);
        self::assertSame('hrd.ess.self', $permissions->lastPermission);
        self::assertSame([7], $connection->queries[0]['parameters']);
        self::assertStringContainsString('a.noKTP', $connection->queries[0]['sql']);
        self::assertStringContainsString('e.bank_account_number', $connection->queries[0]['sql']);
        self::assertStringNotContainsString('a.hubunganAhliWaris', $connection->queries[0]['sql']);
    }

    public function testProfileCannotBeReadWithoutSelfServicePermission(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        $profile = new EmployeeProfileService($connection, new EssRepository($connection), new TransactionManager($connection), new EmployeePrivacyFakePermissionGate(false));

        $this->expectException(HrAuthorizationException::class);
        $profile->profile(7);
    }

    public function testProfileCannotBeUpdatedThroughAnotherActorId(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        $permissions = new EmployeePrivacyFakePermissionGate();
        $profile = new EmployeeProfileService($connection, new EssRepository($connection), new TransactionManager($connection), $permissions);

        $this->expectException(HrValidationException::class);
        $profile->updateOwnProfile(8, ['name' => 'Nama', 'email' => 'x@example.test']);
    }

    public function testProfileAndOwnDocumentsRemainAvailableDuringNonExitEmploymentStatuses(): void
    {
        foreach (['leave', 'business_trip', 'inactive'] as $status) {
            $connection = new EmployeePrivacyFakeConnection();
            $connection->employmentStatus = $status;
            $repository = new EssRepository($connection);

            self::assertSame($status, $repository->employeeForActor(7)?->employment_status);
            self::assertSame([], (new EmployeeDocumentService(
                $connection,
                $repository,
                new TransactionManager($connection),
                new EmployeePrivacyFakePermissionGate()
            ))->ownDocuments(7));

            $ownerQuery = array_values(array_filter(
                $connection->queries,
                static fn (array $query): bool => str_contains($query['sql'], 'FROM hr_employee_documents d')
            ))[0] ?? null;
            self::assertIsArray($ownerQuery);
            self::assertStringContainsString("e.employment_status NOT IN ('resigned', 'retired')", $ownerQuery['sql']);
            self::assertSame([10], $ownerQuery['parameters']);
        }
    }

    public function testEmployeeDocumentIdorIsDeniedForNonOwner(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        $connection->documentOwnerAccount = 8;
        $documents = new EmployeeDocumentService($connection, new EssRepository($connection), new TransactionManager($connection), new EmployeePrivacyFakePermissionGate());

        $this->expectException(HrValidationException::class);
        $documents->downloadOwn(7, 44);
    }

    public function testDocumentEndpointsEnforcePermissionGate(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        $permissions = new EmployeePrivacyFakePermissionGate(false);
        $documents = new EmployeeDocumentService($connection, new EssRepository($connection), new TransactionManager($connection), $permissions);

        $this->expectException(HrAuthorizationException::class);
        $documents->ownDocuments(7);
    }

    public function testPrivateDocumentStorageIsOutsideWebRootAndRejectsInsideWebRoot(): void
    {
        $previousEnvironment = $_ENV['HRD_PRIVATE_STORAGE_PATH'] ?? null;
        $previousProcess = getenv('HRD_PRIVATE_STORAGE_PATH');
        unset($_ENV['HRD_PRIVATE_STORAGE_PATH']);
        putenv('HRD_PRIVATE_STORAGE_PATH');
        try {
            $service = $this->documentService(projectRoot: dirname(__DIR__, 4));
            $privateRootMethod = new \ReflectionMethod(EmployeeDocumentService::class, 'privateRoot');
            $defaultRoot = str_replace('\\', '/', (string) $privateRootMethod->invoke($service));
            $webRoot = rtrim(str_replace('\\', '/', (string) realpath(dirname(__DIR__, 4))), '/');
            if (DIRECTORY_SEPARATOR === '\\') {
                $defaultRoot = strtolower($defaultRoot);
                $webRoot = strtolower($webRoot);
            }
            self::assertFalse($defaultRoot === $webRoot || str_starts_with($defaultRoot, $webRoot . '/'));

            $_ENV['HRD_PRIVATE_STORAGE_PATH'] = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private';
            $insideRootService = $this->documentService(projectRoot: dirname(__DIR__, 4));
            $absolutePathMethod = new \ReflectionMethod(EmployeeDocumentService::class, 'absolutePath');
            try {
                $absolutePathMethod->invoke($insideRootService, '2026/10/document.pdf', false);
                self::fail('Lokasi dokumen di dalam web root seharusnya ditolak.');
            } catch (\ReflectionException $exception) {
                throw $exception;
            } catch (\RuntimeException $exception) {
                self::assertStringContainsString('di luar web root', $exception->getMessage());
            }
        } finally {
            if ($previousEnvironment === null) unset($_ENV['HRD_PRIVATE_STORAGE_PATH']);
            else $_ENV['HRD_PRIVATE_STORAGE_PATH'] = $previousEnvironment;
            if ($previousProcess === false) putenv('HRD_PRIVATE_STORAGE_PATH');
            else putenv('HRD_PRIVATE_STORAGE_PATH=' . $previousProcess);
        }
    }

    public function testPayslipQueriesBindToAccountAndReturnOnlyFinalSnapshots(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        $payroll = new PayrollRepository($connection);

        self::assertSame([], $payroll->finalizedSlipsForAccount(7));
        self::assertNull($payroll->finalizedSlipForAccountPeriod(7, 202610));
        self::assertStringContainsString("s.status='final'", $connection->queries[0]['sql']);
        self::assertStringContainsString('e.idAnggota=?', $connection->queries[0]['sql']);
        self::assertSame([7], $connection->queries[0]['parameters']);
        self::assertStringContainsString('JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id', $connection->queries[1]['sql']);
        self::assertStringContainsString('e.idAnggota=? AND s.period_id=?', $connection->queries[1]['sql']);
        self::assertSame([7, 202610], $connection->queries[1]['parameters']);
    }

    public function testEssHomeNeverLoadsDraftPayrollAsSlipSummary(): void
    {
        $connection = new EmployeePrivacyFakeConnection();
        (new EssRepository($connection))->latestPayroll(10);

        self::assertStringContainsString("p.status = 'final'", $connection->queries[0]['sql']);
        self::assertStringContainsString("slip.status = 'final'", $connection->queries[0]['sql']);
        self::assertStringContainsString('hr_payroll_finalizations', $connection->queries[0]['sql']);
        self::assertSame([10], $connection->queries[0]['parameters']);
    }

    private function updateFor(EmployeePrivacyFakeConnection $connection, string $table): array
    {
        foreach ($connection->updates as $update) if ($update['table'] === $table) return $update['data'];
        self::fail('Update tabel tidak ditemukan: ' . $table);
    }

    private function whereFor(EmployeePrivacyFakeConnection $connection, string $table): array
    {
        foreach ($connection->updates as $update) if ($update['table'] === $table) return $update['where'];
        self::fail('Update tabel tidak ditemukan: ' . $table);
    }

    private function documentService(?string $projectRoot = null): EmployeeDocumentService
    {
        $connection = new EmployeePrivacyFakeConnection();
        return new EmployeeDocumentService(
            $connection,
            new EssRepository($connection),
            new TransactionManager($connection),
            new EmployeePrivacyFakePermissionGate(),
            $projectRoot
        );
    }
}

final class EmployeePrivacyFakePermissionGate implements PermissionGate
{
    public int $lastActor = 0;
    public string $lastPermission = '';

    public function __construct(private readonly bool $allowed = true) {}
    public function allows(int $actorId, string $permission): bool { return $this->allowed; }
    public function assertAllowed(int $actorId, string $permission): void
    {
        $this->lastActor = $actorId;
        $this->lastPermission = $permission;
        if (!$this->allowed) throw new HrAuthorizationException('Tidak diizinkan.');
    }
}

final class EmployeePrivacyFakeConnection
{
    public int $documentOwnerAccount = 7;
    public string $employmentStatus = 'active';
    public array $queries = [];
    public array $updates = [];
    public array $inserts = [];
    private bool $transaction = false;

    public function run(string $sql, mixed ...$parameters): array
    {
        $this->queries[] = ['sql' => $sql, 'parameters' => $parameters];
        if (str_contains($sql, 'FROM hr_employees e') && str_contains($sql, 'WHERE e.idAnggota = ?')) {
            if ((int) ($parameters[0] ?? 0) !== 7) return [];
            return [(object) [
                'id' => 10, 'idAnggota' => 7, 'employee_number' => 'HR-007', 'employment_status' => $this->employmentStatus,
                'join_date' => '2020-01-01', 'nama' => 'Nama Lama', 'email' => 'lama@example.test',
                'nomorPekerja' => 'WK-007', 'noTelepon' => '081111111111', 'birth_place' => 'Jakarta',
                'birth_date' => '1990-01-02', 'emergency_name' => null, 'emergency_phone' => null,
            ]];
        }
        if (str_contains($sql, 'LOWER(email)=LOWER(?)')) return [];
        if (str_contains($sql, 'FROM hr_employee_documents d') && str_contains($sql, 'e.idAnggota=?')) {
            return (int) ($parameters[0] ?? 0) === $this->documentOwnerAccount ? [(object) ['id' => 44]] : [];
        }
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

    public function beginTransaction(): bool { $this->transaction = true; return true; }
    public function commit(): bool { $this->transaction = false; return true; }
    public function rollBack(): bool { $this->transaction = false; return true; }
    public function inTransaction(): bool { return $this->transaction; }
}

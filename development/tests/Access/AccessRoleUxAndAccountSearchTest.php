<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\PermissionCatalog;
use app\Access\Repositories\AccessRepository;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Modules\Access\Controllers\AccessController;
use app\HRD\Modules\Access\Controllers\CooperativeAccessController;
use PHPUnit\Framework\TestCase;

final class AccessRoleUxAndAccountSearchTest extends TestCase
{
    /** @var array{connection:object,actors:array<string,int>,roles:list<array{code:string,workspace:string}>} */
    private array $fixture;

    protected function setUp(): void
    {
        $this->fixture = SqliteAuthorizationFixture::create();
    }

    public function testHrisAccountSearchPaginatesOver100EligibleAccountsAndExcludesIneligible(): void
    {
        $connection = $this->fixture['connection'];
        $baseId = 50000;

        for ($i = 1; $i <= 105; $i++) {
            $id = $baseId + $i;
            $padded = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $connection->run(
                'INSERT INTO anggota (idAnggota, noAnggota, nama, nomorPekerja, level, login_status) VALUES (?, NULL, ?, ?, ?, ?)',
                $id,
                'Karyawan Sintetis ' . $padded,
                'NPK-HRIS-' . $padded,
                '0',
                'active'
            );
            $connection->run(
                'INSERT INTO hr_employees (idAnggota, employee_number, employment_status, deleted_at) VALUES (?, ?, ?, NULL)',
                $id,
                'EMP-INTERNAL-' . $padded,
                'active'
            );
        }

        // Ineligible 1: Cooperative member (noAnggota is filled) even with an hr_employees row
        $connection->run(
            'INSERT INTO anggota (idAnggota, noAnggota, nama, nomorPekerja, level, login_status) VALUES (?, ?, ?, ?, ?, ?)',
            $baseId + 201,
            'ANG-999',
            'Karyawan Anggota Koperasi',
            'NPK-COOP-MEMBER',
            '0',
            'active'
        );
        $connection->run(
            'INSERT INTO hr_employees (idAnggota, employee_number, employment_status, deleted_at) VALUES (?, ?, ?, NULL)',
            $baseId + 201,
            'EMP-COOP-201',
            'active'
        );

        // Ineligible 2: Soft-deleted HRIS employee
        $connection->run(
            'INSERT INTO anggota (idAnggota, noAnggota, nama, nomorPekerja, level, login_status) VALUES (?, NULL, ?, ?, ?, ?)',
            $baseId + 202,
            'Karyawan Terhapus',
            'NPK-DELETED-202',
            '0',
            'active'
        );
        $connection->run(
            'INSERT INTO hr_employees (idAnggota, employee_number, employment_status, deleted_at) VALUES (?, ?, ?, ?)',
            $baseId + 202,
            'EMP-DEL-202',
            'inactive',
            '2026-01-15 10:00:00'
        );

        // Ineligible 3: Account without hr_employees record
        $connection->run(
            'INSERT INTO anggota (idAnggota, noAnggota, nama, nomorPekerja, level, login_status) VALUES (?, NULL, ?, ?, ?, ?)',
            $baseId + 203,
            'Akun Tanpa Employee',
            'NPK-NO-EMP-203',
            '0',
            'active'
        );

        $repository = new AccessRepository($connection);

        $page1 = $repository->searchAccountsPage('hrd', '', 1, 10);
        self::assertSame(1, $page1['page']);
        self::assertSame(10, $page1['per_page']);
        self::assertTrue($page1['has_more']);
        self::assertCount(10, $page1['items']);

        foreach ($page1['items'] as $item) {
            self::assertSame(['id', 'nama', 'nomorPekerja', 'label'], array_keys($item));
            self::assertSame($item['nama'] . ' · ' . $item['nomorPekerja'], $item['label']);
            self::assertArrayNotHasKey('employee_number', $item);
            self::assertArrayNotHasKey('email', $item);
        }

        $page2 = $repository->searchAccountsPage('hrd', '', 2, 10);
        self::assertCount(10, $page2['items']);
        self::assertNotSame(
            array_column($page1['items'], 'id'),
            array_column($page2['items'], 'id')
        );

        // Search beyond the old 100-item static limit by login Nopek and by name
        $byNopek = $repository->searchAccountsPage('hrd', 'NPK-HRIS-105', 1, 10);
        self::assertCount(1, $byNopek['items']);
        self::assertSame('Karyawan Sintetis 105 · NPK-HRIS-105', $byNopek['items'][0]['label']);
        self::assertFalse($byNopek['has_more']);

        $byName = $repository->searchAccountsPage('hrd', 'Karyawan Sintetis 104', 1, 10);
        self::assertCount(1, $byName['items']);
        self::assertSame('NPK-HRIS-104', $byName['items'][0]['nomorPekerja']);

        // Searching by internal employee_number must not match when login Nopek differs
        $byEmployeeNumber = $repository->searchAccountsPage('hrd', 'EMP-INTERNAL-105', 1, 10);
        self::assertSame([], $byEmployeeNumber['items']);

        // Ineligible accounts must never appear in HRIS search
        self::assertSame([], $repository->searchAccountsPage('hrd', 'NPK-COOP-MEMBER', 1, 10)['items']);
        self::assertSame([], $repository->searchAccountsPage('hrd', 'NPK-DELETED-202', 1, 10)['items']);
        self::assertSame([], $repository->searchAccountsPage('hrd', 'NPK-NO-EMP-203', 1, 10)['items']);
    }

    public function testCooperativeAccountSearchSupportsNopekPaginationAndHidesHrisFields(): void
    {
        $repository = new AccessRepository($this->fixture['connection']);
        $page1 = $repository->searchCooperativeAccountsPage('', 1, 10);

        self::assertSame(1, $page1['page']);
        self::assertSame(10, $page1['per_page']);
        self::assertNotEmpty($page1['items']);
        foreach ($page1['items'] as $item) {
            self::assertSame(['id', 'nama', 'nomorPekerja', 'label'], array_keys($item));
            self::assertArrayNotHasKey('employee_number', $item);
        }
    }

    public function testAccountSearchEnforcesAssignmentPermissionAndWorkspaceLock(): void
    {
        $connection = $this->fixture['connection'];
        $actors = $this->fixture['actors'];

        $hrController = new AccessController(connectionOverride: $connection);
        $coopController = new CooperativeAccessController(connectionOverride: $connection);

        // Actor without access.assignment.manage must be denied
        try {
            $hrController->RoleApi(
                ['resource' => 'accounts', 'workspace' => 'hrd', 'q' => '', 'page' => 1],
                ['admin' => ['idAnggota' => $actors['cooperative_member']]]
            );
            self::fail('Actor without assignment permission must be rejected.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }

        // Cooperative route must reject tampered HRIS workspace query
        $tampered = $coopController->RoleApi(
            ['resource' => 'accounts', 'workspace' => 'hrd', 'q' => '', 'page' => 1],
            ['admin' => ['idAnggota' => $actors['cooperative_access_manager']]]
        );
        self::assertFalse($tampered['status']);
        self::assertStringContainsString('workspace lain', (string) $tampered['message']);

        // Cooperative actor without coop.access.manage must be rejected
        $deniedCoop = $coopController->RoleApi(
            ['resource' => 'accounts', 'workspace' => 'cooperative', 'q' => '', 'page' => 1],
            ['admin' => ['idAnggota' => $actors['cooperative_admin']]]
        );
        self::assertFalse($deniedCoop['status']);

        // Authorized super_admin can search HRIS accounts with paginated minimum fields
        $allowedHris = $hrController->RoleApi(
            ['resource' => 'accounts', 'workspace' => 'hrd', 'q' => '', 'page' => 1, 'per_page' => 10],
            ['admin' => ['idAnggota' => $actors['super_admin']]]
        );
        self::assertTrue($allowedHris['status']);
        self::assertSame('hrd', $allowedHris['data']['workspace']);
        self::assertSame(1, $allowedHris['data']['page']);
        self::assertSame(10, $allowedHris['data']['per_page']);
        self::assertIsArray($allowedHris['data']['items']);
    }

    public function testAllRuntimeHrisPermissionsHaveIndonesianCatalogEntriesInRenderer(): void
    {
        $scriptPath = dirname(__DIR__, 3) . '/assets/mine/kjppt-access.js';
        $script = (string) file_get_contents($scriptPath);
        self::assertNotSame('', $script);

        $missing = [];
        foreach (PermissionCatalog::fromRuntime() as $permission) {
            $code = (string) ($permission['code'] ?? '');
            if ($code === '' || str_starts_with($code, 'coop.')) {
                continue;
            }
            if (!str_contains($script, "'" . $code . "':")) {
                $missing[] = $code;
            }
        }

        self::assertSame([], $missing, 'Setiap permission HRIS/Access runtime harus memiliki label dan penjelasan Bahasa Indonesia di kjppt-access.js.');
    }
}

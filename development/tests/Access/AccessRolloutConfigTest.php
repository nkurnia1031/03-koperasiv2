<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\AccessConfig;
use app\Access\Kernel\AccessRouteCatalog;
use app\Access\Kernel\NavigationProvider;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;

final class AccessRolloutConfigTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $environment = [];

    protected function setUp(): void
    {
        foreach (['ACCESS_DYNAMIC_AUTHORIZATION', 'ACCESS_DYNAMIC_GROUPS'] as $key) {
            $this->environment[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
                'getenv' => getenv($key),
            ];
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->environment as $key => $values) {
            unset($_ENV[$key], $_SERVER[$key]);
            if ($values['env'] !== null) {
                $_ENV[$key] = $values['env'];
            }
            if ($values['server'] !== null) {
                $_SERVER[$key] = $values['server'];
            }
            putenv($values['getenv'] === false ? $key : $key . '=' . $values['getenv']);
        }
    }

    public function testNoRolloutKeepsLegacyPath(): void
    {
        self::assertFalse(AccessConfig::dynamicAuthorizationEnabled());
        self::assertSame([], AccessConfig::dynamicAuthorizationGroups());
        self::assertFalse(AccessConfig::shouldGuardRoute('Profil'));
    }

    public function testProfileAndSessionCanBeEnabledIndependently(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=profile');

        self::assertTrue(AccessConfig::shouldGuardRoute('Dashboard'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Profil-Update'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Sessions'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Simpanan-Api'));

        putenv('ACCESS_DYNAMIC_GROUPS=profile,session');
        self::assertTrue(AccessConfig::shouldGuardRoute('Sessions'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Sessions-Delete'));
    }

    public function testPhaseTwoDomainsCanBeRolledOutIndependently(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=members');

        self::assertTrue(AccessConfig::shouldGuardRoute('Anggota'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Master-Anggota'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Anggota-XLSX'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Pengurus'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Pegawai'));

        putenv('ACCESS_DYNAMIC_GROUPS=governance,people');
        self::assertTrue(AccessConfig::shouldGuardRoute('Pengawas-CRUD'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Pegawai-Api'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Anggota-CRUD'));
    }

    public function testGlobalSwitchDoesNotGuardHrdDispatcherRoutes(): void
    {
        putenv('ACCESS_DYNAMIC_AUTHORIZATION=true');

        self::assertTrue(AccessConfig::shouldGuardRoute('Beranda'));
        self::assertFalse(AccessConfig::shouldGuardRoute('HRD-Dashboard', ['_hrd' => ['response' => 'html']]));
    }

    public function testCooperativeNavigationUsesTheSameGateOnlyForEnabledGroup(): void
    {
        $gate = new RolloutPermissionGate();
        $navigation = new NavigationProvider($gate);

        putenv('ACCESS_DYNAMIC_GROUPS=members');
        self::assertTrue($navigation->allowsCooperativeRoute('Master-Anggota', 1));
        self::assertSame(['coop.member.view'], $gate->permissions);

        $gate->permissions = [];
        self::assertTrue($navigation->allowsCooperativeRoute('Simpanan', 1));
        self::assertSame([], $gate->permissions);
    }

    public function testPhaseThreeSavingsAndShuAreSeparateRolloutGroups(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=savings');

        self::assertTrue(AccessConfig::shouldGuardRoute('Simpanan'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Simpanan-HapusTahun'));
        self::assertFalse(AccessConfig::shouldGuardRoute('SHU'));

        putenv('ACCESS_DYNAMIC_GROUPS=shu');
        self::assertTrue(AccessConfig::shouldGuardRoute('SHU-XLSX'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Simpanan-CRUD'));
    }

    public function testPhaseFourUmrohIsSeparateAndUsesSelfServiceScopes(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=umroh');

        self::assertTrue(AccessConfig::shouldGuardRoute('TabunganUmroh'));
        self::assertTrue(AccessConfig::shouldGuardRoute('PaketUmroh-ForceDelete'));
        self::assertTrue(AccessConfig::shouldGuardRoute('JadwalUmroh-XLSX'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Simpanan'));
        self::assertFalse(AccessConfig::shouldGuardRoute('SHU'));

        $catalog = new AccessRouteCatalog();
        $memberDetail = $catalog->forRoute('TabunganUmroh-Tiket-Detail');
        self::assertSame(['GET'], $memberDetail['methods']);
        self::assertSame('json', $memberDetail['response']);
        self::assertSame('coop.umroh.member.view', $memberDetail['permission']);

        $adminSetoran = $catalog->forRoute('TabunganUmrohAdmin-Setoran');
        self::assertSame(['POST'], $adminSetoran['methods']);
        self::assertSame('json', $adminSetoran['response']);
        self::assertSame('coop.umroh.manage', $adminSetoran['permission']);

        $packageDelete = $catalog->forRoute('PaketUmroh-ForceDelete');
        self::assertSame(['POST'], $packageDelete['methods']);
        self::assertSame('coop.umroh.package.hard_delete', $packageDelete['permission']);

        $scheduleDelete = $catalog->forRoute('JadwalUmroh-ForceDelete');
        self::assertSame(['POST'], $scheduleDelete['methods']);
        self::assertSame('coop.umroh.schedule.hard_delete', $scheduleDelete['permission']);
    }

    public function testPhaseFiveCorrespondenceAndProxyUseSeparateScopes(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=correspondence');

        self::assertTrue(AccessConfig::shouldGuardRoute('AgendaSuratMasuk'));
        self::assertTrue(AccessConfig::shouldGuardRoute('AgendaSuratKeluar-XLSX'));
        self::assertFalse(AccessConfig::shouldGuardRoute('SuratKuasaOnline'));

        putenv('ACCESS_DYNAMIC_GROUPS=proxy');
        self::assertTrue(AccessConfig::shouldGuardRoute('SuratKuasaOnline'));
        self::assertTrue(AccessConfig::shouldGuardRoute('SuratKuasaOnline-HapusAll'));
        self::assertFalse(AccessConfig::shouldGuardRoute('AgendaSuratMasuk'));

        $catalog = new AccessRouteCatalog();
        self::assertSame('coop.correspondence.manage', $catalog->forRoute('AgendaSuratMasuk-CRUD')['permission']);
        self::assertSame('coop.proxy.manage', $catalog->forRoute('SuratKuasaOnline-CRUD')['permission']);
        self::assertSame(['POST'], $catalog->forRoute('SuratKuasaOnline-HapusAll')['methods']);
        self::assertSame('coop.proxy.delete', $catalog->forRoute('SuratKuasaOnline-HapusAll')['permission']);

        self::assertSame(['GET'], $catalog->forRoute('SuratKuasaOnline-AdminCampaigns')['methods']);
        self::assertSame('coop.proxy.view', $catalog->forRoute('SuratKuasaOnline-AdminCampaigns')['permission']);
        self::assertSame(['POST'], $catalog->forRoute('SuratKuasaOnline-AdminCampaigns-Write')['methods']);
        self::assertSame('coop.proxy.manage', $catalog->forRoute('SuratKuasaOnline-AdminCampaigns-Write')['permission']);
        self::assertSame('coop.proxy.view', $catalog->forRoute('SuratKuasaOnline-AdminMeetingTypes')['permission']);
        self::assertSame('coop.proxy.manage', $catalog->forRoute('SuratKuasaOnline-AdminMeetingTypes-Write')['permission']);
        self::assertSame('coop.proxy.view', $catalog->forRoute('SuratKuasaOnline-AdminAudit')['permission']);
        self::assertSame(['GET'], $catalog->forRoute('SuratKuasaOnline-MemberCampaigns')['methods']);
        self::assertSame('coop.proxy.view', $catalog->forRoute('SuratKuasaOnline-MemberCampaigns')['permission']);
        self::assertSame(['POST'], $catalog->forRoute('SuratKuasaOnline-MemberApprove')['methods']);
        self::assertSame('coop.proxy.manage', $catalog->forRoute('SuratKuasaOnline-MemberApprove')['permission']);
        self::assertSame(['GET'], $catalog->forRoute('SuratKuasaOnline-MemberHistory')['methods']);
        self::assertSame('coop.proxy.view', $catalog->forRoute('SuratKuasaOnline-MemberHistory')['permission']);
        self::assertSame('proxy', $catalog->forRoute('SuratKuasaOnline-MemberApprove')['rollout_group']);
        self::assertTrue(AccessConfig::shouldGuardRoute('SuratKuasaOnline-MemberApprove'));
        self::assertTrue(AccessConfig::shouldGuardRoute('SuratKuasaOnline-AdminCampaigns-Write'));
    }

    public function testPhaseFiveMeetingsCanBeRolledOutWithoutOpeningOtherDomains(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=meetings');

        self::assertTrue(AccessConfig::shouldGuardRoute('NotulenRapatAnggota'));
        self::assertTrue(AccessConfig::shouldGuardRoute('NotulenRapatPengurus-XLSX'));
        self::assertFalse(AccessConfig::shouldGuardRoute('AgendaSuratMasuk'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Simpanan'));

        $catalog = new AccessRouteCatalog();
        self::assertSame('coop.governance.view', $catalog->forRoute('NotulenRapatPengawas-Api')['permission']);
        self::assertSame('coop.governance.manage', $catalog->forRoute('NotulenRapatPengurus-CRUD')['permission']);
        self::assertSame('download', $catalog->forRoute('NotulenRapatAnggota-XLSX')['response']);
    }

    public function testPhaseFiveAuditCanBeRolledOutWithoutOpeningOtherDomains(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=audit');

        self::assertTrue(AccessConfig::shouldGuardRoute('Log'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Log-CRUD'));
        self::assertFalse(AccessConfig::shouldGuardRoute('NotulenRapatAnggota'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Upload-data'));

        $catalog = new AccessRouteCatalog();
        self::assertSame('coop.audit.view', $catalog->forRoute('Log')['permission']);
        self::assertSame('coop.audit.manage', $catalog->forRoute('Log-CRUD')['permission']);
        self::assertSame('coop.audit.export', $catalog->forRoute('Log-XLSX')['permission']);
    }

    public function testPhaseFiveUploadCanBeRolledOutWithoutOpeningOtherDomains(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=upload');

        self::assertTrue(AccessConfig::shouldGuardRoute('Upload-data'));
        self::assertTrue(AccessConfig::shouldGuardRoute('Proses-Upload'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Log'));
        self::assertFalse(AccessConfig::shouldGuardRoute('Simpanan'));

        $catalog = new AccessRouteCatalog();
        self::assertSame(['GET'], $catalog->forRoute('Upload-data')['methods']);
        self::assertSame('html', $catalog->forRoute('Upload-data')['response']);
        self::assertSame('coop.data_import.manage', $catalog->forRoute('Upload-data')['permission']);
        self::assertSame(['POST'], $catalog->forRoute('Proses-Upload')['methods']);
        self::assertSame('redirect', $catalog->forRoute('Proses-Upload')['response']);
        self::assertSame('coop.data_import.manage', $catalog->forRoute('Proses-Upload')['permission']);
    }
}

final class RolloutPermissionGate implements PermissionGate
{
    /** @var list<string> */
    public array $permissions = [];

    public function allows(int $actorId, string $permission): bool
    {
        $this->permissions[] = $permission;
        return true;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}

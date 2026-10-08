<?php

declare(strict_types=1);

namespace app\Access;

use app\Access\Kernel\AccessRouteCatalog;

final class AccessConfig
{
    /** @var array<string, list<string>> */
    private const ROUTE_GROUPS = [
        'profile' => [
            'Dashboard',
            'Beranda',
            'Profil',
            'Profil-Update',
        ],
        'session' => [
            'Sessions',
            'Sessions-Api',
            'Sessions-Delete',
        ],
        'members' => [
            'Anggota',
            'Anggota-Api',
            'Anggota-CRUD',
            'Anggota-Cetak',
            'Anggota-XLSX',
            'Master-Anggota',
        ],
        'governance' => [
            'Pengurus',
            'Pengurus-Api',
            'Pengurus-CRUD',
            'Pengurus-Cetak',
            'Pengurus-XLSX',
            'Pengawas',
            'Pengawas-Api',
            'Pengawas-CRUD',
            'Pengawas-Cetak',
            'Pengawas-XLSX',
        ],
        'people' => [
            'Pegawai',
            'Pegawai-Api',
            'Pegawai-CRUD',
            'Pegawai-Cetak',
            'Pegawai-XLSX',
        ],
        'savings' => [
            'Simpanan',
            'Simpanan-Api',
            'Simpanan-CRUD',
            'Simpanan-Cetak',
            'Simpanan-XLSX',
            'Simpanan-MassAdd',
            'Simpanan-MassDelete',
            'Simpanan-HapusTahun',
        ],
        'shu' => [
            'SHU',
            'SHU-Api',
            'SHU-CRUD',
            'SHU-Cetak',
            'SHU-XLSX',
        ],
        'umroh' => [
            'TabunganUmroh',
            'TabunganUmroh-Api',
            'TabunganUmroh-Komit',
            'TabunganUmroh-Progres',
            'TabunganUmroh-Tiket',
            'TabunganUmroh-Tiket-Approval',
            'TabunganUmroh-Tiket-Detail',
            'TabunganUmroh-Tiket-Pesan',
            'TabunganUmrohAdmin',
            'TabunganUmrohAdmin-Api',
            'TabunganUmrohAdmin-Mutasi',
            'TabunganUmrohAdmin-Setoran',
            'TabunganUmrohAdmin-Status',
            'TabunganUmrohAdmin-Tiket',
            'TabunganUmrohAdmin-Tiket-Detail',
            'TabunganUmrohAdmin-Tiket-Pesan',
            'TabunganUmrohAdmin-Tiket-Proses',
            'PaketUmroh',
            'PaketUmroh-Api',
            'PaketUmroh-Brosur',
            'PaketUmroh-Cetak',
            'PaketUmroh-CRUD',
            'PaketUmroh-ForceDelete',
            'PaketUmroh-Restore',
            'PaketUmroh-XLSX',
            'JadwalUmroh',
            'JadwalUmroh-Api',
            'JadwalUmroh-Cetak',
            'JadwalUmroh-CRUD',
            'JadwalUmroh-ForceDelete',
            'JadwalUmroh-Restore',
            'JadwalUmroh-XLSX',
        ],
        'correspondence' => [
            'AgendaSuratMasuk',
            'AgendaSuratMasukApi',
            'AgendaSuratMasuk-CRUD',
            'AgendaSuratMasuk-Cetak',
            'AgendaSuratMasuk-XLSX',
            'AgendaSuratKeluar',
            'AgendaSuratKeluarApi',
            'AgendaSuratKeluar-CRUD',
            'AgendaSuratKeluar-Cetak',
            'AgendaSuratKeluar-XLSX',
        ],
        'proxy' => [
            'SuratKuasaOnline',
            'SuratKuasaOnline-Api',
            'SuratKuasaOnline-CRUD',
            'SuratKuasaOnline-Cetak',
            'SuratKuasaOnline-HapusAll',
            'SuratKuasaOnline-XLSX',
        ],
        'meetings' => [
            'NotulenRapatAnggota',
            'NotulenRapatAnggota-Api',
            'NotulenRapatAnggota-CRUD',
            'NotulenRapatAnggota-Cetak',
            'NotulenRapatAnggota-XLSX',
            'NotulenRapatPengurus',
            'NotulenRapatPengurus-Api',
            'NotulenRapatPengurus-CRUD',
            'NotulenRapatPengurus-Cetak',
            'NotulenRapatPengurus-XLSX',
            'NotulenRapatPengawas',
            'NotulenRapatPengawas-Api',
            'NotulenRapatPengawas-CRUD',
            'NotulenRapatPengawas-Cetak',
            'NotulenRapatPengawas-XLSX',
        ],
        'audit' => [
            'Log',
            'Log-Api',
            'Log-CRUD',
            'Log-Cetak',
            'Log-XLSX',
        ],
        'upload' => [
            'Upload-data',
            'Proses-Upload',
        ],
    ];

    public static function dynamicAuthorizationEnabled(): bool
    {
        $value = $_ENV['ACCESS_DYNAMIC_AUTHORIZATION']
            ?? $_SERVER['ACCESS_DYNAMIC_AUTHORIZATION']
            ?? getenv('ACCESS_DYNAMIC_AUTHORIZATION');

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Returns the rollout groups enabled for the current process.
     *
     * ACCESS_DYNAMIC_AUTHORIZATION remains the emergency all-route switch.
     * ACCESS_DYNAMIC_GROUPS enables only explicitly migrated route groups.
     * An empty value intentionally keeps the legacy adapter in control.
     *
     * @return list<string>
     */
    public static function dynamicAuthorizationGroups(): array
    {
        if (self::dynamicAuthorizationEnabled()) {
            return ['*'];
        }

        $value = $_ENV['ACCESS_DYNAMIC_GROUPS']
            ?? $_SERVER['ACCESS_DYNAMIC_GROUPS']
            ?? getenv('ACCESS_DYNAMIC_GROUPS');
        $groups = preg_split('/[,;\s]+/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_map(
            static fn (string $group): string => strtolower(trim($group)),
            is_array($groups) ? $groups : []
        )));
    }

    public static function shouldGuardRoute(string $routeName, array $route = []): bool
    {
        if (isset($route['_hrd'])) {
            return false;
        }

        $groups = self::dynamicAuthorizationGroups();
        if (in_array('*', $groups, true)) {
            return true;
        }

        foreach (self::rolloutRouteGroups() as $group => $routes) {
            if (in_array($routeName, $routes, true) && in_array($group, $groups, true)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, list<string>> */
    public static function rolloutRouteGroups(): array
    {
        $catalogGroups = (new AccessRouteCatalog())->rolloutGroups();
        return $catalogGroups !== [] ? $catalogGroups : self::ROUTE_GROUPS;
    }
}

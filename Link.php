<?php
$route = [
    'Migration-Web' => [
        'class' => "app\\MigrationWebController",
        '@' => 'Index',
        'akses' => ['Admin']
    ],
    'Migration-Web-Run' => [
        'class' => "app\\MigrationWebController",
        '@' => 'Run',
        'akses' => ['Admin']
    ],
    'Migration-Web-Import-Preview' => [
        'class' => "app\\MigrationWebController",
        '@' => 'PreviewSalaryProposal',
        'akses' => ['Admin']
    ],
    'Migration-Web-Backup' => [
        'class' => "app\\MigrationWebController",
        '@' => 'Backup',
        'akses' => ['Admin']
    ],
    'Migration-Web-Rollback' => [
        'class' => "app\\MigrationWebController",
        '@' => 'Rollback',
        'akses' => ['Admin']
    ],
    'Migration-Web-Backup-Download' => [
        'class' => "app\\MigrationWebController",
        '@' => 'Download',
        'akses' => ['Admin']
    ],
    'Migration-Web-Restore' => [
        'class' => "app\\MigrationWebController",
        '@' => 'Restore',
        'akses' => ['Admin']
    ],
    'Migration-Web-Debug' => [
        'class' => "app\\MigrationWebController",
        '@' => 'Debug',
        'akses' => ['Admin']
    ],
    'Sessions' => [
        'class' => "app\SessionsController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Anggota',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Sessions-Api' => [
        'class' => "app\SessionsController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Anggota',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Sessions-Delete' => [
        'class' => "app\SessionsController",
        '@' => 'Delete',
        'akses' => [
            'Admin',
            'Ketua',
            'Anggota',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'BerhasilDaftar' => [
        'class' => "app\Master",
        '@' => 'BerhasilDaftar',
        'akses' => null
    ],
    'OTPLogin' => [
        'class' => "app\Master",
        '@' => 'OTPLogin',
        'akses' => null
    ],
    'ReSentOpt' => [
        'class' => "app\Master",
        '@' => 'ReSentOpt',
        'akses' => null
    ],

    'Dashboard' => [
        'class' => "app\Master",
        '@' => 'Dashboard',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Beranda' => [
        'class' => "app\Anggota",
        '@' => 'Beranda',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Upload-data' => [
        'class' => "app\Upload",
        '@' => 'Index',
        'akses' => [
            'Admin',
            'Sekretaris'

        ]
    ],
    'Proses-Upload' => [
        'class' => "app\Upload",
        '@' => 'ProsesUpload',
        'akses' => [
            'Admin',
            'Sekretaris'

        ]
    ],
    // 'Master--CRUD' => [
    //     'class' => "app\SHUController",
    //     '@' => 'CRUD',
    //     'akses' => [
    //         'Admin',
    //     ]
    // ],
    'SHU' => [
        'class' => "app\SHUController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SHU-Api' => [
        'class' => "app\SHUController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SHU-XLSX' => [
        'class' => "app\SHUController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SHU-Cetak' => [
        'class' => "app\SHUController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'SHU-CRUD' => [
        'class' => "app\SHUController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'Laporan' => ['class' => "app\Master", '@' => 'Laporan', 'akses' => []],

    'Master-Anggota' => [
        'class' => "app\Anggota",
        '@' => 'Index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Master-Anggota-Form' => [
        'class' => "app\Anggota",
        '@' => 'Form',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Master-Anggota-CRUD' => ['class' => "app\Anggota", '@' => 'CRUD', 'akses' => null],
    'Master-Anggota-Cetak-All' => [
        'class' => "app\Anggota",
        '@' => 'CetakAll',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Master-Anggota-Kartu-All' => [
        'class' => "app\Anggota",
        '@' => 'KartuAll',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Master-Anggota-Cetak' => [
        'class' => "app\Anggota",
        '@' => 'CetakAll',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Master-Anggota-CetakPendaftaran' => [
        'class' => "app\Anggota",
        '@' => 'CetakAll',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'Master-Anggota-Verifikasi' => [
        'class' => "app\Anggota",
        '@' => 'Verifikasi',
        'akses' => [
            'Admin',
            'Sekretaris',
        ]
    ],

    'User-CRUD' => [
        'class' => "app\Anggota",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengaturan' => [
        'class' => "app\Master",
        '@' => 'Pengaturan',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Profil' => [
        'class' => "app\Anggota",
        '@' => 'Profil',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Profil-Update' => [
        'class' => "app\Anggota",
        '@' => 'Profil',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Cetak-Kartu' => [
        'class' => "app\Anggota",
        '@' => 'CetakAll',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'AnjuranPejabatKoperasi' => [
        'class' => "app\Master",
        '@' => 'Coming',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'RapatPengawas' => [
        'class' => "app\Master",
        '@' => 'Coming',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'RapatPengurus' => [
        'class' => "app\Master",
        '@' => 'Coming',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Rapat' => [
        'class' => "app\Master",
        '@' => 'Coming',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    // 'Tamu' => ['class' => "app\Master", '@' => 'Coming', 'akses' => ['Admin', 'Anggota']],
    'AnjuranPejabatLain' => [
        'class' => "app\Master",
        '@' => 'Coming',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'AgendaSuratMasuk' => [
        'class' => "app\SuratMasukController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AgendaSuratMasukApi' => [
        'class' => "app\SuratMasukController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AgendaSuratMasuk-XLSX' => [
        'class' => "app\SuratMasukController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AgendaSuratMasuk-Cetak' => [
        'class' => "app\SuratMasukController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'AgendaSuratMasuk-CRUD' => [
        'class' => "app\SuratMasukController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'AgendaSuratKeluar' => [
        'class' => "app\SuratKeluarController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AgendaSuratKeluarApi' => [
        'class' => "app\SuratKeluarController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AgendaSuratKeluar-XLSX' => [
        'class' => "app\SuratKeluarController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AgendaSuratKeluar-Cetak' => [
        'class' => "app\SuratKeluarController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AgendaSuratKeluar-CRUD' => [
        'class' => "app\SuratKeluarController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'CatatanPengawas' => [
        'class' => "app\CatatanPengawasController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanPengawas-Api' => [
        'class' => "app\CatatanPengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanPengawas-XLSX' => [
        'class' => "app\CatatanPengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanPengawas-Cetak' => [
        'class' => "app\CatatanPengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanPengawas-CRUD' => [
        'class' => "app\CatatanPengawasController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'Inventaris' => [
        'class' => "app\InventarisController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Inventaris-Api' => [
        'class' => "app\InventarisController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Inventaris-XLSX' => [
        'class' => "app\InventarisController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Inventaris-Cetak' => [
        'class' => "app\InventarisController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Inventaris-CRUD' => [
        'class' => "app\InventarisController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'BukuTamu' => [
        'class' => "app\BukuTamuController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'BukuTamu-Api' => [
        'class' => "app\BukuTamuController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'BukuTamu-XLSX' => [
        'class' => "app\BukuTamuController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'BukuTamu-Cetak' => [
        'class' => "app\BukuTamuController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'BukuTamu-CRUD' => [
        'class' => "app\BukuTamuController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'AnjuranPejabatKoperasi' => [
        'class' => "app\AnjuranPejabatKoperasiController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPejabatKoperasi-Api' => [
        'class' => "app\AnjuranPejabatKoperasiController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPejabatKoperasi-XLSX' => [
        'class' => "app\AnjuranPejabatKoperasiController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPejabatKoperasi-Cetak' => [
        'class' => "app\AnjuranPejabatKoperasiController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPejabatKoperasi-CRUD' => [
        'class' => "app\AnjuranPejabatKoperasiController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'Simpanan' => [
        'class' => "app\SimpananController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Simpanan-Api' => [
        'class' => "app\SimpananController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Anggota',

            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Simpanan-XLSX' => [
        'class' => "app\SimpananController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Simpanan-Cetak' => [
        'class' => "app\SimpananController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Simpanan-CRUD' => [
        'class' => "app\SimpananController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Simpanan-MassAdd' => [
        'class' => "app\SimpananController",
        '@' => 'MassAdd',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Simpanan-MassDelete' => [
        'class' => "app\SimpananController",
        '@' => 'MassDelete',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Simpanan-HapusTahun' => [
        'class' => "app\SimpananController",
        '@' => 'HapusTahun',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],


    'TabunganUmroh' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmroh-Progres' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'Progress',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmroh-Api' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmroh-Komit' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'Komit',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmroh-Tiket' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'TiketStore',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmroh-Tiket-Detail' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'TiketDetail',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmroh-Tiket-Pesan' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'TiketPesan',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmroh-Tiket-Approval' => [
        'class' => "app\TabunganUmrohController",
        '@' => 'TiketApproval',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Api' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Mutasi' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'MutasiApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Setoran' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'Setoran',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Status' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'Status',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Tiket' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'TiketList',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Tiket-Detail' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'TiketDetail',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Tiket-Pesan' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'TiketPesan',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'TabunganUmrohAdmin-Tiket-Proses' => [
        'class' => "app\TabunganUmrohAdminController",
        '@' => 'TiketProses',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh' => [
        'class' => "app\PaketUmrohController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh-Api' => [
        'class' => "app\PaketUmrohController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh-XLSX' => [
        'class' => "app\PaketUmrohController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh-Cetak' => [
        'class' => "app\PaketUmrohController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh-CRUD' => [
        'class' => "app\PaketUmrohController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh-Brosur' => [
        'class' => "app\PaketUmrohController",
        '@' => 'Brosur',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh-Restore' => [
        'class' => "app\PaketUmrohController",
        '@' => 'Restore',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'PaketUmroh-ForceDelete' => [
        'class' => "app\PaketUmrohController",
        '@' => 'ForceDelete',
        'akses' => [
            'Admin'
        ]
    ],
    'JadwalUmroh' => [
        'class' => "app\JadwalUmrohController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'JadwalUmroh-Api' => [
        'class' => "app\JadwalUmrohController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'JadwalUmroh-XLSX' => [
        'class' => "app\JadwalUmrohController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'JadwalUmroh-Cetak' => [
        'class' => "app\JadwalUmrohController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'JadwalUmroh-CRUD' => [
        'class' => "app\JadwalUmrohController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'JadwalUmroh-Restore' => [
        'class' => "app\JadwalUmrohController",
        '@' => 'Restore',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'JadwalUmroh-ForceDelete' => [
        'class' => "app\JadwalUmrohController",
        '@' => 'ForceDelete',
        'akses' => [
            'Admin'
        ]
    ],
    'Pengurus' => [
        'class' => "app\PengurusController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengurus-Api' => [
        'class' => "app\PengurusController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengurus-XLSX' => [
        'class' => "app\PengurusController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengurus-Cetak' => [
        'class' => "app\PengurusController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengurus-CRUD' => [
        'class' => "app\PengurusController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'Pengawas' => [
        'class' => "app\PengawasController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengawas-Api' => [
        'class' => "app\PengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengawas-XLSX' => [
        'class' => "app\PengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengawas-Cetak' => [
        'class' => "app\PengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pengawas-CRUD' => [
        'class' => "app\PengawasController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SaranAnggota' => [
        'class' => "app\SaranAnggotaController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SaranAnggota-Api' => [
        'class' => "app\SaranAnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Anggota',

            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SaranAnggota-XLSX' => [
        'class' => "app\SaranAnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SaranAnggota-Cetak' => [
        'class' => "app\SaranAnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SaranAnggota-CRUD' => [
        'class' => "app\SaranAnggotaController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Anggota',

            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPenjabatPemerintahLainnya' => [
        'class' => "app\AnjuranPenjabatPemerintahLainnyaController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPenjabatPemerintahLainnya-Api' => [
        'class' => "app\AnjuranPenjabatPemerintahLainnyaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPenjabatPemerintahLainnya-XLSX' => [
        'class' => "app\AnjuranPenjabatPemerintahLainnyaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPenjabatPemerintahLainnya-Cetak' => [
        'class' => "app\AnjuranPenjabatPemerintahLainnyaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'AnjuranPenjabatPemerintahLainnya-CRUD' => [
        'class' => "app\AnjuranPenjabatPemerintahLainnyaController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanKejadianPenting' => [
        'class' => "app\CatatanKejadianPentingController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanKejadianPenting-Api' => [
        'class' => "app\CatatanKejadianPentingController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanKejadianPenting-XLSX' => [
        'class' => "app\CatatanKejadianPentingController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanKejadianPenting-Cetak' => [
        'class' => "app\CatatanKejadianPentingController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'CatatanKejadianPenting-CRUD' => [
        'class' => "app\CatatanKejadianPentingController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengurus' => [
        'class' => "app\NotulenRapatPengurusController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengurus-Api' => [
        'class' => "app\NotulenRapatPengurusController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengurus-XLSX' => [
        'class' => "app\NotulenRapatPengurusController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengurus-Cetak' => [
        'class' => "app\NotulenRapatPengurusController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengurus-CRUD' => [
        'class' => "app\NotulenRapatPengurusController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengawas' => [
        'class' => "app\NotulenRapatPengawasController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengawas-Api' => [
        'class' => "app\NotulenRapatPengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengawas-XLSX' => [
        'class' => "app\NotulenRapatPengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengawas-Cetak' => [
        'class' => "app\NotulenRapatPengawasController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatPengawas-CRUD' => [
        'class' => "app\NotulenRapatPengawasController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatAnggota' => [
        'class' => "app\NotulenRapatAnggotaController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatAnggota-Api' => [
        'class' => "app\NotulenRapatAnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatAnggota-XLSX' => [
        'class' => "app\NotulenRapatAnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatAnggota-Cetak' => [
        'class' => "app\NotulenRapatAnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'NotulenRapatAnggota-CRUD' => [
        'class' => "app\NotulenRapatAnggotaController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pegawai' => [
        'class' => "app\PegawaiController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pegawai-Api' => [
        'class' => "app\PegawaiController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pegawai-XLSX' => [
        'class' => "app\PegawaiController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pegawai-Cetak' => [
        'class' => "app\PegawaiController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Pegawai-CRUD' => [
        'class' => "app\PegawaiController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Highlights' => [
        'class' => "app\HighlightsController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Highlights-Api' => [
        'class' => "app\HighlightsController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Highlights-XLSX' => [
        'class' => "app\HighlightsController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Highlights-Cetak' => [
        'class' => "app\HighlightsController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Highlights-CRUD' => [
        'class' => "app\HighlightsController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Anggota' => [
        'class' => "app\AnggotaController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Anggota-Api' => [
        'class' => "app\AnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Anggota-XLSX' => [
        'class' => "app\AnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Anggota-Cetak' => [
        'class' => "app\AnggotaController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Anggota-CRUD' => [
        'class' => "app\AnggotaController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],

    'ExitManajemen' => [
        'class' => "app\Master",
        '@' => 'Coming',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SuratKuasaOnline' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SuratKuasaOnline-Api' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SuratKuasaOnline-XLSX' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SuratKuasaOnline-Cetak' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SuratKuasaOnline-CRUD' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'SuratKuasaOnline-HapusAll' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'HapusAll',
        'akses' => [
            'Admin'
        ]
    ],
    'SuratKuasaOnline-AdminCampaigns' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'AdminCampaignsApi',
        'akses' => ['Admin']
    ],
    'SuratKuasaOnline-AdminCampaigns-Write' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'AdminCampaignsWrite',
        'akses' => ['Admin']
    ],
    'SuratKuasaOnline-AdminMeetingTypes' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'AdminMeetingTypesApi',
        'akses' => ['Admin']
    ],
    'SuratKuasaOnline-AdminMeetingTypes-Write' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'AdminMeetingTypesWrite',
        'akses' => ['Admin']
    ],
    'SuratKuasaOnline-AdminAudit' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'AdminAuditApi',
        'akses' => ['Admin']
    ],
    'SuratKuasaOnline-MemberCampaigns' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'MemberCampaignsApi',
        'akses' => ['Anggota', 'Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I', 'Bendahara II', 'Pengawas']
    ],
    'SuratKuasaOnline-MemberHistory' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'MemberHistoryApi',
        'akses' => ['Anggota', 'Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I', 'Bendahara II', 'Pengawas']
    ],
    'SuratKuasaOnline-MemberApprove' => [
        'class' => "app\SuratKuasaOnlineController",
        '@' => 'MemberApprove',
        'akses' => ['Anggota', 'Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I', 'Bendahara II', 'Pengawas']
    ],
    'Log' => [
        'class' => "app\LogController",
        '@' => 'index',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Log-Api' => [
        'class' => "app\LogController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Log-XLSX' => [
        'class' => "app\LogController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Log-Cetak' => [
        'class' => "app\LogController",
        '@' => 'indexApi',
        'akses' => [
            'Admin',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],
    'Log-CRUD' => [
        'class' => "app\LogController",
        '@' => 'CRUD',
        'akses' => [
            'Admin',
            'Anggota',
            'Ketua',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara I',
            'Bendahara II',
            'Pengawas',
            'Manajemen'
        ]
    ],



    'SearchBank' => [
        'class' => "app\Master",
        '@' => 'SearchBank',
        'akses' => null,
    ],

    'Login' => [
        'class' => "app\Master",
        '@' => 'Login',
        'akses' => null,
    ],
    'ProsesLogin' => [
        'class' => "app\Master",
        '@' => 'ProsesLogin',
        'akses' => null,
    ],


    'Daftar' => [
        'class' => "app\Master",
        '@' => 'Daftar',
        'akses' => null,
    ],
    'ResetPass' => [
        'class' => "app\Master",
        '@' => 'ResetPass',
        'akses' => null,
    ],
    'TokenReset' => [
        'class' => "app\Master",
        '@' => 'TokenReset',
        'akses' => null,
    ],

    'Logout' => [
        'class' => "app\Master",
        '@' => 'Logout',
        'akses' => null,
    ],
    'Layout' => [
        'class' => "app\Master",
        '@' => 'Layout',
        'akses' => null,
    ],
];

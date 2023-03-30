<?php

$route = [

    'Dashboard' => ['class' => "app\Master", '@' => 'Dashboard', 'akses' => ['Admin']],
    'Beranda' => ['class' => "app\Penyakit", '@' => 'Index', 'akses' => null],

    'Laporan' => ['class' => "app\Master", '@' => 'Laporan', 'akses' => []],

    'Master-Anggota' => ['class' => "app\Anggota", '@' => 'Index', 'akses' => ['Admin']],
    'Master-Anggota-Form' => ['class' => "app\Anggota", '@' => 'Form', 'akses' => ['Admin']],
    'Master-Anggota-CRUD' => ['class' => "app\Anggota", '@' => 'CRUD', 'akses' => null],
    'Master-Anggota-Cetak-All' => ['class' => "app\Anggota", '@' => 'CetakAll', 'akses' => ['Admin']],
    'Master-Anggota-Cetak' => ['class' => "app\Anggota", '@' => 'CetakAll', 'akses' => ['Admin', 'Anggota']],
    'Master-Anggota-Verifikasi' => ['class' => "app\Anggota", '@' => 'Verifikasi', 'akses' => ['Admin']],

    'User-CRUD' => ['class' => "app\Anggota", '@' => 'CRUD', 'akses' => ['Admin']],
    'Pengaturan' => ['class' => "app\Master", '@' => 'Pengaturan', 'akses' => ['Admin']],
    'Profil' => ['class' => "app\Anggota", '@' => 'Profil', 'akses' => ['Admin', 'Anggota']],
    'Profil-Update' => ['class' => "app\Anggota", '@' => 'Profil', 'akses' => ['Admin', 'Anggota']],


    // 'Cuti' => ['class' => "app\Cuti", '@' => 'Index', 'akses' => ['Admin']],
    // 'Cuti-Form' => ['class' => "app\Cuti", '@' => 'Form', 'akses' => ['Admin']],
    // 'Cuti-CRUD' => ['class' => "app\Cuti", '@' => 'CRUD', 'akses' => ['Admin']],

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


    'Daftar' => [
        'class' => "app\Master",
        '@' => 'Daftar',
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

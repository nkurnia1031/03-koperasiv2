CREATE TABLE `rekening`(
    `idRekening` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `idAnggota` INT NOT NULL COMMENT 'Anggota',
    `atasNama` VARCHAR(255) NULL COMMENT 'Atas Nama',
    `noRekening` VARCHAR(255) NULL COMMENT 'No. Rekening',
    `bank` VARCHAR(255) NULL,
    `cabang` VARCHAR(255) NULL
);

CREATE TABLE `varifikasi`(
    `idVerifikasi` INT UNSIGNED PRIMARY KEY NOT NULL AUTO_INCREMENT,
    `idAnggota` INT NULL COMMENT 'Anggota',
    `oleh` INT NULL COMMENT 'Oleh',
    `tanggal` DATETIME NULL
);

CREATE TABLE `anggota`(
    `idAnggota` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `noAnggota` VARCHAR(255) NULL COMMENT 'No Anggota',
    `nama` VARCHAR(255) NULL COMMENT 'Nama Lengkap (sesuai KTP)',
    `jk` VARCHAR(255) NULL COMMENT 'Jenis Kelamin',
    `agama` VARCHAR(255) NULL COMMENT 'Agama',
    `noKTP` VARCHAR(255) NULL COMMENT 'Nomor KTP',
    `tempatLahir` VARCHAR(255) NULL COMMENT 'Tempat Lahir',
    `tanggalLahir` DATE NULL COMMENT 'Tanggal Lahir',
    `alamat` TEXT NULL COMMENT 'Alamat (sesuai KTP)',
    `kelurahan` VARCHAR(255) NULL COMMENT 'Kelurahan',
    `kecamatan` VARCHAR(255) NULL COMMENT 'Kecamatan',
    `kota` VARCHAR(255) NULL COMMENT 'Kotamadya/ Kabupaten',
    `kodePos` VARCHAR(255) NULL COMMENT 'Kode Pos',
    `noTelepon` VARCHAR(255) NULL COMMENT 'No. Telepon',
    `email` VARCHAR(255) NULL COMMENT 'Email',
    `statusTempatTinggal` VARCHAR(255) NULL COMMENT 'Status Tempat Tinggal',
    `pendidikan` VARCHAR(255) NULL COMMENT 'Pendidikan Terakhir',
    `statusPerkawinan` VARCHAR(255) NULL COMMENT 'Status Perkawinan',
    `namaIbuKandung` VARCHAR(255) NULL COMMENT 'Nama Ibu Kandung',
    `namaAhliWaris` VARCHAR(255) NULL COMMENT 'Nama Ahli Waris',
    `hubunganAhliWaris` VARCHAR(255) NULL COMMENT 'Hubungan ahli waris',
    `npwp` VARCHAR(255) NULL COMMENT 'NPWP Pribadi / (suami/istri)',
    `unit` TEXT NULL COMMENT 'Unit / Bagian / Jabatan',
    `nomorPekerja` VARCHAR(255) NULL COMMENT 'Nomor Pekerja',
    `pengangkatanKaryawanTetap` DATE NULL COMMENT 'Pengangkatan karyawan tetap',
    `simpananPokok` INT NULL COMMENT 'Simpanan Pokok'
);

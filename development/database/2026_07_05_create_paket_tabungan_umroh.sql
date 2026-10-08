CREATE TABLE IF NOT EXISTS `umroh_paket` (
  `idPaketUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `kodePaket` varchar(50) NOT NULL COMMENT 'Kode Paket',
  `namaPaket` varchar(150) NOT NULL COMMENT 'Nama Paket',
  `namaPpiu` varchar(150) DEFAULT NULL COMMENT 'Nama PPIU',
  `noIzinPpiu` varchar(100) DEFAULT NULL COMMENT 'Nomor Izin PPIU',
  `jenisPaket` enum('Reguler','Plus','Ramadhan','Custom') NOT NULL DEFAULT 'Reguler' COMMENT 'Jenis Paket',
  `hargaDasar` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Harga Dasar',
  `uangMukaMinimal` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Uang Muka Minimal',
  `durasiHari` int(11) NOT NULL DEFAULT 9 COMMENT 'Durasi Hari',
  `hotelMakkah` varchar(150) DEFAULT NULL COMMENT 'Hotel Makkah',
  `hotelMadinah` varchar(150) DEFAULT NULL COMMENT 'Hotel Madinah',
  `maskapai` varchar(150) DEFAULT NULL COMMENT 'Maskapai',
  `fasilitas` text DEFAULT NULL COMMENT 'Fasilitas',
  `deskripsi` text DEFAULT NULL COMMENT 'Deskripsi',
  `gambar` varchar(255) DEFAULT NULL COMMENT 'Gambar',
  `brosur` varchar(255) DEFAULT NULL COMMENT 'Brosur Paket PDF',
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' COMMENT 'Status',
  `urutan` int(11) NOT NULL DEFAULT 0 COMMENT 'Urutan',
  PRIMARY KEY (`idPaketUmroh`),
  UNIQUE KEY `uk_umroh_paket_kode` (`kodePaket`),
  KEY `idx_umroh_paket_status` (`status`),
  FULLTEXT KEY `ft_umroh_paket` (`kodePaket`,`namaPaket`,`namaPpiu`,`noIzinPpiu`,`fasilitas`,`deskripsi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `umroh_jadwal_keberangkatan` (
  `idJadwalUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `idPaketUmroh` int(11) NOT NULL COMMENT 'Paket Umroh',
  `tanggalBerangkat` date NOT NULL COMMENT 'Tanggal Berangkat',
  `tanggalPulang` date NOT NULL COMMENT 'Tanggal Pulang',
  `deadlinePelunasan` date NOT NULL COMMENT 'Deadline Pelunasan',
  `hargaPaket` bigint(20) DEFAULT NULL COMMENT 'Harga Paket',
  `kuota` int(11) NOT NULL DEFAULT 0 COMMENT 'Kuota',
  `status` enum('Dibuka','Penuh','Berangkat','Dibatalkan') NOT NULL DEFAULT 'Dibuka' COMMENT 'Status',
  `catatan` text DEFAULT NULL COMMENT 'Catatan',
  PRIMARY KEY (`idJadwalUmroh`),
  KEY `idx_umroh_jadwal_paket` (`idPaketUmroh`),
  KEY `idx_umroh_jadwal_tanggal` (`tanggalBerangkat`),
  KEY `idx_umroh_jadwal_status` (`status`),
  FULLTEXT KEY `ft_umroh_jadwal` (`catatan`),
  CONSTRAINT `fk_umroh_jadwal_paket` FOREIGN KEY (`idPaketUmroh`) REFERENCES `umroh_paket` (`idPaketUmroh`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `umroh_tabungan` (
  `idTabunganUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `idAnggota` int(10) UNSIGNED NOT NULL COMMENT 'Anggota',
  `idPaketUmroh` int(11) NOT NULL COMMENT 'Paket Umroh',
  `idJadwalUmroh` int(11) DEFAULT NULL COMMENT 'Jadwal Keberangkatan',
  `jumlahOrang` int(11) NOT NULL DEFAULT 1 COMMENT 'Jumlah Orang',
  `targetDana` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Target Dana',
  `uangMuka` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Uang Muka',
  `setoranRencanaBulanan` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Rencana Setoran Bulanan',
  `tanggalMulai` date NOT NULL COMMENT 'Tanggal Mulai',
  `status` enum('Aktif','Lunas','Berangkat','Batal') NOT NULL DEFAULT 'Aktif' COMMENT 'Status',
  `catatan` text DEFAULT NULL COMMENT 'Catatan',
  PRIMARY KEY (`idTabunganUmroh`),
  KEY `idx_umroh_tabungan_anggota` (`idAnggota`),
  KEY `idx_umroh_tabungan_paket` (`idPaketUmroh`),
  KEY `idx_umroh_tabungan_jadwal` (`idJadwalUmroh`),
  KEY `idx_umroh_tabungan_status` (`status`),
  CONSTRAINT `fk_umroh_tabungan_anggota` FOREIGN KEY (`idAnggota`) REFERENCES `anggota` (`idAnggota`) ON UPDATE CASCADE,
  CONSTRAINT `fk_umroh_tabungan_paket` FOREIGN KEY (`idPaketUmroh`) REFERENCES `umroh_paket` (`idPaketUmroh`) ON UPDATE CASCADE,
  CONSTRAINT `fk_umroh_tabungan_jadwal` FOREIGN KEY (`idJadwalUmroh`) REFERENCES `umroh_jadwal_keberangkatan` (`idJadwalUmroh`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `umroh_tabungan_mutasi` (
  `idMutasiUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `idTabunganUmroh` int(11) NOT NULL COMMENT 'Tabungan Umroh',
  `tanggal` date NOT NULL COMMENT 'Tanggal',
  `periodeBulan` tinyint(2) DEFAULT NULL COMMENT 'Periode Bulan',
  `periodeTahun` year DEFAULT NULL COMMENT 'Periode Tahun',
  `tipe` enum('Setoran','Koreksi','Penarikan') NOT NULL DEFAULT 'Setoran' COMMENT 'Tipe',
  `nominal` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Nominal',
  `keterangan` text DEFAULT NULL COMMENT 'Keterangan',
  `createdBy` int(10) UNSIGNED DEFAULT NULL COMMENT 'Diinput Oleh',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal Input',
  PRIMARY KEY (`idMutasiUmroh`),
  KEY `idx_umroh_mutasi_tabungan` (`idTabunganUmroh`),
  KEY `idx_umroh_mutasi_tanggal` (`tanggal`),
  KEY `idx_umroh_mutasi_periode` (`periodeTahun`,`periodeBulan`),
  CONSTRAINT `fk_umroh_mutasi_tabungan` FOREIGN KEY (`idTabunganUmroh`) REFERENCES `umroh_tabungan` (`idTabunganUmroh`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `umroh_tabungan_tiket` (
  `idTiketUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID Tiket',
  `idTabunganUmroh` int(11) NOT NULL COMMENT 'Tabungan Umroh',
  `idAnggota` int(10) UNSIGNED NOT NULL COMMENT 'Anggota',
  `jenis` enum('Pembatalan','Tambah Orang','Upgrade Paket','Ganti Jadwal','Penarikan Dana','Lainnya') NOT NULL DEFAULT 'Lainnya' COMMENT 'Jenis Request',
  `judul` varchar(180) NOT NULL COMMENT 'Judul',
  `detail` text DEFAULT NULL COMMENT 'Detail Request',
  `payload` text DEFAULT NULL COMMENT 'Data Tambahan JSON',
  `status` enum('Menunggu Review','Butuh Info Anggota','Disetujui','Ditolak','Diproses','Selesai') NOT NULL DEFAULT 'Menunggu Review' COMMENT 'Status Tiket',
  `createdBy` int(10) UNSIGNED DEFAULT NULL COMMENT 'Dibuat Oleh',
  `assignedTo` int(10) UNSIGNED DEFAULT NULL COMMENT 'Ditangani Oleh',
  `resolvedBy` int(10) UNSIGNED DEFAULT NULL COMMENT 'Diselesaikan Oleh',
  `resolvedAt` datetime DEFAULT NULL COMMENT 'Tanggal Selesai',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal Dibuat',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Tanggal Update',
  PRIMARY KEY (`idTiketUmroh`),
  KEY `idx_umroh_tiket_tabungan` (`idTabunganUmroh`),
  KEY `idx_umroh_tiket_anggota` (`idAnggota`),
  KEY `idx_umroh_tiket_status` (`status`),
  KEY `idx_umroh_tiket_jenis` (`jenis`),
  CONSTRAINT `fk_umroh_tiket_tabungan` FOREIGN KEY (`idTabunganUmroh`) REFERENCES `umroh_tabungan` (`idTabunganUmroh`) ON UPDATE CASCADE,
  CONSTRAINT `fk_umroh_tiket_anggota` FOREIGN KEY (`idAnggota`) REFERENCES `anggota` (`idAnggota`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `umroh_tabungan_tiket_pesan` (
  `idPesanTiketUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID Pesan',
  `idTiketUmroh` int(11) NOT NULL COMMENT 'Tiket',
  `pengirimRole` enum('Anggota','Admin') NOT NULL DEFAULT 'Anggota' COMMENT 'Role Pengirim',
  `idPengirim` int(10) UNSIGNED DEFAULT NULL COMMENT 'Pengirim',
  `pesan` text NOT NULL COMMENT 'Pesan',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal Pesan',
  PRIMARY KEY (`idPesanTiketUmroh`),
  KEY `idx_umroh_tiket_pesan_tiket` (`idTiketUmroh`),
  CONSTRAINT `fk_umroh_tiket_pesan_tiket` FOREIGN KEY (`idTiketUmroh`) REFERENCES `umroh_tabungan_tiket` (`idTiketUmroh`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `umroh_tabungan_perubahan` (
  `idPerubahanUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID Perubahan',
  `idTabunganUmroh` int(11) NOT NULL COMMENT 'Tabungan Umroh',
  `idTiketUmroh` int(11) DEFAULT NULL COMMENT 'Tiket Terkait',
  `jenis` enum('Pembatalan','Tambah Orang','Upgrade Paket','Ganti Jadwal','Penarikan Dana','Status','Lainnya') NOT NULL DEFAULT 'Lainnya' COMMENT 'Jenis Perubahan',
  `dataSebelum` text DEFAULT NULL COMMENT 'Data Sebelum JSON',
  `dataSesudah` text DEFAULT NULL COMMENT 'Data Sesudah JSON',
  `catatan` text DEFAULT NULL COMMENT 'Catatan',
  `createdBy` int(10) UNSIGNED DEFAULT NULL COMMENT 'Dibuat Oleh',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal Dibuat',
  PRIMARY KEY (`idPerubahanUmroh`),
  KEY `idx_umroh_perubahan_tabungan` (`idTabunganUmroh`),
  KEY `idx_umroh_perubahan_tiket` (`idTiketUmroh`),
  CONSTRAINT `fk_umroh_perubahan_tabungan` FOREIGN KEY (`idTabunganUmroh`) REFERENCES `umroh_tabungan` (`idTabunganUmroh`) ON UPDATE CASCADE,
  CONSTRAINT `fk_umroh_perubahan_tiket` FOREIGN KEY (`idTiketUmroh`) REFERENCES `umroh_tabungan_tiket` (`idTiketUmroh`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
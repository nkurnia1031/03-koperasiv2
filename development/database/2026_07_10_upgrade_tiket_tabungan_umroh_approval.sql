-- Prasyarat: tabel tiket dan tabel pendukung harus sudah dibuat terlebih dahulu.
DROP PROCEDURE IF EXISTS ensure_umroh_ticket_upgrade_prerequisite;
DELIMITER //
CREATE PROCEDURE ensure_umroh_ticket_upgrade_prerequisite()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umroh_tabungan_tiket'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Import tidak berurutan: jalankan 2026_07_10_create_tiket_tabungan_umroh.sql terlebih dahulu.';
  END IF;
END//
DELIMITER ;
CALL ensure_umroh_ticket_upgrade_prerequisite();
DROP PROCEDURE IF EXISTS ensure_umroh_ticket_upgrade_prerequisite;

ALTER TABLE `umroh_tabungan_tiket`
  MODIFY `status` enum('Menunggu Review','Butuh Info Anggota','Menunggu Persetujuan Anggota','Menunggu Persetujuan Admin','Disetujui','Ditolak','Diproses','Selesai') NOT NULL DEFAULT 'Menunggu Review' COMMENT 'Status Tiket';

DROP PROCEDURE IF EXISTS add_umroh_ticket_column;
DELIMITER //
CREATE PROCEDURE add_umroh_ticket_column(IN tableName VARCHAR(80), IN columnName VARCHAR(80), IN ddl TEXT)
BEGIN
  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = tableName
      AND COLUMN_NAME = columnName
  ) THEN
    SET @sql = CONCAT('ALTER TABLE `', tableName, '` ADD COLUMN ', ddl);
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END//
DELIMITER ;

CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'sumber', "`sumber` enum('Anggota','Admin') NOT NULL DEFAULT 'Anggota' COMMENT 'Pembuat Request' AFTER `status`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'prosesDana', "`prosesDana` enum('Belum Diputuskan','Dikembalikan','Diendapkan') NOT NULL DEFAULT 'Belum Diputuskan' COMMENT 'Rencana Dana' AFTER `sumber`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'adminApprovedBy', "`adminApprovedBy` int(10) UNSIGNED DEFAULT NULL COMMENT 'Admin Approve' AFTER `resolvedAt`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'adminApprovedAt', "`adminApprovedAt` datetime DEFAULT NULL COMMENT 'Waktu Admin Approve' AFTER `adminApprovedBy`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'adminApprovedIp', "`adminApprovedIp` varchar(80) DEFAULT NULL COMMENT 'IP Admin Approve' AFTER `adminApprovedAt`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'adminApprovedDevice', "`adminApprovedDevice` text DEFAULT NULL COMMENT 'Device Admin Approve' AFTER `adminApprovedIp`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'adminApprovedLokasi', "`adminApprovedLokasi` varchar(180) DEFAULT NULL COMMENT 'Lokasi Admin Approve' AFTER `adminApprovedDevice`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'anggotaApprovedBy', "`anggotaApprovedBy` int(10) UNSIGNED DEFAULT NULL COMMENT 'Anggota Approve' AFTER `adminApprovedLokasi`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'anggotaApprovedAt', "`anggotaApprovedAt` datetime DEFAULT NULL COMMENT 'Waktu Anggota Approve' AFTER `anggotaApprovedBy`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'anggotaApprovedIp', "`anggotaApprovedIp` varchar(80) DEFAULT NULL COMMENT 'IP Anggota Approve' AFTER `anggotaApprovedAt`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'anggotaApprovedDevice', "`anggotaApprovedDevice` text DEFAULT NULL COMMENT 'Device Anggota Approve' AFTER `anggotaApprovedIp`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket', 'anggotaApprovedLokasi', "`anggotaApprovedLokasi` varchar(180) DEFAULT NULL COMMENT 'Lokasi Anggota Approve' AFTER `anggotaApprovedDevice`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket_pesan', 'ip', "`ip` varchar(80) DEFAULT NULL COMMENT 'IP Pengirim' AFTER `pesan`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket_pesan', 'device', "`device` text DEFAULT NULL COMMENT 'Device Pengirim' AFTER `ip`");
CALL add_umroh_ticket_column('umroh_tabungan_tiket_pesan', 'lokasi', "`lokasi` varchar(180) DEFAULT NULL COMMENT 'Lokasi Pengirim' AFTER `device`");
CALL add_umroh_ticket_column('umroh_tabungan_perubahan', 'ip', "`ip` varchar(80) DEFAULT NULL COMMENT 'IP Aksi' AFTER `createdBy`");
CALL add_umroh_ticket_column('umroh_tabungan_perubahan', 'device', "`device` text DEFAULT NULL COMMENT 'Device Aksi' AFTER `ip`");
CALL add_umroh_ticket_column('umroh_tabungan_perubahan', 'lokasi', "`lokasi` varchar(180) DEFAULT NULL COMMENT 'Lokasi Aksi' AFTER `device`");

DROP PROCEDURE IF EXISTS add_umroh_ticket_column;

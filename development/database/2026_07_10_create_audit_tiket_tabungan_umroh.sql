-- Prasyarat: upgrade approval wajib selesai sebelum audit melakukan backfill.
DROP PROCEDURE IF EXISTS ensure_umroh_ticket_audit_prerequisite;
DELIMITER //
CREATE PROCEDURE ensure_umroh_ticket_audit_prerequisite()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'umroh_tabungan_tiket'
  ) OR NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'umroh_tabungan_tiket'
      AND COLUMN_NAME IN ('adminApprovedAt', 'anggotaApprovedAt')
    GROUP BY TABLE_NAME
    HAVING COUNT(*) = 2
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Import tidak berurutan: jalankan create_tiket lalu upgrade_tiket_tabungan_umroh_approval.sql sebelum audit.';
  END IF;
END//
DELIMITER ;
CALL ensure_umroh_ticket_audit_prerequisite();
DROP PROCEDURE IF EXISTS ensure_umroh_ticket_audit_prerequisite;

CREATE TABLE IF NOT EXISTS `umroh_tabungan_tiket_audit` (
  `idAuditTiketUmroh` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID Audit Tiket',
  `idTiketUmroh` int(11) NOT NULL COMMENT 'Tiket',
  `aktorRole` enum('Anggota','Admin','Sistem') NOT NULL DEFAULT 'Sistem' COMMENT 'Peran Pelaku',
  `aktorId` int(10) UNSIGNED DEFAULT NULL COMMENT 'ID Pelaku',
  `aktorNama` varchar(255) DEFAULT NULL COMMENT 'Nama Pelaku Saat Aksi',
  `aksi` varchar(80) NOT NULL COMMENT 'Aksi Audit',
  `keputusan` enum('Setuju','Tolak') DEFAULT NULL COMMENT 'Keputusan',
  `statusSebelum` varchar(80) DEFAULT NULL COMMENT 'Status Sebelum',
  `statusSesudah` varchar(80) DEFAULT NULL COMMENT 'Status Sesudah',
  `catatan` text DEFAULT NULL COMMENT 'Catatan Aksi',
  `ip` varchar(80) DEFAULT NULL COMMENT 'IP Pelaku',
  `device` text DEFAULT NULL COMMENT 'Device Pelaku',
  `lokasi` varchar(180) DEFAULT NULL COMMENT 'Kota atau Lokasi Pelaku',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu Aksi',
  PRIMARY KEY (`idAuditTiketUmroh`),
  KEY `idx_umroh_tiket_audit_tiket` (`idTiketUmroh`),
  KEY `idx_umroh_tiket_audit_keputusan` (`keputusan`),
  KEY `idx_umroh_tiket_audit_waktu` (`created_at`),
  CONSTRAINT `fk_umroh_tiket_audit_tiket` FOREIGN KEY (`idTiketUmroh`) REFERENCES `umroh_tabungan_tiket` (`idTiketUmroh`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Backfill keputusan yang sudah tersimpan sebelum tabel audit tersedia.
INSERT INTO `umroh_tabungan_tiket_audit`
  (`idTiketUmroh`, `aktorRole`, `aktorId`, `aktorNama`, `aksi`, `keputusan`, `statusSebelum`, `statusSesudah`, `ip`, `device`, `lokasi`, `created_at`)
SELECT
  tk.idTiketUmroh,
  'Admin',
  tk.adminApprovedBy,
  a.nama,
  'Menyetujui Proposal',
  'Setuju',
  NULL,
  'Menunggu Persetujuan Anggota',
  tk.adminApprovedIp,
  tk.adminApprovedDevice,
  tk.adminApprovedLokasi,
  tk.adminApprovedAt
FROM umroh_tabungan_tiket tk
LEFT JOIN anggota a ON a.idAnggota = tk.adminApprovedBy
WHERE tk.adminApprovedAt IS NOT NULL
  AND NOT EXISTS (
    SELECT 1
    FROM umroh_tabungan_tiket_audit au
    WHERE au.idTiketUmroh = tk.idTiketUmroh
      AND au.aktorRole = 'Admin'
      AND au.keputusan = 'Setuju'
      AND au.created_at = tk.adminApprovedAt
  );

INSERT INTO `umroh_tabungan_tiket_audit`
  (`idTiketUmroh`, `aktorRole`, `aktorId`, `aktorNama`, `aksi`, `keputusan`, `statusSebelum`, `statusSesudah`, `ip`, `device`, `lokasi`, `created_at`)
SELECT
  tk.idTiketUmroh,
  'Anggota',
  tk.anggotaApprovedBy,
  a.nama,
  CASE WHEN tk.status = 'Ditolak' THEN 'Menolak Proposal' ELSE 'Menyetujui Proposal' END,
  CASE WHEN tk.status = 'Ditolak' THEN 'Tolak' ELSE 'Setuju' END,
  'Menunggu Persetujuan Anggota',
  CASE WHEN tk.status = 'Ditolak' THEN 'Ditolak' ELSE 'Disetujui' END,
  tk.anggotaApprovedIp,
  tk.anggotaApprovedDevice,
  tk.anggotaApprovedLokasi,
  tk.anggotaApprovedAt
FROM umroh_tabungan_tiket tk
LEFT JOIN anggota a ON a.idAnggota = tk.anggotaApprovedBy
WHERE tk.anggotaApprovedAt IS NOT NULL
  AND NOT EXISTS (
    SELECT 1
    FROM umroh_tabungan_tiket_audit au
    WHERE au.idTiketUmroh = tk.idTiketUmroh
      AND au.aktorRole = 'Anggota'
      AND au.created_at = tk.anggotaApprovedAt
  );

UPDATE umroh_tabungan_tiket_audit au
INNER JOIN umroh_tabungan_tiket tk ON tk.idTiketUmroh = au.idTiketUmroh
SET au.statusSesudah = CASE WHEN au.keputusan = 'Tolak' THEN 'Ditolak' ELSE 'Disetujui' END
WHERE au.aktorRole = 'Anggota'
  AND au.aksi IN ('Menyetujui Proposal', 'Menolak Proposal')
  AND au.keputusan IS NOT NULL;

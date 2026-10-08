SET @jumlah_orang_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'umroh_tabungan'
    AND COLUMN_NAME = 'jumlahOrang'
);

SET @jumlah_orang_sql = IF(
  @jumlah_orang_exists = 0,
  'ALTER TABLE `umroh_tabungan` ADD COLUMN `jumlahOrang` int(11) NOT NULL DEFAULT 1 COMMENT ''Jumlah Orang'' AFTER `idJadwalUmroh`',
  'SELECT 1'
);

PREPARE jumlah_orang_stmt FROM @jumlah_orang_sql;
EXECUTE jumlah_orang_stmt;
DEALLOCATE PREPARE jumlah_orang_stmt;

UPDATE `umroh_tabungan`
SET `jumlahOrang` = 1
WHERE `jumlahOrang` IS NULL OR `jumlahOrang` < 1;
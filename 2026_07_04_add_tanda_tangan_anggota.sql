-- Idempoten: aman dijalankan ulang setelah kolom sudah tersedia.
SET @column_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'anggota'
    AND COLUMN_NAME = 'tandaTangan'
);
SET @after_column := IF(
  EXISTS (
    SELECT 1
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'anggota'
      AND COLUMN_NAME = 'status'
  ),
  ' AFTER `status`',
  ' AFTER `idAnggota`'
);
SET @sql_tanda_tangan := IF(
  @column_exists = 0,
  CONCAT('ALTER TABLE `anggota` ADD COLUMN `tandaTangan` LONGTEXT NULL COMMENT ''Tanda Tangan SVG''', @after_column),
  'SELECT 1'
);
PREPARE stmt_tanda_tangan FROM @sql_tanda_tangan;
EXECUTE stmt_tanda_tangan;
DEALLOCATE PREPARE stmt_tanda_tangan;

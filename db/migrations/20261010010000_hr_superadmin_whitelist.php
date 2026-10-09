<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrSuperadminWhitelist extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_superadmin_whitelist (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nomorPekerja VARCHAR(64) NOT NULL,
    idAnggota BIGINT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT NULL,
    created_at DATETIME NOT NULL,
    revoked_by BIGINT NULL,
    revoked_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_superadmin_worker_number (nomorPekerja),
    KEY idx_hr_superadmin_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        foreach (['000000', '111111'] as $workerNumber) {
            $number = $this->quote($workerNumber);
            $this->execute(
                "INSERT IGNORE INTO hr_superadmin_whitelist
                    (nomorPekerja, idAnggota, is_active, created_by, created_at, revoked_by, revoked_at)
                 SELECT {$number},
                        CASE WHEN COUNT(a.idAnggota) = 1 THEN MIN(a.idAnggota) ELSE NULL END,
                        1, NULL, CURRENT_TIMESTAMP, NULL, NULL
                 FROM anggota a
                 WHERE TRIM(a.nomorPekerja) = {$number}"
            );
        }
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'The superadmin whitelist is access-control state and cannot be removed by migration rollback.'
        );
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}

<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrBusinessTripDocuments extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    trip_id BIGINT UNSIGNED NOT NULL,
    kind VARCHAR(40) NOT NULL,
    path VARCHAR(500) NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    hash VARCHAR(64) NULL,
    generated_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hr_trip_document (trip_id, kind),
    CONSTRAINT fk_hr_trip_document_trip FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS hr_business_trip_documents");
    }
}

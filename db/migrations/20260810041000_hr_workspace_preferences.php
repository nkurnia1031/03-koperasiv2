<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrWorkspacePreferences extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_account_preferences (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idAnggota BIGINT NOT NULL,
    last_workspace ENUM('cooperative','hrd') NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_account_preference_account (idAnggota)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS hr_account_preferences');
    }
}

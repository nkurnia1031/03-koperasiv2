<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrAuditRequestContext extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->tableExists('hr_audit_logs')) {
            throw new RuntimeException('Migrasi konteks audit membutuhkan tabel hr_audit_logs.');
        }

        if (!$this->columnExists('hr_audit_logs', 'workspace')) {
            $this->execute("ALTER TABLE hr_audit_logs ADD COLUMN workspace VARCHAR(30) NOT NULL DEFAULT 'hrd' AFTER actor_id");
        }
        if (!$this->columnExists('hr_audit_logs', 'ip_address')) {
            $this->execute('ALTER TABLE hr_audit_logs ADD COLUMN ip_address VARCHAR(45) NULL AFTER aggregate_id');
        }
        if (!$this->columnExists('hr_audit_logs', 'user_agent')) {
            $this->execute('ALTER TABLE hr_audit_logs ADD COLUMN user_agent VARCHAR(255) NULL AFTER ip_address');
        }
    }

    public function down(): void
    {
        if (!$this->tableExists('hr_audit_logs')) {
            return;
        }

        foreach (['ip_address', 'user_agent'] as $column) {
            if ($this->columnExists('hr_audit_logs', $column)
                && (int) $this->query("SELECT COUNT(*) FROM hr_audit_logs WHERE {$column} IS NOT NULL")->fetchColumn() > 0) {
                throw new RuntimeException('Rollback ditolak agar metadata request audit yang sudah tercatat tidak hilang.');
            }
        }

        foreach (['user_agent', 'ip_address', 'workspace'] as $column) {
            if ($this->columnExists('hr_audit_logs', $column)) {
                $this->execute("ALTER TABLE hr_audit_logs DROP COLUMN {$column}");
            }
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->fetchColumnValue(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        ) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->fetchColumnValue(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        ) > 0;
    }

    private function fetchColumnValue(string $sql, array $params = []): mixed
    {
        $statement = $this->getAdapter()->getConnection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn();
    }
}

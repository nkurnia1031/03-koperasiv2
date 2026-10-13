<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollComponentArchiveCleanup extends AbstractMigration
{
    private const VERSION = '20261013010000';
    private const DEFAULT_CODES = [
        'base_salary',
        'position_allowance',
        'attendance_allowance',
        'overtime_rate',
    ];

    public function up(): void
    {
        $this->assertPrerequisites();
        $this->assertProtectedDefaultsAreDistinguishable();
        $this->assertApprovalStatusCanRepresentCancellation();
        $this->reportPreflightCounts();

        $this->addCancelledApprovalStatus();

        $this->auditComponentsToArchive();
        $this->auditLevelsToArchive();
        $this->auditAssignmentsToArchive();
        $this->auditPendingProposalsToCancel();
        $this->auditPendingApprovalRequestsToCancel();

        $this->archiveComponents();
        $this->archiveLevels();
        $this->archiveAssignments();
        $this->cancelPendingProposals();
        $this->cancelPendingApprovalRequests();

        $this->assertCleanupCompleted();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Cleanup komponen gaji 28A tidak dapat di-rollback otomatis. Riwayat arsip dan proposal yang dibatalkan harus dipulihkan melalui prosedur eksplisit dan tercatat.'
        );
    }

    private function assertPrerequisites(): void
    {
        foreach ([
            'hr_salary_components',
            'hr_salary_component_levels',
            'hr_employee_compensations',
            'hr_salary_component_changes',
            'hr_approval_requests',
            'hr_audit_logs',
        ] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration cleanup payroll 28A membutuhkan tabel {$table}.");
            }
        }

        $columns = [
            'hr_salary_components' => ['code', 'name', 'active', 'deleted_at', 'is_system_default'],
            'hr_salary_component_levels' => ['component_id', 'level_code', 'level_name', 'active', 'deleted_at'],
            'hr_employee_compensations' => ['employee_id', 'component_id', 'status', 'effective_from', 'effective_until'],
            'hr_salary_component_changes' => ['proposal_type', 'component_id', 'component_code', 'employee_id', 'workflow_request_id', 'status', 'decided_by', 'decided_at'],
            'hr_approval_requests' => ['entity_type', 'entity_id', 'status', 'completed_at'],
            'hr_audit_logs' => ['actor_id', 'event_name', 'aggregate_type', 'aggregate_id', 'before_payload', 'after_payload', 'created_at'],
        ];
        foreach ($columns as $table => $requiredColumns) {
            foreach ($requiredColumns as $column) {
                if (!$this->columnExists($table, $column)) {
                    throw new RuntimeException("Migration cleanup payroll 28A membutuhkan kolom {$table}.{$column}.");
                }
            }
        }
    }

    private function assertProtectedDefaultsAreDistinguishable(): void
    {
        $codes = $this->defaultCodeList();
        $rows = $this->query(
            "SELECT code, is_system_default FROM hr_salary_components WHERE code IN ({$codes}) ORDER BY code"
        )->fetchAll(PDO::FETCH_ASSOC);
        $byCode = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $byCode[(string) ($row['code'] ?? '')] = (int) ($row['is_system_default'] ?? 0);
        }

        if (count($byCode) !== count(self::DEFAULT_CODES)) {
            throw new RuntimeException('Preflight cleanup payroll 28A dihentikan: empat kode komponen default tidak ditemukan secara lengkap.');
        }
        foreach (self::DEFAULT_CODES as $code) {
            if (($byCode[$code] ?? 0) !== 1) {
                throw new RuntimeException("Preflight cleanup payroll 28A dihentikan: kode default {$code} tidak ditandai sebagai komponen sistem.");
            }
        }
    }

    private function assertApprovalStatusCanRepresentCancellation(): void
    {
        $row = $this->query("SHOW COLUMNS FROM hr_approval_requests LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        $type = strtolower(str_replace(' ', '', (string) ($row['Type'] ?? '')));
        $current = "enum('submitted','in_progress','approved','rejected','returned')";
        $cancelled = "enum('submitted','in_progress','approved','rejected','returned','cancelled')";

        if (!in_array($type, [$current, $cancelled], true)) {
            throw new RuntimeException('Preflight cleanup payroll 28A dihentikan: format status approval tidak dikenal dan tidak aman diperluas.');
        }
    }

    private function reportPreflightCounts(): void
    {
        $codes = $this->defaultCodeList();
        $componentCount = $this->count("SELECT COUNT(*) FROM hr_salary_components WHERE code NOT IN ({$codes}) AND (active=1 OR deleted_at IS NULL)");
        $levelCount = $this->count("SELECT COUNT(*) FROM hr_salary_component_levels l JOIN hr_salary_components c ON c.id=l.component_id WHERE c.code NOT IN ({$codes}) AND (l.active=1 OR l.deleted_at IS NULL)");
        $assignmentCount = $this->count("SELECT COUNT(*) FROM hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id WHERE c.code NOT IN ({$codes}) AND ec.status='active'");
        $proposalCount = $this->count("SELECT COUNT(*) FROM hr_salary_component_changes WHERE proposal_type <> 'catalog_version' AND status IN ('draft','submitted')");
        $approvalCount = $this->count("SELECT COUNT(*) FROM hr_approval_requests r JOIN hr_salary_component_changes c ON c.id=r.entity_id WHERE r.entity_type='payroll_component_change' AND r.status IN ('submitted','in_progress') AND c.proposal_type <> 'catalog_version' AND c.status IN ('draft','submitted','cancelled')");

        $this->getOutput()?->writeln(sprintf(
            'Preflight cleanup payroll 28A: definisi=%d, level=%d, assignment aktif=%d, proposal pending=%d, approval pending=%d; payroll snapshot dan data final tidak ditulis.',
            $componentCount,
            $levelCount,
            $assignmentCount,
            $proposalCount,
            $approvalCount
        ));
    }

    private function addCancelledApprovalStatus(): void
    {
        $row = $this->query("SHOW COLUMNS FROM hr_approval_requests LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        $type = strtolower(str_replace(' ', '', (string) ($row['Type'] ?? '')));
        if ($type === "enum('submitted','in_progress','approved','rejected','returned')") {
            $this->execute("ALTER TABLE hr_approval_requests MODIFY status ENUM('submitted','in_progress','approved','rejected','returned','cancelled') NOT NULL DEFAULT 'submitted'");
        }
    }

    private function auditComponentsToArchive(): void
    {
        $codes = $this->defaultCodeList();
        $version = self::VERSION;
        $this->execute(<<<SQL
INSERT INTO hr_audit_logs (actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at)
SELECT 0, 'hr.payroll.component.archive_cleanup', 'salary_component', c.id, NULL,
       JSON_OBJECT('code',c.code,'name',c.name,'active',c.active,'deleted_at',c.deleted_at),
       JSON_OBJECT('code',c.code,'name',c.name,'status','archived','migration','{$version}'),
       CURRENT_TIMESTAMP
FROM hr_salary_components c
WHERE c.code NOT IN ({$codes}) AND (c.active=1 OR c.deleted_at IS NULL)
  AND NOT EXISTS (
      SELECT 1 FROM hr_audit_logs a
      WHERE a.event_name='hr.payroll.component.archive_cleanup'
        AND a.aggregate_type='salary_component' AND a.aggregate_id=c.id
        AND JSON_UNQUOTE(JSON_EXTRACT(a.after_payload,'$.migration'))='{$version}'
  )
SQL);
    }

    private function auditLevelsToArchive(): void
    {
        $codes = $this->defaultCodeList();
        $version = self::VERSION;
        $this->execute(<<<SQL
INSERT INTO hr_audit_logs (actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at)
SELECT 0, 'hr.payroll.component_level.archive_cleanup', 'salary_component_level', l.id, NULL,
       JSON_OBJECT('component_code',c.code,'level_code',l.level_code,'level_name',l.level_name,'active',l.active,'deleted_at',l.deleted_at),
       JSON_OBJECT('component_code',c.code,'level_code',l.level_code,'level_name',l.level_name,'status','archived','migration','{$version}'),
       CURRENT_TIMESTAMP
FROM hr_salary_component_levels l
JOIN hr_salary_components c ON c.id=l.component_id
WHERE c.code NOT IN ({$codes}) AND (l.active=1 OR l.deleted_at IS NULL)
  AND NOT EXISTS (
      SELECT 1 FROM hr_audit_logs a
      WHERE a.event_name='hr.payroll.component_level.archive_cleanup'
        AND a.aggregate_type='salary_component_level' AND a.aggregate_id=l.id
        AND JSON_UNQUOTE(JSON_EXTRACT(a.after_payload,'$.migration'))='{$version}'
  )
SQL);
    }

    private function auditAssignmentsToArchive(): void
    {
        $codes = $this->defaultCodeList();
        $version = self::VERSION;
        $this->execute(<<<SQL
INSERT INTO hr_audit_logs (actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at)
SELECT 0, 'hr.payroll.compensation.archive_cleanup', 'salary_compensation', ec.id, NULL,
       JSON_OBJECT('employee_id',ec.employee_id,'component_code',c.code,'component_name',c.name,'status',ec.status,'effective_from',ec.effective_from,'effective_until',ec.effective_until),
       JSON_OBJECT('employee_id',ec.employee_id,'component_code',c.code,'component_name',c.name,'status','cancelled','migration','{$version}'),
       CURRENT_TIMESTAMP
FROM hr_employee_compensations ec
JOIN hr_salary_components c ON c.id=ec.component_id
WHERE c.code NOT IN ({$codes}) AND ec.status='active'
  AND NOT EXISTS (
      SELECT 1 FROM hr_audit_logs a
      WHERE a.event_name='hr.payroll.compensation.archive_cleanup'
        AND a.aggregate_type='salary_compensation' AND a.aggregate_id=ec.id
        AND JSON_UNQUOTE(JSON_EXTRACT(a.after_payload,'$.migration'))='{$version}'
  )
SQL);
    }

    private function auditPendingProposalsToCancel(): void
    {
        $version = self::VERSION;
        $this->execute(<<<SQL
INSERT INTO hr_audit_logs (actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at)
SELECT 0, 'hr.payroll.component_change.cancelled_cleanup', 'salary_component_change', c.id, NULL,
       JSON_OBJECT('proposal_type',c.proposal_type,'component_code',c.component_code,'status',c.status),
       JSON_OBJECT('proposal_type',c.proposal_type,'component_code',c.component_code,'status','cancelled','migration','{$version}'),
       CURRENT_TIMESTAMP
FROM hr_salary_component_changes c
WHERE c.proposal_type <> 'catalog_version' AND c.status IN ('draft','submitted')
  AND NOT EXISTS (
      SELECT 1 FROM hr_audit_logs a
      WHERE a.event_name='hr.payroll.component_change.cancelled_cleanup'
        AND a.aggregate_type='salary_component_change' AND a.aggregate_id=c.id
        AND JSON_UNQUOTE(JSON_EXTRACT(a.after_payload,'$.migration'))='{$version}'
  )
SQL);
    }

    private function auditPendingApprovalRequestsToCancel(): void
    {
        $version = self::VERSION;
        $this->execute(<<<SQL
INSERT INTO hr_audit_logs (actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at)
SELECT 0, 'hr.payroll.component_approval.cancelled_cleanup', 'approval_request', r.id, NULL,
       JSON_OBJECT('entity_type',r.entity_type,'entity_id',r.entity_id,'status',r.status),
       JSON_OBJECT('entity_type',r.entity_type,'entity_id',r.entity_id,'status','cancelled','migration','{$version}'),
       CURRENT_TIMESTAMP
FROM hr_approval_requests r
JOIN hr_salary_component_changes c ON c.id=r.entity_id
WHERE r.entity_type='payroll_component_change'
  AND r.status IN ('submitted','in_progress')
  AND c.proposal_type <> 'catalog_version' AND c.status IN ('draft','submitted','cancelled')
  AND NOT EXISTS (
      SELECT 1 FROM hr_audit_logs a
      WHERE a.event_name='hr.payroll.component_approval.cancelled_cleanup'
        AND a.aggregate_type='approval_request' AND a.aggregate_id=r.id
        AND JSON_UNQUOTE(JSON_EXTRACT(a.after_payload,'$.migration'))='{$version}'
  )
SQL);
    }

    private function archiveComponents(): void
    {
        $codes = $this->defaultCodeList();
        $this->execute("UPDATE hr_salary_components SET active=0, deleted_at=COALESCE(deleted_at,CURRENT_TIMESTAMP) WHERE code NOT IN ({$codes}) AND (active=1 OR deleted_at IS NULL)");
    }

    private function archiveLevels(): void
    {
        $codes = $this->defaultCodeList();
        $this->execute("UPDATE hr_salary_component_levels l JOIN hr_salary_components c ON c.id=l.component_id SET l.active=0, l.deleted_at=COALESCE(l.deleted_at,CURRENT_TIMESTAMP) WHERE c.code NOT IN ({$codes}) AND (l.active=1 OR l.deleted_at IS NULL)");
    }

    private function archiveAssignments(): void
    {
        $codes = $this->defaultCodeList();
        $this->execute("UPDATE hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id SET ec.status='cancelled' WHERE c.code NOT IN ({$codes}) AND ec.status='active'");
    }

    private function cancelPendingProposals(): void
    {
        $this->execute("UPDATE hr_salary_component_changes SET status='cancelled', decided_by=0, decided_at=COALESCE(decided_at,CURRENT_TIMESTAMP) WHERE proposal_type <> 'catalog_version' AND status IN ('draft','submitted')");
    }

    private function cancelPendingApprovalRequests(): void
    {
        $this->execute(<<<'SQL'
UPDATE hr_approval_requests r
JOIN hr_salary_component_changes c ON c.id=r.entity_id
SET r.status='cancelled', r.completed_at=COALESCE(r.completed_at,CURRENT_TIMESTAMP)
WHERE r.entity_type='payroll_component_change'
  AND r.status IN ('submitted','in_progress')
  AND c.proposal_type <> 'catalog_version' AND c.status='cancelled'
SQL);
    }

    private function assertCleanupCompleted(): void
    {
        $codes = $this->defaultCodeList();
        $remainingComponents = $this->count("SELECT COUNT(*) FROM hr_salary_components WHERE code NOT IN ({$codes}) AND (active=1 OR deleted_at IS NULL)");
        $remainingLevels = $this->count("SELECT COUNT(*) FROM hr_salary_component_levels l JOIN hr_salary_components c ON c.id=l.component_id WHERE c.code NOT IN ({$codes}) AND (l.active=1 OR l.deleted_at IS NULL)");
        $remainingAssignments = $this->count("SELECT COUNT(*) FROM hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id WHERE c.code NOT IN ({$codes}) AND ec.status='active'");
        $remainingProposals = $this->count("SELECT COUNT(*) FROM hr_salary_component_changes WHERE proposal_type <> 'catalog_version' AND status IN ('draft','submitted')");
        $remainingApprovals = $this->count("SELECT COUNT(*) FROM hr_approval_requests r JOIN hr_salary_component_changes c ON c.id=r.entity_id WHERE r.entity_type='payroll_component_change' AND r.status IN ('submitted','in_progress') AND c.proposal_type <> 'catalog_version' AND c.status='cancelled'");

        if (max($remainingComponents, $remainingLevels, $remainingAssignments, $remainingProposals, $remainingApprovals) > 0) {
            throw new RuntimeException('Cleanup payroll 28A belum lengkap; arsip dan pembatalan perlu diperiksa sebelum migration dijalankan ulang.');
        }
    }

    private function defaultCodeList(): string
    {
        return implode(',', array_map(static fn (string $code): string => "'{$code}'", self::DEFAULT_CODES));
    }

    private function count(string $sql): int
    {
        return (int) $this->query($sql)->fetchColumn();
    }

    private function tableExists(string $table): bool
    {
        return $this->count(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table)
        ) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return $this->count(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND column_name=' . $this->quote($column)
        ) > 0;
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}

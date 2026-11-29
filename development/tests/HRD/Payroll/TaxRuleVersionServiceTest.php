<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PtkpStatus;
use app\HRD\Modules\Payroll\Tax\Services\TaxRuleVersionService;
use app\HRD\Support\AuditContext;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class TaxRuleVersionServiceTest extends TestCase
{
    public function testApprovalStoresActorTimeAndEffectiveVersion(): void
    {
        $connection = new TaxRuleVersionServiceFakeConnection($this->draft(), $this->completeMatrix());

        (new TaxRuleVersionService($connection, new TransactionManager($connection), $this->auditContext()))->approve(9, 41);

        self::assertSame('approved', $connection->version['status']);
        self::assertSame('2026-07-01', $connection->version['approved_effective_date']);
        self::assertSame(41, $connection->version['approved_by']);
        self::assertNotEmpty($connection->version['approved_at']);
        self::assertSame(41, $connection->audits[0]['actor_id']);
        self::assertSame('hr.payroll.tax_rule_version.approved', $connection->audits[0]['event_name']);
        self::assertSame('payroll_tax_rule_version', $connection->audits[0]['aggregate_type']);
        self::assertSame(9, $connection->audits[0]['aggregate_id']);
        self::assertNotEmpty($connection->audits[0]['before_payload']);
        self::assertStringContainsString('"approved_by":41', (string) $connection->audits[0]['after_payload']);
        self::assertSame('hrd', $connection->audits[0]['workspace']);
        self::assertSame('192.0.2.20', $connection->audits[0]['ip_address']);
        self::assertSame('unit-test-agent', $connection->audits[0]['user_agent']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $connection->audits[0]['correlation_id']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $connection->audits[0]['created_at']);
    }

    public function testCreatingVersionAuditsTheOfficialSourceAndSharedMetadata(): void
    {
        $source = [
            'id' => 4,
            'source_reference' => 'https://jdih.kemenkeu.go.id/dok/pp-58-tahun-2023/overview',
            'source_version' => 'PP 58/2023 TER',
            'effective_from' => '2025-01-01',
            'approved_effective_date' => '2025-01-01',
            'status' => 'approved',
        ];
        $connection = new TaxRuleVersionServiceFakeConnection($this->draft(), $this->completeMatrix(), $source);

        (new TaxRuleVersionService($connection, new TransactionManager($connection), $this->auditContext()))
            ->saveDraft([
                'source_reference' => 'https://jdih.kemenkeu.go.id/dok/pp-58-tahun-2023/overview',
                'source_version' => 'PP 58/2023 TER revisi',
                'effective_from' => '2026-07-01',
            ], 41);

        $audit = $connection->audits[0];
        $after = json_decode((string) $audit['after_payload'], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(41, $audit['actor_id']);
        self::assertSame('hr.payroll.tax_rule_version.created', $audit['event_name']);
        self::assertSame('payroll_tax_rule_version', $audit['aggregate_type']);
        self::assertSame(1, $audit['aggregate_id']);
        self::assertNull($audit['before_payload']);
        self::assertSame('https://jdih.kemenkeu.go.id/dok/pp-58-tahun-2023/overview', $after['source_reference']);
        self::assertSame('PP 58/2023 TER revisi', $after['source_version']);
        self::assertSame('2026-07-01', $after['effective_from']);
        self::assertSame(4, $after['cloned_from_version_id']);
        self::assertSame(count($this->completeMatrix()), $after['cloned_bracket_count']);
        self::assertSame('hrd', $audit['workspace']);
        self::assertSame('192.0.2.20', $audit['ip_address']);
        self::assertSame('unit-test-agent', $audit['user_agent']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $audit['correlation_id']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $audit['created_at']);
    }

    public function testIncompleteMatrixCannotBeApproved(): void
    {
        $brackets = $this->completeMatrix();
        array_pop($brackets);
        $connection = new TaxRuleVersionServiceFakeConnection($this->draft(), $brackets);

        try {
            (new TaxRuleVersionService($connection, new TransactionManager($connection)))->approve(9, 41);
            self::fail('An incomplete tax table must remain a draft.');
        } catch (HrValidationException) {
            self::assertSame('draft', $connection->version['status']);
            self::assertSame([], $connection->updates);
        }
    }

    public function testUnverifiedLegacySourceCannotBeApproved(): void
    {
        $draft = $this->draft();
        $draft['source_reference'] = '';
        $connection = new TaxRuleVersionServiceFakeConnection($draft, $this->completeMatrix());

        $this->expectException(HrValidationException::class);
        (new TaxRuleVersionService($connection, new TransactionManager($connection), $this->auditContext()))->approve(9, 41);
    }

    public function testSamePeriodCorrectionSupersedesApprovedRuleWithoutChangingItsSnapshotMetadata(): void
    {
        $previousVersion = [
            'id' => 4,
            'source_reference' => 'https://example.test/old',
            'source_version' => 'PPH21-R1',
            'effective_from' => '2026-07-01',
            'approved_effective_date' => '2026-07-01',
            'status' => 'approved',
            'approved_by' => 30,
            'approved_at' => '2026-06-20 08:00:00',
        ];
        $connection = new TaxRuleVersionServiceFakeConnection($this->draft(), $this->completeMatrix(), [
            ...$previousVersion,
        ]);

        (new TaxRuleVersionService($connection, new TransactionManager($connection)))->approve(9, 41);

        self::assertSame('superseded', $connection->approvedVersion['status']);
        self::assertNull($connection->approvedVersion['approved_effective_date']);
        self::assertSame(9, $connection->approvedVersion['superseded_by_version_id']);
        self::assertSame('PPH21-R1', $connection->approvedVersion['source_version']);
        self::assertSame('2026-06-20 08:00:00', $connection->approvedVersion['approved_at']);
        self::assertSame('approved', $connection->version['status']);
        self::assertSame('2026-07-01', $connection->version['approved_effective_date']);
        self::assertSame('hr.payroll.tax_rule_version.superseded', $connection->audits[0]['event_name']);
        self::assertSame($connection->audits[0]['correlation_id'], $connection->audits[1]['correlation_id']);
    }

    private function draft(): array
    {
        return [
            'id' => 9,
            'source_reference' => 'https://jdih.kemenkeu.go.id/dok/pp-58-tahun-2023/overview',
            'source_version' => 'PP 58/2023 TER',
            'effective_from' => '2026-07-01',
            'status' => 'draft',
            'approved_effective_date' => null,
            'approved_by' => null,
            'approved_at' => null,
        ];
    }

    private function auditContext(): AuditContext
    {
        return new AuditContext('hrd', '192.0.2.20', 'unit-test-agent');
    }

    /** @return list<array<string,mixed>> */
    private function completeMatrix(): array
    {
        $rows = [];
        foreach (array_slice(PtkpStatus::CODES, 1) as $status) {
            $rows[] = [
                'ptkp_status' => $status,
                'gross_min' => '0.00',
                'gross_max' => null,
                'rate_percent' => '2.0000',
                'effective_from' => '2026-07-01',
                'effective_until' => null,
                'active' => 1,
                'deleted_at' => null,
            ];
        }

        return $rows;
    }
}

final class TaxRuleVersionServiceFakeConnection
{
    public array $version;
    public array $updates = [];
    public array $audits = [];
    public ?array $approvedVersion;
    private bool $transaction = false;

    public function __construct(array $version, private readonly array $brackets, ?array $approvedVersion = null)
    {
        $this->version = $version;
        $this->approvedVersion = $approvedVersion;
    }

    public function beginTransaction(): void { $this->transaction = true; }
    public function commit(): void { $this->transaction = false; }
    public function rollBack(): void { $this->transaction = false; }
    public function inTransaction(): bool { return $this->transaction; }
    public function lastInsertId(): int { return 1; }

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'WHERE id=? LIMIT 1')) {
            return [(object) $this->version];
        }
        if (str_contains($sql, "WHERE status='approved'")) {
            return $this->approvedVersion === null ? [] : [(object) $this->approvedVersion];
        }
        if (str_contains($sql, 'SELECT ptkp_status, gross_min, gross_max')) {
            return array_map(static fn (array $row): object => (object) $row, $this->brackets);
        }
        return [];
    }

    public function update(string $table, array $data, array $where): void
    {
        $this->updates[] = [$table, $data, $where];
        if ($table === 'hr_payroll_tax_rule_versions') {
            if ($this->approvedVersion !== null && (int) ($where['id'] ?? 0) === (int) $this->approvedVersion['id']) {
                $this->approvedVersion = array_merge($this->approvedVersion, $data);
            } else {
                $this->version = array_merge($this->version, $data);
            }
        }
    }

    public function insert(string $table, array $data): void
    {
        if ($table === 'hr_audit_logs') $this->audits[] = $data;
    }
}

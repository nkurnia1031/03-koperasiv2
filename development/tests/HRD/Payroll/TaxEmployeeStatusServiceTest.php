<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Tax\Services\TaxEmployeeStatusService;
use app\HRD\Support\AuditContext;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class TaxEmployeeStatusServiceTest extends TestCase
{
    public function testMissingLegacyStatusMustBeSetExplicitlyAndAudited(): void
    {
        $connection = new TaxEmployeeStatusFakeConnection();

        (new TaxEmployeeStatusService(
            $connection,
            new TransactionManager($connection),
            new AuditContext('hrd', '192.0.2.20', 'unit-test-agent')
        ))->save(12, '0', 41);

        self::assertSame('0', $connection->updated['ptkp_status']);
        self::assertSame(12, $connection->where['id']);
        self::assertSame(41, $connection->audit['actor_id']);
        self::assertSame('hr.payroll.employee_ptkp_status.updated', $connection->audit['event_name']);
        self::assertSame('hr_employee_tax_status', $connection->audit['aggregate_type']);
        self::assertSame(12, $connection->audit['aggregate_id']);
        self::assertSame('{"ptkp_status":""}', $connection->audit['before_payload']);
        self::assertSame('{"ptkp_status":"0"}', $connection->audit['after_payload']);
        self::assertSame('hrd', $connection->audit['workspace']);
        self::assertSame('192.0.2.20', $connection->audit['ip_address']);
        self::assertSame('unit-test-agent', $connection->audit['user_agent']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $connection->audit['correlation_id']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $connection->audit['created_at']);
    }

    public function testInvalidPtkpValueIsRejected(): void
    {
        $connection = new TaxEmployeeStatusFakeConnection();

        $this->expectException(HrValidationException::class);
        (new TaxEmployeeStatusService($connection, new TransactionManager($connection)))->save(12, '', 41);
    }
}

final class TaxEmployeeStatusFakeConnection
{
    public array $updated = [];
    public array $where = [];
    public array $audit = [];
    private bool $transaction = false;

    public function beginTransaction(): void { $this->transaction = true; }
    public function commit(): void { $this->transaction = false; }
    public function rollBack(): void { $this->transaction = false; }
    public function inTransaction(): bool { return $this->transaction; }

    public function run(string $sql, mixed ...$params): array
    {
        return [(object) ['id' => 12, 'employee_number' => 'EMP-012', 'ptkp_status' => '']];
    }

    public function update(string $table, array $data, array $where): void
    {
        $this->updated = $data;
        $this->where = $where;
    }

    public function insert(string $table, array $data): void
    {
        if ($table === 'hr_audit_logs') $this->audit = $data;
    }
}

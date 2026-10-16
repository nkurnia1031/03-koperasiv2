<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Modules\Payroll\Services\PayrollFinalizationService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class PayrollFinalizationServiceTest extends TestCase
{
    public function testDefaultPolicyKeepsFinalizationFailClosed(): void
    {
        $connection = new PayrollFinalizationPolicyConnection();
        $service = new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate()
        );

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('dinonaktifkan');
        $service->finalize(3, 0);

        self::assertSame([], $connection->writes);
    }

    public function testExistingFinalizationIsIdempotentEvenWhenPolicyIsNowDisabled(): void
    {
        $connection = new PayrollFinalizationExistingConnection();
        $service = new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate()
        );

        self::assertSame([
            'period_id' => 3,
            'finalization_id' => 12,
            'slips' => 2,
            'hash' => 'existing-final-hash',
        ], $service->finalize(3, 9));
        self::assertSame([], $connection->writes);
    }

    public function testNegativeNetBlocksFinalizationBeforeAnyWrite(): void
    {
        $connection = new PayrollFinalizationNegativeNetConnection();
        $service = new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate()
        );

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('Net negatif');
        $service->finalize(3, 9);

        self::assertSame([], $connection->writes);
    }
}

final class PayrollFinalizationPermissionGate implements PermissionGate
{
    public function allows(int $actorId, string $permission): bool
    {
        return true;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}

final class PayrollFinalizationPolicyConnection
{
    /** @var list<string> */
    public array $writes = [];

    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [[
                'id' => 3,
                'status' => 'approved',
                'policy_id' => 1,
                'policy_version' => 1,
                'policy_config' => json_encode([
                    'finalization_enabled' => false,
                    'production_enabled' => false,
                ], JSON_THROW_ON_ERROR),
            ]];
        }

        return [];
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
    }

    public function commit(): void
    {
        $this->transaction = false;
    }

    public function rollBack(): void
    {
        $this->transaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }

    public function insert(string $table, array $data): void
    {
        $this->writes[] = 'insert:' . $table;
    }

    public function update(string $table, array $data, array $where): int
    {
        $this->writes[] = 'update:' . $table;

        return 1;
    }
}

final class PayrollFinalizationExistingConnection
{
    /** @var list<string> */
    public array $writes = [];

    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [(object) [
                'id' => 3,
                'status' => 'finalized',
                'policy_id' => 1,
                'policy_version' => 1,
                'policy_config' => json_encode(['finalization_enabled' => false, 'production_enabled' => false], JSON_THROW_ON_ERROR),
            ]];
        }
        if (str_contains($sql, 'FROM hr_payroll_finalizations')) {
            return [(object) ['id' => 12, 'final_hash' => 'existing-final-hash']];
        }
        if (str_contains($sql, 'FROM hr_payroll_slips')) {
            return [(object) ['total' => 2]];
        }

        return [];
    }

    public function beginTransaction(): void { $this->transaction = true; }
    public function commit(): void { $this->transaction = false; }
    public function rollBack(): void { $this->transaction = false; }
    public function inTransaction(): bool { return $this->transaction; }
    public function insert(string $table, array $data): void { $this->writes[] = 'insert:' . $table; }
    public function update(string $table, array $data, array $where): int { $this->writes[] = 'update:' . $table; return 1; }
}

final class PayrollFinalizationNegativeNetConnection
{
    /** @var list<string> */
    public array $writes = [];

    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [(object) [
                'id' => 3,
                'status' => 'approved',
                'policy_id' => 1,
                'policy_version' => 1,
                'policy_config' => json_encode(['finalization_enabled' => true, 'production_enabled' => true], JSON_THROW_ON_ERROR),
            ]];
        }
        if (str_contains($sql, 'FROM hr_payroll_finalizations')) {
            return [];
        }
        if (str_contains($sql, 'FROM hr_approval_requests')) {
            return [(object) ['id' => 21, 'correlation_id' => 'approval-21']];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments')) {
            return [];
        }
        if (str_contains($sql, 'SELECT * FROM hr_payrolls')) {
            return [(object) ['id' => 31, 'employee_id' => 41, 'status' => 'approved', 'gross' => '100.00', 'deductions' => '200.00', 'net' => '-100.00', 'input_hash' => 'input-hash']];
        }

        return [];
    }

    public function beginTransaction(): void { $this->transaction = true; }
    public function commit(): void { $this->transaction = false; }
    public function rollBack(): void { $this->transaction = false; }
    public function inTransaction(): bool { return $this->transaction; }
    public function insert(string $table, array $data): void { $this->writes[] = 'insert:' . $table; }
    public function update(string $table, array $data, array $where): int { $this->writes[] = 'update:' . $table; return 1; }
}

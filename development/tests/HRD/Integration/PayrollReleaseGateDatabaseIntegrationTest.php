<?php

declare(strict_types=1);

namespace Tests\HRD\Integration;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Payroll\Services\PayrollReleaseGateService;
use PHPUnit\Framework\TestCase;

final class PayrollReleaseGateDatabaseIntegrationTest extends TestCase
{
    public function testMysqlEvidenceAcceptanceAndActivationRemainAppendOnlyAndSnapshotBound(): void
    {
        if (getenv('PAYROLL_RELEASE_GATE_CI') !== '1') {
            self::markTestSkipped('Release gate database integration runs only in the guarded GitHub Actions job.');
        }

        $pdo = $GLOBALS['payroll_release_gate_ci_pdo'] ?? null;
        self::assertInstanceOf(\PDO::class, $pdo);
        $actors = $pdo->query(
            "SELECT nomorPekerja,idAnggota FROM anggota WHERE nomorPekerja IN ('UAT-ADMIN','UAT-PIMPINAN')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        self::assertGreaterThan(0, (int) ($actors['UAT-ADMIN'] ?? 0));
        self::assertGreaterThan(0, (int) ($actors['UAT-PIMPINAN'] ?? 0));

        $connection = new PayrollReleaseGatePdoConnection($pdo);
        $service = new PayrollReleaseGateService($connection, new PayrollReleaseGateIntegrationPermissionGate());
        $initial = $service->status();
        self::assertTrue($initial['active'], 'The synthetic fixture must begin with an active gate.');
        $connection->beginTransaction();
        try {
            $service->assertActiveForUpdate();
        } finally {
            $connection->rollBack();
        }
        $evidenceCount = (int) $pdo->query('SELECT COUNT(*) FROM hr_payroll_release_evidence')->fetchColumn();
        $decisionCount = (int) $pdo->query('SELECT COUNT(*) FROM hr_payroll_release_decisions')->fetchColumn();

        $adminId = (int) $actors['UAT-ADMIN'];
        $leaderId = (int) $actors['UAT-PIMPINAN'];
        $service->recordEvidence(
            $adminId,
            'parallel_run',
            'failed',
            'https://evidence.example.invalid/payroll56/release-integration-failed'
        );
        $failed = $service->status();
        self::assertFalse($failed['ready']);
        self::assertFalse($failed['accepted']);
        self::assertFalse($failed['active']);

        try {
            $service->accept($leaderId);
            self::fail('A failed latest evidence row must block acceptance.');
        } catch (HrConflictException) {
            self::assertSame('failed', $service->status()['evidence']['parallel_run']['status']);
        }

        $service->recordEvidence(
            $adminId,
            'parallel_run',
            'accepted',
            'https://evidence.example.invalid/payroll56/release-integration-accepted'
        );
        $ready = $service->status();
        self::assertTrue($ready['ready']);
        self::assertFalse($ready['accepted']);
        self::assertFalse($ready['active']);

        $service->accept($leaderId);
        $accepted = $service->status();
        self::assertTrue($accepted['accepted']);
        self::assertFalse($accepted['active']);
        self::assertSame($leaderId, $accepted['accepted_by']);

        $service->activate($adminId);
        $active = $service->status();
        self::assertTrue($active['active']);
        self::assertSame($adminId, $active['activated_by']);
        self::assertSame($evidenceCount + 2, (int) $pdo->query('SELECT COUNT(*) FROM hr_payroll_release_evidence')->fetchColumn());
        self::assertSame($decisionCount + 2, (int) $pdo->query('SELECT COUNT(*) FROM hr_payroll_release_decisions')->fetchColumn());
        self::assertSame(6, $connection->releaseGateLockQueryCount);

        $policy = $pdo->query('SELECT config FROM hr_payroll_policies ORDER BY id DESC LIMIT 1')->fetchColumn();
        $policyConfig = json_decode((string) $policy, true);
        self::assertIsArray($policyConfig);
        self::assertEmpty($policyConfig['finalization_enabled'] ?? false);
        self::assertEmpty($policyConfig['production_enabled'] ?? false);
    }
}

final class PayrollReleaseGatePdoConnection
{
    public int $releaseGateLockQueryCount = 0;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<object> */
    public function run(string $sql, mixed ...$bindings): array
    {
        if (str_contains($sql, 'FROM hr_payroll_release_gate_lock')) {
            if (!$this->pdo->inTransaction() || !str_contains($sql, 'FOR UPDATE')) {
                throw new \LogicException('Release gate lock must be selected for update inside a transaction.');
            }
            ++$this->releaseGateLockQueryCount;
        }
        if ((str_contains($sql, 'FROM hr_payroll_release_evidence') || str_contains($sql, 'FROM hr_payroll_release_decisions'))
            && str_contains($sql, 'FOR UPDATE')
            && !$this->pdo->inTransaction()) {
            throw new \LogicException('Release gate current reads must stay inside a transaction.');
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchAll(\PDO::FETCH_OBJ);
    }

    /** @param array<string,mixed> $values */
    public function insert(string $table, array $values): void
    {
        if (!in_array($table, ['hr_payroll_release_evidence', 'hr_payroll_release_decisions'], true)) {
            throw new \InvalidArgumentException('Unexpected payroll release integration table.');
        }
        $columns = array_keys($values);
        foreach ($columns as $column) {
            if (preg_match('/^[a-z][a-z0-9_]*$/D', $column) !== 1) {
                throw new \InvalidArgumentException('Unexpected payroll release integration column.');
            }
        }
        $quotedColumns = implode(',', array_map(static fn(string $column): string => '`' . $column . '`', $columns));
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $statement = $this->pdo->prepare('INSERT INTO `' . $table . '` (' . $quotedColumns . ') VALUES (' . $placeholders . ')');
        $statement->execute(array_values($values));
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }
}

final class PayrollReleaseGateIntegrationPermissionGate implements PermissionGate
{
    public function assertAllowed(int $actorId, string $permission): void
    {
        if ($actorId < 1 || !str_starts_with($permission, 'hrd.payroll.release.')) {
            throw new \RuntimeException('Unexpected synthetic release gate permission check.');
        }
    }

    public function allows(int $actorId, string $permission): bool
    {
        return $actorId > 0 && str_starts_with($permission, 'hrd.payroll.release.');
    }
}

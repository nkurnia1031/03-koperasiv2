<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Payroll\Services\PayrollReleaseGateService;
use PHPUnit\Framework\TestCase;

final class PayrollReleaseGateServiceTest extends TestCase
{
    public function testMissingEvidenceKeepsProductionReleaseBlockedByDefault(): void
    {
        $service = new PayrollReleaseGateService(
            new PayrollReleaseGateTestConnection(),
            new PayrollReleaseGateTestPermissionGate()
        );

        $status = $service->status();

        self::assertFalse($status['ready']);
        self::assertFalse($status['accepted']);
        self::assertFalse($status['active']);
        self::assertSame(array_keys(PayrollReleaseGateService::REQUIRED_EVIDENCE), array_keys($status['evidence']));
        foreach ($status['evidence'] as $evidence) {
            self::assertSame('missing', $evidence['status']);
        }

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('belum diaktifkan');
        $service->assertActive();
    }

    public function testAcceptanceRequiresCompleteEvidenceAndActivationIsSeparate(): void
    {
        $service = new PayrollReleaseGateService(
            new PayrollReleaseGateTestConnection(),
            new PayrollReleaseGateTestPermissionGate()
        );

        try {
            $service->accept(21);
            self::fail('Release acceptance must be rejected while evidence is missing.');
        } catch (HrConflictException $exception) {
            self::assertStringContainsString('bukti', strtolower($exception->getMessage()));
        }

        foreach (PayrollReleaseGateService::REQUIRED_EVIDENCE as $key => $_label) {
            $service->recordEvidence(
                20,
                $key,
                'accepted',
                'https://evidence.example/payroll/' . $key,
                $key === 'pph21_approval' ? 'PMK-168-2023-v1' : null
            );
        }
        self::assertTrue($service->status()['ready']);
        self::assertFalse($service->status()['accepted']);

        $service->accept(21);
        $accepted = $service->status();
        self::assertTrue($accepted['accepted']);
        self::assertFalse($accepted['active']);
        self::assertSame(21, $accepted['accepted_by']);
        self::assertNotSame('', $accepted['accepted_at']);

        $service->activate(22);
        $active = $service->status();
        self::assertTrue($active['active']);
        self::assertSame(22, $active['activated_by']);
        self::assertNotSame('', $active['activated_at']);
        $service->assertActive();
    }

    public function testNewEvidenceInvalidatesPriorAcceptanceAndActivation(): void
    {
        $service = new PayrollReleaseGateService(
            new PayrollReleaseGateTestConnection(),
            new PayrollReleaseGateTestPermissionGate()
        );
        $this->recordCompleteEvidence($service);
        $service->accept(21);
        $service->activate(22);
        self::assertTrue($service->status()['active']);

        $service->recordEvidence(20, 'parallel_run', 'accepted', 'https://evidence.example/payroll/parallel-run-v2');
        $status = $service->status();

        self::assertTrue($status['ready']);
        self::assertFalse($status['accepted']);
        self::assertFalse($status['active']);
        $this->expectException(HrConflictException::class);
        $service->assertActive();
    }

    public function testEvidenceNeedsSafeHttpsReferenceAndApprovedPph21Version(): void
    {
        $service = new PayrollReleaseGateService(
            new PayrollReleaseGateTestConnection(),
            new PayrollReleaseGateTestPermissionGate()
        );

        try {
            $service->recordEvidence(20, 'ci_unit', 'accepted', 'http://evidence.example/payroll/unit');
            self::fail('Evidence references must use HTTPS.');
        } catch (HrValidationException $exception) {
            self::assertStringContainsString('HTTPS', $exception->getMessage());
        }

        try {
            $service->recordEvidence(20, 'pph21_approval', 'accepted', 'https://evidence.example/payroll/tax');
            self::fail('Accepted tax evidence must identify the approved source version.');
        } catch (HrValidationException $exception) {
            self::assertStringContainsString('Versi sumber PPh21', $exception->getMessage());
        }

        try {
            $service->recordEvidence(20, 'ci_unit', 'accepted', 'https://evidence.example/payroll/unit?token=private');
            self::fail('Evidence references must not contain token query parameters.');
        } catch (HrValidationException $exception) {
            self::assertStringContainsString('token query', $exception->getMessage());
        }
    }

    public function testEvidenceMutationRequiresItsDedicatedPermission(): void
    {
        $permissions = new PayrollReleaseGateTestPermissionGate();
        $permissions->denied = ['hrd.payroll.release.evidence.manage'];
        $service = new PayrollReleaseGateService(new PayrollReleaseGateTestConnection(), $permissions);

        $this->expectException(HrAuthorizationException::class);
        $service->recordEvidence(20, 'ci_unit', 'accepted', 'https://evidence.example/payroll/unit');
    }

    public function testAcceptanceAndActivationRequireTheirSeparatePermissions(): void
    {
        $permissions = new PayrollReleaseGateTestPermissionGate();
        $service = new PayrollReleaseGateService(new PayrollReleaseGateTestConnection(), $permissions);
        $this->recordCompleteEvidence($service);

        $permissions->denied = ['hrd.payroll.release.accept'];
        try {
            $service->accept(21);
            self::fail('Gate acceptance must require its dedicated permission.');
        } catch (HrAuthorizationException) {
            self::assertFalse($service->status()['accepted']);
        }

        $permissions->denied = [];
        $service->accept(21);
        $permissions->denied = ['hrd.payroll.release.activate'];
        try {
            $service->activate(22);
            self::fail('Gate activation must require a separate permission.');
        } catch (HrAuthorizationException) {
            self::assertTrue($service->status()['accepted']);
            self::assertFalse($service->status()['active']);
        }
    }

    public function testEvidenceAcceptanceActivationAndFinalizationShareTheTransactionalGateLock(): void
    {
        $connection = new PayrollReleaseGateTestConnection();
        $service = new PayrollReleaseGateService($connection, new PayrollReleaseGateTestPermissionGate());
        $this->recordCompleteEvidence($service);
        $service->accept(21);
        $service->activate(22);

        self::assertSame(9, $connection->releaseGateLockCount);

        $connection->lockingEvidenceReadCount = 0;
        $connection->lockingDecisionReadCount = 0;
        $connection->beginTransaction();
        try {
            $service->assertActiveForUpdate();
        } finally {
            $connection->rollBack();
        }

        self::assertSame(10, $connection->releaseGateLockCount);
        self::assertSame(1, $connection->lockingEvidenceReadCount);
        self::assertSame(2, $connection->lockingDecisionReadCount);
    }

    private function recordCompleteEvidence(PayrollReleaseGateService $service): void
    {
        foreach (PayrollReleaseGateService::REQUIRED_EVIDENCE as $key => $_label) {
            $service->recordEvidence(
                20,
                $key,
                'accepted',
                'https://evidence.example/payroll/' . $key,
                $key === 'pph21_approval' ? 'PMK-168-2023-v1' : null
            );
        }
    }
}

final class PayrollReleaseGateTestConnection
{
    /** @var list<array<string,mixed>> */
    public array $evidence = [];

    /** @var list<array<string,mixed>> */
    public array $decisions = [];

    /** @var list<array{table:string,row:array<string,mixed>}> */
    public array $inserts = [];

    public int $releaseGateLockCount = 0;
    public int $lockingEvidenceReadCount = 0;
    public int $lockingDecisionReadCount = 0;

    private int $lastId = 0;
    private bool $transaction = false;

    public function run(string $sql, mixed ...$bindings): array
    {
        if (str_contains($sql, 'FROM hr_payroll_release_gate_lock')) {
            if (!$this->transaction || !str_contains($sql, 'FOR UPDATE')) {
                throw new \LogicException('Release gate lock must be selected for update inside a transaction.');
            }
            ++$this->releaseGateLockCount;

            return [(object) ['id' => 1]];
        }

        if (str_contains($sql, 'FROM hr_payroll_release_evidence')) {
            if (str_contains($sql, 'FOR UPDATE')) {
                ++$this->lockingEvidenceReadCount;
            }
            $rows = $this->evidence;
            usort($rows, static fn(array $a, array $b): int => (int) $b['id'] <=> (int) $a['id']);

            return array_map(static fn(array $row): object => (object) $row, $rows);
        }

        if (str_contains($sql, 'FROM hr_payroll_release_decisions')) {
            if (str_contains($sql, 'FOR UPDATE')) {
                ++$this->lockingDecisionReadCount;
            }
            $decisionType = (string) ($bindings[0] ?? '');
            $rows = array_values(array_filter(
                $this->decisions,
                static fn(array $row): bool => (string) ($row['decision_type'] ?? '') === $decisionType
            ));
            usort($rows, static fn(array $a, array $b): int => (int) $b['id'] <=> (int) $a['id']);

            return array_map(static fn(array $row): object => (object) $row, array_slice($rows, 0, 1));
        }

        throw new \LogicException('Unexpected payroll release gate query.');
    }

    /** @param array<string,mixed> $row */
    public function insert(string $table, array $row): void
    {
        $row['id'] = ++$this->lastId;
        $this->inserts[] = ['table' => $table, 'row' => $row];

        if ($table === 'hr_payroll_release_evidence') {
            $this->evidence[] = $row;
        } elseif ($table === 'hr_payroll_release_decisions') {
            $snapshot = json_decode((string) ($row['evidence_snapshot'] ?? ''), true);
            if (is_array($snapshot)) {
                ksort($snapshot, SORT_STRING);
                $row['evidence_snapshot'] = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
            $this->decisions[] = $row;
        }
    }

    public function lastInsertId(): int
    {
        return $this->lastId;
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
    }

    public function commit(): void
    {
        $this->transaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }

    public function rollBack(): void
    {
        $this->transaction = false;
    }
}

final class PayrollReleaseGateTestPermissionGate implements PermissionGate
{
    /** @var list<string> */
    public array $denied = [];

    public function allows(int $actorId, string $permission): bool
    {
        return !in_array($permission, $this->denied, true);
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new \app\HRD\Contracts\HrAuthorizationException('Not allowed.');
        }
    }
}

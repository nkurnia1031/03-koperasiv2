<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Payroll\Repositories\PayrollApprovalRevisionRepository;
use PHPUnit\Framework\TestCase;

final class PayrollApprovalRevisionRepositoryTest extends TestCase
{
    public function testApprovalBindingCapturesRunEmployeesAndAdjustmentSnapshot(): void
    {
        [$connection, $run, $employees, $adjustments] = $this->fixture();
        $repository = new PayrollApprovalRevisionRepository($connection);

        $captured = $repository->captureForRequest(21, 3, $run, $employees, $adjustments, 9, '2026-11-27 10:00:00');
        $binding = $repository->forRequest(21);

        self::assertSame(2, $captured['revision_no']);
        self::assertSame(1, $captured['employee_count']);
        self::assertSame(1, $captured['adjustment_count']);
        self::assertNotNull($binding);
        self::assertSame($captured['fingerprint'], $binding->binding_fingerprint);
        self::assertSame($captured['adjustment_hash'], $binding->adjustment_hash);

        $repository->assertMatchesCurrentRun($binding, 3, 51, $run, $employees, $adjustments);
    }

    public function testApprovalBindingRejectsChangedAdjustmentAfterSubmission(): void
    {
        [$connection, $run, $employees, $adjustments] = $this->fixture();
        $repository = new PayrollApprovalRevisionRepository($connection);
        $repository->captureForRequest(21, 3, $run, $employees, $adjustments, 9, '2026-11-27 10:00:00');

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('berubah setelah dikirim');
        $repository->assertMatchesCurrentRun(
            $repository->forRequest(21),
            3,
            51,
            $run,
            $employees,
            [(object) ['id' => 72, 'status' => 'accepted', 'version' => 2, 'amount' => '200.00']]
        );
    }

    public function testApprovalBindingRequiresARevisionForTheApprovalRequest(): void
    {
        [, $run, $employees, $adjustments] = $this->fixture();
        $repository = new PayrollApprovalRevisionRepository(new PayrollApprovalRevisionTestConnection());

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('belum terikat');
        $repository->assertMatchesCurrentRun(null, 3, 51, $run, $employees, $adjustments);
    }

    /** @return array{PayrollApprovalRevisionTestConnection,object,list<object>,list<object>} */
    private function fixture(): array
    {
        return [
            new PayrollApprovalRevisionTestConnection(),
            (object) [
                'id' => 51,
                'period_id' => 3,
                'revision_no' => 2,
                'status' => 'complete',
                'input_hash' => hash('sha256', 'run-input'),
                'source_hash' => hash('sha256', 'run-source'),
            ],
            [(object) [
                'payroll_id' => 31,
                'employee_id' => 41,
                'status' => 'complete',
                'input_hash' => hash('sha256', 'employee-input'),
                'source_hash' => hash('sha256', 'employee-source'),
            ]],
            [(object) ['id' => 71, 'status' => 'accepted', 'version' => 1, 'amount' => '100.00']],
        ];
    }
}

final class PayrollApprovalRevisionTestConnection
{
    private ?object $binding = null;

    public function run(string $sql, mixed ...$params): array
    {
        return $this->binding === null ? [] : [$this->binding];
    }

    public function insert(string $table, array $data): void
    {
        if ($table === 'hr_payroll_approval_revisions') {
            $this->binding = (object) $data;
        }
    }
}

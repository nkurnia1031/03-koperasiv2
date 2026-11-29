<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class PayrollReviewRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'payroll-review-' . bin2hex(random_bytes(4));
        mkdir($this->cacheDirectory, 0777, true);
        $GLOBALS['msg'] = new class { public function display(): string { return ''; } };
    }

    protected function tearDown(): void
    {
        if (is_dir($this->cacheDirectory)) {
            foreach (scandir($this->cacheDirectory) ?: [] as $file) {
                if ($file !== '.' && $file !== '..') {
                    @unlink($this->cacheDirectory . DIRECTORY_SEPARATOR . $file);
                }
            }
            @rmdir($this->cacheDirectory);
        }
        unset($GLOBALS['msg']);
        parent::tearDown();
    }

    public function testReviewViewRendersEmptyStateAndReadOnlySourceCopy(): void
    {
        $html = $this->renderReview([]);

        self::assertStringContainsString('Review dan Penyesuaian', $html);
        self::assertStringContainsString('Absensi asli tidak diubah', $html);
        self::assertStringContainsString('Belum ada payroll hasil kalkulasi', $html);
        self::assertStringNotContainsString('test-token', $html);
    }

    public function testEmployeeWithoutAdjustmentsGetsSeparateEmptyStateInsteadOfInvalidTableRow(): void
    {
        $html = $this->renderReview([$this->employeeRow([])]);

        self::assertStringContainsString('Belum ada penyesuaian payroll untuk karyawan ini.', $html);
        self::assertStringNotContainsString('colspan="5"', $html);
        self::assertStringNotContainsString('js-hrd-datatable', $html);
    }

    public function testPopulatedAdjustmentTableHasAjaxReinitializationHookAndValidRows(): void
    {
        $adjustment = (object) [
            'id' => 9,
            'version' => 1,
            'adjustment_type' => 'bonus',
            'status' => 'proposed',
            'minutes_delta' => null,
            'amount' => 250000,
            'evidence_reference' => 'UAT-REVIEW-9',
            'source_reference' => 'UAT',
            'reason' => 'Data uji render',
        ];
        $html = $this->renderReview([$this->employeeRow([$adjustment])], true);

        self::assertStringContainsString('tb2 js-hrd-datatable', $html);
        self::assertStringContainsString('UAT-REVIEW-9', $html);
        self::assertStringNotContainsString('colspan="5"', $html);
        self::assertStringNotContainsString('Belum ada penyesuaian payroll untuk karyawan ini.', $html);
    }

    public function testIncompleteRunShowsZeroConfirmationAndLateOvertimeSelectionControls(): void
    {
        $html = $this->renderReview([$this->employeeRow([])], true, [
            'calculationRuns' => [
                'active' => null,
                'latest' => [
                    'run_id' => 23,
                    'revision' => 4,
                    'status' => 'incomplete',
                    'requested_at' => '2026-10-12 10:00:00',
                    'source_hash' => str_repeat('b', 64),
                ],
                'active_employees' => [2 => [
                    'captured_at' => '2026-10-12 10:00:02',
                    'source_hash' => str_repeat('b', 64),
                    'formula_trace' => [[
                        'component_code' => 'base_salary',
                        'component_name' => 'Gaji Pokok',
                        'formula_expression' => 'Nominal bulanan x menit dibayar / target menit',
                        'component_version_no' => 7,
                        'component_effective_from' => '2026-08-01',
                        'assignment_effective_from' => '2026-08-01',
                        'assignment_effective_until' => null,
                        'source_summary' => [],
                    ]],
                    'employer_contributions' => 0,
                    'employer_contribution_details' => [],
                ]],
                'latest_employees' => [
                    8 => [
                        'blockers' => ['Konfirmasi kuantitas nol diperlukan.'],
                            'formula_trace' => [[
                                'component_code' => 'base_salary',
                                'component_name' => 'Gaji Pokok',
                                'formula_expression' => 'Rp 2.000.000,00 × 9.600 / 9.600 menit = Rp 2.000.000,00',
                                'component_version_no' => 7,
                                'component_effective_from' => '2026-08-01',
                                'assignment_effective_from' => '2026-08-01',
                                'assignment_effective_until' => null,
                                'source_summary' => [],
                            ]],
                        'zero_confirmation_actions' => [[
                            'employee_id' => 8,
                            'component_code' => 'attendance_allowance',
                            'component_name' => 'Tunjangan Kehadiran',
                            'source_code' => 'validated_attendance_days',
                            'source_hash' => str_repeat('a', 64),
                            'revision' => 4,
                            'confirmed' => false,
                        ]],
                    ],
                ],
            ],
            'canRecalculate' => true,
            'canConfirmZero' => true,
            'lateOvertimeCandidates' => [[
                'id' => 701,
                'employee_id' => 8,
                'employee_number' => 'EMP-008',
                'employee_name' => 'Karyawan Uji',
                'work_date' => '2026-09-18',
                'approved_at' => '2026-10-04 09:00:00',
                'eligible_minutes' => 90,
            ]],
        ]);

        self::assertStringContainsString('Konfirmasi kuantitas nol', $html);
        self::assertStringContainsString('attendance_allowance', $html);
        self::assertStringContainsString(str_repeat('a', 64), $html);
        self::assertStringContainsString('late_overtime_source_ids[]', $html);
        self::assertStringContainsString('value="701"', $html);
        self::assertStringContainsString('revisi #4', $html);
        self::assertStringContainsString('Versi katalog v7', $html);
        self::assertStringContainsString('efektif 2026-08-01', $html);
        self::assertStringContainsString('Assignment efektif 2026-08-01 dan seterusnya', $html);
    }

    public function testApprovalDecisionControlsReferenceTheExactBoundRunAndRevision(): void
    {
        $html = $this->renderReview([], false, [
            'review' => [
                'period' => (object) ['id' => 3, 'code' => 'PAY-2026-11', 'status' => 'review'],
                'approval' => (object) ['id' => 21, 'status' => 'in_progress', 'action_label' => 'Pimpinan'],
                'rows' => [],
            ],
            'approvalBinding' => (object) [
                'calculation_run_id' => 51,
                'revision_no' => 2,
                'employee_count' => 3,
                'adjustment_count' => 1,
                'binding_fingerprint' => str_repeat('a', 64),
            ],
            'canApprove' => true,
        ]);

        self::assertStringContainsString('Revisi terikat: run <strong>#51</strong> · revisi <strong>#2</strong>', $html);
        self::assertStringContainsString('fingerprint <code>' . str_repeat('a', 16) . '…</code>', $html);
        self::assertStringContainsString('aria-describedby="payrollApprovalSummary"', $html);
    }

    public function testLegacyApprovalWithoutRunBindingCannotBeApprovedFromReview(): void
    {
        $html = $this->renderReview([], false, [
            'review' => [
                'period' => (object) ['id' => 3, 'code' => 'PAY-2026-11', 'status' => 'review'],
                'approval' => (object) ['id' => 21, 'status' => 'in_progress', 'action_label' => 'Pimpinan'],
                'rows' => [],
            ],
            'approvalBinding' => null,
            'canApprove' => true,
        ]);

        self::assertStringNotContainsString('data-decision="approved"', $html);
        self::assertStringContainsString('data-decision="returned"', $html);
        self::assertStringContainsString('belum mengunci snapshot revisi', $html);
    }

    private function renderReview(array $rows, bool $canAdjust = false, array $extra = []): string
    {
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);

        return $blade->run('Pages.HRD.Payroll.Review', array_merge([
            'periods' => [(object) ['id' => 1, 'code' => 'PAY-2026-08', 'status' => 'review']],
            'review' => ['period' => (object) ['id' => 1, 'code' => 'PAY-2026-08', 'status' => 'review'], 'rows' => $rows],
            'canAdjust' => $canAdjust,
            'canReviewAdjustment' => true,
            'canApprove' => false,
            'csrf' => 'test-token',
            'navigation' => [],
            'activeRoute' => 'HRD-Payroll-Review',
            'workspace' => 'hrd',
            'availableWorkspaces' => [],
            'data' => ['judul' => 'Review Payroll', 'path' => 'Pages.HRD.Payroll.Review', 'link' => 'HRD-Payroll-Review', 'icon' => 'fa fa-clipboard-check', 'induk' => 'HRD', 'workspace' => 'hrd'],
            'Session' => [],
            'Request' => null,
        ], $extra));
    }

    private function employeeRow(array $adjustments): array
    {
        return [
            'payroll' => (object) ['id' => 10, 'employee_id' => 2, 'employee_name' => 'Karyawan Uji', 'employee_number' => 'EMP-002', 'status' => 'draft'],
            'preview' => [
                'adjusted' => ['can_finalize' => true, 'details' => [], 'net' => 100],
                'before_after' => [
                    'gross' => ['before' => 100, 'after' => 100, 'delta' => 0],
                    'deductions' => ['before' => 0, 'after' => 0, 'delta' => 0],
                    'net' => ['before' => 100, 'after' => 100, 'delta' => 0],
                    'paid_minutes' => ['delta' => 0],
                ],
                'adjusted_paid_minutes' => 60,
            ],
            'adjustments' => $adjustments,
        ];
    }
}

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

    private function renderReview(array $rows, bool $canAdjust = false): string
    {
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);

        return $blade->run('Pages.HRD.Payroll.Review', [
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
        ]);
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

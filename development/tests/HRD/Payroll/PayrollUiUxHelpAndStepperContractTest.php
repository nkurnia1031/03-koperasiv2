<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class PayrollUiUxHelpAndStepperContractTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'payroll-ui-ux-' . bin2hex(random_bytes(4));
        mkdir($this->cacheDirectory, 0777, true);
        $GLOBALS['msg'] = new class {
            public function display(): string
            {
                return '';
            }
        };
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

    public function testSharedHrisUiScriptProvidesAccessibleHelpTipUtilityWithoutTooltipCollision(): void
    {
        $root = dirname(__DIR__, 4);
        $js = (string) file_get_contents($root . '/assets/mine/kjppt-hris-ui.js');
        $css = (string) file_get_contents($root . '/assets/mine/kjppt-design-system.css');

        self::assertStringContainsString('data-kj-help', $js);
        self::assertStringContainsString("trigger: 'hover focus click'", $js);
        self::assertStringContainsString('hris:fragments-refreshed', $js);
        self::assertStringContainsString('shown.bs.modal', $js);
        self::assertStringContainsString("event.key === 'Escape'", $js);
        self::assertStringContainsString('window.KjHrisUi.initHelpTips = initHelpTips;', $js);
        self::assertStringContainsString('window.KjHrisUi.hideHelpTips = hideHelpTips;', $js);
        self::assertStringContainsString('disposeHelpTips(item.current);', $js);
        self::assertStringContainsString('disposeHelpTips(table.tBodies && table.tBodies[0] ? table.tBodies[0] : table);', $js);

        self::assertStringContainsString('.kj-help-tip', $css);
        self::assertStringContainsString('.kj-help-tip::after', $css);
        self::assertStringContainsString('.tooltip.kj-help-tooltip .tooltip-inner', $css);
        self::assertStringContainsString('.kj-payroll-stepper', $css);
        self::assertStringContainsString('.kj-release-progress', $css);
    }

    public function testPayrollIndexRendersStepperHelpTipsSemanticBadgesAndPermissionAwareLinks(): void
    {
        $fullAccessHtml = $this->render('Pages.HRD.Payroll.Index', [
            'periods' => [
                (object) ['id' => 11, 'code' => 'PAY-2026-10', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'payment_date' => '2026-11-25', 'status' => 'draft'],
                (object) ['id' => 12, 'code' => 'PAY-2026-09', 'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'payment_date' => '2026-10-25', 'status' => 'finalized'],
            ],
            'uatPolicy' => [
                'finalization_enabled' => false,
                'bpjs_enabled' => false,
                'pph21_enabled' => true,
                'components' => [],
                'policy' => (object) ['code' => 'draft-default', 'version' => 2, 'effective_from' => '2026-01-01'],
                'config' => ['work_schedule' => ['daily_minutes' => 480, 'weekly_days' => 5, 'monthly_minutes' => 9600]],
            ],
            'finalizationAllowed' => false,
            'canManagePolicy' => true,
            'canFinalize' => true,
            'canViewReleaseGate' => true,
            'canReview' => true,
            'canViewPayments' => true,
            'stepperPermissions' => ['prepare' => true, 'review' => true, 'payments' => true, 'slip' => true],
            'recommendedPeriod' => [],
            'Error' => null,
            'data' => $this->pageMeta('Payroll', 'Pages.HRD.Payroll.Index', 'HRD-Payroll'),
        ]);

        self::assertStringContainsString('class="kj-payroll-stepper"', $fullAccessHtml);
        self::assertStringContainsString('HRD-Guide-Detail?key=hrd-payroll-workflow', $fullAccessHtml);
        self::assertStringContainsString('href="HRD-Payroll-Calendar"', $fullAccessHtml);
        self::assertStringNotContainsString('href="hrd-payroll-calendar"', $fullAccessHtml);
        self::assertStringContainsString('href="HRD-Payroll-Payments"', $fullAccessHtml);
        self::assertStringContainsString('class="kj-help-tip"', $fullAccessHtml);
        self::assertStringContainsString('data-kj-help="', $fullAccessHtml);
        self::assertStringContainsString('aria-label="Bantuan:', $fullAccessHtml);
        self::assertStringContainsString('data-period-status="draft">Draft<', $fullAccessHtml);
        self::assertStringContainsString('data-period-status="finalized">Final<', $fullAccessHtml);
        self::assertStringContainsString('for="policyDailyMinutes"', $fullAccessHtml);
        self::assertStringContainsString('id="policyDailyMinutes"', $fullAccessHtml);
        self::assertStringNotContainsString('type="Number"', $fullAccessHtml);
        $this->assertNoButtonNestedInLabel($fullAccessHtml);

        $limitedHtml = $this->render('Pages.HRD.Payroll.Index', [
            'periods' => [
                (object) ['id' => 12, 'code' => 'PAY-2026-09', 'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'payment_date' => '2026-10-25', 'status' => 'finalized'],
            ],
            'uatPolicy' => ['components' => [], 'policy' => null, 'config' => []],
            'finalizationAllowed' => false,
            'canManagePolicy' => false,
            'canFinalize' => false,
            'canViewReleaseGate' => false,
            'canReview' => false,
            'canViewPayments' => false,
            'stepperPermissions' => ['prepare' => true, 'review' => false, 'payments' => false, 'slip' => false],
            'recommendedPeriod' => [],
            'Error' => null,
            'data' => $this->pageMeta('Payroll', 'Pages.HRD.Payroll.Index', 'HRD-Payroll'),
        ]);

        self::assertStringNotContainsString('href="HRD-Payroll-Payments', $limitedHtml);
        self::assertStringNotContainsString('href="HRD-Payroll-Review', $limitedHtml);
        self::assertStringContainsString('kj-payroll-stepper__link is-static', $limitedHtml);
    }

    public function testPayrollCalendarRendersGuideLinkHelpTipsAndFixesTypos(): void
    {
        $html = $this->render('Pages.HRD.Payroll.Calendar', [
            'calendarRows' => [],
            'calendarYear' => 2026,
            'payrollPolicy' => [],
            'canManagePolicy' => true,
            'stepperPermissions' => ['prepare' => true, 'review' => true, 'payments' => false, 'slip' => false],
            'data' => $this->pageMeta('Kalender Payroll', 'Pages.HRD.Payroll.Calendar', 'HRD-Payroll-Calendar'),
        ]);

        self::assertStringContainsString('class="kj-payroll-stepper"', $html);
        self::assertStringContainsString('HRD-Guide-Detail?key=hrd-payroll-calendar', $html);
        self::assertStringContainsString('Panduan Kalender Payroll', $html);
        self::assertStringContainsString('class="kj-help-tip"', $html);
        self::assertStringContainsString('tidak akan ditimpa', $html);
        self::assertStringNotContainsString('diaimpa', $html);
        self::assertStringContainsString('id="overrideDate"', $html);
        self::assertStringContainsString('id="overrideMinutes"', $html);
        self::assertStringNotContainsString('overrideDaae', $html);
        self::assertStringNotContainsString('overrideMinuaes', $html);
        self::assertStringNotContainsString('type="Number"', $html);
        $this->assertNoButtonNestedInLabel($html);
    }

    public function testPayrollReleaseGateRendersThreeStepProgressCleanLandmarksAndFailClosedContract(): void
    {
        $html = $this->render('Pages.HRD.Payroll.ReleaseGate', [
            'evidence' => [
                'pph21_approval' => ['label' => 'Persetujuan PPh21', 'status' => 'accepted', 'reference' => 'https://example.invalid/pph21', 'version' => 'PMK-168', 'recorded_at' => '2026-11-26 10:00:00', 'actor_id' => 1],
                'parallel_run' => ['label' => 'Parallel run', 'status' => 'missing', 'reference' => null, 'version' => null, 'recorded_at' => null, 'actor_id' => null],
            ],
            'blockers' => [
                ['evidence_key' => 'parallel_run', 'message' => 'Bukti belum dicatat.'],
            ],
            'ready' => false,
            'accepted' => false,
            'active' => false,
            'canManageEvidence' => true,
            'canAccept' => true,
            'canActivate' => true,
            'stepperPermissions' => ['prepare' => false, 'review' => false, 'payments' => false, 'slip' => false],
            'data' => $this->pageMeta('Gate Produksi', 'Pages.HRD.Payroll.ReleaseGate', 'HRD-Payroll-Release-Gate'),
        ]);

        self::assertStringContainsString('class="kj-payroll-stepper"', $html);
        self::assertStringContainsString('class="kj-release-progress"', $html);
        self::assertStringContainsString('1. Lengkapi Bukti', $html);
        self::assertStringContainsString('2. Terima Gate', $html);
        self::assertStringContainsString('3. Aktifkan Finalisasi', $html);
        self::assertStringContainsString('1 / 2 kriteria diterima', $html);
        self::assertStringContainsString('class="kj-help-tip"', $html);
        self::assertStringContainsString('<h3 id="releaseStatusTitle" class="h5 mb-0">Status gate</h3>', $html);
        self::assertStringContainsString('<h3 id="releaseEvidenceTitle" class="h5 mb-0">Bukti yang wajib tersedia</h3>', $html);
        self::assertStringContainsString('<h3 id="releaseDecisionTitle" class="h5 mb-0">Penerimaan dan aktivasi</h3>', $html);
        self::assertStringContainsString('Finalisasi payroll tetap fail-closed.', $html);
        self::assertStringContainsString('id="releaseEvidenceForm"', $html);
        self::assertStringContainsString('data-release-action="accept"', $html);
        self::assertStringContainsString('data-release-action="activate"', $html);
        self::assertStringNotContainsString('href="HRD-Payroll-Review', $html);
        self::assertStringNotContainsString('href="HRD-Payroll-Payments', $html);
        $this->assertNoButtonNestedInLabel($html);
    }

    public function testPayrollReviewReordersWorkTimeCorrectionBelowRowsFixesIconAndAddsHelpTips(): void
    {
        $html = $this->render('Pages.HRD.Payroll.Review', [
            'periods' => [(object) ['id' => 7, 'code' => 'PAY-2026-11', 'status' => 'review']],
            'review' => [
                'period' => (object) ['id' => 7, 'code' => 'PAY-2026-11', 'start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'status' => 'review'],
                'approval' => null,
                'rows' => [[
                    'payroll' => (object) ['id' => 15, 'employee_id' => 3, 'employee_name' => 'Budi', 'employee_number' => 'EMP-003', 'status' => 'draft'],
                    'preview' => [
                        'adjusted' => ['can_finalize' => true, 'details' => [], 'net' => 5000000],
                        'before_after' => [
                            'gross' => ['before' => 5000000, 'after' => 5000000, 'delta' => 0],
                            'deductions' => ['before' => 0, 'after' => 0, 'delta' => 0],
                            'net' => ['before' => 5000000, 'after' => 5000000, 'delta' => 0],
                            'paid_minutes' => ['delta' => 0],
                        ],
                        'adjusted_paid_minutes' => 9600,
                    ],
                    'adjustments' => [],
                ]],
                'components' => [],
            ],
            'calculationRuns' => ['active' => null, 'latest' => null, 'active_employees' => [], 'latest_employees' => []],
            'workTimeCorrections' => [],
            'canAdjust' => true,
            'canReviewAdjustment' => true,
            'canCreateWorkTimeCorrection' => true,
            'canDecideWorkTimeCorrection' => true,
            'canApprove' => false,
            'canRecalculate' => true,
            'canConfirmZero' => true,
            'stepperPermissions' => ['prepare' => true, 'review' => true, 'payments' => true, 'slip' => true],
            'data' => $this->pageMeta('Review Payroll', 'Pages.HRD.Payroll.Review', 'HRD-Payroll-Review'),
        ]);

        self::assertStringContainsString('class="kj-payroll-stepper"', $html);
        self::assertStringContainsString('fa-arrow-left', $html);
        self::assertStringNotContainsString('fa-trrow-left', $html);
        self::assertStringContainsString('class="kj-help-tip"', $html);
        self::assertStringContainsString('id="workTimeCorrectionDisclosure"', $html);
        self::assertStringContainsString('class="kj-payroll-disclosure"', $html);
        self::assertStringContainsString('<h3 id="payrollCalculationRunTitle" class="h5 mb-0">Snapshot kalkulasi komponen</h3>', $html);
        self::assertStringContainsString('<h3 id="workTimeCorrectionsTitle" class="h5 mb-0">Koreksi menit kerja terjadwal</h3>', $html);
        self::assertStringContainsString('for="adjustmentEmployee"', $html);
        self::assertStringContainsString('id="adjustmentEmployee"', $html);
        self::assertStringContainsString('for="adjustmentType"', $html);

        $posStatus = strpos($html, 'id="payrollPeriodStatus"');
        $posRun = strpos($html, 'id="payrollCalculationRun"');
        $posRows = strpos($html, 'id="payrollReviewRows"');
        $posCorrections = strpos($html, 'id="payrollWorkTimeCorrections"');
        self::assertIsInt($posStatus);
        self::assertIsInt($posRun);
        self::assertIsInt($posRows);
        self::assertIsInt($posCorrections);
        self::assertLessThan($posRun, $posStatus);
        self::assertLessThan($posRows, $posRun);
        self::assertLessThan($posCorrections, $posRows, 'Work-time correction panel must appear below employee review rows.');

        $this->assertNoButtonNestedInLabel($html);
    }

    public function testPayrollPaymentsRendersStepperKpiCardsPermissionLinksAndCompactForms(): void
    {
        $period = (object) ['id' => 9, 'code' => 'PAY-2026-11', 'start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'status' => 'finalized', 'revision_no' => 1, 'slip_count' => 2];
        $rows = [(object) [
            'slip_id' => 41,
            'employee_name' => 'Siti',
            'employee_number' => 'EMP-004',
            'net' => 4500000,
            'payment_status' => 'unpaid',
            'settlement_status' => 'unpaid',
            'settlement_due_amount' => 0,
            'base_payment_count' => 0,
            'actual_net_paid' => 0,
            'actual_payment_date' => null,
            'transaction_reference' => null,
            'payment_record_id' => null,
            'revision_no' => 1,
            'paid_revision' => null,
            'settlement_movements' => [],
        ]];

        $baseParams = [
            'periods' => [$period],
            'selectedPeriod' => $period,
            'periodId' => 9,
            'rows' => $rows,
            'paidCount' => 1,
            'unpaidCount' => 1,
            'settlementDueCount' => 0,
            'canExport' => true,
            'canRecord' => true,
            'canViewProof' => true,
            'canPrepare' => true,
            'canViewSlips' => true,
            'stepperPermissions' => ['prepare' => true, 'review' => true, 'payments' => true, 'slip' => true],
            'data' => $this->pageMeta('Pembayaran Payroll', 'Pages.HRD.Payroll.Payments', 'HRD-Payroll-Payments'),
        ];

        $html = $this->render('Pages.HRD.Payroll.Payments', $baseParams);

        self::assertStringContainsString('class="kj-payroll-stepper"', $html);
        self::assertStringContainsString('href="HRD-Payroll"', $html);
        self::assertStringContainsString('href="HRD-Payroll-Slip?period_id=9"', $html);
        self::assertStringContainsString('class="kj-payment-kpi-grid"', $html);
        self::assertStringContainsString('Total Slip Final', $html);
        self::assertStringContainsString('2 slip', $html);
        self::assertStringContainsString('1 dibayar', $html);
        self::assertStringContainsString('1 belum dibayar', $html);
        self::assertStringContainsString('class="kj-help-tip"', $html);
        self::assertStringContainsString('data-payment-row', $html);
        self::assertStringContainsString('data-payment-form', $html);
        self::assertStringContainsString('data-payment-state', $html);
        self::assertStringContainsString('data-paid-fields', $html);
        $this->assertNoButtonNestedInLabel($html);

        $readOnlyHtml = $this->render('Pages.HRD.Payroll.Payments', array_merge($baseParams, [
            'canExport' => false,
            'canRecord' => false,
            'canPrepare' => false,
            'canViewSlips' => false,
            'stepperPermissions' => ['prepare' => false, 'review' => false, 'payments' => true, 'slip' => false],
        ]));

        self::assertStringNotContainsString('href="HRD-Payroll"', $readOnlyHtml);
        self::assertStringNotContainsString('href="HRD-Payroll-Slip?period_id=9"', $readOnlyHtml);
    }

    public function testPayrollSlipsStandardizeCurrencyUseEmployeeClassAndCollapseTraceForEmployees(): void
    {
        $slip = (object) [
            'id' => 19,
            'period_id' => 9,
            'period_code' => 'PAY-2026-11',
            'employee_id' => 4,
            'employee_name' => 'Siti',
            'employee_number' => 'EMP-004',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'payment_date' => '2026-11-25',
            'gross' => 5000000,
            'deductions' => 250000,
            'net' => 4750000,
            'finalized_at' => '2026-11-25 09:00:00',
            'final_revision' => 1,
            'slip_hash' => str_repeat('c', 64),
            'presentation' => [
                'employee_details' => [[
                    'description' => 'Gaji Pokok',
                    'formula_expression' => 'Rp 5.000.000,00',
                    'amount' => 5000000,
                    'metadata' => [],
                    'source_summary' => [],
                ]],
                'employer_contributions' => [],
                'formula_trace' => [[
                    'component_code' => 'base_salary',
                    'component_name' => 'Gaji Pokok',
                    'formula_expression' => 'Rp 5.000.000,00',
                    'amount' => 5000000,
                    'source_summary' => ['code' => 'paid_minutes', 'status' => 'valid'],
                ]],
            ],
        ];

        $adminSlipHtml = $this->render('Pages.HRD.Payroll.Slip', [
            'periodId' => 9,
            'finalization' => (object) ['id' => 5, 'revision_no' => 1, 'final_hash' => str_repeat('d', 64), 'finalized_at' => '2026-11-25 09:00:00'],
            'slips' => [$slip],
            'masked' => false,
            'canViewPayments' => true,
            'stepperPermissions' => ['prepare' => true, 'review' => true, 'payments' => true, 'slip' => true],
            'data' => $this->pageMeta('Slip Payroll', 'Pages.HRD.Payroll.Slip', 'HRD-Payroll-Slip'),
        ]);

        self::assertStringContainsString('class="kj-payroll-stepper"', $adminSlipHtml);
        self::assertStringContainsString('href="HRD-Payroll-Payments?period_id=9"', $adminSlipHtml);
        self::assertStringContainsString('Rp 5.000.000,00', $adminSlipHtml);
        self::assertStringContainsString('Rp 250.000,00', $adminSlipHtml);
        self::assertStringContainsString('Rp 4.750.000,00', $adminSlipHtml);
        self::assertMatchesRegularExpression('/<details\s+class="kj-payroll-disclosure"\s+open\s*>/', $adminSlipHtml);
        self::assertStringContainsString('class="kj-help-tip"', $adminSlipHtml);
        $this->assertNoButtonNestedInLabel($adminSlipHtml);

        $mySlipsHtml = $this->render('Pages.HRD.Payroll.MySlips', [
            'slips' => [$slip],
            'data' => $this->pageMeta('Slip Gaji Saya', 'Pages.HRD.Payroll.MySlips', 'HRD-Payroll-My-Slips'),
        ]);

        self::assertStringContainsString('class="kj-page hrd-employee-page', $mySlipsHtml);
        self::assertStringNotContainsString('class="kj-page hrd-admin-page', $mySlipsHtml);
        self::assertStringContainsString('Rp 4.750.000,00', $mySlipsHtml);
        self::assertStringContainsString('Belum dicatat', $mySlipsHtml);
        self::assertStringContainsString('class="kj-help-tip"', $mySlipsHtml);

        $mySlipHtml = $this->render('Pages.HRD.Payroll.MySlip', [
            'slip' => $slip,
            'slipPresentation' => $slip->presentation,
            'data' => $this->pageMeta('Detail Slip Gaji', 'Pages.HRD.Payroll.MySlip', 'HRD-Payroll-My-Slips'),
        ]);

        self::assertStringContainsString('class="kj-page hrd-employee-page', $mySlipHtml);
        self::assertStringNotContainsString('class="kj-page hrd-admin-page', $mySlipHtml);
        self::assertStringContainsString('Snapshot final', $mySlipHtml);
        self::assertStringNotContainsString('Slip Gaji Final', $mySlipHtml);
        self::assertStringContainsString('Belum dicatat', $mySlipHtml);
        self::assertMatchesRegularExpression('/<details\s+class="kj-payroll-disclosure"\s*>/', $mySlipHtml);
        self::assertStringContainsString('Jejak formula snapshot', $mySlipHtml);
        self::assertStringContainsString('paid_minutes', $mySlipHtml);
        self::assertStringContainsString('class="kj-help-tip"', $mySlipHtml);
        $this->assertNoButtonNestedInLabel($mySlipHtml);
    }

    public function testComponentsAndTaxRulesRenderNavigationHelpTipsBoundLabelsAndNoNestedMain(): void
    {
        $componentsHtml = $this->render('Pages.HRD.Payroll.Components.Index', [
            'components' => [],
            'levels' => [],
            'global_statuses' => [],
            'archive_history' => [],
            'archive_history_total' => 0,
            'tax_brackets' => [],
            'formula_definitions' => [],
            'quantity_source_labels' => [],
            'client_catalog' => ['components' => [], 'levels' => []],
            'canManageComponents' => true,
            'canManageTax' => true,
            'canManageAssignments' => true,
            'canAccessTaxRules' => true,
            'canPreparePayroll' => true,
            'data' => $this->pageMeta('Komponen Gaji', 'Pages.HRD.Payroll.Components.Index', 'HRD-Payroll-Components'),
        ]);

        self::assertStringContainsString('href="HRD-Payroll"', $componentsHtml);
        self::assertStringContainsString('class="kj-help-tip"', $componentsHtml);
        self::assertStringContainsString('for="taxModalPtkp"', $componentsHtml);
        self::assertStringContainsString('id="taxModalPtkp"', $componentsHtml);
        self::assertStringContainsString('for="taxModalGrossMin"', $componentsHtml);
        self::assertStringContainsString('for="taxModalRate"', $componentsHtml);
        self::assertStringContainsString('for="taxModalEffectiveFrom"', $componentsHtml);
        $this->assertNoButtonNestedInLabel($componentsHtml);

        $taxRulesHtml = $this->render('Pages.HRD.Payroll.TaxRules.Index', [
            'versions' => [],
            'brackets' => [],
            'taxEmployees' => [],
            'canManageTax' => true,
            'canApproveTax' => true,
            'canPreparePayroll' => true,
            'canViewComponents' => true,
            'data' => $this->pageMeta('Aturan PPh21', 'Pages.HRD.Payroll.TaxRules.Index', 'HRD-Payroll-Tax-Rules'),
        ]);

        self::assertStringContainsString('href="HRD-Payroll"', $taxRulesHtml);
        self::assertStringContainsString('href="HRD-Payroll-Components"', $taxRulesHtml);
        self::assertStringContainsString('class="kj-help-tip"', $taxRulesHtml);
        $this->assertNoButtonNestedInLabel($taxRulesHtml);

        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($taxRulesHtml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);
        $nestedMains = $xpath->query('//main//main');
        self::assertNotFalse($nestedMains);
        self::assertSame(0, $nestedMains->length, 'TaxRules view must not nest a <main> inside Layout <main>.');
    }

    private function assertNoButtonNestedInLabel(string $html): void
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);
        $nestedButtons = $xpath->query('//label//button');
        self::assertNotFalse($nestedButtons);
        self::assertSame(0, $nestedButtons->length, 'Interactive help button must not be nested inside a <label>.');
    }

    /** @param array<string, mixed> $params */
    private function render(string $view, array $params): string
    {
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);

        return $blade->run($view, array_merge([
            'navigation' => [],
            'activeRoute' => $params['data']['link'] ?? 'HRD-Payroll',
            'workspace' => 'hrd',
            'availableWorkspaces' => [],
            'Session' => [],
            'Request' => null,
        ], $params));
    }

    /** @return array<string, string> */
    private function pageMeta(string $title, string $path, string $link): array
    {
        return [
            'judul' => $title,
            'path' => $path,
            'link' => $link,
            'icon' => 'fa fa-money-check-alt',
            'induk' => 'HRD',
            'workspace' => 'hrd',
        ];
    }
}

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

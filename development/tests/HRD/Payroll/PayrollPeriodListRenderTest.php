<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class PayrollPeriodListRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'payroll-period-list-' . bin2hex(random_bytes(4));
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

    public function testLowercaseDraftPeriodShowsCalculateAction(): void
    {
        $html = $this->renderIndex('draft');

        self::assertStringContainsString('calculate-payroll', $html);
        self::assertStringContainsString('data-id="27"', $html);
        self::assertStringContainsString('Hitung Draft', $html);
    }

    private function renderIndex(string $status): string
    {
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);

        return $blade->run('Pages.HRD.Payroll.Index', [
            'periods' => [(object) [
                'id' => 27,
                'code' => 'UAT-PAYROLL-COMP-27E-2026-09',
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-30',
                'payment_date' => '2026-10-25',
                'status' => $status,
            ]],
            'uatPolicy' => [
                'finalization_enabled' => false,
                'bpjs_enabled' => false,
                'pph21_enabled' => false,
                'components' => [],
                'policy' => (object) ['code' => 'draft-default', 'version' => 1, 'effective_from' => '2026-01-01'],
                'config' => ['work_schedule' => ['daily_minutes' => 480, 'weekly_days' => 5, 'monthly_minutes' => 9600]],
            ],
            'canManagePolicy' => false,
            'canFinalize' => false,
            'recommendedPeriod' => [],
            'Error' => null,
            'navigation' => [],
            'activeRoute' => 'HRD-Payroll',
            'workspace' => 'hrd',
            'availableWorkspaces' => [],
            'data' => ['judul' => 'Payroll', 'path' => 'Pages.HRD.Payroll.Index', 'link' => 'HRD-Payroll', 'icon' => 'fa fa-money-check-alt', 'induk' => 'HRD', 'workspace' => 'hrd'],
            'Session' => [],
            'Request' => null,
        ]);
    }
}

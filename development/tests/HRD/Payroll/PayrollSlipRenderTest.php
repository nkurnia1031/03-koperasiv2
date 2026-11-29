<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class PayrollSlipRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'payroll-slip-' . bin2hex(random_bytes(4));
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

    public function testFinalSlipDisplaysComponentAndAssignmentEffectiveVersionTrace(): void
    {
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $html = $blade->run('Pages.HRD.Payroll.MySlip', [
            'slip' => (object) [
                'id' => 17,
                'period_code' => 'PAY-2026-08',
                'start_date' => '2026-08-01',
                'end_date' => '2026-08-31',
                'payment_date' => '2026-09-01',
                'gross' => 2000000,
                'deductions' => 0,
                'net' => 2000000,
                'finalized_at' => '2026-09-01 10:00:00',
                'slip_hash' => str_repeat('a', 64),
            ],
            'slipPresentation' => [
                'employee_details' => [[
                    'description' => 'Gaji Pokok',
                    'formula_expression' => 'Nominal bulanan × menit dibayar / target menit',
                    'amount' => 2000000,
                    'metadata' => [
                        'component_version_no' => 7,
                        'component_effective_from' => '2026-08-01',
                        'effective_from' => '2026-08-01',
                        'effective_until' => null,
                    ],
                    'source_summary' => [],
                ]],
                'employer_contributions' => [],
                'formula_trace' => [[
                    'component_code' => 'base_salary',
                    'component_name' => 'Gaji Pokok',
                    'formula_expression' => 'Rp 2.000.000,00 × 9.600 / 9.600 menit = Rp 2.000.000,00',
                    'amount' => 2000000,
                    'source_summary' => ['code' => 'paid_minutes', 'status' => 'valid'],
                ]],
            ],
            'navigation' => [],
            'activeRoute' => 'HRD-Payroll-My-Slips',
            'workspace' => 'hrd',
            'availableWorkspaces' => [],
            'data' => ['judul' => 'Slip Gaji', 'path' => 'Pages.HRD.Payroll.MySlip', 'link' => 'HRD-Payroll-My-Slips', 'icon' => 'fa fa-money-bill', 'induk' => 'HRD', 'workspace' => 'hrd'],
            'Session' => [],
            'Request' => null,
        ]);

        self::assertStringContainsString('Versi katalog v7', $html);
        self::assertStringContainsString('efektif 2026-08-01', $html);
        self::assertStringContainsString('Assignment efektif 2026-08-01 dan seterusnya', $html);
        self::assertStringContainsString('Pendapatan karyawan', $html);
        self::assertStringContainsString('Jejak formula snapshot', $html);
        self::assertStringContainsString('paid_minutes', $html);
    }
}

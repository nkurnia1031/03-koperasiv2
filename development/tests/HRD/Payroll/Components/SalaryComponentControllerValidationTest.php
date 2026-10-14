<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController;
use PHPUnit\Framework\TestCase;

final class SalaryComponentControllerValidationTest extends TestCase
{
    public function testGlobalToggleRejectsUnrecognizedEnabledValueBeforeCallingService(): void
    {
        $controller = new SalaryComponentController();

        try {
            $controller->ToggleSystemComponent([
                'id' => 2,
                'active' => 'maybe',
                'effective_from' => '2026-10-14',
            ]);
            self::fail('Nilai status yang tidak dikenal harus ditolak.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('active', $exception->errors());
        }
    }
}

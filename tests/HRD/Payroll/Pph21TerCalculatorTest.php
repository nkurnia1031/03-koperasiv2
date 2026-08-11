<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\Pph21TerCalculator;
use PHPUnit\Framework\TestCase;

final class Pph21TerCalculatorTest extends TestCase
{
    public function testCategoryAUsesOfficialTenMillionExampleRate(): void
    {
        $result=(new Pph21TerCalculator())->calculate(10000000,'K/0');
        self::assertSame('A',$result['category']);
        self::assertSame(2.0,$result['rate']);
        self::assertSame(200000.0,$result['amount']);
    }

    public function testStatusMapsToCategoryC(): void
    {
        self::assertSame('C',(new Pph21TerCalculator())->calculate(30000000,'K/3')['category']);
    }
}

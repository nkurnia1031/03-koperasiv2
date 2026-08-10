<?php

declare(strict_types=1);

namespace Tests\HRD\BusinessTrip;

use app\HRD\Modules\BusinessTrip\Services\SettlementCalculator;
use PHPUnit\Framework\TestCase;

final class SettlementCalculatorTest extends TestCase
{
    public function testAdvanceDifferenceProducesPayableOrRefundableExclusively(): void
    {
        $result = (new SettlementCalculator())->calculate([
            ['quantity' => 2, 'unit_amount' => 125000],
            ['quantity' => 1, 'unit_amount' => 75000],
        ], 200000);
        self::assertSame(325000.0, $result['total']);
        self::assertSame(125000.0, $result['payable']);
        self::assertSame(0.0, $result['refundable']);
    }

    public function testRefundableAdvanceIsNotPayable(): void
    {
        $result = (new SettlementCalculator())->calculate([
            ['quantity' => 1, 'unit_amount' => 100000],
        ], 250000);
        self::assertSame(0.0, $result['payable']);
        self::assertSame(150000.0, $result['refundable']);
    }
}

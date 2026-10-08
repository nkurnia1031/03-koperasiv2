<?php

declare(strict_types=1);

namespace development\tests\HRD\BusinessTrip;

use app\HRD\Modules\BusinessTrip\Services\SettlementCalculator;
use PHPUnit\Framework\TestCase;

class SettlementTest extends TestCase
{
    public function test_calculate_with_positive_balance(): void
    {
        $calculator = new SettlementCalculator();
        $expenses = [
            ['quantity' => 1, 'unit_amount' => 500000],
            ['quantity' => 2, 'unit_amount' => 1000000]
        ];

        $result = $calculator->calculate($expenses, 1000000);

        $this->assertEquals(2500000, $result['total']);
        $this->assertEquals(1500000, $result['payable']);
        $this->assertEquals(0, $result['refundable']);
    }

    public function test_calculate_with_negative_balance(): void
    {
        $calculator = new SettlementCalculator();
        $expenses = [
            ['quantity' => 1, 'unit_amount' => 500000],
        ];

        $result = $calculator->calculate($expenses, 1000000);

        $this->assertEquals(500000, $result['total']);
        $this->assertEquals(0, $result['payable']);
        $this->assertEquals(500000, $result['refundable']);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Cooperative\Data;

use app\SimpananController;
use PHPUnit\Framework\TestCase;

final class FinancialDeletionSafetyTest extends TestCase
{
    public function testMassDeleteReturnsConflictWithoutTouchingLedger(): void
    {
        $controller = new SimpananController();
        $previousMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        ob_start();
        try {
            $controller->MassDelete(null, [], null);
            $payload = json_decode((string) ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            if ($previousMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $previousMethod;
            }
        }

        self::assertSame(409, http_response_code());
        self::assertFalse($payload['status']);
        self::assertNull($payload['data']);
    }

    public function testYearDeleteReturnsConflictWithoutTouchingLedger(): void
    {
        $controller = new SimpananController();
        ob_start();
        $controller->HapusTahun(null, [], null);
        $payload = json_decode((string) ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(409, http_response_code());
        self::assertSame('financial_data_is_non_deletable', $payload['errors'][0]);
    }

    public function testCrudDeleteReturnsConflictBeforeModelMutation(): void
    {
        $controller = new SimpananController();
        $previousMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'DELETE';
        ob_start();
        try {
            $controller->CRUD(null, [], null);
            $payload = json_decode((string) ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            if ($previousMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $previousMethod;
            }
        }

        self::assertSame(409, http_response_code());
        self::assertFalse($payload['status']);
        self::assertContains('financial_data_is_non_deletable', $payload['errors']);
    }
}

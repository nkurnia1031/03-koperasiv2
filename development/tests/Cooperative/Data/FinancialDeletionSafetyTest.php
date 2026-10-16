<?php

declare(strict_types=1);

namespace Tests\Cooperative\Data;

use app\SimpananController;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;

final class FinancialDeletionSafetyTest extends TestCase
{
    public function testMassDeleteRejectsNonAdminBeforeTouchingLedger(): void
    {
        $controller = new SimpananController(new DenySimpananDeletionGate());
        ob_start();
        $controller->MassDelete(null, ['admin' => (object) ['level' => 'Bendahara I']], null);
        $payload = json_decode((string) ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(403, http_response_code());
        self::assertFalse($payload['status']);
        self::assertNull($payload['data']);
        self::assertContains('permission_denied', $payload['errors']);
    }

    public function testYearDeleteRejectsNonAdminBeforeTouchingLedger(): void
    {
        $controller = new SimpananController(new DenySimpananDeletionGate());
        ob_start();
        $controller->HapusTahun(null, ['admin' => (object) ['level' => 'Manajemen']], null);
        $payload = json_decode((string) ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(403, http_response_code());
        self::assertSame('permission_denied', $payload['errors'][0]);
    }

    public function testCrudDeleteRejectsNonAdminBeforeModelMutation(): void
    {
        $controller = new SimpananController(new DenySimpananDeletionGate());
        $previousMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'DELETE';
        ob_start();
        try {
            $controller->CRUD(null, ['admin' => (object) ['level' => 'Anggota']], null);
            $payload = json_decode((string) ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            if ($previousMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $previousMethod;
            }
        }

        self::assertSame(403, http_response_code());
        self::assertFalse($payload['status']);
        self::assertContains('permission_denied', $payload['errors']);
    }

    public function testAdminDeletionContractUsesTransactionAndBeforeSnapshotAudit(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4) . '/app/SimpananController.php');

        self::assertStringContainsString('canDeleteSimpanan', $source);
        self::assertStringContainsString('$db->beginTransaction();', $source);
        self::assertStringContainsString('writeSimpananDeletionAudit', $source);
        self::assertStringContainsString('FOR UPDATE', $source);
        self::assertStringContainsString("'before' => array_map", $source);
        self::assertStringContainsString('Koreksi salah input oleh Admin', $source);
    }
}

final class DenySimpananDeletionGate implements PermissionGate
{
    public function allows(int $actorId, string $permission): bool
    {
        return false;
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return false;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}

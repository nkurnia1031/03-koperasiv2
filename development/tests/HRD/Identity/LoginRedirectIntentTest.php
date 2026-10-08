<?php

declare(strict_types=1);

namespace Tests\HRD\Identity;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Identity\Services\LoginRedirectIntent;
use PHPUnit\Framework\TestCase;

final class LoginRedirectIntentTest extends TestCase
{
    public function testAttendanceReturnTargetIsAllowedForEmployeeAndConsumedOnce(): void
    {
        $session = [LoginRedirectIntent::SESSION_KEY => 'HRD-Absensi?via=qr'];
        $intent = new LoginRedirectIntent();

        self::assertSame('HRD-Absensi?via=qr', $intent->consume($session, 7, $this->gate(true), 'HRD-Dashboard'));
        self::assertSame('hrd', $session['workspace']);
        self::assertArrayNotHasKey(LoginRedirectIntent::SESSION_KEY, $session);
        self::assertSame('HRD-Dashboard', $intent->consume($session, 7, $this->gate(true), 'HRD-Dashboard'));
    }

    public function testUnsafeOrUnauthorizedReturnTargetFallsBackAndIsConsumed(): void
    {
        $intent = new LoginRedirectIntent();
        $session = [LoginRedirectIntent::SESSION_KEY => 'https://outside.example/'];
        self::assertSame('Beranda', $intent->consume($session, 7, $this->gate(true), 'Beranda'));
        self::assertArrayNotHasKey(LoginRedirectIntent::SESSION_KEY, $session);

        $session = [LoginRedirectIntent::SESSION_KEY => 'HRD-Absensi'];
        self::assertSame('Beranda', $intent->consume($session, 7, $this->gate(false), 'Beranda'));
        self::assertArrayNotHasKey(LoginRedirectIntent::SESSION_KEY, $session);
    }

    private function gate(bool $allowed): PermissionGate
    {
        return new class($allowed) implements PermissionGate {
            public function __construct(private readonly bool $allowed) {}
            public function allows(int $actorId, string $permission): bool { return $this->allowed; }
            public function assertAllowed(int $actorId, string $permission): void
            {
                if (!$this->allowed) throw new \RuntimeException('Permission denied.');
            }
        };
    }
}

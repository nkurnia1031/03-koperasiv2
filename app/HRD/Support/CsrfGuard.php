<?php

declare(strict_types=1);

namespace app\HRD\Support;

final class CsrfGuard
{
    public function __construct(private readonly string $sessionKey = '_hrd_csrf')
    {
    }

    public function token(): string
    {
        $this->ensureSession();
        if (!isset($_SESSION[$this->sessionKey]) || !is_string($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$this->sessionKey];
    }

    public function rotate(): string
    {
        $this->ensureSession();
        $_SESSION[$this->sessionKey] = bin2hex(random_bytes(32));

        return $_SESSION[$this->sessionKey];
    }

    public function valid(?string $provided): bool
    {
        if ($provided === null || $provided === '') {
            return false;
        }

        return hash_equals($this->token(), $provided);
    }

    public function assertValid(?string $provided): void
    {
        if (!$this->valid($provided)) {
            throw new \app\HRD\Contracts\HrCsrfException('Token keamanan tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }

    private function ensureSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}

<?php

declare(strict_types=1);

namespace app\HRD\Support;

final class SessionAdmin
{
    public static function fromSession(mixed $session): ?object
    {
        if (!is_array($session)) {
            return null;
        }

        $admin = $session['admin'] ?? null;
        if (is_object($admin)) {
            return $admin;
        }
        if (is_array($admin)) {
            return (object) $admin;
        }

        return null;
    }

    public static function hasAccountId(?object $admin): bool
    {
        return $admin !== null
            && property_exists($admin, 'idAnggota')
            && is_numeric($admin->idAnggota);
    }
}

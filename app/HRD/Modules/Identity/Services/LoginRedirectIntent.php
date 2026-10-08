<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\HRD\Contracts\PermissionGate;

final class LoginRedirectIntent
{
    public const SESSION_KEY = '_hrd_login_return';

    private const ATTENDANCE = 'HRD-Absensi';
    private const QR_ATTENDANCE = 'HRD-Absensi?via=qr';

    public function capture(array &$session, string $route, string $method, mixed $request): void
    {
        if ($route !== self::ATTENDANCE || strtoupper($method) !== 'GET') {
            return;
        }

        $via = is_object($request)
            ? ($request->via ?? null)
            : (is_array($request) ? ($request['via'] ?? null) : null);

        $session[self::SESSION_KEY] = $via === 'qr' ? self::QR_ATTENDANCE : self::ATTENDANCE;
    }

    public function consume(
        array &$session,
        int $actorId,
        PermissionGate $gate,
        string $defaultRoute
    ): string {
        $target = $session[self::SESSION_KEY] ?? null;
        unset($session[self::SESSION_KEY]);

        if (!in_array($target, [self::ATTENDANCE, self::QR_ATTENDANCE], true)) {
            return $defaultRoute;
        }

        try {
            if (!$gate->allows($actorId, 'hrd.attendance.self')) {
                return $defaultRoute;
            }
        } catch (\Throwable) {
            return $defaultRoute;
        }

        $session['workspace'] = 'hrd';
        return $target;
    }
}

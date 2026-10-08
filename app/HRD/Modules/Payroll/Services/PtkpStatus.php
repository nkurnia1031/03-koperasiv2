<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

final class PtkpStatus
{
    public const NONE = '0';

    /** @var list<string> */
    public const CODES = ['0', 'TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'];

    public static function normalize(mixed $value): string
    {
        $status = strtoupper(trim((string) $value));

        return in_array($status, self::CODES, true) ? $status : self::NONE;
    }

    public static function isTaxable(string $status): bool
    {
        return self::normalize($status) !== self::NONE;
    }

    public static function isValid(string $status): bool
    {
        return in_array(strtoupper(trim($status)), self::CODES, true);
    }
}

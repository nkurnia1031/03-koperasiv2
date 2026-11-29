<?php

declare(strict_types=1);

final class Payroll56RequestScopePolicy
{
    private const LIGHT_SMOKE_56_PERIOD_STATUSES = ['review', 'approved', 'finalized'];

    public static function allowsPeriodStatus(string $status, string $authScope, bool $lightSmokeEnabled): bool
    {
        if ($status === 'draft') {
            return true;
        }

        return $authScope === '56'
            && $lightSmokeEnabled
            && in_array($status, self::LIGHT_SMOKE_56_PERIOD_STATUSES, true);
    }
}

<?php

declare(strict_types=1);

final class Payroll56RequestScopePolicy
{
    private const PRE_APPROVAL_UAT_STATUSES = ['draft', 'review'];
    private const LIGHT_SMOKE_56_PERIOD_STATUSES = ['approved', 'finalized'];

    public static function allowsPeriodStatus(string $status, string $authScope, bool $lightSmokeEnabled): bool
    {
        if (in_array($status, self::PRE_APPROVAL_UAT_STATUSES, true)) {
            return true;
        }

        return $authScope === '56'
            && $lightSmokeEnabled
            && in_array($status, self::LIGHT_SMOKE_56_PERIOD_STATUSES, true);
    }
}

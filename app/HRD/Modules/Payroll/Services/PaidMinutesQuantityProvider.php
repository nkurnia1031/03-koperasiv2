<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use DateTimeImmutable;

final class PaidMinutesQuantityProvider implements PayrollQuantitySourceProvider
{
    public function __construct(
        private readonly object $connection,
        private readonly int $dailyMinutes = PaidMinutesResolver::DAILY_MINUTES,
        private readonly int $monthlyMinutes = PaidMinutesResolver::MONTHLY_MINUTES
    ) {
    }

    public function code(): string
    {
        return 'paid_minutes';
    }

    public function resolve(PayrollQuantitySourceContext $context): PayrollQuantitySourceResult
    {
        $paidTime = (new PaidMinutesResolver($this->connection, $this->dailyMinutes, $this->monthlyMinutes))
            ->resolve($context->employeeId, $context->periodStart, $context->periodEnd, $context->cutoff);
        $cutoff = strlen(trim($context->cutoff)) === 10
            ? $context->cutoff . ' 23:59:59'
            : (new DateTimeImmutable($context->cutoff))->format('Y-m-d H:i:s');
        $cutoffDate = substr($cutoff, 0, 10);
        $sourceEnd = min($context->periodEnd, $cutoffDate);
        if ($sourceEnd < $context->periodStart) {
            $sourceEnd = $context->periodStart;
        }

        return PayrollQuantitySourceResult::valid(
            unit: 'minute',
            quantity: $paidTime['paid_minutes'],
            sourcePeriod: ['start' => $context->periodStart, 'end' => $sourceEnd],
            sourceIds: $paidTime['source_ids'],
            cutoff: $cutoff,
            sourceMetadata: ['paid_time' => $paidTime]
        );
    }
}

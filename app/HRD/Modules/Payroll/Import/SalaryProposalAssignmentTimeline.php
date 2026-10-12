<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Import;

/** Resolves where an imported assignment can fit without overwriting future changes. */
final class SalaryProposalAssignmentTimeline
{
    /**
     * @param list<object|array<string,mixed>> $records
     * @return array{conflict:bool,current:object|array|null,effective_until:?string}
     */
    public static function resolve(array $records, string $effectiveFrom): array
    {
        usort($records, static function (object|array $left, object|array $right): int {
            $leftFrom = (string) (is_array($left) ? ($left['effective_from'] ?? '') : ($left->effective_from ?? ''));
            $rightFrom = (string) (is_array($right) ? ($right['effective_from'] ?? '') : ($right->effective_from ?? ''));
            return [$leftFrom, self::recordId($left)] <=> [$rightFrom, self::recordId($right)];
        });

        $previousUntil = null;
        $hasPrevious = false;
        $current = null;
        $nextFutureStart = null;

        foreach ($records as $record) {
            $start = trim((string) (is_array($record) ? ($record['effective_from'] ?? '') : ($record->effective_from ?? '')));
            $until = trim((string) (is_array($record) ? ($record['effective_until'] ?? '') : ($record->effective_until ?? '')));
            if ($start === '') {
                return ['conflict' => true, 'current' => null, 'effective_until' => null];
            }

            if ($hasPrevious && ($previousUntil === '' || $previousUntil >= $start)) {
                return ['conflict' => true, 'current' => null, 'effective_until' => null];
            }
            $previousUntil = $until;
            $hasPrevious = true;

            if ($start <= $effectiveFrom && ($until === '' || $until >= $effectiveFrom)) {
                if ($current !== null) {
                    return ['conflict' => true, 'current' => null, 'effective_until' => null];
                }
                $current = $record;
            } elseif ($start > $effectiveFrom && $nextFutureStart === null) {
                $nextFutureStart = $start;
            }
        }

        return [
            'conflict' => false,
            'current' => $current,
            'effective_until' => $nextFutureStart === null
                ? null
                : date('Y-m-d', strtotime($nextFutureStart . ' -1 day')),
        ];
    }

    private static function recordId(object|array $record): int
    {
        return (int) (is_array($record) ? ($record['id'] ?? 0) : ($record->id ?? 0));
    }
}

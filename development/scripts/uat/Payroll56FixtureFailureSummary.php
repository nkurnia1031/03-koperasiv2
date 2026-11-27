<?php

declare(strict_types=1);

final class Payroll56FixtureFailureSummary
{
    public static function fromThrowable(Throwable $exception, string $phase): string
    {
        $phase = preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $phase) === 1 ? $phase : 'unknown';
        $type = (new ReflectionClass($exception))->getShortName();
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/D', $type) !== 1) {
            $type = 'Throwable';
        }

        $summary = 'phase=' . $phase
            . ' error_type=' . $type
            . ' php_line=' . $exception->getLine();
        $databaseException = self::databaseException($exception);
        if ($databaseException !== null) {
            $errorInfo = $databaseException->errorInfo;
            $sqlState = $errorInfo[0] ?? null;
            $driverCode = $errorInfo[1] ?? null;
            $summary .= ' sqlstate=' . (is_string($sqlState) && preg_match('/^[A-Z0-9]{5}$/D', $sqlState) === 1 ? $sqlState : 'unavailable');
            $summary .= ' driver_code=' . (is_int($driverCode) || (is_string($driverCode) && preg_match('/^\d{1,6}$/D', $driverCode) === 1)
                ? (string) $driverCode
                : 'unavailable');
        }

        return $summary;
    }

    private static function databaseException(Throwable $exception): ?PDOException
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof PDOException) {
                return $current;
            }
        }

        return null;
    }
}

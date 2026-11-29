<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 4) . '/development/scripts/uat/Payroll56FixtureFailureSummary.php';

final class Payroll56FixtureFailureSummaryTest extends TestCase
{
    public function testDatabaseSummaryExposesOnlySafeDiagnosticFields(): void
    {
        $exception = new \PDOException('secret SQL at /private/path with password marker');
        $exception->errorInfo = ['23000', 1062, 'sensitive database detail'];

        $summary = \Payroll56FixtureFailureSummary::fromThrowable($exception, 'insert_leave_source');

        self::assertStringContainsString('phase=insert_leave_source', $summary);
        self::assertStringContainsString('error_type=PDOException', $summary);
        self::assertMatchesRegularExpression('/php_line=\d+/', $summary);
        self::assertStringContainsString('sqlstate=23000', $summary);
        self::assertStringContainsString('driver_code=1062', $summary);
        self::assertStringNotContainsString('secret SQL', $summary);
        self::assertStringNotContainsString('/private/path', $summary);
        self::assertStringNotContainsString('password marker', $summary);
        self::assertStringNotContainsString('sensitive database detail', $summary);
    }

    public function testWrappedDatabaseFailureRetainsOnlySafeCodes(): void
    {
        $databaseException = new \PDOException('private query text');
        $databaseException->errorInfo = ['42S22', 1054, 'private table and column detail'];
        $exception = new \RuntimeException('wrapper at /private/path', 0, $databaseException);

        $summary = \Payroll56FixtureFailureSummary::fromThrowable($exception, 'validate_period');

        self::assertStringContainsString('phase=validate_period', $summary);
        self::assertStringContainsString('error_type=RuntimeException', $summary);
        self::assertStringContainsString('sqlstate=42S22', $summary);
        self::assertStringContainsString('driver_code=1054', $summary);
        self::assertStringNotContainsString('private query text', $summary);
        self::assertStringNotContainsString('/private/path', $summary);
        self::assertStringNotContainsString('private table and column detail', $summary);
    }
}

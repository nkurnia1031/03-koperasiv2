<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PHPUnit\Framework\TestCase;

final class Payroll56ReleaseGateFixtureTest extends TestCase
{
    public function testLightSmokeActivatesOnlyTheSyntheticGateAndLeavesPolicyFailClosed(): void
    {
        $fixture = file_get_contents(dirname(__DIR__, 4) . '/development/scripts/uat/PreparePayroll56LightSmokeFixture.php');
        self::assertIsString($fixture);

        self::assertStringContainsString('payroll56ActivateSyntheticReleaseGate', $fixture);
        self::assertStringContainsString('PayrollReleaseGateService::REQUIRED_EVIDENCE', $fixture);
        self::assertStringContainsString('The synthetic payroll policy did not start fail-closed.', $fixture);
        self::assertStringNotContainsString("\$policyConfig['finalization_enabled'] = true", $fixture);
        self::assertStringNotContainsString("\$policyConfig['production_enabled'] = true", $fixture);
        self::assertStringContainsString('ksort($snapshot, SORT_STRING)', $fixture);
        self::assertStringContainsString('ksort($acceptedSnapshot, SORT_STRING)', $fixture);
        self::assertStringContainsString('ksort($activatedSnapshot, SORT_STRING)', $fixture);
        self::assertStringContainsString('payroll56AssertSyntheticReleaseGateActive', $fixture);
        self::assertStringContainsString("'verify-release-gate'", $fixture);
        self::assertStringContainsString('verifyPayroll56ReleaseGate($connection, $periodId)', $fixture);
        self::assertStringContainsString('verifyPayroll56Fixture($connection, $fixture, $periodId, $employeeId)', $fixture);
        self::assertStringContainsString('payroll56AssertPolicyFailClosed($connection, (int) $period[\'policy_id\'])', $fixture);
        self::assertStringContainsString('The release gate UAT unexpectedly modified the synthetic payroll period.', $fixture);
    }
}

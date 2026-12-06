<?php

declare(strict_types=1);

namespace Tests\HRD\UAT;

use PHPUnit\Framework\TestCase;

final class Hris75UnifiedE2eFixtureContractTest extends TestCase
{
    public function testHris75ConfigAndFixtureEnforceDisposableActionsOnlyAndDisableMediaCapture(): void
    {
        $root = dirname(__DIR__, 4);
        $config = (string) file_get_contents($root . '/development/playwright.hris-e2e.config.js');
        $fixture = (string) file_get_contents($root . '/development/scripts/uat/PrepareHris75UnifiedE2eFixture.php');
        $spec = (string) file_get_contents($root . '/development/tests/uat/hris-75-unified-e2e.spec.js');

        self::assertStringContainsString("screenshot: 'off'", $config);
        self::assertStringContainsString("video: 'off'", $config);
        self::assertStringContainsString("trace: 'off'", $config);
        self::assertStringContainsString("getenv('GITHUB_ACTIONS') !== 'true'", $fixture);
        self::assertStringContainsString("getenv('HRIS_E2E_75') !== '1'", $fixture);
        self::assertStringContainsString('KJPPT_28B_DISPOSABLE_ONLY', $fixture);
        self::assertStringContainsString('hris75AssertPolicyFailClosed', $fixture);
        self::assertStringContainsString('HRD-Absensi-Management-Invalidate', $spec);
        self::assertStringContainsString('HRD-Leave-Type-Save', $spec);
        self::assertStringContainsString('HRD-BusinessTrip-Reimbursement-Pay', $spec);
        self::assertStringContainsString('HRD-Payroll-Work-Time-Correction-Create', $spec);
        self::assertStringContainsString('HRD-Payroll-Transfer-Export', $spec);
        self::assertStringContainsString('post_final_correction', $spec);
    }
}

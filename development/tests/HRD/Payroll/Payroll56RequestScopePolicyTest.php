<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 4) . '/development/scripts/uat/Payroll56RequestScopePolicy.php';

final class Payroll56RequestScopePolicyTest extends TestCase
{
    public function testAllowsTheAdvancedStatusesOnlyForPayroll56LightSmoke(): void
    {
        foreach (['review', 'approved', 'finalized'] as $status) {
            self::assertTrue(\Payroll56RequestScopePolicy::allowsPeriodStatus($status, '56', true), $status);
        }
    }

    public function testAllOtherUatScopesRemainPreApprovalOnly(): void
    {
        foreach (['draft', 'review'] as $status) {
            self::assertTrue(\Payroll56RequestScopePolicy::allowsPeriodStatus($status, '28B', false), $status);
            self::assertTrue(\Payroll56RequestScopePolicy::allowsPeriodStatus($status, '', false), $status);
        }

        foreach ([
            ['approved', '28B', false],
            ['approved', '28B', true],
            ['finalized', '28B', false],
            ['approved', '56', false],
            ['finalized', '56', false],
            ['paid', '28B', false],
            ['paid', '56', true],
        ] as [$status, $scope, $lightSmokeEnabled]) {
            self::assertFalse(
                \Payroll56RequestScopePolicy::allowsPeriodStatus($status, $scope, $lightSmokeEnabled),
                $status . ' (scope ' . $scope . ')'
            );
        }
    }
}

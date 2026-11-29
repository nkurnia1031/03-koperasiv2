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

    public function testAllOtherUatScopesRemainDraftOnly(): void
    {
        self::assertTrue(\Payroll56RequestScopePolicy::allowsPeriodStatus('draft', '28B', false));

        foreach ([['review', '28B', false], ['review', '28B', true], ['approved', '28B', false], ['finalized', '28B', false], ['review', '56', false], ['paid', '56', true]] as [$status, $scope, $lightSmokeEnabled]) {
            self::assertFalse(
                \Payroll56RequestScopePolicy::allowsPeriodStatus($status, $scope, $lightSmokeEnabled),
                $status . ' (scope ' . $scope . ')'
            );
        }
    }
}

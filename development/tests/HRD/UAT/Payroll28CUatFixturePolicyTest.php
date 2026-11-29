<?php

declare(strict_types=1);

namespace Tests\HRD\UAT;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/scripts/uat/Payroll28BProvisioningPolicy.php';
require_once dirname(__DIR__, 3) . '/scripts/uat/Payroll28CUatFixturePolicy.php';

final class Payroll28CUatFixturePolicyTest extends TestCase
{
    public function testOnlyTheVerifiedActionsSchemaCanBePrepared(): void
    {
        self::assertTrue(\Payroll28CUatFixturePolicy::allowed(
            'true',
            '1',
            'kjppt_28b_uat_ci_123456789_2',
            'kjppt_28b_uat_ci_123456789_2',
            'kjppt_28b_uat_ci_123456789_2',
            '127.0.0.1',
            3306,
            'development'
        ));

        self::assertFalse(\Payroll28CUatFixturePolicy::allowed(
            'false', '1', 'kjppt_28b_uat_ci_123456789_2', 'kjppt_28b_uat_ci_123456789_2',
            'kjppt_28b_uat_ci_123456789_2', '127.0.0.1', 3306, 'development'
        ));
        self::assertFalse(\Payroll28CUatFixturePolicy::allowed(
            'true', '0', 'kjppt_28b_uat_ci_123456789_2', 'kjppt_28b_uat_ci_123456789_2',
            'kjppt_28b_uat_ci_123456789_2', '127.0.0.1', 3306, 'development'
        ));
        self::assertFalse(\Payroll28CUatFixturePolicy::allowed(
            'true', '1', 'kjppt_28b_uat_ci_123456789_2', 'payroll_ci_source',
            'payroll_ci_source', '127.0.0.1', 3306, 'development'
        ));
        self::assertFalse(\Payroll28CUatFixturePolicy::allowed(
            'true', '1', 'kjppt_28b_uat_ci_123456789_2', 'kjppt_28b_uat_ci_123456789_2',
            'payroll_ci_source', '127.0.0.1', 3306, 'development'
        ));
        self::assertFalse(\Payroll28CUatFixturePolicy::allowed(
            'true', '1', 'production', 'production', 'production', 'db.example.invalid', 3306, 'production'
        ));
    }
}

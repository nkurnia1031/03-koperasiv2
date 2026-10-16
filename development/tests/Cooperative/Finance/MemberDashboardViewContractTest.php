<?php

declare(strict_types=1);

namespace Tests\Cooperative\Finance;

use PHPUnit\Framework\TestCase;

final class MemberDashboardViewContractTest extends TestCase
{
    public function testDashboardSelectionUsesDynamicAggregatePermissionInsteadOfLegacyLevel(): void
    {
        $controller = (string) file_get_contents(dirname(__DIR__, 4) . '/app/Anggota.php');

        self::assertStringContainsString('CooperativeDataPolicy::canViewAggregateDashboard', $controller);
        self::assertStringNotContainsString('$Session[\'admin\']->level == \'Anggota\'', $controller);
    }

    public function testDashboardUsesPreparedFinanceSummaryAndOffersMemberActions(): void
    {
        $view = (string) file_get_contents(dirname(__DIR__, 4) . '/views/Pages/Dashboard/Anggota.blade.php');

        self::assertStringContainsString('$data[\'finance\']', $view);
        self::assertStringContainsString('Simpanan menurut periode', $view);
        self::assertStringContainsString('SHU Anda', $view);
        self::assertStringContainsString('href="Simpanan"', $view);
        self::assertStringContainsString('href="Profil-Update"', $view);
        self::assertStringNotContainsString('SELECT ', strtoupper($view));
    }
}

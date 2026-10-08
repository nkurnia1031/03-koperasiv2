<?php

declare(strict_types=1);

namespace Tests\Cooperative\Data;

use app\Cooperative\Data\CooperativeDataPolicy;
use PHPUnit\Framework\TestCase;

final class CooperativeDataPolicyTest extends TestCase
{
    public function testOnlyCooperativeOperatorsCanViewAllProxyRecords(): void
    {
        self::assertTrue(CooperativeDataPolicy::canViewAllProxyRecords('Admin'));
        self::assertTrue(CooperativeDataPolicy::canViewAllProxyRecords('Bendahara I'));
        self::assertTrue(CooperativeDataPolicy::canViewAllProxyRecords('Manajemen'));
        self::assertFalse(CooperativeDataPolicy::canViewAllProxyRecords('Anggota'));
        self::assertFalse(CooperativeDataPolicy::canViewAllProxyRecords('Karyawan'));
    }

    public function testOnlyAdminCanDeleteAllProxyRecords(): void
    {
        self::assertTrue(CooperativeDataPolicy::canDeleteAllProxyRecords('Admin'));
        self::assertFalse(CooperativeDataPolicy::canDeleteAllProxyRecords('Ketua'));
        self::assertFalse(CooperativeDataPolicy::canDeleteAllProxyRecords('Manajemen'));
    }

    public function testOnlyAdminCanDeleteSimpananWithAudit(): void
    {
        self::assertTrue(CooperativeDataPolicy::canDeleteSimpanan('Admin'));
        self::assertFalse(CooperativeDataPolicy::canDeleteSimpanan('Bendahara I'));
        self::assertFalse(CooperativeDataPolicy::canDeleteSimpanan('Anggota'));
    }

    public function testFinancialDeletionResponseIsBusinessSafe(): void
    {
        $response = CooperativeDataPolicy::financialDeletionRejection();

        self::assertFalse($response['status']);
        self::assertNull($response['data']);
        self::assertContains('financial_data_is_non_deletable', $response['errors']);
        self::assertStringNotContainsString('SQLSTATE', $response['message']);
    }
}

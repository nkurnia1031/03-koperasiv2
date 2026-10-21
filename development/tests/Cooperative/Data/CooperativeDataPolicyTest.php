<?php

declare(strict_types=1);

namespace Tests\Cooperative\Data;

use app\Cooperative\Data\CooperativeDataPolicy;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;

final class CooperativeDataPolicyTest extends TestCase
{
    public function testMemberIdNormalizationAcceptsOnlyNonNegativeIntegerIds(): void
    {
        self::assertSame(0, CooperativeDataPolicy::memberId(0));
        self::assertSame(42, CooperativeDataPolicy::memberId('00042'));
        self::assertNull(CooperativeDataPolicy::memberId(-1));
        self::assertNull(CooperativeDataPolicy::memberId('-1'));
        self::assertNull(CooperativeDataPolicy::memberId('42x'));
        self::assertNull(CooperativeDataPolicy::memberId('999999999999999999999999999999'));
        self::assertNull(CooperativeDataPolicy::memberId(42.0));
    }

    public function testProxyWideVisibilityUsesDynamicPermission(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.proxy.view.all' => true]);

        self::assertTrue(CooperativeDataPolicy::canViewAllProxyRecords($gate, 42));
        self::assertSame('coop.proxy.view.all', $gate->lastPermission);
    }

    public function testSimpananDeletionUsesItsDedicatedDynamicPermission(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.savings.hard_delete' => true]);

        self::assertTrue(CooperativeDataPolicy::canDeleteSimpanan($gate, 42));
        self::assertSame('coop.savings.hard_delete', $gate->lastPermission);
    }

    public function testSimpananWideVisibilityUsesDynamicPermission(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.savings.view.all' => true]);

        self::assertTrue(CooperativeDataPolicy::canViewAllSimpanan($gate, 42));
        self::assertSame('coop.savings.view.all', $gate->lastPermission);
    }

    public function testMemberProfileWideVisibilityUsesDedicatedDynamicPermission(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.member.view.all' => true]);

        self::assertTrue(CooperativeDataPolicy::canViewAllMemberProfiles($gate, 42));
        self::assertSame('coop.member.view.all', $gate->lastPermission);
    }

    public function testAggregateDashboardUsesItsDedicatedDynamicPermission(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.dashboard.aggregate.view' => true]);

        self::assertTrue(CooperativeDataPolicy::canViewAggregateDashboard($gate, 42));
        self::assertSame('coop.dashboard.aggregate.view', $gate->lastPermission);
        self::assertFalse(CooperativeDataPolicy::canViewAggregateDashboard(new CooperativePolicyPermissionGate([]), 42));
    }

    public function testPrivilegedMemberProfileFieldsUseDedicatedDynamicPermission(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.member.profile.manage' => true]);

        self::assertTrue(CooperativeDataPolicy::canManagePrivilegedMemberProfileFields($gate, 42));
        self::assertSame('coop.member.profile.manage', $gate->lastPermission);
    }

    public function testOrdinaryMemberCanOnlyUpdateOwnOrdinaryProfileFields(): void
    {
        $gate = new CooperativePolicyPermissionGate([]);

        self::assertTrue(CooperativeDataPolicy::canWriteMemberProfile($gate, 42, 42, 'update', ['email', 'noTelepon'], true));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 42, 84, 'update', ['email']));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 42, 42, 'delete', []));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 42, 42, 'insert', ['nama']));
    }

    public function testOrdinaryMemberCanSaveOwnSignatureAlongWithOwnBankAccountFields(): void
    {
        $gate = new CooperativePolicyPermissionGate([]);

        self::assertTrue(CooperativeDataPolicy::canWriteMemberProfile(
            $gate,
            42,
            42,
            'update',
            ['tandaTangan', 'bank', 'noRekening', 'atasNama', 'cabang'],
            true
        ));
    }

    public function testOrdinaryMemberCanSaveAllCurrentSelfServiceProfileTabs(): void
    {
        $gate = new CooperativePolicyPermissionGate([]);
        $sharedBankFields = ['bank', 'noRekening', 'atasNama', 'cabang'];
        $tabFields = [
            'pribadi' => [
                'namaKartu', 'nama', 'nomorPekerja', 'directHire', 'unit', 'bagian', 'pengangkatanKaryawanTetap',
                'noTelepon', 'email', 'noKTP', 'npwp', 'alamat', 'kelurahan', 'kecamatan', 'kota', 'kodePos',
            ],
            'tambahan' => [
                'namaIbuKandung', 'namaAhliWaris', 'statusPerkawinan', 'statusTempatTinggal', 'jk', 'agama',
                'pendidikan', 'tempatLahir', 'tanggalLahir',
            ],
            'akun' => ['password', 'password2'],
            'tanda_tangan' => ['tandaTangan'],
        ];

        foreach ($tabFields as $tab => $fields) {
            self::assertTrue(
                CooperativeDataPolicy::canWriteMemberProfile(
                    $gate,
                    42,
                    42,
                    'update',
                    array_merge($fields, $sharedBankFields),
                    true
                ),
                'The member should be able to save their own ' . $tab . ' tab and the shared bank form.'
            );
        }
    }

    public function testOrdinaryMemberCannotSubmitPrivilegedOrUnlistedProfileFields(): void
    {
        $gate = new CooperativePolicyPermissionGate([]);

        foreach (['level', 'noAnggota', 'simpananPokok', 'saldoAwal', 'modalPenyertaan', 'status', 'idAnggota'] as $field) {
            self::assertFalse(
                CooperativeDataPolicy::canWriteMemberProfile($gate, 42, 42, 'update', [$field], true),
                $field . ' must not be writable through the self-service profile route.'
            );
        }
    }

    public function testProfileManagerAloneCannotCreateDeleteOrManageOtherProfiles(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.member.profile.manage' => true]);

        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'update', ['level']));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'delete', []));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, null, 'insert', ['nama']));
    }

    public function testMemberRecordManagerMayUpdateOthersButNeedsProfileGrantForPrivilegedFields(): void
    {
        $gate = new CooperativePolicyPermissionGate(['coop.member.records.manage' => true]);

        self::assertTrue(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'update', ['email']));
        self::assertTrue(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, null, 'insert', ['nama']));
        self::assertTrue(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'delete', []));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'update', ['level']));
    }

    public function testRecordAndProfileGrantsAllowPrivilegedFieldUpdateButNotPrimaryKeyMutation(): void
    {
        $gate = new CooperativePolicyPermissionGate([
            'coop.member.records.manage' => true,
            'coop.member.profile.manage' => true,
        ]);

        self::assertTrue(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'update', ['level', 'simpananPokok']));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'update', ['idAnggota']));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile($gate, 7, 42, 'update', ['created_at']));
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

final class CooperativePolicyPermissionGate implements PermissionGate
{
    public ?string $lastPermission = null;

    /** @param array<string, bool> $permissions */
    public function __construct(private readonly array $permissions)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        $this->lastPermission = $permission;
        return $this->permissions[$permission] ?? false;
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return false;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        $this->lastPermission = $permission;
    }
}

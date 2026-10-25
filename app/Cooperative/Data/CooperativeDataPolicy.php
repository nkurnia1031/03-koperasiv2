<?php

declare(strict_types=1);

namespace app\Cooperative\Data;

use app\HRD\Contracts\PermissionGate;

final class CooperativeDataPolicy
{
    /** @var list<string> */
    private const PRIVILEGED_PROFILE_FIELDS = [
        'noAnggota', 'level', 'simpananPokok', 'saldoAwal', 'modalPenyertaan',
    ];

    /** @var list<string> */
    private const SELF_SERVICE_PROFILE_FIELDS = [
        'namaKartu', 'nama', 'nomorPekerja', 'directHire', 'unit', 'bagian', 'pengangkatanKaryawanTetap',
        'noTelepon', 'email', 'noKTP', 'npwp', 'alamat', 'kelurahan', 'kecamatan', 'kota', 'kodePos',
        'namaIbuKandung', 'namaAhliWaris', 'statusPerkawinan', 'statusTempatTinggal', 'jk', 'agama',
        'pendidikan', 'tempatLahir', 'tanggalLahir', 'password', 'password2', 'tandaTangan', 'foto',
        'bank', 'noRekening', 'atasNama', 'cabang',
    ];

    public static function memberId(mixed $id): ?int
    {
        if (is_int($id) && $id >= 0) {
            return $id;
        }
        if (!is_string($id) || $id === '' || !ctype_digit($id)) {
            return null;
        }

        $normalized = ltrim($id, '0');
        $normalized = $normalized === '' ? '0' : $normalized;
        $parsed = filter_var($normalized, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        return is_int($parsed) ? $parsed : null;
    }

    public static function canViewAllProxyRecords(PermissionGate $permissionGate, int $actorId): bool
    {
        return $permissionGate->allows($actorId, 'coop.proxy.view.all');
    }

    public static function canDeleteSimpanan(PermissionGate $permissionGate, int $actorId): bool
    {
        return $permissionGate->allows($actorId, 'coop.savings.hard_delete');
    }

    public static function canViewAllSimpanan(PermissionGate $permissionGate, int $actorId): bool
    {
        return $permissionGate->allows($actorId, 'coop.savings.view.all');
    }

    public static function canViewAllMemberProfiles(PermissionGate $permissionGate, int $actorId): bool
    {
        return $permissionGate->allows($actorId, 'coop.member.view.all');
    }

    public static function canViewAggregateDashboard(PermissionGate $permissionGate, int $actorId): bool
    {
        return $permissionGate->allows($actorId, 'coop.dashboard.aggregate.view');
    }

    public static function canManagePrivilegedMemberProfileFields(PermissionGate $permissionGate, int $actorId): bool
    {
        return $permissionGate->allows($actorId, 'coop.member.profile.manage');
    }

    /** @return array{canCreateMemberRecords:bool,canManageMemberRecords:bool,canEditMemberProfiles:bool,canApproveMembers:bool,canExportMemberData:bool} */
    public static function memberPageActionAccess(PermissionGate $permissionGate, ?int $actorId): array
    {
        $allows = static fn (string $permission): bool => $actorId !== null
            && $permissionGate->allows($actorId, $permission);
        $canManageMemberRecords = $allows('coop.member.records.manage');

        return [
            'canCreateMemberRecords' => $canManageMemberRecords,
            'canManageMemberRecords' => $canManageMemberRecords,
            'canEditMemberProfiles' => $canManageMemberRecords
                && $allows('coop.member.profile.update')
                && $allows('coop.member.view.all'),
            'canApproveMembers' => $allows('coop.member.approve'),
            'canExportMemberData' => $allows('coop.member.export'),
        ];
    }

    public static function stripImmutableMemberFields(mixed &$input): void
    {
        foreach (['idAnggota', 'created_at', 'updated_at'] as $field) {
            if (is_object($input)) {
                unset($input->$field);
            } elseif (is_array($input)) {
                unset($input[$field]);
            }
        }
    }

    /**
     * Checks the write boundary used by the shared member CRUD handler.
     * Members without the profile-management grant may update only their own
     * ordinary profile fields; they cannot invoke create/delete or target a
     * different member by changing the submitted key.
     *
     * @param list<string> $submittedFields
     */
    public static function canWriteMemberProfile(
        PermissionGate $permissionGate,
        int $actorId,
        ?int $targetMemberId,
        string $action,
        array $submittedFields,
        bool $selfProfileRoute = false
    ): bool {
        if (in_array('idAnggota', $submittedFields, true)
            || in_array('created_at', $submittedFields, true)
            || in_array('updated_at', $submittedFields, true)
        ) {
            return false;
        }

        if ($selfProfileRoute) {
            if ($action !== 'update' || $targetMemberId === null || $targetMemberId !== $actorId) {
                return false;
            }

            foreach ($submittedFields as $field) {
                if (!in_array($field, self::SELF_SERVICE_PROFILE_FIELDS, true)) {
                    return false;
                }
            }

            return true;
        }

        if (!in_array($action, ['insert', 'update', 'delete'], true)
            || !$permissionGate->allows($actorId, 'coop.member.records.manage')
        ) {
            return false;
        }

        if (in_array($action, ['update', 'delete'], true) && $targetMemberId === null) {
            return false;
        }

        if ($action === 'update'
            && !self::canManagePrivilegedMemberProfileFields($permissionGate, $actorId)
            && array_intersect(self::PRIVILEGED_PROFILE_FIELDS, $submittedFields) !== []
        ) {
            return false;
        }

        return true;
    }

    /** @return array{status: false, message: string, data: null, errors: list<string>} */
    public static function simpananDeletionPermissionDenied(): array
    {
        return [
            'status' => false,
            'message' => 'Anda tidak memiliki izin untuk menghapus Simpanan. Penghapusan wajib melalui catatan audit.',
            'data' => null,
            'errors' => ['permission_denied'],
        ];
    }

    /** @return array{status: false, message: string, data: null, errors: list<string>} */
    public static function financialDeletionRejection(): array
    {
        return [
            'status' => false,
            'message' => 'Data Simpanan tidak dapat dihapus. Gunakan proses koreksi yang tercatat agar saldo dan riwayat keuangan tetap utuh.',
            'data' => null,
            'errors' => ['financial_data_is_non_deletable'],
        ];
    }
}

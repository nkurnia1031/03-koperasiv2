<?php

declare(strict_types=1);

namespace app\Cooperative\Data;

final class CooperativeDataPolicy
{
    /** @var list<string> */
    private const PROXY_OPERATOR_LEVELS = [
        'admin',
        'ketua',
        'wakil ketua',
        'sekretaris',
        'bendahara',
        'bendahara i',
        'bendahara ii',
        'pengawas',
        'manajemen',
        'management',
    ];

    public static function canViewAllProxyRecords(string $level): bool
    {
        return in_array(self::normalizeLevel($level), self::PROXY_OPERATOR_LEVELS, true);
    }

    public static function canDeleteAllProxyRecords(string $level): bool
    {
        return self::normalizeLevel($level) === 'admin';
    }

    public static function canDeleteSimpanan(string $level): bool
    {
        return self::normalizeLevel($level) === 'admin';
    }

    /** @return array{status: false, message: string, data: null, errors: list<string>} */
    public static function simpananDeletionPermissionDenied(): array
    {
        return [
            'status' => false,
            'message' => 'Hanya Admin yang dapat menghapus Simpanan. Penghapusan wajib melalui catatan audit.',
            'data' => null,
            'errors' => ['admin_required'],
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

    private static function normalizeLevel(string $level): string
    {
        return strtolower(trim($level));
    }
}

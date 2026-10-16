<?php

declare(strict_types=1);

namespace app;

use app\HRD\Contracts\PermissionGate;

final class DemoReadinessCatalog
{
    /** @return list<array<string, mixed>> */
    public static function forAudience(PermissionGate $permissionGate, int $actorId): array
    {
        if (!self::canView($permissionGate, $actorId)) {
            return [];
        }

        return [
            self::item(
                'Absensi',
                'partial',
                'Check-in/out webcam dan GPS tersedia.',
                'QR signed/expiry, koreksi dengan approval, monitor Admin, dan retention foto perlu UAT perangkat nyata.',
                'Uji kamera, GPS, dan QR pada perangkat production-like.',
                'Anda dapat mencoba absen masuk dan pulang menggunakan webcam serta lokasi perangkat.',
                'Beberapa kondisi khusus perangkat dan koreksi data masih disempurnakan.',
                'Coba alur ini pada perangkat yang akan digunakan karyawan.'
            ),
            self::item(
                'Cuti & Izin',
                'partial',
                'Saldo, pengajuan, lampiran, dan approval dasar tersedia.',
                'Kalender libur dan koreksi lintas periode belum menjadi gate production.',
                'Konfirmasi kalender dan kebijakan saldo saat UAT.',
                'Anda dapat melihat saldo dan mencoba membuat pengajuan cuti atau izin.',
                'Kalender dan beberapa aturan pengajuan masih disempurnakan.',
                'Buat satu pengajuan contoh, lalu lihat statusnya.'
            ),
            self::item(
                'Lembur',
                'partial',
                'Pengajuan dan bukti absensi dapat dicatat.',
                'Approval berjenjang dan integrasi payroll final perlu sign-off.',
                'Selesaikan approval sebelum memasukkan lembur ke payroll.',
                'Anda dapat mencoba mengajukan lembur dan melihat statusnya.',
                'Persetujuan berurutan dan pengaruhnya ke perhitungan gaji masih disempurnakan.',
                'Gunakan data contoh dan jangan menjadikannya dasar pembayaran.'
            ),
            self::item(
                'Perjalanan Dinas',
                'partial',
                'Pengajuan dan settlement manual tersedia.',
                'Integrasi booking, reimbursement otomatis, dan settlement production belum tersedia.',
                'Uji settlement dan bukti biaya dengan Bendahara.',
                'Anda dapat mencoba mengajukan perjalanan dan mengisi penyelesaian biaya.',
                'Penggantian biaya otomatis dan beberapa pemeriksaan masih disiapkan.',
                'Coba gunakan contoh perjalanan dengan bukti biaya.'
            ),
            self::item(
                'Payroll',
                'partial',
                'Draft payroll, policy bertanggal efektif, BPJS/PPh21 configurable tersedia.',
                'Finalisasi, slip gaji PDF, pinjaman/kasbon, transfer bank, dan rekonsiliasi PPh21 Desember belum menjadi gate.',
                'Jangan aktifkan payroll production sebelum policy disetujui.',
                'Anda dapat melihat contoh perhitungan gaji dan pengaturan potongan.',
                'Pengesahan gaji, slip, pinjaman, dan pembayaran belum siap digunakan secara resmi.',
                'Gunakan halaman ini hanya untuk memahami alurnya.'
            ),
            self::item(
                'Laporan',
                'partial',
                'Laporan absensi dan export Excel tersedia.',
                'Laporan PDF dan laporan domain tambahan belum lengkap.',
                'Validasi periode dan pembatasan data sensitif.',
                'Anda dapat melihat laporan absensi dan mencoba mengunduh Excel.',
                'Beberapa jenis laporan dan format PDF masih disiapkan.',
                'Pilih periode pendek agar hasil mudah diperiksa.'
            ),
            self::item(
                'UAT & Rollout',
                'not_ready',
                'Checklist dan browser evidence tersedia.',
                'UAT perangkat nyata, parallel payroll, backup restore drill, dan sign-off production belum lengkap.',
                'Jalankan drill backup/restore sebelum deployment.',
                'Alur demo dan daftar pemeriksaannya dapat dilihat.',
                'Pengujian perangkat nyata dan persiapan penggunaan resmi belum selesai.',
                'Gunakan data contoh sampai seluruh pemeriksaan dinyatakan selesai.'
            ),
        ];
    }

    /** @return array<string, mixed> */
    public static function summary(PermissionGate $permissionGate, int $actorId): array
    {
        $items = self::forAudience($permissionGate, $actorId);
        $partial = count(array_filter($items, static fn (array $item): bool => $item['status'] === 'partial'));
        $notReady = count(array_filter($items, static fn (array $item): bool => $item['status'] === 'not_ready'));

        return ['items' => $items, 'partial' => $partial, 'not_ready' => $notReady, 'total_gap' => $partial + $notReady];
    }

    private static function canView(PermissionGate $permissionGate, int $actorId): bool
    {
        return $permissionGate->allows($actorId, 'coop.demo.readiness.view')
            || $permissionGate->allows($actorId, 'hrd.demo.readiness.view');
    }

    /** @return array<string, mixed> */
    private static function item(
        string $module,
        string $status,
        string $ready,
        string $gap,
        string $recommendation,
        string $publicReady,
        string $publicGap,
        string $publicRecommendation
    ): array {
        return [
            'module' => $module,
            'status' => $status,
            'ready' => $ready,
            'gap' => $gap,
            'recommendation' => $recommendation,
            'public_ready' => $publicReady,
            'public_gap' => $publicGap,
            'public_recommendation' => $publicRecommendation,
            'route' => self::routeForModule($module),
            'updated_at' => '2026-08-13',
        ];
    }

    private static function routeForModule(string $module): string
    {
        return [
            'Absensi' => 'HRD-Absensi',
            'Cuti & Izin' => 'HRD-Leave',
            'Lembur' => 'HRD-Overtime',
            'Perjalanan Dinas' => 'HRD-BusinessTrip',
            'Payroll' => 'HRD-Payroll',
            'Laporan' => 'HRD-Reporting',
            'UAT & Rollout' => 'Migration-Web',
        ][$module] ?? 'HRD-Dashboard';
    }
}

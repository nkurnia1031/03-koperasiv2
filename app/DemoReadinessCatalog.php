<?php

declare(strict_types=1);

namespace app;

final class DemoReadinessCatalog
{
    /** @return list<array<string, mixed>> */
    public static function forAudience(string $level): array
    {
        if (!self::canView($level)) {
            return [];
        }

        return [
            self::item('Absensi', 'partial', 'Check-in/out webcam dan GPS tersedia.', 'QR signed/expiry, koreksi dengan approval, monitor Admin, dan retention foto perlu UAT perangkat nyata.', 'HRD-Absensi', 'Uji kamera, GPS, dan QR pada perangkat production-like.'),
            self::item('Cuti & Izin', 'partial', 'Saldo, pengajuan, lampiran, dan approval dasar tersedia.', 'Kalender libur dan koreksi lintas periode belum menjadi gate production.', 'HRD-Leave', 'Konfirmasi kalender dan kebijakan saldo saat UAT.'),
            self::item('Lembur', 'partial', 'Pengajuan dan bukti absensi dapat dicatat.', 'Approval berjenjang dan integrasi payroll final perlu sign-off.', 'HRD-Overtime', 'Selesaikan approval sebelum memasukkan lembur ke payroll.'),
            self::item('Perjalanan Dinas', 'partial', 'Pengajuan dan settlement manual tersedia.', 'Integrasi booking, reimbursement otomatis, dan settlement production belum tersedia.', 'HRD-BusinessTrip', 'Uji settlement dan bukti biaya dengan Bendahara.'),
            self::item('Payroll', 'partial', 'Draft payroll, policy bertanggal efektif, BPJS/PPh21 configurable tersedia.', 'Finalisasi, slip gaji PDF, pinjaman/kasbon, transfer bank, dan rekonsiliasi PPh21 Desember belum menjadi gate.', 'HRD-Payroll', 'Jangan aktifkan payroll production sebelum policy disetujui.'),
            self::item('Laporan', 'partial', 'Laporan absensi dan export Excel tersedia.', 'Laporan PDF dan laporan domain tambahan belum lengkap.', 'HRD-Reporting', 'Validasi periode dan pembatasan data sensitif.'),
            self::item('UAT & Rollout', 'not_ready', 'Checklist dan browser evidence tersedia.', 'UAT perangkat nyata, parallel payroll, backup restore drill, dan sign-off production belum lengkap.', 'Migration-Web', 'Jalankan drill backup/restore sebelum deployment.'),
        ];
    }

    /** @return array<string, mixed> */
    public static function summary(string $level): array
    {
        $items = self::forAudience($level);
        $partial = count(array_filter($items, static fn (array $item): bool => $item['status'] === 'partial'));
        $notReady = count(array_filter($items, static fn (array $item): bool => $item['status'] === 'not_ready'));

        return ['items' => $items, 'partial' => $partial, 'not_ready' => $notReady, 'total_gap' => $partial + $notReady];
    }

    private static function canView(string $level): bool
    {
        return in_array($level, ['Admin', 'Ketua', 'Bendahara I', 'Bendahara II', 'Manajemen', 'Manager', 'Auditor'], true);
    }

    /** @return array<string, mixed> */
    private static function item(string $module, string $status, string $ready, string $gap, string $route, string $recommendation): array
    {
        return [
            'module' => $module,
            'status' => $status,
            'ready' => $ready,
            'gap' => $gap,
            'route' => $route,
            'recommendation' => $recommendation,
            'updated_at' => '2026-08-13',
        ];
    }
}

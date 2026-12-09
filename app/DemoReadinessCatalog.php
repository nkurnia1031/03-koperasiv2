<?php

declare(strict_types=1);

namespace app;

use app\HRD\Contracts\PermissionGate;

/**
 * Revision-tracked readiness catalog rendered on Migration-Web.
 * Keep module statuses and updated_at synchronized whenever a revision
 * completes or changes production readiness.
 */
final class DemoReadinessCatalog
{
    private const LAST_REVISION_DATE = '2026-12-09';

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
                'Check-in/out webcam & GPS, auto-validasi log lengkap, dan invalidasi/restore Admin tersedia serta teruji E2E CI.',
                'UAT perangkat nyata untuk kamera, GPS, dan QR signed/expiry di jaringan lapangan masih perlu verifikasi.',
                'Uji kamera, GPS, dan QR pada perangkat production-like sebelum rollout penuh.',
                'Anda dapat mencatat absensi masuk/pulang dengan webcam dan lokasi serta memantau validitasnya.',
                'Verifikasi perangkat lapangan untuk kondisi kamera dan GPS tertentu masih perlu dijalankan.',
                'Lakukan uji coba pada perangkat karyawan yang akan dipakai sehari-hari.'
            ),
            self::item(
                'Cuti & Izin',
                'partial',
                'Saldo cuti, pengajuan cuti/izin sakit berbayar, lampiran, dan integrasi menit berbayar ke payroll sudah berjalan dan teruji E2E CI.',
                'Aturan koreksi saldo lintas tahun buku dan kebijakan khusus lokal perlu konfirmasi final HRD.',
                'Konfirmasi aturan saldo tahunan bersama HRD sebelum tutup buku.',
                'Anda dapat melihat saldo, mengajukan cuti atau izin sakit, dan memantau persetujuannya.',
                'Beberapa aturan khusus lintas tahun buku masih menunggu konfirmasi akhir HRD.',
                'Periksa kesesuaian saldo cuti sebelum menjalankan periode payroll baru.'
            ),
            self::item(
                'Lembur',
                'partial',
                'Pengajuan SPKL, rekap Excel (#25), dan alokasi lembur terlambat pada halaman Review Payroll sudah berjalan.',
                'Penerimaan UAT lintas peran untuk pengajuan lembur baru dari sumber absensi nyata (#24) masih perlu dilengkapi.',
                'Lengkapi UAT lintas peran pada sumber absensi nyata sebelum menandai modul selesai penuh.',
                'Anda dapat mengajukan lembur, melihat status persetujuan, dan mengunduh rekap Excel.',
                'Pengujian lintas peran pada data absensi lapangan masih dilengkapi.',
                'Pastikan lembur telah disetujui sebelum batas cutoff absensi payroll.'
            ),
            self::item(
                'Perjalanan Dinas',
                'partial',
                'Pengajuan SPPD, cetak surat tugas, reimbursement biaya dinas terpisah dari gaji (teruji E2E CI #74–#75), menu sidebar Pembayaran Reimbursement, serta panduan video HRIS V5 sudah tersedia.',
                'Integrasi pemesanan tiket/hotel otomatis belum masuk cakupan saat ini.',
                'Gunakan alur settlement dan bukti transaksi manual bersama Bendahara.',
                'Anda dapat mengajukan perjalanan dinas, mencetak SPPD, dan melaporkan klaim biaya terpisah dari gaji.',
                'Pemesanan transportasi atau akomodasi otomatis belum tersedia.',
                'Lampirkan bukti biaya riil saat melaporkan klaim perjalanan dinas.'
            ),
            self::item(
                'Payroll',
                'partial',
                'Siklus lengkap draft, komponen, kalender lokal, koreksi menit kerja, review/approval terikat revisi, slip final, pembayaran manual, dan UX stepper/help-tip (#88–#91) lulus CI E2E.',
                'Finalisasi produksi tetap fail-closed menunggu aktivasi Release Gate #54; rekonsiliasi pajak tahunan PPh21 Pasal 17 Desember belum tersedia (Desember sementara memakai tarif bulanan normal).',
                'Lengkapi bukti gate #54, terima gate, lalu aktifkan finalisasi produksi secara terpisah.',
                'Anda dapat menyusun draft payroll, meninjau perhitungan, dan mencatat pembayaran manual pada lingkungan uji.',
                'Aktivasi finalisasi produksi resmi dan rekonsiliasi pajak tahunan Desember masih menunggu persetujuan gate rilis.',
                'Periksa status Gate Produksi sebelum menggunakan finalisasi untuk penggajian resmi.'
            ),
            self::item(
                'Laporan',
                'partial',
                'Laporan absensi dan ekspor Excel rekap lembur serta daftar transfer payroll tersedia.',
                'Tambahan laporan PDF manajemen lintas modul masih menunggu keputusan produk.',
                'Validasi periode dan pembatasan data sensitif pada setiap ekspor laporan.',
                'Anda dapat melihat laporan absensi dan mengunduh data ekspor Excel yang tersedia.',
                'Beberapa format laporan PDF tambahan masih disiapkan.',
                'Pilih rentang periode yang tepat agar laporan mudah diperiksa.'
            ),
            self::item(
                'UAT & Rollout',
                'not_ready',
                'Checklist rilis produksi (#76), wizard bukti gate #54, dan suite E2E terpadu di GitHub Actions sudah tersedia.',
                'Backup/restore drill di server target, parallel run produksi, dan penandatanganan aktivasi gate #54 belum selesai.',
                'Jalankan drill backup/restore pada server target dan lengkapi seluruh bukti di halaman Gate Produksi.',
                'Anda dapat memeriksa daftar pemeriksaan kesiapan dan alur uji di halaman ini.',
                'Uji pemulihan backup di server tujuan dan aktivasi resmi produksi belum selesai.',
                'Selesaikan seluruh bukti kesiapan sebelum mengaktifkan finalisasi produksi.'
            ),
        ];
    }

    /** @return array<string, mixed> */
    public static function summary(PermissionGate $permissionGate, int $actorId): array
    {
        $items = self::forAudience($permissionGate, $actorId);
        $partial = count(array_filter($items, static fn (array $item): bool => $item['status'] === 'partial'));
        $notReady = count(array_filter($items, static fn (array $item): bool => $item['status'] === 'not_ready'));

        return [
            'items' => $items,
            'partial' => $partial,
            'not_ready' => $notReady,
            'total_gap' => $partial + $notReady,
            'updated_at' => $items === [] ? '' : self::LAST_REVISION_DATE,
        ];
    }

    /** @return array<string, mixed> */
    public static function emptySummary(): array
    {
        return ['items' => [], 'partial' => 0, 'not_ready' => 0, 'total_gap' => 0, 'updated_at' => ''];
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
            'updated_at' => self::LAST_REVISION_DATE,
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
            'UAT & Rollout' => 'HRD-Payroll-Release-Gate',
        ][$module] ?? 'HRD-Dashboard';
    }
}

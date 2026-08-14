<?php

declare(strict_types=1);

namespace app\HRD\Modules\Guide;

final class GuideCatalog
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return [
            self::guide('hrd-dashboard', 'HRIS', 'Mengenal halaman HRIS', 'Lihat menu utama dan cara berpindah ke fitur HRIS.', 'HRD-Dashboard', [
                self::step('Buka HRIS KJPPT', 'Setelah masuk, pilih menu HRIS KJPPT dari tombol workspace.', 'Halaman HRIS menampilkan menu sesuai akses akun Anda.'),
                self::step('Pilih modul kerja', 'Pilih kartu seperti Karyawan, Absensi, atau Cuti & Izin.', 'Halaman modul yang dipilih terbuka tanpa perlu login ulang.'),
            ]),
            self::guide('hrd-employee-create', 'Karyawan', 'Cara menambahkan karyawan', 'Buat akun karyawan baru atau tautkan akun yang sudah ada.', 'HRD-Karyawan', [
                self::step('Buka menu Karyawan', 'Pilih Karyawan pada menu HRIS.', 'Daftar karyawan tampil sesuai izin Anda.'),
                self::step('Pilih Tambah Karyawan', 'Gunakan tombol Tambah Karyawan, lalu pilih buat akun baru atau tautkan akun lama.', 'Form yang sesuai dengan pilihan Anda tampil.'),
                self::step('Lengkapi data wajib', 'Isi nama, nomor pekerja, email, password sementara, dan tanggal masuk.', 'Pesan kesalahan akan muncul dekat kolom yang perlu diperbaiki.'),
                self::step('Simpan data', 'Periksa kembali data, lalu pilih Simpan Karyawan.', 'Karyawan baru muncul pada daftar dan dapat diuji melalui Login as.'),
            ]),
            self::guide('hrd-login-as', 'Karyawan', 'Cara mencoba sebagai karyawan', 'Gunakan akun Admin untuk melihat tampilan karyawan pada demo.', 'HRD-Karyawan', [
                self::step('Cari karyawan aktif', 'Pada daftar Karyawan, cari baris karyawan yang ingin dicoba.', 'Tombol Login as tersedia pada karyawan aktif.'),
                self::step('Pilih Login as', 'Tekan Login as dan konfirmasi pesan uji coba.', 'Anda masuk sebagai karyawan tanpa mengubah password.'),
                self::step('Kembali ke Admin', 'Gunakan tombol Kembali ke Admin pada banner uji coba.', 'Sesi Admin dipulihkan.'),
            ]),
            self::guide('hrd-attendance', 'Absensi', 'Cara melakukan absensi', 'Catat waktu masuk dan pulang menggunakan webcam dan lokasi perangkat.', 'HRD-Absensi', [
                self::step('Buka halaman Absensi', 'Dari menu HRIS, pilih Absensi. Tunggu sampai waktu server dan jadwal kerja tampil.', 'Anda berada di halaman Absensi Saya dan dapat mengikuti pemeriksaan kamera serta lokasi.', [
                    'mobile' => 'assets/guides/hrd-attendance/01-buka-absensi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/01-buka-absensi.desktop.png',
                ], 'Judul halaman Absensi Saya pada tampilan mobile.'),
                self::step('Izinkan kamera', 'Jika browser menampilkan permintaan kamera, pilih Izinkan. Izin ini diperlukan untuk mengambil foto bukti absensi.', 'Kotak kamera mulai menampilkan pratinjau atau status kamera siap.', [
                    'mobile' => 'assets/guides/hrd-attendance/02-izin-kamera.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/02-izin-kamera.desktop.png',
                ], 'Contoh dialog izin kamera pada browser. Tampilan dapat sedikit berbeda.'),
                self::step('Izinkan lokasi', 'Jika browser menampilkan permintaan lokasi, pilih Izinkan. Pastikan layanan lokasi perangkat juga aktif.', 'Bagian Lokasi perangkat menampilkan lokasi yang berhasil diperoleh.', [
                    'mobile' => 'assets/guides/hrd-attendance/03-izin-lokasi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/03-izin-lokasi.desktop.png',
                ], 'Contoh dialog izin lokasi pada browser. Tampilan dapat sedikit berbeda.'),
                self::step('Periksa kamera dan lokasi', 'Pastikan area kamera terlihat dan bagian Lokasi perangkat tidak lagi meminta izin. Jika belum siap, pilih Coba Lagi.', 'Tombol Absen Masuk atau Absen Pulang dapat digunakan setelah pemeriksaan selesai.', [
                    'mobile' => 'assets/guides/hrd-attendance/01-izin-kamera-lokasi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/01-izin-kamera-lokasi.desktop.png',
                ], 'Kotak penanda menunjukkan area foto webcam bukti absensi.'),
                self::step('Ambil foto', 'Pastikan wajah terlihat jelas di kamera, lalu pilih Ambil Foto. Gambar kamera pada panduan hanya contoh tampilan; saat digunakan, kamera akan menampilkan wajah Anda.', 'Pratinjau foto muncul dan tombol absensi menjadi aktif.', [
                    'mobile' => 'assets/guides/hrd-attendance/05-ambil-foto.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/05-ambil-foto.desktop.png',
                ], 'Contoh kamera siap dan tombol Ambil Foto yang perlu dipilih.'),
                self::step('Pilih Absen Masuk atau Absen Pulang', 'Pilih Absen Masuk saat mulai bekerja. Pilih Absen Pulang saat selesai bekerja.', 'Sistem menyimpan jenis absensi bersama waktu server, foto, dan lokasi.', [
                    'mobile' => 'assets/guides/hrd-attendance/06-pilih-jenis-absensi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/06-pilih-jenis-absensi.desktop.png',
                ], 'Tombol Absen Masuk dan Absen Pulang pada halaman Absensi.'),
                self::step('Tunggu konfirmasi', 'Jangan menutup halaman sampai pesan berhasil atau gagal tampil. Jika gagal, baca pesan di dekat tombol lalu perbaiki penyebabnya.', 'Status hari ini dan waktu masuk/pulang berubah setelah penyimpanan berhasil.', [
                    'mobile' => 'assets/guides/hrd-attendance/07-tunggu-konfirmasi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/07-tunggu-konfirmasi.desktop.png',
                ], 'Petunjuk di bawah tombol yang menjelaskan kapan absensi dapat diproses.'),
                self::step('Lihat riwayat absensi', 'Gulir ke bagian Riwayat Absensi untuk memastikan catatan tersimpan.', 'Catatan absensi tampil dengan tanggal, waktu, jam efektif, keterlambatan, dan status.', [
                    'mobile' => 'assets/guides/hrd-attendance/08-riwayat-absensi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/08-riwayat-absensi.desktop.png',
                ], 'Tabel Riwayat Absensi yang berisi tanggal, waktu masuk, waktu pulang, dan status.'),
            ], [
                ['title' => 'Jika dialog izin tidak muncul', 'text' => 'Buka ikon pengaturan situs di sebelah alamat website, izinkan Kamera dan Lokasi, lalu muat ulang halaman.'],
                ['title' => 'Jika kamera atau lokasi tetap belum siap', 'text' => 'Pastikan browser memakai HTTPS atau localhost, izin perangkat aktif, dan tidak ada aplikasi lain yang sedang memakai kamera.'],
                ['title' => 'Jika tombol absensi masih nonaktif', 'text' => 'Periksa tiga hal: foto sudah diambil, lokasi sudah tersedia, dan Anda memilih tombol sesuai kondisi Masuk atau Pulang.'],
            ]),
            self::guide('hrd-leave', 'Pengajuan', 'Cara mengajukan cuti atau izin', 'Buat pengajuan dan pantau hasil persetujuannya.', 'HRD-Leave', [
                self::step('Periksa saldo', 'Buka Cuti & Izin dan periksa saldo yang tersedia.', 'Anda dapat memilih jenis pengajuan yang sesuai.'),
                self::step('Isi pengajuan', 'Masukkan tanggal, alasan, dan lampiran bila diperlukan.', 'Ringkasan pengajuan tampil sebelum dikirim.'),
                self::step('Kirim dan pantau', 'Kirim pengajuan, lalu lihat statusnya pada daftar pengajuan.', 'Status berubah setelah pemeriksaan atasan.'),
            ]),
            self::guide('coop-umrah-simulation', 'Koperasi', 'Cara melihat paket dan simulasi Umroh', 'Lihat detail paket, jadwal, dan perkiraan setoran.', 'TabunganUmroh', [
                self::step('Pilih paket', 'Pilih salah satu paket yang tersedia untuk melihat detailnya.', 'Harga, fasilitas, dan jadwal paket tampil.'),
                self::step('Pilih jadwal dan jumlah orang', 'Pilih jadwal keberangkatan, lalu masukkan jumlah jamaah.', 'Target biaya dihitung berdasarkan paket dan jumlah orang.'),
                self::step('Masukkan uang muka', 'Isi uang muka sesuai batas minimum yang ditampilkan.', 'Sisa biaya dan perkiraan setoran bulanan diperbarui.'),
            ]),
        ];
    }

    /** @return list<string> */
    public static function categories(): array
    {
        return array_values(array_unique(array_map(static fn (array $guide): string => (string) $guide['category'], self::all())));
    }

    /** @return array<string, mixed>|null */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $guide) {
            if ($guide['id'] === $id) {
                return $guide;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function search(string $query = '', string $category = ''): array
    {
        $query = strtolower(trim($query));
        return array_values(array_filter(self::all(), static function (array $guide) use ($query, $category): bool {
            if ($category !== '' && $guide['category'] !== $category) {
                return false;
            }
            if ($query === '') {
                return true;
            }
            return str_contains(strtolower($guide['title'] . ' ' . $guide['summary']), $query);
        }));
    }

    /** @return array<string, mixed> */
    private static function guide(string $id, string $category, string $title, string $summary, string $route, array $steps, array $tips = []): array
    {
        return compact('id', 'category', 'title', 'summary', 'route', 'steps', 'tips');
    }

    /** @return array<string, string> */
    private static function step(string $title, string $description, string $result, ?array $screenshots = null, string $alt = ''): array
    {
        return ['title' => $title, 'description' => $description, 'result' => $result, 'screenshots' => $screenshots, 'alt' => $alt];
    }
}

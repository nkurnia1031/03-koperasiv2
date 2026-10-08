# Audit Baseline UI KJPPT - Tahap 14A

Tanggal audit: 9 Agustus 2026  
Metode: Graphify, inspeksi Blade/CSS/JS, statistik statis, screenshot yang diberikan pengguna.  
Perubahan UI: tidak ada.

## Stack aktual

- PHP MVC kustom, BladeOne, Bootstrap 4/SB Admin 2.
- DataTables, Select2, Vue pada beberapa halaman lama, JavaScript langsung di Blade.
- Tidak ada `development/package.json` atau build pipeline frontend; aset dikomit sebagai file statis.
- Font global masih Nunito melalui Google Fonts.
- Layout bersama berada di `views/Layout/html.blade.php` dan `head.blade.php`.

## Temuan terukur

| Area | View | Inline style | Style block | Kartu | Tabel | Form | Encoding rusak |
|---|---:|---:|---:|---:|---:|---:|---:|
| Layout | 11 | 69 | 5 | 1 | 11 | 3 | 3 |
| HRIS | 14 | 0 | 4 | 68 | 12 | 11 | 10 |
| Anggota | 12 | 116 | 8 | 58 | 11 | 3 | 0 |
| Simpanan | 2 | 12 | 2 | 14 | 4 | 2 | 2 |
| Tabungan Umroh anggota | 1 | 2 | 1 | 2 | 2 | 0 | 1 |
| Surat Kuasa Online | 4 | 40 | 4 | 17 | 9 | 2 | 0 |

Angka adalah indikator kompleksitas, bukan target penghapusan massal. Inline style pada dokumen
cetak boleh dipertahankan bila diperlukan untuk hasil print.

## Masalah prioritas

### P0 - integritas dan shell

- `@yield('css')` dan viewport meta terduplikasi.
- CSS HRIS dan koperasi mobile berada dalam blok inline besar pada layout pusat.
- Layout memakai padding inline dan kombinasi gradient/shadow/radius yang tidak konsisten.
- Judul dan beberapa view memiliki mojibake seperti `â€”`, `Â·`, dan `Ã—`.
- Logout modal masih berbahasa Inggris dan mengarah ke `login.html`.
- Active state, drawer dan bottom navigation dibangun terpisah dengan aturan yang hampir sama.

### P1 - hierarchy dan state

- Dashboard/Reporting memakai banyak kartu putih dengan ukuran dan bobot yang sama.
- ESS, Identity dan MasterData menumpuk aksi/form/tabel tanpa hierarchy tugas yang kuat.
- Banyak view HRIS ditulis sangat padat satu baris sehingga sulit dipelihara dan diaudit.
- Loading, empty, error, validation, disabled, success dan permission state belum mempunyai
  pola visual bersama.
- Tabel mengandalkan horizontal scroll; prioritas informasi mobile belum eksplisit.

### P2 - area koperasi

- Anggota memiliki 116 inline style dan pola kartu lama yang berbeda dari HRIS.
- `Daftar.blade.php` dan `TabunganUmroh/Index.blade.php` sangat besar; redesign harus scoped,
  tidak boleh refactor Vue/JavaScript massal.
- Surat Kuasa memiliki kebutuhan print khusus; tampilan dokumen dan UI pengelolaan harus dipisah.

## Risiko fungsional yang harus dilindungi

- Pemisahan route HTML/JSON, CSRF, permission, dan session workspace.
- Kamera webcam, GPS wajib, geofence dan waktu server pada absensi.
- Login-as Admin, role nonanggota, penolakan akun anggota sebagai karyawan, dan switch workspace.
- Perhitungan simpanan/Umroh/payroll serta semua export.
- Arsip/restore paket dan jadwal; data keuangan tidak boleh terhapus.

## Batas audit visual

Kontrol browser otomatis tidak tersedia pada sesi `14A`; tidak ada screenshot baru atau perubahan
browser. Screenshot pengguna menunjukkan perbedaan sidebar dan kamera yang terlalu lebar, dan
dipakai sebagai bukti awal. Agent `14B` wajib menangkap baseline empat viewport sebelum mengubah
CSS; jika autentikasi fixture belum tersedia, gunakan login-as development yang sudah ada dan
jangan menanam kredensial dalam repository.

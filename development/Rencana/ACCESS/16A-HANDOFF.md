# Handoff 16A — Audit Katalog Permission

Status: **selesai secara audit, tanpa perubahan runtime**  
Tanggal audit: 2026-08-12

## Artefak

- `audit-route-catalog.php` — generator read-only dari `Link.php` dan manifest HRD.
- `ROUTE-PERMISSION-MATRIX.md` — matriks yang dapat dibaca manusia.
- `route-permission-matrix.php` — data mesin untuk tahap 16B–16E.

## Hasil terukur

- 255 route aktif: 181 legacy dan 74 HRD manifest.
- 178 legacy terklasifikasi sebagai `legacy`, 74 sebagai `migrated`, dan 3 sebagai `blocked`.
- 12 route legacy memiliki `akses` tidak tersedia/`null`; 10 diakui sebagai route publik, sedangkan `Master-Anggota-CRUD` dan `Layout` diblokir untuk migrasi permission.
- 1 route memakai `akses=[]`: `Laporan`, diblokir karena tidak memiliki role yang dapat lolos.
- Tidak ada nama route duplikat pada matriks.
- Hard delete paket/jadwal telah dipisah menjadi permission khusus:
  - `coop.umroh.package.hard_delete`
  - `coop.umroh.schedule.hard_delete`
- Route migration web memakai `coop.system.migration` dan tetap berisiko critical.

## Temuan penting untuk 16B

1. Registry legacy masih memakai array role di `Link.php`; permission pada matriks adalah kandidat migrasi, bukan gate yang sudah aktif.
2. Method legacy banyak yang diinferensikan dari nama route. Tahap 16B wajib membuat adapter yang mempertahankan perilaku dispatcher lama sambil menetapkan method, CSRF, HTTP status, dan permission secara terpusat.
3. Endpoint yang tidak muncul di sidebar tetap harus diamankan. Tidak terlihatnya menu bukan bukti endpoint aman.
4. Batas konflik kepentingan harus menjadi rule backend: akun anggota (`noAnggota IS NOT NULL`) tidak boleh dibuat/diaktifkan sebagai karyawan HRIS.
5. Route publik perlu rate limit dan validasi input; `SearchBank` hanya publik karena dipakai lookup pendaftaran, bukan karena terdaftar tanpa akses.

## Rekomendasi tahap berikutnya

Jalankan `development/Rencana/16B-FONDASI-RBAC-LINTAS-WORKSPACE.md`. Fokusnya membangun katalog permission dan adapter gate tanpa menghapus `Link.php`, kemudian baru 16C mengubah dispatcher serta navigasi.

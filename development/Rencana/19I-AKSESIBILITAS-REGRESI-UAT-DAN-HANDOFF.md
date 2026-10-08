# 19I — Aksesibilitas, Regresi, UAT, dan Handoff Koperasi

`status: selesai-dengan-batasan-uat — 2026-08-19`

`depends_on: [19H-OPERASIONAL-ADMIN-TABEL-FORM-DAN-EXPORT]`

## Hasil akhir

Seluruh perubahan tahap 19 terintegrasi, dapat digunakan pada desktop/mobile, tidak merusak
saldo/histori/permission, dan memiliki paket UAT serta rollback yang jelas.

## Graphify dan konteks

```powershell
graphify query "stage 19 cooperative routes permissions migrations views tests guides regression" --budget 4000
graphify path "Link.php" "AccessRouteGuard"
```

Baca seluruh handoff 19, bukan seluruh source. Deep review wajib untuk migration, auth,
permission, keuangan, dan file upload.

## Ownership

`owned_paths`:

- `development/tests/Cooperative/Regression/**` dan browser specs;
- integrasi terbatas source tahap 19 untuk defect yang ditemukan;
- `development/Rencana/COOPERATIVE/HANDOFF-19.md`;
- checklist UAT/rollback Koperasi;
- katalog Panduan dan screenshot yang berubah akibat redesign.

`forbidden_paths`: fitur baru, formula baru, data production, `.env`, dan refactor di luar defect.

## Matriks regresi

- Persona: Tamu, Anggota, Admin, Management, dan actor tanpa permission.
- Alur: daftar, login, beranda, profil, Simpanan/SHU, Umroh, Surat Kuasa, daftar Admin,
  create/edit/archive/restore, cetak, dan export.
- State: loading, empty, invalid, conflict, unauthorized, network failure, success, retry.
- Viewport: `1440x900`, `1024x768`, `390x844`, `360x800`.
- Data: member besar/kecil, nominal besar, teks panjang, file hilang, histori arsip.

## Gate data dan keamanan

- Backup local tervalidasi sebelum migration test.
- Migration `up/down/up`, backfill, dan reconciliation lulus.
- Saldo Simpanan/Umroh sebelum-sesudah identik kecuali fixture mutation yang memang diuji.
- CSRF, IDOR, permission, file MIME/path, duplicate submit, dan exception sanitization diuji.
- API tidak berubah menjadi HTML dan halaman tidak berubah menjadi JSON.

## Gate visual dan panduan

- Gunakan `agent-browser`; Playwright hanya pelengkap regresi.
- Tidak ada overflow, konten tertutup nav, focus trap, kontras gagal, error console, atau 404.
- Uji keyboard, reduced motion, alt text, heading hierarchy, label, live feedback, dan print.
- Defect yang wajib ditutup: pada mobile, toast hasil aksi Simpanan tertutup/terpotong oleh
  Bottom Navigation. Verifikasi toast sukses, error, dan permission tampil di atas navigation,
  tetap terbaca, tidak keluar viewport, dan tidak menutupi kontrol utama.
- Uji posisi toast pada `390x844` dan `360x800` setelah aksi yang aman/disposable. Gunakan area
  aman di atas Bottom Navigation, termasuk saat halaman sedang discroll dan keyboard mobile aktif.
- Bila layout/selector alur panduan berubah, capture ulang screenshot desktop/mobile dan anotasi
  menggunakan standar tahap 18; jangan mempertahankan panduan yang menunjuk kontrol lama.

### Defect visual tercatat 2026-08-19

Pada halaman Simpanan mobile, pesan `1 data Simpanan berhasil dihapus dan dicatat pada log.`
berada terlalu rendah sehingga tertutup Bottom Navigation. Ini bukan sekadar masalah screenshot;
pesan hasil aksi harus dipindahkan atau diberi offset yang konsisten pada shell toast agar pengguna
tetap mengetahui hasil tindakannya. Jangan menyelesaikannya dengan menyembunyikan toast atau
memperpendek pesan audit.

### Implementasi tahap 19I

- `assets/mine/Toast.min.css` sekarang memberi Toast mobile posisi di atas Bottom Navigation,
  memperhitungkan `safe-area-inset-bottom`, menjaga lebar tetap terbaca, dan menaikkan layering
  di atas navigation.
- Reduced motion mematikan transisi Toast tanpa mengubah pesan, tombol Close, atau alur aksi.
- Kontrak PHPUnit baru memeriksa offset, layering, safe area, lebar mobile, dan hubungan dengan
  z-index Bottom Navigation.
- AGY tidak digunakan: `agy: not used — temporary direct-execution policy`.

### Batasan browser yang dicatat

Scope `kjppt-preprod-19i-regression` wajib dijalankan dengan `agent-browser`. Pada sesi ini state
Admin tersimpan sudah kedaluwarsa dan login ulang lokal tertahan pada alur login demo, sehingga
verifikasi visual interaktif terhadap halaman Simpanan belum dapat diklaim lulus. Kontrak source
dan test terfokus lulus; UAT browser success/error/permission pada `390x844` dan `360x800` tetap
menjadi pekerjaan operator setelah session valid atau database disposable tersedia.

## Acceptance criteria

- PHPUnit penuh, browser scope tahap 19, lint, dan `git diff --check` lulus.
- Tidak ada defect kritis/tinggi terbuka.
- Handoff menjelaskan perubahan schema, rekonsiliasi, rollback, route, permission, dan gap tersisa.
- Status production tetap NO-GO sampai operator/client menandatangani UAT dan backup/restore
  production diverifikasi; kelulusan local tidak sama dengan persetujuan deployment.

## Handoff final

Tulis `development/Rencana/COOPERATIVE/HANDOFF-19.md`, update status orkestrasi, jalankan
`graphify update .`, lalu rekomendasikan UAT terbatas kepada pengguna sebelum rollout umum.

# 19I — Aksesibilitas, Regresi, UAT, dan Handoff Koperasi

`status: direncanakan`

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

- `tests/Cooperative/Regression/**` dan browser specs;
- integrasi terbatas source tahap 19 untuk defect yang ditemukan;
- `Rencana/COOPERATIVE/HANDOFF-19.md`;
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
- Bila layout/selector alur panduan berubah, capture ulang screenshot desktop/mobile dan anotasi
  menggunakan standar tahap 18; jangan mempertahankan panduan yang menunjuk kontrol lama.

## Acceptance criteria

- PHPUnit penuh, browser scope tahap 19, lint, dan `git diff --check` lulus.
- Tidak ada defect kritis/tinggi terbuka.
- Handoff menjelaskan perubahan schema, rekonsiliasi, rollback, route, permission, dan gap tersisa.
- Status production tetap NO-GO sampai operator/client menandatangani UAT dan backup/restore
  production diverifikasi; kelulusan local tidak sama dengan persetujuan deployment.

## Handoff final

Tulis `Rencana/COOPERATIVE/HANDOFF-19.md`, update status orkestrasi, jalankan
`graphify update .`, lalu rekomendasikan UAT terbatas kepada pengguna sebelum rollout umum.

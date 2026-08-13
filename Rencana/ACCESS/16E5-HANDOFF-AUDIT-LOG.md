# Handoff 16E Fase 5 — Audit/Log

## Status

Scope audit/log selesai secara kode dan diverifikasi pada database lokal/development. Fase 5
belum selesai penuh karena scope upload belum dikerjakan. Eksekusi berhenti di sini.

## Perubahan

- `app/Access/AccessConfig.php` menambahkan group `audit` untuk route `Log*`.
- Sidebar Admin dan tautan ringkasan Beranda mengikuti gate `Log` ketika group aktif.
- Route matrix diperbaiki agar `Log` HTML dan turunannya memakai permission audit yang konsisten:
  - `Log`, `Log-Api`: `coop.audit.view`;
  - `Log-CRUD`: `coop.audit.manage`;
  - `Log-Cetak`, `Log-XLSX`: `coop.audit.export`.
- Histori `log` dan `access_audit_logs` tidak dihapus, dipindahkan, atau diubah oleh rollout.
- Tidak ada migration/schema baru.

## Feature flag dan rollback

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=profile,session,members,governance,people,savings,shu,umroh,correspondence,proxy,meetings,audit
```

Untuk uji scope terisolasi gunakan `ACCESS_DYNAMIC_GROUPS=audit`. Rollback runtime cukup
mengosongkan `ACCESS_DYNAMIC_GROUPS`; assignment database tidak dihapus.

Backup sebelum scope:

- Path: `D:\Laragon\backups\panel.koperasi-ppt.com\16E5-before-audit-log-20260812-180841.sql`
- Ukuran: 12,023,462 bytes.
- SHA-256: `9D2F6F2338911EC1F7A2B76C9BD4BAB4A12CA332F1FB1302FD8FD0111D4BA5F8`.

## Verifikasi

- `php -l` PHP yang berubah lulus.
- Contract test rollout audit memeriksa isolasi group dan permission route.
- Browser scope wajib memakai `agent-browser` dengan session Admin tersimpan.
- Uji halaman Log, API Log, serta endpoint cetak/XLSX; jangan mencampur scope upload.
- Jalankan PHPUnit penuh dan `graphify update .` setelah perubahan.

## Rekomendasi berikutnya

Lanjutkan scope upload sebagai satu scope terpisah. Setelah upload selesai, lakukan evaluasi
regresi keamanan 16F.

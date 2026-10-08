# Handoff 16E Fase 5 — Surat

## Status

Scope Surat selesai secara kode dan diverifikasi pada database lokal/development. Fase 5 belum
selesai penuh; rapat, audit/log, dan upload belum dikerjakan. Berhenti di sini sebelum scope
berikutnya.

## Perubahan

- `app/Access/AccessConfig.php` menambahkan group `correspondence` dan `proxy`.
- `app/SuratKuasaOnlineController.php` membersihkan properti `password` dari setiap row API;
  bug ini ditemukan saat browser smoke dan ditutup sebelum handoff.
- Sidebar Admin dan Anggota mengikuti permission view untuk Agenda Surat dan Surat Kuasa.
- `db/migrations/20260812015000_access_correspondence_permission_scopes.php` menyinkronkan
  permission berdasarkan route matrix dan membatasi anggota:
  - agenda surat: view saja;
  - Surat Kuasa: view/manage;
  - export dan `SuratKuasaOnline-HapusAll`: tidak diberikan.
- `development/tests/Access/AccessRolloutConfigTest.php` menambahkan contract test group dan metadata route.

## Feature flag

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=profile,session,members,governance,people,savings,shu,umroh,correspondence,proxy
```

Untuk menguji hanya scope ini, gunakan `correspondence,proxy` bersama group yang sudah stabil.
Kosongkan flag untuk rollback runtime ke adapter legacy. Jangan aktifkan global switch di production.

## Backup dan rollback lokal

- Backup sebelum migration dibuat di luar repository:
  `D:\Laragon\backups\panel.koperasi-ppt.com\16E5-before-surat-20260812-170432.sql`.
- Ukuran backup: 12,020,134 bytes.
- SHA-256: `264E23DFBC38EFE5BF1EEE1BF127A198ED4F1BBC13316E332B17734F923A5827`.
- Migration sudah diuji `up`, `down`, `up` pada local/development.
- Jika perubahan runtime bermasalah, kosongkan `ACCESS_DYNAMIC_GROUPS` terlebih dahulu. Jika
  schema/mapping perlu dipulihkan, jalankan rollback migration atau restore backup setelah
  memastikan database target benar.

## Verifikasi

- `php -l` file PHP berubah: lulus.
- PHPUnit terfokus: 9 tests, 56 assertions, lulus.
- Browser API Surat Kuasa: status berhasil dan hash password tidak ditemukan pada payload.
- Browser halaman Surat Masuk/Keluar/Kuasa: HTML dan menu tetap tampil; inisiasi download XLSX
  berhasil (navigation abort normal karena response adalah file download).
- Contract test fase 5: jalankan `vendor/bin/phpunit development/tests/Access/AccessRolloutConfigTest.php`.
- Migration local/development: `phinx migrate -e development`, dan rollback/up pada database
  lokal sebelum mengaktifkan flag.
- Browser scope wajib memakai `agent-browser` dengan session Admin tersimpan; uji halaman/API/
  export Surat secara terpisah dari scope berikutnya.
- Setelah perubahan: `graphify update .`.

## Rekomendasi berikutnya

Lanjutkan scope `NotulenRapat*` sebagai domain rapat. Jangan menggabungkan audit/log atau upload
dalam scope yang sama.

# Orkestrasi Role dan Permission Dinamis

`depends_on: [14F-REDESIGN-KOPERASI-ANGGOTA]`

## Tujuan

Mengganti daftar role berulang pada `Link.php` dengan RBAC berbasis database untuk workspace
Koperasi dan HRIS. Admin mengelola role, permission, serta penugasan akun melalui satu menu
**Role & Akses**. Registry route/controller tetap berada di kode; database tidak boleh menentukan
class, method, URL, atau response type.

## Temuan awal

- `Link.php` memiliki sekitar 2.446 baris dan 184 deklarasi `akses`.
- Role legacy diulang pada banyak route sehingga rawan tidak sinkron.
- Route publik, authenticated, dan mutasi belum memakai kontrak metadata yang seragam.
- Ada route mutasi legacy seperti `Master-Anggota-CRUD` dengan `akses => null`; audit 16A wajib
  memperlakukannya sebagai risiko, bukan sebagai route publik.
- HRIS sudah memiliki `hr_roles`, `hr_permissions`, `hr_role_permissions`, `hr_account_roles`,
  manifest permission, `RbacPermissionGate`, dan navigasi berbasis permission.
- Tidak ada hubungan Graphify langsung antara `Link.php` dan `RbacPermissionGate`; runtime
  koperasi dan HRIS masih memakai dua jalur otorisasi.

## Keputusan arsitektur

- Terapkan satu access kernel netral di `app/Access/**` untuk kedua workspace.
- Pertahankan tabel RBAC yang sudah ada pada versi pertama dan perluas metadata permission agar
  mendukung `cooperative|hrd`. Nama tabel `hr_*` diperlakukan sebagai legacy storage detail;
  jangan melakukan rename berisiko hanya untuk estetika.
- Pertahankan `RbacPermissionGate` sebagai adapter kompatibilitas menuju access kernel baru.
- Role adalah data dinamis; permission code adalah kontrak kode yang stabil.
- Route menyebut satu permission code, bukan array role. Beberapa route boleh memakai permission
  yang sama bila capability bisnisnya sama.
- Public route wajib eksplisit `auth: public`. Route tanpa metadata tidak dianggap publik dan
  ditolak secara aman setelah tahap migrasi selesai.
- Navigasi desktop/mobile memakai permission yang sama dengan route tujuan; menyembunyikan menu
  tidak menggantikan pemeriksaan backend.
- Akun anggota koperasi (`noAnggota IS NOT NULL`) tidak boleh menjadi `hr_employee`. Akun
  management nonanggota dapat diberi role Koperasi administratif dan/atau HRIS sesuai kebutuhan.

## Urutan eksekusi

```text
16A Audit route/permission
  -> 16B Fondasi RBAC lintas workspace
  -> 16C Runtime route dan navigasi
  -> 16D UI Role & Akses (Graphify + TasteSkill)
  -> 16E Migrasi bertahap Koperasi/HRIS
  -> 16F Regresi keamanan dan handoff
  -> 16G Migrasi Link.php ke route catalog tunggal
  -> 16H Sentralisasi authorization dan route di /router
  -> 14G Redesign Koperasi Admin
  -> 14H Regresi visual
  -> 99 UAT/Rollout
```

Status 12 Agustus 2026: `16A`, `16B`, dan `16C` selesai pada scope masing-masing. `16B`/`16C`
belum mengaktifkan migrasi massal dispatcher/sidebar; compatibility flag tetap dipakai sampai
16E selesai. Tahap berikutnya adalah `16D-UI-ROLE-DAN-PERMISSION.md`.

Setiap agent menjalankan satu file tahap lalu berhenti. Jangan melakukan big-bang rewrite
`Link.php`; migrasikan domain per domain dengan compatibility adapter dan feature flag.

Implementasi aktual 12 Agustus 2026: `16D` selesai. Menu Role & Akses, API, migration permission,
CRUD role custom, assignment, archive/restore, audit, dan browser test desktop/tablet/mobile telah
tersedia. Tahap berikutnya adalah `16E-MIGRASI-KOPERASI-DAN-HRIS.md`; tetap jangan mengaktifkan
feature flag migrasi massal sebelum 16E dan 16F selesai.

Implementasi aktual lanjutan 12 Agustus 2026: `16E` baru selesai pada fase 1
(`auth/public/profile/session`). Migration role mapping koperasi dan feature flag per group sudah
tersedia, tetapi route anggota dan domain koperasi lain belum dimigrasikan. Handoff rinci ada di
`development/Rencana/ACCESS/16E-HANDOFF.md`; tahap berikutnya tetap fase 2 dari `16E`, bukan `16F`.

Implementasi aktual terbaru 12 Agustus 2026: fase 2 `16E` selesai untuk route Anggota, Pengurus,
Pengawas, dan Pegawai. Group rollout `members`, `governance`, dan `people` dapat diaktifkan
independen. Simpanan, SHU, Umroh, surat, rapat, audit/log, upload, dan domain lain tetap legacy;
lanjutkan fase 3 `16E` sebelum `16F`.

Implementasi aktual terbaru 12 Agustus 2026: fase 4 `16E` selesai untuk Simpanan, SHU, export,
dan domain Umroh. Group `savings`, `shu`, dan `umroh` terpisah, termasuk filter menu Koperasi.
Permission self-service Umroh anggota tidak dicampur dengan permission admin. Surat, rapat,
audit/log, upload, dan domain lain masih legacy; lanjutkan fase 5 `16E` sebelum `16F`.

Implementasi aktual terbaru 12 Agustus 2026: fase 5 `16E` dimulai pada scope Surat. Group
`correspondence` dan `proxy` memiliki permission terpisah, sidebar mengikuti gate yang sama, dan
mapping anggota tidak mencakup export/hapus semua Surat Kuasa. Verifikasi menggunakan database
lokal/development dengan backup sebelum migration; database `testing` bukan gate untuk lanjutan.
Scope berikutnya tetap rapat, lalu audit/log dan upload.

Scope rapat fase 5 kemudian selesai pada 12 Agustus 2026. Group `meetings` memfilter tiga menu
Notulen dan seluruh route terkait memakai permission governance yang sudah tersedia; tidak ada
perubahan schema. Database lokal/development tetap menjadi sumber verifikasi, dengan backup
sebelum perubahan dan rollback runtime melalui pengosongan flag.

Scope audit/log fase 5 kemudian selesai pada 12 Agustus 2026. Group `audit` memfilter menu Log dan
route turunannya memakai `coop.audit.view`, `coop.audit.manage`, dan `coop.audit.export`. Tidak ada
perubahan schema atau penghapusan histori. Scope upload fase 5 kemudian selesai pada 12 Agustus
2026. Group `upload` memfilter halaman `Upload-data` dan mutasi `Proses-Upload`; metadata halaman
dikoreksi menjadi `GET/html`, form diberi CSRF, dan file dibatasi ke `.xlsx` maksimum 10 MB. Scope
berikutnya adalah evaluasi kesiapan 16F.

Implementasi aktual terbaru 12 Agustus 2026: `16F` selesai. Regression test memvalidasi kecocokan
runtime registry dengan catalog, isolasi rollout group, response/method contract, CSRF status,
workspace permission boundary, dan proteksi super admin terakhir. Browser smoke memakai
`agent-browser` pada empat viewport dan Playwright 9/9 lulus. Handoff lengkap berada di
`development/Rencana/ACCESS/HANDOFF-16F.md`; audit arsitektur lanjutan menunjukkan `Link.php` masih menjadi
adapter route legacy dan belum seluruhnya dilepas sebagai sumber fallback otorisasi. Tahap
berikutnya adalah `16G-MIGRASI-LINK-KE-ROUTE-CATALOG.md`; jangan menganggap migrasi akses selesai
sebelum tahap ini dan parity regression-nya lulus.

Implementasi aktual 19 Agustus 2026: fondasi `16G` selesai pada local/development. Matrix catalog
kini memiliki `rollout_group`, `AccessConfig` membacanya dari catalog, dan 19 group mencakup 172
route aktif Koperasi. `Link.php` tetap menjadi adapter/fallback karena feature flag default masih
legacy. Handoff berada di `development/Rencana/ACCESS/HANDOFF-16G.md`; pengaktifan group berikutnya tetap
memerlukan browser scope dan rollback terpisah.

Keputusan terbaru 16 Oktober 2026: tahap `16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md` menjadi
kelanjutan aktif setelah fondasi G1-G3. Spec ini menggantikan rekomendasi sisa G4-G5 untuk
mempertahankan adapter `Link.php`: target akhir sekarang menghapus `Link.php` dan menjadikan root
`/router` satu-satunya registry route serta authorization untuk koperasi, HRD, dan route publik.
Grant role tetap dinamis melalui UI/database. Jangan melanjutkan rollout group G4-G5 secara terpisah;
issue graph sudah disetujui dan diterbitkan sebagai #26 dengan child #27–#32 yang berjalan serial.
Fondasi #27 sudah terverifikasi lokal; titik berikutnya adalah #28 setelah #27 ditutup.

## File tahap

| Tahap | Hasil |
|---|---|
| `16A-AUDIT-KATALOG-PERMISSION.md` | Inventaris route, role legacy, permission catalog, dan risiko akses. |
| `16B-FONDASI-RBAC-LINTAS-WORKSPACE.md` | Schema metadata, service/policy, audit, seed, dan adapter kompatibilitas. |
| `16C-RUNTIME-ROUTE-DAN-NAVIGASI.md` | Dispatcher dan menu memakai permission secara konsisten. |
| `16D-UI-ROLE-DAN-PERMISSION.md` | Satu menu Admin untuk role, permission, dan assignment. |
| `16E-MIGRASI-KOPERASI-DAN-HRIS.md` | Konversi daftar role hardcode secara bertahap. |
| `16F-REGRESI-KEAMANAN-DAN-HANDOFF.md` | Matriks keamanan, browser test, rollback, dan handoff. |
| `16G-MIGRASI-LINK-KE-ROUTE-CATALOG.md` | Mengakhiri ketergantungan otorisasi pada format legacy `Link.php`. |
| `16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md` | Menghapus dispatcher/gate legacy dan menempatkan registry route serta authorization seluruh aplikasi di `/router`. |

## Kontrak umum agent

1. Jalankan Graphify sebelum membaca source.
2. Pertahankan PHP MVC kustom, BladeOne, Bootstrap 4, controller pusat, pemisahan route HTML/API,
   dan pola manifest yang sudah ada.
3. Jangan membuat route builder, DI container, policy DSL, atau framework baru.
4. Semua mutasi memakai CSRF, permission `access.role.manage` atau
   `access.assignment.manage`, transaksi, dan audit.
5. Tolak self-escalation, penghapusan super admin terakhir, role expired, dan permission lintas
   workspace yang melanggar membership boundary.
6. Jangan tampilkan exception SQL atau struktur internal permission kepada pengguna biasa.
7. Jalankan test tahap, `php -l`, migration `up/down/up` bila ada, dan `graphify update .`.

## Handoff

```markdown
## Handoff 16X
- Scope dan status:
- File diubah:
- Migration/seed:
- Permission baru/diubah:
- Route/menu yang dimigrasikan:
- Compatibility flag:
- Test dan hasil:
- Risiko tersisa:
- Rekomendasi tahap berikutnya:
```

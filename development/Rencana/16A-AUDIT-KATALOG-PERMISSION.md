# 16A — Audit dan Katalog Permission

`depends_on: [16-README-ORKESTRASI-AKSES-DINAMIS]`

## Hasil akhir

Tersedia matriks kanonis route → method → response → workspace → capability → risiko tanpa
mengubah perilaku runtime. Matriks menjadi input tunggal untuk migrasi 16B–16E.

## Graphify dan konteks

```powershell
graphify query "Link.php route access role controller API CRUD navigation HRIS manifest permission" --budget 5000
graphify path "RouteRegistry" "RbacPermissionGate"
graphify explain "NavigationRegistry"
```

Baca maksimal 12 file: `Link.php`, dispatcher `index.php`, kernel HRIS, manifest modul, sidebar
Koperasi/HRIS, migration RBAC, dan test authorization. Jangan membaca controller bisnis kecuali
untuk memastikan HTTP method/response sebuah route yang ambigu.

## Ownership

`owned_paths`: `development/Rencana/ACCESS/**`, test/script audit read-only bila diperlukan.

`forbidden_paths`: `Link.php`, `index.php`, controller, view, migration, dan data production.

## Katalog

Buat `development/Rencana/ACCESS/ROUTE-PERMISSION-MATRIX.md` dan data mesin yang kecil
`app/Access/route-permission-matrix.php` bila dibutuhkan tahap berikutnya. Setiap route wajib
memiliki:

- route dan alias;
- controller/handler;
- HTTP method yang diizinkan;
- response `html|json|redirect|download`;
- workspace `public|cooperative|hrd`;
- permission code atau `auth: public`;
- capability `view|create|update|archive|restore|delete|approve|export|sensitive`;
- tingkat risiko `low|medium|high|critical`;
- menu yang mengarah kepadanya;
- status `legacy|migrated|blocked`.

Gunakan pola code `coop.<domain>.<action>` dan `hrd.<domain>.<action>`. Hindari permission per URL
bila beberapa URL mewakili capability bisnis yang sama. Pisahkan `view`, `manage`, `approve`,
`export`, data sensitif, dan destructive action jika dampaknya berbeda.

## Audit keamanan

- Semua `akses => null` diperiksa satu per satu; hanya login/OTP/reset/public download yang memang
  publik boleh tetap public.
- Route mutasi tanpa method/CSRF/permission masuk daftar critical.
- Route HTML dan `-Api` harus konsisten tetapi tetap dapat memakai permission berbeda bila API
  memuat data lebih sensitif.
- Aksi hard delete, payroll final, impersonation, migration web, role management, export data
  sensitif, dan audit log wajib permission khusus.
- Catat menu yang tersembunyi tetapi endpoint masih dapat dipanggil langsung.

## Acceptance criteria

- Seluruh route aktif terklasifikasi; tidak ada `unknown` tanpa catatan keputusan.
- Seluruh menu memiliki target route HTML yang valid dan permission yang sama atau lebih ketat.
- Matriks membedakan akses anggota, pengurus koperasi, management koperasi, dan karyawan HRIS.
- Membership boundary eksplisit: anggota tidak dapat menjadi karyawan HRIS.
- Tidak ada perubahan runtime pada tahap ini.

## Verifikasi

Jalankan parser syntax untuk matriks PHP, pemeriksaan route duplikat, `git diff --check`, lalu
`graphify update .`. Berhenti dan rekomendasikan `16B`.

## Status aktual

Tahap ini telah dijalankan pada 2026-08-12. Artefak audit berada di
`development/Rencana/ACCESS/16A-HANDOFF.md`, `development/Rencana/ACCESS/ROUTE-PERMISSION-MATRIX.md`, dan
`app/Access/route-permission-matrix.php`. Tidak ada perubahan pada `Link.php`, `index.php`,
controller, view, migration, atau data aplikasi. Hasil audit mencatat 255 route aktif (181 legacy,
74 HRD), 3 route blocked, dan 10 route publik yang diakui. Tahap berikutnya adalah `16B`.

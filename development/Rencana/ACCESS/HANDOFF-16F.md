# Handoff 16F — Regresi Keamanan dan Akses Dinamis

## Status

16F selesai pada database lokal/development dan berhenti sebelum tahap `14G`. RBAC lintas workspace,
route catalog, feature flag, menu, response contract, dan browser smoke telah diverifikasi.

## Koreksi keamanan yang dilakukan

- `RoleService` menolak permission workspace Koperasi pada role HRIS, dan sebaliknya. Permission
  `global` tetap boleh dipakai oleh role workspace mana pun.
- `AccountRoleService` sekarang melindungi assignment `super_admin` terakhir. Pencabutan hanya
  boleh dilakukan jika masih ada minimal satu assignment `super_admin` aktif lainnya.
- Route catalog memperbaiki `Simpanan-MassAdd` menjadi `POST/json`; sebelumnya terdeteksi sebagai
  `POST/html`, yang berisiko mengembalikan response tidak sesuai.
- Kontrak Upload tetap `GET/html` untuk `Upload-data` dan `POST/redirect` untuk `Proses-Upload`.

## File diubah

- `app/Access/RoleService.php`
- `app/Access/AccessPolicy.php`
- `app/Access/AccountRoleService.php`
- `development/scripts/access/audit-route-catalog.php`
- `app/Access/route-permission-matrix.php`
- `development/Rencana/ACCESS/ROUTE-PERMISSION-MATRIX.md`
- `development/tests/Access/AccessFoundationTest.php`
- `development/tests/Access/AccessSecurityRegressionTest.php`
- `development/tests/browser/access-security-regression.spec.js`
- `development/package.json`
- `development/Rencana/16-README-ORKESTRASI-AKSES-DINAMIS.md`

## Role matrix lokal

Role aktif yang terdeteksi: `super_admin`, role Koperasi administratif/anggota, `employee`,
`manager`, `bendahara`, `payroll_admin`, dan `auditor`. Assignment aktif terbaca pada 363 akun.
Permission aktif: 58 Koperasi, 49 HRIS, dan 5 global. Nilai ini adalah observasi development,
bukan seed baru.

Boundary penting:

- Akun dengan `noAnggota` tidak boleh diberi role workspace HRIS/global yang bersifat karyawan.
- Akun management nonanggota dapat memakai role administratif Koperasi tanpa dianggap anggota.
- Role archived/expired tidak lolos `AccessPermissionGate`.
- Self-escalation ke role/permission akses ditolak.
- `super_admin` terakhir tidak dapat dicabut.

## Verifikasi

- Route catalog: 264 route, tanpa nama duplikat; semua route runtime cocok dengan catalog.
- Contract test metadata: method `GET|POST|PUT|PATCH|DELETE`, response `html|json|download|redirect`,
  permission, dan workspace valid.
- PHPUnit terfokus Access: lulus.
- PHPUnit penuh: lulus **131 test**, **2.824 assertion**, **6 skipped**. Test 16F menambah
  coverage static catalog, status 401/403/405/419, isolation group, boundary workspace, dan
  super admin terakhir.
- Browser Playwright: `npm --prefix development run browser:access-security` lulus **9/9** pada desktop, tablet, dan
  mobile.
- `agent-browser` session `kjppt-admin`: pemeriksaan visual pada `1440x900`, `1024x768`, `390x844`,
  dan `360x800`; overflow `0`, heading Role & Akses tampil, tab Koperasi/HRIS dapat berpindah,
  API mengembalikan JSON, dan Upload tetap HTML.
- POST Upload tanpa CSRF menghasilkan HTTP `419`; route POST dengan method GET menghasilkan `405`.
- `git diff --check` selesai tanpa error whitespace; peringatan yang muncul hanya normalisasi
  line ending CRLF pada worktree Windows. Lint PHP file terkait selesai tanpa error.
- `graphify update .` selesai setelah perubahan.

## Warning non-blocking

Console browser masih memunculkan warning dependency legacy Moment/Vue development build dan warning
Vue `onAfterLeave`. Tidak ada `console.error`, page error, warning PHP, exception SQL, atau response
JSON pada halaman HTML. Cleanup dependency legacy dijadwalkan pada redesign/regresi visual, bukan
diubah dalam 16F.

## Backup dan rollback

Backup lokal sebelum koreksi 16F:

- `D:\Laragon\backups\panel.koperasi-ppt.com\16F-before-regression-20260812-185914.sql`
- SHA-256: `3ACC09529A875265B1AD1B7F0D476630D9C4A9B3A7D7E2163DD908D786709275`

Rollback runtime:

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=
```

Jangan menjalankan `ACCESS_DYNAMIC_AUTHORIZATION=true` di production. Tidak ada migration baru pada
16F; seluruh migration development terdeteksi `up`. Karena database lokal berisi data uji aktif,
down/up migration tidak dijalankan destruktif pada database tersebut. Jika diperlukan untuk audit,
restore backup ke database disposable lalu jalankan `up/down/up` di sana.

## Rekomendasi berikutnya

Lanjutkan `14G-REDESIGN-KOPERASI-ADMIN.md`, satu scope UI pada satu waktu, lalu `14H` regresi visual.
Pertahankan `agent-browser` dan session tersimpan; jangan menghapus compatibility adapter atau
mengaktifkan global dynamic authorization sebelum UAT final.

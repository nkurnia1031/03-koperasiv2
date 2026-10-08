# 16G - Migrasi Link.php ke Route Catalog Tunggal

`depends_on: [16F-REGRESI-KEAMANAN-DAN-HANDOFF]`

## Tujuan

Menjadikan route catalog sebagai sumber tunggal untuk metadata akses route Koperasi dan HRIS,
tanpa memutus URL lama, controller lama, endpoint HTML/API, atau navigasi yang sudah berjalan.

`Link.php` tidak langsung dihapus. Pada akhir tahap ini, ia hanya boleh menjadi adapter
kompatibilitas untuk pemetaan `route -> class/method` dan alias URL. Array role `akses` tidak lagi
menjadi sumber keputusan otorisasi untuk route yang sudah dimigrasikan.

## Status implementasi aktual - 19 Agustus 2026

Fondasi G1-G3 selesai pada local/development:

- `rollout_group` sekarang menjadi metadata route pada matrix catalog.
- `AccessConfig` membaca daftar rollout dari `AccessRouteCatalog`; daftar di class hanya menjadi
  fallback saat artifact catalog belum tersedia.
- 19 rollout group mencakup 172 route aktif Koperasi. Route HRD, publik, dan blocked tidak masuk
  rollout Koperasi.
- `Link.php` tidak diubah massal. Scope rollout pertama `profile` diaktifkan pada `.env`
  local/development saja; production tetap tidak berubah.
- Full PHPUnit lulus: 188 test, 4.551 assertion, 6 skip existing. Focused Access lulus: 33 test,
  2.575 assertion, 1 skip existing.
- Browser session `kjppt-16g-profile-rollout` lulus untuk Profil dan Beranda pada 1440x900 serta
  Profil 390x844; response tetap `text/html`, menu tampil, dan `scrollWidth` sama dengan viewport.
- Browser smoke scope `kjppt-16g-route-catalog` lulus untuk Profil HTML, Simpanan API JSON,
  Dashboard HRIS HTML, viewport 1440x900 dan Profil 390x844 tanpa horizontal overflow.

G4-G5 tetap menjadi pekerjaan rollout bertahap: setelah `profile`, aktifkan `session` sebagai scope
berikutnya hanya setelah browser scope dan rollback diverifikasi. `Link.php` masih boleh menjadi
fallback sampai UAT final.

## Mengapa tahap ini diperlukan

Saat ini terdapat dua lapisan yang berbeda:

- `Link.php` masih mendeklarasikan route lama, `class`, `@`, dan array `akses`.
- `AccessRouteCatalog`, `AccessRouteGuard`, dan RBAC database sudah menyediakan permission dinamis.
- `HrdBootstrap` menambahkan manifest HRIS ke route lama, bukan menggantikan seluruhnya.
- Feature flag hanya mengaktifkan group yang sudah dimigrasikan.

Karena itu, perubahan role dari menu belum otomatis berlaku pada seluruh route lama. Matrix akses
harus menjadi alat ukur migrasi, bukan sekadar dokumentasi.

## Hasil akhir dan acceptance criteria

- Setiap route aktif memiliki metadata `workspace`, `methods`, `response`, `permission`,
  `capability`, `risk`, dan `status` pada catalog.
- Menu, direct URL, API, download, dan mutasi memakai permission route yang sama.
- Perubahan role/permission dari menu berlaku tanpa mengedit `Link.php` atau melakukan deployment
  ulang untuk semua route yang berstatus `migrated`.
- Route publik ditandai eksplisit `auth: public`; route tanpa metadata tidak pernah dianggap publik.
- Array `akses` tidak lagi dipakai untuk keputusan route yang telah diaktifkan.
- `Link.php` tetap dapat melayani alias URL dan controller lama selama masa transisi.
- Tidak ada perubahan URL, formula bisnis, payload, status transaksi, atau schema transaksi.
- Setelah semua domain lolos, matrix menunjukkan `legacy = 0` untuk route aktif; alias kompatibilitas
  boleh tetap tercatat sebagai alias, bukan sebagai sumber permission.
- Regresi login, workspace, anggota, simpanan, Umroh, export, HRIS, kamera, GPS, dan halaman
  panduan tetap lulus.

## Prerequisite dan konteks

Sebelum membaca source, jalankan Graphify:

```powershell
graphify query "migrate Link.php legacy akses to AccessRouteCatalog dynamic permission dispatcher navigation" --budget 3500
graphify path "Link.php" "AccessRouteGuard"
graphify path "AccessRouteCatalog" "NavigationProvider"
```

Baca maksimal 8-12 file yang dikembalikan Graphify, terutama:

- `Link.php`;
- `index.php`;
- `app/Access/AccessConfig.php`;
- `app/Access/AccessPermissionGate.php`;
- `app/Access/Http/AccessRouteGuard.php`;
- `app/Access/Kernel/AccessRouteCatalog.php`;
- `app/Access/Kernel/NavigationProvider.php`;
- `app/HRD/Kernel/HrdBootstrap.php`;
- `app/HRD/Kernel/RouteRegistry.php`;
- `app/Access/route-permission-matrix.php`;
- test kontrak akses dan handoff 16A-16F yang relevan.

Jangan membaca seluruh controller bisnis. Gunakan Graphify path/query untuk memilih dependency
yang benar-benar diperlukan.

## Kontrak arsitektur

### Route catalog

Catalog menjadi sumber metadata route dan menggunakan bentuk stabil berikut:

```php
[
    'route' => 'Simpanan-MassAdd',
    'aliases' => [],
    'controller' => 'app\\SimpananController',
    'handler' => 'MassAdd',
    'methods' => ['POST'],
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.manage',
    'capability' => 'manage',
    'risk' => 'high',
    'status' => 'migrated',
]
```

`controller` dan `handler` tetap berasal dari source code. Admin hanya mengubah assignment role
ke permission, bukan class, method, URL, response, atau source file.

### Link.php adapter

Selama transisi, route lama boleh tetap berbentuk:

```php
'Simpanan' => [
    'class' => 'app\\SimpananController',
    '@' => 'Index',
    'akses' => [...],
]
```

Namun dispatcher wajib mengambil `methods`, `response`, `workspace`, dan `permission` dari
catalog untuk route berstatus `migrated`. Nilai `akses` hanya fallback rollback dan tidak boleh
menimpa keputusan permission dinamis.

### Navigasi

Navigation provider dan sidebar desktop/mobile harus membaca route yang sama dengan dispatcher.
Menyembunyikan menu bukan pengganti pemeriksaan backend; direct URL tetap harus melewati guard.

### Feature flag

Migrasi diaktifkan per domain melalui `ACCESS_DYNAMIC_GROUPS`. Flag global adalah emergency switch
untuk local/development saja dan tidak boleh menjadi cara deploy production. Setiap group memiliki
parity test, browser scope, dan rollback flag sendiri.

## Pembagian langkah implementasi

### G1 - Baseline dan parity

- Hitung seluruh route, `akses`, route publik, mutasi, alias, response, dan permission.
- Bandingkan `Link.php`, manifest, dan route matrix.
- Tandai route yang metadata-nya belum pasti sebagai `blocked`, bukan menebak permission.
- Buat test yang gagal jika route duplicate, metadata hilang, atau response HTML/API tertukar.

### G2 - Catalog sebagai authority

- Pisahkan metadata route dari daftar role legacy.
- Pastikan catalog dapat memuat route legacy dan manifest HRIS dengan bentuk yang sama.
- Tambahkan `source` dan `status` agar route yang belum migrasi terlihat jelas.
- Jangan membuat schema baru bila tabel permission yang ada sudah mencukupi.

### G3 - Dispatcher dan navigation parity

- Ubah guard agar route `migrated` selalu memakai catalog dan permission database.
- Pastikan route legacy tetap memakai adapter tanpa perubahan perilaku.
- Satukan keputusan menu, direct URL, method, CSRF, dan response type.
- Pastikan kegagalan menghasilkan 401/403/405/419/422 yang tepat, bukan HTTP 200.

### G4 - Migrasi domain tersisa

Migrasikan satu domain per commit dan satu browser scope per domain:

1. route publik/auth/profile/session;
2. anggota, pengurus, pengawas, pegawai;
3. simpanan, SHU, export;
4. Umroh;
5. surat, rapat, audit/log, upload;
6. route kritis seperti migration, role management, dan impersonation.

Setelah satu domain lulus, aktifkan group-nya dan catat handoff. Jangan mengaktifkan semua group
sekaligus sebelum parity dan rollback terbukti.

### G5 - Pengurangan legacy

- Hapus ketergantungan `akses` hanya pada domain yang sudah lulus.
- Pertahankan alias URL dan adapter class/method jika masih diperlukan bookmark lama.
- Jangan menghapus adapter global sebelum seluruh regresi dan UAT selesai.
- Jika ada route yang tidak dapat dimigrasikan, dokumentasikan alasan dan jadikan exception
  eksplisit dengan owner serta batas waktu review.

## Ownership

`owned_paths`:

- `Link.php`;
- `index.php` hanya bagian route resolution/guard;
- `app/Access/**`;
- `app/HRD/Kernel/**` hanya registry/adapter route;
- `development/Rencana/ACCESS/**`;
- test route, permission, navigation, dan regression akses;
- handoff tahap 16G.

`forbidden_paths`:

- controller/service/model bisnis, kecuali perubahan kecil yang diperlukan untuk metadata route;
- formula payroll, saldo, mutasi, approval, kamera, GPS, dan workflow;
- migration transaksi yang tidak diperlukan oleh catalog;
- `.env` production, `vendor/`, upload, backup, dan database production;
- Jangan menyalin flag `ACCESS_DYNAMIC_GROUPS=profile` dari local ke production sebelum scope ini
  mendapat persetujuan rollout dan UAT.
- redesign UI di luar koreksi menu/permission state;
- perubahan credential, bypass OTP, atau bypass permission.

## Kegagalan dan keamanan

- Route tanpa permission atau metadata tidak boleh fallback menjadi publik.
- Permission yang tidak dikenal harus menghentikan aktivasi group dan dicatat sebagai error validasi.
- Perubahan assignment role tetap memakai CSRF, transaksi, audit actor/waktu/perubahan, dan guard
  self-escalation.
- Jangan tampilkan SQL, path server, daftar role internal, atau stack trace kepada pengguna.
- Jika migrasi satu domain gagal, matikan flag domain tersebut dan kembalikan keputusan ke adapter
  legacy tanpa menghapus assignment database.
- Jika parity test berbeda, jangan menyamakan hasil dengan menurunkan keamanan; kembalikan ke
  `blocked` dan minta keputusan pemilik bisnis.

## Verifikasi

```powershell
php -l Link.php
php -l index.php
php -l app/Access/AccessConfig.php
php -l app/Access/Http/AccessRouteGuard.php
php -l app/Access/Kernel/AccessRouteCatalog.php
php -l app/Access/Kernel/NavigationProvider.php
vendor/bin/phpunit development/tests/Access development/tests/HRD/Runtime development/tests/HRD/Integration
vendor/bin/phpunit tests
git diff --check
graphify update .
```

Browser wajib memakai `agent-browser` dengan session terpisah per scope, pada viewport
`1440x900`, `1024x768`, `390x844`, dan `360x800`. Uji minimal:

- menu terlihat hanya jika permission tersedia;
- direct URL ditolak ketika permission dicabut;
- HTML tetap HTML, API tetap JSON, export tetap file;
- method salah, CSRF hilang, dan route unclassified menghasilkan status yang benar;
- legacy flag rollback tidak menghilangkan route koperasi;
- workspace Koperasi/HRIS tidak saling membocorkan permission.

## Handoff

```markdown
## Handoff 16G
- Scope domain yang dimigrasikan:
- Status matrix sebelum/sesudah:
- Route legacy yang tersisa dan alasannya:
- Permission/role yang dipakai:
- Feature flag dan prosedur rollback:
- File yang diubah:
- Test/lint/browser evidence:
- Risiko atau exception yang perlu keputusan manusia:
- Rekomendasi tahap berikutnya:
```

Tahap ini selesai hanya jika keputusan akses tidak lagi bergantung pada array `akses` untuk route
yang berstatus `migrated`. Setelah itu lanjutkan ke redesign atau UAT hanya berdasarkan hasil
matrix dan regression gate, bukan berdasarkan jumlah file yang berubah.

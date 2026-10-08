# 16C — Runtime Route dan Navigasi Berbasis Permission

`depends_on: [16B-FONDASI-RBAC-LINTAS-WORKSPACE]`

`status: selesai pada 12 Agustus 2026; feature flag dinamis tetap off sampai migrasi domain 16E`

## Hasil akhir

Dispatcher koperasi dan HRIS memakai access kernel yang sama. `Link.php` tetap memetakan route ke
controller/handler, tetapi route yang sudah dimigrasikan memakai permission code pendek, bukan
daftar role berulang. Navigasi berasal dari metadata route/menu dan permission actor.

## Graphify dan konteks

```powershell
graphify query "index dispatcher Link akses route metadata HrdRuntime RouteRegistry NavigationRegistry sidebar" --budget 5000
graphify path "Link.php" "index.php"
```

Baca matriks 16A, access kernel 16B, `Link.php`, dispatcher, route/navigation registry, manifest,
dan layout page context. Maksimal 12 file.

## Ownership

`owned_paths`: `app/Access/Http/**`, `app/Access/Kernel/**`, test runtime/access, serta perubahan
terbatas pada `Link.php`, `index.php`, page context, dan registry yang diperlukan.

`forbidden_paths`: controller bisnis, formula, view fitur, schema di luar migration 16B, serta
rewrite seluruh `Link.php`.

## Kontrak route

Route terproteksi memakai metadata:

```php
'Master-Anggota' => [
    'class' => app\Anggota::class,
    '@' => 'Index',
    'methods' => ['GET'],
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.member.view',
],
```

Route publik wajib memakai `auth => 'public'`. Jangan menyimpan controller, handler, method,
response, atau URL di database. Permission resolver hanya menjawab allow/deny.

## Runtime

- Buat satu dispatcher adapter yang menormalisasi session actor, method, expected response,
  CSRF, workspace, dan permission sebelum controller dipanggil.
- HTML gagal mengarah ke halaman error/flash yang ramah; API gagal memakai JSON envelope dan
  status 401/403/405/419/422 yang nyata.
- Route tanpa metadata ketika dynamic mode aktif ditolak dan dicatat sebagai konfigurasi belum
  dimigrasikan; jangan dianggap public.
- Compatibility mode dapat membaca `akses` lama hanya untuk route berstatus `legacy` pada matriks.
- Feature flag dapat diaktifkan per domain agar rollback tidak mematikan seluruh aplikasi.
- Cache permission boleh per-request/session dengan version key; perubahan role wajib
  menginvalidasi cache dan berlaku paling lambat request berikutnya.

## Navigasi

- Menu desktop/mobile Koperasi dan HRIS memakai satu `NavigationProvider`.
- Item menu terikat ke route HTML dan permission yang sama.
- Active state, order, icon, workspace, dan label berasal dari manifest/menu metadata, bukan tabel
  role-permission.
- Endpoint tetap memeriksa permission walau menu tidak terlihat.

## Acceptance criteria

- Route migrated tidak memiliki array role dan hanya memakai permission code.
- Route public eksplisit; mutasi tidak pernah public karena metadata kosong.
- HTML tetap HTML, API tetap JSON, download tetap stream/file.
- Perubahan permission langsung memengaruhi route dan menu tanpa edit `Link.php`.
- Legacy route tetap bekerja selama flag domain belum diaktifkan.
- Tidak ada array-to-string, JSON pada halaman index, redirect logout tanpa pesan, atau exception SQL.

## Verifikasi

Uji dispatcher untuk guest/allow/deny/method/CSRF/response mismatch, test navigasi desktop/mobile,
regresi login Koperasi/HRIS, `php -l`, seluruh PHPUnit terkait, lalu `graphify update .`. Berhenti
dan rekomendasikan `16D`.

## Implementasi aktual

- `app/Access/Kernel/AccessRouteCatalog` membaca matriks 16A sebagai metadata runtime tanpa
  menyimpan controller, handler, URL, atau response type di database.
- `app/Access/Http/AccessRouteGuard` menangani guest, status blocked/unclassified, method,
  permission, CSRF, dan envelope error JSON/HTML.
- `index.php` memiliki compatibility hook yang menjalankan guard untuk route legacy ketika
  `ACCESS_DYNAMIC_AUTHORIZATION=true`; mode default tetap mempertahankan akses legacy.
- `NavigationProvider` menjadi provider bersama untuk manifest HRIS dan filter legacy; HRIS
  `NavigationRegistry` sekarang mendelegasikan ke provider tersebut.
- Route public eksplisit dari matrix tetap dapat diakses, sedangkan route blocked/unclassified
  ditolak ketika mode dinamis aktif.

## Hasil verifikasi aktual

- Test Access route guard, registry/navigation, dan HrdRuntime: 21 test, 58 assertion lulus.
- PHP lint file runtime/guard/index dan `git diff --check` lulus.
- Smoke browser HRIS Admin desktop: 1/1 lulus setelah migration 16B aktif di database dev.
- Tidak ada perubahan pada controller bisnis atau rewrite massal `Link.php`.

## Batasan dan handoff

Sidebar koperasi legacy belum dimigrasikan massal; 16D menyiapkan UI role/permission dan 16E
memindahkan route/menu domain per domain. Jangan menyalakan flag global pada production sebelum
16E dan 16F selesai.

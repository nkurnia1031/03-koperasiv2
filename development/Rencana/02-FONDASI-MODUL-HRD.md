# Fondasi Modular Monolith HRD

`depends_on: []`

## Hasil akhir

Tersedia kernel HRD yang dapat menemukan manifest modul secara deterministik, memvalidasi route/menu/permission, menyediakan response/CSRF/authorization helper, dan dapat dipasang oleh agent integrasi tanpa modul fitur mengubah file pusat.

## Status aktual

Kernel awal telah dibuat. Koreksi `04A` kemudian menambahkan kontrak `response`, `HrdController`, `HrdRuntime`, normalisasi request, page context, status HTTP nyata, dan integration test render. Implementasi pusat ini sudah aktif; agent modul tidak boleh membuat dispatcher kedua atau mengembalikan JSON dari route halaman.

## Graphify dan konteks

Jalankan:

```powershell
graphify query "routing Link.php index.php session authorization sidebar Controller DB patterns untuk kernel modul HRD" --budget 3500
graphify path "Link.php" "Controller"
```

Baca `Link.php`, `index.php`, `app/Controller.php`, `app/DB.php`, `env.php`, layout utama, dan maksimal enam file hasil query lain. Pada tugas ini file pusat hanya dibaca.

## Ownership

`owned_paths`:

- `app/HRD/Kernel/**`
- `app/HRD/Contracts/**`
- `app/HRD/Support/**`
- `development/tests/HRD/Kernel/**`

`forbidden_paths`: `Link.php`, `index.php`, seluruh sidebar/layout, `app/Controller.php`, model/controller koperasi, migration fitur.

## Kontrak yang dibuat

- `ModuleRegistry`: menemukan hanya `app/HRD/Modules/*/module.php`, mengurutkan berdasarkan nama modul, dan menolak manifest invalid/duplikat.
- `RouteRegistry`: menghasilkan route map kompatibel dengan bentuk `$route` lama, tetapi mempertahankan metadata `methods`, `permission`, dan `response` untuk adapter integrasi.
- `NavigationRegistry`: memfilter item berdasarkan workspace dan permission, lalu mengurutkan `order`, `label`.
- `PermissionGate` contract: `allows(int $actorId, string $permission): bool` dan `assertAllowed(...)` yang melempar domain exception aman.
- `CsrfGuard`: generate token session, validasi `hash_equals`, rotasi setelah login, dan tidak menerima token dari query string.
- `JsonResponder`: envelope dari kontrak bersama serta mapping domain/validation/conflict/not-found ke HTTP 4xx.
- `TransactionManager` tipis di atas koneksi proyek; tidak membuat ORM atau service container baru.
- `ModuleValidationCommand` atau test helper untuk memeriksa manifest tanpa memuat UI.

Kernel tidak boleh mengetahui tabel absensi/payroll atau daftar role bisnis. Dependency diarahkan melalui constructor sederhana/factory eksplisit; jangan membuat DI container generik.

## Langkah implementasi

1. Buat value object/exception kecil untuk route, permission denial, validation, dan conflict.
2. Implementasikan loader manifest dengan allowlist path; jangan menerima path dari request.
3. Normalisasi manifest dan validasi key wajib, nama route, HTTP method, class, handler, permission, serta navigation.
4. Sediakan adapter read-only yang nanti dapat dipanggil `Link.php` untuk merge route tanpa mengganti route lama.
5. Sediakan helper request untuk membedakan HTML dan JSON tanpa memercayai input user secara berlebihan.
6. Tulis contoh fixture manifest hanya di test; jangan membuat fitur demo produksi.
7. Dokumentasikan tiga potongan integrasi minimum untuk agent `90`: merge route, authorize route, render navigation.

## Kegagalan dan keamanan

- Manifest rusak harus menghasilkan startup/integration error yang menyebut nama modul, bukan diabaikan.
- Route duplikat dengan route lama atau modul lain harus ditolak.
- HTTP method salah menghasilkan 405; permission gagal 403; CSRF gagal 419/403 dengan pesan ramah.
- Tidak boleh ada fallback “permission kosong berarti boleh” untuk route mutasi.

## Acceptance criteria

- Dua fixture module dapat ditemukan dan diurutkan stabil pada Windows/Linux.
- Duplikasi route/permission dan manifest tanpa permission untuk POST ditolak test.
- JsonResponder tidak membocorkan pesan PDO/SQL.
- CSRF valid, invalid, hilang, dan rotasi memiliki test.
- Kernel tidak mengubah perilaku route aplikasi sebelum agent `90` memasangnya.

## Verifikasi dan handoff

Jalankan `php -l` untuk seluruh file baru, PHPUnit `development/tests/HRD/Kernel`, lalu `graphify update .`. Handoff harus menyertakan contoh manifest final dan petunjuk integrasi yang cukup untuk `90`, tanpa melakukan integrasinya.

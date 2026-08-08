# Workspace Switch dan Navigasi HRD

`depends_on: [03-IDENTITAS-ROLE-DAN-AKSES, 05-APPROVAL-AUDIT-DAN-NOTIFIKASI]`

## Hasil akhir

User yang berhak dapat berpindah antara **Kelola Koperasi** dan **Kelola HRD** tanpa login ulang. Workspace hanya mengubah konteks UI/default route; permission tetap menentukan akses sebenarnya.

## Status aktual: partial demo

Dashboard, switch session, manifest navigation, dan sidebar HRD sudah dapat diuji setelah koreksi `04A`. Audit switch, fallback role revoked, preferensi workspace/login non-anggota, dan integrasi final belum selesai karena tahap `05` belum tersedia. Jangan menyatakan tahap `06` selesai dan jangan menambahkan menu fitur yang belum siap.

## Graphify dan konteks

```powershell
graphify query "Layout html sidebar Admin Anggota session dashboard route access workspace switch" --budget 3500
graphify path "sidebar/Anggota.blade.php" "Link.php"
```

Baca layout/sidebar lama, `index.php`, login session, Module/NavigationRegistry, dan permission gate. Semua file pusat hanya dibaca; pemasangan dilakukan `90`.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Workspace/**`
- `views/Pages/HRD/Workspace/**`
- `tests/HRD/Workspace/**`
- migration `20260810040000`–`20260810049999` bila preferensi persisten diperlukan

`forbidden_paths`: `Link.php`, `index.php`, `views/Layout/**`, sidebar lama, dashboard koperasi.

## Kontrak workspace

- Nilai valid hanya `cooperative` dan `hrd`.
- `POST Workspace-Switch` menerima CSRF + `workspace`, memastikan actor memiliki permission workspace target, menyimpan session, menulis audit ringan, lalu redirect ke dashboard aman.
- Default setelah login: workspace terakhir yang masih berhak; jika tidak ada, `cooperative` untuk anggota, selain itu `hrd`; jika keduanya tidak tersedia, tampilkan 403 tanpa logout loop.
- Workspace tidak boleh diberikan dari query string dan tidak menggantikan permission check route.
- Sediakan `WorkspaceContext` dengan `current()`, `availableFor(actor)`, `switchTo(...)`, dan `defaultRoute()`.
- Switch menerbitkan audit/event `hr.workspace.switched` dengan actor, workspace asal/tujuan, dan waktu; tidak memuat isi session.

Jika preferensi disimpan, gunakan `hr_account_preferences(idAnggota unique, last_workspace, updated_at)`. Session tetap sumber konteks request; database hanya menyimpan preferensi.

## UI yang disiapkan

- Partial switcher yang menampilkan workspace tersedia, nama workspace aktif, dan deskripsi singkat.
- Partial sidebar HRD yang merender `NavigationRegistry`; tidak hardcode daftar modul.
- Empty state bila belum ada menu yang diizinkan.
- Dashboard shell HRD dengan sapaan, tanggal, shortcut berdasarkan permission, dan placeholder widget dari registry. Data metrik dibuat modul `12`.
- Tampilan mobile menggunakan dropdown/tombol yang mudah disentuh; keyboard dan screen reader dapat mengenali workspace aktif.

Manifest mendaftarkan permission `hrd.workspace.access`, route dashboard dan switch. Route switch POST tidak boleh muncul sebagai link GET.

## Langkah implementasi

1. Implementasikan `WorkspaceContext` dan policy workspace tanpa menyentuh session bootstrap lama.
2. Tambahkan preference repository hanya bila last workspace perlu persisten.
3. Buat controller switch/dashboard dan manifest route/menu.
4. Buat partial switcher/sidebar HRD dengan fixture NavigationRegistry.
5. Dokumentasikan hook session/login/layout untuk agent `90` dan uji seluruh fallback.

## Kegagalan dan keamanan

- Tolak workspace tidak dikenal, CSRF invalid, dan target tanpa permission.
- Jika role user dicabut saat session aktif, request berikutnya harus fallback ke workspace valid atau 403; jangan mempertahankan menu cache lama.
- Redirect target memakai allowlist route registry, bukan URL input user.
- Jangan menggandakan sidebar koperasi atau mengubah warna global pada modul ini.

## Acceptance criteria

- User satu workspace tidak melihat switch yang membingungkan.
- User dua workspace dapat pindah tanpa kehilangan login dan kembali ke dashboard yang benar.
- Mengubah session/request secara manual tidak membuka route tanpa permission.
- Navigation mengikuti permission dan urutan manifest; item duplikat ditolak kernel.
- Test mencakup role revoked, preference invalid, CSRF, open redirect, mobile partial state.

## Verifikasi dan handoff

Jalankan lint, test Workspace, render test partial, dan `graphify update .`. Handoff menyertakan tiga titik pemasangan layout/login yang harus dikerjakan `90`, beserta screenshot atau HTML fixture switcher desktop/mobile.

# Kontrak Bersama Seluruh Modul HRD

`depends_on: []`

Dokumen ini mengikat seluruh modul. Pilih solusi paling kecil yang memenuhi kontrak. Hindari abstraksi yang baru dipakai satu kali, tetapi gunakan service/repository saat aturan bisnis dipakai lintas controller.

## Mode eksekusi sementara

AGY/Antigravity tidak menjadi default untuk task saat ini. Agent utama mengerjakan perubahan,
pengujian, browser check, dan handoff secara langsung. AGY hanya dipilih jika agent utama menilai
delegasi tersebut lebih efektif/efisien untuk scope yang jelas, atau user memintanya secara
eksplisit; alasan pemilihan dicatat pada work order/handoff. Kebijakan ini tidak menghapus
kewajiban Graphify, `agent-browser`, ownership, lint, test, review diff, atau verifikasi acceptance.

## Struktur dan ownership

- PHP: `app/HRD/Modules/<Module>/{Controllers,Models,Repositories,Services,Policies,DTO}`.
- View: `views/Pages/HRD/<Module>/`.
- Test: `development/tests/HRD/<Module>/`.
- Migration: `db/migrations/<timestamp>_hr_<tujuan>.php`.
- Manifest: `app/HRD/Modules/<Module>/module.php`.
- Tabel HRD wajib berawalan `hr_`; primary key menggunakan `id` unsigned bigint bila tabel baru.
- Foreign key memakai `RESTRICT` untuk data transaksi/audit dan `CASCADE` hanya untuk detail murni yang tidak punya nilai audit sendiri.

## Kontrak manifest

Setiap manifest mengembalikan array PHP berikut:

```php
return [
    'name' => 'attendance',
    'workspace' => 'hrd',
    'permissions' => ['hrd.attendance.view'],
    'routes' => [
        'HRD-Attendance' => [
            'class' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController',
            '@' => 'index',
            'methods' => ['GET'],
            'permission' => 'hrd.attendance.view',
            'response' => 'html',
        ],
    ],
    'navigation' => [[
        'label' => 'Absensi', 'route' => 'HRD-Attendance',
        'icon' => 'fas fa-clock', 'permission' => 'hrd.attendance.view',
        'order' => 200,
    ]],
];
```

Nama route dan permission harus unik. `response` wajib bernilai `html`, `json`, atau `redirect`. Navigasi hanya boleh menunjuk route GET dengan response `html`. Route `-Api` wajib `json`; mutasi wajib `json` atau `redirect`. Route UI memakai `HRD-<Feature>`, API/aksi memakai `HRD-<Feature>-<Action>`. Jangan mengandalkan `anggota.level` untuk otorisasi HRD.

Controller halaman HRD mewarisi `app\HRD\Http\HrdController`, yang sendiri mewarisi controller pusat aplikasi. Base controller hanya menangani request/page context/render Blade. Aturan bisnis tetap berada pada service/repository modul. Jangan membuat generic repository atau controller CRUD baru.

## HTTP, validasi, dan error

- GET hanya membaca; POST membuat/menjalankan aksi; PUT memperbarui; DELETE hanya arsip bila diizinkan.
- Endpoint JSON mengembalikan HTTP status yang sesuai dan envelope:

```json
{"status":false,"message":"Data belum lengkap.","data":null,"errors":{"field":["Pesan yang dapat ditindaklanjuti."]}}
```

- Jangan bocorkan query, stack trace, path server, nama constraint, atau data penggajian ke pengguna yang tidak berhak.
- Validasi frontend hanya membantu UX; backend tetap sumber kebenaran.
- Semua form mutasi memakai CSRF. File upload memeriksa MIME nyata, ekstensi, ukuran, nama acak, dan menyimpan file di lokasi non-executable.
- Dispatcher menerima token CSRF dari body root, `input[...]`, atau header `X-HRD-CSRF`; jangan membaca token dari query string.
- Gunakan status nyata: 401 guest API, 403 permission, 405 method, 409 conflict, 419 CSRF, 422 validation, dan 500 unexpected error. Kegagalan tidak boleh dikirim sebagai HTTP 200.
- Gunakan transaction untuk perubahan lebih dari satu tabel. Aksi retryable harus idempotent atau memakai idempotency key.

## Role dan permission lintas workspace

- Registry route/controller tetap berada di kode; database tidak boleh menentukan class, method,
  URL, response type, atau memuat kode executable.
- Role dan assignment adalah data dinamis. Permission code adalah kontrak stabil berbentuk
  `coop.<domain>.<action>` atau `hrd.<domain>.<action>`.
- Route terproteksi menyebut permission code, bukan array role. Route publik wajib eksplisit;
  metadata kosong tidak boleh dianggap public.
- Otorisasi backend dan navigasi memakai permission gate yang sama. Menu tersembunyi tidak
  menggantikan pemeriksaan endpoint.
- Mutasi role/permission memakai CSRF, transaction, optimistic concurrency, audit, serta policy
  anti self-escalation dan perlindungan super admin terakhir.
- Akun anggota (`noAnggota IS NOT NULL`) tidak boleh menjadi employee atau memperoleh role HRIS.
  Akun management nonanggota dapat memperoleh role administratif Koperasi dan/atau HRIS tanpa
  dianggap sebagai anggota.

## Identitas, waktu, dan uang

- Actor utama tetap `anggota.idAnggota` selama fase transisi.
- Data pribadi dibaca melalui identity service; modul tidak menyalin nama, KTP, NPWP, rekening, foto, atau tanda tangan ke tabel transaksi.
- Simpan timestamp dalam zona aplikasi `Asia/Jakarta` secara konsisten. Untuk absensi, waktu server adalah nilai resmi; waktu perangkat hanya metadata.
- Uang disimpan sebagai integer rupiah atau decimal terdefinisi, tidak sebagai string terformat. Pembulatan dilakukan satu kali oleh calculation service.
- Peraturan bertanggal efektif memiliki `effective_from`, `effective_until`, status, dan tidak boleh diubah setelah dipakai payroll final.

## Status, penghapusan, dan audit

- Gunakan status bisnis eksplisit dan transition service; controller tidak boleh mengubah status bebas.
- Master data memakai `deleted_at` bila perlu arsip. Transaksi menggunakan pembatalan/reversal, bukan hard delete.
- Attendance, keputusan approval, payroll final, slip final, dan audit bersifat immutable. Koreksi dibuat sebagai record baru yang mereferensikan record lama.
- Audit minimal mencatat actor, workspace, aksi, entity type/id, before/after yang telah disensor, IP, user agent, waktu, dan correlation ID.
- Jangan merekam password, token, foto biner, dokumen penuh, atau data rekening lengkap dalam audit.

## UI dan aksesibilitas

- Pertahankan BladeOne, Bootstrap, dan pola JavaScript yang sudah tersedia; jangan menambah framework frontend.
- Gunakan design token terpusat dengan arah profesional-tenang: teal `#135058`, hover
  `#0F4147`, aksen `#2D8F9C`, krem `#F1F2B5`, canvas `#F5F7F6`, teks `#1F2933`, muted
  `#66737F`, dan border `#D9E2E1`.
- Tipografi aplikasi memakai Plus Jakarta Sans dengan fallback sistem. Angka finansial dan
  statistik memakai tabular figures. Jangan membuat dark mode pada rangkaian redesign ini.
- Perubahan visual bersifat additive dan scoped. Jangan override Bootstrap secara global atau
  membuat abstraksi Blade/CSS sebelum pola benar-benar dipakai minimal tiga tempat.
- Desktop dan mobile harus memiliki urutan fokus, label form, error dekat input, empty/loading/error state, serta tombol submit yang mencegah double submit.
- Tabel besar memiliki filter periode/status, pagination, sticky action seperlunya, dan tampilan kartu/scroll yang tetap terbaca di mobile.
- Nilai sensitif seperti gaji, NPWP, rekening, dan dokumen hanya ditampilkan berdasarkan permission khusus.
- Semua kontrol memiliki focus ring terlihat dan kontras WCAG AA. Motion dibatasi 150-250 ms
  dan harus menghormati `prefers-reduced-motion`.
- Redesign tidak boleh mengubah route, response type, payload, formula, permission, kamera,
  GPS, atau aturan bisnis. HTML tetap HTML dan route `-Api` tetap JSON.

Pengecualian terkontrol berlaku untuk rangkaian redesign Koperasi tahap 19. Tahap `19C` dan
file domain yang memberi ownership eksplisit boleh mengubah schema/kontrak input setelah audit
`19A` menyatakan kebutuhan tersebut `accepted`. Perubahan wajib additive, kompatibel dengan
kode lama selama rollout, memiliki migration reversible, backfill deterministik, reconciliation
test, backup local terverifikasi, dan rollback aplikasi. Izin ini tidak berlaku untuk perubahan
formula, penghapusan histori, rewrite ledger, atau refactor schema demi kerapian semata.

## Pengujian minimum

- Unit test untuk calculation/transition/policy service.
- Endpoint test untuk guest, tanpa permission, input invalid, sukses, konflik status, dan retry.
- Migration `up/down/up` pada database lokal/development setelah backup tervalidasi. Database
  testing bersifat opsional dan bukan gate lanjutan.
- Test manifest untuk route/permission duplikat.
- `php -l` semua PHP yang berubah dan PHPUnit test terfokus.
- Tidak mengandalkan tanggal hari ini, jaringan eksternal, atau urutan test.

## Batas versi pertama

Web responsif mencakup QR, GPS browser, kamera, approval, PDF, dan Excel. WhatsApp, fingerprint, face recognition, Flutter, serta transfer bank langsung hanya diberi interface/adapter; jangan implementasikan provider nyata.
## Kontrak tambahan production/UX 17

Backup migration adalah full dump terverifikasi di luar web root dan menjadi prasyarat operasi.
Driver.js tidak lagi menjadi requirement UX. Bantuan pengguna menggunakan halaman panduan dengan
langkah dan screenshot teranotasi SVG. Screenshot mentah harus disanitasi sebelum publikasi,
SVG tidak boleh memuat script/URL eksternal, dan HTML wajib menyediakan penjelasan tekstual yang
tetap berguna jika gambar gagal dimuat. Status demo dibaca dari satu katalog lalu diterjemahkan
ke bahasa non-teknis berdasarkan audience. Semua agent tetap memakai Graphify, `agent-browser`
untuk visual, dan prinsip coding pragmatis sesuai `AGENTS.md`.

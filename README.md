# Struktur project dan upload manual

Kode aplikasi berada di root project. Semua bahan pengembangan dikumpulkan di
[`development/`](development/README.md). Saat upload manual, pilih file aplikasi di bawah;
jangan memilih seluruh isi project. Struktur ini tidak membuat paket atau menjalankan deployment.

## File aplikasi untuk production

Pertahankan susunan berikut pada folder aplikasi di hosting:

| Path | Kegunaan |
| --- | --- |
| `app/` | Controller, model, service, dan modul HRIS/koperasi. |
| `router/` | Registry route, permission service, dan middleware authorization untuk semua workspace. |
| `views/` | Template BladeOne. |
| `assets/` | CSS, JavaScript, font, gambar, dan gambar panduan yang dipakai aplikasi. |
| `vendor/` | Library PHP. Termasuk `vendor/phpqrcode/` yang dipanggil langsung oleh aplikasi; jangan menganggap seluruh isinya dapat dibangun ulang dari Composer. |
| `db/` | Migration Phinx dan `GeoLite2-City.mmdb` yang dipakai pencarian lokasi IP. Folder ini bukan kumpulan dump development. |
| `index.php`, `env.php` | Entry point, dispatcher registry `/router`, dan pembacaan konfigurasi aplikasi. |
| `phinx.php` | Konfigurasi migration, termasuk kebutuhan Migration Web. |
| `bank.json`, `favicon.svg` | Referensi bank dan ikon aplikasi. |
| `.htaccess` | Aturan routing Apache; sesuaikan dengan konfigurasi hosting. |
| `composer.json`, `composer.lock` | Definisi dan versi library PHP. `require-dev`/`autoload-dev` khusus lokal; manifest ini tidak mengharuskan folder `development/` ada di server. |
| `LICENSE`, `LICENSE.txt` | Informasi lisensi yang menyertai kode. |

Folder root `router/` wajib ikut saat deploy. `router/routes.php` menjadi registry runtime seluruh
route; `router/permissions.php` menambah permission layanan tanpa route langsung. Semua request
melewati middleware authorization pusat sebelum dispatch.

## Data dan konfigurasi milik server

Path ini dibutuhkan atau digunakan aplikasi, tetapi **jangan ditimpa dengan isi laptop**
saat memperbarui server:

| Path | Perlakuan |
| --- | --- |
| `.env` | Pertahankan konfigurasi server. `.example.env` hanya template untuk menyiapkan konfigurasi baru, bukan file runtime wajib. |
| `upload/` | Pertahankan seluruh file pengguna dan dokumen. Folder harus tersedia dan writable untuk PHP. |
| `ttd.json` | Data tanda tangan yang dibaca/ditulis aplikasi; gunakan data server yang sah. |
| `jum.json` | Cache rekap anggota yang dibaca/ditulis aplikasi; jangan mengirim hasil rekap lokal. |
| `cache/` | Folder cache Blade harus tersedia dan writable; isinya dibuat di server. |
| `export/` | Folder hasil ekspor harus tersedia dan writable; jangan mengunggah hasil Excel lokal. |
| `.well-known/`, `cgi-bin/` | Milik konfigurasi hosting bila dipakai; pertahankan isi server. |

Pada instalasi baru, siapkan folder writable tersebut dan data/config server yang diperlukan.
Jangan menghapus file server yang tidak ada di laptop. Database MySQL dan backup privat bukan
bagian dari file aplikasi yang di-upload.

## Hanya untuk lokal — jangan di-upload

| Path | Isi |
| --- | --- |
| **`development/`** | Rencana, handoff, referensi, test, session browser, script bantu, Node/Playwright, SQL lama, arsip, dan percobaan. Seluruh folder ini dikecualikan dari upload; bootstrap production tidak membaca folder ini. |
| `.agents/`, `.codex/`, `AGENTS.md` | Skill dan instruksi AI; tetap di root untuk discovery tool. |
| `graphify-out/`, `.graphifyignore` | Graph dan konfigurasi Graphify; tetap di root mengikuti workflow repository. |
| `.vscode/` | Pengaturan editor lokal. |
| `.git/`, `.gitignore`, `.gitattributes` | Riwayat dan pengaturan Git. |
| `README.md` | Peta struktur ini, bukan dependency aplikasi. |

Lokasi khusus di root tersebut adalah pengecualian untuk tool. Bahan development baru masuk
ke `development/`. Penempatan folder dan `.gitignore` tidak otomatis menyaring upload FTP;
gunakan pemilihan manual di atas.

Petunjuk development tersedia di [development/README.md](development/README.md).
Panduan operasional lebih lengkap ada di [Cara_Mulai.md](development/Cara_Mulai.md).

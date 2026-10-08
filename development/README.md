# Khusus development lokal

**Seluruh folder ini tidak perlu di-upload ke production.**
Peta file aplikasi dan data server ada di [README root](../README.md).

| Folder/file | Kegunaan |
| --- | --- |
| `Rencana/` | Rencana kerja, keputusan, handoff, UAT, dan laporan audit. |
| `ref/` | PDF dan referensi kebutuhan/desain. |
| `tests/` | PHPUnit, Playwright, fixture, bukti uji, dan session browser privat. |
| `scripts/` | Helper browser, anotasi gambar, audit route, dan fixture UAT lokal. |
| `database/` | SQL historis dan petunjuk import; bukan migration runtime. Jangan menjalankan ulang atau mengunggah dump secara otomatis. |
| `archive/` | Arsip ZIP/PDF lama dan folder deployment lama. |
| `scratch/` | Percobaan, catatan, dan output sementara yang dipertahankan. |
| `editor/` | File workspace editor; tetap menunjuk ke root aplikasi. |
| `package.json`, `package-lock.json`, `node_modules/`, `playwright.config.js` | Dependency dan konfigurasi pengujian browser; aplikasi PHP tidak membutuhkan Node. |
| `test-results/`, `playwright-report/` | Hasil pengujian lokal. |
| `.env.browser.example` | Template environment pengujian browser. |
| `AkunDemo.md` | Referensi akun demo privat; hanya dibaca bila browser perlu login. |
| `Cara_Mulai.md` | Panduan development dan operasional. |

Perintah berikut dijalankan dari **root repository** dengan PHP 8.2:

```powershell
php vendor/bin/phpunit --bootstrap vendor/autoload.php development/tests
npm --prefix development ci
npm --prefix development run browser:karyawan
powershell -ExecutionPolicy Bypass -File development/scripts/browser/Use-AdminSession.ps1
graphify query "AccessRouteCatalog PermissionCatalog" --budget 1800
graphify update .
```

`npm ci` hanya diperlukan untuk memasang dependency lokal. Helper browser memuat session
yang sudah ada di `development/tests/browser/.auth/admin.json`. Jangan login ulang selama
session masih valid. Ikuti [panduan browser](tests/browser/README.md) untuk scope dan bukti uji.

Audit route read-only dijalankan dengan:

```powershell
php development/scripts/access/audit-route-catalog.php
```

Opsi `--write` pada tool audit yang sudah ada menulis katalog ke
`app/Access/route-permission-matrix.php` dan laporan ke `development/Rencana/ACCESS/`.
Tinjau diff permission sebelum menerima hasilnya. Runtime tidak membaca file dari folder ini.

Path lama `Rencana/`, `tests/`, `scripts/`, dan `ref/` telah pindah ke folder ini.
Dokumen dan source aktif menggunakan path baru; log/artefak historis dipertahankan apa adanya.
Migration resmi tetap di `../db/migrations/`. Riwayat urutan Rencana 22 tetap dilanjutkan dari
22A sesuai [instruksi agent](../AGENTS.md); perapian folder tidak mengimplementasikan tahap payroll.

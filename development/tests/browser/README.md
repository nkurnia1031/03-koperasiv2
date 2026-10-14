# Browser Test Harness

Untuk pilot work order payroll #11–#13, suite deterministik TesterArmy `e2e` menjadi jalur
pass/fail utama. Test rutin hanya memakai aksi locator dan assertion deterministik; jangan
menambahkan langkah `agent.*` atau konfigurasi provider/model. `agent-browser` dipakai untuk
acceptance visual/manual yang belum tercakup oleh assertion, seperti penilaian tata letak,
keyboard/fokus, atau pemeriksaan UX yang memerlukan keputusan manusia.

Suite lama di `tests/browser/` tetap mengikuti workflow yang sudah ada sampai migrasi disetujui
terpisah: gunakan `agent-browser` untuk acceptance interaktif dan Playwright sebagai regresi
otomatis tambahan. Satu sesi browser mengikuti satu scope rencana. Sesi Admin disimpan di
`.auth/admin.json` dan tidak boleh masuk version control.

Runner lokal pilot berada di `development/e2e.config.ts`; aplikasi Laragon harus sudah hidup
karena runner hanya terhubung ke app dan tidak menyalakan server. Jalankan command dari root
repository di WSL pada Windows (Node.js 24.8+ atau 22.22.3+):

```bash
npm --prefix development install
npm --prefix development run uat:e2e
```

Perintah menonaktifkan telemetry, membatasi target ke HTTP localhost, memakai satu worker,
mematikan retry dan replay cache, serta menyimpan hasil di `development/test-results/e2e/`.
Test rutin tidak memerlukan model. Karena base URL memuat path subfolder Laragon, gunakan route
relatif tanpa slash awal, misalnya `app.open('HRD-Payroll')`. Jika WSL atau versi Node yang
disyaratkan belum tersedia, runner berstatus pending; jangan menjalankannya dari Windows native
atau mengklaim suite lulus. Jangan menjalankan UAT payroll langsung sampai tiket implementasi
pilot selesai dan sesi UAT dibuka kembali.

## Definisi test browser

Untuk action yang dinilai melalui `agent-browser`, browser test bukan screenshot test. Screenshot
hanya merekam bukti visual dari state yang sudah tercapai. Acceptance membutuhkan action UX nyata
sampai selesai:

1. buka route HTML dan pastikan actor/permission benar;
2. click/type/select/submit menggunakan `agent-browser`;
3. tunggu response dan periksa HTTP status serta content type;
4. periksa loading, disabled sementara, validasi, toast/inline error, redirect, dan perubahan DOM;
5. buka detail atau refresh untuk membuktikan data benar-benar tersimpan;
6. ulangi minimal satu jalur invalid/ditolak, termasuk permission/CSRF/conflict bila tersedia;
7. simpan screenshot sesudah state final dan catat hasil action secara tekstual.

Jangan mengganti action nyata dengan `fetch`, direct database write, atau screenshot lama. Endpoint
test dan Playwright boleh membantu diagnosis/regresi, tetapi tidak dapat menggantikan interaksi
`agent-browser` pada acceptance. Tombol yang terlihat tanpa state berubah adalah `FAIL`.

## Checklist action

Setiap action utama dicatat dengan:

```text
route, actor, precondition, interaction, request/status/content-type,
feedback, state result, persistence after refresh, negative path, screenshot, result
```

Untuk CRUD gunakan marker `E2E-<timestamp>`, verifikasi create/read/update/archive atau delete
sesuai aturan, lalu cleanup eksplisit. Data finansial, audit, payroll final, dan data production
tidak boleh dihapus untuk kebutuhan test. Jika fitur belum tersedia, tulis `NOT_AVAILABLE`.

Mulai dari root project:

```powershell
$env:E2E_ADMIN_USERNAME='000000'
$env:E2E_ADMIN_PASSWORD='admin'
npm --prefix development run browser:auth
powershell -ExecutionPolicy Bypass -File development/scripts/browser/Use-AdminSession.ps1 -Route HRD-Karyawan
```

Jalankan `npm --prefix development run browser:auth` hanya saat state belum ada atau sudah kedaluwarsa. Kredensial demo
bersumber dari `development/AkunDemo.md` dan diberikan melalui environment. Setelah helper membuka halaman,
lanjutkan seluruh alur index sampai mutasi terakhir yang didukung memakai session
`agent-browser` bernama `kjppt-admin`.

Untuk regresi otomatis setelah pemeriksaan interaktif selesai:

```powershell
npm --prefix development run browser:karyawan
```

`E2E_BASE_URL` dan `E2E_BROWSER_CHANNEL` dapat diubah melalui environment.

Test menghasilkan screenshot, video, dan trace saat gagal di `development/test-results/`; laporan HTML tersedia melalui `npm --prefix development run browser:report`.

Jangan menambahkan test lintas modul ke file modul. Buat file baru, misalnya `absensi.spec.js`, dan
command baru di `development/package.json`. Playwright yang lulus tidak boleh digunakan untuk menandai
acceptance visual atau UX lulus jika `agent-browser` belum menjalankan action dan memverifikasi
hasilnya.

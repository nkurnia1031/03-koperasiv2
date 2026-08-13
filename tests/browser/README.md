# Browser Test Harness

Pemeriksaan browser/visual wajib menggunakan `agent-browser`, satu sesi untuk satu scope rencana
Markdown. Satu scope boleh mencakup beberapa route yang berada dalam acceptance criteria yang
sama. Playwright menjadi assertion regresi otomatis tambahan. Sesi Admin disimpan di `.auth/admin.json` dan tidak
boleh masuk version control.

Mulai dari root project:

```powershell
$env:E2E_ADMIN_USERNAME='000000'
$env:E2E_ADMIN_PASSWORD='admin'
npm run browser:auth
powershell -ExecutionPolicy Bypass -File scripts/browser/Use-AdminSession.ps1 -Route HRD-Karyawan
```

Jalankan `npm run browser:auth` hanya saat state belum ada atau sudah kedaluwarsa. Kredensial demo
bersumber dari `AkunDemo.md` dan diberikan melalui environment. Setelah helper membuka halaman,
lanjutkan seluruh alur index sampai mutasi terakhir yang didukung memakai session
`agent-browser` bernama `kjppt-admin`.

Untuk regresi otomatis setelah pemeriksaan interaktif selesai:

```powershell
npm run browser:karyawan
```

`E2E_BASE_URL` dan `E2E_BROWSER_CHANNEL` dapat diubah melalui environment.

Test menghasilkan screenshot, video, dan trace saat gagal di `test-results/`; laporan HTML tersedia melalui `npm run browser:report`.

Jangan menambahkan test lintas modul ke file modul. Buat file baru, misalnya `absensi.spec.js`, dan
command baru di `package.json`. Playwright yang lulus tidak boleh digunakan untuk menandai
acceptance visual lulus jika `agent-browser` belum dijalankan.

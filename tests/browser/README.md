# Browser Test Harness

Test browser menggunakan Playwright dengan satu file test untuk satu modul. Sesi Admin disimpan di `.auth/admin.json` dan tidak boleh masuk version control.

Mulai dari root project:

```powershell
$env:E2E_ADMIN_USERNAME='000000'
$env:E2E_ADMIN_PASSWORD='admin'
npm run browser:auth
npm run browser:karyawan
```

Jalankan `npm run browser:auth` hanya saat state belum ada atau sudah kedaluwarsa. `E2E_BASE_URL` dan `E2E_BROWSER_CHANNEL` dapat diubah melalui environment.

Test menghasilkan screenshot, video, dan trace saat gagal di `test-results/`; laporan HTML tersedia melalui `npm run browser:report`.

Jangan menambahkan test lintas modul ke file modul. Buat file baru, misalnya `absensi.spec.js`, dan command baru di `package.json`.

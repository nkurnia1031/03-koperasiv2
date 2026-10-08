# 04A — Koreksi Fondasi Runtime HRD

`depends_on: [02-FONDASI-MODUL-HRD, 03-IDENTITAS-ROLE-DAN-AKSES]`

`status: selesai pada 2026-08-08`

## Hasil akhir dan acceptance criteria

Runtime HRD mengikuti MVC kustom aplikasi: GET halaman merender Blade, `-Api` mengirim JSON, dan mutasi mengirim JSON/redirect. Dispatcher pusat memeriksa session, method, permission, CSRF, tipe response, serta memetakan 401/403/405/409/419/422/500. Dashboard dan Karyawan mempertahankan menu yang sama; Organisasi disembunyikan sampai 04C.

## Graphify dan konteks

```powershell
graphify query "runtime HRD index dispatcher response html json redirect CSRF navigation Blade" --budget 3500
```

Baca hanya `index.php`, kernel/HTTP HRD, tiga controller/manifest aktif, layout HRD, dan test runtime.

## Ownership khusus

`owned_paths`: `app/HRD/Http/**`, kernel/support/contracts HRD, controller/manifest Workspace/Identity/MasterData, view HRD, test HRD Runtime/Kernel, dokumen Rencana, serta `index.php` dan sidebar HRD sebagai pengecualian koreksi satu kali.

`forbidden_paths`: business service/repository, migration, login lama, controller/model koperasi. Setelah tahap ini file pusat kembali dimiliki tahap 90.

## Kontrak

- Manifest route wajib `response: html|json|redirect`; navigation hanya GET HTML.
- `HrdController` adalah Template Method tipis di atas `app\Controller`; business logic tetap di service/repository.
- Request root dan `input[...]` dinormalisasi. CSRF body/header diterima, query string ditolak.
- Unexpected exception hanya masuk server log; browser menerima pesan aman.
- Alias `HRD-Identity-*` dan `HRD-MasterData-*` tetap hidup tetapi tidak masuk menu.

## Verifikasi dan handoff

```powershell
vendor\bin\phpunit development\tests\HRD --testdox
Get-ChildItem app\HRD,development\tests\HRD -Recurse -File -Filter *.php | ForEach-Object { php -l $_.FullName }
graphify update .
```

Handoff mencatat status test, route publik (`HRD-Dashboard`, `HRD-Karyawan`, `HRD-Karyawan-Api`), alias tersembunyi, dan seluruh insiden dalam `development/Cara_Mulai.md`. Tahap ini tidak boleh menambahkan form/CRUD Karyawan.

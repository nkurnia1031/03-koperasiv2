# Orkestrasi komponen gaji karyawan

> **Kontrak domain terbaru (11 Oktober 2026):** sebelum melanjutkan perubahan formula atau
> integrasi komponen, baca [`26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md`](26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md)
> dan [ADR-0001](../../docs/adr/0001-payroll-component-period-basis-and-snapshots.md). Dokumen ini
> mempertahankan status historis rangkaian 20; keputusan baru menang bila aturan bisnisnya
> bertentangan. Kontrak implementasi terbaru ada pada
> [spec 27](27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md); implementasi dan UAT tetap belum dimulai.

## Tujuan

Menyediakan halaman admin untuk mengelola komponen gaji karyawan secara terstruktur:

1. gaji pokok;
2. tunjangan jabatan;
3. tunjangan transport;
4. BPJS;
5. Jamsostek/BPJS Ketenagakerjaan;
6. komponen lainnya tanpa batas jumlah yang dibuat admin.

Gaji pokok dan tunjangan jabatan/transport memakai level dan nominal yang dapat
dikelola. BPJS, Jamsostek, dan komponen lain memakai nominal per karyawan. Tiga
nominal yang paling sering dipakai ditawarkan sebagai pilihan cepat, tetapi nominal
custom tetap selalu tersedia.

## Status dan batasan

- Ini adalah rencana baru setelah fondasi payroll `development/Rencana/11-PAYROLL-DAN-SLIP-GAJI.md`.
- Tahap 20F sudah diverifikasi pada 2026-09-06 dengan status `DONE` untuk gate
  lokal: development lulus dan target test database dibuat eksplisit melalui
  `KJPPT_TEST_DB_NAME`; `testing_db` tidak diubah. Baca `development/Rencana/20/HANDOFF-20F.md`
  dan `development/Rencana/UAT/DEFECT-LOG.md` sebelum UAT final.
- Payroll saat ini masih draft; tahap ini tidak mengaktifkan finalisasi atau transfer bank.
- Nilai lama `fixed_allowance` dan `other_allowance` tidak boleh dipetakan diam-diam
  menjadi tunjangan jabatan/transport. Mapping legacy harus ditinjau saat UAT.
- Tarif pajak, BPJS, dan Jamsostek tetap berasal dari policy bertanggal efektif;
  jangan menanam tarif hukum ke source code.

## Urutan dan dependency

```text
20A Audit + kontrak schema
        ↓
20B Master komponen + level + permission
        ↓
20C Assignment komponen per karyawan
        ↓
20D Integrasi calculator + payroll snapshot
        ↓
20E UI management admin + browser visual
        ↓
20F Regresi, UAT, dan handoff
```

`20B` hanya membuat kontrak route/backend master dan `20C` hanya membuat backend
assignment. `20E` memiliki view/CSS/JavaScript management agar agent tidak berebut
file. Jangan mengubah `Link.php` atau sidebar global; registrasi modul memakai
manifest payroll yang sudah ada dan perubahan manifest hanya dimiliki `20B`.

## Kontrak semua agent

- Jalankan Graphify sebelum membaca source. Gunakan query spesifik, lalu baca hanya
  8–12 file relevan. Setelah perubahan, jalankan `graphify update .`.
- AGY tidak dijalankan otomatis; default adalah eksekusi langsung. Bila sengaja
  dipakai, catat alasannya pada handoff dan ikuti kontrak AGY repository.
- Gunakan MVC kustom, BladeOne, Bootstrap 4, DataTables, Select2, dan pola payroll
  yang sudah berjalan. Jangan menambah framework frontend atau ORM baru.
- Controller menangani HTTP; service menangani aturan; repository menangani query;
  view hanya menampilkan state. Gunakan abstraksi hanya bila dipakai berulang dan
  benar-benar memperjelas alur.
- Semua mutasi memerlukan permission, CSRF, validasi backend, transaksi, idempotency,
  dan audit actor/waktu/perubahan. Error API memakai envelope yang telah berlaku.
- Nilai efektif disimpan sebagai snapshot. Perubahan level/nominal baru tidak boleh
  mengubah payroll draft yang sudah dikunci atau payroll final di masa depan.
- Data gaji adalah sensitif. Jangan menulis password, token, nominal lengkap, atau
  payload payroll ke log yang tidak berizin.
- UI harus memiliki label, helper text, validasi dekat field, loading, anti-double
  submit, empty/error/success state, focus keyboard, dan layout mobile.
- Untuk stage UI `20E`, jalankan Graphify lalu gunakan skill redesign pinned yang
  berlaku di repository; pertahankan palet dan komponen KJPPT, jangan rewrite stack.
- Browser/visual wajib menggunakan `agent-browser` dengan session scope
  `kjppt-20e-payroll-components`; jangan mencampur scope lain.
- Browser acceptance bukan screenshot-only: agent wajib menjalankan pencarian employee, pemilihan
  level/preset, input custom, simpan, validasi, permission/error, refresh, dan cleanup melalui
  interaksi browser nyata. Setiap action harus membuktikan response, feedback, perubahan state,
  dan persistensi. Screenshot diambil setelahnya sebagai bukti visual.

## Format handoff

```text
task: 20X
status: DONE|PARTIAL|BLOCKED
files_changed: [path]
schema/routes/permissions: ringkasan
tests: pass/fail + nama yang gagal
graphify: query + update result
browser: session, viewport, hasil (jika relevan)
risiko: mapping legacy, policy, data sensitif, atau blocker
next: task berikutnya
```

## Acceptance akhir

- Admin dapat membuat/mengarsipkan level gaji pokok, jabatan, dan transport.
- Admin dapat menetapkan level 1–3 dan nominal 4–6 kepada karyawan dengan tanggal berlaku.
- Tiga nominal umum muncul dari data yang benar-benar tersimpan, tanpa menghilangkan custom.
- Komponen lain dapat ditambah tanpa batas buatan dan tetap memiliki kode unik.
- Payroll draft menampilkan rincian sumber dan snapshot yang reproducible.
- Perubahan nominal tidak merusak payroll lama, tidak menggandakan detail, dan tercatat audit.
- Karyawan hanya melihat informasi yang menjadi haknya; admin tanpa permission sensitif
  tidak dapat membaca rincian nominal.

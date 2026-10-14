# Paket UAT KJPPT

Status: **disiapkan, belum menjadi persetujuan go-live**.

## Runner deterministik dan resume checklist pilot #11–#13

Pilot payroll memakai TesterArmy `e2e` sebagai jalur pass/fail utama untuk langkah yang dapat
diassert secara deterministik. Runner ada di `development/e2e.config.ts`; aplikasi Laragon harus
sudah hidup karena runner hanya terhubung ke app. Pada Windows, gunakan WSL dengan Node.js
24.8+ atau 22.22.3+ dan jalankan dari root repository:

```bash
npm --prefix development install
npm --prefix development run uat:e2e
```

Suite harus memakai locator/assertion deterministik dan tidak boleh memakai langkah `agent.*`;
runner tidak mengonfigurasi provider/model dan command menonaktifkan telemetry. Pemeriksaan
visual atau penilaian UX yang belum tercakup suite tetap dicatat sebagai langkah `agent-browser`
terpisah. Suite browser lama tidak ikut dimigrasikan oleh pilot ini.

Base URL default memuat path subfolder Laragon; navigasi suite harus memakai route relatif tanpa
slash awal, contohnya `app.open('HRD-Payroll')`. Jika WSL atau versi Node yang didukung belum
tersedia, verifikasi runner berstatus pending. Jangan menjalankannya pada Windows native atau
mengklaimnya lulus. Runner tidak menyalakan server, sehingga app lokal harus siap lebih dulu.

Eksekusi UAT payroll langsung masih **ditunda** sampai tiket implementasi terkait selesai dan
pengguna membuka kembali UAT. Menyiapkan runner/suite bukan bukti acceptance payroll. Eksekusi
payroll tetap serial #11 → #12 → #13 karena menggunakan database, session, dan state aplikasi
bersama.

### Sumber status dan cara melanjutkan

1. Status dan acceptance terbaru berasal dari issue GitHub masing-masing; urutan pilot adalah
   #11, lalu #12, lalu #13. Mulai dari issue pertama yang belum selesai dan tidak terblokir.
2. Baca work order checklist, komentar issue, dan handoff lokal terbaru. Gunakan
   [`WORK-ORDER-TEMPLATE.md`](WORK-ORDER-TEMPLATE.md) untuk menyiapkan sesi berikutnya.
3. Sebelum menjalankan ulang langkah, cocokkan bukti sebelumnya dengan revision/commit, path
   yang berubah, versi fixture, database, dan scope browser yang dicatat. Pertahankan PASS lama
   bila bukti masih relevan; ulangi hanya jika implementasi/test/konfigurasi/fixture terkait
   berubah, state test hilang/berubah, bukti sebelumnya gagal, atau acceptance meminta retest.
   Jika bukti tidak mencatat revision atau scope yang cukup untuk menilai relevansinya, tandai
   `BLOCKED`/perlu validasi bukti, jangan menganggapnya otomatis valid atau mengulang seluruh
   checklist.
4. Jalankan perintah deterministik pada satu scope. Gunakan `agent-browser` hanya untuk langkah
   visual/manual yang tidak terwakili suite, dengan session bernama sesuai work order.
5. Perbarui checklist issue dengan hasil dan bukti, lalu tambahkan handoff ringkas berisi status,
   perubahan, verifikasi, batas risiko, dan next. Jangan menandai langkah PASS dari screenshot
   saja atau dari laporan agent tanpa pemeriksaan supervisor.

### Status langkah

- `PASS`: aksi dan hasil sesuai expected result, bukti tersimpan/ditautkan, dan state dapat
  diverifikasi.
- `FAIL`: aksi berhasil dijalankan tetapi hasil aktual menyimpang; catat defect dan hentikan
  langkah berisiko berikutnya.
- `BLOCKED`: prasyarat, environment, role, fixture, atau bukti tidak memadai untuk menjalankan
  atau menilai langkah.
- `NOT_RUN`: belum dijalankan; tidak memberi klaim lulus/gagal.
- `NOT_AVAILABLE`: kemampuan yang dibutuhkan belum ada dalam aplikasi; jangan mensimulasikan
  perubahan data untuk memaksakan hasil.

### Executor, biaya model, dan isolasi

- Pilih satu executor di work order: CLI lokal, AGY, subagent Codex, atau pelaksana manusia.
- CLI menjalankan suite deterministik tanpa model. AGY/subagent bersifat opsional untuk menulis
  atau mendiagnosis test; catat alasan pemilihan, provider/model, scope, dan timeout. Pilih AGY
  bila alasan penghematan kuota Codex atau manfaatnya nyata. Supervisor tetap memeriksa diff,
  output, bukti, dan status issue secara independen.
- Jangan menjalankan beberapa UAT yang berbagi database, fixture, browser/session, cache, atau
  direktori output secara paralel. Paralel hanya untuk persiapan terisolasi dengan worktree,
  schema/fixture, session, cache, dan artefak yang terpisah. Eksekusi acceptance #11–#13 tetap
  serial.
- Simpan keputusan, work order, hasil, dan handoff dalam Git/issue; jangan menyimpan kredensial,
  cookie, token, data personal, atau dump database.

Paket ini memisahkan UAT berdasarkan peran dan risiko. Setiap eksekusi memakai data anonim,
session browser tersimpan, dan bukti di luar repository. UAT tidak boleh dijalankan pada
production sebelum backup/restore drill dan keputusan kebijakan disetujui.

## Urutan

1. Baca `MATRIX-ROLE.md` dan `DECISIONS.md`.
2. Siapkan data anonim dari `templates/karyawan-template.csv` melalui dry-run.
3. Jalankan checklist per role; satu sesi browser mengikuti scope `99` saja.
4. Catat setiap temuan di `DEFECT-LOG.md` dan ulangi skenario setelah perbaikan.
5. Lengkapi `UAT-SIGNOFF.md` hanya setelah owner, severity, bukti, dan keputusan tercatat.

Untuk payroll, jalankan juga FIN-05A dan FIN-05B pada checklist finance setelah
komponen gaji tersedia. Status controlled local UAT tidak menggantikan persetujuan
policy pada FIN-05C dan FIN-06.

## Provision fixture lokal

Seeder fixture berada di `development/scripts/uat/ProvisionUatFixtures.php`. Mode default tidak menulis database:

```text
php development/scripts/uat/ProvisionUatFixtures.php --dry-run
```

Apply hanya boleh dilakukan pada database localhost dan otomatis membuat backup sebelum transaksi:

```text
php development/scripts/uat/ProvisionUatFixtures.php --apply --confirm=UAT-LOCAL-APPLY
```

Fixture bersifat sintetis, non-anggota (`noAnggota = NULL`), idempotent, dan dibuat dalam satu transaksi.
Password dibuat acak, tidak dicetak, dan disimpan di luar repository. Jangan menjalankan apply pada
production atau memindahkan file kredensial ke repository.

## Akun dan browser

- Admin development: gunakan session `development/tests/browser/.auth/admin.json` melalui
  `development/scripts/browser/Use-AdminSession.ps1`.
- Jangan menulis kredensial, cookie, token, password, foto, atau data pribadi ke artefak.
- Role tanpa akun/fixture resmi dicatat **blocked**, bukan dipaksa dengan mengubah data anggota.
- Visual wajib memakai `agent-browser` pada `1440x900`, `1024x768`, `390x844`, dan `360x800`.

## Batas keputusan

Payroll final tetap **OFF** sampai formula, rate, masking, cutoff, dan parallel run disetujui
oleh HR, Bendahara, dan Ketua. Import juga harus dry-run dan idempotent; jangan membuat anggota
koperasi otomatis ketika `noAnggota` kosong.

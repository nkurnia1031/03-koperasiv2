# Paket UAT KJPPT

Status: **disiapkan, belum menjadi persetujuan go-live**.

## Runner deterministik dan resume checklist pilot #11–#13

Playwright menjadi jalur pass/fail utama untuk langkah yang dapat diulang secara deterministik.
Runner khusus ada di `development/playwright.uat.config.js`, suite berada di
`development/tests/uat/`, dan command-nya `npm --prefix development run uat:playwright`. Runner
memakai dependency Playwright yang sudah ada, membatasi target ke HTTP localhost, berjalan serial
dengan satu worker dan tanpa retry, serta menulis artefak ke direktori UAT terpisah. Runner tidak
menyalakan app Laragon. Di Windows, Playwright berjalan melalui Node.js lokal dan tidak
memerlukan WSL.

Pada 2026-10-17 pengguna membuka kembali penyiapan suite Playwright. Pekerjaan dimulai dari
checklist #11 sesuai urutan dependensi; #12–#13 menunggu #11. Suite #11 dan work order ada di
`development/tests/uat/payroll-components-28b.spec.js` dan `WORK-ORDER-11.md`. UAT #11 belum
dijalankan; prasyaratnya mencakup schema disposable dengan data sintetis saja serta session role-valid.
Penyiapan dan penemuan test bukan bukti acceptance. Suite browser lama dan command-nya tetap
dipertahankan.

Gunakan route relatif tanpa slash awal agar path subfolder Laragon tetap terjaga. Playwright
menangani pemeriksaan deterministik; jangan menambahkan langkah agent/model sebagai gerbang
pass/fail.

### Manual fallback: tiket dan izin wajib

Pertimbangkan tes manual kontekstual hanya jika hasil Playwright terasa janggal, konteks perjalanan
pengguna belum tercakup assertion, atau pertanyaan visual/interaksi membutuhkan penilaian manusia.
Kegagalan Playwright tidak otomatis mengizinkan tes manual.

Setiap tes manual harus punya satu tiket GitHub khusus yang memuat alasan, skenario, actor/role,
prasyarat, hasil yang diharapkan, data dan browser scope, langkah, bukti, cleanup, serta kondisi
berhenti. Sebelum tiket tersebut dijalankan, minta dan catat izin eksplisit pengguna untuk tiket
itu. Pembuatan tiket atau izin untuk tes lain tidak cukup. Tanpa izin, statusnya
`AWAITING_USER_APPROVAL` / `NOT_RUN` dan tidak ada interaksi manual yang dijalankan. Jika disetujui,
gunakan `agent-browser` hanya untuk langkah yang dicakup tiket.

Penyiapan suite Playwright dibuka kembali untuk checklist #11; jalankan checklist secara serial
#11 → #12 → #13 karena menggunakan database, session, dan state aplikasi bersama. Persiapan suite
#11 hanya menggunakan mode discovery dan tidak membuka browser, menghitung payroll, atau mengubah
database. Manual tetap memerlukan issue khusus dan izin eksplisit pengguna untuk issue itu sebelum
interaksi.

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
4. Untuk pilot #11–#13, jalankan Playwright deterministik pada satu scope setelah prasyaratnya
   siap. Jika hasilnya menyisakan gap visual atau perjalanan pengguna yang perlu penilaian manusia,
   buat tiket khusus dan tunggu izin eksplisit untuk tiket itu sebelum memakai `agent-browser`.
   Scope lain tetap mengikuti prosedur browser yang tertulis pada work order masing-masing.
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
- Untuk pilot #11–#13, gunakan assertion Playwright pada `1440x900`, `1024x768`, `390x844`, dan
  `360x800`. Pemeriksaan visual manual memakai `agent-browser` hanya jika hasil Playwright
  menunjukkan kebutuhan tersebut, melalui issue tersendiri dan izin eksplisit pengguna.

## Batas keputusan

Payroll final tetap **OFF** sampai formula, rate, masking, cutoff, dan parallel run disetujui
oleh HR, Bendahara, dan Ketua. Import juga harus dry-run dan idempotent; jangan membuat anggota
koperasi otomatis ketika `noAnggota` kosong.

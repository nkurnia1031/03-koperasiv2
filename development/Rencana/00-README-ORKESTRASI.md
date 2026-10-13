# Orkestrasi Pengembangan Workspace HRD

Dokumen ini adalah pintu masuk seluruh agent. Baca file ini, `01-KONTRAK-BERSAMA.md`, lalu hanya file modul yang ditugaskan. Jangan membaca semua rencana sekaligus.

## Tujuan akhir

Menambahkan workspace **Kelola HRD** ke aplikasi koperasi yang sudah berjalan. Akun management
nonanggota dapat memperoleh akses administratif Koperasi dan/atau HRIS sesuai permission. Akun
anggota koperasi tidak boleh menjadi karyawan HRIS karena konflik kepentingan. Data identitas
tetap dipakai melalui satu sumber, sedangkan keanggotaan dan hubungan kerja dipisahkan tegas.

Implementasi adalah modular monolith pada aplikasi PHP 8.2/MVC kustom/BladeOne/MySQL/Phinx yang ada. Jangan mengganti framework, membuat SPA baru, atau memindahkan modul koperasi.

## Status implementasi aktual (12 Agustus 2026)

Status kanonis terbaru kebutuhan dan gap terhadap PDF berada di
`PDF-AUDIT-FINAL-2026-08-16.md`. `PDF-CROSSCHECK-2026-08-11.md` tetap disimpan sebagai riwayat.
Istilah **selesai** hanya berarti acceptance criteria tahap
tersebut lulus; **vertical slice** berarti alur dasar tersedia tetapi belum production-ready.

- Fondasi `02`, koreksi `04A`, demo karyawan `04B`, master organisasi `04C`, workspace `06`,
  dan baseline integrasi `90` sudah selesai pada scope masing-masing.
- Dokumen `03` dan `04` adalah kontrak induk historis yang diteruskan oleh `04B`/`04C`; agent
  tidak boleh mengulang implementasinya hanya karena status lama di bagian riwayat.
- `05` tersedia untuk workflow, audit, notifikasi, dan sinkronisasi keputusan domain. UI
  konfigurasi workflow dan scope organisasi approver masih parsial.
- `07` masih parsial. Webcam dan GPS wajib, geofence, waktu server, jam efektif,
  keterlambatan, dan pulang cepat tersedia; QR signed/expiry, koreksi+approval, monitor admin,
  retention foto, serta sinkronisasi semua status non-hadir belum selesai.
- `08`, `09`, `10`, `12`, dan `13` mempunyai vertical slice fungsional. Gap production/UAT
  tetap mengikuti dokumen modul dan crosscheck PDF.
- `11` masih payroll draft. BPJS, TER PPh21 Januari-November, dan potongan kekurangan jam
  sudah configurable serta diaudit. Rekonsiliasi PPh21 Desember, finalisasi, slip PDF,
  pinjaman/kasbon, dan transfer bank belum tersedia.
- `21` menambahkan payroll berbasis jam, kalender libur lokal, lembur/klaim periode berikutnya,
  dan snapshot. `22` adalah rencana lanjutan untuk review serta penyesuaian payroll sebelum
  approval Bendahara/Pimpinan; belum ada implementasi kode dari rangkaian ini.
- Redesign `14A`-`14C` selesai pada scope-nya; `14D` mempunyai vertical slice; acceptance visual
  utama `14E` sudah diverifikasi dengan `agent-browser`; `14F` sedang berjalan dan masih parsial.
  Setelah `14F`, jalankan fondasi akses dinamis `16A`–`16G`, lalu `14G`, `14H`, `99`.
- Browser test adalah bukti tambahan, bukan pengganti unit/integration/UAT. Cakupannya masih
  terbatas dan dilanjutkan per scope rencana sesuai `15-BROWSER-TEST-PER-MODUL.md`. Pemeriksaan browser
  dan visual wajib memakai `agent-browser`, memuat session login yang sudah tersimpan, dan hanya
  login ulang dengan akun pada `development/AkunDemo.md` ketika session tersebut kedaluwarsa.

## Catatan eksekusi redesign 12 Agustus 2026

Untuk sesi ini, rangkaian `14A`-`14H` dijalankan berurutan dan seluruhnya sudah selesai pada
scope visual/regresi masing-masing. Urutan ini sengaja menempatkan `14G` dan `14H` sebelum
tahap 15/16 sesuai instruksi user. Jangan mengulang tahap 14 hanya karena paragraf riwayat
  di bawah belum diperbarui; lihat `development/Rencana/14-README-ORKESTRASI-REDESIGN.md`, handoff 14E-14H,
  serta `development/Rencana/UAT/HANDOFF-99.md`. Tahap 99 sudah menyiapkan paket UAT, runbook, dan fixture
  role lokal, tetapi keputusan production tetap NO-GO sampai restore drill, policy payroll,
  UAT role-by-role, dan parallel run disetujui.

## Sumber brief

- `development/ref/Super App Karywan KJPPT.pdf`: sumber kebutuhan utama.
- `development/ref/lembur.pdf`: referensi visual lembur; karena berbasis gambar, jangan menebak field yang tidak terbaca.
- `development/ref/Trip_Settlement_REQ202604150130_0000038541.pdf`: referensi informasi dan rekap settlement perjalanan dinas.
- `development/Rencana/Revisi-Dinas-Lembur.md`: revisi client 10 Agustus 2026 untuk Dinas reimbursement manual, SPKL Lembur, approval terbaru, limit lembur 60 jam/bulan configurable, dan integrasi payroll/tagihan.

Jika brief bertentangan dengan kontrak pada `01-KONTRAK-BERSAMA.md`, kontrak bersama menang. Catat konflik di handoff untuk UAT.

## Urutan dan paralelisasi

```text
02 Fondasi Modul -> 03 Identitas/RBAC
  -> 04A Koreksi Runtime -> 04B Demo Tambah Karyawan -> 04C Master Organisasi
  -> 05 Workflow Approval -> penyelesaian 06 Workspace/Navigasi
  -> 07 Absensi -> 09 Lembur --------------------------------+
  -> 08 Cuti/Izin --------------------------------------------+-> 11 Payroll
  -> 10 Perjalanan Dinas -------------------------------------+

07..11 -> 12 Dashboard/Laporan
06..12 -> 13 ESS
seluruh modul -> 90 Integrasi/Regresi
  -> 14A Audit -> 14B Design System -> 14C Shell HRIS
  -> 14D HRIS Karyawan -> 14E HRIS Admin
  -> 14F Koperasi Anggota
  -> 16A Audit Akses -> 16B RBAC -> 16C Runtime -> 16D UI -> 16E Migrasi -> 16F Regresi
  -> 16G Sentralisasi route catalog
  -> 14G Koperasi Admin
  -> 14H Regresi Visual -> 99 UAT/Rollout
```

Urutan terdekat yang aman:

1. `04A` selesai; jangan mengulang kecuali test regresinya gagal.
2. Jalankan `04B`, lalu berhenti dan lakukan demo tambah karyawan.
3. Jalankan `04C`, kemudian `05` (fondasi selesai; integrasi domain dilakukan pada modul terkait).
4. Tahap `06` fondasi selesai; lanjutkan modul `07`–`13` sesuai dependency.
5. Setelah `90`, jalankan `14A`–`14F`, lalu `16A`–`16G`, lanjutkan `14G`, `14H`, dan `99`.
6. Untuk payroll, jalankan `21A`–`21G` terlebih dahulu, lalu `22A`–`22G` secara serial.
   Rangkaian `22` harus selesai dan disetujui UAT sebelum finalisasi payroll diaktifkan.

Rangkaian akses dinamis memiliki tindak lanjut `16G-MIGRASI-LINK-KE-ROUTE-CATALOG.md` setelah
baseline `16F`. Tahap ini wajib selesai sebelum `14G`, `14H`, dan UAT final karena `Link.php`
masih memiliki format route legacy dan tidak boleh menjadi sumber keputusan permission permanen.

## Protokol agent

### Mode eksekusi sementara

AGY saat ini bukan default. Agent utama mengerjakan rencana secara langsung. AGY hanya dipakai bila
agent utama menilai delegasi tersebut lebih efektif/efisien untuk scope yang jelas, atau user
memintanya secara eksplisit; alasan pemilihan harus dicatat pada work order/handoff. Aturan detailnya ada di
`development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`.

Kebijakan ini hanya mengubah cara delegasi kerja. Graphify, `agent-browser`, ownership file,
lint, test, review diff, dan verifikasi tetap wajib.

### Orkestrasi AGY

Aturan rinci penggunaan Google Antigravity CLI (`agy`), pemilihan model, paralelisasi aman,
isolasi worktree, dan format handoff berada di
`development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`. Agent wajib membacanya sebelum menjalankan AGY.

Default project: satu AGY implementer dengan `gemini-3.7-flash-high`. AGY kedua dengan
`gemini-3.1-pro-high` hanya dipakai sebagai reviewer read-only untuk scope berisiko atau kompleks.
Paralel menghemat waktu tunggu, bukan total token, sehingga scope kecil tetap dikerjakan serial.
Paralel implementasi hanya boleh pada worktree terpisah dengan `owned_paths` yang tidak tumpang
tindih. Migration, deployment, integrasi, dan verifikasi akhir selalu serial. Jika ragu, jalankan
serial.

1. Gunakan satu Git worktree dan branch per file rencana: `feature/hrd-<nama-modul>`.
2. Sebelum membaca source, jalankan perintah Graphify dari file tugas. Jika graph tidak ada, ikuti `AGENTS.md` untuk membangunnya.
3. Baca maksimal 8–12 source file yang dikembalikan Graphify. Jangan membaca `GRAPH_REPORT.md` penuh kecuali query tidak cukup.
4. Periksa dirty worktree. Jangan menghapus, memformat massal, atau menimpa perubahan yang tidak dibuat agent.
5. Ubah hanya `owned_paths`. Bila butuh kontrak baru di luar ownership, berhenti mengubah area itu dan tulis proposal pada handoff.
6. Gunakan `apply_patch` untuk perubahan manual. Jangan menulis file melalui script ad-hoc.
7. Buat migration Phinx reversible dan tidak bergantung pada data dummy produksi.
8. Jalankan verifikasi modul dan `graphify update .` sebelum handoff.
9. Jangan commit `vendor/`, cache Blade, upload pengujian, dump database, atau kredensial.

## Aturan file pusat

Agent modul dilarang mengubah:

- `Link.php`;
- `index.php`;
- `views/Layout/html.blade.php`;
- `views/Layout/sidebar/*.blade.php`;
- controller/model koperasi lama, kecuali file tugas menyebut pengecualian eksplisit.

Modul mendaftarkan route, menu, dan permission melalui `app/HRD/Modules/<Module>/module.php`. Hanya agent `90` yang memasang registry tersebut ke file pusat. Pengecualian satu kali diberikan kepada agent `04A` untuk memperbaiki runtime yang telanjur terpasang di `index.php`, layout/sidebar HRD, dan adapter terkait. Setelah `04A`, file pusat kembali menjadi milik agent `90`.

Untuk rangkaian redesign, pengecualian file pusat hanya berlaku sesuai ownership eksplisit:
`14C` memiliki shell/sidebar HRIS, `14F` sidebar anggota, `14G` sidebar Admin, dan `14H`
integrasi visual akhir. Agent tersebut tidak boleh mengubah routing, session, permission, atau
business logic ketika menyentuh layout.

Untuk rangkaian akses dinamis, `16C` mendapat ownership terbatas atas dispatcher/registry dan
`16E` atas migrasi metadata `Link.php`/menu. Agent lain pada rangkaian 16 dilarang mengubah file
pusat kecuali ownership file tahapnya menyebutkan secara eksplisit.

## Definition of done per agent

- Seluruh acceptance criteria file tugas lulus.
- Tidak ada SQL exception mentah ke pengguna.
- Endpoint mutasi memeriksa method, CSRF, permission, dan validasi backend.
- Migration `up/down/up` lulus pada database pengujian.
- PHP yang berubah lolos `php -l`; test modul lulus.
- Tidak ada file di luar ownership yang berubah tanpa alasan dan persetujuan integrator.
- Graphify diperbarui dan handoff dibuat.

## Format handoff wajib

```markdown
## Handoff <nama-modul>
- Branch/worktree:
- Commit:
- Depends on commit:
- File dibuat/diubah:
- Migration dan urutan:
- Route/permission/event baru:
- Test yang dijalankan + hasil:
- Keputusan/assumption:
- Risiko atau UAT tersisa:
- Perubahan di luar owned_paths: tidak ada / jelaskan
```

Agent integrasi menolak handoff tanpa test result atau dengan perubahan file pusat yang tidak diizinkan.
## Pre-production hardening 17

Setelah integrasi akses/redesign, jalankan `17A → 18A → 18B → 18C → 18D → 18E → 18F → 17F`
sebelum UAT production. Tahap 17A wajib membuktikan backup/restore; rangkaian 18 menggantikan
Driver.js dengan panduan screenshot teranotasi; upload file aplikasi dilakukan manual melalui FTP/File Manager
dan rollback file; dashboard readiness harus jujur terhadap gap PDF/UAT. Agent menjalankan Graphify
dan browser/visual memakai `agent-browser` sesuai `AGENTS.md`.

## Penggantian Driver.js dan panduan pengguna

Rangkaian 17B-17C tidak lagi menjadi jalur eksekusi. Ikuti `development/Rencana/18-README-ORKESTRASI-PANDUAN-PENGGUNA.md`:

```text
18A audit -> 18B screenshot/anotasi SVG -> 18C halaman panduan
-> 18D copy status demo -> 18E hapus Driver.js -> 18F regresi/handoff
```

Screenshot mentah tidak boleh langsung dipublikasi. Asset final harus disanitasi, diberi panah atau
kotak SVG statis, memiliki alt text, dan diuji dengan `agent-browser` pada desktop/mobile.

Status terbaru 14 Agustus 2026: modul Panduan HRIS sudah memiliki daftar, pencarian, detail,
navigasi sebelumnya/berikutnya, permission `hrd.guide.view`, dan migration `20260814010000`. Browser
smoke desktop/mobile lulus. Screenshot produksi yang dianotasi masih menjadi pekerjaan `18B`;
karena itu `18F` dan `17F` belum boleh ditandai selesai hanya berdasarkan halaman
placeholder.

## Redesign Koperasi berbasis alur dan data — tahap 19

Tahap `14F` dan `14G` telah menyelesaikan pemolesan visual dasar, tetapi bukan audit ulang
alur/data Koperasi. Inisiatif berikutnya memakai
`development/Rencana/19-README-ORKESTRASI-REDESIGN-KOPERASI.md`:

```text
19A audit -> 19B fondasi UX/shell -> 19C schema gate
-> 19D onboarding/profil -> 19E Simpanan/SHU -> 19F Umroh
-> 19G dokumen -> 19H operasional Admin -> 19I regresi/UAT
```

Perubahan schema pada tahap 19 bukan kewajiban redesign. Schema hanya boleh berubah setelah
19A membuktikan kebutuhan state pengguna dan 19C meluluskan backfill, rekonsiliasi, serta
rollback. Tahap visual lain tetap dilarang mengubah formula, saldo, histori, atau permission.

## Management komponen gaji — tahap 20

Rencana `20A–20F` menambahkan pengelolaan komponen gaji tanpa mengaktifkan payroll final
atau mengubah histori payroll secara diam-diam:

```text
20A audit/schema -> 20B master komponen/level -> 20C assignment karyawan
-> 20D integrasi calculator/snapshot -> 20E UI Admin -> 20F regresi/UAT/handoff
```

Mulai dari `development/Rencana/20-README-ORKESTRASI-KOMPONEN-GAJI.md`. Gaji pokok, tunjangan jabatan,
dan tunjangan transport menggunakan level bertanggal efektif. BPJS, Jamsostek, dan
komponen lain menggunakan nominal per karyawan; tiga nominal terpopuler hanya quick choice,
bukan pembatas input custom. `fixed_allowance`/`other_allowance` lama tetap legacy sampai
mapping disetujui UAT. Tahap 20 tidak boleh mengubah `Link.php`, memindahkan data koperasi,
atau memasukkan tarif pajak/BPJS/Jamsostek ke source code.

## Alur komponen gaji end-to-end — tahap 27

Kontrak awal dan implementasi tahap 27 dirinci di
`development/Rencana/26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md` dan
`development/Rencana/27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md`. Keputusan terbaru dan draft
revisi ada di dokumen tahap 28 di bawah. Tahap 27 memperbarui alur 20 menjadi
katalog/assignment terlindungi, kalkulasi dari sumber tervalidasi, revisi snapshot
immutable, jejak di review/slip, lalu regresi dan UAT. Tahap 27A–27E selesai; issue #9 CLOSED.
Parent #4 tetap terbuka sebagai payung dan progress ledger. Handoff terkini:
`development/Rencana/HANDOFF-20261013-PAYROLL-COMP-27E-UAT.md`.

### Revisi operasional komponen gaji — tahap 28

Keputusan revisi berada di
`development/Rencana/28-KEPUTUSAN-REVISI-ALUR-KOMPONEN-GAJI.md`; draft implementasi ada di
`development/Rencana/28-SPEC-REVISI-ALUR-KOMPONEN-GAJI.md`. Perubahan mencakup arsip semua
komponen non-default, toggle global tiga default selain Gaji Pokok, edit langsung Admin dan
Bendahara dengan audit, adjustment satu periode berbasis komponen, serta BPJS manual dengan
PPh21 otomatis. Spec dipublikasikan ke issue #4 dengan label `ready-for-agent` setelah seam
test disetujui. Tahap to-tickets menunggu persetujuan cakupan, granularitas, dan dependency.

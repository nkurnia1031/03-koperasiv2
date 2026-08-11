# Orkestrasi Pengembangan Workspace HRD

Dokumen ini adalah pintu masuk seluruh agent. Baca file ini, `01-KONTRAK-BERSAMA.md`, lalu hanya file modul yang ditugaskan. Jangan membaca semua rencana sekaligus.

## Tujuan akhir

Menambahkan workspace **Kelola HRD** ke aplikasi koperasi yang sudah berjalan. Satu akun dapat memiliki akses ke workspace koperasi, HRD, atau keduanya. Data identitas yang sama dipakai ulang, sedangkan data keanggotaan koperasi dan hubungan kerja tetap menjadi domain terpisah.

Implementasi adalah modular monolith pada aplikasi PHP 8.2/MVC kustom/BladeOne/MySQL/Phinx yang ada. Jangan mengganti framework, membuat SPA baru, atau memindahkan modul koperasi.

## Status implementasi aktual (12 Agustus 2026)

Status kanonis kebutuhan dan gap terhadap PDF berada di
`PDF-CROSSCHECK-2026-08-11.md`. Istilah **selesai** hanya berarti acceptance criteria tahap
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
- Redesign `14A`-`14C` selesai pada scope-nya; `14D` mempunyai vertical slice; `14E` dan
  `14F` masih parsial. Urutan berikutnya: tutup acceptance `14E/14F`, lalu `14G`, `14H`, `99`.
- Browser test adalah bukti tambahan, bukan pengganti unit/integration/UAT. Cakupannya masih
  terbatas dan dilanjutkan per modul sesuai `15-BROWSER-TEST-PER-MODUL.md`. Pemeriksaan browser
  dan visual wajib memakai `agent-browser`, memuat session login yang sudah tersimpan, dan hanya
  login ulang dengan akun pada `AkunDemo.md` ketika session tersebut kedaluwarsa.

## Sumber brief

- `ref/Super App Karywan KJPPT.pdf`: sumber kebutuhan utama.
- `ref/lembur.pdf`: referensi visual lembur; karena berbasis gambar, jangan menebak field yang tidak terbaca.
- `ref/Trip_Settlement_REQ202604150130_0000038541.pdf`: referensi informasi dan rekap settlement perjalanan dinas.
- `Rencana/Revisi-Dinas-Lembur.md`: revisi client 10 Agustus 2026 untuk Dinas reimbursement manual, SPKL Lembur, approval terbaru, limit lembur 60 jam/bulan configurable, dan integrasi payroll/tagihan.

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
  -> 14F Koperasi Anggota -> 14G Koperasi Admin
  -> 14H Regresi Visual -> 99 UAT/Rollout
```

Urutan terdekat yang aman:

1. `04A` selesai; jangan mengulang kecuali test regresinya gagal.
2. Jalankan `04B`, lalu berhenti dan lakukan demo tambah karyawan.
3. Jalankan `04C`, kemudian `05` (fondasi selesai; integrasi domain dilakukan pada modul terkait).
4. Tahap `06` fondasi selesai; lanjutkan modul `07`–`13` sesuai dependency.
5. Setelah `90`, jalankan `14A` sampai `14H` satu tahap per agent, kemudian `99`.

## Protokol agent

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

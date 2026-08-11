# Orkestrasi Pengembangan Workspace HRD

Dokumen ini adalah pintu masuk seluruh agent. Baca file ini, `01-KONTRAK-BERSAMA.md`, lalu hanya file modul yang ditugaskan. Jangan membaca semua rencana sekaligus.

## Tujuan akhir

Menambahkan workspace **Kelola HRD** ke aplikasi koperasi yang sudah berjalan. Satu akun dapat memiliki akses ke workspace koperasi, HRD, atau keduanya. Data identitas yang sama dipakai ulang, sedangkan data keanggotaan koperasi dan hubungan kerja tetap menjadi domain terpisah.

Implementasi adalah modular monolith pada aplikasi PHP 8.2/MVC kustom/BladeOne/MySQL/Phinx yang ada. Jangan mengganti framework, membuat SPA baru, atau memindahkan modul koperasi.

## Status implementasi aktual (9 Agustus 2026)

- Tahap `02` dan sebagian `03`/`04` sudah menghasilkan kernel, schema, repository, dan service.
- Koreksi runtime `04A` selesai: halaman/API/redirect dipisahkan, dispatcher menangani permission/method/CSRF, dan menu publik hanya Dashboard HRD serta Karyawan.
- Vertical slice `04B` selesai: pembuatan akun non-anggota, linking akun lama, dan redirect login/OTP HRD sudah tersedia.
- Profil/detail/edit karyawan, assignment jadwal awal, BPJS, rekening, komponen dasar, dan ID Card sudah tersedia. Tahap `04` masih belum selesai untuk CRUD organisasi lengkap, histori assignment, archive, dan restore.
- Tahap `05` fondasi dan hardening sinkronisasi selesai: migration workflow/audit/notifikasi/outbox,
  state machine, endpoint, serta handler transaksional Cuti/Lembur/Perjalanan Dinas tersedia.
  Konfigurasi workflow melalui UI dan scope organisasi approver masih tersisa. Tahap `06` fondasi selesai: switch,
  fallback permission, preferensi workspace, audit perpindahan, dan dashboard shell tersedia;
  pemasangan final pada layout/login pusat tetap milik integrator `90`. Tahap `07` kini memiliki
  kalkulator absensi murni, validasi hari kerja/libur, dan batas akurasi GPS; QR signed, koreksi,
  monitor admin, dan integrasi Cuti/Lembur masih tersisa.
- `04C` selesai: CRUD master organisasi, archive/restore, assignment bertanggal efektif, histori assignment, dan menu Organisasi sudah tersedia. Modul `07` memiliki vertical slice PDF KJPPT yang diperkuat: QR statis, selfie webcam, GPS wajib, geofence terkonfigurasi, kalkulasi murni, validasi hari kerja/libur, terlambat/pulang cepat, dan ringkasan. QR signed, koreksi/approval, admin monitor, dan integrasi modul lain belum selesai.
- Tahap `08` vertical slice selesai: jenis cuti, policy, saldo dengan reservasi, kalkulasi hari kerja, pengajuan/pembatalan pending, workflow submission, endpoint, UI ESS, dan sinkronisasi keputusan/saldo tersedia. Izin khusus, lampiran, dan scope admin masih tersisa.
- Tahap `09` vertical slice selesai: rule lembur bertanggal efektif, bukti actual dari absensi, kalkulator configurable, pengajuan/pembatalan pending, workflow submission, endpoint, dan UI ESS tersedia. Finalisasi amount setelah approval, payroll lock, PDF, dan DTO Payroll masih tersisa.
- Tahap `10` vertical slice selesai: aggregate perjalanan, pengajuan ESS, workflow submission, settlement expense, kalkulator payable/refundable, endpoint, UI, dan status pasca-approval tersedia. Verifikasi finance, receipt/PDF, dan payroll claim masih tersisa.
- Tahap `11` fondasi payroll draft selesai: component/policy/period/payroll/detail/snapshot, kalkulator traceable, endpoint, dan UI tersedia. Finalisasi, BPJS/PPh21, input sumber yang approved, slip PDF, dan transfer tetap feature-flag off hingga UAT.
- Tahap `12` vertical slice selesai dan telah diintegrasikan pada `90`: dashboard operasional,
  laporan absensi bounded, permission reporting, generator XLSX aman, serta download file XLSX
  tersedia. PDF dan scope organisasi detail masih tersisa.
- Tahap `13` vertical slice selesai: beranda pribadi mobile-first, guard actor→employee,
  ringkasan absensi/cuti/pengajuan, approval, notifikasi, dan status payroll tanpa nominal
  tersedia. Form/mutasi tetap dimiliki modul domain; slip/attachment terotorisasi dan
  integrasi keputusan approval final tersedia; slip dan attachment terotorisasi masih tersisa.
- Tahap `90` baseline integrasi selesai: bootstrap HRD fail-safe, respons HTML/JSON/file,
  workspace-aware login, navigasi berbasis permission, batas member eksplisit, dan regresi
  aplikasi telah diuji. Hardening sinkronisasi approval selesai pada 9 Agustus 2026. Payroll
  draft tetap tidak boleh diperlakukan sebagai payroll final.
- Tahap `14A` audit redesign selesai pada 9 Agustus 2026: skill
  `redesign-existing-projects` dipin, baseline UI dan ownership `14B-14H` tersedia, dan UI
  produksi belum diubah. Tahap `14B` juga selesai: token visual, komponen additive, helper
  state form/loading, preview internal, dan contract test tersedia tetapi belum dihubungkan
  ke layout produksi. Tahap `99` ditunda sampai handoff visual `14H` lulus.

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

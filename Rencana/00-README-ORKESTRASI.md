# Orkestrasi Pengembangan Workspace HRD

Dokumen ini adalah pintu masuk seluruh agent. Baca file ini, `01-KONTRAK-BERSAMA.md`, lalu hanya file modul yang ditugaskan. Jangan membaca semua rencana sekaligus.

## Tujuan akhir

Menambahkan workspace **Kelola HRD** ke aplikasi koperasi yang sudah berjalan. Satu akun dapat memiliki akses ke workspace koperasi, HRD, atau keduanya. Data identitas yang sama dipakai ulang, sedangkan data keanggotaan koperasi dan hubungan kerja tetap menjadi domain terpisah.

Implementasi adalah modular monolith pada aplikasi PHP 8.2/MVC kustom/BladeOne/MySQL/Phinx yang ada. Jangan mengganti framework, membuat SPA baru, atau memindahkan modul koperasi.

## Status implementasi aktual (8 Agustus 2026)

- Tahap `02` dan sebagian `03`/`04` sudah menghasilkan kernel, schema, repository, dan service.
- Koreksi runtime `04A` selesai: halaman/API/redirect dipisahkan, dispatcher menangani permission/method/CSRF, dan menu publik hanya Dashboard HRD serta Karyawan.
- Vertical slice `04B` selesai: pembuatan akun non-anggota, linking akun lama, dan redirect login/OTP HRD sudah tersedia.
- Profil/detail/edit karyawan, assignment jadwal awal, BPJS, rekening, komponen dasar, dan ID Card sudah tersedia. Tahap `04` masih belum selesai untuk CRUD organisasi lengkap, histori assignment, archive, dan restore.
- Tahap `05` belum dikerjakan. Tahap `06` masih **partial demo**.
- `04C` belum selesai. Modul `07` sudah memiliki vertical slice PDF KJPPT: QR statis, selfie, geofence terkonfigurasi, kalkulasi jadwal, terlambat/pulang cepat, dan ringkasan. QR dinamis, koreksi/approval, kalender, admin monitor, dan integrasi modul lain belum selesai.

## Sumber brief

- `ref/Super App Karywan KJPPT.pdf`: sumber kebutuhan utama.
- `ref/lembur.pdf`: referensi visual lembur; karena berbasis gambar, jangan menebak field yang tidak terbaca.
- `ref/Trip_Settlement_REQ202604150130_0000038541.pdf`: referensi informasi dan rekap settlement perjalanan dinas.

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
seluruh modul -> 90 Integrasi/Regresi -> 99 UAT/Rollout
```

Urutan terdekat yang aman:

1. `04A` selesai; jangan mengulang kecuali test regresinya gagal.
2. Jalankan `04B`, lalu berhenti dan lakukan demo tambah karyawan.
3. Jalankan `04C`, kemudian `05`.
4. Selesaikan `06`; lanjutkan modul `07`–`13` sesuai dependency.
5. Jalankan `90`, kemudian `99`.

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

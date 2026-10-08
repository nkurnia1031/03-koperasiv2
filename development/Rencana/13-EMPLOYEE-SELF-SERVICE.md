# Employee Self-Service (ESS)

> Status: **vertical slice beranda pribadi selesai (8 Agustus 2026)**. Route HTML/API,
> guard actor-ke-karyawan, ringkasan absensi/cuti/pengajuan, approval, notifikasi, dan status
> payroll pribadi tersedia. ESS tidak membuat mutasi bisnis atau schema transaksi baru; form,
> kamera/GPS, dan pembatalan tetap milik modul domain. Attachment terotorisasi, koreksi
> absensi dan slip payroll final tetap menjadi pekerjaan hardening/UAT. Integrasi keputusan
> approval final ke Cuti, Lembur, dan Perjalanan Dinas selesai pada 9 Agustus 2026.

`depends_on: [06-WORKSPACE-SWITCH-DAN-NAVIGASI, 07-ABSENSI-DAN-JADWAL-KERJA, 08-CUTI-DAN-IZIN, 09-LEMBUR, 10-PERJALANAN-DINAS-DAN-SETTLEMENT, 11-PAYROLL-DAN-SLIP-GAJI]`

## Hasil akhir

Karyawan memperoleh portal mobile-first untuk profil kerja, absensi, pengajuan, approval yang menjadi tugasnya, notifikasi, riwayat, dan slip gaji sendiri tanpa melihat data karyawan lain.

## Graphify dan konteks

```powershell
graphify query "sidebar Anggota Profil mobile Blade views TabunganUmroh member self service UI patterns" --budget 3500
graphify path ".Profil()" "sidebar/Anggota.blade.php"
```

Baca profil/sidebar anggota sebagai pola navigasi yang sudah dikenal, Workspace partial, dan endpoint self-service setiap modul. Jangan menduplikasi aturan bisnis ke controller/view ESS.

## Ownership

`owned_paths`:

- `app/HRD/Modules/ESS/**`
- `views/Pages/HRD/ESS/**`
- `development/tests/HRD/ESS/**`

`forbidden_paths`: sidebar/profil anggota lama, tabel domain, calculation/transition service modul lain, route/layout pusat.

## Komposisi ESS

- Home: status check-in hari ini, jadwal, saldo cuti ringkas, pengajuan aktif, approval inbox, notifikasi belum dibaca, dan slip terakhir.
- Profil: identitas shared read-only untuk field resmi; perubahan kontak mengikuti endpoint identity yang diizinkan. Employment/compensation read-only.
- Absensi: scan/check-in/out, history, koreksi.
- Cuti/izin, lembur, dinas: form dan timeline memakai endpoint domain, bukan menyimpan data melalui ESS sendiri.
- Payroll: daftar periode dan download slip milik sendiri.
- Approval: hanya bila employee juga mempunyai role approver.

Implementasikan controller facade/query composition tipis. UI boleh memakai partial domain yang diekspor sebagai kontrak, tetapi jangan copy-paste form besar. Manifest menu memakai permission self dari setiap modul.

Route memakai prefix `HRD-ESS-*`. ESS tidak membuat event bisnis sendiri; seluruh mutasi memanggil endpoint/service domain yang menjadi pemilik event dan audit.

## UX

- Prioritaskan layar 360–430 px; action utama terlihat tanpa horizontal scroll.
- Beri progress yang jelas: Draft → Diajukan → Menunggu siapa → Disetujui/Ditolak.
- Setelah submit, tampilkan nomor referensi, status, langkah berikutnya, dan link detail.
- Kamera/GPS menjelaskan izin browser sebelum meminta permission dan menyediakan jalur koreksi saat gagal.
- Empty/loading/offline/error state ramah. Jangan mengklaim sukses saat request gagal.
- Format tanggal Indonesia dan Rupiah konsisten; hindari istilah internal seperti entity/workflow ID.

## Langkah implementasi

1. Buat actor-to-employee guard dan facade query untuk home ESS.
2. Daftarkan menu hanya dari permission self modul yang tersedia.
3. Komposisikan partial/link/form domain tanpa menyalin calculation atau transition.
4. Tambahkan manifest, halaman home/profile/history/download, dan feedback submit.
5. Uji dua employee berbeda, role approver ganda, kamera/GPS fallback, dan viewport mobile.

## Keamanan

- Seluruh query self memaksa actor→employee mapping di server; abaikan employee_id dari client.
- Slip, attachment, attendance photo, dan receipt memakai signed/authorized endpoint.
- Session timeout dan revoked role mengikuti aplikasi utama; tidak membuat auth/token baru.
- Cegah IDOR pada setiap detail/download melalui endpoint test lintas dua employee.
- Data sensitif tidak ditaruh pada DOM tersembunyi atau payload awal bila tidak sedang ditampilkan.

## Acceptance criteria

- Employee hanya melihat data sendiri; approver melihat item sesuai scope terpisah.
- Seluruh aksi ESS memanggil service/endpoint domain dan memberikan feedback lengkap.
- Workspace switch tetap jelas bagi employee yang juga anggota koperasi.
- Navigasi keyboard, label, error input, kamera/GPS fallback, dan layar mobile terverifikasi.
- Test mencakup IDOR, actor tanpa employee profile, employee nonaktif, role approver ganda, download slip orang lain.

## Verifikasi dan handoff

Jalankan lint, facade/authorization/IDOR test, render responsive smoke test pada desktop dan mobile, lalu `graphify update .`. Handoff menyertakan route map user journey dan daftar endpoint domain yang digunakan; tidak boleh ada schema baru tanpa persetujuan integrator.

## Implementasi aktual

- `HRD-ESS` adalah halaman HTML dan `HRD-ESS-Api` khusus JSON; keduanya memakai
  permission `hrd.ess.self` yang diberikan kepada `employee`, `manager`, dan `super_admin`.
- Facade hanya membaca data milik actor melalui mapping `anggota.idAnggota → hr_employees`.
  Parameter `employee_id` dari browser tidak diterima, sehingga halaman tidak membuka jalur IDOR.
- Beranda menautkan ke endpoint pemilik: `HRD-Absensi`, `HRD-Leave`, `HRD-Overtime`,
  `HRD-BusinessTrip`, dan `HRD-Notifikasi`. Tidak ada form besar atau perhitungan domain
  yang disalin ke ESS.
- Status payroll ditampilkan tanpa nominal dan tanpa file karena payroll masih draft. Dispatcher
  sudah mendukung response file, tetapi generator slip final dan endpoint terotorisasi belum
  tersedia. Jangan menambahkan download slip semu.

## Handoff ESS

- Migration: `20260810110000_hr_employee_self_service.php` (hanya seed permission; tidak membuat tabel).
- Route: `HRD-ESS` (GET HTML), `HRD-ESS-Api` (GET JSON).
- UAT tersisa: dua employee berbeda, actor tanpa profil/nonaktif, role approver ganda, viewport
  360–430 px, serta akses slip/attachment setelah endpoint file yang terotorisasi tersedia.

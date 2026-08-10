# Redesign HRIS untuk Karyawan

`depends_on: [14C-SHELL-NAVIGASI-HRIS]`

## Hasil akhir

Alur harian karyawan mudah dipahami pada ponsel: ESS, Absensi, Cuti, Lembur, dan Perjalanan
Dinas menggunakan hierarchy serta state yang konsisten. Ringkasan approval/notifikasi di ESS
boleh dipoles, sedangkan halaman Workflow tetap milik `14E`.

## Graphify dan konteks

```powershell
graphify query "HRD ESS Attendance Leave Overtime BusinessTrip Workflow notifications views forms camera GPS" --budget 4500
graphify path "EssController" "AttendanceController"
```

Baca handoff `14C` dan hanya view/controller contract modul yang dimiliki. Muat skill redesign.

## Ownership

`owned_paths`: view dan test render/endpoint UI modul ESS, Attendance, Leave, Overtime, dan
BusinessTrip.

`forbidden_paths`: service/repository/domain calculation, schema, manifest route/permission,
shell pusat, seluruh view Workflow, halaman admin HRIS, dan workspace koperasi.

## Implementasi

- Prioritaskan status hari ini dan aksi berikutnya pada ESS; hindari grid kartu sama besar.
- Pertahankan webcam dan GPS wajib. Kamera dibuat proporsional agar wajah penuh terlihat dan
  tombol foto/lokasi/status tetap berada dalam satu viewport mobile.
- Form memakai progressive disclosure, helper konkret, error dekat input, loading, dan
  double-submit protection tanpa mengubah payload.
- Tampilkan empty/error/permission state yang dapat ditindaklanjuti dan status approval yang
  mudah dibedakan tanpa mengandalkan warna saja.

## Verifikasi

Uji check-in/out, izin kamera/lokasi ditolak, geofence, checkout hilang, saldo cuti, lembur,
dinas, ringkasan approval/notifikasi di ESS, keyboard, dan empat viewport. Kamera/GPS tidak
boleh menjadi opsional.

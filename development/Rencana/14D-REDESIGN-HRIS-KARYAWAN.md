# Redesign HRIS untuk Karyawan

`depends_on: [14C-SHELL-NAVIGASI-HRIS]`

`status: browser visual regression selesai 12 Agustus 2026; verifikasi perangkat kamera/GPS nyata masih pending`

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

## Implementasi aktual

- Skip link shell yang sebelumnya tampil permanen sudah diperbaiki agar hanya muncul saat fokus.
- ESS memakai wrapper design-system scoped, hierarchy status pribadi, dan action card yang lebih
  konsisten tanpa menyalin business logic.
- Absensi memakai kamera dengan lebar maksimum 360px agar proporsional pada mobile dan tetap
  mempertahankan kamera/GPS wajib, payload, endpoint, dan validasi server.
- Leave, Overtime, dan BusinessTrip sudah memiliki wrapper page scoped untuk adopsi komponen
  berikutnya; modal, approval, dan form domain tidak diubah.
- Tabel Perjalanan Dinas pada mobile kini memiliki horizontal scroll terkontrol, label region,
  dan petunjuk geser sehingga kolom tidak tampak seperti terpotong tanpa affordance.
- Script inline Cuti diperbaiki karena sebelumnya kurang satu penutup `)` dan menghasilkan
  `SyntaxError: missing ) after argument list` pada smoke test halaman Cuti.
- Ditambahkan smoke test Playwright `development/tests/browser/employee-ess.spec.js` untuk lima route ESS,
  content type HTML, navigasi utama, dan overflow pada desktop/tablet/mobile.
- Tidak ada perubahan schema, route, permission, service, repository, formula, atau kamera/GPS.

## Handoff

Lihat `development/Rencana/REDESIGN/HANDOFF-14D.md`. Tahap berikutnya adalah `14E-REDESIGN-HRIS-ADMIN.md`;
jangan menjalankannya pada sesi yang sama.

# Handoff HRIS AJAX — 2026-09-23

## Status

`PARTIAL`

## Scope

Audit action HRIS yang seharusnya AJAX, normalisasi DataTables, perbaikan interaksi responsive, serta UAT scoped melalui interface Admin untuk absensi, cuti/izin, lembur, workflow approval, perjalanan dinas, dan settlement.

Payroll finalisasi, transfer bank, pajak/BPJS final, serta UAT mutation dari role Karyawan dan role approver khusus belum diklaim selesai.

## Implementasi yang selesai

- Absensi karyawan tidak lagi melakukan full reload setelah check-in/check-out. Status hari ini, ringkasan bulanan, dan riwayat diperbarui melalui API/helper AJAX.
- State tombol check-in/check-out dihitung ulang setelah mutation sehingga alur pada halaman tetap konsisten.
- Halaman Approval pada viewport mobile tetap menyediakan tombol `Detail` ketika kolom aksi DataTables disembunyikan oleh mode responsive.
- Seluruh DataTables HRIS memprioritaskan kolom `Aksi`, `Action`, `Tindakan`, dan kolom action tanpa label dengan `data-priority="1"` serta konfigurasi `responsivePriority: 1`, sehingga action tetap menjadi prioritas responsive. Pada tabel Karyawan, `Login as` tetap tersedia di child row responsive.
- Validasi bukti absensi masuk/pulang tidak lagi menjadi prasyarat pengajuan lembur. Jika absensi lengkap tersedia pada tanggal yang sama, relasinya tetap disimpan sebagai referensi; jika tidak tersedia, interval lembur tetap dihitung dan diajukan.
- Dokumen lembur dari tabel manajemen memakai route kanonis `HRD-Overtime-Management-Pdf`; route ini menerima permission `hrd.overtime.manage`, sedangkan route read-only `HRD-Overtime-Pdf` tetap dipertahankan untuk pengguna dengan permission `hrd.overtime.view`.
- Rekap lembur sekarang satu baris per pengajuan, bukan agregat per karyawan, dengan nomor pengajuan, karyawan, waktu diajukan, interval, status/langkah, nilai, dan daftar keputusan approval beserta aktor serta waktunya.
- Helper HRIS tetap menangani loading state, validasi status/content-type response, error feedback, refresh tabel/fragment, dan normalisasi empty state.
- Tabel interaktif terkait tetap mengikuti kontrak DataTables dan class `w-100` yang sudah diuji oleh test runtime.
- Perubahan UI mengikuti progressive disclosure untuk panel yang jarang digunakan, mempertahankan pola visual HRIS, serta menyediakan state responsif tanpa menambah framework UI baru.

## File penting yang berubah

- `assets/mine/kjppt-hris-ui.js`
- `views/Layout/head.blade.php`
- `views/Layout/html.blade.php`
- `views/Layout/js.blade.php`
- `views/Pages/HRD/Attendance/Index.blade.php`
- `views/Pages/HRD/Workflow/Inbox.blade.php`
- `views/Pages/HRD/BusinessTrip/Index.blade.php`
- `views/Pages/HRD/BusinessTrip/Verification.blade.php`
- `views/Pages/HRD/BusinessTrip/Detail.blade.php`
- `views/Pages/HRD/BusinessTrip/Settlement.blade.php`
- `views/Pages/HRD/Identity/Index.blade.php`
- `views/Pages/HRD/Leave/Index.blade.php`
- `views/Pages/HRD/Leave/Management.blade.php`
- `views/Pages/HRD/MasterData/Index.blade.php`
- `views/Pages/HRD/Overtime/Index.blade.php`
- `views/Pages/HRD/Overtime/Recap.blade.php`
- `app/HRD/Modules/Overtime/Controllers/OvertimeController.php`
- `app/HRD/Modules/Overtime/Repositories/OvertimeRepository.php`
- `app/HRD/Modules/Overtime/Services/OvertimeService.php`
- `app/HRD/Modules/Overtime/module.php`
- `views/Pages/HRD/Overtime/Pdf.blade.php`
- `app/Access/route-permission-matrix.php`
- `views/Pages/HRD/Payroll/Index.blade.php`
- `views/Pages/HRD/Payroll/Calendar.blade.php`
- `views/Pages/HRD/Payroll/Review.blade.php`
- `views/Pages/HRD/Reporting/Index.blade.php`
- `views/Pages/HRD/Workflow/Notifications.blade.php`
- `development/tests/HRD/Runtime/HrdPageRenderTest.php`
- `development/tests/HRD/Payroll/PayrollReviewRenderTest.php`
- `development/tests/HRD/Overtime/OvertimeContractTest.php`
- `development/tests/browser/hris-ui-refresh.test.cjs`
- `development/tests/browser/hris-ajax-approval-mobile-20260923.png`

## Test otomatis

- Verifikasi terbaru setelah perbaikan dokumen dan rekap: PHPUnit HRD `178 tests, 2421 assertions, 2 skipped`; Graphify `9536 nodes, 16315 edges, 742 communities`.

- PHPUnit HRD: `176 tests, 2395 assertions, 2 skipped` — lulus.
- Node helper test: `7/7` — lulus.
- `node --check assets/mine/kjppt-hris-ui.js` — lulus.
- PHP syntax check untuk controller/service Attendance — lulus.
- `git diff --check` untuk file perubahan scoped — lulus; peringatan line ending yang muncul bersifat normal.
- Graphify update terakhir: `9530 nodes, 16304 edges, 718 communities` — berhasil.

## Bukti browser Admin

### Absensi

- Simpan titik/radius melalui interface mengirim `POST HRD-Absensi-Management-Location`, status `200`, feedback `Titik dan radius berhasil disimpan.`, dan URL tetap pada halaman management.
- Radius invalid (`-1`) ditolak di sisi UI; tidak ada request dikirim.
- Map Leaflet dan pengaturan radius tetap tersedia.

### Cuti dan izin

- Modal ringkasan karyawan mengirim `GET HRD-Leave-Employee-Summary?...`, status `200`, dan menampilkan total pengajuan, approved/rejected, total hari, serta riwayat compact.
- Simpan batas cuti mengirim `POST HRD-Leave-Policy-Save`, status `200`, dengan feedback sukses.
- Entitlement invalid (`366`) ditolak di sisi UI; tidak ada request dikirim.

### Lembur

- Simpan batas lembur mengirim `POST HRD-Overtime-Limit`, status `200`.
- CRUD justifikasi melalui panel collapse mengirim `POST HRD-Overtime-Justification-Save`, status `200`.
- Data UAT bertanda `e2e_ajax_20260923` / `E2E AJAX HRIS 20260923` dipertahankan.
- Preset filter satu minggu mengirim `GET HRD-Overtime-Management-Data?from=2026-09-17&to=2026-09-23`, status `200`.
- Setelah reload, justifikasi bertanda tersebut tetap tersedia.
- Kalkulasi interval menit sudah memiliki test untuk kasus `19:03–22:05 = 182 menit`; kasus `19:00–22:00` termasuk jalur perhitungan yang sama.

### Workflow approval

- Pada viewport `390px`, tombol `Detail` tetap terlihat di setiap row meskipun kolom aksi DataTables responsive disembunyikan.
- Klik detail mengirim `GET HRD-Approval-Detail-Api?request_id=9`, status `200`, dan modal menampilkan detail workflow.
- Screenshot bukti: `development/tests/browser/hris-ajax-approval-mobile-20260923.png`.

### Prioritas action DataTables

- Pada halaman Karyawan viewport `390px`, header `Aksi` memiliki `data-priority="1"` dan DataTables Responsive menerima `responsivePriority: 1`.
- Setelah row dibuka melalui control responsive, action `Edit`, `Gaji`, dan `Login as` terlihat dan dapat diakses.

### Lembur tanpa bukti absensi

- UAT melalui Login as Karyawan berhasil membuat `OT-20260923174355-101` pada `01 Jan 2099`, interval `19:00–22:00`, tanpa absensi pada tanggal tersebut.
- Request `POST HRD-Overtime-Submit` berstatus `200`, menghasilkan `3 Jam`, lalu tetap tersedia setelah refresh.

### Dokumen dan rekap per pengajuan

- Dari tabel manajemen, tautan dokumen menggunakan URL `HRD-Overtime-Management-Pdf?id=7`; navigasi nyata mengirim `GET`, status `200`, response `Document`, dan menampilkan surat pengajuan lembur.
- Template dokumen sudah mengikuti contoh SPKL halaman 3 pada `development/ref/lembur.pdf`: memakai kop Koperasi dari komponen `Komponen.Kop`, atribut HRIS karyawan/penugasan, interval dan akumulasi jam, status, riwayat approval, serta nilai lembur.
- Browser check pada dokumen UAT membuktikan justifikasi yang tidak dipilih memiliki `text-decoration: line-through`, sedangkan justifikasi terpilih tidak dicoret.
- Route lama `HRD-Overtime-Pdf?id=7` juga diuji dengan `GET`, status `200`, dan tetap menampilkan surat untuk permission view.
- Tabel rekap menampilkan `2 pengajuan` sebagai 2 baris per pengajuan; nomor pengajuan dan waktu diajukan tetap dipertahankan untuk audit.
- Rekap per pengajuan kini mengikuti pola monitoring halaman 4 referensi: `No. pekerja`, `Nama`, `Tanggal`, `Diajukan`, `Jam masuk`, `Jam keluar`, `Total`, `Dokumen`, `Status approval`, dan `Nilai`; status approval menampilkan daftar keputusan, aktor, dan timestamp.
- Data historis memperlihatkan keputusan seperti `approved oleh Admin pada 2026-09-17 22:21:19` dan keputusan berikutnya dalam satu riwayat pengajuan.
- Preset `1 minggu` memuat ulang data melalui `GET HRD-Overtime-Management-Data`, status `200`, `Fetch`, `Content-Type: application/json`, dan payload `recap.by_request`; setelah reload halaman tetap menampilkan 2 pengajuan.

### Perjalanan dinas dan settlement

- Detail dinas dan settlement dapat dibuka sebagai halaman terpisah.
- Detail dinas menampilkan ringkasan, karyawan, itinerary, approval, dokumen, comment history, audit, dan riwayat settlement.
- Komentar bertanda `E2E-AJAX-20260923: review interface` dikirim melalui `POST HRD-BusinessTrip-Comment`, status `200`, lalu tetap tersedia setelah reload.
- Halaman settlement menampilkan expense summary, detail expense, attachment, comment history, audit, dan status approval.
- Data settlement UAT `UAT-24 transport settlement retained` dipertahankan.

## Pending / blocker

- Session Karyawan pada `development/tests/browser/.auth/temp-employee.json` sudah kedaluwarsa dan mengarah ke Login.
- Sesi Admin yang tersedia tidak menampilkan alur `Login as`, sehingga UAT positif melalui interface Karyawan belum dijalankan dan tidak digantikan dengan direct API.
- Masih perlu sesi role yang valid untuk menguji langsung:
  - kamera/lokasi, check-in/check-out, dan permission denied sebagai Karyawan;
  - pengajuan/edit cuti dan izin sebelum approval;
  - pengajuan/edit lembur sebelum approval;
  - pembuatan dinas, itinerary, attachment, dan settlement sebagai Karyawan;
  - approval/rejection oleh Admin, Ketua, dan Bendahara sesuai matriks permission.
- Belum ada klaim bahwa approval mutation, payroll adjustment positif, payroll finalisasi, slip produksi, transfer bank, atau pajak/BPJS final telah lulus.
- Export XLSX dan halaman QR print tetap merupakan pengecualian navigasi/download yang disengaja, bukan action mutation AJAX.

## Data UAT yang dipertahankan

- Justifikasi lembur: `e2e_ajax_20260923`.
- Komentar dinas: `E2E-AJAX-20260923: review interface`.
- Settlement bertanda: `UAT-24 transport settlement retained`.

## Risiko dan keputusan

- Data UAT tidak dihapus agar persistence dan audit dapat ditinjau kembali.
- Tidak ada approval, rejection, atau perubahan payroll final yang dilakukan tanpa sesi role dan scope yang tepat.
- Finalisasi payroll tetap dianggap blocked sampai sign-off kebijakan pajak/BPJS dan UAT maker-checker tersedia.

## Next

1. Bootstrap atau sediakan sesi browser valid untuk Karyawan, Ketua, dan Bendahara melalui alur resmi.
2. Jalankan mutation UAT positif per role pada scope terpisah, termasuk request/response, feedback, persistence, dan jalur invalid/denied.
3. Jalankan regresi payroll dan workflow approval setelah bukti role lengkap.
4. Perbarui handoff menjadi `DONE` hanya jika seluruh kriteria UAT pada rencana terpenuhi.

## Execution

`agy: not used — temporary direct-execution policy`

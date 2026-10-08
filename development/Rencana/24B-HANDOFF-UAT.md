# Handoff UAT 24B - Absensi

status: PARTIAL
scope: UAT Karyawan capture state dan Admin Management Absensi; data histori tidak dihapus.
files_changed: [app/HRD/Modules/Attendance/module.php, views/Pages/HRD/Attendance/Index.blade.php, views/Pages/HRD/Attendance/Management.blade.php]
tests: employee Absensi dibuka melalui menu; Admin filter, individual invalid/restore, bulk invalid/restore, Leaflet map picker.
browser: employee camera/GPS state tampil tetapi submit disabled; Admin POST invalidate 200, restore 200,
bulk validity 200 dua kali, map click mengubah input lat/lng; status akhir kembali valid dan tetap ada.
feedback: Alasan invalid, actor, waktu, dan feedback action tampil; Admin tidak menampilkan pesan profil employee.
persistence: Row histori tetap tersimpan setelah filter/refresh; titik map tidak disimpan agar tidak mengubah lokasi kerja tanpa kebutuhan UAT.
negative: Kamera tidak tersedia, geolocation denied, dan state disabled; input review dibuat.
screenshot: development/tests/browser/24b-employee-attendance.png, development/tests/browser/24b-admin-attendance-management.png.
defects_fixed: Menu Absensi employee hilang; Leaflet global/tile typo; data-lat; listener child-row restore; typo copy.
input_review: development/Rencana/24-INPUT-REVIEW.md
risiko: Foto/GPS capture belum terbukti pada device ini; data absensi payroll tidak dihapus.
next: 24C.
graphify: query sebelum inspeksi; update pada handoff akhir.
agy: not used - temporary direct-execution policy.

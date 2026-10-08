# Handoff UAT 24C - Lembur

status: PARTIAL
scope: Form Lembur UAT Karyawan dan Management Lembur Admin pada bulan 2026-08.
tests: UI submit tanggal tanpa absensi menghasilkan POST 422; submit tanggal UAT yang sudah memiliki pengajuan menghasilkan POST 409 duplicate; management existing UAT dibuka.
browser: Form hanya memakai tanggal kerja + jam mulai/selesai dan checkbox justifikasi; Admin melihat total 2,00 jam, jam masuk 17:00, jam keluar 19:00, dan justifikasi.
feedback: Limit 60 jam disimpan melalui POST HRD-Overtime-Limit 200; pesan berhasil tampil.
persistence: Existing UAT records tetap tampil setelah reload.
negative: Tidak membuat lembur palsu ketika attendance prerequisite atau uniqueness menolak.
defects_fixed: trray_map menjadi array_map; listener decision didelegasikan agar child row responsive berfungsi; typo label/copy.
risiko: Submit sukses dan approval baru memerlukan attendance UAT baru; tidak dibypass karena kamera/GPS belum tersedia.
input_review: development/Rencana/24-INPUT-REVIEW.md
next: 24D.
graphify: query sebelum inspeksi; update pada handoff akhir.
agy: not used - temporary direct-execution policy.

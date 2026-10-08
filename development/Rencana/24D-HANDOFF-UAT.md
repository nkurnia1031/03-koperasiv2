# Handoff UAT 24D - Izin dan Cuti

status: DONE
scope: UAT Karyawan mengajukan izin sakit; Admin policy/review; Ketua approval akhir.
tests: POST HRD-Permission-Submit 200; POST HRD-Leave-Policy-Save 200; Admin decision 200; Ketua decision 200.
browser: Label `Izin sakit` tampil; Admin menyimpan batas 12 hari/tahun; row UAT tanggal 18 Sep 2026 berpindah dari Validasi Admin HRD ke Validasi Ketua lalu approved.
feedback: Payroll row menjadi valid; alasan UAT tersimpan.
persistence: Record tetap tampil setelah refresh pada management.
negative: Employee direct open HRD-Leave-Management menghasilkan 403 dan halaman menampilkan penolakan izin.
risiko: Tidak mengubah data cuti final; belum menambah record cuti tahunan terpisah karena satu marker izin sudah cukup untuk memverifikasi pipeline.
next: 24E.
graphify: query sebelum inspeksi; update pada handoff akhir.
agy: not used - temporary direct-execution policy.

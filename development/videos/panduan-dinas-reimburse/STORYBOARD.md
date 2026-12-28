# Storyboard — Pembayaran Reimbursement Dinas

01. Sidebar HRIS › Pembayaran Reimbursement — Desktop membuka pembayaran reimbursement langsung dari sidebar HRIS. [hrd.trip.reimbursement.view; entry mengikuti grant route]
02. Navigasi bawah › Menu › Pembayaran Reimbursement — Di mobile ketuk Menu pada navigasi bawah untuk membuka daftar menu, lalu pilih Pembayaran Reimbursement. [Jalur header Management perlu hrd.trip.review dan izin baca]
03. Pembayaran Reimbursement › Status pembayaran › Tampilkan — Pada halaman pembayaran, gunakan filter status lalu periksa daftar yang sudah diverifikasi. [Hanya klaim terverifikasi dengan nominal reimbursement masuk daftar]
04. Halaman Pembayaran Reimbursement › Status dan bukti — Bendahara, Ketua, dan Auditor default dapat membaca; Ketua dan Auditor bersifat baca saja. [Default view: Bendahara, Ketua, Auditor; grant lain dinilai terpisah]
05. Halaman Pembayaran Reimbursement › Aksi pada baris eligible — Pencatatan butuh izin bayar dan baris eligible; daftar capture kosong sehingga tombol catat tidak tampak. [Default pay: Bendahara dan super_admin; payroll_admin tidak otomatis]

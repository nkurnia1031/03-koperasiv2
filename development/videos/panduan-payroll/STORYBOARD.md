# Storyboard — Alur Payroll dari Draft ke Pembayaran

01. Sidebar HRIS › Payroll — Buka Payroll dari sidebar untuk memeriksa periode draft, kalender, dan komponen gaji. [Siapkan draft: hrd.payroll.prepare]
02. Payroll › Buka Review / Baris periode › Review — Dari Payroll pilih Buka Review atau Review pada baris periode untuk memeriksa blocker dan snapshot. [hrd.payroll.review]
03. Review › Ajukan Persetujuan → Sidebar HRIS › Approval › Detail — Setelah diajukan dari Review, approver membuka sidebar Approval, pilih Detail pada tugas yang ditugaskan, lalu tinjau sebelum memutuskan. [hrd.approval.inbox; keputusan mengikuti tahap approver aktif]
04. Payroll › Gate Produksi — Dari Payroll buka Gate Produksi untuk memeriksa kesiapan; halaman ini tidak mengaktifkan finalisasi. [hrd.payroll.release.view; gate tetap fail-closed]
05. Sidebar HRIS › Pembayaran Payroll / Payroll › Pembayaran / Slip final › Pembayaran — Pemegang izin membuka Pembayaran Payroll dari sidebar, Payroll, atau tautan pada slip final. [hrd.payroll.payment.view; tidak ada pembayaran di capture]
06. Navigasi bawah › Menu › Slip Gaji Saya › Lihat Slip — Akun dengan izin hrd.payroll.self membuka Menu di navigasi bawah, memilih Slip Gaji Saya, lalu melihat slip pada periode final yang tersedia. [hrd.payroll.self; capture Admin staging tanpa periode final]
07. Sidebar HRIS › Aturan PPh21 / Komponen Gaji › Pajak › Kelola aturan PPh21 — Pemegang izin membuka Aturan PPh21 dari sidebar atau Komponen Gaji, tab Pajak, lalu Kelola aturan PPh21. [hrd.payroll.tax.view; aturan tidak diubah]

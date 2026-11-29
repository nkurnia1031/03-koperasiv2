# RUN-PAYROLL-52 — Ekspor transfer payroll dan catat pembayaran manual

## Status

- Ticket: [#52](https://github.com/nkurnia1031/03-koperasiv2/issues/52), OPEN.
- Prasyarat: #51 sudah diimplementasikan dan direview; CI payroll ditahan sampai tahap akhir sesuai arahan pengguna.
- Mode kerja: `/implement` dengan seams unit dari `/tdd`; tidak menjalankan PHPUnit, Playwright, UAT, browser manual, migration, GitHub Actions, atau push pada tahap implementasi ini.

## Design read

- Pengguna utama: Bendahara yang memeriksa slip final, mengekspor rekening dan nominal, lalu mencatat hasil transfer per pegawai.
- Pekerjaan utama: memproses daftar transfer yang belum dibayar dan melihat bukti/status tanpa mengulang transfer yang sudah dicatat.
- Kepadatan: tabel operasional ringkas dengan filter periode; rincian rekening hanya ada pada ekspor yang diotorisasi.
- Aksesibilitas dan brand: pertahankan Bootstrap, label terlihat, status/feedback yang diumumkan, fokus keyboard, dan tabel yang dapat digulir di layar kecil.
- Audit alur: payroll saat ini berakhir pada slip final. Belum ada ledger pembayaran atau layar pembayaran. Profil ESS sudah memiliki data rekening; area bukti dokumen ESS memakai storage di luar web root dan pemeriksaan akses saat disajikan.

## Tujuan dan acceptance

- Bendahara dengan izin data sensitif dapat mengekspor transfer yang belum dibayar ke CSV atau XLSX.
- Bendahara dapat mencatat status belum dibayar atau pembayaran sukses per slip final. Pembayaran sukses harus sama dengan nominal net slip dan berisi tanggal aktual, referensi transaksi, serta bukti asli.
- Ketua/Pimpinan dan Auditor dapat membaca status dan bukti, tetapi tidak dapat mengubah atau mengekspor rekening.
- Bukti disimpan permanen di storage aplikasi privat di luar web root, diverifikasi hash/MIME ketika dibaca, dan hanya disajikan lewat route berizin.
- Permintaan ulang idempotent tidak membuat gerakan pembayaran kedua. Koreksi pembayaran tambahan/refund di luar scope #52.
- Tidak ada integrasi transfer bank, approval checker kedua, atau riwayat percobaan gagal.
- Tambahkan unit test service dan pembuat ekspor. Keputusan test induk #48 yang diperbarui 2026-11-27 membatasi delivery ini ke unit test dan satu smoke E2E ringan; keputusan terbaru itu menggantikan acceptance #52 yang lebih lama tentang service/database integration dan Playwright UAT.
- Smoke E2E ringan dimiliki #56 dan baru dijalankan melalui GitHub Actions setelah #55 dan #49–#53 selesai diimplementasikan serta direview.

## Owned paths

- `app/HRD/Modules/Payroll/` — repository, service, controller, dan pembuat ekspor pembayaran.
- `views/Pages/HRD/Payroll/` — layar status/pencatatan pembayaran.
- `router/hrd-routes.php`, `router/permissions.php` — route dan permission payroll pembayaran.
- `db/migrations/` — ledger/status pembayaran serta role grants.
- `development/tests/HRD/Payroll/` — unit test service dan pembuat ekspor.
- `development/Rencana/RUN-PAYROLL-52.md` dan handoff setelah review.

## Batasan

- Jangan menyentuh data payroll bersama/production, `.env`, kredensial, file session browser, atau menjalankan migration.
- Jangan mengubah slip final, approval, kalkulasi, data sumber, release gate #54, dan alur koreksi/refund #53.
- Jangan menampilkan atau menulis rekening/bukti ke screenshot, trace, log, source test, atau handoff.
- Tidak menambah transfer bank otomatis atau checker kedua.

## Verifikasi tertahan hingga tahap akhir

Static checks yang boleh dilakukan sebelum review: `php -l` pada file PHP yang berubah, pemeriksaan format YAML/JavaScript yang statis jika tersedia, dan `git diff --check`.

Suite payroll ditahan sampai seluruh feature ticket selesai direview dan pengguna memberi instruksi untuk tahap akhir. #48 versi 2026-11-27 membatasi tahap delivery ke unit test dan satu smoke E2E ringan; tidak ada payroll UAT atau integration matrix.

- Unit tests payroll dijalankan melalui GitHub Actions setelah #55 dan #49–#53 selesai diimplementasikan serta direview.
- Satu smoke E2E ringan sesuai #56 dijalankan melalui GitHub Actions pada data sintetis terisolasi, tanpa screenshot/video/trace.
- Tidak ada service/database integration matrix, Playwright role matrix, payroll UAT, atau browser manual pada delivery phase ini.

Tidak ada browser manual untuk scope ini tanpa issue manual terpisah dan izin eksplisit.

## Review dan penutupan

- Lakukan review dua sumbu: spec #52 dan standar repository; perbaiki semua temuan sebelum tiket berikutnya.
- Jalankan `graphify update .` setelah perubahan kode dan `git diff --check` sebelum handoff.
- Jangan menutup #52 sebelum CI Actions di tahap akhir membuktikan acceptance yang diwajibkan.
- Handoff memuat status `PARTIAL` bila test/Actions masih ditahan, dan `agy: not used — temporary direct-execution policy`.

# Urutan Import SQL Umroh 2026_07

Jalankan file dari root database dalam urutan berikut:

1. `development/database/2026_07_04_add_tanda_tangan_anggota.sql`
2. `development/database/2026_07_05_create_paket_tabungan_umroh.sql`
3. `development/database/2026_07_10_add_jumlah_orang_umroh_tabungan.sql`
4. `development/database/2026_07_10_create_tiket_tabungan_umroh.sql`
5. `development/database/2026_07_10_upgrade_tiket_tabungan_umroh_approval.sql`
6. `development/database/2026_07_10_create_audit_tiket_tabungan_umroh.sql`
7. `development/database/2026_07_05_dummy_paket_jadwal_umroh.sql`

Urutan ini penting karena tabel audit membaca tabel tiket dan kolom approval. File
signature dan kolom jumlah orang dibuat idempoten sehingga aman dijalankan ulang.

File dummy tidak mengubah status paket yang sudah ada. Dengan demikian paket yang
sudah dinonaktifkan atau diarsipkan tidak aktif kembali saat data dummy diimport.

Setelah import, jalankan migration Phinx untuk menambahkan `deleted_at` pada paket
dan jadwal Umroh.

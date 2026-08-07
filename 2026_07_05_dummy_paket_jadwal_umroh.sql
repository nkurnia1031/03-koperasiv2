-- Dummy data Paket Umroh dan Jadwal Keberangkatan
-- Jalankan setelah 2026_07_05_create_paket_tabungan_umroh.sql
-- File ini aman diimport ulang: paket di-update berdasarkan kodePaket,
-- jadwal hanya ditambah kalau tanggal untuk paket tersebut belum ada.

INSERT INTO `umroh_paket`
(`kodePaket`, `namaPaket`, `namaPpiu`, `noIzinPpiu`, `jenisPaket`, `hargaDasar`, `uangMukaMinimal`, `durasiHari`, `hotelMakkah`, `hotelMadinah`, `maskapai`, `fasilitas`, `deskripsi`, `gambar`, `status`, `urutan`)
VALUES
('UMR-REG-09', 'Umroh Reguler 9 Hari', 'PPIU Amanah Travel', 'U.123/2026', 'Reguler', 32500000, 5000000, 9, 'Makkah Towers', 'Dallah Taibah', 'Garuda Indonesia', 'Tiket pesawat PP, visa umroh, hotel sekamar berempat, transportasi bus AC, makan 3x sehari, pembimbing ibadah, air zamzam.', '<p><strong>Umroh Reguler 9 Hari</strong> cocok untuk anggota yang ingin paket standar dengan jadwal keberangkatan nyaman dan fasilitas lengkap.</p>', NULL, 'Aktif', 1),
('UMR-PLUS-12', 'Umroh Plus Thaif 12 Hari', 'PPIU Safwah Berkah', 'U.456/2026', 'Plus', 42500000, 7500000, 12, 'Pullman Zamzam Makkah', 'Anwar Al Madinah', 'Saudia Airlines', 'Tiket pesawat PP, visa umroh, city tour Thaif, hotel sekamar bertiga, transportasi bus AC, makan 3x sehari, muthawif, perlengkapan umroh.', '<p>Paket plus dengan tambahan kunjungan Thaif dan durasi ibadah lebih panjang untuk pengalaman perjalanan yang lebih leluasa.</p>', NULL, 'Aktif', 2),
('UMR-RMD-10', 'Umroh Ramadhan 10 Hari', 'PPIU Madinah Prima', 'U.789/2026', 'Ramadhan', 49500000, 10000000, 10, 'Swissotel Makkah', 'Madinah Hilton', 'Qatar Airways', 'Tiket pesawat PP, visa umroh, hotel sekamar bertiga, buka puasa dan sahur, transportasi bus AC, pembimbing ibadah, perlengkapan umroh.', '<p>Paket Ramadhan untuk anggota yang ingin menjalankan ibadah umroh pada suasana bulan suci.</p>', NULL, 'Aktif', 3)
ON DUPLICATE KEY UPDATE
`namaPaket` = VALUES(`namaPaket`),
`namaPpiu` = VALUES(`namaPpiu`),
`noIzinPpiu` = VALUES(`noIzinPpiu`),
`jenisPaket` = VALUES(`jenisPaket`),
`hargaDasar` = VALUES(`hargaDasar`),
`uangMukaMinimal` = VALUES(`uangMukaMinimal`),
`durasiHari` = VALUES(`durasiHari`),
`hotelMakkah` = VALUES(`hotelMakkah`),
`hotelMadinah` = VALUES(`hotelMadinah`),
`maskapai` = VALUES(`maskapai`),
`fasilitas` = VALUES(`fasilitas`),
`deskripsi` = VALUES(`deskripsi`),
-- Jangan mengubah status paket yang sudah dikelola pengguna. Ini mencegah
-- import ulang mengaktifkan kembali paket Nonaktif atau paket yang diarsipkan.
`urutan` = VALUES(`urutan`);

INSERT INTO `umroh_jadwal_keberangkatan`
(`idPaketUmroh`, `tanggalBerangkat`, `tanggalPulang`, `deadlinePelunasan`, `hargaPaket`, `kuota`, `status`, `catatan`)
SELECT p.`idPaketUmroh`, '2026-10-15', '2026-10-23', '2026-09-15', 32500000, 35, 'Dibuka', 'Dummy jadwal reguler batch Oktober 2026.'
FROM `umroh_paket` p
WHERE p.`kodePaket` = 'UMR-REG-09'
  AND NOT EXISTS (
    SELECT 1 FROM `umroh_jadwal_keberangkatan` j
    WHERE j.`idPaketUmroh` = p.`idPaketUmroh`
      AND j.`tanggalBerangkat` = '2026-10-15'
  );

INSERT INTO `umroh_jadwal_keberangkatan`
(`idPaketUmroh`, `tanggalBerangkat`, `tanggalPulang`, `deadlinePelunasan`, `hargaPaket`, `kuota`, `status`, `catatan`)
SELECT p.`idPaketUmroh`, '2026-12-20', '2026-12-31', '2026-11-20', 42500000, 30, 'Dibuka', 'Dummy jadwal plus Thaif akhir tahun 2026.'
FROM `umroh_paket` p
WHERE p.`kodePaket` = 'UMR-PLUS-12'
  AND NOT EXISTS (
    SELECT 1 FROM `umroh_jadwal_keberangkatan` j
    WHERE j.`idPaketUmroh` = p.`idPaketUmroh`
      AND j.`tanggalBerangkat` = '2026-12-20'
  );

INSERT INTO `umroh_jadwal_keberangkatan`
(`idPaketUmroh`, `tanggalBerangkat`, `tanggalPulang`, `deadlinePelunasan`, `hargaPaket`, `kuota`, `status`, `catatan`)
SELECT p.`idPaketUmroh`, '2027-03-08', '2027-03-17', '2027-02-08', 49500000, 25, 'Dibuka', 'Dummy jadwal Ramadhan 2027.'
FROM `umroh_paket` p
WHERE p.`kodePaket` = 'UMR-RMD-10'
  AND NOT EXISTS (
    SELECT 1 FROM `umroh_jadwal_keberangkatan` j
    WHERE j.`idPaketUmroh` = p.`idPaketUmroh`
      AND j.`tanggalBerangkat` = '2027-03-08'
  );

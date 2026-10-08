# Handoff 19F — Paket dan Tabungan Umroh

- Status: selesai-dengan-batasan-uat
- Tanggal: 2026-08-18
- Skill: `redesign-existing-projects` @ `e988add20dab0fa97d7a76781c48961c8184288e`
- AGY: not used — temporary direct-execution policy.
- Graphify query: `PaketUmrohController JadwalUmrohController TabunganUmrohController TabunganUmroh-Api Umroh simulation brosur archive restore force delete mutation ticket cancellation`
- Graphify path: `TabunganUmrohController` -> `umroh_tabungan_mutasi`

## Hasil

- Pilihan jadwal pada simulasi anggota tidak lagi otomatis memilih jadwal pertama.
- Server memvalidasi ulang paket aktif, jadwal yang cocok dan masih dibuka, harga, jumlah orang,
  target biaya, uang muka minimum, tenor, dan setoran sebelum insert.
- Komitmen memakai transaksi dan lock pemeriksaan tabungan aktif.
- Exception internal tidak dikirim sebagai field `error` ke API anggota.
- UI simulasi memiliki langkah yang terlihat, feedback paket terpilih, estimasi dekat input, dan
  keterangan bahwa angka simulasi bukan tagihan/kontrak.
- Tidak ada perubahan pada mutasi, tiket, audit, saldo, formula, atau proses pembatalan.

## Files changed

- `app/TabunganUmrohController.php`
- `views/Pages/TabunganUmroh/Index.blade.php`
- `development/tests/Cooperative/Umrah/UmrahFlowContractTest.php`
- `development/Rencana/19F-PAKET-DAN-TABUNGAN-UMROH.md`
- `development/Rencana/19-README-ORKESTRASI-REDESIGN-KOPERASI.md`
- `development/Rencana/COOPERATIVE/HANDOFF-19F.md`

## Verification

- `php -l app/TabunganUmrohController.php`: lulus.
- Focused Umrah tests: 4 tests, 19 assertions, lulus.
- Full PHPUnit: 178 tests, 4182 assertions, 6 skipped, lulus.
- Browser session `kjppt-preprod-19f-umrah`: halaman anggota/simulasi diperiksa pada 1440×900,
  1024×768, 390×844, dan 360×800; Paket Umroh dan Jadwal Umroh Admin diperiksa pada 1440×900;
  tidak ada horizontal overflow.
- Browser console/error check setelah simulasi tidak menunjukkan error.
- Tidak ada data keuangan yang dibuat/diubah saat browser test.
- `graphify update .`: lulus; graph diperbarui menjadi 4128 nodes, 5710 edges.

## Risiko dan batasan

UAT isolasi anggota belum dapat dinyatakan lulus: state `member-756350.json` membuka sesi Admin dan
login langsung tertahan anti-bot. Sediakan session anggota yang valid sebelum UAT submit komitmen,
verifikasi IDOR, histori milik anggota, dan pembatalan.

## Rekomendasi

Lanjutkan ke `development/Rencana/19G-SURAT-KUASA-DAN-DOKUMEN-TATA-KELOLA.md` setelah session anggota
valid tersedia atau lanjutkan dengan batasan UAT yang tercatat. Jangan menyentuh 19H sebelum 19G
selesai.

# 19F — Paket dan Tabungan Umroh

`status: selesai-dengan-batasan-uat (2026-08-18)`

`depends_on: [19C-DATA-QUALITY-DAN-SCHEMA-GATE-KOPERASI]`

## Hasil akhir

Anggota memahami paket, jadwal, harga, uang muka, simulasi, progres tabungan, setoran, tiket,
dan pembatalan. Admin dapat mengelola paket/jadwal/layanan tanpa membahayakan histori keuangan.

## Graphify dan skill

```powershell
graphify query "PaketUmroh JadwalUmroh TabunganUmroh API simulasi brosur setoran tiket pembatalan refund endapan archive" --budget 4500
graphify path "TabunganUmrohController" "umroh_tabungan_mutasi"
```

Muat skill redesign terpin dan baca kontrak archive/restore serta pembatalan yang sudah ada.

## Ownership

`owned_paths`:

- `views/Pages/TabunganUmroh/**`;
- `views/Pages/TabunganUmrohAdmin/**`;
- `views/Pages/PaketUmroh/**` dan `JadwalUmroh/**`;
- controller/model/service Umroh terkait;
- CSS scoped dan `development/tests/Cooperative/Umrah/**`;
- migration additive Umroh hanya bila sudah accepted di 19C.

`forbidden_paths`: penghapusan mutasi/tiket/audit, cascade financial data, pemindahan dana di luar
mekanisme pembatalan, dan perubahan formula tanpa keputusan bisnis.

## Kontrak pengalaman

- Journey anggota: bandingkan paket -> detail/brosur -> pilih jadwal -> simulasi -> konfirmasi
  kemampuan setoran -> buka tabungan -> pantau progres/layanan.
- Hasil simulasi tampil dekat input, menjelaskan total jamaah, uang muka minimum, sisa, durasi,
  setoran estimasi, deadline, dan bahwa hasil bukan kontrak pembayaran.
- Detail tabungan memakai timeline mutasi dan tiket dengan status/langkah berikutnya.
- Pembatalan menjelaskan refund atau dana diendapkan serta persetujuan yang diperlukan.
- Admin membedakan archive bisnis, restore, dan hard delete paket/jadwal kosong.
- Brosur/file hilang dan paket tanpa jadwal memiliki empty/error state ramah.

## Acceptance criteria

- Simulasi satu/banyak paket, jumlah orang, uang muka minimum, dan jadwal kosong benar.
- Paket/jadwal arsip tidak muncul pada transaksi baru tetapi tetap ada di histori.
- Saldo, mutasi, tiket, pesan, perubahan, dan audit tetap utuh pada semua aksi.
- Akses anggota/Admin, IDOR, CSRF, retry setoran, dan pembatalan diuji.
- Tampilan desktop/mobile, modal detail, tabel/timeline, brosur, dan export tidak overflow.

## Verifikasi dan handoff

Jalankan test kalkulasi/transaction/authorization/archive, lint, browser Anggota/Admin,
reconciliation saldo, dan `graphify update .`.

## Implementasi aktual 2026-08-18

- Alur anggota tetap memakai API dan formula yang sudah ada, tetapi pilihan jadwal kini eksplisit;
  sistem tidak lagi otomatis memilih jadwal pertama ketika paket dipilih.
- Server menghitung ulang harga paket/jadwal, jumlah jamaah, target biaya, uang muka minimum,
  tenor, dan estimasi setoran sebelum membuat tabungan. Jadwal harus cocok dengan paket, masih
  dibuka, belum diarsipkan, belum lewat tanggal keberangkatan, dan belum melewati deadline.
- Pembuatan komitmen memakai transaksi dan lock pemeriksaan tabungan aktif agar retry tidak membuat
  dua tabungan aktif untuk anggota yang sama.
- Error API Umroh tidak lagi mengirim exception SQL mentah ke browser.
- Panel simulasi memberi urutan langkah, feedback paket terpilih, ringkasan estimasi yang dekat dengan
  input, serta penjelasan bahwa angka tersebut bukan tagihan atau kontrak pembayaran.
- Paket/jadwal Admin diverifikasi pada tampilan desktop; pilihan arsip, jadwal operasional, dan aksi
  yang melindungi histori keuangan tetap tersedia tanpa menghapus ledger.

### Batasan UAT

Browser `agent-browser` scope `kjppt-preprod-19f-umrah` berhasil memeriksa halaman anggota yang
tersedia melalui sesi Admin, simulasi mobile, serta halaman Paket/Jadwal Admin pada desktop. UAT
isolasi anggota dan submit komitmen belum boleh dinyatakan lulus karena state anggota yang tersedia
masih membuka sesi Admin dan login anggota langsung tertahan anti-bot. Tidak ada transaksi keuangan
yang dibuat selama pengujian.

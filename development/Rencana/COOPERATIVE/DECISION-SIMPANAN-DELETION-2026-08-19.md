# Keputusan Bisnis — Penghapusan Simpanan oleh Admin

`tanggal: 2026-08-19`
`status: accepted untuk 19H`

## Keputusan

Admin boleh menghapus data Simpanan ketika terjadi salah input karena Admin adalah pihak yang
melakukan pencatatan. Penghapusan tidak diberikan kepada anggota, Management, Pengawas, Ketua,
atau Bendahara melalui endpoint operasional.

## Pagar pengaman

- Penghapusan per baris, massal, dan satu tahun hanya boleh dilakukan oleh level `Admin`.
- UI wajib meminta konfirmasi bahwa data akan dihapus permanen.
- Server membaca snapshot record sebelum menghapus.
- Delete dan insert audit berjalan dalam satu transaksi; jika salah satu gagal, seluruh transaksi
  dibatalkan.
- Audit menyimpan actor, waktu, device/request, kriteria, alasan koreksi, dan nilai sebelum hapus.
- Tidak ada password, token, secret, atau data autentikasi yang disalin ke log.
- Ledger Umroh, mutasi, tiket, pesan, perubahan, dan audit Umroh tetap tidak dapat dihapus.

## Dampak terhadap rencana lama

Pernyataan 19C dan `DATA-DECISIONS.md` yang menutup seluruh penghapusan Simpanan adalah keputusan
baseline yang sudah disupersede. Riwayat keputusan tersebut dipertahankan untuk audit, sementara
aturan aktif mengikuti dokumen ini dan implementasi 19H.

## UAT wajib

Gunakan database disposable dan satu record demo yang dapat dipulihkan. Buktikan:

1. Non-Admin menerima HTTP 403 tanpa perubahan data.
2. Admin mendapat konfirmasi dan dapat menghapus record yang dipilih.
3. Log memuat snapshot sebelum hapus dan actor Admin.
4. Kegagalan penulisan log mengembalikan transaksi dan record tetap ada.

# Keputusan Data Koperasi — Gate 19C

`status: gate-partial (2026-08-17)`
`source: baseline 19A; belum diterapkan`

Dokumen ini memisahkan keputusan yang sudah aman dari usulan yang masih membutuhkan pengukuran
atau keputusan bisnis. Tidak ada migration yang dibuat pada tahap 19A.

## Accepted untuk menjadi prinsip implementasi

| Keputusan | Alasan | Batasan |
|---|---|---|
| Pertahankan `anggota` sebagai identitas koperasi | Login, profil, verifikasi, dan seluruh route lama bergantung padanya. | Jangan menyalin identitas ke tabel domain baru. |
| Pertahankan tabel ledger Simpanan dan Umroh | Riwayat setoran, mutasi, tiket, pesan, dan audit sudah saling terhubung. | Koreksi memakai prosedur/audit; tidak rewrite saldo historis. |
| Arsipkan data master non-keuangan | Paket/jadwal sudah memiliki `deleted_at` dan histori harus tetap terbaca. | Filter transaksi baru wajib tetap mengecualikan arsip. |
| Tambahkan state hanya secara additive dan reversible | Proyek masih tahap demo dan database development berubah. | Wajib backup, backfill deterministik, reconciliation, dan down migration. |
| Satu sumber formula | Total Simpanan, SHU, target Umroh, dan progres tidak boleh dihitung ulang berbeda di view baru. | Pindahkan hanya setelah golden-case test tersedia. |
| Ledger Simpanan tidak dapat dihapus oleh actor biasa | Saldo dan histori harus tetap dapat direkonsiliasi. | Admin boleh menghapus salah input melalui alur 19H yang memakai transaksi, snapshot sebelum hapus, dan audit; actor lain tetap ditolak. |
| Scope Surat Kuasa mengikuti persona | Actor non-operator hanya melihat Surat Kuasanya sendiri; operator tetap mengikuti permission. | Scope tidak boleh diganti hanya dari parameter request. |

## Accepted candidate, menunggu gate teknis

### Read model dan pagination server

**Masalah:** Simpanan, anggota, dan Surat Kuasa memuat koleksi besar lalu melakukan filter/table di
client atau map penuh di PHP.

**Keputusan sementara:** boleh membuat query read model/service atau pagination server jika benchmark
menunjukkan manfaat. Tidak boleh menambah tabel duplikat sebelum query plan dan payload dibandingkan.

**Gate:** ukur waktu query, jumlah row, payload JSON, dan waktu render pada 355+ anggota; sertakan
index yang additive serta uji filter/sort/export.

### Audit koreksi finansial

**Keputusan sementara:** jika koreksi Simpanan dibutuhkan, gunakan record koreksi/approval yang
menambah jejak, bukan DELETE fisik. Untuk Umroh, gunakan mutasi/tiket/perubahan yang telah tersedia.

**Gate:** konfirmasi Admin dan Bendahara, definisi siapa yang boleh menyetujui, dan contoh saldo
sebelum/sesudah. Jangan menambah kolom nominal baru tanpa rekonsiliasi terhadap ledger existing.

### Status onboarding pendaftaran

`anggota.status` dan tabel `verifikasi` sudah memisahkan status akun dan verifikasi. Penambahan
workflow `draft/submitted/reviewed/approved/rejected` masih **deferred** sampai alur bisnis disetujui.
Jika dibutuhkan, pilih tabel history additive daripada menimpa status lama.

## Rejected untuk scope 19

- Membuat tabel profil anggota kedua atau menyalin nama, KTP, rekening, dan tanda tangan ke setiap
  modul.
- Mengganti `simpanan` atau `umroh_tabungan_mutasi` dengan ledger baru tanpa migrasi dan rekonsiliasi
  formal.
- Menjadikan `localStorage` sebagai sumber saldo, status approval, atau data pribadi.
- Mengubah schema hanya agar card mobile terlihat rapi; masalah layout diselesaikan di view/CSS.

## Deferred / membutuhkan keputusan bisnis

| Topik | Kenapa ditunda |
|---|---|
| Master bank, cabang, dan validasi rekening | Data existing menyimpan label bank; belum ada owner dan sumber master resmi. |
| Master alamat/kelurahan/kecamatan | Perubahan akan memengaruhi form pendaftaran dan data historis. |
| Notifikasi anggota untuk SHU/simpanan | Kanal dan aturan publikasi belum ditentukan. |
| Retensi foto, KTP, tanda tangan, dan dokumen | Memerlukan kebijakan privacy/retensi koperasi, bukan keputusan visual. |
| Read model khusus dashboard | Perlu benchmark dan definisi metrik yang disetujui. |

## Hasil gate 19C

- 19B telah memperbaiki shell, state, tabel, dan form tanpa migration.
- P0-01/P0-02 telah ditutup secara additive pada policy/controller dan diuji dengan test terfokus.
- Database development masih memiliki 2 orphan Simpanan pada `idAnggota=3`. Data tidak diubah;
  Admin/Bendahara harus menetapkan keputusan bisnis sebelum backfill atau migration baru.
- Migration hanya boleh masuk setelah backup development, rencana rollback, dan query rekonsiliasi
  disiapkan serta keputusan orphan dicatat.

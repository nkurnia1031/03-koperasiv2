# Data quality gate koperasi — 2026-08-17

`status: gate-partial`
`scope: local development; read-only audit`

## Hasil ringkas

| Pemeriksaan | Hasil |
|---|---:|
| Baris `anggota` | 370 |
| Baris `simpanan` | 406 |
| Baris `surat_kuasa` | 212 |
| Baris `umroh_tabungan` | 1 |
| Baris `umroh_tabungan_mutasi` | 1 |
| Grup `noAnggota` duplikat | 0 |
| Orphan `surat_kuasa` | 0 |
| Orphan `simpanan` | 2 |

## Anomali yang perlu keputusan bisnis

Dua baris Simpanan merujuk ke `idAnggota=3`, tetapi akun anggota tersebut tidak ditemukan pada
database development. Audit hanya menghitung dan mengidentifikasi key; tidak membaca atau menyalin
nama, nominal, KTP, rekening, tanda tangan, atau payload pribadi ke laporan.

Record tersebut tidak dihapus, tidak dipindahkan, tidak dibuatkan anggota tebakan, dan tidak
di-backfill otomatis. Admin/Bendahara perlu memilih salah satu keputusan pada UAT:

1. pulihkan akun anggota dengan sumber resmi lalu rekonsiliasi ledger;
2. tandai sebagai data historis orphan dengan prosedur koreksi/audit;
3. lakukan keputusan lain yang memiliki bukti dan persetujuan tertulis.

## Perubahan kode terkait gate

- `app/Cooperative/Data/CooperativeDataPolicy.php` memusatkan policy scope Surat Kuasa dan
  larangan penghapusan ledger.
- `app/SimpananController.php` menolak tiga jalur penghapusan dengan HTTP 409.
- `app/SuratKuasaOnlineController.php` membatasi scope non-operator dan penghapusan global.

## Status migration

Tidak ada migration 19C. Schema existing sudah cukup untuk keputusan accepted. Gate migration tetap
tertunda sampai anomali orphan diselesaikan secara bisnis dan query rekonsiliasi menghasilkan 0
orphan atau pengecualian yang disetujui.

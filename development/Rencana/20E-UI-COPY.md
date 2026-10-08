# 20E — Kontrak Copy UI Komponen Gaji

Dokumen ini menjadi acuan bahasa halaman `HRD-Payroll-Components`. Copy ditujukan kepada Admin atau pengelola payroll, bukan programmer.

## Prinsip bahasa

- Gunakan kata kerja yang jelas: `Pilih`, `Cari`, `Tambah`, `Simpan`, `Arsipkan`, dan `Pulihkan`.
- Jelaskan akibat tindakan sebelum menyimpan: perubahan berlaku mulai tanggal yang dipilih dan tercatat di log.
- Jangan tampilkan SQL, stack trace, nama class, path server, token, password, atau istilah internal.
- Nominal selalu ditampilkan dalam Rupiah. Nomor karyawan boleh tampil pada pencarian, nominal tidak.

## Copy utama

| Situasi | Copy |
|---|---|
| Pencarian | `Cari berdasarkan nama, nomor karyawan, atau nomor login.` |
| Karyawan belum dipilih | `Pilih karyawan terlebih dahulu.` |
| Data sedang dimuat | `Memuat komponen karyawan...` |
| Tidak ada karyawan | `Karyawan aktif belum ditemukan.` |
| Belum ada assignment | `Belum ada komponen yang diatur.` |
| Belum ada level | `Belum ada level aktif. Tambahkan level di katalog di bawah.` |
| Simpan berhasil | `Assignment komponen gaji berhasil disimpan dan dicatat.` |
| Simpan sedang berjalan | `Menyimpan...` |
| Tanggal bertabrakan | `Tanggal perubahan bertumpang tindih dengan data yang sudah aktif. Gunakan tanggal lain.` |
| Payroll terkunci | `Perubahan tidak dapat dilakukan karena periode payroll sudah diproses atau dikunci.` |
| Error layanan | `Permintaan belum dapat diproses. Silakan coba lagi atau hubungi administrator.` |
| Komponen diarsipkan | `Komponen diarsipkan. Histori dan data lama tetap aman.` |

## Aturan fallback data lama

Sebagian database lama mungkin menyimpan kategori `other` untuk kode standar `bpjs`, `jamsostek`, `position_allowance`, atau `transport_allowance`. UI mengenali kode tersebut hanya untuk label dan pengelompokan tampilan. Formula payroll dan validasi server tetap menjadi sumber kebenaran; UI tidak mengubah data database secara diam-diam.

## Status kerja

- `20E` mengutamakan alur Admin: pilih karyawan → lihat ringkasan → siapkan perubahan → lihat preview → simpan → cek histori.
- Validasi harus muncul dekat field dan tombol simpan dinonaktifkan selama request berjalan.
- Saat mobile, action bar boleh menempel di bawah form tetapi tidak boleh menutupi pesan sukses atau error.

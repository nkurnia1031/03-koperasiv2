# Flag Rollout 16E

Dokumen ini adalah kontrak operasional untuk migrasi akses bertahap. Nilai default aman adalah
legacy; flag hanya diubah pada environment development/testing atau saat ada persetujuan rollout.

## Variabel

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=
```

- `ACCESS_DYNAMIC_AUTHORIZATION=true` mengaktifkan guard dinamis untuk seluruh route legacy yang
  memiliki metadata catalog. Ini hanya untuk uji integrasi penuh dan emergency switch; jangan
  aktifkan di production sebelum 16F.
- `ACCESS_DYNAMIC_GROUPS` menerima daftar dipisah koma/spasi. Group yang tersedia saat ini:
  `profile`, `session`, `members`, `governance`, `people`, `savings`, `shu`, `umroh`,
  `correspondence`, `proxy`, `meetings`, `audit`, dan `upload`.
- Nilai kosong berarti dispatcher memakai compatibility adapter lama.
- Route HRD dengan manifest `_hrd` tidak melewati guard legacy Koperasi.

## Fase aktif

Fase 1:

- `profile`: `Dashboard`, `Beranda`, `Profil`, `Profil-Update`.
- `session`: `Sessions`, `Sessions-Api`, `Sessions-Delete`.

Fase 2:

- `members`: daftar anggota, CRUD, cetak, dan export anggota.
- `governance`: Pengurus dan Pengawas, termasuk CRUD, cetak, dan export.
- `people`: Pegawai, termasuk CRUD, cetak, dan export.

Fase 2 hanya mencakup controller Koperasi tersebut. Catatan Pengawas, notulen, umpan balik,
Simpanan, Umroh, dan export domain lain tetap legacy sampai fase yang sesuai.

Fase 3:

- `savings`: Simpanan, API, CRUD, cetak, XLSX, tambah massal, hapus massal, dan hapus tahun.
- `shu`: SHU, API, CRUD, cetak, dan XLSX.

Group `savings` dan `shu` sengaja terpisah agar akses data simpanan tidak otomatis membuka
pengelolaan SHU. Anggota hanya menerima permission view sesuai mapping route; export dan mutasi
tetap untuk role pengelola.

Fase 4:

- `umroh`: Tabungan Umroh anggota, Tabungan Umroh admin, paket, jadwal, tiket, brosur, dan
  export.
- Permission self-service (`coop.umroh.member.*` dan `coop.umroh.brochure.view`) dipisahkan dari
  permission admin (`coop.umroh.manage`, `coop.umroh.approve`, `coop.umroh.export`). Role anggota
  tidak menerima permission admin tersebut.
- Metadata route diperiksa ulang agar API memakai `GET`/`POST` dan JSON, sedangkan XLSX/brosur
  memakai download. URL API tanpa query juga harus aman.

Fase 5 (scope pertama):

- `correspondence`: agenda Surat Masuk dan Surat Keluar beserta API, CRUD, cetak, dan XLSX.
- `proxy`: Surat Kuasa Online beserta API, CRUD, cetak, XLSX, dan hapus semua.
- Anggota tetap dapat melihat dan mengelola Surat Kuasa miliknya sesuai controller lama, tetapi
  tidak mendapat export atau hapus semua. Permission agenda surat anggota tetap hanya view sesuai
  route matrix.
- Hanya menu yang memiliki permission view yang dirender saat group terkait aktif.

Fase 5 (scope kedua):

- `meetings`: Notulen Rapat Anggota, Pengurus, dan Pengawas beserta API, CRUD, cetak, dan XLSX.
- Scope ini memakai permission governance yang sudah ada (`coop.governance.view`, `manage`, dan
  `export`) sehingga tidak menambah schema atau permission baru. Group rollout tetap terpisah
  agar menu rapat dapat diuji dan di-rollback tanpa membuka domain governance lainnya.

Fase 5 (scope ketiga):

- `audit`: `Log`, `Log-Api`, `Log-CRUD`, `Log-Cetak`, dan `Log-XLSX`.
- Route HTML/API memakai `coop.audit.view`; CRUD memakai `coop.audit.manage`; cetak/XLSX
  memakai `coop.audit.export`.
- Histori log tidak dihapus atau dipindahkan oleh rollout. Group hanya mengatur guard route dan
  visibilitas menu; rollback cukup mengosongkan flag.

Fase 5 (scope keempat):

- `upload`: `Upload-data` dan `Proses-Upload`.
- `Upload-data` adalah halaman HTML `GET`; `Proses-Upload` adalah mutasi `POST` dengan response
  redirect agar alur form lama tetap nyaman digunakan.
- Keduanya memakai `coop.data_import.manage`; menu Upload Data hanya terlihat ketika group aktif
  dan actor memiliki permission tersebut.
- File harus berupa `.xlsx`, maksimum 10 MB, memakai token CSRF, dan diproses melalui temporary
  file acak yang dihapus setelah selesai.

Fase berikutnya menambah group domain hanya setelah mapping permission, method/response, menu, dan
browser smoke scope lulus. Jangan menggabungkan beberapa domain dalam satu perubahan.

## Rollback

Kosongkan `ACCESS_DYNAMIC_GROUPS` dan pastikan switch global `false`. Assignment database tidak
dihapus saat rollback; data tersebut diperlukan untuk audit dan re-enable. Jangan menghapus role
system atau menjalankan SQL manual yang menghapus assignment akun.

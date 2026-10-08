# 19H — Operasional Admin, Tabel, Form, dan Export

`status: selesai-dengan-batasan-uat (2026-08-19)`

`depends_on: [19D-PENDAFTARAN-ONBOARDING-DAN-PROFIL-ANGGOTA, 19E-DASHBOARD-ANGGOTA-SIMPANAN-DAN-SHU, 19F-PAKET-DAN-TABUNGAN-UMROH, 19G-SURAT-KUASA-DAN-DOKUMEN-TATA-KELOLA]`

## Hasil akhir

Operator dapat menyelesaikan pekerjaan harian melalui pola daftar, filter, detail, form,
konfirmasi, export, dan feedback yang konsisten tanpa kehilangan kepadatan informasi.

## Graphify dan skill

```powershell
graphify query "Controller Index IndexApi CRUD exportXKSX Komponen input DataTables cooperative admin pages permission" --budget 4500
graphify path "Controller.IndexApi" "Komponen.input"
```

Muat skill redesign terpin. Gunakan hasil setiap handoff domain; jangan membuka refactor baru.

## Ownership

`owned_paths`:

- komponen tabel/form/modal Koperasi yang dipakai minimal tiga domain;
- `assets/mine/kjppt-cooperative-admin.css`;
- view daftar Anggota, Pegawai/Pengurus/Pengawas, Simpanan, Umroh, dan dokumen Admin;
- adapter presentasi pada `app/Controller.php` hanya bila benar-benar shared;
- test render/data-grid/export Admin.

`forbidden_paths`: formula, ledger, migration baru, HRIS, auth/session, hardcode permission di
`Link.php`, dan generic CRUD rewrite massal.

## Kontrak operasional

- Toolbar standar: judul/jumlah, search, filter aktif, reset, tindakan utama, export.
- Kolom aksi tetap terjangkau; aksi permission-sensitive tidak dirender jika tidak diizinkan.
- Filter memiliki default aman, URL/state yang dapat dipahami, dan batas query.
- Form create/edit menunjukkan konteks, required/optional, error dekat input, unsaved warning,
  loading, dan hasil sukses.
- Penghapusan Simpanan hanya tersedia untuk Admin. Single, massal, dan satu tahun memakai
  konfirmasi, transaksi, snapshot sebelum hapus, actor/time/device, dan alasan koreksi pada log.
- Bendahara, Management, Pengawas, dan anggota tidak mendapat izin hapus Simpanan dari controller,
  walaupun route legacy masih tercatat untuk kompatibilitas dispatcher.
- Data ledger Umroh, mutasi, tiket, pesan, perubahan, dan audit tetap non-deletable.
- Export memakai filter yang sama, metadata periode, format data benar, dan aman dari formula
  injection; nilai sensitif dimasking sesuai permission.

## Acceptance criteria

- Pola tabel/form konsisten tanpa menghilangkan field/aksi domain.
- Tidak ada query tanpa limit pada daftar besar atau request berulang yang tidak perlu.
- HTML/API/file response dan error status tetap benar.
- Browser Admin pada desktop/tablet/mobile dapat mencari, filter, detail, edit, batal, dan export.
- Regression memastikan akun non-Admin tidak memperoleh tombol atau endpoint sensitif.

## Verifikasi dan handoff

Lint, render/endpoint/permission/export tests, browser Admin dan Management, full PHPUnit,
`git diff --check`, dan `graphify update .`.

## Implementasi aktual 2026-08-19

- Admin dapat menghapus Simpanan yang salah input melalui tiga jalur lama: per baris, anggota
  terpilih pada bulan/tahun, atau seluruh Simpanan pada satu tahun.
- Setiap penghapusan mengambil snapshot record sebelum delete, menjalankan delete dan penulisan
  audit dalam satu transaksi, lalu commit hanya jika keduanya berhasil. Jika gagal, transaksi
  di-rollback dan pengguna menerima pesan yang aman.
- Log menyimpan actor, waktu, endpoint/device, kriteria, alasan default `Koreksi salah input oleh
  Admin`, dan nilai sebelum penghapusan. Password, token, dan secret tidak disalin ke log.
- Tombol UI memakai konfirmasi eksplisit, menjelaskan bahwa tindakan permanen, dan menampilkan
  hasil bahwa perubahan dicatat pada log.
- Jalur `MassAdd` memvalidasi pilihan anggota, periode, dan nominal sebelum query perubahan;
  tombol tambah tanpa anggota benar-benar disabled dan kegagalan backend memakai pesan ramah.
- Keputusan 19C yang sebelumnya menutup seluruh delete Simpanan telah digantikan oleh keputusan
  bisnis 2026-08-19; penghapusan tetap terbatas pada Admin dan dapat diaudit.

## Batasan UAT

Browser Admin dapat memverifikasi keberadaan tombol dan konfirmasi tanpa menekan aksi mutasi.
Uji eksekusi delete dengan data disposable wajib dilakukan sebelum production karena penghapusan
bersifat permanen, meskipun snapshot audit tersedia.

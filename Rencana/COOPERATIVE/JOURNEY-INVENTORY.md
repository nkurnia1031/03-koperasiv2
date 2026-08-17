# Inventaris Perjalanan Koperasi — Baseline 2026-08-16

`status: selesai-readonly`
`scope: 19A`

Dokumen ini mencatat perilaku yang benar-benar terlihat pada development dan hubungan route →
controller → tabel. Tidak ada mutasi database yang dijalankan. Screenshot hanya memakai data demo
lokal dan tidak boleh diunggah ke production.

## Persona dan entry point

| Persona | Entry point yang diuji | Hasil yang terlihat |
|---|---|---|
| Tamu | `Daftar` | Form HTML panjang tampil pada desktop/mobile. Submit kosong menampilkan pesan per field. |
| Anggota | `Profil`, `Simpanan`, `TabunganUmroh`, `SuratKuasaOnline` | Profil, saldo, paket/simulasi, tabungan aktif, tiket, dan surat yang sudah dibuat dapat dibaca. |
| Admin/operator | `Beranda`, `Anggota`, `Simpanan`, `TabunganUmroh`, `SuratKuasaOnline` | Dashboard, tabel admin, filter, export, dan aksi operasional tampil. |
| Management | Route dan permission terpetakan dari `Link.php`; browser evidence belum dibuat pada sesi ini. |

## Journey yang dipetakan

### 1. Pendaftaran anggota

- HTML: `Daftar` → `app\Master::Daftar` → `views/Pages/Daftar.blade.php`.
- Mutasi: `Master-Anggota-CRUD` → `app\Anggota::CRUD` → `anggota`, `rekening`, foto, dan
  verifikasi sesuai aksi.
- Field wajib mencakup identitas, rekening SHU, foto, tanggal, password, dan tanda tangan.
- Feedback yang terlihat: pesan wajib per field muncul setelah submit kosong; ini sudah lebih jelas
  daripada hanya memindahkan fokus ke input.
- Titik buntu: form hampir 1.000 baris dan sangat panjang; tidak ada ringkasan progres atau cara
  kembali ke bagian yang belum lengkap. Pada mobile, pengguna harus melakukan scroll panjang.
- Acceptance sukses sengaja tidak dijalankan agar tidak membuat anggota demo baru.

### 2. Login, beranda, dan profil

- Login: `Login` → `ProsesLogin` → `anggota`, `verifikasi`, dan `user_session`.
- Anggota diarahkan ke `Profil`; `app\Anggota::Profil` menggabungkan `anggota`, `rekening`,
  `simpanan`, `shu`, dan `surat_kuasa` melalui helper model.
- Desktop cukup terbaca, tetapi pada mobile kartu profil menjadi sangat panjang, tombol aksi
  berdekatan dengan bottom navigation, dan beberapa gambar kartu/foto demo terlihat gagal dimuat
  atau terpotong.
- `Beranda` menghitung total koperasi dan untuk level Anggota mengarahkan ke Profil melalui
  JavaScript. Keputusan ini perlu dijelaskan di UI agar tidak terasa seperti halaman yang hilang.

### 3. Simpanan dan SHU

- HTML: `Simpanan` → `app\SimpananController::Index`.
- JSON: `Simpanan-Api` → `IndexApi` → `simpanan`, `anggota`, `rekening`, dan `shu`.
- Admin melihat sekitar 355 anggota pada development; tabel memuat seluruh kolom bulan dan total.
- Export tersedia melalui `Simpanan-XLSX`; cetak melalui `Simpanan-Cetak`.
- Pada mobile tabel hanya memperlihatkan kolom awal tanpa petunjuk horizontal scroll/card summary.
- Filter dan aksi `Hapus Data`/`Hapus bersih data` terlihat sangat menonjol. Karena data simpanan
  adalah data keuangan, kebijakan koreksi/hapus wajib dikonfirmasi sebelum redesign.
- SHU dibaca dari `shu` dan ditampilkan melalui Profil serta dashboard; belum ada journey anggota
  yang menjelaskan status atau rincian pembagian secara khusus.

### 4. Paket dan Tabungan Umroh

- HTML: `TabunganUmroh` → `app\TabunganUmrohController::Index`.
- JSON: `TabunganUmroh-Api` membaca paket aktif, jadwal aktif, tabungan anggota, mutasi, tiket,
  pesan, dan audit.
- Perubahan utama lewat `Komit`, `TiketStore`, pesan, persetujuan, dan eksekusi tiket.
- Tiga paket demo terlihat. Kartu paket memiliki `Detail`, `Brosur belum tersedia`, dan
  `Simulasikan`; kondisi brosur kosong diberi pesan yang cukup jelas.
- Anggota demo memiliki tabungan aktif: halaman progres, sisa target, riwayat setoran, dan tiket
  perubahan/pembatalan dapat dibaca tanpa membuat data baru.
- Konflik yang aman diuji secara baca: adanya tabungan aktif mengubah halaman dari simulasi menjadi
  progres dan menampilkan request yang sudah ada.
- Pada mobile kartu paket tersusun baik, tetapi halaman panjang dan bottom navigation dapat menutup
  bagian yang sedang dilihat.

### 5. Surat Kuasa Online

- Anggota: `SuratKuasaOnline` → `app\SuratKuasaOnlineController::Index` →
  `AnggotaNew::WithSurat` dan `surat_kuasa`.
- Anggota demo dapat melihat surat yang sudah dibuat, tanda tangan, dan tombol cetak.
- Admin: halaman tabel memakai `SuratKuasaOnline-Api`, export, cetak, dan aksi penghapusan massal.
- Desktop dokumen terbaca; mobile filter dan tabel sangat panjang, sedangkan data tabel cenderung
  hanya menyisakan nomor urut karena banyak kolom tidak cocok dengan lebar layar.
- Catatan keamanan: route API diberi akses banyak role di `Link.php`, sementara `IndexApi` membangun
  daftar anggota bersurat tanpa scope `idAnggota` eksplisit untuk non-Admin. Ini harus ditutup atau
  dibuktikan aman sebelum tahap implementasi.

### 6. Operasi admin dan akses ditolak

- Route admin utama: `Anggota`, `Simpanan`, `PaketUmroh`, `JadwalUmroh`, dan `SuratKuasaOnline`.
- Route halaman dan `-Api` terpisah secara konsisten pada browser: halaman mengembalikan HTML,
  sedangkan endpoint API diawali envelope JSON.
- Akses anggota ke `Anggota` pada browser berakhir kembali ke halaman Login, bukan halaman 403 yang
  menjelaskan bahwa menu tersebut hanya untuk pengelola. Ini dicatat sebagai masalah feedback akses;
  sesi browser anggota juga tidak stabil saat berpindah ke route terlarang.
- Tidak ada penghapusan, perubahan saldo, perubahan paket, atau export file yang dijalankan sebagai
  bagian audit.

## State evidence

| State | Evidence | Catatan |
|---|---|---|
| Index | `admin-beranda-desktop.png`, `admin-beranda-mobile.png` | Dashboard tampil; grafik mobile perlu pemeriksaan overflow. |
| Form | `public-daftar-desktop.png`, `public-daftar-mobile.png` | Form pendaftaran lengkap dan responsif, tetapi terlalu panjang. |
| Loading | `admin-simpanan-mobile.png` | State loading terlihat sebagai teks/animasi yang terpotong. |
| Loaded | `admin-simpanan-mobile-loaded.png` | Data akhirnya tampil setelah menunggu; tidak ada error page. |
| Empty | `admin-tabunganumroh-mobile.png` | Panel simulasi menampilkan instruksi memilih paket, tanpa error. |
| Validation | `public-daftar-mobile-validation.png` | Pesan wajib muncul dekat/di bawah field setelah submit kosong. |
| Success/read | `member-profil-mobile-auth.png`, `member-tabunganumroh-desktop.png`, `member-suratkuasaonline-desktop.png` | Data demo yang sudah ada dapat dibaca. |
| Conflict/business state | `member-tabunganumroh-desktop.png` | Tabungan aktif mengubah journey menjadi progres dan request. |
| Permission denied | `member-anggota-permission-real.png` | Percobaan membuka route admin berakhir di Login; perlu UX 403 yang eksplisit. |

## Handoff

Prioritas implementasi terkecil yang memberi dampak terbesar:

1. 19B: samakan shell, bottom navigation, state loading/error, dan perilaku mobile table tanpa
   menyentuh formula.
2. 19C: tutup gate akses/API dan tetapkan aturan data keuangan sebelum menambah schema.
3. 19D: pecah pendaftaran menjadi langkah yang dapat dinavigasi, tanpa mengubah payload backend.
4. 19E–19H: kerjakan domain satu per satu setelah data/permission gate diterima.

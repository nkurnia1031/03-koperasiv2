# Audit UX, Alur, Permission, dan Performa Koperasi — 2026-08-16

`status: selesai-readonly`
`metode: Graphify → scoped source review → agent-browser`

## Ringkasan eksekutif

Fondasi aplikasi sudah memisahkan halaman HTML dan endpoint API serta memiliki responsive shell,
bottom navigation, filter, export, dan feedback validasi pendaftaran. Masalah terbesar saat ini
berada pada keterbacaan operasi admin di mobile, pengelolaan data keuangan, scope data API, dan
ketidakseragaman state/response. Redesign berikutnya harus memperbaiki alur dan keselamatan data
bersamaan dengan visual.

## Temuan P0 — wajib sebelum redesign domain

| ID | Temuan berbasis bukti | Risiko | Gate |
|---|---|---|---|
| P0-01 | `SuratKuasaOnline-Api` diberi akses banyak role. `IndexApi` memakai daftar semua surat dan tidak terlihat memiliki filter `idAnggota` khusus non-Admin. | Potensi kebocoran data anggota dan tanda tangan. | 19C harus membuktikan scope per persona atau menutup route. |
| P0-02 | `Simpanan-MassDelete`, `Simpanan-HapusTahun`, dan CRUD hapus menerima request langsung pada controller; guard CSRF/transaksi/audit tidak terlihat di controller. | Penghapusan data keuangan dapat terjadi tanpa pagar yang konsisten bila dispatcher tidak menutupnya. | Uji endpoint dengan CSRF salah, actor non-operator, dan rollback sebelum tombol diubah. |
| P0-03 | Data simpanan dipresentasikan sebagai data yang dapat dihapus, padahal kebijakan proyek sebelumnya memperlakukan data keuangan sebagai non-deletable/koreksi melalui prosedur. | Jejak saldo dapat hilang dan membingungkan operator. | Tetapkan keputusan bisnis di 19C; redesign tidak boleh menghapus data. |

P0-01 adalah temuan source-based yang memerlukan verifikasi endpoint berpersona. P0-02 tidak
menyatakan bypass sudah terbukti; guard terpusat wajib diuji, bukan diasumsikan.

## Temuan P1 — dampak langsung pada pengguna

| ID | Temuan | Bukti |
|---|---|---|
| P1-01 | Form pendaftaran sangat panjang, tanpa indikator langkah atau ringkasan field yang belum selesai. | Screenshot `public-daftar-*`; `Daftar.blade.php` sekitar 1.000 baris. |
| P1-02 | Loading Simpanan tampak seperti `Loadi ng...` dan pengguna tidak diberi estimasi/penjelasan saat data belum siap. | `admin-simpanan-mobile.png` lalu berhasil pada `admin-simpanan-mobile-loaded.png`. |
| P1-03 | Tabel Simpanan dan Anggota pada mobile memakai tabel lebar; kolom penting berada di luar viewport tanpa petunjuk scroll atau ringkasan kartu. | `admin-simpanan-mobile-loaded.png`, `admin-anggota-mobile.png`. |
| P1-04 | Tombol hapus pada Simpanan dan tombol aksi Anggota menonjol/berdekatan; tooltip dapat menutupi konten pada viewport kecil. | `admin-simpanan-mobile-loaded.png`, `admin-anggota-mobile.png`. |
| P1-05 | Dashboard mobile menampilkan grafik yang terlalu lebar untuk kartu; sumbu/plot dapat terpotong. | `admin-beranda-mobile.png`. |
| P1-06 | Profil mobile terlalu panjang; kartu/gambar identitas demo tampak gagal dimuat atau terpotong dan tombol download dekat bottom navigation. | `member-profil-mobile-auth.png`. |
| P1-07 | Tabungan Umroh sudah punya empty state yang baik, tetapi halaman paket/progres panjang dan bottom navigation dapat menutup konteks. Brosur demo belum tersedia. | `admin-tabunganumroh-mobile.png`, `member-tabunganumroh-desktop.png`. |
| P1-08 | Akses anggota ke route admin kembali ke Login tanpa alasan yang dapat dipahami. | `member-anggota-permission-real.png`; perlu dibedakan dari sesi browser yang kedaluwarsa. |
| P1-09 | Respons API tidak seragam. Simpanan memiliki `status/message/data/errors`, Surat Kuasa hanya `status/data`, sedangkan catch Tabungan Umroh masih menyertakan `error` mentah. | `SimpananController`, `TabunganUmrohController`, `SuratKuasaOnlineController`; API browser tetap terbaca JSON. |

## Temuan P1 — data dan performa

- `AnggotaNew::WithRek`, `WithTotal`, dan `WithSurat` mengambil koleksi tabel besar lalu melakukan
  pencocokan di PHP. Ini menjadi bottleneck ketika jumlah anggota dan surat bertambah.
- `Anggota::Beranda` menjalankan agregasi `simpanan` per anggota di dalam loop; pola N+1 perlu
  diganti dengan agregasi sekali jalan setelah ada benchmark.
- `SimpananController::IndexApi` memuat seluruh simpanan untuk tahun terpilih dan seluruh anggota
  yang aktif untuk DataTables client-side. Limit UI bukan pengganti pagination server.
- `AnggotaController` dan `SuratKuasaOnlineController` memakai default limit besar dan helper yang
  mengumpulkan data verifikasi/surat secara penuh. Filter dan index perlu diukur sebelum ditambah.
- Perhitungan saldo, target Umroh, dan SHU tersebar pada controller/model/view. 19E dan 19F tidak
  boleh membuat formula kedua; rumus harus tetap satu sumber.

## Temuan P2 — kualitas pengalaman

- Header, sidebar desktop, bottom navigation, judul route, dan active state belum sepenuhnya seragam
  antara admin dan anggota.
- Form sudah memiliki label dan validasi, tetapi belum memberi ringkasan kesalahan yang bisa dipakai
  untuk melompat ke bagian pertama yang gagal.
- State `brosur belum tersedia`, empty simulation, dan data existing sudah ada; state error/network
  perlu dibuat sama bahasa dan bentuknya.
- Copy pada halaman admin masih berorientasi teknis (“Export XLSX”, “Hapus bersih”) dan perlu
  penjelasan dampak bagi operator.

## Kontrak perilaku untuk tahap berikutnya

1. HTML route tetap HTML; `-Api` tetap JSON.
2. Error pengguna harus ramah dan memakai HTTP status yang tepat; SQL, path, dan exception tidak
   boleh masuk response.
3. Aksi keuangan harus berupa koreksi/approval/audit atau arsip bisnis yang disetujui, bukan tombol
   hapus tanpa konteks.
4. Semua tabel mobile wajib memilih satu pola: ringkasan kartu, kolom prioritas, atau horizontal
   scroll dengan affordance yang jelas.
5. Responsive change tidak boleh mengubah formula, permission, kamera/GPS, workflow Umroh, atau
   struktur tanda tangan.

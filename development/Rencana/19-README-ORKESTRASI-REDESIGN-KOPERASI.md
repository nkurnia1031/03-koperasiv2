# Orkestrasi Redesign Koperasi Berbasis Alur dan Data

`status: selesai-dengan-batasan-uat — 19I selesai pada 2026-08-19; 99 UAT berikutnya`

`depends_on: [14H-AKSESIBILITAS-REGRESI-DAN-HANDOFF, 16F-REGRESI-KEAMANAN-DAN-HANDOFF]`

> Status terkini: 19I selesai-dengan-batasan-uat pada 2026-08-19; tahap berikutnya 99 UAT terbatas.

## Tujuan

Tahap 14F-14G telah merapikan visual dasar. Rangkaian 19 memperbaiki pengalaman end-to-end:
informasi, urutan tindakan, input, feedback, kualitas data, dan operasi Admin. Perubahan schema
boleh dilakukan hanya bila audit membuktikan bahwa state pengguna tidak dapat direpresentasikan
dengan aman oleh schema sekarang.

Stack tetap PHP MVC kustom, BladeOne, Bootstrap 4/SB Admin 2, DataTables, Select2, MySQL, dan
Phinx. Jangan membuat SPA, mengganti framework, atau memindahkan aturan bisnis ke JavaScript.

## Skill dan alat wajib

1. Jalankan Graphify sebelum membaca source.
2. Muat skill `redesign-existing-projects` yang dipin pada commit
   `e988add20dab0fa97d7a76781c48961c8184288e` sesuai `REDESIGN/UPSTREAM-LOCK.md`.
3. Gunakan `agent-browser` untuk baseline, interaksi, dan visual desktop/mobile.
4. Gunakan session tersimpan; kredensial hanya dari `development/AkunDemo.md` bila session kedaluwarsa.

Jika skill tidak tersedia atau hash tidak cocok, hentikan perubahan UI. AGY tidak digunakan
secara default: `agy: not used — temporary direct-execution policy`.

## Urutan

```text
19A Audit alur/data
  -> 19B Fondasi UX dan shell
  -> 19C Data quality dan schema gate
  -> 19D Pendaftaran, onboarding, profil
  -> 19E Dashboard anggota, Simpanan, SHU
  -> 19F Paket dan Tabungan Umroh
  -> 19G Surat Kuasa dan dokumen tata kelola
  -> 19H Operasional Admin, tabel, form, export
  -> 19I Aksesibilitas, regresi, UAT, handoff
```

Setiap tahap dijalankan oleh satu agent dan menghasilkan handoff. Tahap domain 19D-19G boleh
dikerjakan paralel hanya pada worktree terpisah setelah 19B dan 19C selesai serta ownership
tidak tumpang tindih. Integrasi schema, file pusat, dan regresi tetap serial.

## Status aktual

- `19A`: selesai read-only pada 2026-08-16. Artefak berada di `development/Rencana/COOPERATIVE/`.
- `19B`: selesai-dengan-batasan-uat pada 2026-08-16. Shell/layout/CSS/JS sudah diperbaiki;
  Tamu dan Admin teruji dengan `agent-browser`. UAT Anggota masih pending karena kredensial
  demo tidak berhasil melewati halaman Login.
- `19C`: selesai-dengan-batasan-data pada 2026-08-17. P0 scope Surat Kuasa dan penghapusan
  Simpanan sudah ditutup; 2 orphan Simpanan legacy pada `idAnggota=3` masih menunggu keputusan
  Admin/Bendahara. Tidak ada migration.
- `19D`: selesai-dengan-batasan-uat pada 2026-08-18. Pendaftaran publik sudah memakai service
  transaksional dengan validasi duplikat, upload foto tervalidasi, audit tersanitasi, dan halaman
  langkah berikutnya. Submit browser penuh menunggu database disposable.
- `19E`: selesai-dengan-batasan-uat pada 2026-08-18. Dashboard anggota, summary service read-only,
  rekap periode, SHU, dan active state Beranda sudah dibuat. UAT Anggota masih pending karena state
  `member-756350.json` yang tersedia membuka Admin dan login langsung tertahan anti-bot.
- `19F`: selesai-dengan-batasan-uat pada 2026-08-18. Paket/Jadwal Umroh mempertahankan archive,
  histori, dan perlindungan ledger; komitmen anggota sekarang divalidasi ulang di server dan pilihan
  jadwal dibuat eksplisit. UAT isolasi anggota masih pending karena keterbatasan session demo.
- `19G`: selesai-dengan-batasan-uat pada 2026-08-18. Surat Kuasa memakai tanda tangan profil
  anggota dari server, duplicate guard, status dokumen, empty state, dan pesan error ramah sudah
  diterapkan. UAT Admin/pratinjau cetak lulus; UAT anggota masih pending karena keterbatasan session
  demo. Tahap berikutnya `19H`.
- `19H`: selesai-dengan-batasan-uat pada 2026-08-19. Admin dapat menghapus Simpanan salah input
  dengan konfirmasi, snapshot sebelum hapus, transaksi, dan audit. Actor selain Admin tetap ditolak;
  ledger Umroh tetap non-deletable. UAT mutation memakai database disposable masih direkomendasikan.
- `19I`: selesai-dengan-batasan-uat pada 2026-08-19. Toast mobile sudah ditempatkan di atas
  Bottom Navigation dengan safe-area offset, width guard, layering, dan reduced-motion contract.
  PHPUnit dan source regression lulus; UAT visual interaktif tetap menunggu session Admin valid
  atau database disposable karena login demo lokal tertahan.

## Prinsip pengalaman pengguna

- Beranda menjawab: status saya, nilai penting, tindakan berikutnya, dan bantuan.
- Form panjang memakai pengelompokan/progres yang jelas, validasi dekat input, ringkasan sebelum
  kirim, loading, pencegah submit ganda, dan pemulihan kegagalan.
- Jangan menyimpan KTP, password, rekening, atau tanda tangan di `localStorage`.
- Tabel desktop tetap padat; mobile memakai card summary atau scroll terkontrol.
- Nilai uang, tanggal, status, dan aksi memakai istilah konsisten dan bahasa non-teknis.
- Empty/loading/error/success/permission-denied harus dirancang, bukan hanya happy path.
- Aksi destruktif menjelaskan dampak dan memakai archive/cancel bila data memiliki histori.
- Komponen bersama baru dibuat setelah pola nyata dipakai minimal tiga tempat.

## Kontrak data dan schema

- Tahap visual tidak boleh mengubah formula, saldo, histori, permission, atau kontrak endpoint.
- Migration hanya boleh dibuat pada 19C atau bila file domain secara eksplisit memberi ownership.
- Setiap perubahan schema wajib additive, reversible, memiliki backfill deterministik,
  reconciliation query, backup lokal terverifikasi, dan rencana rollback aplikasi.
- Jangan menormalisasi ulang ledger Simpanan/Umroh tanpa bukti rekonsiliasi 100%.
- State baru harus memiliki owner dan lifecycle jelas. Prefer session/config/file statis sebelum
  tabel baru jika kebutuhan tidak memerlukan persistence lintas perangkat.
- Database development/local dipakai setelah backup; database production tidak disentuh.

## Persona dan arsitektur informasi

- Tamu/calon anggota: daftar, memahami syarat, mengirim data, melihat langkah berikutnya.
- Anggota: beranda, profil, simpanan/SHU, Umroh, Surat Kuasa, panduan.
- Operator/Admin: anggota, keuangan, Umroh, dokumen/tata kelola, konfigurasi, audit.
- Management: ringkasan dan laporan sesuai permission, bukan seluruh tombol operasional.

Menu berasal dari permission dinamis. Jangan menambah hardcode akses baru ke `Link.php` bila
registry/metadata akses dapat digunakan.

## Kontrak visual

Pertahankan identitas KJPPT: teal `#135058`, teal gelap `#0F4147`, aksen `#2D8F9C`, krem
`#F1F2B5`, canvas `#F5F7F6`, teks `#1F2933`, dan border `#D9E2E1`. Gunakan Plus Jakarta Sans,
tabular figures untuk angka, kontras WCAG AA, focus ring terlihat, dan reduced motion.

Redesign harus terasa seperti produk operasional yang tenang dan terpercaya, bukan kumpulan
card dekoratif. Hierarki, keterbacaan, feedback, dan kecepatan tindakan lebih penting daripada
ornamen.

## Verifikasi bersama

- `php -l` untuk PHP/Blade yang berubah dan test terfokus.
- PHPUnit penuh sebelum 19I selesai.
- Route halaman tetap HTML; API tetap JSON; file response tetap file.
- Mutation: CSRF, permission, backend validation, transaction, audit, dan status HTTP benar.
- `agent-browser`: `1440x900`, `1024x768`, `390x844`, `360x800` untuk persona relevan.
- Tidak ada overflow, warning PHP, SQL/path mentah, error console, dead action, atau data sensitif
  di screenshot/log.
- Migration `up/down/up` di local setelah backup dan rekonsiliasi.
- Jalankan `graphify update .` setelah setiap tahap yang mengubah source/dokumen.

## Format handoff

```markdown
## Handoff 19X
- Status:
- Skill commit/hash:
- Graphify query:
- Files changed dan diff --stat:
- Schema/backfill/reconciliation:
- Route/payload/permission yang berubah:
- Browser role/viewport/state:
- Test dan hasil:
- Risiko/UAT tersisa:
- Perubahan di luar owned_paths: tidak ada / jelaskan
```

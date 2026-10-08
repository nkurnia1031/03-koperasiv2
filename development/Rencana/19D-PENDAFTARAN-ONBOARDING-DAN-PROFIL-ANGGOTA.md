# 19D — Pendaftaran, Onboarding, dan Profil Anggota

`status: selesai-dengan-batasan-uat (2026-08-18)`

`depends_on: [19C-DATA-QUALITY-DAN-SCHEMA-GATE-KOPERASI]`

## Hasil akhir

Calon anggota memahami syarat, dapat mengisi formulir panjang tanpa kebingungan, memperoleh
feedback per field, meninjau data sebelum mengirim, dan mengetahui langkah berikutnya. Anggota
aktif dapat melihat kelengkapan dan memperbarui field yang memang diizinkan.

## Graphify dan skill

```powershell
graphify query "Daftar Master Daftar Anggota CRUD BerhasilDaftar Profil rekening tandaTangan validation upload" --budget 4000
graphify path "Daftar.blade.php" "Master-Anggota-CRUD"
```

Muat skill redesign terpin. Baca audit, data contract 19C, dan maksimal 12 file alur ini.

## Ownership

`owned_paths`:

- `views/Pages/Daftar.blade.php` dan `BerhasilDaftar.blade.php`;
- view Profil/Form Anggota yang dipakai onboarding;
- `app/Cooperative/Membership/**`;
- bagian `Daftar`/`BerhasilDaftar` pada `app/Master.php`;
- jalur create/update terkait pada `app/Anggota.php` hanya bila adapter service diperlukan;
- `development/tests/Cooperative/Membership/**`.

`forbidden_paths`: login/OTP, HRIS Identity, Simpanan/Umroh, role engine, dan CRUD Anggota di luar
alur membership yang ditugaskan.

## Kontrak UX dan data

- Tampilkan ringkasan syarat, estimasi waktu, dokumen yang dibutuhkan, dan privasi sebelum form.
- Kelompokkan: identitas, alamat/kontak, pekerjaan, rekening, akun, foto, tanda tangan, review.
- Progressive disclosure boleh digunakan, tetapi HTML required/label tetap valid.
- Validasi frontend dan backend memakai aturan yang sama secara eksplisit; error fokus ke field
  pertama serta menampilkan ringkasan tanpa menghilangkan input lain.
- Password tidak pernah dikembalikan, dilog, dipertahankan di draft, atau ditampilkan ulang.
- Nomor anggota final tidak boleh dibuat melalui race-prone `last + 1` tanpa transaction/unique
  constraint atau generator yang aman.
- Pembuatan anggota, rekening, application state, dan audit harus atomic.
- Setelah submit tampilkan nomor referensi/status/langkah berikutnya; jangan hanya `Berhasil`.

## Acceptance criteria

- Form dapat diselesaikan pada mobile tanpa horizontal scroll atau kehilangan tanda tangan.
- Duplicate NIK/email/nomor pekerja/rekening ditolak per field dan rollback penuh.
- File memeriksa MIME/ukuran; tanda tangan dinormalisasi konsisten.
- Refresh/kegagalan jaringan tidak menyebabkan double insert.
- Tamu tidak dapat melihat data pendaftar lain; Admin hanya melihat sesuai permission.
- Alur lama tetap kompatibel atau memiliki redirect/adapter teruji.

## Verifikasi dan handoff

Lint, service/transaction/duplicate/upload test, HTML validation, `agent-browser` Tamu dan
Anggota pada empat viewport, lalu `graphify update .`.

## Implementasi aktual 2026-08-18

- Pendaftaran publik sekarang memakai `MemberRegistrationService`; jalur CRUD Admin tetap
  dipertahankan sebagai adapter lama.
- Validasi backend menghasilkan error per field untuk identitas, email, nomor pekerja, password,
  tanda tangan, dan foto. Password tidak pernah dimasukkan ke audit atau pesan pengguna.
- Pembuatan akun dan rekening berada dalam satu transaksi. Kegagalan penyimpanan rekening
  melakukan rollback penuh dan membersihkan foto yang baru dibuat.
- Pengecekan NIK, email, dan nomor pekerja dilakukan di dalam transaksi setelah lock sequence
  anggota. Nomor anggota dibuat dari ID auto-increment setelah akun berhasil dibuat sehingga tidak
  memakai pola `last + 1`.
- Audit pendaftaran hanya mencatat ID, nomor referensi, dan nama field; tidak mencatat password,
  password confirmation, atau payload formulir.
- Berhasil daftar sekarang menjelaskan status menunggu verifikasi dan langkah berikutnya.
- Tidak dibuat migration atau perubahan ledger. Status onboarding tetap mengikuti tabel
  `verifikasi` existing; workflow draft/revision/approved masih deferred sesuai gate 19C.

## Batasan UAT

- Browser test tidak membuat anggota baru pada database development tanpa persetujuan eksplisit,
  karena pendaftaran membuat akun dan rekening nyata.
- UAT submit penuh wajib memakai database disposable atau fixture yang dapat dibersihkan.
- Keputusan dua orphan Simpanan pada `idAnggota=3` tetap menjadi gate data 19C; tidak disentuh oleh
  tahap ini karena tidak berhubungan dengan pendaftaran baru.

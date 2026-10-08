# 19A — Audit Alur, Data, dan Baseline Koperasi

`status: selesai-readonly (2026-08-16)`

`depends_on: [19-README-ORKESTRASI-REDESIGN-KOPERASI]`

## Hasil akhir

Tersedia peta perjalanan pengguna dan baseline yang menjelaskan masalah nyata sebelum UI atau
schema diubah. Audit harus membedakan masalah visual, alur, data, permission, performa, dan
aturan bisnis.

## Graphify dan konteks

```powershell
graphify query "koperasi Daftar Beranda Profil Anggota Simpanan SHU Umroh SuratKuasa admin route controller model data flow" --budget 4500
graphify path "Daftar" "anggota"
graphify path "SimpananController" "Simpanan"
```

Baca maksimal 12 file source hasil Graphify, `14F`, `14G`, kontrak akses tahap 16, dan schema
SQL terbaru. Jangan membaca dump data pengguna atau mencetak field sensitif.

## Ownership

`owned_paths`:

- `development/Rencana/COOPERATIVE/AUDIT-UX-2026.md`;
- `development/Rencana/COOPERATIVE/JOURNEY-INVENTORY.md`;
- `development/Rencana/COOPERATIVE/DATA-DECISIONS.md`;
- `development/Rencana/COOPERATIVE/BASELINE-MANIFEST.md`.

`forbidden_paths`: seluruh source, migration, `.env`, data upload, cache, dan database mutation.

## Cakupan audit

Uji persona Tamu, Anggota, Admin/operator, dan Management pada alur berikut:

1. daftar anggota sampai mengetahui langkah setelah submit;
2. login, beranda, profil, dan perubahan data;
3. membaca saldo/riwayat Simpanan dan SHU;
4. melihat paket, simulasi, membuka tabungan, setoran, tiket, dan pembatalan Umroh;
5. membuat/mencetak Surat Kuasa;
6. Admin mencari, memfilter, mengubah, mengarsipkan, mencetak, dan mengekspor data;
7. kegagalan: input salah, data kosong, tidak punya akses, jaringan gagal, konflik, dan file hilang.

Untuk setiap alur catat: tujuan, entry point, langkah, field, keputusan, feedback, status akhir,
titik buntu, jumlah klik, route HTML/API, tabel sumber, permission, dan severity.

## Langkah

1. Jalankan Graphify dan buat route/data-flow map.
2. Gunakan `agent-browser` dengan session per persona pada empat viewport standar.
3. Capture state index, form, loading, empty, validation, success, conflict, dan permission denied.
4. Audit query/list besar secara read-only: pagination, N+1, limit, dan kalkulasi di PHP.
5. Isi `DATA-DECISIONS.md` dengan kandidat `accepted`, `rejected`, atau `deferred`; tahap ini
   tidak boleh menerapkan keputusan tersebut.
6. Prioritaskan dengan P0/P1/P2 berdasarkan dampak pengguna dan risiko data, bukan selera visual.

## Acceptance criteria

- Seluruh alur memiliki bukti desktop/mobile dan route/data owner.
- Masalah lama 14F/14G tidak dicatat ulang tanpa bukti masih terjadi.
- Tidak ada data production atau kredensial dalam artefak.
- Setiap usulan tabel/kolom menjelaskan kebutuhan state yang tidak dapat ditangani schema kini.
- Handoff merekomendasikan urutan perubahan terkecil yang memberi dampak terbesar.

## Verifikasi dan handoff

Validasi semua tautan/path dokumen, `git diff --check`, lalu `graphify update .`. Berhenti tanpa
mengubah source dan serahkan daftar P0 serta keputusan data kepada 19B/19C.

Hasil aktual tersimpan di `development/Rencana/COOPERATIVE/`: `JOURNEY-INVENTORY.md`, `AUDIT-UX-2026.md`,
`DATA-DECISIONS.md`, dan `BASELINE-MANIFEST.md`. Tahap berikutnya adalah 19B; P0-01 dan P0-02
menjadi gate keamanan sebelum perubahan schema pada 19C.

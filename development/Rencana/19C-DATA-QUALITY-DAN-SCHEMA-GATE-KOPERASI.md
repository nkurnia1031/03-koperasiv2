# 19C — Data Quality dan Schema Gate Koperasi

`status: selesai-dengan-batasan-data (2026-08-17)`

`depends_on: [19A-AUDIT-ALUR-DATA-DAN-BASELINE-KOPERASI, 19B-FONDASI-UX-DAN-SHELL-KOPERASI]`

## Hasil akhir

Keputusan perubahan data untuk UX dibuat secara eksplisit. Hanya perubahan `accepted` dari
`development/Rencana/COOPERATIVE/DATA-DECISIONS.md` yang diimplementasikan, dengan migration aman,
backfill, rekonsiliasi, dan rollback.

## Graphify dan konteks

```powershell
graphify query "anggota rekening verifikasi simpanan shu umroh surat kuasa schema foreign key lifecycle audit registration" --budget 4500
graphify path "Master-Anggota-CRUD" "anggota"
graphify path "TabunganUmrohController" "umroh_tabungan_mutasi"
```

Baca schema SQL terbaru, migration terkait, service/controller pemilik, dan keputusan 19A.

## Ownership

`owned_paths`:

- migration Phinx baru berprefix tujuan `coop_` atau perubahan additive tabel legacy;
- `app/Cooperative/Data/**`;
- `app/SimpananController.php` dan `app/SuratKuasaOnlineController.php` hanya untuk hardening
  P0 yang telah dibuktikan audit 19A;
- `development/tests/Cooperative/Data/**`;
- pembaruan `development/Rencana/COOPERATIVE/DATA-DECISIONS.md`.

`forbidden_paths`: view, CSS, `Link.php`, data production, migration HRD, dan rewrite ledger.

## Gate keputusan

Tabel/kolom baru hanya layak bila semua jawaban berikut `ya`:

1. Apakah state pengguna tidak dapat direpresentasikan dengan schema sekarang?
2. Apakah owner, lifecycle, retention, permission, dan audit jelas?
3. Apakah backfill dapat dihitung deterministik tanpa menebak data?
4. Apakah aplikasi lama tetap kompatibel selama rollout?
5. Apakah manfaat UX lebih besar daripada biaya migrasi dan operasi?

Kandidat yang wajib dinilai, bukan otomatis dibuat:

- lifecycle pendaftaran `draft/submitted/revision/approved/rejected` dan event history;
- status kelengkapan profil dan dokumen;
- metadata file serta checksum;
- indeks untuk pencarian/filter/timeline;
- katalog bank server-side bila benar-benar harus dikelola Admin;
- status history anggota.

Pilihan UI sederhana, filter tersimpan, atau preferensi tampilan memakai session/localStorage
non-sensitif lebih dahulu. KTP, password, rekening, tanda tangan, dan payload formulir tidak
boleh disimpan di localStorage.

## Larangan khusus data keuangan

- Jangan mengubah sumber kebenaran saldo Simpanan atau Umroh hanya demi tampilan.
- Jangan memindahkan/menghapus mutasi, tiket, audit, atau histori.
- Indeks atau read model boleh dibuat bila hasilnya direkonsiliasi 100% terhadap query lama.
- Perubahan nominal memakai integer/decimal terdefinisi, bukan string Rupiah.

## Langkah dan acceptance criteria

1. Backup database local terverifikasi dan catat checksum di luar repository.
2. Jalankan query profil data: null, duplicate, orphan, format, dan cardinality tanpa mencetak PII.
3. Implementasikan hanya keputusan accepted dengan migration idempotent/reversible.
4. Buat backfill dan reconciliation test sebelum route memakai schema baru.
5. Jalankan `up/down/up`; rollback tidak boleh merusak data legacy.

Selesai bila old code tetap berjalan, rekonsiliasi lulus, tidak ada orphan/duplicate baru, dan
setiap perubahan memiliki catatan rollback. Akhiri dengan `graphify update .`.

## Implementasi aktual 2026-08-17

- Tidak dibuat migration: keputusan accepted 19C dapat diterapkan dengan schema existing dan
  perubahan additive pada policy/controller.
- P0-01 ditutup dengan `CooperativeDataPolicy`: actor non-operator hanya boleh membaca Surat
  Kuasanya sendiri; operator koperasi tetap dapat membaca seluruh data sesuai permission.
- P0-02 ditutup pada baseline 2026-08-17: seluruh jalur penghapusan Simpanan sempat berhenti
  sebelum query DELETE dan mengembalikan HTTP 409. Keputusan ini kemudian disupersede oleh
  keputusan bisnis 2026-08-19 dan implementasi 19H: Admin boleh menghapus dengan transaksi,
  snapshot sebelum hapus, dan audit.
- `SuratKuasaOnline-HapusAll` dibatasi Admin dan mengembalikan HTTP 403 untuk actor lain.
- `SuratKuasaOnline-Api` mengembalikan content type JSON dan envelope additive `message/errors`
  tanpa mengubah struktur `data` yang dipakai klien lama.
- Query kualitas data read-only pada database development 2026-08-17:
  `anggota=370`, `simpanan=406`, `surat_kuasa=212`, `umroh_tabungan=1`,
  `umroh_tabungan_mutasi=1`; duplicate `noAnggota=0`, orphan Surat Kuasa `=0`, orphan
  Simpanan `=2` pada `idAnggota=3`.
- Dua orphan Simpanan dipertahankan utuh. Tidak ada dasar aman untuk menghapus, menggabungkan,
  atau memetakan ulang record tersebut secara otomatis.
- Gate schema/backfill tetap terbuka sampai Admin/Bendahara memutuskan perlakuan historis untuk
  orphan `idAnggota=3` dan keputusan tersebut dapat direkonsiliasi.

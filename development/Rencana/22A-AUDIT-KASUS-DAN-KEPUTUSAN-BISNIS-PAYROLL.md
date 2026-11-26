# 22A — Audit Kasus dan Keputusan Bisnis Payroll

## Hasil akhir dan acceptance

Tersedia kamus kasus penyesuaian payroll, matriks hak Admin/Bendahara/Pimpinan, keputusan
maker–checker, batas waktu, dan aturan yang membedakan koreksi draft dengan koreksi setelah
final. Tidak ada formula baru yang ditanam sebelum kasus bisnis disetujui.

Acceptance: setiap kasus memiliki pemilik, bukti, jenis dampak, approval berikutnya,
perlakuan pajak/BPJS, dan contoh nominal. Kasus ambigu dicatat sebagai keputusan UAT.

`depends_on`: `20F`, `21G`, `development/Rencana/11-PAYROLL-DAN-SLIP-GAJI.md`.

## Graphify dan konteks yang boleh dibaca

```text
graphify query "payroll adjustment draft review bendahara pimpinan audit source snapshot"
graphify path "PayrollService" "hr_payroll_adjustments"
```

Baca `PayrollService`, `PayrollCalculator`, `PayrollPolicyService`, schema payroll,
workflow, permission payroll, `development/Rencana/11`, `development/Rencana/21`, dan test payroll maksimal 8–12
file. Jangan membaca modul koperasi yang tidak menjadi sumber payroll.

## Kasus wajib

- `paid_minutes_delta`: pembenaran jam kerja tanpa mengubah absensi; menit signed, alasan,
  bukti, batas harian/bulanan, dan dampak gaji pokok otomatis.
- `bonus`: pendapatan satu kali dengan komponen, nominal, tanggal/periode, dan perlakuan
  taxable/BPJS yang jelas.
- `allowance_one_off` atau `other_earning`: tunjangan insidental yang tidak mengubah master.
- `overtime_correction`: hanya jika ada bukti dan tidak menggandakan lembur approved.
- `claim_correction`: koreksi klaim dinas verified dengan referensi settlement.
- `deduction`: kasbon/potongan lain yang telah disetujui; tidak boleh membuat net negatif
  pada finalisasi.
- `statutory_recalculation`: bukan angka bebas; ubah policy/komponen lalu hitung ulang.
- `post_final_correction`: reversal atau carry-forward ke periode berikutnya, bukan edit
  payroll final.

## Matriks keputusan

- Admin: review sumber, membuat usulan koreksi operasional/bonus, melihat dampak draft.
- Bendahara: memeriksa semua usulan, meminta bukti, membuat/menyesuaikan koreksi
  finansial, dan mengirim hasil terverifikasi ke Pimpinan.
- Pimpinan: menyetujui, menolak, atau mengembalikan payroll; tidak mengedit langsung.
- Auditor: baca-only sesuai scope; karyawan hanya melihat hasil/slip yang menjadi haknya.

Gunakan role yang sudah ada (`payroll_admin`, `bendahara`, `ketua`/label Pimpinan) melalui
permission, bukan pengecekan nama role hardcode di view.

## Langkah, keamanan, dan verifikasi

1. Cocokkan setiap kasus dengan kolom/detail payroll yang ada.
2. Tentukan siapa yang mengusulkan, memeriksa, menyetujui, dan menerima notifikasi.
3. Tulis contoh normal, duplikat, tanpa bukti, dan perubahan setelah approval.
4. Tandai keputusan yang harus dikonfirmasi HR/keuangan sebelum implementasi.

Jangan menyimpulkan aturan pajak atau BPJS hanya dari contoh software. Rujuk aturan resmi
dan simpan keputusan UAT. Jalankan lint dokumen/contract test yang tersedia dan `graphify
update .` bila ada perubahan kode. Browser tidak diperlukan pada tahap audit.

## Hasil audit tahap 22A

Audit selesai pada scope dokumentasi. Kamus kasus, matriks maker-checker, batas status,
contoh nominal, crosscheck schema/runtime, dan daftar keputusan UAT tersedia di
[`22A-DECISION-MATRIX-DAN-CROSSCHECK.md`](22A-DECISION-MATRIX-DAN-CROSSCHECK.md).

Temuan utama: tabel `hr_payroll_adjustments` masih legacy dan belum dipakai service; workflow
payroll serta permission adjustment/approve belum terdaftar; payroll masih draft dan
`finalization_enabled` tetap `false`. Karena itu tahap ini tidak menambah migration, route,
formula, atau perubahan data.

Status handoff: `DONE` untuk audit bisnis, dengan `UAT_PENDING` yang tercantum eksplisit pada
matriks keputusan. Tahap berikutnya adalah 22B setelah keputusan UAT-22A yang memblokir schema
dan segregation disetujui.

## Handoff 22A

- task: `22A`
- status: `DONE` untuk audit; implementasi tetap menunggu 22B dan keputusan UAT yang ditandai.
- files_changed: `development/Rencana/22A-AUDIT-KASUS-DAN-KEPUTUSAN-BISNIS-PAYROLL.md`, `development/Rencana/22A-DECISION-MATRIX-DAN-CROSSCHECK.md`
- schema/routes/permissions: tidak ada perubahan; gap legacy dan permission yang dibutuhkan dicatat.
- tests: focused payroll contract/calculation/period validation, `8 tests, 26 assertions`, PASS; `git diff --check`, PASS.
- graphify: query 22A, explain 22A, dan `graphify update .` PASS; graph diperbarui tanpa error.
- browser: tidak diperlukan pada tahap audit dokumentasi.
- risiko: keputusan batas menit, taxable/BPJS, reviewer pengganti, SLA, dan post-final correction masih `UAT_PENDING`.
- next: `22B-LEDGER-ADJUSTMENT-DAN-MIGRATION.md` setelah UAT-22A yang memblokir disetujui.
- agy: not used - temporary direct-execution policy.

## Ownership dan handoff

`owned_paths`: file baru `development/Rencana/22A*`, keputusan bisnis 22, dan crosscheck payroll.
Forbidden: source code, migration, `.env`, data produksi, dan view.

Handoff menyebut daftar kasus, status keputusan, konflik dengan rencana 21, dan rekomendasi
22B. `agy: not used — temporary direct-execution policy`.

## Update keputusan produksi — 2026-11-26

Pengguna mengonfirmasi rancangan payroll produksi sampai finalisasi dan pembayaran manual.
Keputusan yang dikonfirmasi dan perubahan terhadap default historis dicatat sebagai draft di
[`22A-DECISION-MATRIX-DAN-CROSSCHECK.md`](22A-DECISION-MATRIX-DAN-CROSSCHECK.md#addendum-keputusan-produksi-dan-pembayaran-manual-draft-2026-11-26).
Status dokumen ini untuk audit lama tetap historis; addendum draft belum mengaktifkan
finalisasi atau menyatakan UAT/production lulus.

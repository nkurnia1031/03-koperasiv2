# Rencana 22 — Review dan Penyesuaian Payroll Sebelum Finalisasi

## Tujuan

Menambahkan ruang review setelah payroll draft dihitung dan sebelum payroll disetujui
Bendahara/Pimpinan. Admin dan Bendahara dapat memperbaiki hasil akhir dengan alasan dan
bukti, tanpa mengubah absensi, lembur, cuti, perjalanan dinas, atau transaksi sumber.

Model yang dipilih adalah jurnal penyesuaian terpisah: hasil awal tetap terlihat, dampak
penyesuaian dihitung ulang, dan seluruh keputusan dapat ditelusuri. Payroll final dikunci;
koreksi setelah final masuk ke payroll periode berikutnya atau reversal berotorisasi.

## Status dan batas aman

Ini adalah rencana baru setelah `development/Rencana/21G-REGRESI-UAT-DAN-HANDOFF.md`. Payroll saat ini
masih draft dan `finalization_enabled` tetap `false` sampai UAT menyetujui formula, pajak,
BPJS, alur approval, dan bukti pembayaran.

PP 49 Tahun 2025 berstatus berlaku dan mengubah PP 36 Tahun 2021 tentang Pengupahan;
aturan aplikasi tidak boleh menganggap workflow ini menggantikan kebijakan perusahaan.
PPh 21 mengikuti PMK 168 Tahun 2023 dan keluaran bukti potong DJP. Tarif BPJS, batas upah,
dan perlakuan setiap komponen tetap configurable serta harus diverifikasi sebelum produksi.
Rujukan: [PP 49/2025](https://jdih.kemnaker.go.id/peraturan/detail/2802),
[PMK 168/2023](https://pajak.go.id/id/peraturan/petunjuk-pelaksanaan-pemotongan-pajak-atas-penghasilan-sehubungan-dengan-pekerjaan-jasa-1),
[panduan PPh 21 DJP](https://pajak.go.id/id/pemotongan-pajak-penghasilan-pasal-21), dan
[informasi BPJS Ketenagakerjaan untuk penerima upah](https://www.bpjsketenagakerjaan.go.id/penerima-upah.html).

## Urutan dan dependency

```text
22A Audit kasus dan keputusan bisnis
        ↓
22B Ledger adjustment dan migration
        ↓
22C Recalculation/preview payroll
        ↓
22D Workflow Admin → Bendahara → Pimpinan
        ↓
22E UI review dan penyesuaian
        ↓
22F Finalisasi, snapshot, slip, dan lock
        ↓
22G Regresi, browser UX, UAT, dan handoff
```

`depends_on`: `20F`, `21G`, workflow approval, payroll calculator, komponen gaji, audit,
dan notification. Tahap serial karena menyentuh nominal keuangan. `agy: not used —
temporary direct-execution policy` kecuali diaktifkan kembali secara eksplisit.

## Keputusan desain utama

- Absensi dan transaksi sumber bersifat read-only bagi fitur penyesuaian.
- Admin dapat membuat koreksi operasional dan bonus; Bendahara dapat mengoreksi nominal,
  memverifikasi bukti, serta mengubah usulan sebelum mengirim ke Pimpinan.
- Pembuat penyesuaian tidak boleh menyetujui penyesuaian yang sama.
- Pimpinan menyetujui atau mengembalikan hasil akhir, bukan mengedit nominal langsung.
- Semua perubahan setelah approval mengembalikan payroll ke tahap review yang tepat dan
  membatalkan persetujuan lanjutan.
- Draft boleh net negatif sebagai warning; finalisasi tetap ditolak.
- Nilai pajak/BPJS tidak boleh diedit sebagai angka bebas. Sistem harus menghitung ulang
  dari policy/komponen yang benar atau memakai adjustment khusus dengan permission dan alasan.

## Prinsip coding dan ownership

Gunakan MVC/BladeOne/EasyDB/Phinx yang sudah ada. Controller hanya HTTP, service aturan,
repository query, dan view state. Terapkan Clean Code, KISS, YAGNI, DRY secukupnya, SOLID
pragmatis, low coupling/high cohesion, serta separation of concerns. Jangan membuat generic
workflow atau form builder baru bila service payroll yang ada sudah cukup.

Setiap file tahap wajib memiliki `owned_paths`, forbidden paths, query Graphify, kontrak,
langkah, kegagalan/keamanan, verifikasi, dan handoff. Dilarang menghapus data absensi,
keuangan, audit, approval, atau payroll final.

## Kontrak alur umum

```text
draft dihitung
  → Admin review + adjustment
  → submit ke Bendahara
  → Bendahara review + adjustment/verifikasi
  → submit ke Pimpinan
  → approved / returned / rejected
  → finalisasi dan lock
```

Adjustment memiliki status `proposed`, `accepted`, `rejected`, atau `voided`. Hanya
`accepted` yang masuk preview. Perhitungan ulang idempotent dan menghasilkan snapshot/hash
baru tanpa menggandakan detail.

## Handoff minimum

```text
task: 22X
status: DONE|PARTIAL|BLOCKED
files_changed: [path]
schema/routes/permissions: ringkasan
tests: pass/fail + nama gagal
graphify: query + update
browser: session/viewport/action/response/feedback/state/persistence/negative path
risiko: nominal, pajak/BPJS, segregation, atau sumber data
next: tahap berikutnya
agy: not used — temporary direct-execution policy
```
## Status sesi 2026-09-09

Rangkaian 22 sudah diteruskan berurutan sampai implementasi dan regresi 22G. Status
keseluruhan masih **PARTIAL / NO-GO**: 22C preview, 22D workflow, 22E review UI, dan 22F
service snapshot/slip tersedia; migration `up/down/up` pada `testing_db` disposable dan UAT
core Admin/Bendahara/Pimpinan sudah terbukti untuk CRUD adjustment, self-approval denial,
dua langkah approval, reopen setelah adjustment baru, preview taxable/BPJS, finalisasi,
retry idempoten, slip, dan carry-forward pasca-final. Sign-off policy, UAT target database
aplikasi, locked/final reversal operasional, dan verifikasi production masih belum selesai.
Policy testing dan aplikasi tetap `finalization_enabled=false` setelah UAT.

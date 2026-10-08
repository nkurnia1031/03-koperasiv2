# 23A — Audit Baseline, Data, dan Typo Perjalanan Dinas

Status: **DONE untuk audit awal; keputusan satuan/rate masih pending pengesahan HR**.

`depends_on: [23-README-ORKESTRASI-TRIP-SETTLEMENT]`

## Tujuan

Membuat baseline fakta sebelum coding: apa yang sudah tersedia, apa yang rusak, mana yang hanya
copy/typo, mana yang merupakan mismatch kontrak data, serta keputusan bisnis yang belum lengkap.
Audit typo bukan pekerjaan kosmetik yang boleh dilewati; hasilnya menjadi acceptance gate UI.

## Graphify dan scope baca

Jalankan dari root:

```powershell
graphify query "BusinessTripService settlement itinerary route expense document approval history comment default expense typo" --budget 3000
graphify path "BusinessTripController" "WorkflowService"
```

Baca maksimal source yang dikembalikan Graphify, dengan prioritas:

- `app/HRD/Modules/BusinessTrip/module.php`;
- `BusinessTripController.php`, `BusinessTripVerificationController.php`;
- `BusinessTripService.php`, `BusinessTripRepository.php`, `SettlementCalculator.php`;
- migration BusinessTrip 20260810080000–20260810083000;
- `views/Pages/HRD/BusinessTrip/Index.blade.php` dan `Verification.blade.php`;
- `development/Rencana/10-PERJALANAN-DINAS-DAN-SETTLEMENT.md`, `Revisi-Dinas-Lembur.md`.

## Audit yang harus dibuat

Catat setiap temuan dalam register dengan kolom:

| ID | Path/line | Jenis | Teks/kontrak saat ini | Perbaikan | Dampak | Status |
|---|---|---|---|---|---|---|
| T-001 | ... | typo/copy/data/API/akses | ... | ... | rendah/sedang/tinggi | open/fixed/accepted |

Audit meliputi:

1. Label, placeholder, helper text, toast, validasi, empty state, table header, print view,
   export, email, dan notifikasi.
2. Konsistensi istilah Indonesia/Inggris: `Itinerary`, `Approval`, `Expense Summary`,
   `Comment History`, `Attachment`, `Default Expenses`, `Settlement`, `Bendahara`, `Ketua`,
   `Kereta api`, `eksekutif`, dan `Laundry`.
3. Typo awal yang telah terlihat pada baseline, termasuk `perintth`, `aujuan`, `sectra`,
   `Jaktrta`, “Ini” yang tidak konsisten, `transport_set` yang tidak sama dengan key backend
   `transport_sea`, serta istilah `Loundry`/`Keteta` pada brief.
4. Mismatch sumber data: form, controller, service, repository, migration, payload, dan
   snapshot harus memakai nama field yang sama.
5. Aksesibilitas: label terhubung input, error dekat field, fokus modal, nama tombol jelas,
   tabel mobile dapat digeser tanpa merusak konteks.
6. Copy yang berpotensi menjanjikan booking otomatis. Teks harus jelas bahwa sistem mencatat
   pengajuan/reimbursement dan status pemesanan kantor/on the spot.

## Keputusan bisnis yang wajib keluar dari 23A

- Apakah `Transport: 250` berarti Rp250.000, dan apakah satuannya per perjalanan, per rute,
  atau per hari?
- Apakah `Daily allowance: 100` berarti Rp100.000/hari, termasuk hari berangkat/pulang?
- Laundry Rp25.000 dihitung per claim, per malam, atau per hari?
- Apakah hotel, pesawat, dan kereta mempunyai ceiling yang dapat diubah dari master?
- Apakah “admin” adalah approval tahap pertama dan siapa user/role yang mengisi assignment-nya?
- Apakah edit tahap sebelumnya otomatis mengulang approval, atau hanya memerlukan acknowledgment?

Jika belum disahkan, simpan sebagai draft decision dan blokir auto-apply rate, bukan menebak.

## Acceptance criteria

- Register typo/copy/data tersedia dan mencakup view, API, service, migration, email/notifikasi,
  print, dan browser copy.
- Tidak ada kontradiksi terbuka antara `Revisi-Dinas-Lembur`, Plan 10, dan rencana 23 tanpa
  decision ID.
- Setiap rate memiliki satuan, role/applicability, booking mode, effective period, dan owner.
- Daftar file untuk 23B–23F sudah disetujui integrator.

## Ownership dan verifikasi

`owned_paths`: `development/Rencana/23A-*`, register audit di `development/Rencana/23/` bila
dibutuhkan, dan tidak mengubah source pada tahap audit.

`forbidden_paths`: source production, database, attachment nyata, credential, dan penyelesaian
typo langsung sebelum register disepakati.

Verifikasi: `git diff --check`; tidak ada test aplikasi karena tahap ini dokumentasi/audit saja.

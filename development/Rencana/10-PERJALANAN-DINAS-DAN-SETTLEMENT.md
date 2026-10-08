# Perjalanan Dinas dan Settlement

> Status: **vertical slice fungsional selesai dan controlled browser UAT lulus (13 Agustus 2026), production UAT masih pending**. Aggregate perjalanan, rute/plan dasar,
> pengajuan ESS, workflow submission, settlement biaya, kalkulator payable/refundable,
> endpoint, dan UI tersedia. Verifikasi finance, payroll claim contract, dan status trip sudah diselesaikan.
> SPPD dan PDF settlement dialihkan ke format HTML cetak via browser.
>
> Revisi client 10 Agustus 2026 terdokumentasi di `development/Rencana/Revisi-Dinas-Lembur.md`.
> Dinas harus diperlakukan sebagai reimbursement manual sederhana: tidak ada booking
> hotel/tiket/vendor otomatis. Karyawan mengajukan nama dinas, periode, tujuan,
> kendaraan darat/laut/udara, hotel, dan multi dokumen perintah dinas; Admin mengisi
> komponen klaim manual sebelum data masuk tagihan klaim dinas.

`depends_on: [04-MASTER-KARYAWAN-DAN-ORGANISASI, 05-APPROVAL-AUDIT-DAN-NOTIFIKASI]`

## Hasil akhir

Karyawan dapat mengajukan perjalanan dinas, memperoleh approval dan SPPD, lalu membuat settlement biaya dengan bukti. Finance dapat memverifikasi selisih dan menyediakan klaim yang layak ke Payroll.

## Graphify dan konteks

```powershell
graphify query "PDF cetak upload file approval export rekening employee perjalanan dinas settlement" --budget 3200
graphify path "Controller" "Rekening"
```

Baca Workflow/Identity/MasterData contract, pola upload/cetak proyek, dan ekstrak teks `development/ref/Trip_Settlement_REQ202604150130_0000038541.pdf`. Gunakan PDF sebagai referensi susunan informasi, bukan merek/vendor eksternal.

## Ownership

`owned_paths`:

- `app/HRD/Modules/BusinessTrip/**`
- `views/Pages/HRD/BusinessTrip/**`
- `development/tests/HRD/BusinessTrip/**`
- `upload/hrd/business-trip/.gitignore` bila diperlukan
- migration `20260810080000`–`20260810089999`

`forbidden_paths`: modul Workflow/Payroll, rekening lama, route/layout pusat, file PDF referensi.

## Schema

- `hr_business_trips`: trip_number/code unik, employee_id, purpose, trip_type, route_type, start/end, origin, destination, transport_mode, hotel_plan, status, approval_request_id, advance_amount, approved_at, completed_at.
- `hr_business_trip_routes`: trip_id, sequence, origin, destination, transport_mode, distance_km nullable.
- `hr_business_trip_cost_plans`: trip_id, expense_type, description, quantity, unit_amount, planned_amount.
- `hr_business_trip_settlements`: trip_id unik, submitted_at, verified_by/at, total_expense, advance_amount, payable_to_employee, refundable_by_employee, status, note.
- `hr_business_trip_expenses`: settlement_id, expense_type, description, quantity, unit_amount, total_amount, currency default IDR, receipt_path nullable, occurred_on.
- `hr_business_trip_settlement_history`: snapshot immutable setiap return, resubmit, atau verifikasi; menyimpan status, nominal, catatan, dan expense JSON.
- `hr_business_trip_documents`: trip_id, kind (`sppd`,`assignment`,`settlement`,`receipt`), path, version, generated_at, hash.

Master jenis biaya/rate bertanggal efektif dapat berada di module ini. Nilai plan dan settlement menggunakan integer rupiah; mata uang selain IDR disimpan dengan amount asli + rate snapshot bila benar-benar diperlukan, jangan membuat engine forex umum.

## Status dan service

- Trip: `draft`, `submitted`, `in_approval`, `approved`, `ongoing`, `awaiting_settlement`, `settled`, `rejected`, `cancelled`.
- Settlement: `draft`, `submitted`, `returned`, `verified`, `posted`.
- `BusinessTripService`, `SettlementCalculator`, `DocumentGenerator`, dan transition policy terpisah.
- Setelah trip approved, generate SPPD versioned. Setelah selesai, employee submit biaya; Bendahara/finance memverifikasi.
- Output payroll hanya nilai payable yang verified dan belum diposting. Posting memakai reference unik agar tidak ganda.
- Trip approved/ongoing menyediakan status bertanggal untuk Attendance tanpa menulis tabel attendance.

## Endpoint, UI, dokumen

- ESS request, route/cost plan, timeline approval, settlement dan upload receipt.
- Admin/finance inbox verification, return dengan alasan, mark paid/posted melalui adapter.
- Permission: `hrd.trip.self`, `hrd.trip.view`, `hrd.trip.manage`, `hrd.trip.verify`, `hrd.trip.cost.view`.
- PDF settlement memuat trip number/code, tujuan, periode, rute, rekening tersensor, rincian expense type/quantity/unit/total, advance, total dibayar/dikembalikan, dan timeline verifikasi.
- Route memakai prefix `HRD-BusinessTrip-*`. Event: `hr.trip.approved`, `hr.trip.started`, `hr.trip.completed`, `hr.trip.cancelled`, `hr.trip.settlement.verified`, dan `hr.trip.settlement.posted`.

## Langkah implementasi

1. Buat migration aggregate trip, route/plan, kemudian settlement/expense/document. (Selesai)
2. Implementasikan transition service dan settlement calculator dengan integer rupiah. (Selesai)
3. Hubungkan approval, dan document generator versioned (diganti dengan HTML print view SPPD dan Settlement). (Selesai)
4. Buat verified claim contract untuk Payroll dengan posting reference unik. (Selesai)
5. Tambahkan manifest, ESS/admin verification UI. (Selesai)

## Kegagalan dan keamanan

- Tolak end sebelum start, expense negatif, settlement sebelum trip selesai, duplicate settlement, receipt invalid, dan verify oleh actor tanpa scope.
- Dokumen hanya diunduh melalui endpoint berizin; gunakan hash untuk mendeteksi perubahan.
- Cancel setelah advance dibayar harus menghasilkan kewajiban pengembalian, bukan menghapus transaksi.
- Jangan menghapus receipt/audit yang sudah menjadi dasar settlement verified.

## Acceptance criteria

- Trip multi-rute dan biaya allowance/transport menghasilkan total yang benar.
- Contoh PDF referensi dengan total Rp5.000.000 dapat direpresentasikan tanpa hardcode jenis biaya.
- Advance lebih/kurang menghasilkan refundable/payable secara eksklusif.
- Settlement returned dapat diperbaiki dengan histori; verified tidak dapat diedit.
- Payroll contract idempotent dan tidak mengambil settlement belum verified.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, calculator/transition/upload/document test, lint, dan `graphify update .`. Handoff menyertakan DTO `VerifiedTripClaimForPayroll`, sample PDF nonproduksi, serta daftar rate/approval yang perlu UAT.

## Status revisi client

### Controlled browser UAT - 13 Agustus 2026

- Alur Karyawan -> Manager -> Bendahara -> settlement -> verifikasi selesai pada fixture lokal.
- Settlement Rp125.000 dengan advance Rp0 menghasilkan payable Rp125.000 dan status `verified`.
- Print SPPD dan settlement berhasil dibuka sebagai HTML pada desktop/mobile.
- Cabang returned -> resubmit sudah lulus dengan histori immutable; upload receipt nyata, refund
  advance, dan posting ke Payroll tetap pending.

DL-02 vertical slice reimbursement manual sudah tersedia: nama dinas, transport manual,
multi-dokumen, biaya klaim admin, status claim, dan route cetak berpermission. Uji browser
upload/approval/posting tetap wajib sebelum modul dianggap production-ready.

## Implementasi sinkronisasi approval

Sejak hardening 9 Agustus 2026, langkah workflow terakhir mengubah perjalanan menjadi
`approved`, `rejected`, atau `returned` secara transaksional dan mengisi `approved_at` hanya
untuk approval final. Pembuatan SPPD, receipt/PDF, verifikasi settlement, dan claim payroll
tetap merupakan pekerjaan lanjutan domain perjalanan.

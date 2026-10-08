# 23C — Management Default Expenses dan Rate

Status: **IMPLEMENTED PARTIAL — master versioned dan seed awal tersedia; pengesahan satuan/rate HR masih diperlukan**.

`depends_on: [23A-AUDIT-BASELINE-DATA-DAN-TYPO-DINAS, 23B-ITINERARY-DAN-WORKFLOW-APPROVAL]`

## Tujuan

Admin mengelola default expense dari halaman management tanpa mengubah histori settlement yang
sudah dibuat. Rate mempunyai versi efektif; perubahan master hanya berlaku pada trip/expense baru
atau ketika reviewer secara eksplisit memilih versi baru sebelum snapshot.

## Model master yang disarankan

Reuse `hr_business_trip_cost_plans` untuk transaksi trip. Buat master terpisah, misalnya
`hr_business_trip_expense_defaults`, bila audit tidak menemukan master yang dapat dipakai.

Field minimum:

- `code`, `label`, `category` (`transport`, `allowance`, `hotel`, `airfare`, `rail`, `laundry`,
  `other`);
- `amount_idr` nullable untuk rate tetap, `unit` (`claim`, `route`, `day`, `night`, `ticket`);
- `role_code` nullable untuk rate berdasarkan manager/karyawan/pengurus/pengawas;
- `transport_mode`, `transport_class`, `booking_mode`;
- `receipt_required`, `max_amount_idr` bila berupa ceiling;
- `effective_from`, `effective_until`, `active`, `archived_at`;
- actor, created/updated timestamp, dan audit reference.

Tidak boleh ada dua default aktif dengan code, applicability, dan periode yang overlap. Archive
adalah soft action. Existing expense menyimpan `default_id`, amount/unit/rate snapshot, dan source
agar perubahan master tidak mengubah angka masa lalu.

## Seed awal yang menunggu pengesahan HR

| Code | Label | Applicability | Nilai/rate | Unit | Booking mode |
|---|---|---|---:|---|---|
| `transport` | Transport | semua yang disetujui | usulan 250000 | pending | self/on the spot |
| `daily_allowance` | Daily allowance | peserta dinas | usulan 100000 | day | self |
| `hotel_manager` | Hotel Manager | manager | 750000 | night | office |
| `hotel_employee` | Hotel Karyawan | karyawan | 650000 | night | office |
| `hotel_officer_supervisor` | Hotel Pengurus/Pengawas | pengurus/pengawas | 1000000 | night | office |
| `air_economy` | Pesawat kelas ekonomi | udara | ceiling/rate master | ticket | office |
| `rail_executive` | Kereta api kelas eksekutif | kereta api | ceiling/rate master | ticket | on_the_spot |
| `laundry` | Laundry | peserta sesuai kebijakan | 25000 | pending | self/reimburse |

`pending` pada unit bukan nilai produksi. Record draft/seed diberi flag `needs_business_review`
dan tidak dipakai oleh calculator sampai 23A/HR mengesahkan satuannya.

## UI management

Halaman Admin menyediakan filter yang menyatu dengan tabel, bukan panel filter terpisah yang
membingungkan. Form create/edit menampilkan preview applicability dan effective period. Tindakan
archive, restore, dan bulk archive harus meminta konfirmasi, permission, dan reason.

Tabel master menggunakan DataTables dengan class langsung `table ... w-100`, pagination,
search, filter status/effective period, empty/loading/error state, dan aksi yang tetap terbaca
di mobile. Nominal memakai format rupiah hanya pada display; payload tetap numeric.

## Acceptance criteria

- Admin dapat membuat versi baru tanpa mengubah snapshot transaksi lama.
- Overlap periode/applicability ditolak 422 dengan field error yang jelas.
- Effective date mengunci rate yang dipakai saat expense dibuat/disubmit.
- Rate hotel terpilih berdasarkan role snapshot peserta, bukan label yang diketik user.
- Tarif pesawat/kereta mendukung class dan booking mode tanpa fake booking ke vendor.
- Unit belum disahkan tidak masuk perhitungan otomatis.
- CRUD tanpa permission ditolak 403 dan seluruh mutasi masuk audit.

`owned_paths`: service/repository/migration master expense, controller/API management, view
management/default expense, dan test policy/calculator.

`forbidden_paths`: penghapusan hard data transaksi, provider booking, payroll formula, dan
perubahan langsung pada settlement verified.

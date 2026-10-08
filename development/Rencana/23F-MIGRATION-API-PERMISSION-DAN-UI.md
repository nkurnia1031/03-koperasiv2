# 23F — Migration, API, Permission, dan UI Integrasi

Status: **IMPLEMENTED PARTIAL — migration, manifest, API, permission, dan UI sudah diperbarui; migration belum dieksekusi karena MySQL lokal unavailable**.

`depends_on: [23A-AUDIT-BASELINE-DATA-DAN-TYPO-DINAS, 23B-ITINERARY-DAN-WORKFLOW-APPROVAL, 23C-MANAGEMENT-DEFAULT-EXPENSES-DAN-RATE, 23D-SETTLEMENT-EXPENSE-SUMMARY-DAN-ATTACHMENT, 23E-APPROVAL-EDIT-REASON-DEFENSE-COMMENT-HISTORY]`

Catatan verifikasi 2026-09-15: migration telah diterapkan pada database development dan eksekusi
kedua tidak mengubah schema/data; route catalog, permission, API, dan UI sudah diregresikan.

## Migration

Migration Phinx dibuat additive, reversible sejauh aman, dan idempotent. Sebelum migration:

1. cek kolom/tabel/index existing;
2. buat backup development yang tervalidasi sesuai runbook;
3. backfill deterministic dan hitung reconciliation;
4. jalankan `up/down/up` pada database test;
5. jangan drop kolom/tabel lama sebelum snapshot/read-only compatibility disetujui.

Candidate migration:

- memperkaya `hr_business_trip_routes` menjadi itinerary atau membuat detail baru hanya jika
  audit 23A membuktikan perlu;
- master `hr_business_trip_expense_defaults` dengan effective period dan overlap constraint;
- metadata/snapshot pada `hr_business_trip_expenses` dan `hr_business_trip_cost_plans`;
- attachment metadata/version pada `hr_business_trip_documents`;
- comment dan change history domain;
- indeks trip, settlement, status, stage, effective period, dan lookup DataTables.

FK transaksi/history memakai RESTRICT. CASCADE hanya untuk detail murni yang tidak punya nilai
audit sendiri.

## API dan service

Gunakan pola route `HRD-BusinessTrip-*` yang sudah ada. Tambahkan route hanya setelah kontrak:

- itinerary read/write;
- detail/summary/attachments/comments/history;
- reviewer edit dengan `expected_version`, `reason`, `defense`;
- workflow decision Admin/Bendahara/Ketua;
- default expense CRUD/archive/restore;
- attachment upload/download versioned.

Envelope JSON, status HTTP, CSRF, validation, transaction, dan error user-friendly mengikuti
`01-KONTRAK-BERSAMA.md`. Controller hanya orchestration; aturan ada di service/repository.

Service wajib mengembalikan snapshot rate dan approval stage yang dipakai, bukan mengandalkan
query UI yang berbeda dari calculator.

## Permission compatibility

Pertahankan permission lama `hrd.trip.self`, `hrd.trip.view`, `hrd.trip.manage`, `hrd.trip.verify`,
dan `hrd.trip.cost.view` sebagai alias/kompatibilitas selama rollout. Jika matriks 23A menyetujuinya,
tambahkan permission lebih granular:

- `hrd.trip.review` — edit/review tahap yang ditugaskan;
- `hrd.trip.approve` — approve/return/reject sesuai stage;
- `hrd.trip.expense.manage` — CRUD default expense oleh Admin.

Jangan mengotorisasi hanya berdasarkan string role di controller. Admin, Bendahara, dan Ketua harus
memperoleh permission melalui runtime catalog/role mapping. Menu disembunyikan bila tidak berhak,
tetapi endpoint tetap wajib 403.

## UI

- Halaman Karyawan: form pengajuan, itinerary repeater, upload, dan status.
- Halaman Management Dinas/Settlement: filter menyatu dengan tabel, summary, timeline, edit,
  comment, attachment, dan action sesuai stage.
- Halaman Default Expenses: master rate dan archive.
- Semua tabel DataTables memakai class literal `w-100`; audit selector memastikan tabel yang
  dibuat JavaScript juga memilikinya.
- Copy final hanya memakai istilah yang lulus 23A. Jangan menambah library UI/framework baru.

`owned_paths`: module BusinessTrip, migration BusinessTrip, view BusinessTrip, test terkait,
dan permission declaration yang diminta integrator.

`forbidden_paths`: `Link.php`, layout/sidebar pusat, production `.env`, upload produksi, dan
provider eksternal booking/payment.

# 23B — Itinerary dan Workflow Approval

Status: **IMPLEMENTED PARTIAL — route, service, migration, dan UI tersedia; alur tiga role menunggu UAT database**.

`depends_on: [23A-AUDIT-BASELINE-DATA-DAN-TYPO-DINAS]`

Catatan verifikasi 2026-09-15: alur pengajuan employee dengan itinerary dan status `in_approval`
terbukti tersimpan melalui browser; pengujian keputusan Admin, Bendahara, dan Ketua per akun
masih menjadi UAT lanjutan.

## Itinerary

Gunakan `hr_business_trip_routes` sebagai baseline itinerary. Audit menentukan apakah cukup
menambah kolom atau membutuhkan tabel detail baru; jangan membuat `routes` dan `itineraries`
yang menyimpan data sama.

Setiap leg minimal mempunyai:

- `sequence_no`;
- `departure_date` dan, bila diperlukan, `departure_time`;
- `origin`, `destination`;
- `transport_mode`: darat, laut, udara, atau kereta api;
- `transport_class`: ekonomi, eksekutif, atau nilai custom yang disahkan;
- `booking_mode`: `office`, `on_the_spot`, atau `self_reimburse`;
- `is_trip_destination`;
- catatan singkat, actor, timestamp, dan version/lock.

Tanggal leg harus berada di antara tanggal trip. Asal leg berikutnya harus konsisten dengan tujuan
leg sebelumnya kecuali reviewer memberi alasan. Rute tidak boleh dihapus setelah dipakai pada
settlement; gunakan archive/replacement dan simpan snapshot.

## Workflow

Status minimum:

`draft → submitted → admin_review → bendahara_review → ketua_review → approved`

Cabang yang diperlukan:

`returned`, `rejected`, `cancelled`, `ongoing`, `awaiting_settlement`, `settlement_submitted`,
`settlement_returned`, `settlement_verified`, `settled`.

Urutan default:

1. **Admin** memeriksa kelengkapan, itinerary, attachment perintah dinas, dan dapat mengedit
   data pengajuan.
2. **Bendahara** memeriksa rate/default, rencana biaya, mode kantor/on the spot, dan dapat
   mengedit field dinas yang masih terbuka.
3. **Ketua** melihat perubahan lengkap, alasan, pembelaan, dan summary; dapat mengedit sebelum
   keputusan final lalu menyetujui, mengembalikan, atau menolak.

Assignment actor berasal dari workflow runtime. Role bukan satu-satunya otorisasi; route tetap
memeriksa permission dan scope organisasi. Karyawan tidak dapat menyetujui pengajuan sendiri.

## Edit dan snapshot

Setiap save reviewer harus membawa `expected_version`, `reason`, dan optional `defense`. Service:

- memvalidasi status dan ownership field;
- membandingkan version;
- menyimpan before/after yang disensor;
- membuat snapshot payload baru;
- mencatat actor, permission, waktu, correlation ID;
- menampilkan banner “diubah oleh … karena …” kepada tahap berikutnya.

Edit yang mempengaruhi nominal, tanggal, tujuan, rute, atau attachment wajib mengulang tahap
approval yang terdampak. Edit kosmetik boleh tetap pada tahap aktif, tetapi tetap diaudit.

## Acceptance criteria

- Karyawan dapat menambah minimal tiga leg dan refresh tetap menampilkan urutan/field yang sama.
- Admin, Bendahara, dan Ketua dapat melakukan edit scoped dengan alasan; no-permission mendapat 403.
- Concurrent edit menghasilkan 409 tanpa kehilangan perubahan pertama.
- Return meminta alasan, karyawan dapat menambahkan pembelaan, dan resubmit mempertahankan
  seluruh timeline.
- Approval final tidak dapat diedit langsung; amendment/reopen menghasilkan record dan approval baru.

`owned_paths`: service/repository/controller BusinessTrip, migration itinerary/workflow bila
disepakati, view itinerary/detail, dan test BusinessTrip workflow.

`forbidden_paths`: dispatcher pusat, approval domain modul lain, payroll final, dan delete audit.

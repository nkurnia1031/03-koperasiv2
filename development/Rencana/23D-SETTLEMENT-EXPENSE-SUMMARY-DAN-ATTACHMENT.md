# 23D — Settlement, Expense Summary, dan Attachment

Status: **IMPLEMENTED PARTIAL — form settlement, summary, attachment metadata, dan protected download tersedia; upload nyata menunggu UAT**.

`depends_on: [23B-ITINERARY-DAN-WORKFLOW-APPROVAL, 23C-MANAGEMENT-DEFAULT-EXPENSES-DAN-RATE]`

Catatan verifikasi 2026-09-15: endpoint/detail summary, comment history, audit perubahan, dan
protected document route tersedia; upload attachment nyata belum dijalankan pada browser UAT.

## Detail settlement

Halaman detail menggunakan satu alur yang mudah dipindai, dengan section/tab yang konsisten:

1. Informasi trip dan peserta;
2. Itinerary/rute;
3. Approval timeline;
4. Expense Summary;
5. Attachment;
6. Comment History;
7. action sesuai status dan permission.

“Trip Routes” pada baseline dinormalisasi menjadi “Itinerary Perjalanan” atau istilah Indonesia
yang disahkan dari 23A. Jangan mencampur judul Inggris dan Indonesia tanpa alasan UX.

## Expense Summary

Summary harus membedakan:

- planned/default amount;
- actual claim;
- amount edited/adjusted reviewer;
- approved amount;
- rejected amount dan alasan;
- total payable/refundable terhadap advance;
- total per kategori, per itinerary leg, dan grand total IDR.

Setiap baris expense minimal mempunyai code/label, quantity, unit, amount, occurred date/leg,
default/rate snapshot, attachment requirement, status, approved amount, dan reason bila berbeda
dari default. Negative amount ditolak; pembulatan dilakukan oleh calculation service.

Jika hotel/pesawat/kereta dipesan kantor, baris harus membedakan `office_booking` dari klaim uang
ke karyawan sehingga tidak terjadi pembayaran ganda. “On the spot” berarti karyawan dapat
menambahkan actual receipt sesuai policy, bukan sistem membeli tiket.

## Attachment

Reuse/extend `hr_business_trip_documents` bila memungkinkan. Metadata minimal:

- kind: assignment, itinerary_support, receipt, invoice, other;
- owner trip/settlement/expense;
- original name untuk display, random storage name, MIME nyata, size, SHA-256;
- uploader, timestamp, version, visibility, active/archive;
- scan/validation status bila infrastruktur tersedia.

Upload multi-file memakai MIME nyata, extension allowlist, ukuran maksimum yang dikonfigurasi,
nama acak, dan folder non-executable. Download/view melalui endpoint terproteksi; jangan memberi
path filesystem atau URL publik mentah. Penggantian file membuat version baru dan mempertahankan
versi lama untuk audit.

## UI dan DataTables

Expense dan attachment yang berbentuk tabel memakai `table ... w-100`, termasuk tabel yang dibuat
oleh JavaScript. Filter/status ditempatkan satu konteks dengan tabel. Pada mobile gunakan scroll
horizontal/kartu tanpa menghilangkan label field. Tombol submit disabled selama request dan feedback
menyebut state yang benar.

## Acceptance criteria

- Detail trip memuat itinerary, approval, summary, comments, dan attachment dalam satu konteks.
- Settlement returned dapat diedit/resubmit; verified tidak dapat diedit langsung.
- Summary angka sesuai calculator dan menyimpan snapshot default yang digunakan.
- Attachment invalid, oversized, dan unauthorized download ditolak dengan status HTTP yang benar.
- Print/HTML settlement menampilkan total, status, rate snapshot, approval timeline, dan dokumen
  yang relevan tanpa membocorkan path atau data sensitif.
- Tidak ada double claim saat expense office-booked juga muncul sebagai reimburse employee.

`owned_paths`: BusinessTrip settlement/expense/document service, controller/API, view detail,
print view bila perlu, migration additive, dan test attachment/summary.

`forbidden_paths`: upload produksi nyata, direct filesystem download publik, dan rewrite histori.

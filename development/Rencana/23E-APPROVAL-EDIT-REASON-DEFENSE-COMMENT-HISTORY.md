# 23E — Edit Beralasan, Pembelaan, Comment History, dan Audit

Status: **IMPLEMENTED PARTIAL — reason/defense, optimistic lock, comment, dan change history tersedia; concurrency perlu UAT database**.

`depends_on: [23B-ITINERARY-DAN-WORKFLOW-APPROVAL, 23D-SETTLEMENT-EXPENSE-SUMMARY-DAN-ATTACHMENT]`

Catatan verifikasi 2026-09-15: kontrak reason/defense, optimistic lock, comment, dan change
history lulus test source; concurrency dan edit lintas tiga aktor tetap menunggu UAT.

## Prinsip

Data karyawan boleh diperbaiki oleh Admin, Bendahara, dan Ketua sesuai tahap/scope. “Dapat
mengedit” bukan berarti histori ditimpa. Nilai lama, nilai baru, alasan, pembelaan, dan keputusan
tetap dapat dibaca oleh aktor yang berhak.

## Comment History

Jika tabel khusus belum ada, tambahkan `hr_business_trip_comments` dengan field konseptual:

- trip/settlement/expense/attachment target;
- `actor_id`, actor role/permission snapshot, created_at;
- `comment_type`: `reason`, `defense`, `review_note`, `return_reason`, `reject_reason`, `reply`;
- body yang divalidasi dan tidak berisi secret;
- `parent_comment_id` untuk reply/thread;
- visibility dan correlation ID.

Comment tidak boleh diedit atau dihapus setelah dipakai sebagai dasar keputusan. Koreksi teks
menggunakan comment baru yang mereferensikan comment lama.

## Edit history

Tambahkan domain change history atau integrasikan audit service yang sudah tersedia, dengan:

- entity dan entity ID;
- actor, role/permission, action, status, version sebelum/sesudah, timestamp;
- before/after/diff JSON yang disensor;
- `reason` wajib dan `defense` optional;
- approval request/stage yang terdampak;
- correlation/request ID, IP, user agent bila tersedia.

Jangan menyimpan password, token, biner foto/dokumen, atau rekening lengkap. Hash attachment boleh
disimpan sebagai metadata.

## Rule edit per aktor

| Aktor | Bisa edit | Bisa memutuskan | Wajib |
|---|---|---|---|
| Karyawan | draft milik sendiri, tanggapan return, settlement milik sendiri | submit/resubmit/cancel sesuai status | alasan perubahan dan pembelaan bila menanggapi |
| Admin | data trip, itinerary, attachment metadata, default/komponen sesuai scope | review, return, reject, approve tahap Admin | reason setiap edit/decision |
| Bendahara | field biaya, rate, itinerary yang berdampak biaya, attachment review | review, return, reject, approve tahap Bendahara | reason setiap edit/decision |
| Ketua | semua field yang masih terbuka sebelum final | approve final, return, reject | reason keputusan; defense bila memberi penjelasan |

Scope final harus berasal dari permission dan state. Setelah final/verified, perubahan hanya lewat
amendment/reversal. Pembuat tidak boleh menyetujui keputusan yang memerlukan separation of duties.

## UI interaksi

- Form edit menampilkan “Alasan perubahan” wajib dan “Pembelaan/penjelasan” multiline.
- Sebelum simpan, tampilkan ringkasan before → after pada field yang berubah.
- Timeline menampilkan aktor, peran, action, alasan, pembelaan, perubahan, attachment version,
  dan status.
- Filter comment history berdasarkan actor, stage, tipe, dan tanggal ditempatkan dekat timeline.
- Error validasi berada dekat input; comment panjang tidak menggeser action utama tanpa batas.

## Acceptance criteria

- Edit karyawan oleh Admin/Bendahara/Ketua terlihat di history tanpa menghilangkan nilai asli.
- Edit tanpa reason mendapat 422; access tanpa permission mendapat 403; stale version mendapat 409.
- Return/reject menampilkan alasan dan karyawan dapat memberi defense/reply.
- Approval berikutnya selalu melihat snapshot terbaru dan diff sebelumnya.
- Audit dan comment history tidak dapat di-hard-delete dari UI/API.
- Snapshot settlement verified dapat dibaca read-only.

`owned_paths`: BusinessTrip edit/comment/audit service/repository/controller/view dan test audit,
permission, concurrency, reason/defense.

`forbidden_paths`: generic audit schema milik modul lain tanpa kontrak integrator, penghapusan
record immutable, dan perubahan formula payroll.

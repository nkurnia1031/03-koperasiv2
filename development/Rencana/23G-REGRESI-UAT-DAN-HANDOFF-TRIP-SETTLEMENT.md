# 23G — Regresi, UAT, dan Handoff Trip Settlement

Status: **PARTIAL — contract test lulus; migration dan browser UAT pending karena layanan lokal menolak koneksi**.

`depends_on: [23F-MIGRATION-API-PERMISSION-DAN-UI]`

Catatan verifikasi 2026-09-15: full PHPUnit dan test terfokus lulus; browser membuktikan menu
management, DataTables/filter terintegrasi, default expense CRUD/archive dengan validasi overlap,
detail API, serta submit-refresh-cancel trip employee. Handoff implementation tersimpan di
`development/Rencana/23/23G-HANDOFF-IMPLEMENTATION.md`.

## Test matrix minimum

### Unit/service

- itinerary sequence, date range, transport class, booking mode, dan duplicate leg;
- default expense effective period dan overlap;
- role hotel Manager/Karyawan/Pengurus/Pengawas;
- unit dan integer rupiah untuk transport, daily allowance, laundry;
- office booking versus on-the-spot reimbursement;
- summary planned/actual/approved/rejected/payable/refundable;
- edit diff, required reason, optional defense, version conflict;
- transition Admin → Bendahara → Ketua, return, reject, resubmit, final lock;
- attachment MIME, size, hash, version, dan access scope.

### Endpoint/permission

Untuk setiap route uji guest 401, tanpa permission 403, method salah 405, CSRF 419, invalid 422,
stale version 409, success, retry/idempotency, dan error internal tanpa SQL/path mentah.

Permission minimum:

- Karyawan hanya mengelola trip/settlement sendiri;
- Admin dapat mengatur default expense dan review tahap Admin;
- Bendahara dapat review biaya dan tahap Bendahara;
- Ketua dapat keputusan final;
- user tanpa permission tidak dapat melihat nominal, attachment, comment, atau endpoint management.

### Migration/data

- `up/down/up` idempotent pada database development;
- backfill itinerary/default snapshot tidak menggandakan record;
- settlement/histori lama tetap dapat dibaca read-only;
- checksum/count/total sebelum dan sesudah migration cocok;
- rollback tidak menghapus transaksi/audit yang sudah ada.

## Browser acceptance

Gunakan `agent-browser`, persistent admin session dari
`development/tests/browser/.auth/admin.json`, dan satu scope:
`kjppt-23-trip-settlement`.

Data fixture diberi prefix unik dan dibersihkan hanya bila bukan data finansial/final/audit.
Jangan memasukkan credential ke test/log/screenshot.

Skenario minimal:

1. Karyawan membuat trip dengan tiga leg itinerary, upload dua attachment, dan submit.
2. Refresh: data, urutan itinerary, attachment metadata, dan status tetap ada.
3. Admin mengedit tujuan/transport dengan reason; diff muncul dan tahap berikutnya melihatnya.
4. Bendahara mengubah biaya dengan reason; summary membedakan planned, approved, dan payable.
5. Ketua melihat comment history, defense/reply, lalu approve/return/reject sesuai fixture.
6. Returned trip diperbaiki karyawan, diberi defense, resubmit, dan histori lama tetap terlihat.
7. Default expense manager membuat versi rate hotel; trip lama tidak berubah.
8. Input invalid (tanggal, nominal negatif, overlap rate, file salah, reason kosong) ditolak.
9. Akun tanpa permission ditolak dan tidak bisa membuka endpoint melalui URL langsung.
10. Desktop `1440x900` dan mobile `390x844`: tabel tidak membuat halaman overflow; DataTables,
    modal, focus, empty/loading/error state, dan label terbaca.

Setiap action dicatat terpisah: precondition, interaction nyata, method/status/content-type,
feedback, DOM/state result, persistence after refresh, negative path, dan screenshot. Screenshot
bukan bukti tunggal.

## Audit typo regression

Sebelum sign-off, ulangi register 23A pada:

- semua view BusinessTrip;
- toast/error/validation JSON yang terlihat user;
- print settlement/SPPD;
- email/notifikasi approval;
- label table/filter/action/default expense.

Tidak boleh ada kembali typo yang sudah berstatus `fixed`, mismatch `transport_sea`/form field,
atau copy yang mengklaim sistem melakukan booking otomatis. Test contract boleh memeriksa literal
copy yang stabil, tetapi jangan membuat test rapuh untuk teks yang memang dikelola sebagai konten.

## Handoff wajib

```text
task: 23G
status: DONE|PARTIAL|BLOCKED
scope: trip settlement + database/browser scope
files_changed: [path saja]
diff_stat: hasil ringkas
tests: command, exit code, pass/fail, failed names
graphify: query + graphify update/status
browser: precondition, action, response, feedback, state, persistence, negative path, screenshot
risiko: rate/unit, approval, attachment, permission, data, production, visual
keputusan: business decision ID untuk satuan dan tarif
next: UAT/rollout atau defect yang tersisa
agy: not used — temporary direct-execution policy
```

## Gate rollout

Status production tetap **NO-GO** bila unit/rate belum disahkan HR, attachment upload nyata belum
divalidasi, approval role belum diuji per akun, atau settlement/payroll posting belum mendapat
UAT finance. Tidak mengaktifkan booking vendor, transfer bank, atau payroll final hanya karena
route dan view sudah tersedia.

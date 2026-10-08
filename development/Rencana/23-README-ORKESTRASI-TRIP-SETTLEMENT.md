# Rencana 23 — Trip Settlement Perjalanan Dinas

> Status: **implementasi partial — source, migration, API, UI, dan audit awal sudah dibuat; migration database dan browser UAT menunggu layanan lokal tersedia**.
>
> Rencana ini menyelesaikan alur perjalanan dinas sampai settlement yang terlihat pada
> referensi: itinerary, approval, expense summary, comment history, attachment, dan
> management default expenses. Audit typo/copy menjadi gate wajib sebelum UI dinyatakan
> siap UAT.

`depends_on: [10-PERJALANAN-DINAS-DAN-SETTLEMENT, Revisi-Dinas-Lembur, 05-APPROVAL-AUDIT-DAN-NOTIFIKASI, 15-BROWSER-TEST-PER-MODUL]`

> Verifikasi terkini: source dan database development sudah diimplementasikan, migration Phinx
> berstatus `up`, browser UAT dasar employee-to-management lulus, dan Graphify sudah diperbarui.
> UAT approval tiga akun, upload attachment nyata, concurrency, serta sign-off rate/satuan HR
> tetap menjadi gate sebelum rollout production.

## Tujuan

Karyawan mengisi pengajuan dinas dan settlement. Sistem menyediakan itinerary yang jelas,
approval berurutan, ringkasan biaya, dokumen, serta percakapan yang dapat dipertanggungjawabkan.
Admin, Bendahara, dan Ketua dapat memperbaiki data yang ditulis karyawan selama proses belum
final; setiap perubahan harus mempunyai alasan, jejak before/after, dan masuk ke comment history.

Modul tetap berupa reimbursement manual. Sistem tidak melakukan booking hotel atau pembelian tiket
ke vendor. Untuk komponen yang ditandai “kantor”, sistem hanya mencatat bahwa pemesanan/biaya
dikelola kantor.

## Urutan pekerjaan

```text
23A audit baseline, kasus, data, dan typo
  -> 23B itinerary dan kontrak workflow approval
  -> 23C master default expenses dan rate bertanggal efektif
  -> 23D settlement, expense summary, attachment
  -> 23E edit beralasan, pembelaan, comment history, audit
  -> 23F migration, API, permission, UI, integrasi
  -> 23G regresi, browser UAT, keputusan rollout
```

Tahap dikerjakan serial. Jangan membuat tabel, migration, atau UI baru sebelum 23A mencatat
bagian yang dapat dipakai ulang dari modul BusinessTrip yang sudah ada.

## Baseline yang harus dipakai

Implementasi lanjutan harus mengaudit dan memperluas, bukan menggandakan:

- `hr_business_trips` untuk aggregate perjalanan;
- `hr_business_trip_routes` untuk rute/itinerary yang sudah tersedia;
- `hr_business_trip_cost_plans` untuk rencana/komponen klaim manual;
- `hr_business_trip_settlements` dan `hr_business_trip_expenses` untuk settlement;
- `hr_business_trip_documents` untuk dokumen/attachment versioned;
- `hr_business_trip_settlement_history` untuk snapshot status settlement;
- `BusinessTripService`, `SettlementCalculator`, `BusinessTripRepository`, dan
  `WorkflowService` sebagai service/repository yang sudah ada.

Jika tabel lama belum cukup, perubahan harus additive dan migration harus idempotent. Jangan
menghapus atau menimpa settlement, approval, attachment, atau histori yang telah ada.

## Keputusan bisnis yang menjadi baseline UAT

Semua nominal disimpan sebagai integer rupiah. Nilai ringkas yang diberikan user perlu disahkan
HR sebelum master diaktifkan; aplikasi tidak boleh menebak satuan secara diam-diam.

| Komponen | Nilai/aturan yang diminta | Normalisasi rencana | Catatan yang harus dikonfirmasi |
|---|---|---|---|
| Transport | `250` | usulan `Rp250.000` per klaim/per perjalanan | arti satuan dan apakah per rute atau per hari |
| Daily allowance | `100` | usulan `Rp100.000` per hari | apakah berlaku untuk hari berangkat/pulang |
| Hotel — Manager | `750` | `Rp750.000` per malam | dipesan kantor |
| Hotel — Karyawan | `650` | `Rp650.000` per malam | dipesan kantor |
| Hotel — Pengurus/Pengawas | `1 juta` | `Rp1.000.000` per malam | dipesan kantor |
| Pesawat | kelas ekonomi | rate aktual/ceiling dikelola master | pemesanan oleh kantor |
| Kereta api | kelas eksekutif | rate aktual/ceiling dikelola master | dibeli on the spot dan dapat direimburse |
| Laundry | `25.000` | usulan `Rp25.000` per claim | satuan per hari, malam, atau claim harus disahkan |

Perbedaan antara nilai input shorthand dan nilai rupiah harus muncul sebagai **pending business
decision** di 23A. Bila belum disetujui, record default boleh disimpan sebagai draft tetapi tidak
boleh dipakai otomatis untuk menghitung settlement.

## Alur bisnis target

1. Karyawan membuat draft berisi nama dinas, tanggal, tujuan, peserta, rute, transport, dan
   dokumen perintah dinas.
2. Karyawan menambahkan satu atau beberapa leg itinerary: tanggal keberangkatan, asal, tujuan,
   moda, kelas, status pemesanan kantor/on the spot, dan penanda tujuan.
3. Karyawan mengirim pengajuan. Sistem membuat snapshot payload awal dan approval request.
4. Approval berjalan berurutan: **Admin → Bendahara → Ketua**. Assignment approver tetap memakai
   workflow/permission runtime, bukan nama user hardcode.
5. Approver aktif dapat mengubah data yang diaudit selama status masih terbuka. Edit berikutnya
   mengubah snapshot aktif, tetapi record asli tetap tersimpan.
6. Setiap edit, return, reject, atau approval meminta alasan. Aktor dapat menambahkan pembelaan
   atau penjelasan tambahan. Karyawan dapat membalas return sebelum mengirim ulang.
7. Setelah perjalanan selesai, karyawan atau petugas yang diberi scope mengisi actual expenses.
   Sistem menghitung summary dari default, input aktual, dan adjustment yang disetujui.
8. Attachment receipt/perintah dinas disimpan versioned dan hanya diunduh melalui endpoint berizin.
9. Settlement yang dikembalikan dapat diperbaiki dan dikirim ulang. Settlement verified/final
   tidak diedit langsung; koreksi memakai amendment/reversal dengan approval baru.

## Aturan integritas dan keamanan

- GET hanya membaca; mutasi memakai POST/PUT sesuai kontrak route, CSRF, permission, validasi,
  transaction, dan idempotency untuk retry.
- Karyawan hanya melihat data miliknya. Admin, Bendahara, dan Ketua mendapat scope sesuai tugas;
  visibility attachment dan nominal mengikuti permission.
- Optimistic locking mencegah dua reviewer menimpa edit. Konflik mengembalikan HTTP 409.
- `reason` wajib untuk edit/revise/return/reject. `defense` dapat diisi oleh setiap aktor dan
  tidak boleh menggantikan alasan wajib.
- Approval yang sudah selesai tidak boleh dihapus. Jika perubahan berdampak pada tahap sebelumnya,
  workflow dibuka kembali dari tahap terdampak dan alasannya terlihat pada timeline.
- Audit tidak merekam password, token, isi dokumen/biner, atau rekening lengkap.
- Nilai final settlement dan snapshot yang sudah diverifikasi tidak boleh dihitung ulang dari
  master rate yang berubah kemudian.

## Ownership dan batasan

`owned_paths` untuk rangkaian ini:

- `app/HRD/Modules/BusinessTrip/**`
- `views/Pages/HRD/BusinessTrip/**`
- `db/migrations/202609*_hr_business_trip_*.php` atau timestamp yang disepakati integrator
- `development/tests/HRD/BusinessTrip/**`
- `development/tests/browser/**` hanya fixture/spec dan tidak boleh menyimpan credential
- `development/Rencana/23*.md`

`forbidden_paths`:

- `Link.php`, `index.php`, layout/sidebar pusat, dan modul koperasi;
- tabel payroll final atau pengeditan ledger finansial yang tidak menjadi dependency eksplisit;
- `development/AkunDemo.md`, `.env`, upload produksi, dump database, dan attachment nyata;
- framework/frontend baru atau layanan booking/vendor eksternal.

Permission baru/alias lama, bila diperlukan, harus diregistrasikan melalui katalog runtime dan
manifest BusinessTrip. Route lama tetap tersedia selama masa kompatibilitas; response HTML, JSON,
CSRF, dan status HTTP tidak boleh tertukar.

## Definition of done rangkaian 23

- 23A mempunyai audit typo/copy register, gap data, serta keputusan satuan rate yang disetujui.
- Itinerary dapat dibuat, diubah dengan optimistic lock, ditampilkan pada detail dan snapshot.
- Approval Admin → Bendahara → Ketua berjalan, termasuk return, reject, resubmit, dan no-self-approval.
- Admin, Bendahara, dan Ketua dapat melakukan edit scoped; alasan, pembelaan, diff, actor, role,
  waktu, dan comment history dapat ditelusuri.
- Default expenses memiliki effective date, role/transport applicability, booking mode, dan
  archive; settlement menyimpan rate snapshot yang dipakai.
- Expense summary membedakan planned, actual, approved, rejected, payable, dan refundable.
- Attachment multi-file tervalidasi MIME nyata, ukuran, hash, version, uploader, dan akses.
- Semua tabel interaktif/DataTables baru memakai class langsung `w-100`, termasuk tabel yang
  dirender JavaScript.
- Unit, endpoint, migration, permission, browser, aksesibilitas, dan audit typo lulus scope 23G.
- Payroll hanya membaca claim verified melalui kontrak yang sudah ada; tidak ada side effect
  ke payroll dari draft/returned settlement.

## Verifikasi dan handoff

Catatan handoff 2026-09-15: koneksi MySQL dan HTTP lokal sudah tersedia. Migration telah berhasil
dijalankan dan pemeriksaan kedua bersifat idempotent; browser scope `kjppt-23-trip-settlement`
berhasil membuat, me-refresh, dan membatalkan data UAT bertanda. Detail implementasi ada pada
`development/Rencana/23/23G-HANDOFF-IMPLEMENTATION.md`.

Implementasi tahap 23 sudah dijalankan sampai source dan UI. Verifikasi berikutnya tetap wajib:
`git diff --check`, `php -l` file PHP yang berubah, test BusinessTrip terfokus, migration
`up/down/up` pada database development yang terlindungi, `agent-browser` dengan scope
`kjppt-23-trip-settlement`, lalu `graphify update .`. Pada sesi ini MySQL dan HTTP lokal menolak
koneksi, sehingga migration dan browser dicatat sebagai pending, bukan diklaim lulus.

Handoff wajib memakai format repository dan mencantumkan:

```text
task: 23X
status: DONE|PARTIAL|BLOCKED
scope: trip settlement + database/browser scope
files_changed: [path saja]
diff_stat: ringkas
tests: pass/fail + nama gagal
graphify: query + update/status
browser: precondition, action, response, feedback, state, persistence, negative path, screenshot
risiko: nominal, approval, attachment, permission, data, production, visual
keputusan: nilai/satuan/rate yang disahkan HR
next: tahap berikutnya dan prerequisite
agy: not used — temporary direct-execution policy
```

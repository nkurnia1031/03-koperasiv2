# 22D — Workflow Approval dan Segregation Payroll

## Hasil akhir dan acceptance

Payroll memiliki alur terkontrol:

```text
draft → review → approved → finalized
```

Admin menyiapkan dan mengirim usulan. Bendahara memeriksa/menyesuaikan lalu menyetujui
tahap pertama; Pimpinan menyetujui tahap akhir. Pembuat tidak dapat menyetujui adjustment
sendiri. Pimpinan dapat menyetujui, menolak, atau mengembalikan, tetapi tidak mengubah
nominal langsung.

`depends_on`: `22B`, `22C`, `hr_approval_requests`, `hr_approval_decisions`, dan workflow
configurable yang sudah ada.

## Graphify dan konteks

```text
graphify query "WorkflowService payroll approval role bendahara ketua payroll review finalize"
graphify path "hr_approval_requests" "hr_payroll_periods"
```

Baca WorkflowService/repository/synchronizer, workflow migration, payroll manifest,
permission gate, audit/notification, dan test approval maksimal 8–12 file.

## Kontrak permission dan state

Gunakan permission terpisah dan dinamis:

- `hrd.payroll.prepare`: membuat periode dan draft;
- `hrd.payroll.adjust`: membuat/ubah usulan adjustment pada tahap yang terbuka;
- `hrd.payroll.review`: review dan menerima/menolak adjustment;
- `hrd.payroll.approve`: persetujuan payroll final sesuai role;
- `hrd.payroll.finalize`: mengunci payroll setelah approval;
- `hrd.payroll.sensitive`: melihat rincian nominal sensitif.

Mapping runtime: Admin/`payroll_admin` menyiapkan dan mengusulkan; Bendahara memeriksa,
menyesuaikan, dan menyetujui tahap pertama; `ketua` ditampilkan sebagai Pimpinan untuk
persetujuan akhir. Mapping harus
berasal dari role/permission database, bukan nama actor di view.

Setiap submit/decision menyimpan actor, timestamp, correlation id, versi payroll, ringkasan
hash, dan notifikasi. Jika ada adjustment baru atau perubahan diterima setelah tahap
berikutnya dimulai, approval lanjutan otomatis invalid dan payroll dikembalikan ke tahap
review yang relevan.

## Langkah, kegagalan, keamanan

1. Tambahkan definition workflow `payroll_period` dengan versi efektif.
2. Hubungkan keputusan workflow ke status period dan status adjustment secara atomik.
3. Tolak self-approval, role salah, versi stale, keputusan ganda, dan perubahan locked.
4. Sediakan returned dengan catatan wajib dan rejected dengan alasan.
5. Kirim notifikasi tanpa payload nominal lengkap.

Tidak boleh bypass approval melalui endpoint lama. Semua endpoint mutasi memakai CSRF,
transaction, permission, optimistic lock, dan HTTP error yang benar.

## Verifikasi, ownership, handoff

Uji urutan maker dan dua approver, self-approval, return, reject, stale version, perubahan setelah
approval, permission non-role, notifikasi, audit immutable, dan idempotensi retry.

`owned_paths`: workflow definition/handler, permission manifest payroll, approval adapter,
test authorization/integration, dan kontrak 22D. Forbidden: adjustment schema, calculator,
view, `Link.php` legacy, dan production config.

Jalankan lint, PHPUnit workflow/payroll, `git diff --check`, dan `graphify update .`.
Handoff menyebut role matrix, state transition, test, dan keputusan UAT. `agy: not used —
temporary direct-execution policy`.
## Status implementasi 2026-09-09

**PARTIAL — UAT CORE PASS, PRODUCTION NO-GO.** Definition migration `payroll_period`
memakai role dinamis `bendahara → ketua`; Admin tetap maker/preparer dan tidak menjadi
approver. Handler menyinkronkan period/payroll, self-approval ditolak, catatan wajib untuk
return/reject, dan adjustment baru setelah approval mengembalikan approval berjalan ke
`returned` serta membuka periode kembali ke `review`. Route mutasi memakai permission
khusus dan audit/outbox.

Migration workflow sudah di-rollback/reapply pada `testing_db` disposable. UAT nyata
Admin/Bendahara/Pimpinan membuktikan create, accept, dua langkah approval, self-approval
denied, dan reopen setelah adjustment baru. Finalisasi tetap fail-closed; sign-off bisnis
dan UAT production masih pending.

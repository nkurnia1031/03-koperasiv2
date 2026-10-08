# Workflow Approval, Audit, dan Notifikasi

> Status: **fondasi dan sinkronisasi domain selesai (9 Agustus 2026)**. Migration, state machine approval,
> audit append-only, notifikasi in-app, outbox, endpoint, dan inbox UI tersedia.
> Keputusan final telah disinkronkan secara transaksional ke Cuti, Lembur, dan Perjalanan
> Dinas melalui handler milik domain. Konfigurasi workflow melalui UI dan scope organisasi
> approver belum selesai.

`depends_on: [03-IDENTITAS-ROLE-DAN-AKSES]`

## Hasil akhir

Tersedia workflow approval reusable dan configurable untuk cuti, izin, lembur, serta dinas; setiap keputusan immutable, dapat diaudit, dan menghasilkan notifikasi dalam aplikasi.

## Graphify dan konteks

```powershell
graphify query "approval tiket audit pesan status transaction log TabunganUmrohController pola reusable" --budget 4000
graphify path ".TiketApproval()" ".auditMeta()"
```

Baca implementasi tiket/approval Umroh hanya sebagai pelajaran pola, tabel log, Identity permission contract, dan kernel. Jangan membuat HRD bergantung pada tabel Umroh.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Workflow/**`
- `views/Pages/HRD/Workflow/**`
- `development/tests/HRD/Workflow/**`
- migration `20260810030000`–`20260810039999`

`forbidden_paths`: controller/tabel Umroh, `app/Fungsi.php`, route/layout pusat, domain cuti/lembur/dinas.

## Schema dan kontrak

- `hr_workflow_definitions`: code, entity_type, version, effective_from/until, active.
- `hr_workflow_steps`: definition_id, sequence, approver_role_code, action_label, required, SLA_hours nullable.
- `hr_approval_requests`: entity_type/id, definition_id, requester_id, status, current_sequence, submitted_at, completed_at, correlation_id.
- `hr_approval_decisions`: request_id, step_id, actor_id, decision (`approved`, `rejected`, `returned`), note, decided_at; immutable.
- `hr_notifications`: recipient_id, type, title, message, route, payload aman, read_at, created_at.
- `hr_audit_logs`: kontrak audit bersama; append-only.
- `hr_outbox_events`: event_name, aggregate_type/id, payload aman, occurred_at, processed_at, attempts; untuk extension point channel eksternal.

Service publik:

- `ApprovalService::submit(entityType, entityId, requesterId)`
- `ApprovalService::decide(requestId, actorId, decision, note)`
- `ApprovalQuery::statusFor(entityType, entityId)`
- `AuditWriter::record(...)`
- `NotificationPublisher::publish(...)`

Event envelope: `event_id`, `event_name`, `occurred_at`, `actor_id`, `aggregate_type`, `aggregate_id`, `correlation_id`, `payload`. Jangan memasukkan data gaji/rekening penuh.

Event yang diterbitkan: `hr.approval.submitted`, `hr.approval.approved`, `hr.approval.rejected`, `hr.approval.returned`, dan `hr.notification.created`. Domain mendaftarkan `ApprovalDecisionHandler`; core workflow tidak mengetahui tabel atau aturan saldo domain. Handler dijalankan dalam transaksi keputusan yang sama sebelum audit/outbox dikomit.

## Workflow awal

- Overtime baseline lama: Manager -> Bendahara -> Admin Payroll.
- Overtime revisi client 10 Agustus 2026: Manajemen/Manager -> Bendahara -> Ketua KJPPT. Revisi ini dicatat di `development/Rencana/Revisi-Dinas-Lembur.md` dan harus dipakai untuk pekerjaan lanjutan.
- Business trip baseline lama: Manager -> Bendahara.
- Business trip berdasarkan PDF/revisi SPD: Manager -> Bendahara -> Ketua KJPPT, kecuali UAT menetapkan threshold nominal yang berbeda.
- Leave/permission: Manager.

Definition dipilih berdasarkan entity type dan tanggal submit. Definition yang sudah dipakai tidak diedit; buat version baru.

## Endpoint dan UI

- Inbox approval, detail timeline, approve/reject/return, notification list/read.
- Permission: `hrd.approval.inbox`, `hrd.approval.decide`, `hrd.workflow.manage`, `hrd.audit.view`, `hrd.notification.view`.
- Policy memastikan actor memiliki role step, berada pada scope organisasi yang benar, bukan requester sendiri bila segregation diwajibkan, dan belum memutus step itu.
- Route memakai prefix `HRD-Workflow-*`, `HRD-Approval-*`, dan `HRD-Notification-*`.

## Langkah implementasi

1. Buat migration definition/request/decision lebih dahulu, lalu audit, notification, dan outbox.
2. Implementasikan state machine dan pemilihan workflow version dengan clock yang dapat diuji.
3. Tambahkan policy role/scope serta transaction/concurrency guard.
4. Hubungkan audit, notification, dan outbox melalui event internal sederhana.
5. Buat manifest, inbox/timeline UI, dan endpoint keputusan setelah service stabil.

## Kegagalan dan keamanan

- Gunakan transaction + lock/optimistic version agar dua approver tidak menyelesaikan step yang sama.
- Retry tidak membuat keputusan/notifikasi ganda.
- Rejection menutup request; returned mengubah domain ke status `returned` dan melepaskan reservasi yang relevan. Perbaikan/resubmit menjadi operasi domain terpisah.
- Outbox gagal tidak menggagalkan keputusan; ia dapat diproses ulang. Jangan implementasi WhatsApp/provider nyata.

## Acceptance criteria

- Workflow versioned memilih definition yang benar berdasarkan tanggal.
- Approval berurutan tidak dapat dilompati; role/scope salah ditolak.
- Keputusan concurrent hanya menghasilkan satu hasil sah.
- Timeline dan audit tetap utuh setelah domain dibatalkan/diarsipkan.
- Notification tidak bocor ke user lain dan read action idempotent.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, lint, test state machine/concurrency/policy, dan `graphify update .`. Handoff harus menyertakan cara domain mendaftarkan entity, daftar event, serta fake notifier untuk test modul konsumen.

## Hardening sinkronisasi keputusan (9 Agustus 2026)

- `WorkflowServiceFactory` menjadi composition root tunggal untuk handler Cuti, Lembur, dan
  Perjalanan Dinas; controller tidak merakit dependency workflow secara berbeda-beda.
- Keputusan final mengunci approval dan record sumber. Tautan `approval_request_id` wajib cocok;
  jika tidak, keputusan, audit, notifikasi, dan outbox di-rollback bersama.
- Cuti approved memindahkan saldo `reserved` ke `used`; rejected/returned melepaskan reservasi.
  Jenis cuti yang tidak memotong saldo tidak membuat atau mengubah reservasi.
- Lembur dan perjalanan dinas memperoleh status final dan `approved_at` hanya setelah langkah
  workflow terakhir selesai.
- Test database meliputi approval seluruh domain, rejected/returned cuti, dan rollback ketika
  tautan sumber hilang. Finalisasi nominal lembur, payroll lock, dan dokumen perjalanan tetap
  menjadi pekerjaan modul masing-masing.

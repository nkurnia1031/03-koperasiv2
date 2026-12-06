# Checklist Operasional Gate Rilis Payroll Produksi (#54)

> **Status Gate Produksi:** `FAIL-CLOSED` (`finalization_enabled = false`, `production_enabled = false`).
> Dokumen ini **tidak** mengaktifkan payroll produksi. Aktivasi finalisasi payroll produksi tetap merupakan **keputusan rilis manusia yang terpisah** setelah seluruh bukti lengkap, ditinjau, diterima (`HRD-Payroll-Release-Accept`), dan diaktifkan secara eksplisit (`HRD-Payroll-Release-Activate`).

- **Parent Spec:** [#71 — Penyelarasan Alur Absensi–Payroll End-to-End dan Kesiapan Gate Produksi](https://github.com/nkurnia1031/03-koperasiv2/issues/71) & [#48 — Finalisasi produksi, revisi, dan pembayaran manual](https://github.com/nkurnia1031/03-koperasiv2/issues/48)
- **ADR Terkait:** [`docs/adr/0004-hris-e2e-attendance-autovalid-paid-leave-and-trip-separation.md`](../adr/0004-hris-e2e-attendance-autovalid-paid-leave-and-trip-separation.md)
- **Tiket Gate Produksi:** [#54 — Gate kesiapan payroll produksi](https://github.com/nkurnia1031/03-koperasiv2/issues/54) (tetap **OPEN** sampai 3 bukti non-kode diterima di lingkungan produksi)
- **Implementasi Gate & Runbook Teknis:** [`PayrollReleaseGateService.php`](../../app/HRD/Modules/Payroll/Services/PayrollReleaseGateService.php), [`ReleaseGate.blade.php`](../../views/Pages/HRD/Payroll/ReleaseGate.blade.php), [`RUN-PAYROLL-54.md`](../../development/Rencana/RUN-PAYROLL-54.md)

---

## 1. Status Prasyarat Rekayasa & Bukti CI (Selesai & Terverifikasi)

Empat kriteria rekayasa pada `PayrollReleaseGateService::REQUIRED_EVIDENCE` (`implementation_review`, `ci_unit`, `ci_service_db`, `ci_payroll_uat`) telah diselesaikan dan terverifikasi pada GitHub Actions menggunakan skema MySQL 8.4 sekali pakai (*disposable*) dengan data sintetis:

| Lingkup / Issue | Status | PR | Bukti & Cakupan Utama |
| --- | --- | --- | --- |
| `#11` — UAT Payroll 28B & prasyarat aset logo | CLOSED | PR `#77` | Fixture terisolasi 28B & aset kop surat sintetis CI lulus |
| `#12` — UAT Payroll 28C | CLOSED | PR `#79` | Snapshot historis & draft terisolasi 28C lulus di GitHub Actions |
| `#40` — Fixture SQLite HRD | CLOSED | PR `#80` | Perbaikan fixture SQLite & matriks otorisasi lintas role |
| `#13` / `#18` — UAT Payroll 28D | CLOSED | PR `#81` | Isolasi adjustment & alokasi lembur terlambat unik lulus di CI |
| `#72` — Absensi check-out otomatis valid | CLOSED | PR `#82` | `ValidatedAttendanceDaysProvider` (`LEFT JOIN`) + `PaidMinutesResolver` (`> 0` menit); CI run `47610878622` |
| `#73` — Master jenis cuti berbayar (`is_paid`) | CLOSED | PR `#83` | Migrasi reversible `is_paid`, seed `maternity`/`marriage`/`bereavement`, CRUD Admin HRD; CI run `47614444943` |
| `#74` — Pemisahan reimbursement dinas & pembayaran manual | CLOSED | PR `#84` | Nol `trip_verified` di payroll baru; pembayaran manual + bukti terlindungi & isolasi role; CI run `47631886959` |
| `#75` — Suite E2E lintas modul HRIS di GitHub Actions | CLOSED | PR `#85` | Job `HRIS #75 unified E2E (MySQL disposable)` lulus penuh (CI run `47635403396`) mencakup absensi, cuti berbayar, reimbursement dinas, komponen gaji, koreksi `#50`, approval maker-checker, finalisasi #1, slip, ekspor CSV/XLSX, pembayaran manual, revisi periode sama & finalisasi #2, serta guard Desember |

> **Catatan CI Gate #54 Opsional:** Workflow `.github/workflows/quality.yml` juga menyediakan input `workflow_dispatch` `run_payroll_release_uat: true` untuk menguji integrasi DB & UAT role-valid khusus gate `#54` secara terisolasi sebelum pencatatan bukti produksi.

---

## 2. Batas Guard Bulan Desember & Status PPh21

1. **Guard Finalisasi Desember Aktif Tanpa Syarat:** [`PayrollFinalizationService.php`](../../app/HRD/Modules/Payroll/Services/PayrollFinalizationService.php) menolak finalisasi periode bulan Desember (`HTTP 409`: *"Payroll Desember tetap diblokir sampai scope rekonsiliasi pajak tahunan disetujui."*) meskipun gate rilis produksi aktif dan meskipun flag PPh21 nonaktif.
2. **Guard Kalkulasi Desember PPh21 TER:** Saat `pph21.enabled = true` dengan metode `ter_monthly`, [`PayrollService.php`](../../app/HRD/Modules/Payroll/Services/PayrollService.php) menolak kalkulasi bulan Desember (`HTTP 409`) sampai rekonsiliasi PPh21 tahunan Pasal 17 disetujui dan diimplementasikan pada tiket terpisah.
3. **Logika PPh21 Bulanan Ditangguhkan Sementara:** Sesuai keputusan produk pada `#71`, tidak ada perubahan pada kalkulator PPh21 TER (`#49`) dalam cakupan ini. Persetujuan sumber/versi PPh21 oleh HR/Keuangan tetap wajib dicatat pada bukti `pph21_approval` sebelum aktivasi produksi.

---

## 3. Checklist 3 Bukti Operasional Non-Kode (#54)

Ketiga bukti di bawah ini **harus dilaksanakan oleh tim manusia (Ops/DBA, HRD, Keuangan, Pimpinan)** di luar repositori ini dan dicatat tautannya melalui halaman `HRD-Payroll-Release-Gate`.

### Aturan Keamanan Tautan & Zero-PII (Wajib)

Sesuai validasi `PayrollReleaseGateService::assertSafeReference()`:
- Tautan bukti (`reference_url`) wajib memakai skema **`https://`**, maksimal **1024 karakter**.
- **DILARANG** menyertakan `username:password@`, query string (`?...`), fragment (`#...`), token sesi, API key, kredensial, atau data pribadi karyawan (NIK, NPWP, nomor rekening, nominal gaji nyata) di URL maupun di dalam repositori Git.
- Simpan dokumen/berita acara di penyimpanan internal berizin (mis. arsip dokumen terotentikasi atau tiket internal HTTPS tanpa query string), bukan di repositori kode.

---

### Bukti 1 — `backup_restore` (Rehearsal Backup & Restore Produksi Nyata)

- **Penanggung jawab:** Admin Infrastruktur / DBA + Pengawas Rilis
- **Langkah verifikasi:**
  1. Ambil backup penuh database produksi terbaru (termasuk seluruh tabel `hr_*` dan tabel koperasi baseline) serta arsip direktori penyimpanan privat bukti (`HRD_PRIVATE_STORAGE_PATH` untuk bukti pembayaran payroll & reimbursement dinas).
  2. Restore backup tersebut ke lingkungan staging/rehearsal terisolasi (**bukan** database produksi aktif dan **bukan** repositori lokal).
  3. Verifikasi integritas migrasi (`phinx status` sampai versi terbaru `20261206020000` tanpa error), foreign key, konsistensi baris `hr_payroll_*`, serta keterbacaan file bukti terverifikasi SHA-256.
  4. Catat waktu mulai, waktu selesai (RTO), titik data (RPO), hasil pemeriksaan integritas, dan penandatangan berita acara rehearsal (tanpa menyalin dump/kredensial/PII).
- **Field pencatatan di `HRD-Payroll-Release-Gate`:**
  - `evidence_key`: `backup_restore`
  - `evidence_status`: `accepted` (pilih `failed` jika ada kegagalan restore atau mismatch integritas)
  - `reference_url`: tautan HTTPS berita acara rehearsal backup/restore (tanpa `?query`/`#fragment`)
  - `evidence_version`: **kosongkan**

---

### Bukti 2 — `parallel_run` (Rekonsiliasi Parallel-Run Nyata)

- **Penanggung jawab:** Admin HRD + Bendahara + Reviewer Keuangan
- **Langkah verifikasi:**
  1. Jalankan minimal **1 siklus payroll bulan non-Desember** secara paralel pada lingkungan uji terisolasi (atau draft pra-aktivasi) terhadap perhitungan payroll resmi yang berjalan saat ini.
  2. Bandingkan hasil per komponen: gaji pokok & `paid_minutes` (absensi auto-valid, cuti berbayar termasuk cuti khusus `is_paid=1`, izin sakit/unpaid, hari dinas, koreksi menit `#50`), hari hadir valid, lembur SPKL bulan lalu, tunjangan/potongan, BPJS manual, PPh21 TER (bila aktif), dan total THP (`net`).
  3. Pastikan **reimbursement perjalanan dinas tidak masuk slip payroll** dan tercatat terpisah di `HRD-BusinessTrip-Reimbursements`.
  4. Pastikan selisih nominal (jika ada) terdokumentasi tuntas, disepakati HRD & Keuangan, serta tidak ada blocker `net < 0` yang lolos.
  5. Susun berita acara rekonsiliasi teragregasi/teranonymisasi (tanpa PII/nominal individu di URL atau repo).
- **Field pencatatan di `HRD-Payroll-Release-Gate`:**
  - `evidence_key`: `parallel_run`
  - `evidence_status`: `accepted` (pilih `failed` jika masih ada selisih tak terjelaskan)
  - `reference_url`: tautan HTTPS berita acara rekonsiliasi parallel-run
  - `evidence_version`: **kosongkan**

---

### Bukti 3 — `pph21_approval` (Persetujuan Sumber & Versi Aturan PPh21 HR/Keuangan)

- **Penanggung jawab:** HRD + Keuangan / Bendahara + Pimpinan
- **Langkah verifikasi:**
  1. Tinjau konfigurasi tarif/tabel PPh21 TER yang aktif (atau keputusan eksplisit status kebijakan PPh21 pada periode non-Desember) serta batas bahwa **periode Desember tetap diblokir** hingga scope rekonsiliasi Pasal 17 tahunan disetujui.
  2. Tetapkan kode versi aturan PPh21 yang disetujui menggunakan format aman `^[A-Za-z0-9][A-Za-z0-9._:+\/-]{0,159}$` (contoh: `PMK-168-2023-TER-2026.1` atau `PPH21-POLICY-DEFERRED-NONDEC-2026.1`).
  3. Dapatkan persetujuan tertulis dari HR dan Keuangan atas sumber, versi efektif, dan cakupan non-Desember tersebut.
- **Field pencatatan di `HRD-Payroll-Release-Gate`:**
  - `evidence_key`: `pph21_approval`
  - `evidence_status`: `accepted` (pilih `failed` jika belum disetujui)
  - `reference_url`: tautan HTTPS dokumen persetujuan HR/Keuangan
  - `evidence_version`: **WAJIB diisi** sesuai kode versi yang disetujui

---

## 4. Menjalankan Wizard Operasional Interaktif

Gunakan wizard CLI untuk memverifikasi kesiapan fail-closed repositori dan memvalidasi format tautan/versi bukti sebelum dimasukkan ke halaman `HRD-Payroll-Release-Gate`:

```bash
# 1. Self-check fail-closed & guard Desember (non-interaktif, aman dijalankan kapan saja)
bash development/scripts/ops/payroll-release-gate-wizard.sh --check

# 2. Mode interaktif untuk memandu pengisian & validasi 3 bukti operasional #54
bash development/scripts/ops/payroll-release-gate-wizard.sh

# 3. Validasi paket JSON bukti yang disimpan di LUAR repositori (mis. /tmp/)
bash development/scripts/ops/payroll-release-gate-wizard.sh --validate-json /tmp/payroll-54-evidence.json
```

**Jaminan Keamanan Wizard:**
- Wizard **tidak pernah** mengakses database produksi, **tidak pernah** meminta atau menyimpan kredensial/password/PII, dan **tidak pernah** mengaktifkan `finalization_enabled = true` atau memanggil `HRD-Payroll-Release-Activate`.
- Setiap file paket yang divalidasi wajib berada di luar direktori repositori agar tidak pernah ter-commit ke Git.

---

## 5. Urutan Keputusan Rilis Terpisah (Fail-Closed Governance)

1. **Catat seluruh 7 bukti** (`implementation_review`, `ci_unit`, `ci_service_db`, `ci_payroll_uat`, `backup_restore`, `parallel_run`, `pph21_approval`) pada halaman `HRD-Payroll-Release-Gate` oleh aktor berizin `hrd.payroll.release.evidence.manage`.
2. **Tinjau & Terima Gate (Terpisah):** Setelah status gate menjadi `Siap ditinjau` (7/7 `accepted`, 0 blocker), Pimpinan / reviewer berizin `hrd.payroll.release.accept` meninjau seluruh tautan bukti lalu mengklik **Terima gate** (`HRD-Payroll-Release-Accept`). Setiap perubahan bukti setelah ini otomatis membatalkan penerimaan & aktivasi.
3. **Aktivasi Finalisasi Produksi (Keputusan Rilis Terpisah):** Setelah gate berstatus `Diterima` dan jadwal rilis disepakati, aktor berizin `hrd.payroll.release.activate` menjalankan aksi terpisah **Aktifkan finalisasi produksi** (`HRD-Payroll-Release-Activate`).
4. **Penutupan Tiket `#54`:** Issue `#54` dan `#48` baru boleh ditutup **setelah** langkah 1–3 diverifikasi tuntas oleh tim manusia di lingkungan produksi.

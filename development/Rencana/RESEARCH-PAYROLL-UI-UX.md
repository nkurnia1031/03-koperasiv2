# Riset UI/UX Payroll & Audit Halaman Payroll Eksisting

- **Tanggal:** 2026-12-06
- **Alur:** `/ask-matt` → `/research` → `/grill-with-docs`
- **Konteks Stack:** Custom MVC PHP 8.2, BladeOne, Bootstrap `4.6.0` (Popper.js bundled via `bootstrap.bundle.min.js`), SB Admin 2 `4.1.3`, Font Awesome Free `5.15.3`, jQuery `3.5.1`, DataTables `1.11.3` + Responsive `2.2.9`, `assets/mine/kjppt-hris-ui.js` (`window.KjHrisUi`). **Tanpa framework/library visual baru** sesuai `AGENTS.md`.

---

## 1. Sintesis Riset Sumber Primer UI/UX

### A. Contextual Help, Tooltip vs Popup Tip (`?` / `i`), & Hint Text
1. **Jangan sembunyikan informasi krusial di dalam tooltip** — Nielsen Norman Group (*Tooltip Guidelines*, https://www.nngroup.com/articles/tooltip-guidelines/):
   - Instruksi penting untuk menyelesaikan tugas (mis. syarat field, konsekuensi aksi sensitif) **harus tampil langsung di layar** (inline hint/helper text).
   - Tooltip/popup tip (`?` atau `i`) paling tepat untuk menjelaskan istilah domain yang belum akrab atau alasan suatu aturan (mis. *Paid Minutes*, *Pembagi 160 jam*, *Gross-up*, *Kontribusi perusahaan di luar THP*, *Fail-closed*).
2. **Popup Tip (klik/tap + keyboard) untuk Desktop & Mobile** — NN/g (*Tooltip Guidelines*) & W3C WAI-ARIA APG (*Tooltip* & *Disclosure* Patterns, https://www.w3.org/WAI/ARIA/apg/patterns/tooltip/, https://www.w3.org/WAI/ARIA/apg/patterns/disclosure/):
   - Tooltip hover-only tidak bekerja di layar sentuh (mobile) dan tidak ramah keyboard.
   - Gunakan elemen `<button type="button">` fokus-keyboard dengan pemicu `hover focus click`, panah penunjuk arah, kontras memenuhi WCAG AA, dan dukungan tombol `Esc` untuk menutup.
3. **Aturan Hint Text & `<details>`** — GOV.UK Design System (*Question pages*, *Text input*, *Details*, *Summary list*, https://design-system.service.gov.uk/components/details/):
   - Hint text di dekat label/input maksimal **1 kalimat pendek** tanpa tautan di dalamnya agar pembaca layar tidak terbebani.
   - Penjelasan lebih panjang yang hanya dibutuhkan sebagian pengguna (mis. *Jejak formula snapshot*, panduan langkah koreksi) gunakan komponen `<details><summary>` (*disclosure*).

### B. Alur Multi-Tahap Payroll (Workflow Stepper & Visibility of System Status)
1. **Model Mental Proses Berurutan** — NN/g (*Wizards & Steppers*, https://www.nngroup.com/articles/wizards/) & USWDS (*Step Indicator* & *Summary Box*, https://designsystem.digital.gov/components/step-indicator/, https://designsystem.digital.gov/components/summary-box/):
   - Payroll adalah proses multi-tahap lintas peran (*Admin HRD → Bendahara → Pimpinan → Karyawan*) yang dijalankan berkala (bulanan).
   - Tampilkan *step indicator* bernomor ringkas di bagian atas agar pengguna langsung tahu posisi mereka dalam siklus: `1. Periode & Draft → 2. Review & Koreksi → 3. Approval → 4. Finalisasi → 5. Slip & Pembayaran`.
   - Jangan gunakan warna semata untuk status (WCAG 1.4.1): gabungkan label teks Bahasa Indonesia yang jelas, ikon/angka, dan warna badge semantik (`Draft`, `Review`, `Disetujui`, `Final`).
2. **Progressive Disclosure Maksimal 2 Level** — NN/g (*Progressive Disclosure*, https://www.nngroup.com/articles/progressive-disclosure/):
   - Prioritaskan data utama (ringkasan total, status periode, blocker, daftar karyawan) di tampilan awal; tunda form sekunder (koreksi menit kerja, riwayat detail snapshot/hash) ke panel buka-tutup atau modal agar beban kognitif turun dan kesalahan input berkurang.
3. **Umpan Balik Aksi & Validasi Error** — NN/g (*Progress Indicators* & *10 Design Guidelines for Reporting Errors in Forms*, https://www.nngroup.com/articles/errors-forms-design-guidelines/):
   - Tampilkan error tepat di dekat field terkait (bukan di tooltip), selalu sertakan status *loading/busy* pada tombol aksi, dan jelaskan konsekuensi sebelum aksi sensitif (approval, finalisasi, pembayaran).

---

## 2. Audit Codebase Payroll Eksisting (`views/Pages/HRD/Payroll/`)

### Pola Bantuan yang Sudah Ada di Repositori (Siap Reuse)
- `assets/mine/kjppt-access.js` (`initializePermissionTooltips`) + `assets/mine/kjppt-access.css` sudah membuktikan pola `<button type="button">` dengan `trigger: 'hover focus click'`, `container: 'body'`, dan template lebar responsif.
- `views/Layout/js.blade.php:452` menginisialisasi otomatis `[data-toggle="tooltip"]` (hover default). Karena itu, komponen bantuan Payroll sebaiknya memakai atribut khusus (mis. `data-kj-help`) yang dikelola terpusat di `assets/mine/kjppt-hris-ui.js` dan otomatis ter-rebind pada event `hris:fragments-refreshed`.
- Native `<details><summary>` sudah dipakai di `Review.blade.php`, `Payments.blade.php`, dan `TaxRules/Index.blade.php`.
- Modul panduan `HRD-Guide` (`GuideCatalog.php`) saat ini baru memiliki panduan `hrd-payroll-calendar`, belum memiliki panduan alur payroll end-to-end.

### Temuan Masalah UX per Halaman
1. **`Index.blade.php` (Hub Payroll):**
   - Belum ada stepper alur payroll; tombol aksi header belum dikelompokkan jelas; tautan `hrd-payroll-calendar` memakai huruf kecil.
   - Kapitalisasi copy tidak konsisten (`"payroll Draft"`, `"menit Dibayar"`, `"sakit Yang disetujui"`, `"belum ada Periode payroll."`) dan seluruh status memakai badge `badge-info` raw (`draft`, `review`, `approved`, `finalized`).
   - Belum ada tombol pintas ke `HRD-Payroll-Payments` dan belum ada icon help untuk pembagi 160 jam, cutoff, BPJS manual, PPh21, dan gate produksi `#54`.
   - Form modal `#periodModal` memakai `col-6` ketat di mobile; `#policyModal` memiliki label tanpa `for`/`id`.
2. **`Review.blade.php` (Review, Koreksi & Approval):**
   - **Bug ikon rusak:** `<i class="fas fa-trrow-left mr-1"></i>` (baris 73).
   - **Urutan baca terbalik:** Form "Koreksi menit kerja terjadwal" tampil paling atas sebelum status periode, snapshot kalkulasi, dan tabel gaji karyawan.
   - Masih memakai `window.prompt` mentah untuk alasan penolakan/pengembalian; banyak copy kapitalisasi campur aduk dan label form `#adjustmentForm` tanpa `for`.
   - Kurang bantuan kontekstual untuk istilah *Revisi terikat / Fingerprint*, *Konfirmasi kuantitas nol*, *Lembur terlambat*, *Recalculate eksplisit*, dan *Kontribusi perusahaan di luar THP*.
3. **`Payments.blade.php` (Pembayaran Manual & Ekspor Transfer):**
   - Tidak ada tautan navigasi kembali ke `HRD-Payroll` atau `HRD-Payroll-Slip`.
   - Ringkasan hitungan slip/dibayar/belum dibayar hanya teks muted biasa, bukan KPI ringkas yang mudah dipindai.
   - Form upload panjang di dalam sel tabel 8 kolom memaksa scroll horizontal lebar di laptop 1280px.
4. **`Slip.blade.php`, `MySlips.blade.php`, `MySlip.blade.php`, `SlipDetails.blade.php`:**
   - Format rupiah tidak seragam (`Slip.blade.php` tidak memakai `"Rp "`; `MySlips` 0 desimal vs `MySlip` 2 desimal).
   - Jargon teknis (*Hash sumber*, *Versi katalog*, *Snapshot immutable*, *Jejak formula snapshot*) tampil penuh di slip karyawan tanpa penjelasan awam atau progressive disclosure.
   - `MySlips`/`MySlip` memakai kelas `hrd-admin-page`.
5. **`Calendar.blade.php`:**
   - Typo ID HTML (`overrideDaae`, `overrideMinuaes`) dan typo copy (`"diaimpa"` → `"ditimpa"`), kapitalisasi campur aduk, belum menautkan `HRD-Guide-Detail?key=hrd-payroll-calendar`, dan belum ada icon help perbedaan *Cuti Bersama* vs *Libur Nasional* serta cache lokal offline-safe.
6. **`ReleaseGate.blade.php`:**
   - Belum ada indikator 3 tahap (*Lengkapi Bukti → Terima Gate → Aktivasi Terpisah*) dan icon help arti *fail-closed* serta aturan reset bukti.
7. **`Components/Index.blade.php` & `TaxRules/Index.blade.php`:**
   - Tidak ada tautan kembali ke `HRD-Payroll`; `#taxBracketModal` punya label tanpa `for`/`id`; `TaxRules/Index.blade.php` memakai nested `<main>` di dalam `<main id="main-content">`; kurang icon help untuk *Gross-up*, *Kontribusi perusahaan*, dan *Effective Date Versioning*.

### Kontrak Test & Selector yang Wajib Dipertahankan
- Seluruh ID, class, `data-*`, atribut CSRF, serta teks eksak yang diuji oleh `PayrollPeriodListRenderTest`, `PayrollReviewRenderTest`, `PayrollSlipRenderTest`, `PayrollPaymentContractTest`, `payroll-light-smoke.spec.js`, `hris-75-unified-e2e.spec.js`, `payroll-production-release-gate.spec.js`, dan `payroll-components*.spec.js` **tidak boleh berubah/rusak** (termasuk `class="btn btn-sm btn-outline-success finalize-payroll"`, `#SubmitApproval`, `#recalculatePayroll`, `.approval-decision`, `tr[data-payment-row]`, `data-settlement-form`, serta teks `'Belum dicatat'` pada `MySlip`).

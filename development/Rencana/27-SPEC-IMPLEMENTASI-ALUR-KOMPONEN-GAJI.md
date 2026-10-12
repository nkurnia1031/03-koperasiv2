# 27 - Spec Implementasi Alur Komponen Gaji End-to-End

```text
task: PAYROLL-COMPONENT-FLOW-SPEC-20261011
status: 27A_TO_27E_DONE (as of 2026-10-13)
decision_source: 26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md, ADR-0001
scope: konfigurasi -> assignment -> approval -> kalkulasi draft -> snapshot -> rincian payroll dan slip
```

## Problem Statement

Keputusan bisnis komponen gaji sudah disepakati, tetapi alur aplikasi perlu menjaga agar perubahan komponen disetujui sebelum dipakai, kuantitas berasal dari data HRIS tervalidasi, hasil payroll dapat dijelaskan, dan hitung ulang tidak menghapus jejak sebelumnya.

## Solution

Wujudkan alur end-to-end dari katalog dan assignment sampai approval, kalkulasi draft, revisi snapshot, rincian review, dan slip. Dokumen keputusan 26 dan ADR-0001 menjadi kontrak bisnis; spec ini menerjemahkannya menjadi kontrak implementasi dan urutan acceptance. Rencana 20/21 tetap menjadi riwayat kecuali bagian tertentu ditegaskan ulang di sini.

Keempat komponen wajib tetap protected; formula dinamis dibatasi pada menu dan sumber allowlist. Setiap perubahan memakai maker-checker. Kalkulasi menghasilkan trace dan revisi append-only. Finalisasi tetap disabled.

## User Stories

1. Sebagai Admin, saya ingin mengusulkan katalog dan assignment komponen dari pilihan formula/sumber yang terkendali agar perubahan tidak langsung memengaruhi payroll.
2. Sebagai Admin, saya ingin mengatur tarif empat komponen wajib per karyawan dengan tanggal efektif tanpa dapat mengubah jenis atau menghapus komponen wajib.
3. Sebagai Bendahara dan Pimpinan, saya ingin memeriksa lalu menyetujui proposal secara terpisah agar pembuat tidak menyetujui perubahannya sendiri.
4. Sebagai Bendahara, saya ingin melihat upah pokok berdasarkan menit dibayar, tunjangan jabatan sebagai persentase × upah periode setelah kenaikan, tunjangan kehadiran berdasarkan hari valid, dan lembur dari bulan sebelumnya.
5. Sebagai Bendahara, saya ingin melihat alasan sumber yang belum valid atau data wajib yang belum lengkap dan mengonfirmasi kuantitas valid nol dengan jejak actor/waktu.
6. Sebagai Bendahara, saya ingin menghitung ulang secara eksplisit, memilih periode tujuan untuk lembur terlambat, dan menyimpan revisi baru tanpa mengubah snapshot sebelumnya.
7. Sebagai pemeriksa payroll, saya ingin menelusuri setiap nilai ke formula, basis, tarif/persentase, kuantitas, periode sumber, versi, dan hash input.
8. Sebagai karyawan, saya ingin melihat slip milik saya dengan pendapatan, potongan, THP, dan kontribusi perusahaan di bagian terpisah.
9. Sebagai pemilik aturan HRIS, saya ingin sumber komponen baru memerlukan adapter dan review sehingga rumus tidak menerima SQL, callback, atau ekspresi bebas.
10. Sebagai auditor, saya ingin approval, konfirmasi nol, alokasi lembur, dan setiap revisi memiliki aktor/waktu agar keputusan dapat ditinjau tanpa mengubah histori.

## Implementation Decisions

### Pembacaan desain

- **Pengguna:** Admin menyiapkan katalog dan assignment; Bendahara memeriksa, memilih alokasi lembur terlambat, mengonfirmasi kuantitas nol, dan menghitung ulang; Pimpinan menyetujui perubahan. Karyawan melihat slip miliknya sesuai permission.
- **Pekerjaan utama:** konfigurasi tidak salah rumus, hasil payroll dapat ditelusuri sampai tarif, kuantitas, sumber dan versi, lalu keputusan bisa diaudit.
- **Kepadatan:** tinggi dan operasional. Daftar karyawan/komponen perlu ringkasan status, sedangkan jejak hitung dapat dibuka per komponen.
- **Batas UI:** pertahankan MVC PHP, BladeOne, Bootstrap 4, route/permission payroll dan pola aplikasi yang ada. Label di atas input, helper/error dekat field, fokus keyboard terlihat, tampilan mobile tidak overflow, serta state loading, kosong, error, sukses, disabled dan denied. Gunakan `admin-panel-ux` sebelum implementasi UI.

### Kontrak domain untuk implementasi

### Komponen wajib

| Kode | Rumus untuk satu periode | Ketentuan |
| --- | --- | --- |
| `base_salary` | nominal bulanan * menit dibayar / target menit periode | Nominal bulanan per karyawan; gunakan basis `PaidMinutesResolver` dan target policy payroll yang berlaku. Nilai efektif yang disetujui dalam periode berlaku untuk seluruh periode. |
| `position_allowance` | persentase assignment * Upah Tetap Awal periode | Basis adalah `base_salary` periode setelah kenaikan dan setelah formula menit dibayar. Rincian menampilkan persen, basis dan hasil. |
| `attendance_allowance` | tarif harian * hari hadir valid | Hari valid adalah tanggal berbeda dengan `validity_status=accepted` eksplisit dan menit hadir aktual positif. Satu hari dibayar penuh. Dinas, cuti/izin dan hari libur tidak dihitung. |
| `overtime_rate` | tarif per jam periode pembayaran * jam lembur bulan sebelumnya | Sumber adalah lembur disetujui dari bulan kalender sebelum periode payroll. Tarif mengikuti periode pembayaran. |

Keempat kode selalu diwajibkan untuk setiap karyawan aktif dan tidak dapat diedit, diganti jenisnya, atau diarsipkan lewat katalog dinamis. Tarif/nominal dan tanggal efektif per karyawan dapat berubah melalui approval. Jika beberapa versi disetujui efektif di dalam periode yang sama, resolver memilih versi paling baru yang efektif di dalam periode dan menerapkannya ke seluruh periode; payroll tidak membagi periode.

Jika salah satu komponen wajib belum lengkap, tandai karyawan `incomplete`, tampilkan alasan yang dapat ditindaklanjuti, dan tahan periode pada status draft. Periode tidak boleh masuk review sampai semua karyawan wajib lengkap dan sumber valid.

### Komponen dinamis

- Assignment selalu eksplisit per karyawan.
- Formula katalog hanya berupa nominal tetap berulang bulanan, tarif per jam * kuantitas, tarif per hari * kuantitas, atau persentase * satu komponen dasar bernama.
- Formula persentase membentuk dependency graph yang ditolak bila siklus; urutan evaluasi ikut menjadi jejak hitung.
- Setiap formula jam/hari memilih satu kode sumber dari allowlist payroll. Provider menyatakan unit, periode sumber, cutoff/aturan validasi, source IDs, waktu persetujuan/validasi, dan hash input. Kode sumber baru memerlukan adapter, review, dan acceptance sebelum tersedia di katalog.
- Kandidat awal yang wajib diaudit sebelum allowlist dibuka: paid time dari `PaidMinutesResolver`, hari hadir valid dari attendance, dan lembur disetujui dari kontrak `OvertimePayrollSync`. Tiap provider hanya diaktifkan jika unit dan syarat validasinya cocok. Nilai payable settlement dinas adalah nominal, bukan otomatis kuantitas jam/hari.
- Sumber hilang, belum tervalidasi, atau melewati cutoff memblokir kalkulasi komponen tersebut. Sumber valid dengan kuantitas nol menunggu konfirmasi manual Bendahara. Simpan actor, waktu, komponen, karyawan, kode sumber, revisi, dan hasil nol pada audit/snapshot.
- Perlakuan dipilih terpisah: earning karyawan, potongan karyawan, atau kontribusi perusahaan di luar THP. Gross-up adalah flag opsional hanya untuk potongan eligible, default nonaktif. Untuk draft, pertahankan offset gross-up setelah TER yang ada dan jangan menghitung TER ulang atas nilai gross-up.
- Nominal hasil formula dihitung dengan presisi 2 desimal yang dipakai kalkulasi sekarang. Format tampilan slip merupakan tanggung jawab presentation layer dan tidak mengubah nilai hitung.

### Baseline source dan gap yang ditemukan

Graphify task query menemukan `SalaryComponentService`, `SalaryAssignmentService`, `EffectiveCompensationResolver`, `PayrollService`, `PayrollCalculator`, `PaidMinutesResolver`, `OvertimePayrollSyncService`, `PayrollRepository`, `WorkflowService`, dan pipeline slip.

| Module / implementation sekarang | Gap terhadap kontrak |
| --- | --- |
| `SalaryComponentService` dan `SalaryAssignmentService` | Simpan perubahan langsung sebagai aktif. Keduanya perlu proposal yang belum dipakai payroll sampai maker-checker selesai. Field `formula_key` saat ini berupa teks bebas berpola; implementasi baru menggunakan pilihan formula dan sumber terkendali. |
| `EffectiveCompensationResolver` | Mengubah assignment menjadi item snapshot, tetapi belum menghitung empat formula wajib dan tidak memvalidasi kelengkapan empat komponen. Pemilihan saat ini dilakukan memakai tanggal awal periode. |
| `PayrollService::calculate()` | Mengambil lembur dengan rentang periode saat ini, mengubah periode menjadi review setelah kalkulasi, dan pada hitung ulang menghapus detail serta input snapshot lama. Karyawan tanpa base salary saat ini melempar konflik untuk seluruh operasi. |
| `PayrollCalculator` | Sudah menjadi kalkulator tanpa query database dan menangani earning, deduction, kontribusi perusahaan serta gross-up draft. Saat ini hanya base salary bulanan yang diprorata dengan menit; komponen dinamis belum mengevaluasi kuantitas/sumber/formula. Lembur dilewati kalkulator dan ditambahkan oleh orkestrator. |
| `OvertimePayrollSyncService` | Memiliki query lembur disetujui per bulan/periode dan operasi lock status, tetapi belum mencatat alokasi sumber ke revisi/periode payroll dengan constraint anti-duplikasi. |
| `WorkflowService` | Workflow generik sudah tersedia. Integrasikan definisi/aggregate payroll ke modul tersebut; jangan membuat role engine approval kedua. Uji bahwa creator tidak dapat menyetujui perubahan sendiri. |
| `PayrollController` / review / slip | Endpoint calculate sekarang langsung mengirim periode ke review. Review membaca preview dari snapshot input. Slip final mengambil snapshot immutable, tetapi tampilan slip saat ini hanya menampilkan total gross, potongan, dan net, belum rincian formula komponen. |

Kondisi di atas adalah temuan source saat spec dibuat; worktree sudah berisi perubahan lokal. Implementer wajib mengulang Graphify dan memeriksa `git status --short` sebelum mengedit source, lalu menilai diff yang ada sebagai milik task atau perubahan sebelumnya.

### Desain Module, Interface, Implementation, dan Seam

### A. Compensation configuration module

Perluas modul katalog/assignment yang sudah ada. Module ini memiliki aturan tentang empat kode terlindungi, formula/treatment yang diperbolehkan, versi efektif, dan status proposal. Interface command membuat atau mengubah proposal; query membaca katalog dan assignment yang sudah disetujui. Workflow approval memakai `WorkflowService` yang ada.

Module ini mengembalikan kompensasi efektif yang disetujui untuk employee dan periode. Ia tidak meng-query absensi/lembur untuk menghitung kuantitas dan tidak menulis payroll detail.

### B. Payroll quantity source seam

Gunakan satu Interface kecil untuk provider HRIS yang masuk allowlist. Inputnya employee, periode, kode sumber, unit yang diminta, dan cutoff. Outputnya status valid/tidak tersedia, kuantitas/unit, periode sumber, IDs, timestamp validasi/approval dan hash. Implementasi tiap provider tinggal di modul pemilik sumber atau adapter payroll yang menggunakan kontrak sumber yang sudah tersedia.

Seam ini nyata karena attendance, paid time dan overtime memiliki unit serta aturan persetujuan berbeda. Jangan memberi view atau formula katalog akses SQL langsung ke modul-modul tersebut. Jangan menerima nama tabel, SQL, PHP callback atau ekspresi buatan Admin sebagai kode sumber.

### C. Payroll calculation module

Pertahankan `PayrollCalculator` sebagai API kalkulasi murni: input berisi assignment disetujui, hasil kuantitas yang sudah tervalidasi, policy snapshot dan konfirmasi nol; output berisi line breakdown, total, warning/blockers dan jejak hitung. Module ini memiliki evaluator menu formula terbatas, urutan persentase tanpa siklus, klasifikasi earning/deduction/employer contribution, offset gross-up draft, serta pembulatan 2 desimal.

Kalkulator tidak membaca database, mengunci sumber, mengirim approval, atau mengubah snapshot. Hasil satu line memuat formula, basis, tarif/persentase, kuantitas, nominal, sumber, assignment/version, dan metadata aman.

### D. Payroll orchestration and snapshot module

Evolusikan `PayrollService` menjadi koordinator aplikasi: memuat periode/policy, meminta assignment dan quantity providers, memanggil kalkulator, lalu menyimpan satu revisi run dalam transaksi. Controller hanya memvalidasi request/permission dan membentuk response.

Contract recalculate memerlukan intent eksplisit, actor, revisi yang diharapkan, pilihan periode target untuk sumber lembur terlambat, dan konfirmasi nol bila ada. Penulisan satu run harus atomik: hasil, detail, input snapshots, audit, serta alokasi sumber konsisten atau tidak ada run parsial yang dapat dikirim ke review.

### E. Snapshot data model

Gunakan tabel/relasi append-only untuk calculation run, input snapshot dan detail per revisi. Simpan pointer atau status revisi aktif pada payroll draft agar review hanya membaca revisi aktif. Simpan run ID terpilih saat finalisasi di snapshot final yang telah ada. Revisi lama tidak dihapus; slip final tidak berubah.

Alokasi lembur memiliki satu baris per source ID dengan unique constraint source module + source ID, bulan sumber, periode target, payroll run, actor dan waktu. Penguncian alokasi berada dalam transaction yang sama dengan run agar dua request bersamaan tidak membayar source dua kali. Migration harus aditif, backward-compatible terhadap row lama, dan mempertahankan finalization/slip existing. Detail skema final dibakukan pada task migration setelah cek schema dan migration dependency.

### F. Presentation module

View payroll hanya merender view model dari run aktif atau snapshot slip final; ia tidak menghitung ulang rumus. Payroll review menunjukkan status lengkap/incomplete dan sumber blocker. Detail komponen dapat dibuka untuk melihat formula dan asal angka. Slip memisahkan earning, potongan karyawan, THP dan kontribusi perusahaan, serta menampilkan trace Tunjangan Jabatan dan komponen dinamis.

### Depth, leverage, dan locality

Targetnya module yang dalam dengan operasi publik sedikit: kalkulator menerima input payroll yang sudah diselesaikan dan mengembalikan hasil plus trace; ia menyimpan seluruh perilaku evaluasi formula di satu tempat. Satu kontrak provider memberi leverage karena aturan validasi, unit, cutoff dan source hash tidak diduplikasi pada tiap formula atau view. Locality dijaga dengan menempatkan query dan cutoff pada provider sumber, formula dan pembulatan pada kalkulator, transaksi/revisi pada orkestrator, dan formatting pada presenter. Jangan menambah formula engine umum atau seam lain untuk variasi yang belum ada.

### Alur kerja

```mermaid
flowchart TD
    A[Admin usulkan katalog atau assignment] --> B[Workflow maker-checker]
    B --> C{Disetujui Bendahara dan Pimpinan?}
    C -- tidak --> A
    C -- ya --> D[Resolver pilih versi untuk periode]
    D --> E[Ambil kuantitas dari allowlist sumber tervalidasi]
    E --> F{Sumber valid dan wajib lengkap?}
    F -- nol --> G[Bendahara konfirmasi nol; actor/waktu dicatat]
    G --> H[Kalkulator murni membuat jejak hitung]
    F -- ya --> H
    F -- tidak --> I[Employee incomplete; periode tetap draft]
    H --> J[Bendahara pilih target untuk lembur terlambat]
    J --> K[Transaksi append run/revisi dan alokasi sumber unik]
    K --> L[Review membaca revisi aktif]
    L --> M[Slip membaca snapshot final jika finalisasi kelak diaktifkan]
```

### Urutan implementasi dan ownership

### 27A - Katalog, assignment, dan approval

- Prasyarat: spec ini; migration/schema audit; cek workflow definition dan permission payroll yang ada.
- Ownership utama: `app/HRD/Modules/Payroll/Components/**`, migration katalog/assignment baru, test service komponen/assignment, definisi workflow khusus payroll bila diperlukan.
- Hasil: empat kode protected; formula/treatment/source hanya dari pilihan terkendali; proposal efektif; creator/admin, Bendahara dan Pimpinan terpisah; audit before/after/actor/time.
- Tidak mengubah `PayrollCalculator`, UI payroll review/slip, generic `WorkflowService`, atau alur bonus satu kali.

### 27B - Resolver kompensasi, quantity providers, dan kalkulator

- Depends on: 27A contract fields/status.
- Ownership utama: `EffectiveCompensationResolver`, `PayrollCalculator`, payroll quantity registry/adapters, adapter attendance hari valid, unit/integration calculation tests.
- Hasil: resolve versi efektif di dalam periode untuk seluruh periode; formula wajib dan dinamis; sumber allowlist dengan cutoff/unit; zero confirmation; incomplete blockers; formula trace.
- Provider awal yang harus dipastikan: paid time, hari hadir valid, dan overtime disetujui. Source baru tidak masuk allowlist tanpa adapter dan review.
- Tidak mengubah schema run history/alokasi payroll final atau view.

### 27C - Revisi snapshot dan alokasi lembur terlambat

- Depends on: 27B result shape.
- Ownership utama: `PayrollService`, `PayrollRepository`, controller action calculate/recalculate, migration run/version + allocation, tests concurrency/idempotency.
- Hasil: initial calculate dan explicit recalculate; history immutable per run; review hanya untuk periode yang seluruh employee-nya lengkap; Bendahara memilih target periode untuk late-approved overtime; source overtime hanya dialokasikan sekali.
- Tidak mengaktifkan finalisasi, mengubah sumber approval lembur, atau menghapus data/snapshot lama.

### 27D - Form assignment, payroll review, dan slip

- Depends on: 27A-27C stable API/view model.
- Ownership utama: Blade views/assets komponen, payroll review, slip dan view model/controller presentasi.
- Hasil: persen jabatan ditampilkan sebagai persen * basis = nominal; seluruh komponen mempunyai trace; employer contribution tampil di luar THP; status source/zero/incomplete dan revisi jelas; sensitive salary tetap dibatasi permission.
- Wajib memakai skill `admin-panel-ux` sebelum perubahan UI dan `agent-browser` scope `kjppt-payroll-component-flow`; bukti meliputi request/response, feedback, state, refresh persistence, negative/denied, keyboard, desktop/mobile.
- Finalization tetap disabled. Uji slip memakai snapshot/fixture yang aman dan tidak membuat klaim slip produksi.

### 27E - Regresi, role UAT, dan handoff

- Depends on: 27A-27D.
- Ownership utama: test contract/integration/browser scoped dan handoff di `development/`.
- Jalankan TDD per perubahan; sebelum implementasi baca skill `tdd`. UAT memakai role yang benar, marked data, session `agent-browser` yang sesuai, serta semua bukti yang ditetapkan AGENTS.md.
- Jangan mengubah atau menghapus payroll final, audit, sumber approval, atau session auth demi fixture.

## Testing Decisions

### Seam test yang disetujui

Pengguna menyetujui seam publik berikut sebelum implementasi:

1. Resolver memilih versi efektif dan mengembalikan penanda komponen wajib yang hilang.
2. Quantity provider mengembalikan status, unit, kuantitas, periode sumber, IDs, cutoff/approval, dan hash.
3. Kalkulator mengembalikan total dan trace formula.
4. `PayrollService` menguji calculate awal dan recalculate eksplisit dengan actor, expected revision, dan pilihan target lembur; verifikasi revisi baru, stale revision, blocker, serta snapshot lama tetap utuh.
5. Service konfirmasi nol mengikat karyawan/komponen/hash sumber/revisi dan mencatat actor/waktu serta menolak replay.
6. Repository pada database test menguji unique allocation dan transaksi saat dua run berebut sumber lembur yang sama.

### Acceptance lintas alur

1. Empat komponen protected selalu divalidasi; missing value menandai employee incomplete dan tidak ada transisi periode ke review.
2. Perubahan yang disetujui efektif di tengah periode memakai nilai tersebut untuk seluruh periode saat kalkulasi/recalc; revisi lama tetap bisa dibaca.
3. Base salary memakai menit dibayar dan target payroll; position allowance menampilkan persen * base salary periode setelah kenaikan = amount.
4. Attendance allowance menghitung distinct work date dengan status accepted eksplisit dan menit aktual positif; trip, leave/permission, dan holiday tidak dihitung; satu hari mendapat tarif penuh.
5. Overtime menggunakan bulan kalender sebelum periode dan tarif periode pembayaran. Approval terlambat hanya masuk setelah Bendahara memilih target periode saat recalculate; allocation source unik mencegah duplikasi.
6. Dynamic formulas menerima hanya enum formula, named component reference dan allowlisted source. Cycle, source invalid/unavailable, unit mismatch atau missing source memblokir kalkulasi.
7. Kuantitas nol yang valid perlu konfirmasi Bendahara; audit/snapshot memiliki actor dan waktu. Pengiriman ulang request tidak menggandakan confirmation atau pembayaran sumber.
8. Fixed recurring amount dibayar untuk periode bulanan komponen. Bonus/insentif sekali bayar tidak dapat dibuat sebagai salary component.
9. Treatment employer contribution berada di luar THP; gross-up nonaktif secara default dan offset setelah TER tidak menjalankan ulang TER.
10. Kalkulasi menyimpan presisi 2 desimal; tampilan melakukan formatting terpisah. Gross, deductions, net, employer contribution, detail dan trace konsisten.
11. Setiap recalculate membuat revisi baru yang immutable, menyimpan input/source hashes, pilihan alokasi, actor/time, dan menjaga detail/snapshot revisi lama. Final slip/snapshot tidak pernah berubah.
12. Assignment/catalog memakai maker-checker Admin -> Bendahara -> Pimpinan; creator tidak dapat menyetujui proposal sendiri. Penolakan dan izin tidak cukup harus teruji.
13. Review dan slip menampilkan sumber, unit, kuantitas, tarif/persentase, basis, amount dan versi yang relevan; employee hanya melihat slipnya sendiri.
14. Browser UAT membuktikan method/status/content-type, feedback, DOM/data state, refresh persistence dan jalur invalid/denied; screenshot hanya bukti visual tambahan.

### Strategi pengujian dan risiko

- Test unit kalkulator: setiap formula, prorata, full-period effective version, precision, dependency order/cycle, treatment, zero, source invalid, gross-up setelah TER, employer amount dan invariant totals.
- Integration database: approval separation, missing mandatory assignment, source cutoff, explicit recalc revisions, concurrent unique overtime allocation, migration rollback/reapply pada database test yang disetujui, historis/final immutable.
- Contract tests: attendance, leave/permission, overtime, business-trip tidak kehilangan validation/cutoff semantics saat dipakai payroll.
- UI: uji valid, invalid, denied, empty/loading/error/success, keyboard/focus dan mobile/desktop melalui agent-browser.
- Risiko utama: schema historis payroll sudah dirty dan tidak versioned; policy dan legacy mapping; waktu approval/cutoff tiap provider; exposure data gaji; workflow role sequencing; final slip lifecycle belum aktif.
- Prior art: pakai seam/unit tests kalkulator dan service payroll yang sudah ada, database integration tests untuk persistence/constraint, serta agent-browser untuk alur UI dan role.

### Gate teknis sebelum coding

Tidak ada keputusan bisnis pengguna yang masih terbuka untuk scope ini. Sebelum menyentuh source, 27A/27B wajib membuktikan dengan test bahwa setiap kode allowlist punya unit, period semantics, validation/cutoff, source IDs dan hash yang dapat direproduksi. Jika source tidak punya kontrak tersebut, tandai provider belum tersedia dan blokir komponen; jangan menebak kuantitas.

Implementer memulai dengan `git status --short` dan Graphify query khusus, lalu mengaudit maksimal 8-12 file source per task. Worktree saat spec ditulis sudah memuat perubahan lokal; jangan reset, checkout, clean, atau menghapus perubahan yang tidak dimiliki task. Setelah source berubah, jalankan `graphify update .`; docs-only cukup `git diff --check`, tanpa test aplikasi.

## Out of Scope

Bonus atau pembayaran sekali bayar, aktivasi finalisasi, payroll produksi, transfer bank,
perubahan aturan pajak/BPJS, formula language bebas, migrasi framework, dan UAT production.
Perlakuan pajak/BPJS final memerlukan keputusan dan spec tersendiri.

## Further Notes and Current Status

| Tahap | Status | Ringkasan penerimaan | Bukti utama |
| --- | --- | --- | --- |
| 27A | DONE | Katalog/assignment terlindungi, proposal maker-checker, audit, test service/workflow, migration dan persistence development selesai. UAT peran lintas tahap tetap berada di 27E. | `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27A.md`, dilengkapi bukti migration/database pada handoff 27C |
| 27B | DONE | Resolver, provider kuantitas, kalkulator formula/trace, test payroll dan integrasi database selesai. UAT end-to-end peran tetap berada di 27E. | `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27B.md` dan `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27C.md` |
| 27C | DONE | Migration 27A/27C, backup, backfill, persistence, revisi append-only, konfirmasi nol, dan uji alokasi lembur dua koneksi selesai pada development. Finalisasi tetap disabled. | `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27C.md` |
| 27D | DONE | Presentasi assignment, review, trace dan slip serta scoped browser UAT selesai; full regression lulus dan fixed-point two-axis review PASS. Issue #8 CLOSED. | `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27D.md` |
| 27E | DONE | Payroll regression, targeted database evidence, maker-checker, draft calculation/recalculation, manual zero confirmation, late-overtime selection/allocation, formula trace, and slip privacy/persistence are verified in development UAT. | `HANDOFF-20261013-PAYROLL-COMP-27E-UAT.md`; GitHub issue #9 CLOSED |

GitHub adalah sumber status dan blocking edges; spec ini adalah kontrak implementasi. Handoff
27A/27B merekam keadaan saat dibuat sebelum migration development dijalankan. Status pada tabel
ini menggabungkan bukti yang lebih baru dari handoff 27C/27D, sehingga supersedes status
historis pada bagian header handoff lama tanpa menghapus rekaman waktunya.

UAT 27D memakai state Admin/`Login as` untuk memeriksa snapshot slip sintetis, refresh, periode
tidak ada, dan permission denial. Itu bukan bukti persetujuan Bendahara/Pimpinan melalui akun
role-valid. Fixture slip sintetik masih disimpan untuk review dan dapat dibersihkan hanya dengan
guarded cleanup pada script yang tercatat di handoff 27D.

UAT 27E menggunakan akun HRIS sintetis melalui Admin `Login as`, sesuai persetujuan pengguna.
Lembur sintetis dipilih oleh Bendahara setelah cutoff dan dialokasikan sekali melalui hitung ulang
eksplisit; revisi lengkap hanya mencakup karyawan UAT yang diisolasi sementara. Status aktif
profil lain dipulihkan setelah UAT. Periode tetap berlabel UAT dan tidak difinalisasi; bukti ini
tidak menyatakan roster payroll development lengkap atau payroll produksi siap.

### Langkah berikutnya

27E dan issue #9 sudah selesai. Parent #4 tetap terbuka sebagai spec/progress ledger. Pekerjaan
payroll lanjutan memerlukan keputusan dan issue baru; finalisasi, payroll produksi, pajak/BPJS
final, dan transfer bank tetap di luar scope ini.

## Handoff 19E — Dashboard Anggota, Simpanan, dan SHU

- Status: selesai-dengan-batasan-uat
- Tanggal: 2026-08-18
- Skill: `redesign-existing-projects` @ `e988add20dab0fa97d7a76781c48961c8184288e`
- Graphify query: `19E dashboard anggota simpanan SHU saldo total progress member dashboard SimpananController Anggota Beranda`
- Graphify path: `Anggota::Beranda` -> `SimpananController`
- AGY: not used — temporary direct-execution policy.

### Hasil

- Menambahkan `MemberFinanceSummaryService` sebagai read service tunggal untuk data finansial
  satu anggota. Service melakukan tiga query read-only, mengelompokkan simpanan per tahun, dan
  mempertahankan formula total dari `AnggotaNew::WithTotal()`.
- Route `Beranda` anggota tidak lagi mengalihkan diam-diam ke Profil. Anggota mendapatkan dashboard
  pribadi dengan total simpanan, komponen, periode terakhir, SHU terbaru, empty state, dan tindakan.
- Profil anggota memakai summary service yang sama untuk total dan SHU, sehingga view tidak menghitung
  saldo sendiri.
- Sidebar anggota desktop dan bottom navigation kini menampilkan Beranda serta active state yang sesuai.
- Halaman Simpanan memberi keterangan bahwa anggota hanya melihat datanya sendiri.

### Files changed

- `app/Cooperative/Finance/MemberFinanceSummaryService.php`
- `app/Anggota.php`
- `views/Pages/Dashboard/Anggota.blade.php`
- `views/Pages/Simpanan/Index.blade.php`
- `views/Layout/sidebar/Anggota.blade.php`
- `views/Layout/sidebar/MobileCooperative.blade.php`
- `development/tests/Cooperative/Finance/MemberFinanceSummaryServiceTest.php`
- `development/tests/Cooperative/Finance/MemberDashboardViewContractTest.php`
- `development/tests/Cooperative/NavigationVisualContractTest.php`
- `development/Rencana/19E-DASHBOARD-ANGGOTA-SIMPANAN-DAN-SHU.md`
- `development/Rencana/COOPERATIVE/HANDOFF-19E.md`
- `development/Rencana/19-README-ORKESTRASI-REDESIGN-KOPERASI.md`

### Verification

- `php -l` file PHP berubah: lulus.
- Focused PHPUnit: 7 tests, 27 assertions, lulus.
- Browser `agent-browser` scope `kjppt-preprod-19e-dashboard`: Admin memuat Beranda dan Simpanan;
  desktop 1440x900 dan mobile 390x844 tidak menunjukkan horizontal overflow.
- Browser UAT Anggota belum dapat dinyatakan lulus: state `member-756350.json` yang tersedia
  membuka sesi Admin, sedangkan login langsung tertahan anti-bot. Tidak ada transaksi atau data
  keuangan yang diubah selama tes.
- `git diff --check`: tidak menemukan whitespace error yang berasal dari patch; peringatan line ending
  pada worktree lama tetap ada.

### Rekonsiliasi dan risiko

- Tidak ada migration, perubahan schema, perubahan formula, penghapusan transaksi, atau endpoint
  mutasi pada tahap ini.
- Hasil total service sengaja mengikuti formula legacy dan diuji dengan fixture fake; lakukan satu
  query rekonsiliasi pada DB disposable sebelum production.
- UAT anggota harus diulang dengan session anggota yang valid. Jangan menganggap state Admin sebagai
  bukti isolasi anggota.

### Rekomendasi berikutnya

Lanjutkan ke `development/Rencana/19F-PAKET-DAN-TABUNGAN-UMROH.md` setelah UAT anggota 19E dilakukan pada session
yang benar. Jika session anggota belum dapat dibuat, perbaiki bootstrap browser/dev auth terlebih
dahulu tanpa menonaktifkan perlindungan pada production.

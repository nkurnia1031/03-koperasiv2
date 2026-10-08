# 19E — Dashboard Anggota, Simpanan, dan SHU

`status: selesai-dengan-batasan-uat`

`depends_on: [19C-DATA-QUALITY-DAN-SCHEMA-GATE-KOPERASI]`

## Hasil akhir

Anggota dapat memahami saldo, komponen Simpanan, perubahan per periode, SHU, dan tindakan yang
tersedia tanpa membaca tabel administrasi. Admin memperoleh rekap yang dapat direkonsiliasi.

## Graphify dan skill

```powershell
graphify query "Beranda Profil SimpananController Simpanan SHU totalSim saldoAwal simpananPokok modalPenyertaan XLSX" --budget 4000
graphify path "SimpananController" "AnggotaNew.WithTotal"
```

Muat skill redesign terpin. Baca maksimal 12 file dashboard/Simpanan/SHU dan keputusan 19C.

## Ownership

`owned_paths`:

- `views/Pages/Dashboard/**` bagian dashboard anggota;
- `views/Pages/Simpanan/**`;
- `views/Pages/Anggota/shu.blade.php`;
- `views/Layout/sidebar/Anggota.blade.php` dan `views/Layout/sidebar/MobileCooperative.blade.php` untuk
  menampilkan akses Beranda anggota;
- `app/SimpananController.php`, `app/SHUController.php`;
- read/query/calculation service baru di `app/Cooperative/Finance/**`;
- model legacy hanya adapter terukur;
- `development/tests/Cooperative/Finance/**`.

`forbidden_paths`: mutation ledger, tabel Umroh, payroll HRD, formula SHU tanpa keputusan client,
dan penghapusan transaksi.

## Kontrak UX dan angka

- Dashboard menampilkan total, komponen, periode terakhir, perubahan, dan tindakan berikutnya.
- Setiap angka menjelaskan sumber/periode dan memakai format Rupiah/tabular figures.
- Riwayat dapat difilter, dicari, dipaginasi, dan diekspor; mobile memakai ringkasan kartu.
- Empty state menjelaskan apakah belum ada transaksi atau filter tidak menemukan hasil.
- Query summary dipusatkan pada satu read service; view tidak menghitung saldo.
- Hasil baru harus direkonsiliasi per anggota dan agregat dengan query lama sebelum dipakai.
- Admin tidak boleh mengedit saldo akhir langsung; koreksi mengikuti transaksi/audit yang sah.

## Acceptance criteria

- Total Simpanan, komponen, rekap bulanan, cetak, dan XLSX cocok dengan fixture dan query lama.
- Tidak ada N+1 untuk rekening/total pada daftar besar; pagination/limit tersedia.
- Anggota hanya melihat miliknya; Management melihat agregat sesuai permission.
- Error export dan data kosong menghasilkan pesan yang dapat ditindaklanjuti.
- Desktop/mobile dan angka besar tidak overflow.

## Hasil implementasi 2026-08-18

- Read service `MemberFinanceSummaryService` memusatkan query ringkasan anggota menjadi tiga query
  read-only tanpa N+1 dan mempertahankan formula `AnggotaNew::WithTotal()`.
- Route `Beranda` untuk level `Anggota` sekarang menampilkan dashboard pribadi dengan total komponen,
  rekap per tahun, SHU terbaru, empty state, dan tautan tindakan.
- Profil memakai read service yang sama untuk total dan SHU; tidak ada perubahan pada tabel ledger,
  transaksi, formula bisnis, atau endpoint mutasi.
- Sidebar desktop dan bottom navigation anggota memiliki akses Beranda serta active state yang konsisten.
- Browser Admin pada scope `kjppt-preprod-19e-dashboard` memuat halaman koperasi dan Simpanan tanpa
  overflow; UAT browser Anggota tetap perlu diulang karena state tersimpan `member-756350.json` saat
  ini membuka sesi Admin dan login langsung tertahan oleh anti-bot.

## Verifikasi dan handoff

Jalankan reconciliation/unit/query/export tests, buka XLSX, lint, browser role Anggota/Admin,
dan `graphify update .`. Handoff hanya boleh menyatakan UAT anggota lulus setelah session anggota
  benar-benar menampilkan `Pages.Dashboard.Anggota` dan halaman Simpanan milik anggota tersebut.

# Rencana 21 — Penyesuaian Payroll Berbasis Jam

> **Kontrak komponen terbaru (11 Oktober 2026):** aturan komponen, tarif efektif sepanjang
> periode, pemilihan target lembur terlambat, dan revisi snapshot mengikuti
> [`26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md`](26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md) serta
> [ADR-0001](../../docs/adr/0001-payroll-component-period-basis-and-snapshots.md) bila rinciannya
> berbeda dari catatan tahap 21. Kontrak kalender/menit dibayar yang tidak bertentangan tetap
> berlaku; finalisasi payroll tetap membutuhkan tahap dan sign-off terpisah.

## Tujuan dan status

Payroll memakai gaji pokok bulanan sebagai tarif per jam (`bulanan / 160`), menghitung menit berbayar dari sumber yang sah, membayar periode bulan sebelumnya pada tanggal 25, serta memasukkan lembur dan klaim dinas sesuai cutoff. Status implementasi awal: fondasi kalender, policy, resolver menit, kompensasi hourly, siklus tanggal 25, dan snapshot sudah tersedia; finalisasi produksi tetap belum diaktifkan.

## Urutan dan dependensi

```text
21A Kalender → 21B Menit & tarif → 21C Absensi/sakit/dinas
                 └──────────────→ 21D Lembur & klaim periode berikutnya
                                  → 21E Siklus & snapshot
                                  → 21F UI admin/preview
                                  → 21G Regresi, UAT, handoff
```

`depends_on`: `20F-REGRESI-UAT-DAN-HANDOFF-KOMPONEN-GAJI.md`, migration payroll HRD, workflow, absensi, cuti, dinas, dan komponen gaji. Implementasi langsung oleh agent utama; `agy: not used — temporary direct-execution policy`.

## Kontrak bersama

- Pertahankan MVC kustom, BladeOne, EasyDB, Phinx, endpoint lama, dan route HTML/API yang sudah ada.
- Controller hanya mengurus HTTP; service menghitung aturan; repository mengambil data; view tidak menghitung payroll.
- Clean Code, KISS, YAGNI, DRY secukupnya, SOLID pragmatis, low coupling/high cohesion, dan separation of concerns wajib diterapkan tanpa refactor besar.
- Semua mutasi memakai CSRF, permission, transaksi, audit, idempotensi, dan pesan tanpa SQL mentah.
- Policy tersimpan sebagai snapshot bertanggal efektif. Payroll historis tidak berubah saat policy baru disimpan.
- Sumber data keuangan tidak dihapus atau ditandai posted ketika draft dihitung. Posting hanya pada finalisasi sah.
- Attendance, approval, payroll final, dan audit tidak boleh dihapus permanen.
- `testing_db` tidak digunakan; uji lokal memakai database disposable atau database development dengan data uji bertanda, backup, dan cleanup.
- Browser visual dan UX wajib memakai `agent-browser`, session scope `kjppt-21-payroll-adjustment`; screenshot bukan bukti tunggal.

## Ownership

Agent 21A–21G hanya menyentuh path yang dinyatakan file tugasnya. Perubahan migration, service payroll, controller, repository, view, dan test payroll harus dirinci dalam handoff. Dilarang menyentuh `.env` production, vendor, data upload, auth di luar kebutuhan permission, atau formula koperasi.

## Verifikasi minimum

```text
php -l <semua PHP berubah>
vendor/bin/phpunit development/tests/HRD/Payroll development/tests/Access/AccessSecurityRegressionTest.php
vendor/bin/phpunit tests
git diff --check
graphify update .
```

Handoff wajib berisi status, file berubah, `git diff --stat`, test pass/fail, query Graphify/update, bukti browser action/status/feedback/state/persistence/negative path, risiko, dan rekomendasi tahap berikutnya.

# Checklist UAT Admin / Super Admin

**Prasyarat:** backup tervalidasi, local/development, session Admin aktif, feature flag rollout
tercatat, dan fixture anonim tersedia.

| ID | Skenario | Hasil yang diharapkan | Status | Bukti/owner |
|---|---|---|---|---|
| ADM-01 | Login, logout, session revoke | redirect dan status sesuai; tidak ada loop | TODO | |
| ADM-02 | Switch Koperasi ↔ HRIS | tanpa login ulang, menu berubah sesuai permission | TODO | |
| ADM-03 | Buka menu dan direct URL tanpa permission | menu tersembunyi; direct URL 403/404 ramah | TODO | |
| ADM-04 | Role custom lintas workspace | permission workspace lain ditolak | PASS unit; browser TODO | |
| ADM-05 | Cabut assignment super_admin terakhir | ditolak dan dicatat audit | PASS unit; browser TODO | |
| ADM-06 | Tambah karyawan nonanggota | akun, employee, role tercipta atomik | TODO | |
| ADM-07 | Tautkan akun anggota | ditolak dengan pesan konflik kepentingan | TODO | |
| ADM-08 | CRUD/arsip master organisasi | status dan histori konsisten | TODO | |
| ADM-09 | Export anggota/simpanan/Umroh | file benar; permission dan audit aktif | TODO | |
| ADM-10 | Arsip/restore paket dan jadwal | relasi keuangan tetap utuh; hard delete dibatasi | TODO | |
| ADM-11 | Upload XLSX dry-run | validasi ringkasan tanpa partial commit | TODO | |
| ADM-12 | Error CSRF/method/IDOR | 419/405/403/404, tanpa SQL mentah | PASS contract; browser TODO | |
| ADM-13 | Kelola komponen gaji | master level, preset nominal, assignment karyawan, validasi konflik, dan audit berjalan | PASS controlled local UAT | `20F`; browser `kjppt-20f-payroll-components-20f` |

## Catatan

Uji CRUD memakai data bertanda `UAT-<timestamp>`, bukan data demo aktif. Cleanup dilakukan melalui
proses bisnis yang tersedia atau restore database disposable, bukan `DELETE` massal pada database
development yang dipakai bersama.

# 24F — Regresi Lintas Modul, UI/UX, dan Handoff UAT

Status: **PARTIAL**

## Regresi teknis

- [x] Jalankan seluruh PHPUnit dan test contract modul terkait.
- [x] Jalankan audit route/permission dan cek GET/POST, CSRF, 403/422/409 pada jalur yang relevan.
- [ ] Lengkapi matriks 401/405/419 secara eksplisit pada environment browser UAT.
- [ ] Periksa perubahan policy, absensi, lembur, cuti, dinas, dan settlement tidak merusak
      snapshot payroll atau audit historis.
- [x] Periksa tidak ada DataTables interaktif tanpa `w-100`.
- [x] Jalankan `git diff --check` dan `graphify update .`.

## Regresi UX

- [ ] Desktop 1440x900 dan mobile 390x844 untuk setiap role yang diuji; mobile dinas dan
      settlement sudah diuji, tetapi belum semua role/modul.
- [ ] Keyboard focus, label input, helper/error text, loading, empty, success, denied, dan
      reduced-motion.
- [x] Filter dekat tabel, action massal dengan selection state, feedback setelah submit, dan
      persistence setelah refresh.
- [x] Tidak ada menu employee yang tampil pada admin, termasuk pesan profil employee.
- [x] Audit typo/copy terarah pada label, toast, validasi, dan tabel HRD yang disentuh.

## Handoff wajib

```text
task: 24X
status: DONE|PARTIAL|BLOCKED
scope: actor, route, data UAT permanen
files_changed: [path saja]
tests: command + exit code + failed names
browser: precondition, action, request, feedback, state, persistence, negative, screenshot
defects_fixed: [ID dan ringkasan]
input_review: [path atau none]
risiko: permission, payroll, nominal, audit, attachment, visual
next: stage berikutnya atau sign-off
graphify: query + update/status
agy: not used — temporary direct-execution policy
```

## Progress eksekusi 24F

- PHPUnit: `267 tests, 5571 assertions, 8 skipped`.
- UAT nyata: Absensi, Cuti & Izin, Lembur, Dinas, dan Settlement memakai session
  `kjppt-24-uat2`; marker UAT dipertahankan di database.
- Perbaikan yang divalidasi: menu Absensi karyawan, Leaflet picker, aksi restore dan
  keputusan pada child row DataTables, fatal `trray_map`, copy typo utama, dan class
  `w-100` pada tabel interaktif.
- Batasan: kamera/GPS browser tidak tersedia sehingga check-in baru tidak dapat dibuat;
  submit lembur baru hanya tervalidasi sebagai jalur invalid/duplicate. Settlement yang
  tersedia di aplikasi memiliki satu langkah pemeriksaan Admin; Bendahara dan Ketua sudah
  diuji pada approval Dinas.
- Detail bukti ada di `24F-HANDOFF-UAT.md`; input environment yang masih diperlukan ada di
  `24-INPUT-REVIEW.md`.

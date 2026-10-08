# 20E — UI management komponen gaji

## Hasil akhir

Admin memiliki satu halaman yang mudah dipahami untuk mencari karyawan dan mengatur
komponennya, tanpa harus berpindah-pindah ke halaman payroll draft. Halaman juga
menyediakan master level dan riwayat perubahan sesuai permission.

## Prerequisite dan depends_on

- `20B`, `20C`, dan kontrak `20D` sudah stabil;
- halaman HRD Payroll, design token, bottom navigation, dan error state tersedia;
- `depends_on: [20B, 20C, 20D, 14B-DESIGN-SYSTEM-DAN-KOMPONEN, 14C-SHELL-NAVIGASI-HRIS]`.

## Graphify, skill, dan konteks

```powershell
graphify query "HRD Payroll Index navigation form table responsive error empty state employee compensation" --budget 2600
graphify path "HRD-Payroll" "hr_employee_compensations"
```

Setelah Graphify, gunakan skill `redesign-existing-projects` pinned sesuai
`development/Rencana/REDESIGN/UPSTREAM-LOCK.md`. Baca layout HRIS, Payroll Index, design token,
komponen form/tabel, dan screenshot baseline yang relevan. Jangan membaca atau
mengubah controller/service.

## Ownership

`owned_paths`:

- `views/Pages/HRD/Payroll/Components/**`;
- `views/Pages/HRD/Payroll/Index.blade.php` hanya bagian link/CTA menuju management;
- stylesheet/JavaScript khusus `assets/mine/kjppt-payroll-components.*`;
- `development/tests/browser/payroll-components.spec.js` dan artefak scope 20E;
- dokumentasi UI `development/Rencana/20E-UI-COPY.md`.

`forbidden_paths`: semua `app/`, `db/migrations/`, `Link.php`, layout global,
`assets/mine/kjppt-cooperative-*`, calculator, policy, dan assignment backend.

## Alur UI

1. Header menjelaskan “Komponen gaji karyawan” dan periode efektif; tampilkan
   peringatan bahwa perubahan berlaku untuk periode baru.
2. Panel pencarian karyawan memakai Select2/pagination, menampilkan nama, nomor
   pekerja, status, dan departemen—tanpa nominal pada hasil pencarian.
3. Ringkasan employee memakai empat grup yang konsisten:
   `Pendapatan tetap`, `BPJS & Jamsostek`, `Komponen lainnya`, `Riwayat perubahan`.
4. Baris gaji pokok/jabatan/transport memakai select level dan menampilkan nominal
   level. Baris BPJS/Jamsostek memakai default, tiga pilihan nominal umum, dan input
   custom dengan helper “nominal ini khusus karyawan terpilih”.
5. “Tambah komponen lain” membuka satu baris baru inline/side panel. Jumlah baris
   mengikuti data, tidak dipotong limit UI.
6. Tampilkan preview perubahan: sebelum, sesudah, mulai berlaku, dampak ke payroll
   draft (jika ada), lalu satu tombol simpan dengan anti-double submit.
7. Riwayat menampilkan actor, waktu, komponen, periode berlaku, dan status; nominal
   hanya jika actor memiliki permission sensitive.

## UX dan visual

- Gunakan bahasa pengguna: “Atur komponen gaji”, “Berlaku mulai”, “Nominal khusus
  karyawan”, “Simpan perubahan”. Hindari istilah schema/API.
- Gunakan layout grid dengan max-width, whitespace cukup, angka tabular, focus ring,
  status aktif/terjadwal/diarsipkan, serta empty state saat belum ada assignment.
- Desktop: employee picker dan summary di kiri, editor di kanan; mobile: picker,
  summary, lalu editor satu kolom dengan action bar sticky yang tidak menutupi toast.
- Error inline per field; error global menjelaskan apa yang perlu dilakukan. Jangan
  menampilkan SQL, stack trace, atau raw JSON.
- Tombol archive tidak tampil sebagai delete; jelaskan dampak effective date.
- Jalankan anotasi/screenshot visual hanya setelah halaman stabil; gunakan viewport
  `1440x900`, `1024x768`, `390x844`, `360x800` dan `agent-browser` session `kjppt-20e-payroll-components`.

## Verifikasi dan handoff

Jalankan lint Blade/PHP terkait, route HTML/API smoke test, lalu browser UX dengan `agent-browser`:
jalankan pencarian employee, pilih level, pilih tiga nominal umum, isi nominal custom, simpan,
refresh, dan uji validasi/permission/error. Untuk setiap action catat request/status, feedback,
perubahan state, serta persistensi; screenshot hanya bukti tambahan. Uji overflow, keyboard focus,
empty/loading/error/success, permission Admin/Bendahara/Karyawan, dan console error. Jalankan
`graphify update .`.

Handoff menyertakan screenshot desktop/mobile, daftar route yang dipakai, state UI,
dan defect visual/fungsional yang belum dapat diperbaiki tanpa backend.

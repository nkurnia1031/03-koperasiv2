# Orkestrasi Redesign Bertahap KJPPT

`depends_on: [90-INTEGRASI-DAN-REGRESI]`

## Tujuan dan prinsip

Merapikan HRIS KJPPT terlebih dahulu, lalu workspace koperasi, tanpa mengubah aturan bisnis,
route, permission, formula, kamera, GPS, atau kontrak API. Gunakan stack yang sudah ada:
BladeOne, Bootstrap 4/SB Admin 2, DataTables, Select2, CSS dan JavaScript statis. Jangan
menambah SPA, framework frontend, bundler, atau library animasi.

Setiap agent membaca `00-README-ORKESTRASI.md`, `01-KONTRAK-BERSAMA.md`, file ini, dan hanya
satu file tahapnya. Jalankan Graphify lebih dahulu, kemudian gunakan skill
`redesign-existing-projects`. Berhenti setelah satu tahap dan serahkan handoff.

## Skill yang dipin

- install name: `redesign-existing-projects`
- repository: `https://github.com/Leonxlnx/taste-skill`
- path: `skills/redesign-skill`
- commit: `e988add20dab0fa97d7a76781c48961c8184288e`
- SHA-256 `SKILL.md`: `98AD3E5B051BFB71B2795F7E8A6AA0D32B51EE095606C098A4B2822AC07926C9`
- license: MIT

Jika skill tidak tersedia atau hash berbeda, jangan mengubah UI. Instal atau pulihkan versi
terpin sesuai `REDESIGN/UPSTREAM-LOCK.md`, lalu mulai ulang sesi agent agar skill terdeteksi.

## Urutan

```text
90 -> 14A Audit -> 14B Design System -> 14C Shell HRIS
   -> 14D HRIS Karyawan -> 14E HRIS Admin
   -> 14F Koperasi Anggota -> 14G Koperasi Admin
   -> 14H Regresi Visual -> 99 UAT/Rollout
```

Tidak ada tahap yang boleh dilewati. `14D` dan `14E` tidak paralel karena keduanya bergantung
pada keputusan visual shell. `14F` baru dimulai setelah HRIS stabil agar komponen bersama
tidak berubah saat diadopsi koperasi.

Status 12 Agustus 2026: `14A`-`14C` selesai pada scope masing-masing. `14D` memiliki vertical
slice dan browser smoke check. `14E` dan `14F` sudah berjalan, tetapi detail tabel/form,
regresi role, dan interaksi bisnis penuh masih parsial. Tutup acceptance `14E/14F` terlebih
dahulu, lalu jalankan `14G`, `14H`, dan terakhir `99`. Tidak ada tahap yang boleh menyatakan
fitur domain seperti payroll final selesai hanya karena tampilannya sudah tersedia.

Semua acceptance browser/visual tahap `14A`-`14H` wajib dijalankan dengan `agent-browser`.
Agent memuat `tests/browser/.auth/admin.json` melalui `scripts/browser/Use-AdminSession.ps1`;
login ulang hanya dilakukan bila state tidak ada/kedaluwarsa memakai akun demo di `AkunDemo.md`.
Playwright adalah regresi otomatis tambahan dan tidak menggantikan bukti visual `agent-browser`.

## Kontrak visual

- Arah: profesional, tenang, padat secukupnya untuk aplikasi operasional.
- Merek: teal `#135058`, hover `#0F4147`, aksen informatif `#2D8F9C`, krem `#F1F2B5`.
- Netral: canvas `#F5F7F6`, teks `#1F2933`, muted `#66737F`, border `#D9E2E1`.
- Tipografi: Plus Jakarta Sans; angka memakai `font-variant-numeric: tabular-nums`.
- Transisi 150-250 ms dan wajib nonaktif pada `prefers-reduced-motion: reduce`.
- Jangan memakai aksen terang sebagai teks bila kontrasnya gagal WCAG AA.
- Jangan membuat dark mode pada rangkaian ini.
- Abstraksi Blade/CSS hanya dibuat jika pola dipakai minimal tiga tempat.

## Kontrak perilaku

- GET halaman tetap HTML; route `-Api` tetap JSON; mutation tetap memeriksa CSRF/permission.
- Form memiliki label, helper, error dekat input, loading, dan pencegah double submit.
- Tabel desktop tetap padat; mobile memakai scroll terkontrol atau ringkasan kartu.
- Kamera webcam dan lokasi GPS absensi tetap wajib dan tidak boleh disimulasikan.
- Data sensitif tetap mengikuti permission dan masking.
- Jangan menambahkan migration atau mengubah schema untuk pekerjaan visual.

## Verifikasi per tahap

Jalankan `php -l` untuk PHP/Blade yang berubah, test terfokus, PHPUnit penuh, smoke route
HTML/JSON, dan pemeriksaan viewport 1440x900, 1024x768, 390x844, serta 360x800. Pastikan
tidak ada overflow, warning PHP, path cache Blade, exception SQL, encoding rusak, dead link,
atau error console. Akhiri dengan `graphify update .`.

## Handoff

```markdown
## Handoff 14X
- Skill commit/hash:
- Branch/worktree dan commit:
- Owned paths yang berubah:
- Halaman dan state yang diperiksa:
- Viewport dan role yang diuji:
- Test + hasil:
- Perbandingan sebelum/sesudah:
- Risiko atau defect tersisa:
- Perubahan di luar owned_paths: tidak ada / jelaskan
```

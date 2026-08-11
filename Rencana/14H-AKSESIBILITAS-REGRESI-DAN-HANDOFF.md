# Aksesibilitas, Regresi Visual, dan Handoff

`depends_on: [14G-REDESIGN-KOPERASI-ADMIN]`

`status: belum dijalankan; 99 tetap blocked sampai handoff 14H lulus`

## Hasil akhir

Seluruh redesign terintegrasi, defect visual kritis selesai, fungsi koperasi/HRIS tidak berubah,
dan tahap `99` menerima bukti UAT visual yang dapat diulang.

## Graphify dan konteks

```powershell
graphify query "redesign integration shared CSS layout HRIS cooperative regression route HTML JSON accessibility" --budget 5000
graphify path "html.blade.php" "HrdResponse"
```

Baca semua handoff `14A-14G`, bukan seluruh source. Muat skill redesign dan gunakan checklist
pre-flight-nya sebagai audit terakhir.

## Ownership

`owned_paths`: file integrasi CSS/JS/layout yang sudah dimiliki rangkaian 14, test render dan
regresi visual, dokumentasi evidence/handoff. Perubahan domain hanya boleh dikembalikan ke
agent pemilik; jangan memperbaikinya diam-diam di tahap ini.

## Integrasi

- Konsolidasikan token/selector duplikat dan pastikan stylesheet dimuat sekali.
- Perbaiki encoding, dead link, metadata, alt, focus, reduced motion, dan overflow tersisa.
- Verifikasi setiap navigasi menghasilkan HTML dan route `-Api` menghasilkan JSON.
- Bandingkan role Admin, karyawan nonanggota, anggota, dan dual-role pada empat viewport.
- Pastikan kamera/GPS, workflow, export, workspace switch, impersonation dan masking tetap bekerja.
- Jangan menyatakan payroll final atau fitur domain yang belum selesai sebagai tersedia.

## Acceptance criteria

- Tidak ada defect severity critical/high pada navigasi, aksesibilitas, atau fungsi utama.
- Kontras teks/kontrol WCAG AA dan seluruh aksi keyboard mempunyai focus terlihat.
- Tidak ada warning PHP, path cache, SQL mentah, encoding rusak, console error, atau overflow.
- PHPUnit penuh, render/endpoint tests, migration status, dan smoke browser lulus.
- Handoff mencatat known limitation dan menyatakan apakah `99` boleh dimulai.

## Verifikasi akhir

Jalankan test penuh aplikasi, lint PHP, smoke HTML/JSON/file, empat viewport, lalu
`graphify update .`. Jika ada critical/high defect, kembalikan ke tahap pemilik dan jangan
melepaskan handoff ke `99`.

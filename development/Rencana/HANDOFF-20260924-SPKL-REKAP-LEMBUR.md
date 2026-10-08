# Handoff 2026-09-24 - SPKL dan Rekap Lembur

## Status

`PARTIAL`

## Scope

Menyesuaikan dokumen lembur dengan referensi `development/ref/lembur.pdf` halaman 3 dan menerapkan pola monitoring halaman 4 pada rekap manajemen lembur. Scope database/browser yang dipakai adalah data HRIS lokal dan browser session `kjppt-verify-doc`.

## Implementasi selesai

- Dokumen `HRD-Overtime-Management-Pdf` menjadi format SPKL: kop Koperasi, nomor pengajuan, nama, nomor pekerja, bagian/fungsi, tanggal, jam masuk/keluar, pekerjaan, realisasi jam, akumulasi jam, waktu pengajuan, status, nilai, dan riwayat approval.
- Kop surat memakai komponen yang sudah ada di aplikasi: `views/Komponen/Kop.blade.php`. Logo/identitas Pertamina dari PDF referensi tidak disalin.
- Semua justifikasi master ditampilkan pada SPKL. Justifikasi yang tidak dipilih diberi `text-decoration: line-through`; justifikasi terpilih tidak dicoret.
- Rekap manajemen sekarang satu baris per pengajuan dan mengikuti pola halaman 4: nomor pengajuan, nomor pekerja, nama, tanggal, waktu diajukan, jam masuk, jam keluar, total jam, dokumen, status approval, dan nilai.
- Status approval menampilkan status/langkah aktif serta riwayat keputusan dengan aktor dan timestamp.
- Tautan dokumen menggunakan `HRD-Overtime-Management-Pdf?id=...`; route lama `HRD-Overtime-Pdf` tetap tersedia untuk permission view.
- Pengajuan lembur tetap tidak mensyaratkan bukti absensi masuk/pulang pada tanggal yang sama.

## File terkait

- `app/HRD/Modules/Overtime/Controllers/OvertimeController.php`
- `app/HRD/Modules/Overtime/Repositories/OvertimeRepository.php`
- `app/HRD/Modules/Overtime/Services/OvertimeService.php`
- `app/HRD/Modules/Overtime/module.php`
- `app/Access/route-permission-matrix.php`
- `views/Pages/HRD/Overtime/Pdf.blade.php`
- `views/Pages/HRD/Overtime/Recap.blade.php`
- `development/tests/HRD/Overtime/OvertimeContractTest.php`
- `development/Rencana/HRIS-AJAX-HANDOFF-20260923.md`

## Verifikasi otomatis

- PHPUnit HRD: `178 tests, 2421 assertions, 2 skipped` - lulus.
- PHPUnit overtime contract: `8 tests, 63 assertions` - lulus.
- PHP lint untuk controller, repository, dan service overtime - lulus.
- `git diff --check` pada file scoped - lulus; warning line ending CRLF/LF bersifat normal.
- Graphify update berhasil; graph terakhir `9549 nodes, 16327 edges, 733 communities`.

## Bukti browser

- Precondition: Admin sudah login pada session `kjppt-verify-doc`.
- Interaksi dokumen: membuka `HRD-Overtime-Management-Pdf?id=7` melalui interface.
- Response: `GET`, status `200`, response `Document`; gambar kop Koperasi termuat dengan status `200`.
- State dokumen: heading `Surat Perintah Kerja Lembur (SPKL)`, data karyawan UAT, tanggal dan interval lembur, status workflow, dan section justifikasi tampil.
- Negative/style check: item justifikasi tidak terpilih memiliki computed `text-decoration-line: line-through`; item terpilih memiliki `none`.
- Interaksi rekap: membuka `HRD-Overtime-Management`, tabel rekap menampilkan `2` pengajuan setelah refresh.
- Tabel rekap memiliki 11 header: `No. pengajuan`, `No. pekerja`, `Nama`, `Tanggal`, `Diajukan`, `Jam masuk`, `Jam keluar`, `Total`, `Dokumen`, `Status approval`, `Nilai`.
- Dokumen pada kedua baris mengarah ke route kanonis. Pengajuan historis menampilkan tiga keputusan approval dengan aktor dan timestamp; pengajuan pending menampilkan status menunggu dan belum ada keputusan.
- Screenshot responsive approval yang tersedia: `development/tests/browser/hris-ajax-approval-mobile-20260923.png`. Pemeriksaan PDF terakhir dilakukan melalui DOM dan computed style, belum disimpan sebagai screenshot artefak baru.

## Data UAT dipertahankan

- Pengajuan lembur `OT-20260923174355-101` untuk kasus `19:00-22:00` tanpa bukti absensi.
- Pengajuan lembur historis yang dipakai untuk uji dokumen/rekap: id `7` dan id `6`.
- Justifikasi UAT `e2e_ajax_20260923` / `E2E AJAX HRIS 20260923` tetap dipertahankan.

## Risiko dan keputusan

- Status `PARTIAL` tetap dipertahankan. UAT positif lintas role Karyawan, Admin, Ketua, dan Bendahara belum lengkap.
- Belum ada klaim finalisasi payroll, slip produksi, transfer bank, pajak/BPJS final, atau UAT production.
- Contoh halaman 4 sudah diterapkan pada tabel rekap manajemen HRIS. Belum ada halaman rekap tambahan yang disisipkan ke dalam file PDF SPKL. Jika maksud pengguna adalah PDF multi-halaman, konfirmasi dan implementasikan sebagai tahap terpisah.
- Jangan menyalin kop, data, atau identitas perusahaan dari PDF referensi selain pola layout yang diminta.
- Jangan menghapus data UAT, approval, audit, atau payroll final hanya untuk memperoleh screenshot hijau.

## Next

1. Baca file ini dan `AGENTS.md` sebelum menyentuh source.
2. Jika fokus tetap lembur, lakukan visual print/PDF check lintas halaman dan pastikan apakah rekap halaman 4 harus menjadi halaman PDF atau cukup tabel management.
3. Bootstrap session browser valid untuk Karyawan, Ketua, dan Bendahara; lanjutkan mutation UAT melalui interface dengan request, response, feedback, persistence, dan negative path.
4. Lanjutkan regresi absensi, cuti/izin, dinas/settlement, workflow, lalu payroll sesuai rencana UAT yang ada.
5. Naikkan status menjadi `DONE` hanya setelah seluruh kriteria UAT role dan persistence terpenuhi.

## Execution

`agy: not used - temporary direct-execution policy`

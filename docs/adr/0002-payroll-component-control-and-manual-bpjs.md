# ADR-0002: Kontrol Komponen Payroll dan BPJS Manual

- **Status:** Accepted
- **Tanggal:** 2026-10-13
- **Pemilik keputusan bisnis:** Pengguna/pemilik produk
- **Keputusan rinci:** [Revisi alur komponen gaji](../../development/Rencana/28-KEPUTUSAN-REVISI-ALUR-KOMPONEN-GAJI.md)
- **Spec implementasi:** [Spec revisi komponen gaji](../../development/Rencana/28-SPEC-REVISI-ALUR-KOMPONEN-GAJI.md)
- **Supersedes:** bagian terkait pada ADR-0001 dan keputusan 26 tentang komponen wajib, approval komponen, kalkulasi BPJS otomatis, serta adjustment satu kali

## Konteks

Tahap 27 telah menyelesaikan alur awal komponen gaji dan UAT development. Pemilik produk
kemudian mengubah beberapa kebijakan operasional: komponen selain Gaji Pokok dapat
dinonaktifkan global, Admin dan Bendahara mengelola katalog/assignment secara langsung,
Bendahara membuat adjustment bernominal tetap di payroll berjalan, dan nilai BPJS
dimasukkan manual sebagai komponen.

Perubahan ini memengaruhi cara payroll baru dihitung. Snapshot dan slip historis tetap
menjadi catatan dari kalkulasi yang berlaku saat dibuat.

## Keputusan

1. Empat kode komponen default tetap terlindungi dari perubahan jenis dan rumus. Gaji Pokok
   (base_salary) selalu aktif; Tunjangan Jabatan, Tunjangan Kehadiran, dan Tarif Lembur
   dapat diaktifkan atau dinonaktifkan global dengan tanggal efektif. Komponen global
   nonaktif bukan blocker kelengkapan.
2. Admin dan Bendahara dapat menyimpan langsung definisi katalog serta assignment
   karyawan. Perubahan harus tercatat dalam audit; tidak ada persetujuan terpisah per
   komponen. Pimpinan tetap menyetujui hasil payroll.
3. Perubahan katalog, status global, atau assignment hanya diterapkan ke draft melalui
   hitung ulang eksplisit pada periode yang sama. Hitung ulang membuat snapshot baru dan
   tidak menimpa snapshot terdahulu.
4. Bendahara dapat membuat adjustment payroll satu periode dengan nominal tetap, komponen
   bernama dari katalog yang sama, alasan, dan keterangan. Adjustment tidak mengubah
   assignment berulang; perlakuan komponen mengatur klasifikasi, pajak, dan gross-up.
5. Kalkulasi BPJS otomatis berbasis policy/rate/cap tidak digunakan untuk snapshot baru.
   Nominal BPJS masuk melalui komponen manual per karyawan. Potongan karyawan memengaruhi
   THP; kontribusi perusahaan tampil terpisah. PPh21 tetap otomatis.
6. Gross-up draft tetap memakai offset setelah TER dan tidak menghitung ulang TER atas
   gross-up.
7. Migration cleanup mengarsipkan semua definisi non-default dan assignment aktif
   non-default, serta membatalkan proposal yang pending. Data payroll dan audit historis
   tidak dihapus atau ditulis ulang.

## Konsekuensi

- Status komponen default menjadi konfigurasi global yang berversi tanggal efektif dan
  ikut dicatat dalam snapshot.
- Mengubah assignment atau status global tidak mengubah draft tersimpan sampai ada hitung
  ulang eksplisit.
- Nominal adjustment tercetak sebagai baris bernama pada slip, sedangkan kalkulator tetap
  menerapkan PPh21 dan gross-up dari klasifikasi komponen.
- Sistem tidak lagi menurunkan nominal BPJS dari rate/cap otomatis untuk snapshot baru.
  Operator bertanggung jawab mengisi nilai komponen BPJS manual dan memeriksa jumlahnya.
- Cleanup menyentuh semua database tempat migration dijalankan; implementasi wajib
  mempertahankan histori, melakukan preflight data, dan menguji migration terisolasi
  sebelum UAT development.
- ADR-0001 tetap berlaku untuk formula menit dibayar, hari hadir valid, sumber lembur,
  source allowlist, trace, presisi, dan snapshot kecuali bagian yang secara eksplisit
  diganti oleh ADR ini.

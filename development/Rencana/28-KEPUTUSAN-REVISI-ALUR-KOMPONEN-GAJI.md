# Keputusan Revisi Alur Komponen Gaji

task: PAYROLL-COMPONENT-REVISION-20261013
status: ACCEPTED
date: 2026-10-13
scope: katalog komponen, assignment, adjustment satu periode, payroll draft, slip, migration cleanup

## Hubungan dengan keputusan terdahulu

Dokumen ini mencatat perubahan yang dikonfirmasi setelah implementasi dan UAT tahap 27.
Kontrak 26 dan ADR-0001 tetap berlaku untuk formula dan sumber yang tidak diubah di sini.
Jika ada konflik, keputusan revisi ini menjadi acuan untuk pekerjaan baru. Snapshot lama
dan keputusan historis tidak ditulis ulang.

Keputusan implementasi rinci dan seam test yang masih menunggu persetujuan publikasi ada
di [spec 28](28-SPEC-REVISI-ALUR-KOMPONEN-GAJI.md).

## Keputusan

### 1. Komponen default dan status global

- Empat kode default tetap terlindungi: base_salary, position_allowance,
  attendance_allowance, dan overtime_rate. Jenis dan rumusnya tidak dapat diganti.
- base_salary wajib aktif dan tidak dapat dinonaktifkan.
- Tiga komponen default lain dapat diaktifkan atau dinonaktifkan secara global dengan
  tanggal efektif. Status nonaktif adalah pengecualian yang disengaja; payroll tidak
  menganggap komponennya belum lengkap dan tidak menghitungnya.
- Perubahan status efektif pada seluruh periode payroll terkait sesuai aturan periode
  penuh. Revisi snapshot yang sudah tersimpan tidak berubah.

### 2. Perubahan katalog dan assignment

- Admin dan Bendahara dapat menyimpan langsung perubahan katalog dinamis dan assignment
  karyawan. Setiap perubahan menyimpan actor, waktu, nilai sebelum/sesudah, alasan bila
  disediakan, dan tanggal efektif.
- Tidak ada approval terpisah per komponen. Pimpinan tetap menyetujui hasil payroll pada
  alur payroll.
- Assignment berulang tetap memiliki tanggal efektif. Nilai efektif di tengah periode
  berlaku untuk seluruh periode tersebut.
- Perubahan katalog, status global, atau assignment pada periode yang telah dihitung baru
  masuk setelah Bendahara meminta hitung ulang pada periode yang sama. Hitung ulang membuat
  snapshot baru dan mempertahankan revisi sebelumnya.

### 3. Adjustment payroll satu periode

- Untuk payroll yang sedang berjalan, Bendahara dapat menambahkan baris penambahan atau
  pengurangan dengan nominal tetap, komponen bernama, alasan, dan keterangan.
- Baris adjustment memilih komponen dari katalog komponen gaji yang sama. Baris hanya
  berlaku pada payroll/periode tersebut dan tidak membuat atau mengubah assignment bulanan.
- Jenis komponen, perlakuan pajak, dan penanda gross-up mengikuti konfigurasi komponen.
  Nominal adjustment ditampilkan jelas pada slip; PPh21 tetap diproses oleh kalkulator
  pajak, bukan diganti dengan angka bebas.
- Bonus satu kali tetap berada pada alur adjustment payroll, bukan assignment berulang.
- Adjustment dicatat dan diaudit tanpa approval per baris. Pimpinan tetap menyetujui hasil
  payroll.

### 4. BPJS manual dan PPh21 otomatis

- Kalkulasi otomatis BPJS berbasis rate, cap, atau policy dimatikan untuk perhitungan baru.
- Nilai BPJS dimasukkan sebagai nominal komponen manual per karyawan.
- Potongan BPJS karyawan mengurangi THP. Kontribusi BPJS perusahaan dicatat sebagai
  kontribusi perusahaan dan ditampilkan terpisah di luar THP.
- PPh21 tetap dihitung otomatis sesuai policy payroll yang aktif.
- Gross-up tetap memakai offset pasca-TER yang sudah disepakati: potongan yang memenuhi
  syarat diimbangi setelah TER tanpa menghitung ulang TER atas nilai gross-up.
- Snapshot dan slip historis tidak dihitung ulang akibat perubahan aturan ini.

### 5. Cleanup non-default

- Migration mengarsipkan seluruh definisi komponen non-default dan assignment non-default
  yang aktif, termasuk komponen dinamis yang bukan duplikat. Cleanup tidak hanya memilih
  pasangan duplikat tertentu.
- Proposal komponen/assignment yang masih pending dibatalkan dengan jejak audit; proposal
  dan event historis tetap disimpan.
- Payroll snapshot, detail, hasil final, approval historis, dan audit tidak dihapus atau
  diubah. Tidak ada hard-delete data kompensasi historis.

### 6. UX

- Halaman komponen menampilkan satu baris ringkasan per karyawan.
- Rincian dibuka per karyawan dan menampilkan komponen, rumus, basis, nominal, tanggal
  efektif, status, serta aksi edit dan arsip yang terlihat.
- Pengguna dapat menemukan dan mengarsipkan assignment duplikat tanpa menghapus jejaknya.
- Rincian payroll dan slip mempertahankan jejak formula dan menampilkan adjustment dengan
  nama komponen, nominal, alasan, serta keterangan.

## Batas

Finalisasi payroll, pembayaran bank, payroll produksi, dan pengesahan hukum atas policy
PPh21/BPJS tidak termasuk dalam keputusan ini. Payroll tetap menggunakan status draft dan
finalisasi tetap disabled.

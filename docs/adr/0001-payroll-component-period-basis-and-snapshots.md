# ADR-0001: Basis Periode untuk Komponen Gaji dan Snapshot Payroll

- **Status:** Accepted
- **Tanggal:** 2026-10-11
- **Pemilik keputusan bisnis:** Pengguna/pemilik produk
- **Dokumen kontrak rinci:** [Keputusan alur komponen gaji](../../development/Rencana/26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md)

## Konteks

Rencana komponen gaji 20 dan payroll berbasis menit 21 membentuk baseline implementasi,
tetapi belum menggambarkan seluruh rumus dan urutan efektif yang dibutuhkan untuk alur
definisi komponen sampai slip. Beberapa rincian lama memakai assignment pada awal periode,
komponen jabatan bulanan, dan penundaan lembur terlambat secara otomatis. Pemilik produk
memilih perilaku bisnis yang lebih spesifik untuk perubahan tarif di tengah periode,
penugasan lembur terlambat, dan revisi draft.

Payroll tetap berada pada mode draft. Keputusan ini tidak menyetujui finalisasi payroll,
kebijakan pajak/BPJS final, atau pembayaran produksi.

## Keputusan

1. Empat komponen wajib (`base_salary`, `position_allowance`, `attendance_allowance`,
   `overtime_rate`) mempertahankan jenis dan rumus terlindungi. Tarif/nominal per karyawan
   memiliki tanggal efektif.
2. Jika tarif atau nominal yang telah disetujui menjadi efektif di tengah periode, nilai
   versi baru berlaku untuk seluruh periode payroll terkait. Periode tidak dibagi menurut
   tanggal efektif.
3. Tunjangan Jabatan memakai persentase atas Upah Tetap Awal periode setelah kenaikan.
   Jejak persentase, dasar, dan nominal harus terlihat di assignment, rincian payroll,
   dan slip.
4. Tunjangan Kehadiran dihitung dari hari hadir kerja yang tervalidasi eksplisit, bukan
   dari menit dibayar keseluruhan. Satu hari valid menghasilkan satu tarif harian penuh;
   perjalanan dinas, cuti, dan hari libur tidak dihitung. Angka 21 dari workbook hanya
   perkiraan, bukan pembagi atau batas.
5. Lembur memakai jam disetujui dari bulan kalender sebelum bulan periode payroll dan
   tarif yang efektif pada periode payroll/pembayaran tersebut. Untuk approval terlambat,
   Bendahara memilih periode target saat menghitung ulang; sumber bulan lembur dicatat.
6. Komponen dinamis memakai rumus katalog terkendali dan penugasan eksplisit per karyawan.
   Komponen persentase memilih komponen dasar bernama, menolak dependency cycle, dan
   menampilkan urutan hitung. Kuantitas jam/hari bersumber dari data tervalidasi. Sumber
   yang belum siap memblokir draft; kuantitas valid yang nol memerlukan konfirmasi Bendahara.
7. Komponen dinamis dibedakan menjadi earning karyawan, potongan karyawan, dan pembayaran
   perusahaan di luar THP. Gross-up menjadi penanda opsional pada potongan yang memenuhi
   syarat dan nonaktif secara default untuk komponen baru. Draft mempertahankan offset
   setelah TER tanpa menghitung ulang TER atas gross-up sampai kebijakan pajak final disetujui.
8. Perubahan katalog dan assignment mengikuti maker-checker: Admin menyiapkan, Bendahara
   memeriksa, Pimpinan menyetujui; pembuat tidak dapat menyetujui perubahannya sendiri.
9. Perhitungan ulang harus diminta secara eksplisit dan membuat revisi snapshot baru dengan
   riwayat. Snapshot sebelumnya tidak diubah; payroll final tetap immutable.
10. Sumber kuantitas dinamis dibatasi ke allowlist provider HRIS tervalidasi; provider
    baru harus diintegrasikan dan direview sebelum dipakai. Kuantitas nol memerlukan
    konfirmasi Bendahara dengan actor/waktu yang tercatat, dan sumber lembur hanya dapat
    dialokasikan ke satu periode payroll.
11. Nominal tetap pada komponen gaji berulang untuk payroll bulanan. Bonus atau
    pembayaran satu kali ditangani sebagai alur payroll terpisah, di luar katalog
    komponen gaji.
12. Jika komponen wajib tidak lengkap, karyawan ditandai belum lengkap dan periode
    tertahan sebelum status review. Kalkulasi menggunakan presisi 2 desimal; format
    tampilan dipisahkan dari aturan kalkulasi.

## Konsekuensi

- Perubahan yang efektif di tengah periode dapat mengubah hasil seluruh periode ketika draft
  dihitung ulang. UI dan jejak payroll harus menunjukkan versi yang dipakai.
- Untuk lembur terlambat, penentuan periode target merupakan keputusan Bendahara dan harus
  mencegah satu sumber lembur dibayar lebih dari sekali.
- Payroll dan slip harus menyimpan serta menampilkan jejak hitung, sumber, versi, kuantitas,
  tarif/persentase, dan dasar perhitungan yang relevan.
- Rencana 20/21 tetap menjadi catatan tahap dan implementasi terdahulu. Jika rinciannya
  bertentangan dengan keputusan ini, keputusan 2026-10-11 menjadi aturan bisnis terbaru
  untuk pekerjaan komponen gaji berikutnya.
- Status draft tidak boleh disajikan sebagai payroll produksi atau sebagai validasi hukum
  pajak/BPJS.

## Status implementasi

Keputusan domain sudah diterima. Implementasi 27A-27E dan UAT lintas-role untuk scope
development selesai; bukti dan batas synthetic-data dicatat di
[`HANDOFF-20261013-PAYROLL-COMP-27E-UAT.md`](../../development/Rencana/HANDOFF-20261013-PAYROLL-COMP-27E-UAT.md)
serta status task di spec 27. Ini tidak menyatakan payroll produksi, finalisasi, slip
produksi, atau validasi aturan pajak/BPJS final telah diterima.

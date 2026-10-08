# 24E — UAT Dinas dan Settlement Multi-role

Status: **DONE WITH SCOPE NOTE**

## Alur utama

1. Karyawan membuat perjalanan bertanda `UAT-24`, mengisi tanggal, tujuan, beberapa leg itinerary,
   transportasi, attachment, dan mengirim approval.
2. Admin membuka detail pada halaman terpisah, meninjau itinerary/dokumen, mengedit field yang
   diizinkan dengan alasan dan pembelaan, lalu memutuskan tahap Admin.
3. Bendahara meninjau halaman settlement terpisah, memeriksa expense summary, default expense,
   bukti, total, uang muka, payable/refundable, kemudian mengedit dengan alasan bila perlu.
4. Ketua meninjau comment history dan audit, menulis alasan/pembelaan, lalu approve atau return.
5. Karyawan memperbaiki data yang dikembalikan, mengirim ulang, dan memastikan histori versi lama
   tetap terbaca.
6. Uji default expense: transport Rp250.000, daily allowance Rp100.000, hotel sesuai role,
   pesawat ekonomi kantor, kereta eksekutif on the spot, dan laundry Rp25.000. Jika satuan atau
   nominal belum disahkan, buat input review sebelum mengaktifkan rate baru.

## Negative dan permission

- tanggal itinerary di luar periode dinas;
- nominal negatif atau bukti salah MIME/ukuran;
- edit tanpa reason;
- stale version atau concurrent edit;
- karyawan membuka halaman management atau attachment milik orang lain;
- approver mencoba menyetujui pengajuan yang dibuatnya sendiri.

## Acceptance

Detail dinas dan settlement tidak memakai modal besar untuk alur utama; status dan next action
jelas; edit reviewer masuk comment history dan audit before/after; attachment terkontrol; approval
berurutan; settlement final tidak diedit langsung; seluruh data dan histori bertahan setelah refresh.

Hasil: Trip `TRIP-20260917164443-628` berhasil dibuat melalui UI UAT Karyawan, lalu disetujui
Admin, Bendahara, dan Ketua dengan alasan/pembelaan. Trip demo `DEMO-TRIP-ONGOING` dipakai untuk
jalur settlement karena sudah selesai masa dinas: submit + attachment, refresh persistence,
komentar pemohon, koreksi expense Admin, keputusan Admin, komentar Admin, audit, dan total
Rp375.000 berhasil diverifikasi. Workflow settlement aktif saat ini menyelesaikan validasi di
Management Admin satu tahap; tidak tersedia langkah keputusan Bendahara/Ketua terpisah untuk
record tersebut, sehingga tidak dibuat bypass.

# 24D — UAT Izin dan Cuti: Karyawan, Admin, dan Ketua

Status: **DONE**

## Alur utama

1. Karyawan membuka Cuti & Izin dan memastikan label baru: izin sakit serta izin tanpa upah;
   tidak ada lagi label cuti sakit atau izin tidak hadir.
2. Karyawan mengajukan cuti tahunan, izin sakit, dan izin tanpa upah melalui interface.
3. Karyawan refresh dan memastikan saldo, tanggal, lampiran/catatan, status, dan histori tetap ada.
4. Admin membuka Management Cuti & Izin, mengatur batas tahunan melalui form kebijakan, lalu
   memeriksa pengajuan dan memvalidasi atau mengembalikan dengan alasan.
5. Ketua membuka inbox/management yang ditugaskan, melihat alasan dan pembelaan, lalu membuat
   keputusan tahapnya. Pastikan pembuat tidak dapat menyetujui pengajuan sendiri.
6. Uji bulk action dengan marker UAT dan pastikan setiap record tetap memiliki keputusan terpisah.

## Negative dan permission

- tanggal di luar periode;
- saldo cuti tidak cukup;
- izin tanpa upah tanpa justifikasi;
- izin sakit tanpa lampiran bila policy mewajibkan;
- batas tahunan invalid atau overlap;
- role tanpa permission hanya melihat atau ditolak sesuai katalog.

## Acceptance

Status valid menjadi justifikasi payroll dan status tidak valid memicu indikator pemotongan sesuai
policy; alasan, pembelaan, actor, waktu, dan audit terlihat; perubahan batas hanya memengaruhi
periode efektif baru; data lama tidak hilang setelah refresh.

Hasil: UAT Karyawan mengajukan izin sakit; Admin menyimpan batas tahunan dan memvalidasi; Ketua
menyelesaikan approval. Record tetap tampil setelah refresh dengan status `approved` dan payroll
`valid`.

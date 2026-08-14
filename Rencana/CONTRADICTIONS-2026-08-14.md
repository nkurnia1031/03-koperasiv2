# Kontradiksi dan keputusan yang perlu direview

Dokumen ini memisahkan pekerjaan yang belum dapat dinyatakan selesai dari implementasi yang sudah
aman dipakai. Agent berikutnya wajib membacanya sebelum mengubah area terkait.

## 1. Driver.js versus panduan screenshot

- Dokumen lama `17B`/`17C` mengatur tour Driver.js.
- Keputusan terbaru: Driver.js dinonaktifkan dan diganti panduan bergaya ScribeHow.
- Runtime Driver.js sudah tidak dimuat. Asset Driver.js lama masih disimpan sementara sampai `18F`
  selesai agar rollback file tetap mungkin; SVG anotasi guide sudah tidak dipakai.
- Setelah `18B` menghasilkan screenshot publik yang disanitasi, hapus asset lama melalui `18E`.

## 2. Panduan sudah dapat dibuka, tetapi screenshot belum selesai

- `HRD-Guide` dan `HRD-Guide-Detail` sudah menyediakan katalog, pencarian, langkah, hasil yang
  diharapkan, dan navigasi sebelumnya/berikutnya.
- Screenshot langkah pertama Absensi sudah tersedia dan defect gambar kosong sudah diperbaiki.
  Anotasi sekarang dibakar langsung ke dua PNG final (desktop/mobile) dengan Python/Pillow.
  Jangan mengembalikan SVG overlay, canvas runtime, atau anotasi yang diposisikan CSS.
- Langkah Absensi lainnya dan sebagian besar panduan lain masih placeholder karena capture dan
  sanitasi belum selesai. Jalankan `18B` menggunakan session `agent-browser` terpisah, lalu pasang
  hanya asset final dengan alt text. Jika webcam/GPS tidak dapat diberikan oleh browser, catat
  blocker dan jangan membuat bukti kamera palsu.

## 3. Demo fixture production versus keamanan migration

- Fixture demo dibutuhkan untuk melihat alur pada production, tetapi seed demo tidak boleh berjalan
  otomatis hanya karena migration schema dijalankan.
- Jika production tidak memiliki SSH, sediakan aksi web Admin yang terpisah dari Migrasi Pending,
  dengan konfirmasi dan log. Jangan melemahkan fail-closed backup migration.

## 4. Backup drill

`Rencana/OPERASIONAL/BACKUP-RESTORE-DRILL.md` memuat bukti drill disposable lulus, tetapi juga
menyimpan catatan lama bahwa backup baseline tertentu belum diuji. Status yang benar: bukti drill
terakhir lulus hanya untuk temporary database yang disebut pada bagian bukti; backup baseline lain
tetap berstatus belum diuji.

## 5. Modul bisnis belum production-ready

Absensi QR signed/expiry dan koreksi approval, payroll finalisasi/slip PDF, pinjaman/kasbon,
transfer bank, rekonsiliasi pajak, serta UAT perangkat nyata masih menjadi gap. Jangan menandai
dashboard demo sebagai siap produksi hanya karena halaman dapat dibuka.

## 6. Database development versus testing

Database development sudah menjalankan `20260814010000 HrGuidePermission` melalui `down/up`.
Database `testing_db` sengaja tidak disamakan karena instruksi operasional memilih local sebagai
database kerja. Akibatnya `PermissionManifestDatabaseTest` pada suite penuh masih gagal karena
database testing belum memiliki permission `hrd.guide.view`; ini adalah kondisi environment,
bukan alasan untuk menghapus permission atau melemahkan test. Jalankan migration pada database
testing hanya ketika pemilik environment menyetujui sinkronisasi tersebut.

# 19G — Surat Kuasa dan Dokumen Tata Kelola

`status: selesai-dengan-batasan-uat (2026-08-18)`

`depends_on: [19C-DATA-QUALITY-DAN-SCHEMA-GATE-KOPERASI]`

## Hasil akhir

Anggota dan pengelola memahami status dokumen, pihak yang terlibat, langkah berikutnya, dan
hasil cetak. Surat Kuasa memakai tanda tangan anggota yang sudah dinormalisasi tanpa meminta
tanda tangan manual ulang bila data valid.

## Graphify dan skill

```powershell
graphify query "SuratKuasaOnline tandaTangan Anggota Formulir cetak surat masuk keluar notulen saran governance documents" --budget 4000
graphify path "SuratKuasaOnlineController" "anggota.tandaTangan"
```

Muat skill redesign terpin. Baca maksimal 12 file dokumen yang benar-benar masuk scope.

## Ownership

`owned_paths`:

- `app/SuratKuasaOnlineController.php` dan modelnya;
- `views/Pages/SuratKuasaOnline/**`;
- view/controller tata kelola Koperasi yang dipilih audit 19A;
- helper dokumen di `app/Cooperative/Documents/**`;
- `development/tests/Cooperative/Documents/**`;
- migration metadata dokumen hanya bila accepted 19C.

`forbidden_paths`: mengubah isi legal tanpa persetujuan, menimpa file lama, mengklaim tanda
tangan digital tersertifikasi, dan membuka dokumen lintas actor.

## Kontrak dokumen

- Bedakan tanda tangan gambar, persetujuan sistem, dan tanda tangan digital tersertifikasi.
- Tanda tangan gambar dinormalisasi saat simpan dan render; hasil tidak terdistorsi/terpotong.
- Dokumen menampilkan identitas, tanggal, status, nomor referensi, actor, dan jejak perubahan.
- Cetak memakai stylesheet khusus; redesign aplikasi tidak mengubah ukuran/legal layout diam-diam.
- Detail/download memeriksa owner/permission dan mencegah path traversal/IDOR.
- Setelah submit, user mendapat ringkasan dan cara memperbaiki bila ditolak/dikembalikan.

## Acceptance criteria

- Surat Kuasa dapat dibuat dari data tanda tangan anggota dan dicetak konsisten.
- State tanpa tanda tangan, penerima tidak valid, duplikat, file hilang, dan permission denied jelas.
- Desktop/mobile form nyaman; halaman cetak A4 tidak terpotong.
- Dokumen lama tetap dapat dibuka dan hash/metadata baru tidak mengubah isi historis.

## Verifikasi dan handoff

Lint, test normalisasi/IDOR/cetak, screenshot print preview dan mobile dengan `agent-browser`,
recheck wording legal bersama owner bisnis, lalu `graphify update .`.

## Implementasi aktual 2026-08-18

- Pembuatan Surat Kuasa mengambil `tandaTangan` langsung dari profil anggota di server. Nilai
  tanda tangan dari browser tidak dipercaya sebagai sumber kebenaran.
- Pembuatan baru ditolak secara ramah bila surat anggota sudah tersimpan. Halaman anggota
  menjelaskan bahwa dokumen memakai tanda tangan profil, mewajibkan persetujuan, dan memberi
  status tersimpan beserta langkah cetak.
- Normalisasi tampilan `data-signature-normalize="twice"` dipertahankan pada pratinjau dan
  dokumen tersimpan. Tidak ada klaim bahwa tanda tangan gambar adalah tanda tangan digital
  tersertifikasi.
- Halaman Admin sekarang memakai judul yang konsisten, empty state, konfirmasi penghapusan yang
  lebih jelas, dan pesan error yang tidak membocorkan exception SQL.
- Tidak ada perubahan pada isi legal, audit historis, permission owner, atau data dokumen lama.

### Batasan UAT

UAT Admin dan pratinjau cetak sudah dilakukan. UAT sebagai anggota untuk membuat/membuka surat
belum dapat diselesaikan karena session anggota yang tersedia masih membuka Admin dan login anggota
tertahan anti-bot. Selesaikan UAT anggota dengan session yang benar sebelum production sign-off.

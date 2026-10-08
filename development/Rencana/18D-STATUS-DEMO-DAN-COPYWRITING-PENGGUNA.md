# 18D - Status Demo dan Copywriting Pengguna

Status: **partial; copy publik modal demo sudah disederhanakan, presenter/halaman panduan belum selesai**.

## Hasil akhir dan acceptance criteria

Status demo menjawab tiga hal: apa yang dapat dicoba, apa yang masih disempurnakan, dan apa yang
belum boleh dipakai untuk keputusan resmi. Pengguna non-teknis memahami tindakan berikutnya tanpa
harus mengetahui cara kerja sistem.

Acceptance criteria:

- Label publik hanya `Siap dicoba`, `Sedang disempurnakan`, atau `Belum siap untuk penggunaan resmi`.
- Setiap item memiliki `Yang sudah dapat dicoba`, `Yang masih disiapkan`, dan `Saran berikutnya`.
- Detail seperti QR signed/expiry, retention, rekonsiliasi, atau fixture tidak tampil ke anggota
  atau karyawan biasa.
- Admin/management tetap dapat melihat checklist internal pada tempat yang sesuai permission.
- Semua link menuju panduan atau halaman tindakan yang benar.
- Setiap status `Sedang disempurnakan` atau `Belum siap` memiliki panduan yang menjelaskan apa
  yang masih dapat dicoba, tanda proses tidak berhasil, dan tindakan aman berikutnya.
- Copy tidak hanya menyebutkan kekurangan fitur, tetapi memberi pengguna langkah praktis atau
  arahan untuk berhenti dan meminta bantuan.

## Prerequisite dan Graphify

`depends_on: [17D, 18C, PDF-CROSSCHECK-2026-08-11.md]`.

Jalankan:

```text
graphify query "DemoReadinessCatalog dashboard modal status user copy route guide" --budget 2800
```

## Owned paths

Memiliki `app/DemoReadinessCatalog.php` hanya untuk pemisahan data publik/internal, copy status,
komponen status demo, dan test readiness. Dashboard business logic, migration, layout, dan Driver.js
tidak boleh diubah.

## Kontrak data publik

Katalog boleh menyimpan detail internal, tetapi presenter memilih copy berdasarkan audience.
Data publik minimal:

```text
module, public_status, try_now, still_improving, next_step, guide_id, route, updated_at
```

Tidak boleh mengirim SQL, nama tabel, stack trace, path server, secret, password, atau detail
audit ke browser pengguna.

`guide_id` harus menunjuk panduan yang memiliki detail `failure_signal`, `recovery_action`, dan
`stop_condition`. Jangan menampilkan daftar gap internal tanpa petunjuk yang dapat dipahami
pengguna.

## Contoh gaya bahasa

Kurang tepat: `QR signed/expiry dan retention foto belum selesai.`

Lebih tepat: `Absensi dapat dicoba. Beberapa kondisi khusus pada perangkat dan pemeriksaan data
masih sedang disempurnakan.`

Kurang tepat: `Finalisasi payroll dan rekonsiliasi PPh21 belum menjadi gate.`

Lebih tepat: `Contoh perhitungan gaji tersedia. Perhitungan resmi dan pembayaran belum digunakan.`

## Langkah implementasi

1. Pisahkan data internal dari presenter publik.
2. Tulis ulang seluruh gap berdasarkan tindakan pengguna.
3. Tambahkan link `Baca panduan` dan `Coba sekarang` bila tersedia.
4. Pastikan modal/list dapat discroll dan tidak memuat istilah teknis.
5. Pastikan status yang belum siap memiliki arahan pemulihan atau jalur bantuan.
6. Uji audience Admin, management, anggota, dan karyawan.

## Kegagalan dan keamanan

Jika status tidak jelas, gunakan `Sedang disempurnakan` dan jangan menyatakan siap. Jika panduan
belum tersedia, tombol diarahkan ke halaman fitur atau dinonaktifkan dengan pesan sederhana.

## Verifikasi dan handoff

Test catalog, presenter audience, link, encoding, keyboard/mobile, dan browser scope
`kjppt-guide-18d-status-demo`. Pastikan isi demo bukan janji production.

```markdown
## Handoff 18D
- Copy publik/internal:
- Audience yang diuji:
- Link panduan:
- Test + hasil:
- Gap tersisa:
- Rekomendasi 18E:
```

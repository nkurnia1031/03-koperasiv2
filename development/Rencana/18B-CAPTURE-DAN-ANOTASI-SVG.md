# 18B - Capture Screenshot dan Anotasi Baked dengan Python/Pillow

> Prosedur operasional normatif berada di [18B-STANDAR-OPERASIONAL-CAPTURE.md](18B-STANDAR-OPERASIONAL-CAPTURE.md).
> Agent wajib mengikuti dokumen tersebut untuk urutan capture, koordinat, anotasi, inspeksi, dan handoff.

Status: **partial; seluruh 8 langkah Absensi sudah memiliki gambar final desktop dan mobile**.

Catatan eksekusi 15 Agustus 2026: AGY menjalankan audit dan smoke test scope ini, tetapi tidak
menerbitkan asset guide baru. Bukti yang diverifikasi hanya 16 PNG Absensi (8 langkah x desktop/
mobile), manifest, dan render panduan Absensi. Status 18B tetap **partial**; jangan meneruskan
status ini sebagai capture seluruh katalog 18A sebelum guide lain memiliki source, anotasi,
manifest, dan verifikasi visual masing-masing.

Audit koreksi `2026-08-14.4`: koordinat setiap langkah kini dihitung terhadap source capture
masing-masing. Source kamera siap, source tombol aksi, dan source riwayat tidak boleh memakai
koordinat silang. Setelah membuat asset baru, wajib inspeksi PNG final dan render halaman pada
desktop/mobile; keberadaan file saja tidak cukup untuk menyatakan anotasi benar.

## Hasil akhir dan acceptance criteria

Buat screenshot deterministik dari alur demo, sanitasi data, lalu bakar panah/kotak/label langsung
ke file gambar menggunakan Python dan Pillow. Browser hanya memilih file desktop atau mobile;
browser tidak menggambar anotasi dan tidak memposisikan overlay berdasarkan ukuran layar pengguna.

Acceptance criteria:

- Screenshot diambil dari session `agent-browser` scope `kjppt-guide-18b-screenshot`.
- Minimal tersedia varian `desktop` 1440x900 dan `mobile` 390x844; tambahkan 360x800 bila layout
  berbeda secara bermakna.
- Data demo disanitasi; tidak ada password, token, PII, atau data produksi.
- Anotasi sudah menyatu pada file PNG final dan tetap tepat sasaran ketika gambar diperkecil.
- Halaman memakai `<picture>` dengan `mobile` pada `max-width: 767px` dan `desktop` sebagai fallback.
- Setiap file terbit memiliki alt text HTML, dimensi, checksum, dan manifest.
- Tidak ada SVG anotasi runtime, JavaScript canvas, CSS overlay, atau koordinat yang dihitung browser.

## Prerequisite dan Graphify

`depends_on: [18A, agent-browser session demo]`.

Jalankan:

```text
graphify query "guide screenshot target route view responsive annotation asset" --budget 2800
```

Gunakan `development/scripts/browser/Use-AdminSession.ps1` dan session demo yang sesuai. Jangan login ulang jika
session Admin masih valid. Untuk capture kamera/GPS nyata, catat jika browser tidak dapat memberi
izin. Untuk kebutuhan visual guide saja, step `05-ambil-foto` boleh memakai stream canvas sintetis
di session browser terisolasi agar state "Kamera siap" dapat terlihat. Stream ini bukan foto orang,
bukan bukti absensi, dan tidak boleh dipakai untuk pengujian bisnis.

## Handoff aktual

Script anotasi berada di `development/scripts/guides/annotate_screenshots.py` dan memakai Pillow. Asset publik
Absensi:

```text
assets/guides/hrd-attendance/01-izin-kamera-lokasi.mobile.png
assets/guides/hrd-attendance/01-izin-kamera-lokasi.desktop.png
assets/guides/hrd-attendance/02-izin-kamera.mobile.png
assets/guides/hrd-attendance/02-izin-kamera.desktop.png
assets/guides/hrd-attendance/03-izin-lokasi.mobile.png
assets/guides/hrd-attendance/03-izin-lokasi.desktop.png
assets/guides/hrd-attendance/01-buka-absensi.mobile.png
assets/guides/hrd-attendance/01-buka-absensi.desktop.png
assets/guides/hrd-attendance/05-ambil-foto.mobile.png
assets/guides/hrd-attendance/05-ambil-foto.desktop.png
assets/guides/hrd-attendance/06-pilih-jenis-absensi.mobile.png
assets/guides/hrd-attendance/06-pilih-jenis-absensi.desktop.png
assets/guides/hrd-attendance/07-tunggu-konfirmasi.mobile.png
assets/guides/hrd-attendance/07-tunggu-konfirmasi.desktop.png
assets/guides/hrd-attendance/08-riwayat-absensi.mobile.png
assets/guides/hrd-attendance/08-riwayat-absensi.desktop.png
assets/guides/hrd-attendance/manifest.json
```

Semua file PNG sudah berisi screenshot/ilustrasi dan anotasi. File `02` dan `03` adalah ilustrasi
dialog izin browser yang dibuat langsung dengan Pillow dan diberi label "Contoh dialog browser";
gambar itu bukan capture UI Chrome asli. Asset SVG lama tidak lagi dipakai dan tidak boleh
dikembalikan sebagai overlay. Step `05` menampilkan preview kamera sintetis yang diberi konteks
sebagai ilustrasi dokumentasi; langkah lain memakai tangkapan area halaman demo. Renderer tidak
menampilkan placeholder kosong untuk langkah yang belum memiliki gambar.

## Owned paths

Memiliki `assets/guides/<guide_id>/`, `development/scripts/guides/`, manifest screenshot, dan test asset.
Artefak mentah yang mengandung data sementara disimpan di `development/test-results/` atau di luar web root,
dan tidak di-upload ke production.

Dilarang mengubah endpoint, controller bisnis, layout, Driver.js, atau aturan kamera/GPS.

## Kontrak asset dan anotasi

Struktur publik:

```text
assets/guides/<guide_id>/<step>.mobile.png
assets/guides/<guide_id>/<step>.desktop.png
assets/guides/<guide_id>/manifest.json
```

Manifest minimal mencatat `guide_id`, `step`, `method: pillow-baked`, `source_viewport`,
`width`, `height`, `target_label`, `annotation_version`, dan `sha256`. Jangan mencatat URL
bertanda token atau data pengguna.

Implementasi katalog menggunakan:

```php
[
    'mobile' => 'assets/guides/example/step.mobile.png',
    'desktop' => 'assets/guides/example/step.desktop.png',
]
```

View menggunakan `<picture>`; jangan menambahkan elemen anotasi kedua.

## Langkah implementasi

1. Buka route memakai session scope yang tepat.
2. Pastikan state demo stabil dan tanggal/data dapat dipahami.
3. Capture screenshot mentah desktop dan mobile sebagai artefak audit.
4. Hapus atau samarkan nama, nomor, foto, rekening, dan data sensitif.
5. Definisikan target dan posisi label dalam koordinat ternormalisasi di script Python, bukan CSS.
6. Jalankan `python development/scripts/guides/annotate_screenshots.py` untuk menghasilkan PNG final. Untuk
   alur Absensi lengkap, gunakan `--extended-output-dir` bersama source area kamera, tombol aksi,
   dan riwayat; gunakan `--permission-output-dir` untuk ilustrasi dialog izin.
7. Periksa hasil dengan `view_image` dan `agent-browser` pada desktop/mobile. Pastikan jumlah
   langkah pada katalog sama dengan jumlah pasangan gambar pada manifest.
8. Buat/update manifest dan checksum; pasang path kedua varian di katalog.

## Kegagalan dan keamanan

Jika Pillow tidak tersedia, install dependency development dari `development/scripts/guides/requirements.txt`.
Dependency ini tidak boleh ditambahkan ke runtime production. Jika capture gagal karena kamera/GPS
atau session kedaluwarsa, catat blocker. Jangan memakai screenshot buatan untuk menutup gap.
Jika data tidak dapat disanitasi dengan yakin, buang asset tersebut.

## Verifikasi dan handoff

Jalankan validasi ukuran dan checksum PNG, scan katalog untuk pasangan desktop/mobile, lalu uji
render pada desktop/mobile dengan `agent-browser`. Simpan screenshot evidence di luar repository.

```markdown
## Handoff 18B
- Asset terbit:
- Source screenshot dan viewport:
- Script dan versi Pillow:
- Manifest/checksum:
- Session browser scope:
- Sanitasi yang dilakukan:
- Test visual dan hasil:
- Risiko 18C:
```

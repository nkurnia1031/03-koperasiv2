# Standar Operasional Capture dan Anotasi Screenshot Panduan

Status: **standar wajib** untuk seluruh screenshot panduan pengguna.

Dokumen ini adalah sumber prosedur utama untuk tahap 18B. Rencana lain boleh menambahkan
konteks alur, tetapi tidak boleh mengganti urutan capture, aturan anotasi, atau verifikasi di sini.

## Tujuan dan batasan

Hasil akhir adalah screenshot PNG yang sudah dianotasi langsung dengan Python/Pillow. Browser hanya
memilih varian gambar desktop atau mobile. Browser tidak menggambar overlay, menghitung posisi panah,
atau menyimpan koordinat anotasi.

Screenshot panduan bukan bukti transaksi. Gunakan data demo/sintetis yang sudah disanitasi. Jangan
memasukkan password, token, nomor rekening, KTP, NPWP, foto orang, atau data production.

## Kontrak wajib

- Satu langkah panduan memiliki satu tindakan utama dan satu target visual.
- Varian wajib: desktop `1440x900` dan mobile `390x844`.
- Tambahkan `360x800` hanya jika layout berubah secara bermakna.
- Source dengan posisi scroll berbeda adalah source yang berbeda.
- Koordinat anotasi harus dihitung terhadap source yang sama; koordinat tidak boleh dipinjam dari
  screenshot lain.
- Target anotasi memakai koordinat ternormalisasi, bukan ukuran CSS runtime.
- File publik memakai pola `<step>.desktop.png` dan `<step>.mobile.png`.
- Setiap pasangan file dicatat dalam `manifest.json` dengan ukuran, target label, versi anotasi, dan
  SHA-256.
- Setelah anotasi, PNG final wajib diperiksa secara visual dan dirender ulang pada halaman panduan.

## Prasyarat dan Graphify

Sebelum membaca source atau capture:

```text
graphify query "guide screenshot target route view responsive annotation asset" --budget 2800
```

Gunakan session `agent-browser` yang khusus untuk scope panduan. Muat state Admin yang tersimpan;
jangan login ulang selama state masih valid:

```powershell
agent-browser --session kjppt-guide-18b-screenshot state load development/tests/browser/.auth/admin.json
```

Jika state tidak ada atau kedaluwarsa, bootstrap melalui `development/AkunDemo.md` dan simpan state menggunakan
workflow browser repository. Credential tidak boleh masuk ke source, screenshot, log, atau handoff.

## Prosedur baku

### 1. Tentukan target

Tuliskan untuk setiap langkah: judul tindakan, route, target element, hasil yang diharapkan, dan
state yang harus terlihat. Jangan membuat satu screenshot menunjuk dua tindakan yang tidak berkaitan.

### 2. Capture source

Buka route, tunggu halaman selesai, atur viewport, dan simpan screenshot mentah. Contoh:

```powershell
agent-browser --session kjppt-guide-18b-screenshot set viewport 1440 900
agent-browser --session kjppt-guide-18b-screenshot open `
  "http://localhost/2024/panel.koperasi-ppt.com/HRD-Absensi"
agent-browser --session kjppt-guide-18b-screenshot wait --load networkidle
agent-browser --session kjppt-guide-18b-screenshot screenshot `
  development/test-results/attendance-raw-desktop-actions.png
```

Ulangi pada `390x844`. Jika kamera, tombol aksi, dan riwayat membutuhkan posisi scroll berbeda,
simpan masing-masing sebagai source terpisah, misalnya `camera-ready`, `actions`, dan `history`.

### 3. Ukur target pada source yang sama

Gunakan DOM hanya untuk memperoleh ukuran target, bukan untuk membuat anotasi runtime:

```powershell
agent-browser --session kjppt-guide-18b-screenshot eval `
  "JSON.stringify((()=>{const r=document.querySelector('#checkInButton').getBoundingClientRect();return {x:r.x,y:r.y,width:r.width,height:r.height}})())"
```

Konversikan hasil ke koordinat ternormalisasi:

```text
x = target_left / source_width
y = target_top / source_height
w = target_width / source_width
h = target_height / source_height
```

Simpan definisi mobile dan desktop secara terpisah di script anotasi. Bila scroll source berubah,
ukur ulang target; jangan hanya menyalin angka lama.

### 4. Bakar anotasi ke PNG

Gunakan [annotate_screenshots.py](../development/scripts/guides/annotate_screenshots.py). Untuk alur lengkap
Absensi, command standarnya:

```powershell
python development\scripts\guides\annotate_screenshots.py `
  --source-mobile development\test-results\hrd-attendance-raw-mobile.png `
  --source-desktop development\test-results\hrd-attendance-raw-desktop.png `
  --camera-source-mobile development\test-results\attendance-camera-ready-mobile.png `
  --camera-source-desktop development\test-results\attendance-camera-ready-desktop.png `
  --actions-source-mobile development\test-results\attendance-raw-mobile-actions.png `
  --actions-source-desktop development\test-results\attendance-raw-desktop-actions.png `
  --history-source-mobile development\test-results\attendance-raw-mobile-history.png `
  --history-source-desktop development\test-results\attendance-raw-desktop-history.png `
  --output-dir development\test-results\guide-generated-temp `
  --extended-output-dir assets\guides\hrd-attendance `
  --permission-output-dir assets\guides\hrd-attendance `
  --prefix 01-izin-kamera-lokasi
```

Untuk guide lain, gunakan source dan `guide_id` masing-masing. Jangan menimpa asset publik sebelum
source mentah tersedia dan target sudah diaudit.

### 5. Inspeksi dan koreksi

Periksa PNG final dengan `view_image`, lalu buka halaman panduan memakai `agent-browser` pada kedua
viewport. Validasi bahwa kotak, label, dan panah menunjuk target yang benar, tidak menutupi teks,
tidak terpotong, dan tidak berubah saat gambar diperkecil.

Urutan koreksi wajib:

```text
capture source -> anotasi -> view_image -> render halaman -> koreksi koordinat -> ulangi
```

Keberadaan file atau `naturalWidth > 0` saja tidak cukup untuk menyatakan anotasi lulus.

### 6. Manifest dan katalog

Tambahkan pasangan path desktop/mobile ke katalog panduan dan perbarui manifest. Manifest minimal
mencatat `guide_id`, `method: pillow-baked`, viewport source, ukuran output, target label,
`annotation_version`, dan `sha256`.

View wajib menggunakan `<picture>`. Jangan menambahkan SVG, canvas, CSS overlay, atau anotasi kedua.

### 7. Verifikasi akhir

```powershell
python -m py_compile development\scripts\guides\annotate_screenshots.py
php -l app\HRD\Modules\Guide\GuideCatalog.php
vendor\bin\phpunit development\tests\HRD\Guide --testdox

$env:E2E_BASE_URL='http://localhost/2024/panel.koperasi-ppt.com'
npm --prefix development exec -- playwright test development/tests/browser/guide.spec.js `
  --project=desktop-chrome --project=mobile-chrome --reporter=line

Get-ChildItem assets\guides\<guide-id>\*.png | Get-FileHash -Algorithm SHA256
graphify update .
```

Acceptance minimum:

- seluruh pasangan gambar dapat dimuat;
- ukuran dan checksum sesuai manifest;
- halaman HTML tetap HTML dan tidak menampilkan envelope JSON;
- tidak ada overflow pada desktop/mobile;
- alt text dan fallback teks tersedia;
- tidak ada data sensitif atau error console yang relevan.

## Dialog izin, kamera, dan lokasi

Dialog izin asli Chrome berada di luar DOM sehingga screenshot halaman tidak selalu dapat menangkapnya.
Untuk dokumentasi, gunakan ilustrasi Pillow yang diberi label `Contoh dialog browser`. Ilustrasi tidak
boleh disebut sebagai capture Chrome asli.

Preview kamera sintetis boleh digunakan hanya untuk memperlihatkan state UI `Kamera siap`. Preview
tersebut bukan foto orang, bukan bukti absensi, dan tidak boleh dipakai untuk pengujian bisnis.

## Kegagalan yang wajib dicatat

- session browser kedaluwarsa;
- kamera/GPS tidak mendapat izin;
- target tidak tersedia;
- source memiliki posisi scroll yang salah;
- anotasi menutupi teks atau menunjuk target lain;
- Pillow tidak tersedia;
- data tidak dapat disanitasi;
- asset gagal dimuat atau checksum berubah.

Jika target tidak dapat dibuktikan, tandai langkah sebagai pending. Jangan menutup gap dengan
screenshot buatan yang seolah-olah merupakan kondisi production.

## Format handoff

```markdown
## Handoff Capture Screenshot
- Scope/guide_id:
- Route dan state demo:
- Source desktop/mobile dan viewport:
- Source khusus camera/actions/history:
- Asset terbit:
- Target dan koordinat yang digunakan:
- Script/Pillow version:
- Manifest/checksum:
- Session agent-browser:
- Hasil inspeksi PNG dan render halaman:
- Sanitasi dan batasan ilustrasi:
- Defect tersisa:
- Rekomendasi tahap berikutnya:
```

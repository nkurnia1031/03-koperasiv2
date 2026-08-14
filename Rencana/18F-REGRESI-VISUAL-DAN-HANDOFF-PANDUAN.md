# 18F - Regresi Visual dan Handoff Panduan

Status: **belum selesai; menunggu asset screenshot 18B dan regresi penuh browser**.

## Hasil akhir dan acceptance criteria

Buktikan bahwa panduan, screenshot teranotasi, status demo, dan aplikasi utama dapat dipakai
bersama tanpa merusak fungsi lama.

Acceptance criteria:

- Semua halaman panduan dapat dibuka sesuai role dan route.
- Screenshot PNG baked desktop/mobile tidak pecah pada 1440x900, 1024x768, 390x844, dan 360x800.
- Tidak ada horizontal overflow, anotasi terpotong, atau target visual yang salah.
- Keyboard focus, alt text, kontras, reduced motion, dan error state lulus.
- Koperasi dan HRIS tetap mempertahankan HTML/API, sidebar, form, kamera, GPS, dan permission.
- Tidak ada istilah teknis pada status demo untuk audience publik.
- Setiap alur memiliki minimal satu skenario normal dan skenario hasil tidak sesuai yang menjelaskan
  tindakan pemulihan pengguna.
- Panduan tidak menyuruh pengguna mengulang tindakan tanpa batas atau mengubah pengaturan yang
  tidak dipahami.

## Prerequisite dan Graphify

`depends_on: [18A, 18B, 18C, 18D, 18E]`.

Jalankan:

```text
graphify query "guide pages desktop mobile PNG status demo route regression sidebar" --budget 3500
```

## Owned paths

Memiliki test visual/regresi, dokumen handoff, dan artefak evidence di luar repository.
Perubahan perbaikan dikembalikan ke tahap pemiliknya; agent 18F tidak melakukan refactor besar.

## Kontrak browser

Gunakan `agent-browser` dengan session terpisah per scope. Reuse `tests/browser/.auth/admin.json`
atau bootstrap akun demo melalui `AkunDemo.md`; jangan menyimpan credential di evidence. Screenshot
final yang dibagikan pada halaman harus berasal dari asset 18B yang sudah disanitasi.

## Langkah implementasi

1. Jalankan test PHP/Blade/asset, validasi pasangan PNG, dan verifikasi checksum manifest.
2. Buka panduan dari menu dan contextual link setiap role.
3. Periksa alur normal per panduan dari prasyarat sampai hasil akhir.
4. Periksa setiap `failure_signal`: pastikan panduan memberi recovery action, retry rule, dan stop
   condition yang benar-benar dapat dipahami pengguna.
5. Periksa minimal satu kondisi gagal perangkat/input dan satu kondisi layanan untuk alur yang
   memilikinya.
6. Periksa status demo dengan Admin, management, anggota, dan karyawan.
7. Catat defect visual atau instruksi yang membingungkan; perbaiki hanya pada owner tahap terkait.
8. Jalankan `graphify update .` dan susun handoff ke 17E/17F.

## Kegagalan dan keamanan

Jika evidence memuat data sensitif, hapus artefak dan capture ulang. Jika fungsi bisnis rusak,
status handoff `NO-GO`; jangan menutupi defect dengan screenshot atau copy.

## Verifikasi dan handoff

```markdown
## Handoff 18F
- Browser sessions/scopes:
- Viewport yang diuji:
- Panduan dan asset yang diverifikasi:
- Test + hasil:
- Defect diperbaiki dan owner:
- Defect tersisa:
- Alur normal dan kondisi gagal yang diuji:
- Recovery action dan stop condition yang diverifikasi:
- Status: GO / NO-GO untuk 17E:
```

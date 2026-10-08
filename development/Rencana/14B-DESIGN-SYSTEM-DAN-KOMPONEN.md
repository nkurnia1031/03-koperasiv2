# Design System dan Komponen Dasar

`depends_on: [14A-AUDIT-UI-DAN-BASELINE]`

`status: selesai (9 Agustus 2026)`

## Hasil akhir

Tersedia lapisan CSS/JS kecil yang menjadi sumber tunggal token visual dan state komponen,
tanpa mengubah semua halaman sekaligus.

## Graphify dan konteks

```powershell
graphify query "head.blade.php shared CSS Bootstrap forms cards tables alerts loading empty states" --budget 3500
graphify path "head.blade.php" "html.blade.php"
```

Baca handoff `14A`, layout head/html, aset CSS/JS utama, dan maksimal tiga view perwakilan.
Muat skill `redesign-existing-projects` setelah Graphify.

## Ownership

`owned_paths`: stylesheet/script UI KJPPT baru di `assets/mine/`, partial UI bersama yang
benar-benar dipakai minimal tiga tempat, satu halaman preview internal bila diperlukan, dan
test render design system.

`forbidden_paths`: layout/sidebar pusat, seluruh halaman domain, controller, route, migration,
data/upload, dan vendor assets minified.

## Implementasi

- Definisikan custom properties untuk warna, tipografi, spacing, radius, shadow, z-index,
  focus ring, dan motion sesuai kontrak `14`.
- Sediakan kelas additive untuk page header, action bar, panel, metric, form feedback, status,
  skeleton, empty/error state, tabel responsif, dan tombol loading.
- Gunakan Plus Jakarta Sans dengan fallback sistem; jangan memblokir render saat CDN gagal.
- Jangan menimpa selector Bootstrap secara luas. Scope dengan prefix `kj-` atau workspace.
- Tambahkan reduced-motion dan utility tabular number.

## Verifikasi

Uji isolasi selector, kontras, focus keyboard, reduced motion, desktop/mobile preview, dan
pastikan halaman lama tidak berubah sebelum stylesheet baru dihubungkan oleh tahap `14C`.

## Hasil implementasi aktual

- Token dan komponen additive tersedia di `assets/mine/kjppt-design-system.css`.
- Helper eksplisit untuk loading dan error form tersedia di `assets/mine/kjppt-ui.js` tanpa
  listener global, request jaringan, atau business logic.
- Preview internal dan contract test berada di `development/tests/HRD/DesignSystem/`; aset belum
  dihubungkan ke layout produksi.
- Detail verifikasi dan batas integrasi dicatat di `REDESIGN/HANDOFF-14B.md`.

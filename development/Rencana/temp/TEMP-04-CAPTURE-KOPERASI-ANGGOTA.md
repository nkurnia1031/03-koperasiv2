# TEMP-04 - Capture Guide Koperasi Anggota

Status: **planned**

## Tujuan dan hasil wajib

Capture guide anggota untuk Beranda/Profil, Simpanan, Tabungan Umroh, Simulasi/Paket, dan Surat
Kuasa Online bila route serta data demo tersedia.

Setiap guide yang dikerjakan wajib menghasilkan pasangan PNG desktop/mobile yang telah disanitasi,
manifest checksum, target visual, dan langkah pemulihan untuk kondisi gagal.

## Depends on

`depends_on: [TEMP-01]`

## Graphify dan browser

```text
graphify query "cooperative member home profile savings umrah simulation surat kuasa guide route" --budget 2800
```

Session: `kjppt-temp-18b-koperasi-anggota` melalui `agent-browser` dengan akun demo anggota.

## Owned paths

- `assets/guides/<guide_id-member>/`
- `development/Rencana/temp/handoff/TEMP-04.md`
- `development/test-results/temp/18b-koperasi-anggota/`

Dilarang menyentuh HRIS source, GuideCatalog, endpoint bisnis, database production, asset guide
lain, atau data anggota nyata.

## Acceptance dan verifikasi

- Capture browser dan Pillow benar-benar dijalankan untuk route yang tersedia.
- Detail paket, harga, saldo, atau tanda tangan yang ditampilkan harus synthetic/sanitized.
- Guide menjelaskan apa yang dilakukan jika simulasi, brosur, GPS, atau tanda tangan tidak tersedia.
- Route yang tidak bisa dibuka menjadi BLOCKED, bukan screenshot buatan.


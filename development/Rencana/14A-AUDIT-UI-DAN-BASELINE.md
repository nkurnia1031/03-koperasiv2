# Audit UI dan Baseline Redesign

> Status: **selesai pada 9 Agustus 2026**. Audit bersifat statis; UI produksi tidak diubah.

`depends_on: [90-INTEGRASI-DAN-REGRESI]`

## Hasil akhir

Tersedia skill terpin, inventaris masalah UI, matriks prioritas halaman, kontrak visual, dan
handoff yang cukup untuk agent `14B` tanpa membaca seluruh proyek.

## Graphify dan skill

```powershell
graphify query "shared UI BladeOne Bootstrap layout sidebar HRD koperasi forms tables responsive states" --budget 5000
```

Setelah Graphify, muat `redesign-existing-projects`. Verifikasi commit dan hash melalui
`REDESIGN/UPSTREAM-LOCK.md`. Jika gagal, berhenti sebelum mengubah file aplikasi.

## Ownership

`owned_paths`: `development/Rencana/14*.md`, `development/Rencana/REDESIGN/**`, `AGENTS.md`, bagian redesign pada
`00`, `01`, `90`, `99`, dan `development/Cara_Mulai.md`.

`forbidden_paths`: seluruh `views/**`, `assets/**`, source PHP, migration, database, upload,
cache Blade, dan `.env`.

## Langkah

1. Petakan stack, layout, sidebar, halaman HRIS dan alur koperasi prioritas.
2. Hitung pola inline CSS, kartu, tabel, form, encoding, dan state yang tidak konsisten.
3. Catat baseline per role dan viewport tanpa mengubah autentikasi atau data.
4. Susun matriks risiko dan ownership untuk `14B-14H`.
5. Perbarui urutan rencana sehingga `99` bergantung pada `14H`.

## Acceptance criteria

- Skill dipasang pada commit dan hash yang dikunci.
- Audit menyebut temuan terukur, bukan sekadar preferensi visual.
- Tidak ada view, CSS, JS, route, database, atau data yang berubah.
- Tahap berikut mempunyai owned paths yang tidak tumpang tindih.
- Keterbatasan screenshot/browser dicatat apa adanya.

## Implementasi aktual

- Skill terpasang di skill home Codex dengan SHA-256 yang sesuai.
- Audit dan matriks tersedia di `development/Rencana/REDESIGN/`.
- Browser automation tidak tersedia pada sesi audit. Baseline visual menggunakan screenshot
  pengguna dan inspeksi Blade; screenshot viewport baru menjadi prerequisite `14B`.
- Tahap aman berikutnya adalah `14B-DESIGN-SYSTEM-DAN-KOMPONEN.md`.


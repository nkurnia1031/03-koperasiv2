# Work Order TEMP-02B-OVERTIME-CORRECTIVE-20260815

Ini adalah corrective pass terakhir untuk `TEMP-02B-OVERTIME-20260815`. Jangan membuka browser, jangan membaca source tambahan, dan jangan mengulang capture. Selesaikan output dari raw screenshot yang sudah ada.

Baca hanya `AGENTS.md`, `development/Rencana/temp/TEMP-02B-OVERTIME-20260815.md`, dan daftar raw files di `development/test-results/temp/18b-hris-ess/overtime/`. Supervisor sudah melakukan inspeksi visual: empat pasangan raw screenshot tersedia dan menampilkan data demo sintetis.

Executor: direct Codex/Pillow. AGY tidak digunakan karena anotasi dari raw screenshot lebih efektif
dikerjakan langsung. Mode: serial.

Owned paths tetap:
- `assets/guides/hrd-overtime/`
- `development/test-results/temp/18b-hris-ess/overtime/`
- `development/Rencana/temp/state/TEMP-02B-OVERTIME-20260815.json`
- `development/Rencana/temp/handoff/TEMP-02B-OVERTIME-20260815.md`

Dilarang menyentuh source aplikasi, GuideCatalog, database, `.env`, asset lain, dan session browser.

Wajib:
1. Gunakan Pillow melalui inline Python atau script task-local yang dibuat di raw folder; jangan memakai tool `write_to_file` untuk menulis ke path repository karena AGY artifact restriction. Jangan mengubah `development/scripts/guides/annotate_screenshots.py`.
2. Untuk setiap raw pair, buat PNG final dengan nama tanpa `.raw`: `01-perintah-dan-ajukan-lembur`, `02-pilih-perintah-dan-jadwal`, `03-lengkapi-uraian-dan-alasan`, `04-kirim-dan-pantau-status`, masing-masing suffix `.desktop.png` dan `.mobile.png`.
3. Anotasi baked harus menunjuk elemen nyata: tombol Ajukan Lembur, tabel/perintah aktif, field order/tanggal/jam, field proyek/alasan/catatan, serta tombol kirim/riwayat. Label Bahasa Indonesia singkat; jangan menutup target. Bila koordinat tidak terbukti, jangan mengarang dan tandai target partial di manifest.
4. Pastikan ukuran final desktop 1440x900 dan mobile 390x844, hitung SHA-256, dan buat `assets/guides/hrd-overtime/manifest.json` dengan `guide_id`, `method`, `source_viewports`, `steps`, `target_label`, `alt`, `source_raw`, dan checksum.
5. Jalankan `view_image` pada minimal satu desktop dan satu mobile final, lalu buat handoff maksimal 500 kata. Tidak perlu menjalankan full PHPUnit; laporkan lint/annotation check yang benar-benar dijalankan.

Jika output final berhasil, status `DONE`; jika hanya sebagian, `PARTIAL`. Jangan lanjut ke route lain.

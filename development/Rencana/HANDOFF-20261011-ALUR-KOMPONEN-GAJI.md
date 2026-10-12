# Handoff — Keputusan Alur Komponen Gaji

```text
task: PAYROLL-COMPONENT-FLOW-DECISIONS-20261011
status: DONE — dokumen keputusan selesai; implementasi belum dimulai
scope: keputusan domain dari katalog komponen sampai hasil rincian payroll/slip; tanpa perubahan aplikasi atau data
files_changed:
  - GLOSSARY.md
  - docs/adr/0001-payroll-component-period-basis-and-snapshots.md
  - development/Rencana/26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/HANDOFF-20261011-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/11-PAYROLL-DAN-SLIP-GAJI.md
  - development/Rencana/20-README-ORKESTRASI-KOMPONEN-GAJI.md
  - development/Rencana/21-README-ORKESTRASI-PENYESUAIAN-PAYROLL.md
diff_stat: 3 dokumen lama diperbarui (+18 baris); 4 Markdown baru berjumlah 340 baris; total 7 file dan 358 baris ditambahkan
tests: tidak dijalankan; perubahan hanya Markdown/domain docs dan tidak ada test aplikasi yang relevan. `git diff --check` lulus; peringatan LF/CRLF berasal dari worktree dirty.
graphify: query `protected salary component definitions base salary position allowance attendance allowance overtime rate effective compensation resolver paid minutes payroll snapshot` selesai pada graph 9.995 node; tidak ada update karena source tidak berubah
browser: tidak relevan untuk keputusan dokumentasi; tidak ada perubahan UI atau data
risiko: keputusan tarif baru berlaku seluruh periode berdampak retroaktif di dalam periode saat draft dihitung ulang; gross-up tetap hanya aturan draft; implementasi end-to-end dan UAT belum dilakukan
keputusan: lihat ADR-0001 dan 26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md; detail terbuka sebelum implementasi dicatat di bagian Gerbang sebelum implementasi
next: pecah keputusan menjadi task implementasi ber-ownership; tutup detail sumber kuantitas, nominal tetap, konfigurasi komponen wajib, pembulatan, dan anti-duplikasi sebelum menetapkan acceptance test
agy: not used — temporary direct-execution policy
```

## Ringkasan

Pemilik produk mengonfirmasi empat komponen wajib, formula Upah Tetap Awal dan
Tunjangan Jabatan, syarat hari hadir valid, lembur dari bulan sebelumnya, katalog
komponen dinamis, maker-checker, gross-up draft pasca-TER, disclosure kontribusi
perusahaan di luar THP, serta snapshot baru lewat hitung ulang eksplisit. Dokumen
keputusan mengatur precedence terhadap rincian yang bertentangan pada rencana 20/21.

Belum ada perubahan PHP, migration, UI, payroll draft, slip, atau database. Payroll
produksi, pajak/BPJS final, transfer bank, dan UAT lintas-role tidak dinyatakan selesai.

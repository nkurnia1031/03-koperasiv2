# Orkestrasi 17 - Hardening Production dan Status Demo

Status: **backup/migration tetap aktif; upload aplikasi dilakukan manual melalui FTP/File Manager**.

## Tujuan

Menyiapkan operasi database yang aman dengan backup penuh sebelum migration, rollback batch
terakhir, pemulihan backup terverifikasi, dan informasi gap demo yang mudah dipahami pengguna.

Urutan utama:

```text
17A -> 18A -> 18B -> 18C -> 18D -> 18E -> 18F -> 17F
```

`17B` dan `17C` adalah catatan historis dan tidak dijalankan lagi. `17D` tetap menjadi sumber
status internal, lalu copy publik dan panduan diteruskan oleh `18C` dan `18D`.

## Kontrak bersama

- Stack tetap PHP MVC kustom, BladeOne, Bootstrap 4, Phinx, MySQL, dan JavaScript yang tersedia.
- Graphify wajib dijalankan sebelum membaca source atau merencanakan perubahan.
- Browser/visual wajib memakai `agent-browser` dengan session scope terpisah.
- AGY bukan default dan hanya dipakai bila agent utama menilai delegasi lebih efektif/efisien.
  Jika dipilih, AGY hanya boleh paralel untuk review read-only atau worktree terisolasi; migration,
  backup, restore, deployment, dan gate production selalu serial. Lihat
  `development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`.
- Controller menangani HTTP; service/catalog menangani aturan; view hanya menyajikan state.
- Clean Code, KISS, YAGNI, DRY secukupnya, SOLID pragmatis, low coupling/high cohesion, dan
  separation of concerns berlaku.
- Screenshot panduan memakai data demo/synthetic yang sudah disanitasi.
- Screenshot mentah tidak boleh langsung dimasukkan ke halaman. `18B` harus menghasilkan asset
  final dengan panah/kotak/highlight SVG statis dan `viewBox` yang sama.
- Panduan tidak mengubah endpoint, permission, formula, workflow, kamera, GPS, atau validasi.

## Dependency dan ownership

| Tahap | Fokus | Depends on |
|---|---|---|
| 17A | backup penuh, migration, rollback, restore | runner Phinx |
| 17B | Driver.js historis | tidak dijalankan |
| 17C | tour Driver.js historis | tidak dijalankan |
| 17D | katalog readiness internal | rencana 07-13, 99 |
| 18A | audit alur dan copy | 17D, PDF crosscheck |
| 18B | capture, sanitasi, anotasi SVG | 18A, agent-browser |
| 18C | halaman panduan bergaya ScribeHow | 18A, 18B |
| 18D | bahasa status demo dan link | 18C, 17D |
| 18E | penghapusan Driver.js | 18C, 18D |
| 18F | regresi visual dan handoff | 18A-18E |
| 17F | security, UAT, dan gate production | 17A, 18F |

Agent hanya mengubah `owned_paths` pada file tugas. Konflik file pusat dicatat untuk integrator.

## Gate production

Production **NO-GO** sampai backup penuh dapat dibuat, checksum diverifikasi, restore drill
disposable berhasil, migration pending/rollback diuji, screenshot/panduan aman, regresi utama
lulus, dan flag/secret migration web dimatikan kembali.

## Rujukan

- `development/Rencana/18-README-ORKESTRASI-PANDUAN-PENGGUNA.md` untuk seluruh panduan pengguna.
- `development/Rencana/17A-MIGRATION-WEB-BACKUP-ROLLBACK.md` untuk operasi database.
- `development/Cara_Mulai.md` bagian upload manual untuk prosedur penggantian file aplikasi.
- `development/Rencana/17F-INTEGRASI-SECURITY-UAT-HANDOFF.md` untuk gate akhir.

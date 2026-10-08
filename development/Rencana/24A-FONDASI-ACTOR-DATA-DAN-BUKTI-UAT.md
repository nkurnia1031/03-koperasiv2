# 24A — Fondasi Actor, Data, Permission, dan Bukti UAT

Status: **DONE**

## Tujuan

Menyiapkan peta role, session browser, data awal, dan format bukti sebelum mutasi transaksi
lintas modul dilakukan. Tidak ada penulisan database langsung pada tahap ini.

## Checklist

- [x] Baca baseline route/permission dari module dan katalog runtime.
- [x] Muat persistent Admin session tanpa login ulang bila masih valid.
- [x] Verifikasi Admin dapat melihat menu management yang relevan.
- [x] Gunakan `Login as` untuk karyawan, Bendahara, dan Ketua; catat URL/feedback tanpa
      menyalin credential.
- [x] Identifikasi employee aktif, schedule/lokasi, assignment approval, dan default expense
      yang sudah tersedia melalui UI.
- [x] Buat marker `UAT-24-<timestamp>` hanya melalui form interface jika fixture baru diperlukan.
- [x] Simpan screenshot baseline desktop 1440x900 dan mobile 390x844.

## Gate dan input review

Jika `Login as` tidak menyediakan salah satu role relevant, atau karyawan tidak mempunyai profil
atau assignment sehingga flow tidak dapat dimulai, buat `24-INPUT-REVIEW.md` berisi actor yang
diperlukan, alasan, dan data minimum. Jangan menebak role approval.

## Bukti wajib

Catat route, actor, permission, response, content-type, menu yang terlihat, tidak adanya menu
yang tidak relevan, dan persistence session. Handoff tahap ini menjadi precondition 24B–24E.

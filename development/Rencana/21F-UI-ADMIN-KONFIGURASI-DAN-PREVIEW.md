# 21F — UI Admin Konfigurasi dan Preview Payroll

## Hasil akhir dan acceptance

Admin melihat aturan 160 jam, target 9.600 menit, tanggal bayar 25, kalender, komponen, status policy, dan draft dalam bahasa operasional. Admin dapat membuka kalender, sync sumber, override tanggal dengan alasan, membuat periode, menghitung draft, dan melihat feedback sukses/gagal yang jelas. UI tidak menghitung ulang formula berbeda dari server.

`depends_on`: `21A–21E`, `14E`, design system koperasi/HRIS. `owned_paths`: `views/Pages/HRD/Payroll/**`, payroll controller route untuk halaman/JSON, style scoped, browser test scope 21. Forbidden: formula service, auth global, webcam/GPS, dan migration yang tidak terkait payroll.

## Graphify, UX, keamanan

```text
graphify query "HRD-Payroll calendar admin policy preview responsive form feedback"
graphify path "PayrollController" "views/Pages/HRD/Payroll/Index.blade.php"
```

Gunakan label yang dapat dipahami nonteknis, hint dekat field, native validation, disabled/loading state, pencegahan double submit, alert `aria-live`, modal scrollable, dan tabel horizontal scroll terkontrol. Tombol override/sync hanya tampil untuk permission policy manage; server tetap memvalidasi permission dan CSRF.

## Verifikasi dan handoff

`agent-browser` session `kjppt-21-payroll-adjustment` wajib melakukan action nyata: buka Payroll, buka kalender, submit override valid, reload, submit tanggal/nama/alasan invalid, buat periode, hitung draft, dan periksa feedback/state. Uji 1440×900 dan 390×844, keyboard focus, tanpa overflow, HTML vs JSON, serta console bersih. Screenshot dipisah dari bukti action.

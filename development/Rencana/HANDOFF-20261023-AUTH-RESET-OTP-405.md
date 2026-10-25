# Handoff: Auth Reset dan OTP 405

```text
task: auth-reset-otp-405
status: PARTIAL
scope: Memperbaiki metode route POST pada alur OTP perangkat baru dan reset password, dengan CSRF tetap ditegakkan.
files_changed:
  - router/cooperative-public-routes.php
  - development/tests/Router/AuthorizationMiddlewareTest.php
  - views/Pages/ResetPass.blade.php
diff_stat: Empat route auth mempertahankan GET dan menambahkan POST; satu regresi middleware; form reset menyertakan token CSRF.
tests: PASS — php vendor/bin/phpunit development/tests/Router (30 tests, 2157 assertions); php -l pada katalog route dan test; git diff --check.
graphify: query "OTPLogin ReSentOpt ResetPass TokenReset POST route registry CSRF middleware regression test"; graphify update . berhasil.
browser: NOT_RUN — tidak mengirim OTP/email atau berinteraksi dengan situs publik; belum diverifikasi setelah deployment.
risiko: Perubahan source lokal belum diterapkan ke server. Token CSRF, autentikasi, dan pemeriksaan middleware tetap berlaku.
keputusan: POST diizinkan untuk OTPLogin, ReSentOpt, ResetPass, dan TokenReset; GET tetap tersedia. Tes memastikan POST tanpa token mencapai respons CSRF 419, bukan 405.
next: Terapkan melalui proses deployment biasa, lalu verifikasi alur OTP perangkat baru dan reset password pada target yang bermasalah. Jangan klaim selesai di server sebelum verifikasi itu.
agy: not used — temporary direct-execution policy
```

Diagnosis: form mengirim `POST`, sementara registry route pusat hanya mendeklarasikan `GET`; middleware menolak request sebagai 405 sebelum handler dijalankan. Form reset password juga kini membawa `_hrd_csrf` agar submit POST native tetap memenuhi pemeriksaan CSRF.

Catatan: `router/cooperative-public-routes.php` sudah berisi perubahan Surat Kuasa yang mendahului task ini. Handoff ini hanya mencakup perubahan auth di file tersebut; perubahan sebelumnya dibiarkan utuh.

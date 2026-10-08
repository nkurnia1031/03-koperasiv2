# Paket UAT KJPPT

Status: **disiapkan, belum menjadi persetujuan go-live**.

Paket ini memisahkan UAT berdasarkan peran dan risiko. Setiap eksekusi memakai data anonim,
session browser tersimpan, dan bukti di luar repository. UAT tidak boleh dijalankan pada
production sebelum backup/restore drill dan keputusan kebijakan disetujui.

## Urutan

1. Baca `MATRIX-ROLE.md` dan `DECISIONS.md`.
2. Siapkan data anonim dari `templates/karyawan-template.csv` melalui dry-run.
3. Jalankan checklist per role; satu sesi browser mengikuti scope `99` saja.
4. Catat setiap temuan di `DEFECT-LOG.md` dan ulangi skenario setelah perbaikan.
5. Lengkapi `UAT-SIGNOFF.md` hanya setelah owner, severity, bukti, dan keputusan tercatat.

Untuk payroll, jalankan juga FIN-05A dan FIN-05B pada checklist finance setelah
komponen gaji tersedia. Status controlled local UAT tidak menggantikan persetujuan
policy pada FIN-05C dan FIN-06.

## Provision fixture lokal

Seeder fixture berada di `development/scripts/uat/ProvisionUatFixtures.php`. Mode default tidak menulis database:

```text
php development/scripts/uat/ProvisionUatFixtures.php --dry-run
```

Apply hanya boleh dilakukan pada database localhost dan otomatis membuat backup sebelum transaksi:

```text
php development/scripts/uat/ProvisionUatFixtures.php --apply --confirm=UAT-LOCAL-APPLY
```

Fixture bersifat sintetis, non-anggota (`noAnggota = NULL`), idempotent, dan dibuat dalam satu transaksi.
Password dibuat acak, tidak dicetak, dan disimpan di luar repository. Jangan menjalankan apply pada
production atau memindahkan file kredensial ke repository.

## Akun dan browser

- Admin development: gunakan session `development/tests/browser/.auth/admin.json` melalui
  `development/scripts/browser/Use-AdminSession.ps1`.
- Jangan menulis kredensial, cookie, token, password, foto, atau data pribadi ke artefak.
- Role tanpa akun/fixture resmi dicatat **blocked**, bukan dipaksa dengan mengubah data anggota.
- Visual wajib memakai `agent-browser` pada `1440x900`, `1024x768`, `390x844`, dan `360x800`.

## Batas keputusan

Payroll final tetap **OFF** sampai formula, rate, masking, cutoff, dan parallel run disetujui
oleh HR, Bendahara, dan Ketua. Import juga harus dry-run dan idempotent; jangan membuat anggota
koperasi otomatis ketika `noAnggota` kosong.

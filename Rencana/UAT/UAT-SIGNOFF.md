# UAT Sign-off dan Keputusan Go/No-Go

Status saat ini: **NO-GO untuk production**.

## Alasan

- Fixture lokal Ketua, Bendahara, Manager, Payroll Admin, Auditor, dan Karyawan sudah dibuat;
  login dan UAT bisnis per role belum selesai.
- Backup/restore drill pada database disposable belum dibuktikan pada sesi ini.
- Kebijakan payroll, PPh21, BPJS, potongan jam, cutoff, masking, dan parallel run belum ditandatangani.
- UAT perangkat nyata untuk webcam/GPS belum selesai.

## Syarat perubahan menjadi GO

- [ ] Semua checklist role berstatus PASS atau N/A beralasan.
- [ ] Semua critical/high defect closed dan retest memiliki bukti.
- [ ] Restore backup berhasil pada environment nonproduksi; checksum dan waktu dicatat.
- [ ] Import dry-run, commit atomik, dan idempotency lulus dengan data anonim.
- [ ] Parallel payroll minimal satu periode direkonsiliasi.
- [ ] HR, Bendahara, dan Ketua menyetujui formula/policy version dan payroll final.
- [ ] Runbook incident serta kontak operasional tersedia tanpa secret.

## Tanda tangan

| Peran | Nama | Tanggal | Keputusan | Bukti |
|---|---|---|---|---|
| Product/operasional | | | | |
| HR | | | | |
| Bendahara | | | | |
| Ketua | | | | |
| Engineering | | | | |

# Handoff - Spec Alur Komponen Gaji

```text
task: PAYROLL-COMPONENT-FLOW-SPEC-20261011
status: DONE untuk desain/spec dan publikasi ticket; implementasi belum dimulai
scope: pemetaan module/interface/source/snapshot/slip, spec lokal, dan publikasi parent/child issue GitHub
files_changed:
  - development/Rencana/26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/27-TIKET-DRAFT-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/HANDOFF-20261011-ALUR-KOMPONEN-GAJI-SPEC.md
  - GLOSSARY.md
  - docs/adr/0001-payroll-component-period-basis-and-snapshots.md
  - development/Rencana/20-README-ORKESTRASI-KOMPONEN-GAJI.md
diff_stat: 3 dokumen baru (spec, draft ticket, handoff); keputusan, glossary, ADR, README orkestrasi, draft status dan handoff diperbarui
tests: tidak dijalankan; hanya Markdown. `git diff --check` dan pemeriksaan whitespace dokumentasi dilakukan sebelum handoff.
graphify: query payroll component -> calculator/snapshot/slip dan provider kuantitas; path SalaryComponentService <-> PayrollService hanya berbagi TransactionManager, tidak ada path PayrollService -> Slip.blade.php pada graph. graphify update tidak dijalankan karena tidak ada source berubah.
github: parent [#4](https://github.com/nkurnia1031/03-koperasiv2/issues/4); child [#5](https://github.com/nkurnia1031/03-koperasiv2/issues/5), [#6](https://github.com/nkurnia1031/03-koperasiv2/issues/6), [#7](https://github.com/nkurnia1031/03-koperasiv2/issues/7), [#8](https://github.com/nkurnia1031/03-koperasiv2/issues/8), [#9](https://github.com/nkurnia1031/03-koperasiv2/issues/9). Semua OPEN; setiap child memiliki parent #4 dan label `ready-for-agent`; parent berlabel `needs-triage`.
browser: tidak relevan untuk desain/spec; tidak ada UI atau data diubah.
risiko: source component dan payroll sudah dirty sebelum task. Kalkulasi ulang saat ini menghapus input snapshot/detail draft sebelumnya; alokasi lembur tidak memiliki unique allocation; final slip belum menampilkan line detail. Semua dicatat sebagai gap, belum diperbaiki.
keputusan: nominal tetap komponen berulang bulanan; bonus/pembayaran sekali bayar adalah alur payroll terpisah; allowlist sumber tervalidasi; mandatory missing memblokir review; zero confirmation diaudit; sumber lembur unik; hitung ulang membuat revisi immutable.
next: implementasi mulai dari 27A, mengikuti dependency dan ownership pada spec; gunakan TDD. Implementasi belum dimulai.
agy: not used - temporary direct-execution policy
```

## Design read

Pengguna dan alur Admin/Bendahara/Pimpinan, kebutuhan informasi padat, serta batas design system dan aksesibilitas dicatat pada spec 27. Kalkulator dirancang sebagai module murni dengan satu input/output, quantity providers sebagai seam lintas sumber, dan `PayrollService` sebagai coordinator snapshot.

## Bukti repository

- Worktree sudah dirty sebelum pekerjaan; semua perubahan source lokal dipertahankan.
- Graphify query dijalankan sebelum source exploration. Source audit dibatasi ke modul payroll komponen, payroll, workflow, overtime, controller, snapshot migration dan slip.
- Tidak ada PHP, migration, UI, payroll data, permission atau konfigurasi produksi diubah.
- Parent issue #4 dan child #5–#9 dipublikasikan. Relasi sub-issue diverifikasi dari GitHub; lima child memiliki label `ready-for-agent`.

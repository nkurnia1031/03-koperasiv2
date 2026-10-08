# 22C — Recalculation dan Preview Payroll

## Hasil akhir dan acceptance

Draft dapat dihitung ulang dengan atau tanpa adjustment yang diterima. Tampilan menunjukkan
nilai awal, setiap penyesuaian, nilai sesudah penyesuaian, gross, deduction, net, serta
warning. Absensi dan sumber lain tetap tidak berubah.

`depends_on`: `22A`, `22B`, `21B`–`21E`, `PayrollCalculator`, dan snapshot payroll.

## Graphify dan konteks

```text
graphify query "PayrollCalculator adjustment paid minutes bonus deduction payroll snapshot input hash"
graphify path "PayrollService" "PayrollCalculator"
```

Baca calculator, paid-minute resolver, compensation resolver, payroll service/repository,
detail/snapshot schema, dan test formula maksimal 8–12 file.

## Kontrak perhitungan

```text
adjusted_paid_minutes = clamp(
    snapshot.paid_minutes + sum(accepted.paid_minutes_delta),
    0,
    snapshot.paid_minutes_target
)

base_salary_adjustment = hourly_rate
    × (adjusted_paid_minutes - snapshot.paid_minutes) / 60

final_gross = draft_gross
    + base_salary_adjustment
    + accepted.earning_amount

final_deductions = draft_deductions + accepted.deduction_amount
final_net = final_gross - final_deductions
```

Tidak boleh ada penghitungan menit ganda. Bonus, tunjangan satu kali, lembur, dan klaim
harus mempunyai klasifikasi komponen serta aturan taxable/BPJS. Adjustment menit tidak
boleh menerima amount bebas; amount diturunkan dari tarif hourly tersnapshot. Perubahan
policy setelah draft tidak mengubah snapshot lama tanpa recalculation yang terlihat.

## Langkah dan keamanan

1. Lock payroll period/employee secara singkat saat membuat preview.
2. Baca snapshot sumber dan adjustment `accepted` dalam urutan deterministik.
3. Hitung detail delta tanpa menghapus detail sumber; simpan input hash preview.
4. Tampilkan perbandingan before/after dan daftar warning.
5. Simpan hasil hanya pada status draft/review; jangan menandai source posted.

Gunakan fixed clock pada test. Net negatif boleh pada preview dengan alasan yang terlihat,
tetapi memblokir finalisasi. Adjustment tanpa bukti, tanpa komponen, melebihi batas, atau
menyebabkan duplicate source ditolak dengan error per field.

## Verifikasi, ownership, handoff

Uji nominal nol/positif/negatif, menit melewati batas, bonus taxable, deduction, overlap
lembur/klaim, recalculate dua kali, hash, net negatif, dan policy baru. Jalankan `php -l`,
unit/golden test, serta `graphify update .` setelah perubahan kode.

`owned_paths`: calculator/preview service, repository query adjustment, test formula, dan
kontrak 22C. Forbidden: migration 22B, workflow, view, source attendance, payroll final,
dan data production.

Handoff berisi formula, contoh before/after, rounding, hash, test, dan risiko pajak/BPJS.

## Status implementasi 2026-09-09

**PARTIAL — UAT CORE PASS.** `PayrollAdjustmentPreviewService` menghitung ulang snapshot
input dengan adjustment `accepted` saja, membatasi paid minutes, menghasilkan before/after,
delta, warning, dan hash preview. `PayrollReviewService` serta query repository sudah memakai
snapshot lokal; detail sumber tidak dihapus. Contract/preview/render terfokus: **6 tests, 33 assertions**.

Browser UAT melihat before/after, one-off taxable, dan rincian BPJS/PPh21 pada policy
disposable khusus UAT. Formula production, batas bisnis, dan sign-off taxable/BPJS masih
`UAT_PENDING`; finalisasi production tetap fail-closed dan tidak diaktifkan.
`agy: not used — temporary direct-execution policy`.

# 21C — Sakit, Dinas, dan Absensi dalam Payroll

## Hasil akhir dan acceptance

Menit berbayar adalah gabungan absensi valid, libur nasional weekday, sakit approved, dan perjalanan dinas approved. Tanggal yang sama dihitung sekali dan dibatasi menit jadwal. Perjalanan dinas tidak membuat record absensi palsu. Cuti tahunan dan unpaid tidak otomatis berbayar.

`depends_on`: `21A`, `21B`, `07-ABSENSI`, `08-CUTI`, `10-PERJALANAN`. `owned_paths`: resolver menit, adapter repository payroll untuk attendance/leave/trip, unit/integration test payroll. Forbidden: controller webcam/GPS, workflow approval, data sumber keuangan, dan UI module lain.

## Graphify dan kontrak data

```text
graphify query "attendance effective minutes sick approved business trip payroll paid time"
graphify path "PaidMinutesResolver" "hr_attendances"
```

Baca `hr_attendances`, `hr_leave_requests`, `hr_leave_days`, `hr_leave_types`, `hr_business_trips`, schedule, resolver, dan test terkait. Attendance memakai waktu server. Sakit hanya `leave_type.code=sick` dan request `approved`. Dinas memakai status policy `approved`, `ongoing`, `awaiting_settlement`, `completed`.

## Implementasi

Bangun peta menit per tanggal, tentukan jadwal efektif, batasi setiap source dengan scheduled minutes, lalu gabungkan memakai `min(schedule, sum(source))`. Holiday dibaca dari kalender lokal. Simpan breakdown `attendance`, `national_holiday`, `sick`, `business_trip` ke snapshot payroll agar admin dapat menjelaskan hasil.

Jika tabel/kolom sumber belum ada, payroll berhenti dengan pesan konfigurasi, bukan memakai data kosong seolah-olah hadir. Approval yang dibatalkan, data overlap, weekend, tanggal nonjadwal, dan check-out hilang harus punya hasil deterministik dan audit. Jangan memindahkan status sumber saat draft dihitung.

## Verifikasi dan handoff

Uji tanggal sama absensi+sakit+dinas, sick pending/rejected, trip approved lintas tanggal, weekend, holiday, no attendance, schedule custom, dan recalculation idempotent. Browser scope 21 memeriksa rincian sumber pada draft dan pesan invalid. Sertakan status Graphify, test, data uji yang dibersihkan, dan risiko ketergantungan pada jadwal.

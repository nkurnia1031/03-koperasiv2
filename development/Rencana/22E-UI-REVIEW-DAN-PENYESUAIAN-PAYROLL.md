# 22E — UI Review dan Penyesuaian Payroll

## Hasil akhir dan acceptance

Admin dan Bendahara memiliki halaman review yang memperlihatkan ringkasan periode, daftar
karyawan, nilai sebelum/sesudah, adjustment, warning, bukti, dan riwayat keputusan. Mereka
dapat menambah penyesuaian sesuai tahap, melakukan preview, menyimpan alasan, lalu mengirim
ke reviewer berikutnya. Pimpinan hanya melihat ringkasan dan tombol setujui/kembalikan/tolak.

`depends_on`: `22B`, `22C`, `22D`, payroll view, design system, dan `agent-browser` protocol.

## Graphify dan konteks

```text
graphify query "payroll review adjustment form before after admin bendahara pimpinan responsive UX"
graphify path "PayrollController" "Pages/HRD/Payroll"
```

Baca PayrollController/service, payroll Index/komponen gaji view, shared form/toast/modal,
permission UI, browser helper, dan screenshot guide maksimal 8–12 file. Muat skill
`redesign-existing-projects` bila tersedia sesuai kontrak redesign; tidak mengubah business logic.

## Kontrak UI/endpoint

Route tetap memakai prefix `HRD-Payroll-*`, misalnya:

- GET review/detail HTML;
- GET detail/adjustment/options JSON;
- POST adjustment create/update/void JSON;
- POST preview/recalculate JSON;
- POST submit/decision JSON.

Form adjustment wajib meminta karyawan, jenis adjustment, komponen, menit/nominal yang
sesuai jenis, alasan, referensi bukti, dan konfirmasi dampak. Tampilkan helper yang mudah
dipahami: “Absensi asli tidak diubah; koreksi ini hanya berlaku pada payroll periode ini.”
Jangan tampilkan `input_hash`, SQL, stack trace, atau policy JSON kepada user biasa.

## Langkah dan UX

1. Buat kartu status tahap dan siapa yang harus bertindak.
2. Sediakan filter employee/status/jenis adjustment, tabel desktop padat, dan card/scroll
   terkontrol pada mobile.
3. Buka detail employee dengan before/after dan sumber perhitungan yang dapat dilacak.
4. Cegah double submit, tampilkan loading, validasi dekat field, success/error toast yang
   tidak tertutup bottom navigation, dan konfirmasi sebelum submit tahap.
5. Bedakan tombol `Simpan sebagai usulan`, `Terima`, `Kembalikan`, `Tolak`, dan `Kirim ke
   Pimpinan` berdasarkan permission/state.

## Kegagalan, keamanan, verifikasi

Tampilkan pesan untuk bukti wajib, nominal invalid, net negatif, periode terkunci, approval
stale, self-approval, dan permission kurang. Uji real action dengan `agent-browser` session
scope `kjppt-22-payroll-adjustment`, viewport 1440×900, 1024×768, 390×844, 360×800;
pastikan request/status, feedback, DOM/state, refresh persistence, dan negative path terbukti.

`owned_paths`: payroll review views/assets/tests browser untuk scope 22E. Forbidden: calculator,
workflow service, migration, source data, global layout, dan `.env`.

Handoff menyertakan screenshot desktop/mobile setelah action, hasil accessibility, test UX,
overflow check, dan risiko copy/permission. `agy: not used — temporary direct-execution policy`.
## Status implementasi 2026-09-09

**PARTIAL — UAT CORE PASS, PRODUCTION NO-GO.** Halaman `HRD-Payroll-Review`, API review,
form ledger, keputusan reviewer, before/after, warning net negatif, loading/double-submit,
helper read-only sumber, pemilih komponen taxable/non-taxable, dan rincian BPJS/PPh21 sudah
tersedia. Browser scope `kjppt-22-payroll-adjustment` pada `testing_db` disposable
membuktikan create koreksi menit, accept Bendahara, dua langkah approval, penolakan
self-approval, serta adjustment taxable setelah approval yang memicu reopen.

UAT juga melihat dampak one-off taxable dan rincian BPJS pada halaman review. Jalur negatif
endpoint mutation via GET tetap ditolak **405** tanpa write, dan input menit non-`paid_minutes_delta`
ditolak. Browser mobile 390px tidak menghasilkan horizontal overflow (`scrollWidth=390`),
dan axe WCAG 2A menemukan **0 violation, 0 incomplete, 22 pass**. Screenshot desktop/mobile
tersimpan di `development/tests/browser/artifacts/`. UAT production, sign-off formula
taxable/BPJS, dan empat-viewport penuh masih pending.

# 16F — Regresi Keamanan dan Handoff Akses Dinamis

`depends_on: [16E-MIGRASI-KOPERASI-DAN-HRIS]`

Status aktual 12 Agustus 2026: baseline regresi selesai pada local/development. Handoff berada di
`development/Rencana/ACCESS/HANDOFF-16F.md`; audit arsitektur lanjutan menambahkan tahap `16G` untuk mengakhiri
ketergantungan otorisasi pada format legacy `Link.php` sebelum redesign/UAT berikutnya.

## Hasil akhir

RBAC lintas workspace terbukti aman, dapat dipulihkan, mudah diaudit, dan siap diteruskan ke
redesign Koperasi Admin `14G` serta regresi visual `14H`.

## Graphify dan konteks

```powershell
graphify query "dynamic permission route navigation audit role assignment security regression cooperative HRIS" --budget 5000
graphify path "AccessPermissionGate" "Link.php"
```

Baca seluruh handoff 16A–16E, bukan seluruh source. Gunakan Graphify untuk memilih maksimal 12
file runtime/test berisiko tertinggi.

## Ownership

`owned_paths`: test integrasi/access/browser, dokumentasi handoff, koreksi kecil dalam area 16
yang terbukti gagal.

`forbidden_paths`: fitur bisnis baru, redesign halaman lain, perubahan formula, dan refactor umum.

## Matriks pengujian

- guest, anggota, pengurus, management koperasi, Admin, employee, manager HRIS, bendahara HRIS,
  auditor, payroll admin;
- role tanpa permission, multi-role, expired/future assignment, role archived;
- perubahan permission saat session aktif dan invalidasi cache;
- direct URL ketika menu tersembunyi;
- HTML/API/download response contract;
- method salah, CSRF hilang, IDOR, self-escalation, last-super-admin;
- akun anggota ditolak sebagai employee/role HRIS;
- role Koperasi administratif untuk akun management nonanggota tidak membuatnya menjadi anggota;
- audit before/after tersensor, actor, waktu, IP/user-agent, correlation ID;
- rollback feature flag per domain.

## Browser dan visual

Gunakan `agent-browser` dan session tersimpan. Satu sesi mengikuti scope file ini dan boleh
mencakup menu Role & Akses, perubahan role, pemeriksaan menu Koperasi/HRIS, serta verifikasi direct
URL. Uji 1440×900, 1024×768, 390×844, dan 360×800.

Pastikan split view, grouped permissions, sticky save, diff review, error state, dan audit history
tetap terbaca. Tidak boleh ada sidebar hilang, halaman mengembalikan JSON, overflow, fokus hilang,
warning PHP, exception SQL, atau error console.

## Acceptance criteria

- Semua route mempunyai metadata dan permission catalog yang valid.
- Admin dapat mengubah akses tanpa edit/deploy source.
- Backend dan menu menghasilkan keputusan konsisten.
- Tidak ada privilege escalation dari manipulasi request atau kombinasi role.
- Regresi login, anggota, simpanan, Umroh, export, HRIS, payroll, kamera, dan GPS lulus.
- Compatibility fallback dan prosedur rollback terdokumentasi; penghapusannya dijadwalkan setelah
  UAT stabil, bukan dilakukan otomatis.

## Verifikasi dan handoff

Jalankan migration testing `up/down/up`, PHPUnit penuh, validator route/catalog, browser scope,
`git diff --check`, dan `graphify update .`. Buat `development/Rencana/ACCESS/HANDOFF-16F.md` berisi hasil,
defect tersisa, role matrix final, rollback, dan rekomendasi `14G`.

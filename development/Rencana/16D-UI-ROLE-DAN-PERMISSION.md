# 16D — UI Role dan Permission

`depends_on: [16C-RUNTIME-ROUTE-DAN-NAVIGASI]`

## Hasil akhir

Admin mengelola role Koperasi dan HRIS, permission role, serta assignment akun dari satu menu
**Role & Akses** yang jelas pada desktop dan mobile. UI tidak mengubah route/permission catalog;
ia hanya mengelola data yang diizinkan backend.

## Skill wajib

Jalankan Graphify, lalu muat skill `redesign-existing-projects` yang dipin pada
`development/Rencana/REDESIGN/UPSTREAM-LOCK.md`. Jika skill hilang atau hash berbeda, berhenti sebelum
mengubah view/CSS.

```powershell
graphify query "role permission admin UI navigation design system modal table form audit" --budget 4500
Get-FileHash -Algorithm SHA256 "$env:USERPROFILE\.codex\skills\redesign-existing-projects\SKILL.md"
```

## Ownership

`owned_paths`:

- `app/Access/Controllers/**`, `Services/**`, `Repositories/**`, `DTO/**`
- `views/Pages/Access/**`
- CSS/JS scoped `assets/mine/kjppt-access-*`
- manifest/menu access dan `development/tests/Access/UI/**`

`forbidden_paths`: controller bisnis, formula, transaksi koperasi/HRIS, global Bootstrap override,
sidebar hardcode per role, dan permission code catalog.

## Endpoint

- `GET Access-Role` → HTML.
- `GET Access-Role-Api` → role, filter, jumlah akun, status.
- `GET Access-Permission-Api` → katalog permission grouped per workspace/module.
- `POST Access-Role-CRUD` → create/update role custom.
- `POST Access-Role-Permissions` → replace permission set secara atomik.
- `POST Access-Account-Roles` dan `DELETE Access-Account-Roles` → assignment/revoke bertanggal.
- `POST Access-Role-Archive` dan `POST Access-Role-Restore`.
- `GET Access-Audit-Api` → audit tersensor khusus permission `access.audit.view`.

Semua JSON memakai envelope bersama. Perubahan role/permission memerlukan CSRF dan
`access.role.manage`; assignment memerlukan `access.assignment.manage`; audit memerlukan
`access.audit.view`. Jangan mengirim data password, token, rekening, payroll, atau KTP.

## UI/UX berdasarkan TasteSkill

- Gunakan shell, Plus Jakarta Sans, token teal–krem, angka tabular, focus ring, dan motion
  150–250 ms yang menghormati reduced motion.
- Desktop memakai split workspace: daftar role ringkas di kiri, detail role/permission di kanan.
  Hindari grid kartu seragam dan modal untuk setiap perubahan.
- Header menyediakan workspace switch `Koperasi | HRIS`, pencarian role/permission, status draft,
  dan CTA **Simpan perubahan** yang hanya aktif ketika ada diff.
- Permission dikelompokkan per domain dan aksi (`Lihat`, `Kelola`, `Setujui`, `Export`,
  `Data sensitif`, `Hapus permanen`). Tampilkan penjelasan plain-language dan indikator risiko.
- Sediakan preset **Pilih akses baca** dan **Kosongkan pilihan**, tetapi jangan menyediakan
  **Pilih semua** untuk permission high/critical.
- Panel assignment akun memuat pencarian, role aktif, masa berlaku, actor pemberi, dan alasan.
- Mobile memakai daftar role → halaman/detail drill-down dengan sticky save bar; matrix tidak
  dipaksa menjadi tabel sempit atau horizontal scroll panjang.
- Tampilkan diff sebelum menyimpan: permission ditambah/dicabut dan jumlah akun terdampak.
- State lengkap: skeleton, empty, no-search-result, validation dekat input, conflict, forbidden,
  stale-version, success, dan retry. Hindari `window.alert()` serta exception SQL.
- Role system diberi label tenang dan kontrol terlindungi; aksi arsip memakai konfirmasi dengan
  dampak nyata, bukan konfirmasi generik.

## Keamanan UI

- UI tidak boleh menampilkan atau mengaktifkan permission yang actor tidak boleh delegasikan.
- Self-escalation dan perubahan super admin terakhir ditolak backend walaupun DOM dimanipulasi.
- Gunakan optimistic concurrency/version agar tab lama tidak menimpa perubahan terbaru.
- Semua aksi menghasilkan audit dan correlation ID yang dapat ditampilkan pada pesan gagal.

## Acceptance criteria

- Admin dapat membuat role custom, memilih permission kedua workspace, dan assign ke akun sah.
- Role system tidak dapat dihapus; anggota koperasi tidak dapat diberi role HRIS.
- Perubahan terlihat pada menu/endpoint request berikutnya tanpa edit source.
- Keyboard, kontras WCAG AA, focus management, mobile 360/390, tablet 1024, desktop 1440 lulus.
- `agent-browser` menguji seluruh scope file ini menggunakan session Admin tersimpan.
- Tidak ada horizontal overflow, double submit, error console, atau respons JSON pada halaman HTML.

## Verifikasi

Jalankan `php -l`, PHPUnit service/endpoint/render, browser test `agent-browser` pada empat viewport,
test tamper/forbidden/stale update, `git diff --check`, dan `graphify update .`. Simpan handoff dan
berhenti sebelum `16E`.

## Implementasi aktual — selesai 12 Agustus 2026

- Backend berada pada `app/HRD/Modules/Access/Controllers/AccessController.php` dan
  `app/Access/Repositories/AccessRepository.php`; service role mendukung create/update,
  archive/restore, permission replace atomik, audit, dan stale-update guard.
- Manifest `app/HRD/Modules/Access/module.php` mendaftarkan HTML `Access-Role`, API role/permission,
  CRUD role, assignment/revoke, archive/restore, dan audit. Menu muncul berdasarkan permission
  `access.role.view`, bukan hardcode role pada sidebar.
- Migration `20260812012000_access_ui_permissions.php` menambahkan permission administrasi akses
  secara idempotent dan memberi akses awal kepada `super_admin`.
- UI `views/Pages/Access/Index.blade.php` memakai split role/detail, tab Koperasi/HRIS, search,
  filter arsip, permission group/risk, preset baca, assignment bertanggal, audit, error/empty/loading
  state, sticky save bar, dan breakpoint tablet/mobile. CSS/JS tetap scoped pada `kjppt-access-*`.
- `development/tests/browser/access-role.spec.js` menguji route HTML, perpindahan workspace, CRUD custom role,
  archive, runtime error, dan overflow pada desktop 1440, tablet 1024, serta mobile.

## Hasil verifikasi 16D

- Migration testing `down -> up` pada `20260812012000` berhasil; development dan testing berstatus up.
- PHPUnit: 105 tests, 633 assertions, 5 skipped.
- Browser Playwright: 6/6 lulus untuk desktop/tablet/mobile. Pemeriksaan visual/interaksi wajib
  `agent-browser` session `kjppt-admin` juga selesai; breakpoint tablet diperbaiki setelah baseline
  menemukan field form terlalu sempit.
- Catatan console hanya warning library pihak ketiga yang sudah ada; tidak ada exception aplikasi,
  error JavaScript, respons JSON pada halaman HTML, atau horizontal overflow pada scope ini.
- Semua response API tetap envelope `status`, `message`, `data`, `errors`; data akun yang dikirim
  untuk assignment tidak menyertakan password, KTP, rekening, payroll, atau nomor anggota.

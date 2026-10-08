# 16E — Migrasi Koperasi dan HRIS ke Permission Dinamis

`depends_on: [16D-UI-ROLE-DAN-PERMISSION]`

## Hasil akhir

Seluruh route dan menu aktif memakai permission dinamis. Array role `akses` di `Link.php` tidak
lagi menjadi sumber keputusan. Compatibility adapter hanya tersisa untuk rollback terkontrol dan
dapat dihapus setelah UAT.

## Status implementasi aktual

Tahap ini dikerjakan bertahap. Fase pertama (`auth/public/profile/session`) selesai pada 12
Agustus 2026:

- `AccessConfig` mendukung `ACCESS_DYNAMIC_GROUPS` selain switch global.
- Route `Dashboard`, `Beranda`, `Profil`, `Profil-Update`, `Sessions`, `Sessions-Api`, dan
  `Sessions-Delete` dapat diaktifkan melalui group rollout tanpa mengubah route lain.
- Mapping role Koperasi dan assignment awal dibuat idempotent oleh migration
  `20260812013000_access_cooperative_role_mapping`.
- Adapter legacy memahami role Koperasi baru sebagai jalur rollback, bukan sebagai sumber keputusan
  untuk route yang sudah diaktifkan.
- Flag default tetap mati. Jangan mengaktifkan group berikutnya sebelum contract test dan browser
  smoke scope domain tersebut selesai.

Fase kedua (`anggota/pengurus/pengawas/pegawai`) selesai pada 12 Agustus 2026. Route HTML, API,
CRUD, cetak, dan XLSX untuk empat controller tersebut sekarang memiliki rollout group terpisah:
`members`, `governance`, dan `people`. Permission tetap berasal dari route matrix; tidak ada
perubahan controller, payload, atau formula bisnis.

Fase ketiga (`simpanan/SHU/export`) selesai pada 12 Agustus 2026. `savings` dan `shu` menjadi
group terpisah agar akses Simpanan tidak otomatis memberi akses pengelolaan SHU. Menu desktop dan
mobile mengikuti gate yang sama ketika group terkait diaktifkan.

Fase keempat (`Tabungan Umroh, paket, jadwal, tiket, brosur, dan export`) selesai pada 12 Agustus
2026. Route metadata diperbaiki berdasarkan pemanggilan browser aktual. Permission self-service
anggota dipisahkan dari permission admin, dan migration `20260812014000_access_umroh_permission_scopes`
mencabut permission Umroh admin dari role anggota.

Fase kelima dimulai pada 12 Agustus 2026 dengan scope Surat. Group `correspondence` mencakup
agenda Surat Masuk/Keluar; group `proxy` mencakup Surat Kuasa Online. Mapping anggota dibatasi
ke view agenda dan view/manage Surat Kuasa, tanpa export dan hapus semua. Migration
`20260812015000_access_correspondence_permission_scopes` bersifat idempoten dan memiliki rollback
mapping anggota.

Scope kedua fase kelima adalah domain rapat. Group `meetings` mencakup tiga Notulen Rapat beserta
API, CRUD, cetak, dan XLSX. Scope ini menggunakan permission governance yang sudah ada, tanpa
migration schema atau permission baru; rollback cukup mematikan group `meetings`.

Scope ketiga fase kelima adalah audit/log. Group `audit` mencakup route `Log`, API, CRUD, cetak,
dan XLSX. Permission route HTML/API memakai `coop.audit.view`, mutasi memakai `coop.audit.manage`,
dan download memakai `coop.audit.export`. Tidak ada perubahan schema atau penghapusan histori log.

Scope keempat fase kelima adalah Upload Data. Group `upload` mencakup `Upload-data` sebagai halaman
HTML `GET` dan `Proses-Upload` sebagai mutasi `POST` dengan permission `coop.data_import.manage`.
Form menyertakan CSRF; file dibatasi ke `.xlsx` maksimum 10 MB dan diproses memakai temporary file
acak yang dihapus setelah selesai. Validasi ini mencegah route halaman salah dianggap JSON tanpa
mengubah format template bisnis.

Konfigurasi lokal untuk uji rollout bertahap:

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=profile,session,members,governance,people,savings,shu,umroh,correspondence,proxy,meetings,audit,upload
```

`ACCESS_DYNAMIC_AUTHORIZATION=true` tetap diperlakukan sebagai emergency all-route switch dan tidak
boleh dipakai pada production sebelum 16F menyatakan seluruh coverage siap.

## Graphify dan konteks

```powershell
graphify query "legacy akses Link route permission matrix cooperative HRIS sidebar menu controller" --budget 5000
graphify path "Link.php" "NavigationRegistry"
```

Baca matriks 16A, handoff 16B–16D, route registry, menu provider, dan domain route yang sedang
dimigrasikan. Jangan membaca semua controller sekaligus.

## Ownership

`owned_paths`: `Link.php`, manifest/menu Koperasi dan HRIS, seed permission/role mapping, test
kontrak route/menu, dan compatibility adapter.

`forbidden_paths`: logika controller/model/formula, payload API, schema transaksi, dan redesign UI
di luar halaman akses.

## Urutan domain

Migrasikan dan aktifkan feature flag satu kelompok per commit/test:

1. auth/public/profile/session;
2. anggota, pengurus, pengawas, pegawai;
3. simpanan, SHU, export;
4. Tabungan Umroh, paket, jadwal, tiket;
5. surat (scope pertama: correspondence/proxy), rapat (scope kedua: meetings), audit/log
   (scope ketiga: audit), lalu upload (scope keempat);
6. seluruh manifest HRIS;
7. migration web, impersonation, role management, dan endpoint critical terakhir.

Setiap kelompok mengganti role array dengan permission code, menetapkan methods/response/workspace,
menyinkronkan navigation, lalu menjalankan contract test sebelum kelompok berikutnya.

## Mapping dan bootstrap

- Buat role system Koperasi dari level legacy yang benar-benar ada: Admin, Ketua, Wakil Ketua,
  Sekretaris, Bendahara I/II, Pengawas, Manajemen, dan Anggota.
- Mapping awal menghasilkan assignment; setelah migrasi, perubahan akses dilakukan dari menu
  Role & Akses, bukan dengan mengubah `anggota.level` atau `Link.php`.
- `anggota.level` tetap dipertahankan untuk kompatibilitas tampilan/login sampai tahap terpisah,
  tetapi bukan sumber otorisasi route migrated.
- Alias URL, route HTML/API/download, dan menu mobile harus menggunakan capability yang konsisten.

## Acceptance criteria

- Tidak ada route aktif bergantung pada array role berulang.
- Seluruh public route eksplisit dan seluruh mutasi memiliki permission, method, CSRF, audit bila
  high/critical, serta respons yang benar.
- Role assignment dari UI mengubah akses tanpa deployment.
- Anggota hanya memperoleh permission koperasi anggota; akun HRIS nonanggota tidak muncul sebagai
  anggota dan tidak memperoleh transaksi anggota.
- Super admin bootstrap tetap dapat memulihkan konfigurasi tanpa bypass permanen di controller.
- Setiap feature flag domain dapat rollback ke legacy selama UAT tanpa kehilangan assignment.

## Verifikasi

Jalankan validator seluruh route/permission/menu, role matrix, `php -l`, PHPUnit penuh, smoke
`agent-browser` per scope rencana, dan `graphify update .`. Berhenti dan rekomendasikan `16F`.

Untuk eksekusi bertahap saat ini, handoff scope upload berada di
`development/Rencana/ACCESS/16E5-HANDOFF-UPLOAD.md`. Scope Surat, rapat, audit/log, dan upload sudah selesai;
scope berikutnya adalah evaluasi kesiapan 16F, bukan 16F sebelum verifikasi.

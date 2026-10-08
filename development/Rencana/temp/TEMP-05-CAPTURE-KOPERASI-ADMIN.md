# TEMP-05 - Capture Guide Koperasi Admin

Status: **planned**

## Tujuan dan hasil wajib

Capture guide Admin Koperasi untuk Anggota, Simpanan, Tabungan Umroh, Paket/Jadwal, export, dan
form administratif yang benar-benar tersedia pada manifest TEMP-00.

Setiap guide yang dikerjakan wajib menghasilkan pasangan PNG desktop/mobile, manifest checksum,
alt text, dan recovery action yang dapat dipahami pengguna.

## Depends on

`depends_on: [TEMP-01]`

## Graphify dan browser

```text
graphify query "cooperative admin members savings umrah package schedule export guide route" --budget 2800
```

Session: `kjppt-temp-18b-koperasi-admin` melalui `agent-browser` dengan akun Admin tersimpan.

## Owned paths

- `assets/guides/<guide_id-coop-admin>/`
- `development/Rencana/temp/handoff/TEMP-05.md`
- `development/test-results/temp/18b-koperasi-admin/`

Dilarang mengubah `Link.php`, controller bisnis, GuideCatalog, migration, database, asset guide
lain, atau permission. Jangan melakukan delete/force delete hanya untuk membuat screenshot.

## Acceptance dan verifikasi

- Capture dan anotasi baked benar-benar menghasilkan file baru dan manifest valid.
- Tabel, filter, modal, export, arsip, dan pesan error tidak overflow pada desktop/mobile.
- Data keuangan/anggota disanitasi; SQL exception mentah tidak boleh muncul pada screenshot.
- Route yang belum siap ditandai BLOCKED dengan bukti dan rekomendasi owner.


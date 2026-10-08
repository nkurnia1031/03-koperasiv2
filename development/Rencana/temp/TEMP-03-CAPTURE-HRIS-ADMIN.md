# TEMP-03 - Capture Guide HRIS Admin

Status: **planned**

## Tujuan dan hasil wajib

Capture guide Admin untuk Dashboard HRIS, Karyawan, Organisasi, Approval, Payroll, Reporting,
dan pengaturan yang benar-benar berstatus `ready` pada manifest TEMP-00.

Setiap guide yang dikerjakan wajib menghasilkan pasangan PNG desktop/mobile, manifest checksum,
alt text, dan catatan state demo yang telah disanitasi.

## Depends on

`depends_on: [TEMP-01]`

## Graphify dan browser

```text
graphify query "HRIS admin dashboard employee organization approval payroll reporting guide route" --budget 2800
```

Session: `kjppt-temp-18b-hris-admin` melalui `agent-browser`.

## Owned paths

- `assets/guides/<guide_id-admin>/`
- `development/Rencana/temp/handoff/TEMP-03.md`
- `development/test-results/temp/18b-hris-admin/`

Dilarang mengubah source aplikasi, GuideCatalog, annotation script, asset guide lain, database,
atau permission. Gunakan data demo yang telah ada dan jangan memasukkan data sensitif ke gambar.

## Acceptance dan verifikasi

- Capture dan anotasi benar-benar dijalankan, bukan hanya test page health.
- PNG final terinspeksi pada 1440x900 dan 390x844; manifest cocok dengan checksum.
- Form/filter/modal yang ditunjukkan tidak menampilkan password, NPWP, rekening, token, atau PII.
- Route yang belum tersedia dicatat sebagai BLOCKED dengan URL/state yang dibutuhkan.


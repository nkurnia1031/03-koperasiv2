# Kontrak API 20C — Assignment Komponen Gaji

Semua route berada di manifest payroll dan dilindungi permission
`hrd.payroll.component.assign`. Runtime HRD menangani login, permission, CSRF,
status HTTP, dan envelope JSON.

## Pilihan karyawan

`GET HRD-Payroll-Employee-Options-Api?q=&limit=25&offset=0`

Response `data` berisi `items`, `total`, `limit`, dan `offset`. Item hanya memuat
`id`, `employee_number`, `employment_status`, `nama`, `email`, dan
`nomorPekerja`; password, token, rekening, pajak, dan data pribadi lain tidak
ikut dikirim.

## Detail assignment

`GET HRD-Payroll-Employee-Compensation-Api?employee_id={id}`

Response `data` berisi:

- `employee`: identitas ringkas karyawan aktif;
- `assignments`: assignment aktif, mendatang, dan histori tanpa menghapus row lama;
- `components` dan `levels`: master aktif untuk form;
- `presets`: maksimal tiga nominal yang paling sering tersimpan per komponen.

## Simpan assignment

`POST HRD-Payroll-Employee-Compensation-CRUD`

Contoh payload tanpa data pribadi:

```json
{
  "employee_id": 21,
  "operation": "append",
  "idempotency_key": "admin-session-request-001",
  "assignments": [
    {
      "component_id": 1,
      "level_id": 4,
      "effective_from": "2026-09-01"
    },
    {
      "component_id": 6,
      "amount": "150000",
      "treatment": "employee_deduction",
      "effective_from": "2026-09-01"
    }
  ]
}
```

Komponen level mengambil nominal dari level dan menyimpannya sebagai snapshot
assignment. BPJS/Jamsostek memakai `employee_deduction` atau
`employer_contribution`; komponen nominal lain memakai `employee_earning` atau
`employee_deduction`. `operation=append` menolak overlap. `operation=replace`
menutup assignment aktif yang overlap satu hari sebelum versi baru atau
membatalkan assignment mendatang, semuanya dalam satu transaksi.

Response sukses mengembalikan `employee_id`, `ids`, dan assignment terbaru.
Pengiriman ulang dengan kunci idempotensi dan payload sama mengembalikan ID yang
sama tanpa membuat row kedua. Kunci sama dengan payload berbeda ditolak.

## Batalkan assignment mendatang

`POST HRD-Payroll-Employee-Compensation-Archive`

Payload: `{ "employee_id": 21, "id": 501 }`.

Hanya assignment dengan `effective_from` mendatang yang dapat dibatalkan. Row
tetap disimpan dengan status `cancelled`; histori payroll tidak dihapus.

## Error

- `419`: CSRF tidak ada/tidak valid;
- `403`: actor tidak memiliki permission assignment;
- `409`: overlap, idempotensi berbeda, atau periode payroll diproses/dikunci;
- `422`: employee/component/level/tanggal/nominal tidak valid.

Response selalu memiliki `status`, `message`, `data`, dan `errors`.

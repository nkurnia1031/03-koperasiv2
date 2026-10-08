# Matriks Tahap Redesign

| Tahap | Area utama | Role | Risiko | Exit gate |
|---|---|---|---|---|
| 14B | Token, state, utility | semua | selector bocor | preview terisolasi, halaman lama tidak berubah |
| 14C | Shell HRIS | Admin, employee, dual | menu/session/route | switch dan navigasi empat viewport lulus |
| 14D | ESS dan transaksi employee | employee | kamera/GPS/payload | seluruh alur employee lulus tanpa kontrak berubah |
| 14E | Admin HRIS | Admin/Manager/Payroll/Auditor | permission/data sensitif | CRUD/filter/export/masking lulus |
| 14F | Koperasi anggota | Anggota/dual | kalkulasi/print | simpanan, Umroh, surat kuasa lulus |
| 14G | Koperasi admin | Admin | data lama/aksi berbahaya | daftar, tabel, export, arsip lulus |
| 14H | Integrasi visual | semua | regresi lintas workspace | tidak ada defect critical/high |

## Viewport wajib

- 1440x900: desktop utama.
- 1024x768: tablet/desktop sempit.
- 390x844: ponsel modern.
- 360x800: ponsel sempit.

## State wajib per halaman

Setiap tahap memeriksa normal, loading, empty, validation error, server error, forbidden, disabled,
success, dan data panjang. Hanya state yang masuk akal bagi halaman tersebut yang dibuat; jangan
menambah simulasi state ke production.

## Ownership lintas tahap

- `14B` hanya membuat fondasi additive.
- `14C` satu-satunya pemilik shell/layout HRIS.
- `14D` dan `14E` tidak mengubah file satu sama lain.
- `14F` memiliki UI anggota dan `14G` memiliki UI Admin koperasi.
- `14H` mengintegrasikan; aturan bisnis dikembalikan kepada pemilik domain.


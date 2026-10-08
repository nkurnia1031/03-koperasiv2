# 23A — Handoff Audit Initial

Status: **DONE — audit baseline selesai**

## Temuan awal

Audit source BusinessTrip menemukan beberapa masalah yang masuk backlog implementasi:

| ID | Lokasi | Temuan | Tindakan |
|---|---|---|---|
| T-001 | `views/Pages/HRD/BusinessTrip/Index.blade.php` | `lutr sistem`, `perintth`, `aujuan`, `sectra`, `Jaktrta`, `Kendtraan`, `dtrat`, `udtra`, `Uplotd` | normalisasi copy Bahasa Indonesia |
| T-002 | `Index.blade.php` ↔ `BusinessTripService.php` | form mengirim `transport_set`, service membaca `transport_sea` | gunakan `transport_sea` dan kompatibilitas payload lama |
| T-003 | `Index.blade.php` | kondisi membaca `$trip['Employee']`, service mengembalikan key `employee` | ubah ke key payload kanonis |
| T-004 | `Verification.blade.php` | field `transport_dtrat` tidak sama dengan `transport_darat` | normalisasi key dan label |
| T-005 | `Verification.blade.php` | JavaScript mengirim `Status` dari variabel `Status` yang tidak ada | kirim nilai `status` yang sudah divalidasi |
| T-006 | BusinessTrip UI | tabel/pesan mencampur kapitalisasi dan Bahasa Inggris/Indonesia | gunakan glossary modul dan audit ulang pada print/notifikasi |
| T-007 | brief/rencana | `itinery`, `stelment`, `Loundry`, `Keteta` | copy kanonis: `Itinerary`, `Settlement`, `Laundry`, `Kereta` |

## Keputusan rate sementara

Untuk implementasi development, nilai ringkas dinormalisasi sebagai berikut dan tetap dapat diedit
Admin melalui master:

- Transport: `Rp250.000` per trip/per claim;
- Daily allowance: `Rp100.000` per hari;
- Hotel: Manager `Rp750.000`/malam, Karyawan `Rp650.000`/malam,
  Pengurus/Pengawas `Rp1.000.000`/malam, booking oleh kantor;
- Pesawat: ekonomi, booking oleh kantor;
- Kereta: eksekutif, pembelian on the spot;
- Laundry: `Rp25.000` per claim.

Satuan dan apakah transport berlaku per rute atau per trip masih wajib dikonfirmasi HR sebelum
production rollout. Seed diberi `needs_business_review` untuk rate yang satuannya perlu validasi.

## Scope lanjutan

23B memakai route lama sebagai baseline itinerary, 23C menambah master rate, dan 23D–23G
melanjutkan workflow, settlement, histori, dan UAT. Tidak ada data produksi yang dihapus.


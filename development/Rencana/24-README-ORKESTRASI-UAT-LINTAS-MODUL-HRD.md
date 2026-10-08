# Rencana 24 — UAT Lintas Modul HRD melalui Interface

Status: **IN PROGRESS — 24A sampai 24F sudah dieksekusi**

Tujuan rangkaian ini adalah menguji alur nyata dari sudut pandang karyawan dan reviewer pada
absensi, lembur, izin/cuti, perjalanan dinas, dan settlement. Pengujian dilakukan dengan
`agent-browser`, bukan pemanggilan API atau penulisan database langsung. Data UAT diberi marker
yang mudah dikenali dan **tidak dibersihkan**, sesuai permintaan pemilik aplikasi.

Progress eksekusi: 24A selesai, 24B dan 24C partial karena keterbatasan device/attendance,
24D selesai, 24E selesai dengan catatan workflow settlement satu tahap, dan 24F menunggu regresi.

## Urutan rencana

```text
24A fondasi actor, data, permission, dan bukti
  -> 24B absensi: karyawan check-in/out -> admin review validitas
  -> 24C lembur: karyawan submit -> management review dan aturan
  -> 24D izin/cuti: karyawan submit -> admin/ketua validasi
  -> 24E dinas: karyawan submit -> admin -> bendahara -> ketua -> settlement
  -> 24F regresi lintas modul, permission, audit, UI/UX, dan handoff
```

Setiap tahap boleh menyelesaikan defect yang ditemukan, tetapi tahap berikutnya tidak boleh
menyamarkan defect tahap sebelumnya. Status, bukti browser, dan keputusan input dicatat pada
file tahapnya.

## Role yang diuji

| Actor | Tanggung jawab uji |
|---|---|
| Karyawan | Membuat absensi, lembur, izin/cuti, dinas, itinerary, settlement, komentar, dan melihat histori |
| Admin/HRD | Management absensi, aturan, review, koreksi scoped, approval tahap pertama, dan audit |
| Bendahara | Review nominal/settlement serta keputusan tahap keuangan bila tersedia pada assignment |
| Ketua | Approval akhir izin/cuti/dinas/settlement sesuai workflow aktif |

Simulasi role menggunakan interface `Login as` dari admin atau akun demo yang sudah disediakan.
Jika role/assignment tidak tersedia, jangan membuat bypass; tulis kebutuhan input di Markdown.

## Kontrak bukti setiap action

```text
precondition -> interaction -> request method/status/content-type
-> loading/validation/feedback -> state DOM -> refresh persistence
-> negative/denied path -> screenshot -> result
```

Bukti visual hanya pelengkap. Mutasi harus tampak selesai di interface dan tetap ada setelah
refresh. Semua tabel interaktif harus tetap DataTables dengan `w-100`, tidak overflow pada
desktop/mobile, dan tidak menampilkan error SQL, path, token, atau envelope JSON pada halaman HTML.

## Kebijakan data

- Marker baru memakai `UAT-24-<timestamp>` pada nama/catatan yang terlihat user.
- Data transaksi, approval, attachment, audit, dan settlement tidak dihapus.
- Jangan mengubah data payroll final atau data production hanya demi memperoleh status hijau.
- Bila harus memilih nilai bisnis yang belum ditentukan, buat `development/Rencana/24-INPUT-REVIEW.md`
  sebelum mutasi tersebut dan hentikan hanya action yang bergantung pada input itu.

## Definition of done rangkaian

- Semua stage 24B–24E memiliki bukti dari role pengaju dan reviewer yang relevan.
- Jalur sukses, return/revise, invalid, denied, persistence, dan audit diuji.
- Defect yang dapat diperbaiki di scope langsung diselesaikan dan dites ulang.
- Defect yang membutuhkan keputusan bisnis atau akun khusus terdokumentasi sebagai input review.
- Full PHPUnit, contract checks, `git diff --check`, dan `graphify update .` selesai.

`agy: not used — temporary direct-execution policy`.

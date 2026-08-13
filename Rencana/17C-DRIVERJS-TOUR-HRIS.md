# 17C — Tour HRIS dan ESS

Status: **deklarasi katalog, target utama, dan smoke test HRIS lulus pada 13 Agustus 2026**.

## Hasil akhir dan acceptance criteria

Tambahkan deklarasi tour untuk Dashboard, Karyawan, Absensi, Cuti/Izin, Lembur, Perjalanan Dinas,
Settlement, Approval, Payroll, Reporting, Notifikasi, ESS, Organisasi, dan Role/Akses bila route
tersedia. Tour menjelaskan persiapan kamera/GPS, check-in/out, pengajuan, approval, payroll draft,
filter, dan export. Tour tidak mengubah endpoint, formula, permission, workflow, kamera, GPS,
validasi, atau response type.

## Depends, query, ownership

Depends on `17B`. Jalankan `graphify query "manifest route view HRIS ESS tour action" --budget 4000`.
Baca module manifest dan view terkait maksimal 8–12 file. Owned paths: katalog tour dan atribut
tour pada view HRIS yang relevan. Jangan mengubah controller/service/layout manager.

## Kegagalan dan keamanan

Route tanpa target tetap tampil tanpa tour rusak. Selector harus stabil dan tidak berisi data user.
Tour action tidak boleh men-submit form otomatis. Akses hanya menampilkan target yang memang dirender
oleh permission akun.

## Verifikasi dan handoff

Gunakan Admin, karyawan non-anggota, dan sesi anggota koperasi terpisah; cek desktop/mobile,
camera/GPS panel tetap bekerja, console bersih, dan endpoint HTML/API tidak berubah. Browser scope:
`kjppt-preprod-17c-hris-tours`.

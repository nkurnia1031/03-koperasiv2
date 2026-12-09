"""Build editable HyperFrames projects for the HRIS guide catalog."""

from __future__ import annotations

import argparse
import html
import json
import re
import shutil
import subprocess
from pathlib import Path
from typing import Any


ROOT = Path(__file__).resolve().parents[3]
EDGE_TTS = Path("/tmp/hrd-guide-audio-tools/bin/edge-tts")
GSAP = Path("/root/.npm/_npx/a92f3e21dff93426/node_modules/hyperframes/dist/vendor/npm/gsap@3.15.0/dist/gsap.min.js")
VOICE = "id-ID-GadisNeural"
RATE = "+8%"
BGM_INTENT = "gentle unobtrusive modern corporate tutorial background, instrumental only, no vocals, soft warm tones, steady slow pulse"


def scene(screen: str, narration: str, path: str, access: str, mode: str = "desktop") -> dict[str, str]:
    return {"screen": screen, "narration": narration, "path": path, "access": access, "mode": mode}


GUIDES: list[dict[str, Any]] = [
    {
        "id": "hrd-dashboard", "project": "panduan-hrd-dashboard", "output": "assets/guides/hrd-dashboard/panduan-hrd-dashboard.mp4",
        "title": "Workspace dan Panduan HRIS", "route": "HRD-Dashboard", "access": "hrd.workspace.access",
        "scenes": [
            scene("assets/guides/hrd-dashboard/01-buka-hris.desktop.png", "Setelah masuk ke HRIS, periksa ringkasan dan kartu fitur yang tersedia untuk akun Anda.", "Workspace HRIS › Dashboard HRD", "hrd.workspace.access"),
            scene("assets/guides/hrd-dashboard/03-pilih-modul.desktop.png", "Pilih modul dari kartu, atau gunakan sidebar untuk membuka fitur yang ingin dikerjakan.", "Dashboard HRD › Kartu modul / Sidebar", "Grant modul menentukan menu yang tampil"),
            scene("assets/guides/hrd-dashboard/04-panduan.desktop.png", "Untuk bantuan, buka Panduan di sidebar lalu cari judul atau pilih kategori.", "Sidebar HRIS › Panduan", "hrd.guide.view"),
            scene("development/test-results/hrd-guide-v5/raw/guide/hrd-dashboard-guide-detail.desktop.png", "Pilih Buka panduan pada kartu untuk melihat langkah, screenshot, dan video sesuai fitur.", "Panduan › Kartu › Buka panduan", "hrd.guide.view"),
        ],
    },
    {
        "id": "hrd-master-data", "project": "panduan-hrd-master-data", "output": "assets/guides/hrd-master-data/panduan-master-data-organisasi.mp4",
        "title": "Master Data dan Organisasi", "route": "HRD-Organisasi", "access": "hrd.master.view",
        "scenes": [
            scene("assets/guides/hrd-master-data/01-organisasi.desktop.png", "Buka Organisasi dari sidebar untuk membaca departemen, jabatan, grade, lokasi, jadwal, dan kebijakan.", "Sidebar HRIS › Organisasi", "hrd.master.view; MasterData-Index adalah alias"),
            scene("assets/guides/hrd-master-data/02-data-karyawan.desktop.png", "Pilih Karyawan di sidebar untuk mencari profil; Tambah Karyawan memerlukan izin kelola.", "Sidebar HRIS › Karyawan › Tambah Karyawan", "Daftar: hrd.employee.view; ubah: hrd.employee.manage"),
            scene("assets/guides/hrd-master-data/03-komponen-gaji.desktop.png", "Buka Komponen Gaji di sidebar, atau pilih Atur Komponen Gaji dari halaman Payroll.", "Sidebar › Komponen Gaji / Payroll › Atur Komponen", "Baca: hrd.payroll.component.view; assign: hrd.payroll.component.assign"),
            scene("assets/guides/hrd-master-data/04-dokumen-karyawan.desktop.png", "Pilih Dokumen Karyawan dari sidebar untuk melihat dokumen yang diterbitkan bagi karyawan.", "Sidebar HRIS › Dokumen Karyawan", "hrd.employee.manage; unggah mengikuti grant kelola"),
        ],
    },
    {
        "id": "hrd-employee-create", "project": "panduan-hrd-karyawan", "output": "assets/guides/hrd-employee-create/panduan-karyawan.mp4",
        "title": "Menambahkan Karyawan", "route": "HRD-Karyawan", "access": "hrd.employee.view + hrd.employee.manage",
        "scenes": [
            scene("assets/guides/hrd-employee-create/01-daftar-karyawan.desktop.png", "Dari sidebar HRIS, buka Karyawan lalu pilih Tambah Karyawan.", "Sidebar HRIS › Karyawan › Tambah Karyawan", "Daftar: hrd.employee.view; tambah: hrd.employee.manage"),
            scene("assets/guides/hrd-employee-create/02-sumber-akun-dan-identitas.desktop.png", "Pilih buat akun non-anggota atau tautkan akun lama, lalu isi identitas wajib.", "Form Tambah Karyawan › Sumber akun dan identitas", "Akun baru memerlukan password sementara"),
            scene("assets/guides/hrd-employee-create/03-data-kerja-organisasi-dan-gaji.desktop.png", "Lengkapi data kerja, organisasi, jadwal, BPJS, dan rekening sesuai berkas yang disetujui.", "Form Tambah Karyawan › Data kerja dan organisasi", "Komponen gaji dikelola terpisah"),
            scene("assets/guides/hrd-employee-create/04-simpan-karyawan.desktop.png", "Tinjau kolom wajib lalu simpan satu kali; Kelola gaji tersedia dari Aksi setelah akun tercatat.", "Form › Simpan Karyawan › Aksi baris › Kelola gaji", "Simpan perlu hrd.employee.manage; gaji perlu hrd.payroll.component.assign"),
        ],
    },
    {
        "id": "hrd-login-as", "project": "panduan-hrd-login-as", "output": "assets/guides/hrd-login-as/panduan-login-sebagai-karyawan.mp4",
        "title": "Mode Uji Coba sebagai Karyawan", "route": "HRD-Karyawan", "access": "hrd.employee.manage + feature flag",
        "scenes": [
            scene("assets/guides/hrd-login-as/01-cari-karyawan-tabel.desktop.png", "Dari sidebar buka Karyawan, cari akun aktif, lalu buka Aksi pada baris yang diizinkan.", "Sidebar HRIS › Karyawan › Aksi", "hrd.employee.manage; development atau HRD_IMPERSONATION_ENABLED"),
            scene("assets/guides/hrd-login-as/02-banner-mode-uji-coba.desktop.png", "Pilih Login sebagai karyawan dan baca konfirmasi bahwa OTP dilewati serta sesi Admin disimpan.", "Aksi › Login sebagai karyawan › Konfirmasi browser", "Target tertentu dilindungi; gunakan hanya untuk uji coba"),
            scene("assets/guides/hrd-login-as/03-kembali-ke-admin.desktop.png", "Akhiri mode uji coba melalui tombol Kembali ke Admin pada banner kuning.", "Banner Mode uji coba › Kembali ke Admin", "Akun utama dipulihkan tanpa mengubah password atau role"),
        ],
    },
    {
        "id": "hrd-attendance", "project": "panduan-hrd-absensi", "output": "assets/guides/hrd-attendance/panduan-absensi.mp4",
        "title": "Absensi dengan Kamera dan Lokasi", "route": "HRD-Absensi", "access": "hrd.attendance.self",
        "scenes": [
            scene("assets/guides/hrd-attendance/01-buka-absensi.desktop.png", "Buka Absensi dari sidebar HRIS di desktop atau navigasi bawah di mobile.", "Sidebar / Navigasi bawah › Absensi", "Akun karyawan aktif dengan hrd.attendance.self"),
            scene("assets/guides/hrd-attendance/02-izin-kamera.desktop.png", "Izinkan kamera dan lokasi pada setelan situs, lalu muat ulang jika browser pernah menolak izin.", "Halaman Absensi › Izin kamera dan lokasi browser", "Tanpa izin, kontrol absensi tetap nonaktif"),
            scene("assets/guides/hrd-attendance/04-periksa-kamera-lokasi.desktop.png", "Pastikan status Kamera siap dan Lokasi siap sebelum mengirim absensi.", "Halaman Absensi › Status kamera dan lokasi", "Tombol aktif mengikuti pemeriksaan aplikasi"),
            scene("assets/guides/hrd-attendance/06-pilih-jenis-absensi.desktop.png", "Pilih tombol gabungan Absen Masuk atau Absen Pulang satu kali sesuai status hari ini.", "Halaman Absensi › Ambil Foto & Absen Masuk / Pulang", "Aksi langsung mengambil foto dan mengirim data"),
            scene("assets/guides/hrd-attendance/08-riwayat-absensi.desktop.png", "Sesudah respons muncul, periksa status hari ini dan riwayat pada desktop.", "Halaman Absensi › Status hari ini / Riwayat Absensi", "Capture panduan tidak mengirim record; kamera dan lokasi stage sintetis"),
        ],
    },
    {
        "id": "hrd-ess", "project": "panduan-hrd-ess", "output": "assets/guides/hrd-ess/panduan-layanan-karyawan.mp4",
        "title": "Layanan Karyawan", "route": "HRD-ESS", "access": "hrd.ess.self",
        "scenes": [
            scene("assets/guides/hrd-ess/01-beranda-saya.desktop.png", "Buka Beranda Saya dari sidebar; di mobile gunakan Beranda pada navigasi bawah atau menu lengkap.", "Sidebar / Navigasi bawah › Beranda Saya", "hrd.ess.self dan profil karyawan aktif"),
            scene("assets/guides/hrd-ess/02-profil-saya.desktop.png", "Pilih Profil Saya dari sidebar untuk meninjau data pribadi milik akun sendiri.", "Sidebar HRIS › Profil Saya", "hrd.ess.self; simpan hanya setelah memeriksa perubahan"),
            scene("assets/guides/hrd-ess/03-unduhan-saya.desktop.png", "Pilih Unduhan Saya untuk membuka dokumen yang sudah diterbitkan bagi akun Anda.", "Sidebar HRIS › Unduhan Saya", "hrd.ess.self; halaman capture belum memiliki dokumen"),
            scene("assets/guides/hrd-ess/04-cuti-dan-izin.desktop.png", "Dari kartu cepat atau sidebar buka Cuti, Lembur, Dinas, dan Absensi sesuai izin tiap modul.", "Beranda Saya › Kartu cepat / Sidebar HRIS", "Setiap modul memeriksa grant self-service masing-masing"),
        ],
    },
    {
        "id": "hrd-leave", "project": "panduan-hrd-cuti-izin", "output": "assets/guides/hrd-leave/panduan-cuti-izin.mp4",
        "title": "Cuti dan Izin", "route": "HRD-Leave", "access": "hrd.leave.self",
        "scenes": [
            scene("assets/guides/hrd-leave/01-saldo-dan-ajukan.desktop.png", "Dari sidebar HRIS buka Cuti dan Izin, tinjau saldo, lalu pilih Ajukan Cuti atau Ajukan Izin.", "Sidebar HRIS › Cuti & Izin › Ajukan Cuti / Ajukan Izin", "Pengajuan sendiri: hrd.leave.self"),
            scene("assets/guides/hrd-leave/02-jenis-dan-tanggal.desktop.png", "Pilih jenis cuti dan isi tanggal mulai serta tanggal selesai pada formulir.", "Form Ajukan Cuti › Jenis dan tanggal", "Jenis izin mengikuti kebijakan yang tersedia"),
            scene("assets/guides/hrd-leave/03-alasan-lampiran-estimasi.desktop.png", "Isi alasan dan lampirkan bukti jika diminta sebelum memilih Kirim Pengajuan.", "Form Ajukan Cuti › Alasan dan lampiran", "Periksa estimasi dan format file; kirim akan membuat pengajuan"),
            scene("assets/guides/hrd-leave/04-riwayat-dan-status.desktop.png", "Pantau status dari Riwayat Cuti dan Izin setelah keputusan atasan tercatat.", "Cuti & Izin › Riwayat Cuti / Riwayat Izin", "Pembatalan atau edit hanya jika tombol tersedia"),
            scene("development/test-results/hrd-guide-v5/raw/routes/HRD-Leave-Management/desktop.png", "Admin membuka Manajemen Cuti dan Izin dari sidebar untuk meninjau kebijakan serta pengajuan.", "Sidebar HRIS › Manajemen Cuti & Izin", "hrd.leave.manage"),
        ],
    },
    {
        "id": "hrd-overtime", "project": "panduan-lembur", "output": "assets/guides/hrd-overtime/panduan-lembur.mp4",
        "title": "Pengajuan dan Pengelolaan Lembur", "route": "HRD-Overtime", "access": "hrd.overtime.self / hrd.overtime.manage",
        "scenes": [
            scene("assets/guides/hrd-overtime/01-perintah-dan-ajukan-lembur.desktop.png", "Dari sidebar HRIS buka Lembur lalu pilih Ajukan Lembur.", "Sidebar HRIS › Lembur › Ajukan Lembur", "Pengajuan sendiri: hrd.overtime.self"),
            scene("assets/guides/hrd-overtime/02-pilih-perintah-dan-jadwal.desktop.png", "Isi tanggal kerja, jam mulai, dan jam selesai tanpa mencari surat perintah lembur.", "Form Ajukan Lembur › Tanggal dan jam", "Bukti absensi hari yang sama dapat menjadi referensi"),
            scene("assets/guides/hrd-overtime/03-lengkapi-uraian-dan-alasan.desktop.png", "Pilih justifikasi yang sesuai dan jelaskan jenis pekerjaan sebelum mengirim.", "Form Ajukan Lembur › Jenis pekerjaan dan justifikasi", "Periksa rentang jam sebelum memilih Kirim Pengajuan"),
            scene("assets/guides/hrd-overtime/04-kirim-dan-pantau-status.desktop.png", "Pantau status dari Riwayat Pengajuan sesudah pengajuan dikirim.", "Lembur › Riwayat Pengajuan", "Keputusan mengikuti tahap approval yang ditugaskan"),
            scene("development/test-results/hrd-guide-v5/raw/routes/HRD-Overtime-Management/desktop.png", "Admin membuka Manajemen Lembur dari sidebar untuk memeriksa antrean dan rekap.", "Sidebar HRIS › Manajemen Lembur", "hrd.overtime.manage; recap route adalah alias"),
        ],
    },
    {
        "id": "hrd-business-trip", "project": "panduan-perjalanan-dinas", "output": "assets/guides/hrd-business-trip/panduan-perjalanan-dinas.mp4",
        "title": "Perjalanan Dinas dan Settlement", "route": "HRD-BusinessTrip", "access": "hrd.trip.self / hrd.trip.review",
        "scenes": [
            scene("assets/guides/hrd-business-trip/01-ajukan-dinas.desktop.png", "Dari sidebar buka Perjalanan Dinas, lalu pilih Ajukan perjalanan.", "Sidebar HRIS › Perjalanan Dinas › Ajukan perjalanan", "Pengajuan sendiri: hrd.trip.self"),
            scene("assets/guides/hrd-business-trip/02-formulir-tugas-dan-tujuan.desktop.png", "Isi nama tugas, tanggal perjalanan, maksud dinas, dan lokasi tujuan utama.", "Form perjalanan › Nama, tanggal, tujuan", "Estimasi biaya mengikuti tanggal dan kebijakan SK"),
            scene("assets/guides/hrd-business-trip/03-transportasi-hotel-dokumen.desktop.png", "Lengkapi rencana transportasi, hotel, itinerary, dan dokumen pendukung.", "Form perjalanan › Transportasi, hotel, itinerary, dokumen", "Kirim untuk approval hanya setelah data diperiksa"),
            scene("assets/guides/hrd-business-trip/05-klaim-settlement-biaya.desktop.png", "Sesudah status memenuhi syarat, buka tab Klaim Reimburse Dinas dan pilih Isi Klaim.", "Perjalanan Dinas › Tab Klaim Reimburse Dinas › Isi Klaim", "Tersedia setelah status perjalanan memenuhi syarat"),
            scene("development/test-results/hrd-guide-v5/raw/guide/hrd-trip-management-settlement.desktop.png", "Reviewer membuka Management Dinas dan Settlement dari sidebar untuk meninjau deklarasi.", "Sidebar HRIS › Management Dinas & Settlement › Detail / Settlement", "Review: hrd.trip.review; verifikasi: hrd.trip.verify"),
        ],
    },
    {
        "id": "hrd-business-trip-reimburse", "project": "panduan-dinas-reimburse", "output": "assets/guides/hrd-business-trip-reimburse/panduan-dinas-reimburse.mp4",
        "title": "Pembayaran Reimbursement Dinas", "route": "HRD-BusinessTrip-Reimbursements", "access": "hrd.trip.reimbursement.view / .pay",
        "scenes": [
            scene("assets/guides/hrd-business-trip-reimburse/01-temukan-menu-pembayaran.desktop.png", "Desktop membuka pembayaran reimbursement langsung dari sidebar HRIS.", "Sidebar HRIS › Pembayaran Reimbursement", "hrd.trip.reimbursement.view; entry mengikuti grant route"),
            scene("development/test-results/hrd-guide-v5/raw/auditor/reimbursements-mobile-menu-open.png", "Di mobile ketuk Menu pada navigasi bawah untuk membuka daftar menu, lalu pilih Pembayaran Reimbursement.", "Navigasi bawah › Menu › Pembayaran Reimbursement", "Jalur header Management perlu hrd.trip.review dan izin baca", "mobile"),
            scene("assets/guides/hrd-business-trip-reimburse/02-buka-daftar-pembayaran.desktop.png", "Pada halaman pembayaran, gunakan filter status lalu periksa daftar yang sudah diverifikasi.", "Pembayaran Reimbursement › Status pembayaran › Tampilkan", "Hanya klaim terverifikasi dengan nominal reimbursement masuk daftar"),
            scene("assets/guides/hrd-business-trip-reimburse/03-periksa-akses-baca.desktop.png", "Bendahara, Ketua, dan Auditor default dapat membaca; Ketua dan Auditor bersifat baca saja.", "Halaman Pembayaran Reimbursement › Status dan bukti", "Default view: Bendahara, Ketua, Auditor; grant lain dinilai terpisah"),
            scene("development/test-results/hrd-guide-v5/raw/bendahara/reimbursements-desktop.png", "Pencatatan butuh izin bayar dan baris eligible; daftar capture kosong sehingga tombol catat tidak tampak.", "Halaman Pembayaran Reimbursement › Aksi pada baris eligible", "Default pay: Bendahara dan super_admin; payroll_admin tidak otomatis", "desktop"),
        ],
    },
    {
        "id": "hrd-payroll-workflow", "project": "panduan-payroll", "output": "assets/guides/hrd-payroll-workflow/panduan-payroll.mp4",
        "title": "Alur Payroll dari Draft ke Pembayaran", "route": "HRD-Payroll", "access": "hrd.payroll.prepare / review / release / payment",
        "scenes": [
            scene("development/test-results/hrd-guide-v5/raw/routes/HRD-Payroll/desktop.png", "Buka Payroll dari sidebar untuk memeriksa periode draft, kalender, dan komponen gaji.", "Sidebar HRIS › Payroll", "Siapkan draft: hrd.payroll.prepare"),
            scene("development/test-results/hrd-guide-v5/raw/routes/HRD-Payroll-Review/desktop.png", "Dari Payroll pilih Buka Review atau Review pada baris periode untuk memeriksa blocker dan snapshot.", "Payroll › Buka Review / Baris periode › Review", "hrd.payroll.review"),
            scene("development/test-results/hrd-guide-v5/raw/routes/HRD-Approval/desktop.png", "Setelah diajukan dari Review, approver membuka sidebar Approval, pilih Detail pada tugas yang ditugaskan, lalu tinjau sebelum memutuskan.", "Review › Ajukan Persetujuan → Sidebar HRIS › Approval › Detail", "hrd.approval.inbox; keputusan mengikuti tahap approver aktif"),
            scene("development/test-results/hrd-guide-v5/raw/routes/HRD-Payroll-Release-Gate/desktop.png", "Dari Payroll buka Gate Produksi untuk memeriksa kesiapan; halaman ini tidak mengaktifkan finalisasi.", "Payroll › Gate Produksi", "hrd.payroll.release.view; gate tetap fail-closed"),
            scene("development/test-results/hrd-guide-v5/raw/routes/HRD-Payroll-Payments/desktop.png", "Pemegang izin membuka Pembayaran Payroll dari sidebar, Payroll, atau tautan pada slip final.", "Sidebar HRIS › Pembayaran Payroll / Payroll › Pembayaran / Slip final › Pembayaran", "hrd.payroll.payment.view; tidak ada pembayaran di capture"),
            scene("assets/guides/hrd-payroll-workflow/06-slip-gaji-saya.mobile.png", "Akun dengan izin hrd.payroll.self membuka Menu di navigasi bawah, memilih Slip Gaji Saya, lalu melihat slip pada periode final yang tersedia.", "Navigasi bawah › Menu › Slip Gaji Saya › Lihat Slip", "hrd.payroll.self; capture Admin staging tanpa periode final", "mobile"),
            scene("assets/guides/hrd-payroll-workflow/07-aturan-pph21.desktop.png", "Pemegang izin membuka Aturan PPh21 dari sidebar atau Komponen Gaji, tab Pajak, lalu Kelola aturan PPh21.", "Sidebar HRIS › Aturan PPh21 / Komponen Gaji › Pajak › Kelola aturan PPh21", "hrd.payroll.tax.view; aturan tidak diubah"),
        ],
    },
    {
        "id": "hrd-payroll-calendar", "project": "panduan-payroll-kalender", "output": "assets/guides/hrd-payroll-calendar/panduan-kalender-payroll.mp4",
        "title": "Kalender Payroll", "route": "HRD-Payroll-Calendar", "access": "hrd.payroll.prepare",
        "scenes": [
            scene("assets/guides/hrd-payroll-calendar/01-buka-kalender-payroll.desktop.png", "Dari halaman Payroll pilih Kelola Kalender Payroll untuk membuka hari kerja dan libur.", "Sidebar Payroll › Kelola Kalender Payroll", "hrd.payroll.prepare"),
            scene("assets/guides/hrd-payroll-calendar/02-ambil-pembaruan.desktop.png", "Pilih Ambil Pembaruan untuk memuat daftar hari libur nasional ke kalender lokal.", "Kalender Payroll › Ambil Pembaruan", "Perubahan kalender tidak langsung menghitung payroll"),
            scene("assets/guides/hrd-payroll-calendar/03-periksa-hasil.desktop.png", "Periksa tanggal, jenis, sumber, dan status sebelum memakai kalender untuk periode payroll.", "Kalender Payroll › Tabel hari libur", "Verifikasi tanggal resmi sebelum hitung draft"),
            scene("assets/guides/hrd-payroll-calendar/04-tambah-atau-ubah-tanggal.desktop.png", "Gunakan Tambah atau Ubah Tanggal dan tulis alasan jika perlu koreksi manual.", "Kalender Payroll › Tambah / Ubah Tanggal", "Simpan perubahan hanya setelah pemeriksaan"),
        ],
    },
    {
        "id": "hrd-reporting", "project": "panduan-hrd-laporan", "output": "assets/guides/hrd-reporting/panduan-laporan-hrd.mp4",
        "title": "Dashboard dan Laporan HRD", "route": "HRD-Reporting", "access": "hrd.dashboard.view",
        "scenes": [
            scene("assets/guides/hrd-reporting/01-ringkasan-hrd.desktop.png", "Dari sidebar HRIS buka Dashboard dan Laporan untuk membaca ringkasan operasional.", "Sidebar HRIS › Dashboard & Laporan", "hrd.dashboard.view"),
            scene("assets/guides/hrd-reporting/02-filter-laporan.desktop.png", "Atur tanggal mulai dan selesai lalu pilih Tampilkan untuk memuat hasil laporan.", "Dashboard & Laporan › Filter tanggal › Tampilkan", "State tabel bergantung pada data rentang terpilih"),
            scene("assets/guides/hrd-reporting/03-hasil-laporan.desktop.png", "Periksa periode dan baris hasil, lalu pilih Download Excel bila tersedia.", "Dashboard & Laporan › Tabel › Download Excel", "Unduhan mengikuti hasil dan permission akun"),
        ],
    },
    {
        "id": "hrd-approval-notifications", "project": "panduan-hrd-approval-notifikasi", "output": "assets/guides/hrd-approval-notifications/panduan-approval-notifikasi.mp4",
        "title": "Approval dan Notifikasi", "route": "HRD-Approval", "access": "hrd.approval.inbox / hrd.notification.view",
        "scenes": [
            scene("assets/guides/hrd-approval-notifications/01-inbox-approval.desktop.png", "Pilih Approval pada sidebar untuk membuka Inbox dengan permohonan yang menunggu Anda.", "Sidebar HRIS › Approval", "hrd.approval.inbox; daftar mengikuti penugasan approver"),
            scene("assets/guides/hrd-approval-notifications/02-keputusan-permohonan.desktop.png", "Buka detail, periksa tahap dan bukti, lalu bertindak hanya jika Anda approver yang ditugaskan.", "Approval › Baris permohonan › Detail / Tindakan", "Setujui, kembalikan, atau tolak mengubah status"),
            scene("assets/guides/hrd-approval-notifications/03-notifikasi.desktop.png", "Pilih Notifikasi di sidebar atau Lihat semua dari Beranda Saya untuk membaca riwayat.", "Sidebar HRIS › Notifikasi / Beranda Saya › Lihat semua", "hrd.notification.view"),
        ],
    },
    {
        "id": "hrd-access-roles", "project": "panduan-hrd-role-akses", "output": "assets/guides/hrd-access-roles/panduan-role-akses.mp4",
        "title": "Role dan Akses HRD", "route": "Access-Role", "access": "access.role.view; create: access.role.manage",
        "scenes": [
            scene("assets/guides/hrd-access-roles/01-menu-role-akses.desktop.png", "Ketuk Menu untuk membuka daftar pada mobile, atau pilih Role dan Akses di sidebar HRIS desktop.", "Menu mobile / Sidebar HRIS › Role & Akses", "access.role.view"),
            scene("assets/guides/hrd-access-roles/02-pilih-role.desktop.png", "Pilih tab HRIS untuk melihat daftar role, lalu buka role yang ingin Anda periksa.", "Role & Akses › Tab HRIS › Pilih role", "access.role.view; daftar HRIS menampilkan role bawaan"),
            scene("assets/guides/hrd-access-roles/03-permission-aktif.desktop.png", "Periksa kelompok izin dan tingkat aksesnya; role sistem terlindungi, sedangkan perubahan perlu hak kelola role.", "Role & Akses › Detail role › Izin menu dan tindakan", "access.role.manage untuk perubahan; video hanya membaca detail"),
        ],
    },
]


def run(command: list[str]) -> str:
    result = subprocess.run(command, check=True, text=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    return result.stdout.strip()


def time_seconds(value: str) -> float:
    value = value.replace(",", ".")
    hh, mm, ss = value.split(":")
    return int(hh) * 3600 + int(mm) * 60 + float(ss)


def parse_subtitles(path: Path) -> list[dict[str, Any]]:
    content = path.read_text(encoding="utf-8-sig")
    matches = re.findall(r"(\d{2}:\d{2}:\d{2}[,.]\d{3})\s*-->\s*(\d{2}:\d{2}:\d{2}[,.]\d{3})\s*\n([^\n]+)", content)
    return [{"start": time_seconds(start), "end": time_seconds(end), "text": text.strip()} for start, end, text in matches]


def ffprobe_duration(path: Path) -> float:
    value = run(["ffprobe", "-v", "error", "-show_entries", "format=duration", "-of", "default=noprint_wrappers=1:nokey=1", str(path)])
    return float(value)


def build_storylines(guide: dict[str, Any]) -> str:
    return f"""# Storylines — {guide['title']}\n\n""" + """## Recommendation — follow the task from entry point to a verifiable state\nThe viewer starts on the actual HRIS page where the work begins, follows the visible navigation path, and ends on the state that confirms where to continue. A role badge names the relevant grant while the screenshot remains the unmodified application capture.\n\nFirst two seconds: show the actual page and its entry point, with the guide title and route breadcrumb already visible.\nBeats: starting page → click path → role gate → actual working screen → next state or safe stopping point.\nLook: exact staging screenshot pixels on a quiet KJPPT teal canvas, with one orange route accent and high contrast captions.\nSound: Indonesian voiceover and active word captions over a low, instrumental corporate bed; no click effect because no cursor action is shown.\n\n## Alternative B — role gate first\nOpen on the permission badge, then reveal the same actual page and show which actions the role may see. End at the next authorized action.\n\nFirst two seconds: show the access label beside the real page.\nBeats: role → page access → available action → role boundary.\nLook: UI screenshot foreground with minimal permission overlay.\nSound: voiceover and calm music; no synthetic interface sounds.\n\n## Alternative C — find the page\nStart from the HRIS workspace and follow the real menu or tab to the target page. End on the page's empty, ready, or review state.\n\nFirst two seconds: show the real workspace and the menu entry that starts the journey.\nBeats: workspace → menu or tab → page → role-aware next step.\nLook: actual screen captures in a route-led sequence.\nSound: voiceover over a steady low music bed.\n"""


def build_spec(guide: dict[str, Any], duration: float) -> str:
    return f"""# SPEC — {guide['title']}\n\n- Storyline: follow the task from entry point to verifiable state.\n- Canvas: 1920×1080, 30 fps, duration {duration:.2f} seconds.\n- Source: {len(guide['scenes'])} browser screenshots from current local synthetic staging; no HTML recreation of app content.\n- Narration: {VOICE}, Indonesian, speed {RATE}; subtitles split into active word chunks from Edge TTS cue timing.\n- Music: catalog track resolved by HyperFrames media-use, no vocals, mixed below voice; no click SFX because no real cursor action is shown.\n- Visual: screenshot unchanged, native captured dimensions, no color grade; route breadcrumb and permission label stay outside the app capture.\n- Access context: {guide['access']}.\n- Safety: no form submissions, payment records, approvals, attendance writes, or production data.\n\nBANNED: mock UI, drawn application controls, fabricated button states, route instructions without a visible entry point, unauthorized role claims, title-card-only opening, logo dock, generic glow, decorative three-card rows, repeated slide entrance.\n"""


def build_html(guide: dict[str, Any], cues: list[dict[str, Any]], duration: float, voiceover_duration: float) -> tuple[str, list[dict[str, Any]]]:
    visual_starts = [0.0]
    visual_starts.extend(max(0.0, float(cue["start"]) - 0.12) for cue in cues[1:])
    project_scenes: list[dict[str, Any]] = []
    blocks: list[str] = []
    animations: list[str] = []

    for index, (item, cue, start) in enumerate(zip(guide["scenes"], cues, visual_starts), start=1):
        end = visual_starts[index] if index < len(visual_starts) else duration
        span = max(1.0, end - start)
        sid = f"scene-{index:02d}"
        image_path = f"assets/screens/{sid}.png"
        mobile = item.get("mode") == "mobile"
        image_style = "mobile-screen" if mobile else "desktop-screen"
        path_text = html.escape(item["path"])
        access_text = html.escape(item["access"])
        words = re.findall(r"\S+", cue["text"])
        char_total = max(1, sum(len(word) for word in words))
        offsets: list[tuple[float, float]] = []
        cursor = 0
        cue_span = max(0.25, float(cue["end"]) - float(cue["start"]))
        for word in words:
            word_start = cue["start"] + cue_span * cursor / char_total
            cursor += len(word)
            word_end = cue["start"] + cue_span * cursor / char_total
            offsets.append((word_start, word_end))
        caption_markup = " ".join(f'<span id="{sid}-w{word_index}" class="word">{html.escape(word)}</span>' for word_index, word in enumerate(words))
        blocks.append(f'''<section id="{sid}" class="clip scene" data-start="{start:.3f}" data-duration="{span:.3f}" data-track-index="1" data-layout-allow-overlap>
  <div id="{sid}-shot" class="shot-wrap"><img id="{sid}-screen" class="screen {image_style}" src="{image_path}" alt="{html.escape(item['narration'])}" /></div>
  <div class="route-label">{path_text}</div>
  <div class="access-label">Akses: {access_text}</div>
  <div id="{sid}-caption" class="caption-box"><span class="caption-title">PANDUAN HRIS</span><span class="caption-words">{caption_markup}</span></div>
</section>''')
        # Three different camera moves keep the tutorial grounded in the screen detail.
        move = index % 3
        if move == 1:
            from_state = "{scale: 1.025, x: 0, y: 8}"
        elif move == 2:
            from_state = "{scale: 1.018, x: -14, y: 0}"
        else:
            from_state = "{scale: 1.018, x: 14, y: -4}"
        animations.append(f'''tl.fromTo("#{sid}-shot", {from_state}, {{scale:1, x:0, y:0, duration:{min(span - 0.1, 2.4):.3f}, ease:"power1.out"}}, {start:.3f});''')
        animations.append(f'''tl.fromTo("#{sid}-caption", {{opacity:0, y:14}}, {{opacity:1, y:0, duration:0.18, ease:"power2.out"}}, {max(start, cue['start'] - 0.04):.3f});''')
        animations.append(f'''tl.to("#{sid}-caption", {{opacity:0, duration:0.12, ease:"power1.in"}}, {max(start, end - 0.12):.3f});''')
        for word_index, (word_start, word_end) in enumerate(offsets):
            wid = f"#{sid}-w{word_index}"
            animations.append(f'''tl.set("{wid}", {{backgroundColor:"#fde047", color:"#102a32"}}, {word_start:.3f});''')
            animations.append(f'''tl.set("{wid}", {{backgroundColor:"transparent", color:"#ffffff"}}, {max(word_start + 0.04, word_end):.3f});''')
        project_scenes.append({**item, "id": sid, "screen_asset": image_path, "start": round(start, 3), "end": round(end, 3), "subtitle": cue["text"], "cue_start": cue["start"], "cue_end": cue["end"], "words": [{"text": word, "start": round(a, 3), "end": round(b, 3)} for word, (a, b) in zip(words, offsets)]})

    total = len(guide["scenes"])
    timeline = "\n".join(animations)
    html_source = f'''<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=1920,height=1080" />
  <title>{html.escape(guide['title'])} — Panduan HRIS</title>
  <script src="assets/gsap.min.js"></script>
  <style>
    * {{ box-sizing:border-box; }}
    html, body {{ width:1920px; height:1080px; margin:0; overflow:hidden; background:#0b343b; color:#fff; font-family:Inter,Arial,sans-serif; }}
    #root {{ position:relative; width:1920px; height:1080px; overflow:hidden; background:#0b343b; }}
    .scene {{ position:absolute; inset:0; opacity:0; pointer-events:none; }}
    .shot-wrap {{ position:absolute; inset:0; transform-origin:50% 50%; overflow:hidden; }}
    .screen {{ position:absolute; display:block; object-fit:contain; max-width:none; max-height:none; }}
    .desktop-screen {{ left:240px; top:54px; width:1440px; height:900px; }}
    .mobile-screen {{ left:765px; top:72px; width:390px; height:844px; }}
    .route-label {{ position:absolute; left:78px; top:14px; max-width:1320px; min-height:34px; color:#f8fafc; font-size:26px; line-height:34px; font-weight:700; letter-spacing:.01em; }}
    .access-label {{ position:absolute; right:78px; top:14px; max-width:480px; padding:6px 13px; border-radius:9px; background:#f6c85f; color:#152c33; font-size:20px; line-height:26px; font-weight:750; text-align:center; }}
    .caption-box {{ position:absolute; left:210px; right:210px; bottom:20px; height:100px; padding:13px 24px; display:flex; flex-direction:column; justify-content:center; background:rgba(5,35,41,.96); border-left:6px solid #ed8b46; border-radius:10px; box-shadow:0 12px 35px rgba(0,0,0,.24); opacity:0; }}
    .caption-title {{ color:#83d7d3; font-size:15px; line-height:20px; font-weight:800; letter-spacing:.08em; }}
    .caption-words {{ display:flex; flex-wrap:wrap; gap:2px 7px; align-items:center; color:white; font-size:29px; line-height:38px; font-weight:750; }}
    .word {{ display:inline-block; padding:0 3px; border-radius:5px; }}
    audio {{ display:none; }}
  </style>
</head>
<body>
<div id="root" data-composition-id="main" data-start="0" data-duration="{duration:.3f}" data-width="1920" data-height="1080" data-fps="30">
  {''.join(blocks)}
  <audio id="voiceover" class="clip" data-start="0" data-duration="{voiceover_duration:.3f}" data-track-index="20" data-volume="1" src="assets/voiceover.wav"></audio>
  <audio id="music" class="clip" data-start="0" data-duration="{duration:.3f}" data-track-index="21" data-volume="0.14" data-fade-out="0.8" src="assets/music.wav"></audio>
</div>
<script>
  window.__timelines = window.__timelines || {{}};
  const tl = gsap.timeline({{paused:true}});
  tl.set(".scene", {{opacity:0}});
  tl.set("#scene-01", {{opacity:1}}, 0);
  {timeline}
  {''.join(f'tl.set("#scene-{i:02d}", {{opacity:1}}, {project_scenes[i-1]["start"]:.3f});' for i in range(2, total + 1))}
  {''.join(f'tl.set("#scene-{i:02d}", {{opacity:0}}, {project_scenes[i-1]["end"]:.3f});' for i in range(1, total + 1))}
  window.__timelines["main"] = tl;
</script>
</body>
</html>
'''
    return html_source, project_scenes


def prepare_projects() -> None:
    for guide in GUIDES:
        (ROOT / "development" / "videos" / guide["project"]).mkdir(parents=True, exist_ok=True)
        print(guide["project"])


def build_guide(guide: dict[str, Any]) -> dict[str, Any]:
    project = ROOT / "development" / "videos" / guide["project"]
    assets = project / "assets"
    screens_dir = assets / "screens"
    screens_dir.mkdir(parents=True, exist_ok=True)
    voice_mp3 = assets / "voiceover.mp3"
    subtitle_file = assets / "voiceover.vtt"
    voice_wav = assets / "voiceover.wav"
    bgm_source = project / ".media/audio/bgm/bgm_001.wav"
    if not bgm_source.exists():
        raise FileNotFoundError(f"Belum ada musik catalog di {bgm_source}; jalankan media-use resolve untuk project ini.")
    if not GSAP.exists():
        raise FileNotFoundError(f"GSAP lokal HyperFrames tidak ditemukan: {GSAP}")
    shutil.copy2(GSAP, assets / "gsap.min.js")
    shutil.copy2(bgm_source, assets / "music.wav")

    for index, item in enumerate(guide["scenes"], start=1):
        target = screens_dir / f"scene-{index:02d}.png"
        source = ROOT / item["screen"]
        if source.exists():
            shutil.copy2(source, target)
        elif not target.exists():
            raise FileNotFoundError(f"Screenshot source dan project asset tidak ada: {item['screen']}")
        item["screen_project_path"] = target.relative_to(project).as_posix()

    narration = "\n".join(item["narration"] for item in guide["scenes"])
    run([str(EDGE_TTS), "--voice", VOICE, f"--rate={RATE}", "--text", narration, "--write-media", str(voice_mp3), "--write-subtitles", str(subtitle_file)])
    cues = parse_subtitles(subtitle_file)
    if len(cues) != len(guide["scenes"]):
        raise ValueError(f"Jumlah cue subtitle {len(cues)} tidak cocok dengan {len(guide['scenes'])} scene untuk {guide['id']}.")
    audio_duration = ffprobe_duration(voice_mp3)
    duration = round(audio_duration + 0.8, 3)
    run(["ffmpeg", "-y", "-hide_banner", "-loglevel", "error", "-i", str(voice_mp3), "-af", "loudnorm=I=-16:TP=-1.5:LRA=11", "-ar", "48000", "-ac", "2", "-c:a", "pcm_s16le", str(voice_wav)])

    source_start = "https://raw.githubusercontent.com/heygen-com/hyperframes/main/registry"
    hyperframes = {
        "$schema": "https://hyperframes.heygen.com/schema/hyperframes.json",
        "registry": source_start,
        "paths": {"blocks": "compositions", "components": "compositions/components", "assets": "assets"},
        "media": {"autoProxy": True},
    }
    (project / "hyperframes.json").write_text(json.dumps(hyperframes, indent=2) + "\n", encoding="utf-8")
    html_source, project_scenes = build_html(guide, cues, duration, ffprobe_duration(voice_wav))
    (project / "index.html").write_text(html_source, encoding="utf-8")
    (project / "STORYLINES.md").write_text(build_storylines(guide), encoding="utf-8")
    (project / "SPEC.md").write_text(build_spec(guide, duration), encoding="utf-8")
    (project / "STORYBOARD.md").write_text("# Storyboard — " + guide["title"] + "\n\n" + "\n".join(f"{i:02d}. {row['path']} — {row['narration']} [{row['access']}]" for i, row in enumerate(project_scenes, 1)) + "\n", encoding="utf-8")
    return {
        "id": guide["id"], "project": str(project.relative_to(ROOT)), "title": guide["title"], "route": guide["route"],
        "output": guide["output"], "duration_seconds": duration, "voice": VOICE, "rate": RATE,
        "voiceover": str(voice_wav.relative_to(ROOT)), "voiceover_mp3_source": str(voice_mp3.relative_to(ROOT)),
        "subtitles": str(subtitle_file.relative_to(ROOT)), "music": str((assets / "music.wav").relative_to(ROOT)),
        "audio_duration_seconds": audio_duration, "scenes": project_scenes,
    }


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--prepare-only", action="store_true", help="Create project directories before resolving catalog music")
    parser.add_argument("--ids", nargs="+", help="Build only these guide IDs and merge them into the manifest")
    args = parser.parse_args()
    if args.prepare_only:
        prepare_projects()
        return
    if not EDGE_TTS.exists():
        raise FileNotFoundError(f"Edge TTS tidak ditemukan: {EDGE_TTS}")
    guides = GUIDES
    if args.ids:
        requested = set(args.ids)
        guides = [guide for guide in GUIDES if guide["id"] in requested]
        missing = requested - {guide["id"] for guide in guides}
        if missing:
            parser.error("Unknown guide IDs: " + ", ".join(sorted(missing)))
    output = [build_guide(guide) for guide in guides]
    manifest_path = ROOT / "development" / "Rencana" / "HRD-GUIDE-VIDEOS-V5-MANIFEST.json"
    if args.ids and manifest_path.is_file():
        manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
        merged = {item["id"]: item for item in manifest.get("guides", [])}
        merged.update({item["id"]: item for item in output})
        output = [merged[item["id"]] for item in GUIDES if item["id"] in merged]
    else:
        manifest = {}
    manifest = {
        **manifest,
        "version": "2026-12-09.6", "capture_environment": "staging sintetis lokal, bukan production",
        "resolution": "1920x1080", "fps": 30, "music_intent": BGM_INTENT,
        "guides": output,
    }
    manifest_path.write_text(json.dumps(manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"Built {len(output)} HyperFrames projects. Manifest: {manifest_path.relative_to(ROOT)}")


if __name__ == "__main__":
    main()

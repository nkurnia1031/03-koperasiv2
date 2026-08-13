(function (window) {
    'use strict';

    window.KjpptTourCatalog = {
        'HRD-Dashboard': {
            title: 'Ringkasan HRIS',
            variants: {
                overview: { label: 'Ringkasan halaman', steps: [
                    { element: '[data-tour-target="workspace-title"]', popover: { title: 'Workspace aktif', description: 'Anda sedang berada di HRIS KJPPT.' } },
                    { element: '[data-tour-target="main"]', popover: { title: 'Modul kerja', description: 'Gunakan kartu modul untuk membuka pekerjaan sesuai izin akun.' } }
                ] }
            }
        },
        'HRD-Karyawan': {
            title: 'Karyawan',
            variants: {
                overview: { label: 'Ringkasan karyawan', steps: [
                    { element: '[data-tour-target="main"]', popover: { title: 'Daftar karyawan', description: 'Gunakan filter dan tabel untuk menemukan data karyawan.' } },
                    { element: '[data-tour-action="create"]', popover: { title: 'Tambah karyawan', description: 'Buka form untuk menautkan akun atau membuat akun non-anggota.' } }
                ] },
                actions: { label: 'Tambah dan filter', steps: [
                    { element: '[data-tour-action="create"]', popover: { title: 'Tambah karyawan', description: 'Pastikan data wajib terisi sebelum menyimpan.' } },
                    { element: '[data-tour-action="filter"]', popover: { title: 'Filter', description: 'Saring berdasarkan status kerja atau organisasi.' } }
                ] }
            }
        },
        'HRD-Absensi': {
            title: 'Absensi',
            variants: {
                overview: { label: 'Absensi hari ini', steps: [
                    { element: '[data-tour-target="main"]', popover: { title: 'Persiapan absensi', description: 'Kamera webcam dan lokasi harus diizinkan sebelum tombol aktif.' } },
                    { element: '[data-tour-action="checkin"]', popover: { title: 'Absen masuk', description: 'Ambil foto webcam lalu lakukan absen masuk.' } },
                    { element: '[data-tour-action="checkout"]', popover: { title: 'Absen pulang', description: 'Gunakan setelah jam kerja atau sesuai aturan organisasi.' } }
                ] }
            }
        },
        'HRD-Leave': { title: 'Cuti dan Izin', variants: { overview: { label: 'Cuti dan izin', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Saldo dan pengajuan', description: 'Periksa saldo, buat pengajuan, lalu pantau status approval.' } }, { element: '[data-tour-action="create"]', popover: { title: 'Buat pengajuan', description: 'Isi tanggal, alasan, dan lampiran bila diperlukan.' } }] } } },
        'HRD-Overtime': { title: 'Lembur', variants: { overview: { label: 'Lembur', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Lembur', description: 'Bukti absensi menjadi dasar pengajuan, tetapi payroll menunggu approval.' } }, { element: '[data-tour-action="create"]', popover: { title: 'Ajukan lembur', description: 'Pilih perintah kerja dan lampirkan bukti yang relevan.' } }] } } },
        'HRD-BusinessTrip': { title: 'Perjalanan Dinas', variants: { overview: { label: 'Dinas dan settlement', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Perjalanan dinas', description: 'Ajukan perjalanan, catat biaya, lalu selesaikan settlement.' } }, { element: '[data-tour-action="create"]', popover: { title: 'Pengajuan dinas', description: 'Lengkapi tujuan, tanggal, dan estimasi biaya.' } }] } } },
        'HRD-Approval': { title: 'Approval', variants: { overview: { label: 'Approval', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Daftar approval', description: 'Tinjau detail sebelum menyetujui atau menolak pengajuan.' } }] } } },
        'HRD-Payroll': { title: 'Payroll', variants: { overview: { label: 'Payroll', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Payroll', description: 'Periode, komponen, dan finalisasi mengikuti kebijakan bertanggal efektif.' } }] } } },
        'HRD-Reporting': { title: 'Reporting', variants: { overview: { label: 'Laporan', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Laporan HRIS', description: 'Pilih periode dan filter sebelum melihat atau mengunduh laporan.' } }, { element: '[data-tour-action="export"]', popover: { title: 'Export', description: 'Unduh keluaran setelah filter sesuai kebutuhan.' } }] } } },
        'HRD-ESS': { title: 'Employee Self Service', variants: { overview: { label: 'Beranda karyawan', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Employee Self Service', description: 'Akses absensi, pengajuan, notifikasi, dan dokumen pribadi dari sini.' } }] } } },
        'HRD-Organisasi': { title: 'Organisasi', variants: { overview: { label: 'Organisasi', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Master organisasi', description: 'Kelola struktur yang dipakai karyawan dan workflow.' } }] } } },
        'HRD-Notifikasi': { title: 'Notifikasi', variants: { overview: { label: 'Notifikasi', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Notifikasi', description: 'Pantau pemberitahuan approval dan perubahan status.' } }] } } },
        'HRD-Access': { title: 'Role dan Akses', variants: { overview: { label: 'Akses', steps: [{ element: '[data-tour-target="main"]', popover: { title: 'Role dan permission', description: 'Perubahan akses harus mengikuti prinsip least privilege.' } }] } } }
    };
}(window));

(function () {
    'use strict';

    const page = document.getElementById('accessPage');
    if (!page) return;

    const state = {
        workspace: page.dataset.workspace || 'cooperative',
        roles: [],
        assignments: [],
        accounts: [],
        permissions: [],
        originalPermissionCodes: [],
        selectedRoleId: 0,
        creating: false,
        dirty: false,
        loading: false,
        pendingWorkspace: null
    };
    const canManage = page.dataset.canManage === '1';
    const canAssign = page.dataset.canAssign === '1';
    const canAudit = page.dataset.canAudit === '1';
    const csrf = page.dataset.csrf || '';
    const workspaceLocked = page.dataset.workspaceLocked === '1';
    const terms = {
        role: 'peran',
        roleCapital: 'Peran',
        newRole: 'Peran baru',
        custom: 'Khusus',
        permission: 'izin',
        permissionCapital: 'Izin',
        assignment: 'penugasan'
    };
    const riskLabels = {
        low: 'Rendah',
        medium: 'Sedang',
        high: 'Tinggi',
        critical: 'Kritis'
    };
    const routes = workspaceLocked ? {
        roles: 'Koperasi-Access-Role-Api',
        permissions: 'Koperasi-Access-Permission-Api',
        roleCrud: 'Koperasi-Access-Role-CRUD',
        rolePermissions: 'Koperasi-Access-Role-Permissions',
        accountRoles: 'Koperasi-Access-Account-Roles',
        roleArchive: 'Koperasi-Access-Role-Archive',
        roleRestore: 'Koperasi-Access-Role-Restore',
        audit: 'Koperasi-Access-Audit-Api'
    } : {
        roles: 'Access-Role-Api',
        permissions: 'Access-Permission-Api',
        roleCrud: 'Access-Role-CRUD',
        rolePermissions: 'Access-Role-Permissions',
        accountRoles: 'Access-Account-Roles',
        roleArchive: 'Access-Role-Archive',
        roleRestore: 'Access-Role-Restore',
        audit: 'Access-Audit-Api'
    };
    const $ = (selector) => page.querySelector(selector);
    const $$ = (selector) => Array.from(page.querySelectorAll(selector));
    const labels = { cooperative: 'Koperasi', hrd: 'HRIS', global: 'Semua ruang kerja' };

    function text(value, fallback) {
        const result = value === null || value === undefined || value === '' ? fallback : value;
        return String(result === undefined ? '-' : result);
    }

    const cooperativePermissionResources = {
        access: { label: 'peran dan izin Koperasi', detail: 'peran dan izin akses Koperasi' },
        audit: { label: 'riwayat audit', detail: 'riwayat audit Koperasi' },
        content: { label: 'konten Koperasi', detail: 'konten Koperasi' },
        correspondence: { label: 'surat-menyurat Koperasi', detail: 'surat-menyurat Koperasi' },
        'dashboard.aggregate': { label: 'ringkasan dasbor Koperasi', detail: 'ringkasan agregat pada dasbor Koperasi' },
        data_import: { label: 'impor data', detail: 'proses impor data Koperasi' },
        'demo.readiness': { label: 'kesiapan demo', detail: 'status kesiapan demo Koperasi' },
        feedback: { label: 'masukan anggota', detail: 'masukan yang dikirim anggota' },
        governance: { label: 'tata kelola Koperasi', detail: 'informasi tata kelola Koperasi' },
        guestbook: { label: 'buku tamu', detail: 'catatan pada buku tamu' },
        inventory: { label: 'inventaris Koperasi', detail: 'catatan inventaris Koperasi' },
        member: { label: 'anggota', detail: 'data anggota Koperasi' },
        'member.directory': { label: 'direktori anggota', detail: 'direktori anggota Koperasi' },
        'member.records': { label: 'data anggota', detail: 'data anggota Koperasi' },
        'member.profile': { label: 'profil anggota', detail: 'profil anggota Koperasi' },
        member_self: { label: 'data keanggotaan sendiri', detail: 'data keanggotaan milik akun yang sedang digunakan' },
        people: { label: 'pengurus dan personel Koperasi', detail: 'data pengurus dan personel Koperasi' },
        proxy: { label: 'surat kuasa', detail: 'data surat kuasa Koperasi' },
        savings: { label: 'simpanan', detail: 'data simpanan anggota' },
        shu: { label: 'sisa hasil usaha (SHU)', detail: 'data sisa hasil usaha (SHU)' },
        session: { label: 'sesi pengguna', detail: 'sesi pengguna pada sistem Koperasi' },
        settings: { label: 'pengaturan Koperasi', detail: 'pengaturan ruang kerja Koperasi' },
        system: { label: 'fungsi sistem Koperasi', detail: 'fungsi sistem Koperasi' },
        umroh: { label: 'program umrah', detail: 'data program umrah Koperasi' },
        'umroh.brochure': { label: 'brosur program umrah', detail: 'brosur program umrah Koperasi' },
        'umroh.member': { label: 'peserta program umrah', detail: 'data peserta program umrah Koperasi' },
        'umroh.package': { label: 'paket program umrah', detail: 'data paket program umrah Koperasi' },
        'umroh.schedule': { label: 'jadwal program umrah', detail: 'jadwal program umrah Koperasi' },
        workspace: { label: 'ruang kerja Koperasi', detail: 'ruang kerja Koperasi' }
    };
    const cooperativePermissionGroups = {
        access: 'Pengelolaan akses',
        audit: 'Audit',
        content: 'Konten',
        correspondence: 'Surat-menyurat',
        dashboard: 'Dasbor',
        data_import: 'Impor data',
        'demo-readiness': 'Kesiapan demo',
        feedback: 'Masukan anggota',
        governance: 'Tata kelola',
        guestbook: 'Buku tamu',
        inventory: 'Inventaris',
        member: 'Anggota',
        member_self: 'Keanggotaan sendiri',
        people: 'Pengurus dan personel',
        proxy: 'Surat kuasa',
        savings: 'Simpanan',
        shu: 'Sisa hasil usaha (SHU)',
        session: 'Sesi pengguna',
        settings: 'Pengaturan',
        system: 'Sistem',
        umroh: 'Program umrah',
        workspace: 'Ruang kerja'
    };
    const cooperativePermissionActions = ['view.all', 'hard_delete', 'view', 'manage', 'export', 'approve', 'delete', 'update', 'respond', 'access', 'migration', 'unclassified', 'impersonate'];
    const cooperativePermissionSpecialCases = {
        'coop.access.manage': {
            label: 'Kelola peran dan izin Koperasi',
            description: 'Mengizinkan pengelolaan peran, izin menu dan tindakan, serta penugasan peran di ruang kerja Koperasi.'
        },
        'coop.dashboard.aggregate.view': {
            label: 'Lihat ringkasan dasbor Koperasi',
            description: 'Mengizinkan melihat angka ringkasan pada dasbor Koperasi. Izin ini tidak dengan sendirinya membuka data rinci anggota.'
        },
        'coop.demo.readiness.view': {
            label: 'Lihat kesiapan demo',
            description: 'Mengizinkan melihat status kesiapan demo Koperasi untuk membantu pemeriksaan operasional.'
        },
        'coop.member.approve': {
            label: 'Verifikasi pengajuan anggota',
            description: 'Mengizinkan memeriksa dan menyetujui pengajuan keanggotaan melalui alur verifikasi yang tersedia. Izin ini tidak memberi hak mengubah atau menghapus data anggota.'
        },
        'coop.member.directory.view': {
            label: 'Buka daftar anggota',
            description: 'Mengizinkan membuka menu Data Anggota dan membaca daftar anggota yang tersedia untuk akun ini. Izin ini sendiri tidak memberi hak menambah, mengubah, menghapus, memverifikasi, mencetak, atau mengekspor data.'
        },
        'coop.member.export': {
            label: 'Cetak dan unduh data anggota',
            description: 'Mengizinkan menggunakan fungsi cetak atau mengunduh/mengekspor daftar data anggota pada menu yang tersedia. Izin ini hanya untuk keluaran data; perubahan, verifikasi, dan penghapusan memerlukan izin terpisah.'
        },
        'coop.member.profile.manage': {
            label: 'Ubah bagian khusus data anggota',
            description: 'Mengizinkan mengubah nomor anggota, level, simpanan pokok, saldo awal, dan modal penyertaan pada form anggota yang menggunakannya. Izin ini bukan izin umum untuk membuka profil semua anggota; izin pengubahan data anggota dan aturan server tetap diperiksa.'
        },
        'coop.member.profile.update': {
            label: 'Ubah profil sendiri',
            description: 'Mengizinkan akun memperbarui informasi profil miliknya sendiri. Izin ini tidak memberi hak mengubah profil anggota lain, data keanggotaan khusus, level, atau saldo.'
        },
        'coop.member.records.manage': {
            label: 'Kelola data anggota: tambah, ubah, hapus',
            description: 'Mengizinkan tindakan Data Anggota yang membuat anggota baru, mengubah data/status anggota, atau menghapus data anggota. Inilah izin untuk operasi tambah/ubah/hapus anggota. Form profil anggota lain, bagian khusus seperti nomor/level/saldo, verifikasi, dan cetak/unduh dapat memerlukan izin terkait juga; server tetap memeriksa setiap tindakan.'
        },
        'coop.member.view': {
            label: 'Lihat halaman keanggotaan sendiri',
            description: 'Mengizinkan membuka informasi keanggotaan akun yang sedang digunakan. Izin ini tidak membuka daftar anggota atau profil anggota lain.'
        },
        'coop.member.view.all': {
            label: 'Lihat profil anggota lain',
            description: 'Mengizinkan membaca profil anggota selain akun sendiri pada menu terkait. Izin ini hanya untuk melihat; perubahan data, perubahan bagian khusus, verifikasi, dan cetak/unduh memerlukan izin tersendiri.'
        },
        'coop.member.impersonate': {
            label: 'Bertindak sebagai anggota',
            description: 'Mengizinkan penggunaan fungsi akses sebagai akun anggota untuk keperluan bantuan. Aktivitas tetap mengikuti pencatatan dan batas sesi sistem.'
        },
        'coop.proxy.approve': {
            label: 'Setujui permohonan surat kuasa',
            description: 'Mengizinkan menyetujui permohonan surat kuasa melalui alur persetujuan. Izin ini tidak mengizinkan mengubah pengaturan admin atau menghapus data.'
        },
        'coop.proxy.delete': {
            label: 'Hapus surat kuasa secara massal',
            description: 'Kode ini terhubung ke tindakan penghapusan massal. Tindakan tersebut saat ini dinonaktifkan oleh server, sehingga mencentang izin ini tidak mengaktifkannya. Berikan hanya bila kebijakan penghapusan massal diaktifkan kembali.'
        },
        'coop.proxy.export': {
            label: 'Ekspor data surat kuasa',
            description: 'Mengizinkan mengunduh atau mengekspor data surat kuasa melalui menu terkait. Izin ini tidak mengizinkan perubahan atau persetujuan.'
        },
        'coop.proxy.manage': {
            label: 'Kelola data dan pengaturan surat kuasa',
            description: 'Mengizinkan tindakan administrasi surat kuasa yang memakai izin ini, termasuk pengelolaan data atau pengaturan admin pada halaman terkait. Izin persetujuan dan penghapusan tetap terpisah.'
        },
        'coop.proxy.view': {
            label: 'Lihat surat kuasa',
            description: 'Mengizinkan melihat data surat kuasa yang dapat diakses akun. Izin ini tidak mengizinkan perubahan, persetujuan, atau ekspor.'
        },
        'coop.proxy.view.all': {
            label: 'Lihat seluruh surat kuasa',
            description: 'Mengizinkan melihat data surat kuasa seluruh anggota, bukan hanya data milik akun sendiri. Izin ini tidak mengizinkan perubahan atau ekspor.'
        },
        'coop.savings.export': {
            label: 'Ekspor data simpanan',
            description: 'Mengizinkan mencetak atau mengekspor data simpanan melalui menu terkait. Izin ini tidak mengizinkan mengubah atau menghapus transaksi.'
        },
        'coop.savings.hard_delete': {
            label: 'Hapus permanen data simpanan',
            description: 'Mengizinkan penghapusan permanen pada tindakan Simpanan yang memakai izin ini. Ini berbeda dari koreksi transaksi dan berisiko tinggi; pemeriksaan bisnis serta audit server tetap berlaku.'
        },
        'coop.savings.manage': {
            label: 'Tambah dan ubah data simpanan',
            description: 'Mengizinkan membuat atau mengubah data simpanan melalui tindakan yang memakai izin ini. Penghapusan transaksi menggunakan izin khusus dan aturan audit.'
        },
        'coop.savings.view': {
            label: 'Lihat data simpanan',
            description: 'Mengizinkan melihat data simpanan yang dapat diakses akun. Izin ini tidak mengizinkan perubahan atau ekspor.'
        },
        'coop.savings.view.all': {
            label: 'Lihat data simpanan seluruh anggota',
            description: 'Mengizinkan melihat data simpanan semua anggota, bukan hanya data milik akun sendiri. Perubahan dan ekspor memerlukan izin terpisah.'
        },
        'coop.system.migration': {
            label: 'Jalankan migrasi sistem',
            description: 'Mengizinkan menjalankan proses migrasi sistem Koperasi. Batasi izin ini kepada pengelola teknis yang berwenang.'
        },
        'coop.system.unclassified': {
            label: 'Akses sistem lainnya',
            description: 'Izin ini melindungi tindakan sistem yang belum dikelompokkan ke menu Koperasi lain. Tinjau penggunaan izin sebelum memberikannya kepada peran.'
        },
        'coop.workspace.access': {
            label: 'Akses ruang kerja Koperasi',
            description: 'Mengizinkan membuka ruang kerja Koperasi. Izin ini tidak otomatis membuka setiap menu atau tindakan; izin terkait tetap diperlukan.'
        }
    };

    function cooperativePermissionGroup(permission) {
        const code = text(permission.code, '').replace(/^coop\./, '');
        const group = text(permission.group_label, text(permission.module, code.split('.')[0])).toLowerCase();
        return cooperativePermissionGroups[group] || cooperativePermissionGroups[code.split('.')[0]] || 'Akses lainnya';
    }

    function cooperativePermissionCopy(permission) {
        const code = text(permission.code, '');
        if (cooperativePermissionSpecialCases[code]) return cooperativePermissionSpecialCases[code];

        const path = code.replace(/^coop\./, '');
        const action = cooperativePermissionActions.find((candidate) => path === candidate || path.endsWith('.' + candidate));
        if (!action) {
            return {
                label: 'Izin Koperasi tambahan',
                description: 'Izin ini membuka tindakan khusus pada Koperasi. Kode teknisnya adalah ' + code + '; pastikan cakupannya sebelum menugaskannya.'
            };
        }

        const resourceCode = path === action ? '' : path.slice(0, -(action.length + 1));
        const resource = cooperativePermissionResources[resourceCode];
        if (!resource) {
            return {
                label: 'Izin Koperasi tambahan',
                description: 'Izin ini membuka tindakan khusus pada Koperasi. Kode teknisnya adalah ' + code + '; pastikan cakupannya sebelum menugaskannya.'
            };
        }

        if (action === 'view.all') {
            return {
                label: 'Lihat seluruh ' + resource.label,
                description: 'Mengizinkan melihat seluruh ' + resource.detail + ' yang tersedia pada menu terkait. Aturan akses data yang sudah berlaku tetap diterapkan.'
            };
        }
        if (action === 'view') {
            return {
                label: 'Lihat ' + resource.label,
                description: 'Mengizinkan melihat ' + resource.detail + '. Izin ini tidak mencakup perubahan data.'
            };
        }
        if (action === 'manage') {
            return {
                label: 'Kelola ' + resource.label,
                description: 'Mengizinkan tindakan administrasi pada ' + resource.detail + ' yang secara khusus memeriksa izin ini. Cakupannya mengikuti tindakan yang tersedia pada menu; melihat data di luar cakupan akun, persetujuan, penghapusan permanen, cetak/ekspor, atau perubahan sensitif dapat memerlukan izin lain. Pemeriksaan server dan aturan data tetap berlaku.'
            };
        }
        if (action === 'export') {
            return {
                label: 'Ekspor ' + resource.label,
                description: 'Mengizinkan mengekspor ' + resource.detail + ' melalui menu terkait. Izin ini tidak mencakup perubahan data.'
            };
        }
        if (action === 'approve') {
            return {
                label: 'Setujui ' + resource.label,
                description: 'Mengizinkan menyetujui atau memproses persetujuan untuk ' + resource.detail + ' melalui alur yang tersedia.'
            };
        }
        if (action === 'delete') {
            return {
                label: 'Hapus ' + resource.label,
                description: 'Mengizinkan menghapus ' + resource.detail + ' dengan mekanisme hapus biasa. Izin ini berbeda dari hapus permanen.'
            };
        }
        if (action === 'hard_delete') {
            return {
                label: 'Hapus permanen ' + resource.label,
                description: 'Mengizinkan menghapus secara permanen ' + resource.detail + '. Periksa dampaknya sebelum menjalankan tindakan ini karena penghapusan tidak dapat dipulihkan melalui menu.'
            };
        }
        if (action === 'update') {
            return {
                label: 'Ubah ' + resource.label,
                description: 'Mengizinkan mengubah ' + resource.detail + '. Izin ini tidak mencakup persetujuan atau penghapusan.'
            };
        }
        if (action === 'respond') {
            return {
                label: 'Tanggapi ' + resource.label,
                description: 'Mengizinkan mengirim tanggapan pada ' + resource.detail + ' melalui menu terkait.'
            };
        }
        if (action === 'access') {
            return {
                label: 'Akses ' + resource.label,
                description: 'Mengizinkan membuka ' + resource.detail + '. Menu dan tindakan di dalamnya tetap memerlukan izin terkait.'
            };
        }
        if (action === 'migration') {
            return {
                label: 'Jalankan migrasi sistem',
                description: 'Mengizinkan menjalankan proses migrasi pada ' + resource.detail + '. Batasi izin ini kepada pengelola teknis yang berwenang.'
            };
        }
        if (action === 'unclassified') {
            return {
                label: 'Akses sistem lainnya',
                description: 'Izin ini melindungi tindakan sistem yang belum dikelompokkan ke menu Koperasi lain. Tinjau penggunaan izin sebelum memberikannya kepada peran.'
            };
        }
        return {
            label: 'Bertindak sebagai ' + resource.label,
            description: 'Mengizinkan penggunaan fungsi akses sebagai ' + resource.detail + ' untuk keperluan bantuan. Aktivitas tetap mengikuti pencatatan dan batas sesi sistem.'
        };
    }

    const hrdPermissionGroups = {
        access: 'Pengelolaan akses',
        attendance: 'Absensi',
        'business-trip': 'Perjalanan dinas',
        business_trip: 'Perjalanan dinas',
        ess: 'Layanan mandiri karyawan',
        guide: 'Panduan',
        identity: 'Data karyawan',
        leave: 'Cuti dan izin',
        'master-data': 'Data master HRIS',
        master_data: 'Data master HRIS',
        overtime: 'Lembur',
        payroll: 'Payroll',
        reporting: 'Laporan dan dasbor',
        workflow: 'Persetujuan dan notifikasi',
        workspace: 'Ruang kerja'
    };

    const hrdPermissionCatalog = {
        'access.assignment.manage': {
            label: 'Kelola penugasan peran akun',
            description: 'Mengizinkan mencari akun, menugaskan peran, serta mencabut atau membatalkan penugasan peran sesuai batas ruang kerja dan otorisasi server.'
        },
        'access.audit.view': {
            label: 'Lihat riwayat perubahan akses',
            description: 'Mengizinkan membuka catatan perubahan peran, izin, dan penugasan akun tanpa menampilkan kata sandi atau token.'
        },
        'access.permission.view': {
            label: 'Lihat katalog izin akses',
            description: 'Mengizinkan membaca daftar izin yang dapat didelegasikan pada halaman pengelolaan peran. Izin ini tidak mengubah peran.'
        },
        'access.role.manage': {
            label: 'Kelola peran dan izin akses',
            description: 'Mengizinkan membuat, mengubah, mengarsipkan, memulihkan peran khusus, serta menyimpan daftar izinnya. Peran sistem tetap dilindungi.'
        },
        'access.role.view': {
            label: 'Lihat halaman peran dan akses',
            description: 'Mengizinkan membuka halaman Role & Akses serta melihat daftar peran dan detailnya. Perubahan memerlukan izin pengelolaan terpisah.'
        },
        'hrd.approval.decide': {
            label: 'Putuskan pengajuan di kotak persetujuan',
            description: 'Mengizinkan menyetujui atau menolak pengajuan yang menunggu keputusan pada kotak persetujuan HRIS sesuai kewenangan alur kerja.'
        },
        'hrd.approval.inbox': {
            label: 'Buka kotak persetujuan',
            description: 'Mengizinkan melihat daftar pengajuan yang membutuhkan persetujuan. Pengambilan keputusan memerlukan izin keputusan persetujuan.'
        },
        'hrd.assignment.manage': {
            label: 'Kelola penempatan dan atasan karyawan',
            description: 'Mengizinkan menambah atau memperbarui penempatan jabatan, unit, dan struktur atasan karyawan.'
        },
        'hrd.assignment.view': {
            label: 'Lihat penempatan dan struktur karyawan',
            description: 'Mengizinkan melihat data penempatan jabatan, unit kerja, dan atasan karyawan tanpa mengubah data.'
        },
        'hrd.attendance.manage': {
            label: 'Kelola dan koreksi absensi karyawan',
            description: 'Mengizinkan mengelola jadwal, memvalidasi, atau mencatat koreksi kehadiran karyawan sesuai aturan absensi.'
        },
        'hrd.attendance.self': {
            label: 'Catat dan lihat absensi sendiri',
            description: 'Mengizinkan karyawan melakukan check-in, check-out, dan melihat riwayat kehadiran miliknya sendiri.'
        },
        'hrd.attendance.view': {
            label: 'Lihat rekap absensi karyawan',
            description: 'Mengizinkan melihat daftar dan rekap absensi karyawan dalam cakupan akses yang diizinkan tanpa mengubah catatan kehadiran.'
        },
        'hrd.audit.view': {
            label: 'Lihat log audit HRIS',
            description: 'Mengizinkan membaca catatan aktivitas penting di modul HRIS untuk kebutuhan pemantauan dan pemeriksaan.'
        },
        'hrd.dashboard.view': {
            label: 'Lihat dasbor HRIS',
            description: 'Mengizinkan membuka halaman ringkasan dasbor HRIS sesuai peran dan ruang kerja akun.'
        },
        'hrd.demo.readiness.view': {
            label: 'Lihat status kesiapan modul HRIS',
            description: 'Mengizinkan membaca status kesiapan fitur HRIS pada panel pemeriksaan operasional.'
        },
        'hrd.employee.manage': {
            label: 'Kelola data karyawan',
            description: 'Mengizinkan menambah, memperbarui, mengaktifkan login, mengubah status kerja, atau mengarsipkan data karyawan.'
        },
        'hrd.employee.sensitive': {
            label: 'Lihat data sensitif karyawan',
            description: 'Mengizinkan melihat informasi sensitif karyawan seperti data identitas atau rekening tertentu sesuai kebijakan privasi.'
        },
        'hrd.employee.view': {
            label: 'Lihat direktori dan profil karyawan',
            description: 'Mengizinkan membuka daftar karyawan dan melihat profil dasarnya tanpa mengubah data.'
        },
        'hrd.ess.self': {
            label: 'Akses layanan mandiri karyawan',
            description: 'Mengizinkan karyawan melihat profil sendiri, mengunggah atau mengunduh dokumen pribadi, serta memperbarui data mandiri yang diizinkan.'
        },
        'hrd.guide.view': {
            label: 'Buka panduan pengguna HRIS',
            description: 'Mengizinkan membaca halaman panduan penggunaan alur HRIS dan payroll.'
        },
        'hrd.leave.balance.adjust': {
            label: 'Sesuaikan saldo cuti karyawan',
            description: 'Mengizinkan menambah atau menyesuaikan saldo cuti karyawan secara manual dengan pencatatan audit.'
        },
        'hrd.leave.manage': {
            label: 'Kelola dan proses pengajuan cuti',
            description: 'Mengizinkan memproses, menyetujui, menolak, atau mengelola pengajuan cuti karyawan pada menu Cuti.'
        },
        'hrd.leave.self': {
            label: 'Ajukan dan lihat cuti sendiri',
            description: 'Mengizinkan karyawan mengajukan permohonan cuti, mengubah sebelum disetujui, serta melihat saldo dan riwayat cuti pribadi.'
        },
        'hrd.leave.type.manage': {
            label: 'Kelola jenis cuti dan status berbayar',
            description: 'Mengizinkan menambah, mengubah, mengaktifkan, atau menonaktifkan jenis cuti beserta aturan apakah cuti dibayar pada perhitungan payroll.'
        },
        'hrd.leave.view': {
            label: 'Lihat daftar cuti karyawan',
            description: 'Mengizinkan melihat daftar pengajuan dan rekap cuti karyawan tanpa menyetujui atau mengubah data.'
        },
        'hrd.master.manage': {
            label: 'Kelola data master HRIS',
            description: 'Mengizinkan menambah, mengubah, mengarsipkan, atau memulihkan data master seperti departemen, jabatan, lokasi, dan hari libur.'
        },
        'hrd.master.view': {
            label: 'Lihat data master HRIS',
            description: 'Mengizinkan melihat daftar data master organisasi HRIS tanpa hak perubahan.'
        },
        'hrd.notification.view': {
            label: 'Lihat notifikasi HRIS',
            description: 'Mengizinkan membaca daftar notifikasi dan menandainya telah dibaca pada akun sendiri.'
        },
        'hrd.overtime.manage': {
            label: 'Kelola dan proses lembur karyawan',
            description: 'Mengizinkan meninjau, memproses, dan mengelola pengajuan serta rekap lembur karyawan.'
        },
        'hrd.overtime.payroll': {
            label: 'Sinkronkan lembur ke payroll',
            description: 'Mengizinkan menarik atau menyinkronkan data lembur yang telah disetujui ke perhitungan payroll.'
        },
        'hrd.overtime.rule.manage': {
            label: 'Kelola aturan dan batas lembur',
            description: 'Mengizinkan mengatur kebijakan, batas jam, dan kode justifikasi lembur.'
        },
        'hrd.overtime.self': {
            label: 'Ajukan dan lihat lembur sendiri',
            description: 'Mengizinkan karyawan mengajukan SPKL/lembur, mengubah sebelum disetujui, dan memantau riwayat lembur sendiri.'
        },
        'hrd.overtime.view': {
            label: 'Lihat rekap lembur karyawan',
            description: 'Mengizinkan melihat daftar, rekap, dan ekspor tampilan lembur sesuai cakupan akses tanpa mengubah pengajuan.'
        },
        'hrd.payroll.adjustment.create': {
            label: 'Buat penyesuaian payroll',
            description: 'Mengizinkan mencatat penyesuaian tambahan atau potongan payroll di luar komponen tetap dengan jejak audit.'
        },
        'hrd.payroll.adjustment.one_period.create': {
            label: 'Buat penyesuaian satu periode payroll',
            description: 'Mengizinkan mencatat penyesuaian khusus satu periode payroll sebelum atau saat revisi periode berjalan.'
        },
        'hrd.payroll.adjustment.review': {
            label: 'Tinjau penyesuaian payroll',
            description: 'Mengizinkan memeriksa dan meninjau daftar penyesuaian payroll sebelum disetujui atau difinalisasi.'
        },
        'hrd.payroll.adjustment.view': {
            label: 'Lihat daftar penyesuaian payroll',
            description: 'Mengizinkan melihat riwayat penyesuaian payroll tanpa membuat atau mengubah catatan.'
        },
        'hrd.payroll.approve': {
            label: 'Setujui payroll untuk finalisasi',
            description: 'Mengizinkan memberikan persetujuan akhir payroll sebelum periode difinalisasi. Pemeriksaan aturan bisnis dan blokir nilai negatif tetap berlaku.'
        },
        'hrd.payroll.component.assign': {
            label: 'Tetapkan komponen gaji karyawan',
            description: 'Mengizinkan memasangkan komponen gaji, level, atau nominal efektif pada profil penggajian karyawan.'
        },
        'hrd.payroll.component.manage': {
            label: 'Kelola katalog komponen gaji',
            description: 'Mengizinkan membuat, mengubah, mengarsipkan, atau memulihkan katalog komponen gaji dan tingkatannya.'
        },
        'hrd.payroll.component.view': {
            label: 'Lihat katalog dan komponen gaji',
            description: 'Mengizinkan melihat daftar komponen gaji serta penetapannya tanpa mengubah konfigurasi.'
        },
        'hrd.payroll.correction.create': {
            label: 'Buat koreksi menit kerja payroll',
            description: 'Mengizinkan mengajukan koreksi menit kerja terjadwal berbukti pada periode payroll sebelum keputusan.'
        },
        'hrd.payroll.correction.decide': {
            label: 'Putuskan koreksi menit kerja payroll',
            description: 'Mengizinkan menyetujui atau menolak pengajuan koreksi menit kerja terjadwal pada periode payroll.'
        },
        'hrd.payroll.finalize': {
            label: 'Finalisasi dan buka revisi payroll',
            description: 'Mengizinkan memfinalisasi periode payroll yang telah disetujui atau membuka revisi pada periode yang sama sesuai aturan gate.'
        },
        'hrd.payroll.payment.export': {
            label: 'Ekspor daftar transfer pembayaran payroll',
            description: 'Mengizinkan mengunduh daftar transfer gaji untuk pembayaran manual. Berisiko tinggi karena memuat data pembayaran karyawan.'
        },
        'hrd.payroll.payment.record': {
            label: 'Catat status pembayaran manual payroll',
            description: 'Mengizinkan mencatat bukti pembayaran, status sudah/belum dibayar, serta penyesuaian selisih pembayaran manual payroll.'
        },
        'hrd.payroll.payment.view': {
            label: 'Lihat status pembayaran payroll',
            description: 'Mengizinkan melihat daftar dan status pembayaran payroll tanpa mengekspor transfer atau mencatat pembayaran.'
        },
        'hrd.payroll.policy.manage': {
            label: 'Kelola kebijakan dan kalender payroll',
            description: 'Mengizinkan mengatur kebijakan siklus payroll, sinkronisasi hari libur, serta parameter dasar penggajian.'
        },
        'hrd.payroll.prepare': {
            label: 'Siapkan dan hitung draf payroll',
            description: 'Mengizinkan membuka hub payroll, menyiapkan periode, dan menghitung draf penggajian sebelum tahap peninjauan.'
        },
        'hrd.payroll.recalculate': {
            label: 'Hitung ulang periode payroll',
            description: 'Mengizinkan menjalankan perhitungan ulang payroll setelah ada perubahan absensi, koreksi, atau penyesuaian.'
        },
        'hrd.payroll.release.accept': {
            label: 'Terima bukti gate rilis payroll',
            description: 'Mengizinkan menyatakan penerimaan bukti kesiapan operasional pada gate rilis payroll produksi.'
        },
        'hrd.payroll.release.activate': {
            label: 'Aktifkan finalisasi payroll produksi',
            description: 'Mengizinkan mengaktifkan atau menonaktifkan gerbang finalisasi payroll produksi setelah seluruh syarat gate terpenuhi.'
        },
        'hrd.payroll.release.evidence.manage': {
            label: 'Kelola bukti operasional gate rilis payroll',
            description: 'Mengizinkan mencatat dan memperbarui bukti pemeriksaan operasional pada wizard gate rilis payroll produksi.'
        },
        'hrd.payroll.release.view': {
            label: 'Lihat gate kesiapan payroll produksi',
            description: 'Mengizinkan memantau status checklist dan bukti kesiapan rilis payroll produksi tanpa mengubah status aktivasi.'
        },
        'hrd.payroll.review': {
            label: 'Tinjau draf dan rincian payroll',
            description: 'Mengizinkan memeriksa rincian perhitungan, peringatan, dan kesiapan payroll sebelum disetujui.'
        },
        'hrd.payroll.self': {
            label: 'Lihat slip gaji sendiri',
            description: 'Mengizinkan karyawan membuka dan mengunduh slip gaji final miliknya sendiri.'
        },
        'hrd.payroll.sensitive': {
            label: 'Lihat rincian nominal sensitif payroll',
            description: 'Mengizinkan membuka detail nominal gaji, pajak, dan informasi pembayaran sensitif pada modul payroll.'
        },
        'hrd.payroll.tax.approve': {
            label: 'Setujui versi aturan pajak PPh 21',
            description: 'Mengizinkan menyetujui versi aturan pajak PPh 21 bertanggal efektif agar dapat dipakai pada perhitungan payroll.'
        },
        'hrd.payroll.tax.manage': {
            label: 'Kelola versi aturan pajak PPh 21',
            description: 'Mengizinkan membuat dan memperbarui draf versi aturan pajak PPh 21 sebelum diajukan untuk persetujuan.'
        },
        'hrd.payroll.tax.view': {
            label: 'Lihat aturan pajak PPh 21',
            description: 'Mengizinkan melihat daftar dan detail versi aturan pajak PPh 21 tanpa mengubah atau menyetujui.'
        },
        'hrd.payroll.zero.confirm': {
            label: 'Konfirmasi gaji nol pada payroll',
            description: 'Mengizinkan mengonfirmasi secara eksplisit kasus karyawan dengan nilai gaji nol agar payroll tetap teraudit.'
        },
        'hrd.permission.manage': {
            label: 'Kelola pengajuan izin karyawan',
            description: 'Mengizinkan meninjau, menyetujui, atau menolak pengajuan izin tidak hadir karyawan.'
        },
        'hrd.permission.self': {
            label: 'Ajukan dan lihat izin sendiri',
            description: 'Mengizinkan karyawan mengajukan izin tidak hadir, mengubah sebelum disetujui, dan melihat riwayat izinnya sendiri.'
        },
        'hrd.report.attendance': {
            label: 'Lihat laporan absensi',
            description: 'Mengizinkan membuka laporan rekap kehadiran karyawan.'
        },
        'hrd.report.audit': {
            label: 'Lihat laporan audit HRIS',
            description: 'Mengizinkan membuka laporan jejak audit aktivitas HRIS.'
        },
        'hrd.report.export': {
            label: 'Ekspor laporan HRIS',
            description: 'Mengizinkan mengunduh atau mengekspor laporan HRIS yang dapat diakses akun.'
        },
        'hrd.report.leave': {
            label: 'Lihat laporan cuti dan izin',
            description: 'Mengizinkan membuka laporan rekap cuti dan izin karyawan.'
        },
        'hrd.report.overtime': {
            label: 'Lihat laporan lembur',
            description: 'Mengizinkan membuka laporan rekap lembur karyawan.'
        },
        'hrd.report.payroll': {
            label: 'Lihat laporan payroll',
            description: 'Mengizinkan membuka laporan ringkasan dan rincian payroll sesuai batas akses data sensitif.'
        },
        'hrd.report.trip': {
            label: 'Lihat laporan perjalanan dinas',
            description: 'Mengizinkan membuka laporan perjalanan dinas dan biayanya.'
        },
        'hrd.role.manage': {
            label: 'Kelola peran identitas HRIS',
            description: 'Mengizinkan mengelola pengaturan peran pada modul identitas karyawan HRIS.'
        },
        'hrd.trip.approve': {
            label: 'Setujui perjalanan dinas',
            description: 'Mengizinkan menyetujui atau menolak pengajuan perjalanan dinas sesuai alur persetujuan.'
        },
        'hrd.trip.comment': {
            label: 'Beri catatan pada perjalanan dinas',
            description: 'Mengizinkan menambahkan komentar atau catatan tindak lanjut pada pengajuan perjalanan dinas.'
        },
        'hrd.trip.cost.view': {
            label: 'Lihat rincian biaya perjalanan dinas',
            description: 'Mengizinkan melihat estimasi dan realisasi biaya perjalanan dinas tanpa mengubah data.'
        },
        'hrd.trip.expense.manage': {
            label: 'Kelola standar biaya perjalanan dinas',
            description: 'Mengizinkan menambah, mengubah, mengaktifkan, atau mengarsipkan komponen biaya standar perjalanan dinas.'
        },
        'hrd.trip.manage': {
            label: 'Kelola seluruh perjalanan dinas',
            description: 'Mengizinkan tindakan administrasi pada pengajuan dan penyelesaian perjalanan dinas karyawan.'
        },
        'hrd.trip.reimbursement.pay': {
            label: 'Catat pembayaran reimbursement dinas',
            description: 'Mengizinkan mencatat pembayaran manual reimbursement perjalanan dinas yang terpisah dari slip payroll.'
        },
        'hrd.trip.reimbursement.view': {
            label: 'Lihat status reimbursement dinas',
            description: 'Mengizinkan melihat daftar dan status pembayaran reimbursement perjalanan dinas tanpa mencatat pembayaran.'
        },
        'hrd.trip.review': {
            label: 'Tinjau pengajuan perjalanan dinas',
            description: 'Mengizinkan memeriksa kelengkapan pengajuan dan laporan perjalanan dinas sebelum persetujuan.'
        },
        'hrd.trip.self': {
            label: 'Ajukan dan kelola perjalanan dinas sendiri',
            description: 'Mengizinkan karyawan membuat pengajuan perjalanan dinas, melengkapi laporan realisasi, dan memantau statusnya sendiri.'
        },
        'hrd.trip.verify': {
            label: 'Verifikasi laporan dan bukti dinas',
            description: 'Mengizinkan memverifikasi dokumen pertanggungjawaban dan bukti pengeluaran perjalanan dinas.'
        },
        'hrd.trip.view': {
            label: 'Lihat daftar perjalanan dinas',
            description: 'Mengizinkan melihat daftar pengajuan perjalanan dinas karyawan tanpa mengubah atau menyetujui.'
        },
        'hrd.workflow.manage': {
            label: 'Kelola konfigurasi alur persetujuan',
            description: 'Mengizinkan mengatur aturan dan tahapan alur persetujuan pada modul HRIS.'
        },
        'hrd.workspace.access': {
            label: 'Akses ruang kerja HRIS',
            description: 'Mengizinkan membuka ruang kerja HRIS. Menu dan tindakan di dalamnya tetap memerlukan izin terkait.'
        },
        'hrd.workspace.switch': {
            label: 'Pindah ruang kerja Koperasi dan HRIS',
            description: 'Mengizinkan berpindah antara ruang kerja Koperasi dan HRIS bila akun memiliki akses pada keduanya.'
        }
    };

    function hrdPermissionGroup(permission) {
        const moduleKey = text(permission.module, '').toLowerCase();
        const groupKey = text(permission.group_label, '').toLowerCase();
        const codePrefix = text(permission.code, '').split('.')[0].toLowerCase();
        const secondSegment = text(permission.code, '').split('.')[1] || '';
        return hrdPermissionGroups[moduleKey]
            || hrdPermissionGroups[groupKey]
            || hrdPermissionGroups[secondSegment.toLowerCase()]
            || hrdPermissionGroups[codePrefix]
            || 'Akses HRIS lainnya';
    }

    function hrdPermissionCopy(permission) {
        const code = text(permission.code, '');
        if (hrdPermissionCatalog[code]) return hrdPermissionCatalog[code];
        const fallbackLabel = text(permission.name, 'Izin HRIS tambahan');
        return {
            label: fallbackLabel,
            description: 'Mengizinkan tindakan terkait ' + fallbackLabel.toLowerCase() + ' pada ruang kerja HRIS sesuai pemeriksaan otorisasi server.'
        };
    }

    function permissionGroup(permission) {
        const code = text(permission.code, '');
        if (code.startsWith('coop.') || text(permission.workspace, '') === 'cooperative') {
            return cooperativePermissionGroup(permission);
        }
        return hrdPermissionGroup(permission);
    }

    function permissionCopy(permission) {
        const code = text(permission.code, '');
        if (code.startsWith('coop.') || text(permission.workspace, '') === 'cooperative') {
            return cooperativePermissionCopy(permission);
        }
        return hrdPermissionCopy(permission);
    }

    function initializePermissionTooltips(container) {
        const jquery = window.jQuery;
        if (!jquery || !jquery.fn || typeof jquery.fn.tooltip !== 'function') return;
        jquery(container).find('[data-toggle="tooltip"]').tooltip({
            container: 'body',
            placement: 'top',
            trigger: 'hover focus click',
            template: '<div class="tooltip kj-access-permission-tooltip" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>'
        });
    }

    function showMessage(message, type) {
        const box = $('#accessMessage');
        if (!box) return;
        box.hidden = !message;
        box.textContent = message || '';
        box.className = 'kj-access-notice' + (type ? ' is-' + type : '');
    }

    function setLoading(loading) {
        state.loading = loading;
        const button = $('#accessSaveButton');
        if (button) {
            const role = selectedRole();
            button.disabled = loading || !canManage || !role || Number(role.is_system) === 1 || roleIsArchived(role) || !state.dirty;
        }
        const refresh = $('#accessRefreshButton');
        if (refresh) refresh.disabled = loading;
    }

    async function requestJson(url, options) {
        const response = await fetch(url, Object.assign({ credentials: 'same-origin', headers: { Accept: 'application/json' } }, options || {}));
        let payload;
        try { payload = await response.json(); } catch (error) { throw new Error('Server mengirim respons yang tidak dapat dibaca.'); }
        if (!response.ok || !payload.status) {
            const detail = payload.errors && typeof payload.errors === 'object' ? Object.values(payload.errors).flat().join(' ') : '';
            throw new Error([payload.message, detail].filter(Boolean).join(' ') || 'Permintaan belum dapat diproses.');
        }
        return payload;
    }

    function params(values) {
        const data = new URLSearchParams();
        Object.keys(values || {}).forEach((key) => {
            const value = values[key];
            if (value !== undefined && value !== null) data.set(key, value);
        });
        data.set('_hrd_csrf', csrf);
        return data;
    }

    function roleById(id) {
        return state.roles.find((role) => Number(role.id) === Number(id)) || null;
    }

    function selectedRole() {
        if (state.creating) return { id: 0, code: '', name: terms.newRole, workspace: state.workspace, is_system: 0, is_active: 1, permission_codes: [] };
        return roleById(state.selectedRoleId);
    }

    function roleIsArchived(role) {
        return role && (!Number(role.is_active) || Boolean(role.deleted_at));
    }

    function markDirty(dirty) {
        state.dirty = dirty;
        const diff = $('#accessDiff');
        const current = new Set(permissionCodesFromForm());
        const original = new Set(state.originalPermissionCodes);
        const added = Array.from(current).filter((code) => !original.has(code)).length;
        const removed = Array.from(original).filter((code) => !current.has(code)).length;
        if (diff) {
            diff.textContent = dirty
                ? ((added || removed) ? (terms.permissionCapital + ': +' + added + ' ditambah, -' + removed + ' dicabut.') : 'Ada perubahan detail ' + terms.role + ' yang belum disimpan.')
                : 'Belum ada perubahan.';
        }
        const role = selectedRole();
        const save = $('#accessSaveButton');
        if (save) save.disabled = state.loading || !canManage || !role || Number(role.is_system) === 1 || roleIsArchived(role) || !dirty;
    }

    function renderRoleList() {
        const list = $('#accessRoleList');
        const empty = $('#accessRoleEmpty');
        const query = ($('#accessRoleSearch')?.value || '').trim().toLowerCase();
        const visible = state.roles.filter((role) => !query || text(role.name, '').toLowerCase().includes(query) || text(role.code, '').toLowerCase().includes(query));
        $('#accessWorkspaceLabel').textContent = labels[state.workspace];
        $('#accessRoleCount').textContent = String(visible.length);
        list.replaceChildren();
        empty.hidden = visible.length > 0;
        visible.forEach((role) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'kj-access-role-item' + (Number(role.id) === Number(state.selectedRoleId) && !state.creating ? ' is-selected' : '');
            button.dataset.roleId = role.id;
            button.setAttribute('aria-label', 'Pilih ' + terms.role + ' ' + text(role.name, role.code));
            const name = document.createElement('span');
            name.className = 'kj-access-role-name';
            const title = document.createElement('span');
            title.textContent = text(role.name, role.code);
            name.appendChild(title);
            if (roleIsArchived(role)) {
                const badge = document.createElement('span');
                badge.className = 'badge badge-warning';
                badge.textContent = 'Arsip';
                name.appendChild(badge);
            }
            const code = document.createElement('span');
            code.className = 'kj-access-role-code';
            code.textContent = text(role.code, '-');
            const meta = document.createElement('span');
            meta.className = 'kj-access-role-meta';
            meta.textContent = (Number(role.is_system) ? 'Sistem' : terms.custom) + ' · ' + text(role.active_accounts, '0') + ' akun';
            button.append(name, code, meta);
            button.addEventListener('click', () => selectRole(Number(role.id)));
            list.appendChild(button);
        });
    }

    function renderRoleDetail() {
        const role = selectedRole();
        const empty = $('#accessDetailEmpty');
        const content = $('#accessDetailContent');
        if (!role) {
            empty.hidden = false;
            content.hidden = true;
            return;
        }
        empty.hidden = true;
        content.hidden = false;
        const system = Number(role.is_system) === 1;
        const archived = roleIsArchived(role);
        $('#accessRoleTitle').textContent = text(role.name, terms.newRole);
        $('#accessRoleMeta').textContent = state.creating ? 'Buat ' + terms.role + ' ' + terms.custom.toLowerCase() + ' untuk ' + labels[state.workspace] : text(role.code, '-') + ' · ' + labels[text(role.workspace, state.workspace)];
        const status = $('#accessRoleStatus');
        status.textContent = archived ? 'Diarsipkan' : 'Aktif';
        status.className = 'badge' + (archived ? ' is-archived' : '');
        $('#accessRoleCode').value = text(role.code, '');
        $('#accessRoleName').value = text(role.name, '');
        $('#accessRoleWorkspace').value = text(role.workspace, state.workspace) === 'hrd' ? 'hrd' : 'cooperative';
        $('#accessRoleCode').disabled = system || (!canManage && !state.creating);
        $('#accessRoleName').disabled = system || (!canManage && !state.creating);
        $('#accessRoleWorkspace').disabled = system || (!canManage && !state.creating);
        $('#accessSystemNote').hidden = !system;
        $('#accessArchiveButton').hidden = !canManage || system || archived || state.creating;
        $('#accessRestoreButton').hidden = !canManage || system || !archived || state.creating;
        state.originalPermissionCodes = Array.isArray(role.permission_codes) ? role.permission_codes.slice() : [];
        renderPermissions(role, system || !canManage || archived);
        renderAssignments(role);
        renderAccountOptions(role);
        markDirty(state.dirty);
    }

    function renderPermissions(role, disabled) {
        const container = $('#accessPermissionGroups');
        const jquery = window.jQuery;
        if (jquery && jquery.fn && typeof jquery.fn.tooltip === 'function') {
            jquery(container).find('[data-toggle="tooltip"]').tooltip('dispose');
        }
        container.replaceChildren();
        const selected = new Set(Array.isArray(role.permission_codes) ? role.permission_codes : []);
        const groups = {};
        state.permissions.forEach((permission) => {
            const group = permissionGroup(permission);
            if (!groups[group]) groups[group] = [];
            groups[group].push(permission);
        });
        const names = Object.keys(groups).sort((left, right) => left.localeCompare(right));
        if (!names.length) {
            $('#accessPermissionMessage').textContent = 'Katalog ' + terms.permission + ' belum tersedia untuk ' + (labels[state.workspace] || 'ruang kerja ini') + '.';
            return;
        }
        $('#accessPermissionMessage').textContent = disabled
            ? (Number(role.is_system) ? terms.roleCapital + ' sistem tidak dapat diubah.' : 'Anda tidak memiliki hak untuk mengubah ' + terms.role + ' ini.')
            : terms.permissionCapital + ' yang terlihat sudah dibatasi sesuai akses Anda.';
        names.forEach((group) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'kj-access-permission-group';
            const heading = document.createElement('h5');
            const groupTitle = document.createElement('span');
            groupTitle.textContent = group;
            const count = document.createElement('span');
            count.className = 'text-muted font-weight-normal';
            count.textContent = String(groups[group].length);
            heading.append(groupTitle, count);
            wrapper.appendChild(heading);
            groups[group].forEach((permission) => {
                const row = document.createElement('div');
                row.className = 'kj-access-permission';
                const label = document.createElement('label');
                label.className = 'kj-access-permission-choice';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.value = permission.code;
                checkbox.checked = selected.has(permission.code);
                checkbox.disabled = disabled;
                checkbox.addEventListener('change', () => markDirty(true));
                const main = document.createElement('span');
                main.className = 'kj-access-permission-main';
                const title = document.createElement('span');
                title.className = 'kj-access-permission-title';
                const name = document.createElement('span');
                const copy = permissionCopy(permission);
                name.textContent = copy.label;
                const risk = document.createElement('span');
                const riskCode = text(permission.risk_level, 'medium').toLowerCase();
                const riskName = riskLabels[riskCode] || riskCode;
                risk.className = 'kj-access-risk kj-access-risk-' + riskCode;
                risk.textContent = riskName;
                title.append(name, risk);
                const code = document.createElement('span');
                code.className = 'kj-access-permission-code';
                code.textContent = text(permission.code, '-');
                code.hidden = true;
                main.append(title, code);
                label.append(checkbox, main);
                row.appendChild(label);
                const info = document.createElement('button');
                info.type = 'button';
                info.className = 'kj-access-permission-info';
                info.setAttribute('aria-label', 'Penjelasan untuk izin: ' + copy.label);
                info.setAttribute('data-toggle', 'tooltip');
                info.setAttribute('data-placement', 'top');
                info.setAttribute('data-container', 'body');
                info.title = copy.description;
                const icon = document.createElement('i');
                icon.className = 'fas fa-info-circle';
                icon.setAttribute('aria-hidden', 'true');
                info.appendChild(icon);
                row.appendChild(info);
                wrapper.appendChild(row);
            });
            container.appendChild(wrapper);
        });
        initializePermissionTooltips(container);
    }

    function initAccountSelect2() {
        const select = $('#accessAccount');
        const jquery = window.jQuery;
        if (!select || !jquery || !jquery.fn || typeof jquery.fn.select2 !== 'function') return;
        const $select = jquery(select);
        if ($select.data('select2')) return;
        $select.select2({
            theme: 'bootstrap4',
            width: '100%',
            allowClear: true,
            placeholder: select.dataset.placeholder || 'Cari nama atau Nopek...',
            minimumInputLength: 0,
            language: {
                searching: () => 'Mencari akun...',
                loadingMore: () => 'Memuat akun lainnya...',
                noResults: () => 'Akun tidak ditemukan.',
                errorLoading: () => 'Gagal memuat daftar akun.'
            },
            ajax: {
                url: () => routes.roles,
                dataType: 'json',
                delay: 200,
                cache: false,
                headers: { Accept: 'application/json' },
                xhrFields: { withCredentials: true },
                data: (queryParams) => ({
                    resource: 'accounts',
                    workspace: state.workspace,
                    q: queryParams.term || '',
                    page: queryParams.page || 1,
                    per_page: 10
                }),
                processResults: (payload) => {
                    if (!payload || !payload.status) {
                        return { results: [], pagination: { more: false } };
                    }
                    const items = Array.isArray(payload.data?.items) ? payload.data.items : [];
                    return {
                        results: items.map((item) => ({
                            id: String(item.id),
                            text: text(item.label, text(item.nama, 'Akun #' + item.id))
                        })),
                        pagination: {
                            more: Boolean(payload.data?.has_more)
                        }
                    };
                }
            }
        });
    }

    function clearAccountSelection() {
        const select = $('#accessAccount');
        if (!select) return;
        const jquery = window.jQuery;
        select.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = select.dataset.placeholder || 'Cari nama atau Nopek...';
        select.appendChild(placeholder);
        select.value = '';
        if (jquery && jquery.fn && typeof jquery.fn.select2 === 'function' && jquery(select).data('select2')) {
            jquery(select).val(null).trigger('change');
        }
    }

    function renderAccountOptions(role) {
        const select = $('#accessAccount');
        if (!select) return;
        initAccountSelect2();
        const disabled = !canAssign || state.creating || !role || roleIsArchived(role);
        select.disabled = disabled;
        $('#accessAssignButton').disabled = disabled;
        const jquery = window.jQuery;
        if (jquery && jquery.fn && typeof jquery.fn.select2 === 'function' && jquery(select).data('select2')) {
            jquery(select).prop('disabled', disabled);
            if (disabled) clearAccountSelection();
        }
    }

    function renderAssignments(role) {
        const rows = $('#accessAssignmentRows');
        const list = role ? state.assignments.filter((assignment) => Number(assignment.role_id) === Number(role.id)) : [];
        const statusOf = (assignment) => assignment.assignment_status || 'active';
        const activeCount = list.filter((assignment) => statusOf(assignment) === 'active').length;
        const scheduledCount = list.filter((assignment) => statusOf(assignment) === 'scheduled').length;
        const historyCount = list.filter((assignment) => ['ended', 'cancelled'].includes(statusOf(assignment))).length;
        const counts = [activeCount + ' aktif'];
        if (scheduledCount) counts.push(scheduledCount + ' terjadwal');
        if (historyCount) counts.push(historyCount + ' riwayat');
        $('#accessAssignmentCount').textContent = counts.join(' · ');
        rows.replaceChildren();
        if (!list.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 3;
            td.className = 'text-muted text-center py-3';
            td.textContent = 'Belum ada ' + terms.assignment + ' untuk peran ini.';
            tr.appendChild(td);
            rows.appendChild(tr);
            return;
        }
        list.forEach((assignment) => {
            const tr = document.createElement('tr');
            const account = document.createElement('td');
            account.textContent = text(assignment.nama, 'Akun #' + assignment.idAnggota);
            const period = document.createElement('td');
            const status = statusOf(assignment);
            const statusLabels = {
                active: ['Aktif', 'badge-success'],
                scheduled: ['Terjadwal', 'badge-info'],
                ended: ['Berakhir', 'badge-secondary'],
                cancelled: ['Dibatalkan', 'badge-secondary']
            };
            const [statusLabel, statusClass] = statusLabels[status] || statusLabels.active;
            const periodText = status === 'cancelled'
                ? text(assignment.effective_from, '-') + ' · dibatalkan sebelum berlaku'
                : text(assignment.effective_from, '-') + ' s/d ' + text(assignment.effective_until, 'sekarang');
            period.append(document.createTextNode(periodText + ' '));
            const statusBadge = document.createElement('span');
            statusBadge.className = 'badge ' + statusClass;
            statusBadge.textContent = statusLabel;
            period.appendChild(statusBadge);
            const action = document.createElement('td');
            action.className = 'text-right';
            if (status === 'active' || status === 'scheduled') {
                const revoke = document.createElement('button');
                revoke.type = 'button';
                revoke.className = 'btn btn-sm btn-outline-danger';
                revoke.textContent = status === 'scheduled' ? 'Batalkan' : 'Cabut';
                revoke.disabled = !canAssign;
                revoke.addEventListener('click', () => revokeAssignment(assignment.id, status));
                action.appendChild(revoke);
            } else {
                action.textContent = '—';
                action.classList.add('text-muted');
            }
            tr.append(account, period, action);
            rows.appendChild(tr);
        });
    }

    async function loadRoles(preferredId) {
        setLoading(true);
        try {
            const query = new URLSearchParams({ workspace: state.workspace, include_archived: $('#accessIncludeArchived').checked ? '1' : '0' });
            const payload = await requestJson(routes.roles + '?' + query.toString());
            state.roles = Array.isArray(payload.data?.roles) ? payload.data.roles : [];
            state.assignments = Array.isArray(payload.data?.assignments) ? payload.data.assignments : [];
            state.accounts = Array.isArray(payload.data?.accounts) ? payload.data.accounts : [];
            const target = preferredId || state.selectedRoleId;
            state.creating = false;
            state.selectedRoleId = state.roles.some((role) => Number(role.id) === Number(target)) ? Number(target) : Number(state.roles[0]?.id || 0);
            renderRoleList();
            renderRoleDetail();
            await loadPermissions();
            renderRoleDetail();
        } catch (error) {
            showMessage(error.message, 'error');
            state.roles = [];
            state.assignments = [];
            renderRoleList();
            renderRoleDetail();
        } finally {
            setLoading(false);
            if (state.pendingWorkspace) {
                const nextWorkspace = state.pendingWorkspace;
                state.pendingWorkspace = null;
                if (nextWorkspace !== state.workspace) {
                    state.workspace = nextWorkspace;
                    clearAccountSelection();
                    setWorkspaceTabVisual(state.workspace);
                    void loadRoles();
                }
            }
        }
    }

    async function loadPermissions() {
        try {
            const query = new URLSearchParams({ workspace: state.workspace });
            const payload = await requestJson(routes.permissions + '?' + query.toString());
            state.permissions = Array.isArray(payload.data?.permissions) ? payload.data.permissions : [];
        } catch (error) {
            state.permissions = [];
            $('#accessPermissionMessage').textContent = error.message;
        }
    }

    function selectRole(id) {
        state.creating = false;
        state.selectedRoleId = id;
        markDirty(false);
        renderRoleList();
        renderRoleDetail();
    }

    function startNewRole() {
        state.creating = true;
        state.selectedRoleId = 0;
        markDirty(false);
        renderRoleList();
        renderRoleDetail();
        $('#accessRoleCode').focus();
    }

    function permissionCodesFromForm() {
        return $$('#accessPermissionGroups input[type="checkbox"]:checked').map((input) => input.value);
    }

    async function saveRole() {
        const form = $('#accessRoleForm');
        if (!form.checkValidity()) { form.classList.add('was-validated'); showMessage('Lengkapi kode dan nama ' + terms.role + ' dengan format yang benar.', 'error'); return; }
        const role = selectedRole();
        if (!role || (!state.creating && Number(role.is_system))) return;
        const button = $('#accessSaveButton');
        button.disabled = true;
        try {
            const crud = await requestJson(routes.roleCrud, { method: 'POST', body: params({
                id: state.creating ? '' : role.id,
                code: $('#accessRoleCode').value.trim(),
                name: $('#accessRoleName').value.trim(),
                workspace: $('#accessRoleWorkspace').value,
                original_code: state.creating ? '' : role.code,
                original_name: state.creating ? '' : role.name
            }), headers: { Accept: 'application/json' } });
            const id = Number(crud.data?.role_id || role.id);
            const permissionPayload = await requestJson(routes.rolePermissions, { method: 'POST', body: params({ role_id: id, workspace: state.workspace, permissions: JSON.stringify(permissionCodesFromForm()), expected_permissions: JSON.stringify(state.originalPermissionCodes) }), headers: { Accept: 'application/json' } });
            void permissionPayload;
            state.creating = false;
            state.selectedRoleId = id;
            markDirty(false);
            showMessage(terms.roleCapital + ' dan ' + terms.permission + ' berhasil disimpan.', 'success');
            await loadRoles(id);
        } catch (error) {
            showMessage(error.message, 'error');
        } finally { button.disabled = false; }
    }

    async function archiveOrRestore(restore) {
        const role = selectedRole();
        if (!role || Number(role.is_system) || !canManage) return;
        const action = restore ? 'pulihkan' : 'arsipkan';
        if (!window.confirm('Yakin ingin ' + action + ' ' + terms.role + ' ' + text(role.name, role.code) + '?')) return;
        try {
            await requestJson(restore ? routes.roleRestore : routes.roleArchive, { method: 'POST', body: params({ role_id: role.id, workspace: state.workspace }), headers: { Accept: 'application/json' } });
            showMessage(terms.roleCapital + ' berhasil ' + (restore ? 'dipulihkan.' : 'diarsipkan.'), 'success');
            await loadRoles(role.id);
        } catch (error) { showMessage(error.message, 'error'); }
    }

    async function assignRole(event) {
        event.preventDefault();
        const role = selectedRole();
        const account = $('#accessAccount').value;
        if (!role || !account || !canAssign) { showMessage('Pilih akun dan pastikan ' + terms.role + ' aktif.', 'error'); return; }
        try {
            await requestJson(routes.accountRoles, { method: 'POST', body: params({ account_id: account, role_code: role.code, workspace: state.workspace, effective_from: $('#accessEffectiveFrom').value || new Date().toISOString().slice(0, 10), effective_until: $('#accessEffectiveUntil').value }), headers: { Accept: 'application/json' } });
            showMessage(terms.roleCapital + ' berhasil diberikan kepada akun.', 'success');
            $('#accessAssignmentForm').reset();
            clearAccountSelection();
            $('#accessEffectiveFrom').value = new Date().toISOString().slice(0, 10);
            await loadRoles(role.id);
        } catch (error) { showMessage(error.message, 'error'); }
    }

    async function revokeAssignment(id, status) {
        const isScheduled = status === 'scheduled';
        const confirmation = isScheduled
            ? 'Batalkan penugasan ' + terms.role + ' yang belum berlaku?'
            : 'Cabut ' + terms.role + ' dari akun ini?';
        if (!canAssign || !window.confirm(confirmation)) return;
        try {
            const query = new URLSearchParams({ assignment_id: id });
            query.set('workspace', state.workspace);
            query.set('_hrd_csrf', csrf);
            await requestJson(routes.accountRoles + '?' + query.toString(), { method: 'DELETE', headers: { Accept: 'application/json', 'X-HRD-CSRF': csrf } });
            showMessage(isScheduled
                ? 'Penugasan ' + terms.role + ' berhasil dibatalkan.'
                : terms.roleCapital + ' berhasil dicabut dari akun.', 'success');
            await loadRoles(state.selectedRoleId);
        } catch (error) { showMessage(error.message, 'error'); }
    }

    async function showAudit() {
        if (!canAudit) return;
        const panel = $('#accessAuditPanel');
        const rows = $('#accessAuditRows');
        panel.hidden = false;
        rows.replaceChildren();
        const loading = document.createElement('tr');
        const cell = document.createElement('td'); cell.colSpan = 5; cell.className = 'text-muted text-center py-3'; cell.textContent = 'Memuat riwayat perubahan...'; loading.appendChild(cell); rows.appendChild(loading);
        try {
            const payload = await requestJson(routes.audit + '?workspace=' + encodeURIComponent(state.workspace));
            rows.replaceChildren();
            const logs = Array.isArray(payload.data?.logs) ? payload.data.logs : [];
            if (!logs.length) { cell.textContent = 'Belum ada perubahan tercatat.'; rows.appendChild(loading); return; }
            logs.forEach((log) => {
                const tr = document.createElement('tr');
                const workspaceText = workspaceLocked ? 'Koperasi' : (labels[log.workspace] || text(log.workspace, '-'));
                [log.created_at, log.actor_name || ('Akun #' + log.actor_id), log.action, text(log.target_type, '-') + ' #' + text(log.target_id, '-'), workspaceText].forEach((value) => { const td = document.createElement('td'); td.textContent = text(value, '-'); tr.appendChild(td); });
                rows.appendChild(tr);
            });
        } catch (error) { showMessage(error.message, 'error'); }
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function setWorkspaceTabVisual(workspace) {
        $$('[data-workspace-tab]').forEach((item) => { const active = item.dataset.workspaceTab === workspace; item.classList.toggle('is-active', active); item.setAttribute('aria-selected', active ? 'true' : 'false'); });
    }

    $$('[data-workspace-tab]').forEach((button) => button.addEventListener('click', async () => {
        const workspace = button.dataset.workspaceTab;
        if (workspace === state.workspace && !state.pendingWorkspace) return;
        if (state.loading) {
            state.pendingWorkspace = workspace;
            setWorkspaceTabVisual(workspace);
            return;
        }
        state.workspace = workspace;
        state.selectedRoleId = 0;
        clearAccountSelection();
        setWorkspaceTabVisual(workspace);
        await loadRoles();
    }));
    $('#accessRoleSearch')?.addEventListener('input', renderRoleList);
    $('#accessIncludeArchived')?.addEventListener('change', () => loadRoles());
    $('#accessRefreshButton')?.addEventListener('click', () => loadRoles(state.selectedRoleId));
    $('#accessNewRoleButton')?.addEventListener('click', startNewRole);
    $('#accessSaveButton')?.addEventListener('click', saveRole);
    $('#accessArchiveButton')?.addEventListener('click', () => archiveOrRestore(false));
    $('#accessRestoreButton')?.addEventListener('click', () => archiveOrRestore(true));
    $('#accessAssignmentForm')?.addEventListener('submit', assignRole);
    $('#accessAuditButton')?.addEventListener('click', showAudit);
    $('#accessAuditClose')?.addEventListener('click', () => { $('#accessAuditPanel').hidden = true; });
    $('#accessReadPreset')?.addEventListener('click', () => { if (!canManage) return; $$('#accessPermissionGroups input[type="checkbox"]').forEach((input) => { input.checked = /(^|\.)(view|self)(\.|$)/i.test(input.value) || /\.dashboard\.view$/.test(input.value); }); markDirty(true); });
    $('#accessClearPreset')?.addEventListener('click', () => { if (!canManage) return; $$('#accessPermissionGroups input[type="checkbox"]').forEach((input) => { input.checked = false; }); markDirty(true); });
    $('#accessRoleForm')?.addEventListener('input', () => markDirty(true));
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const jquery = window.jQuery;
        if (jquery && jquery.fn && typeof jquery.fn.tooltip === 'function') {
            jquery(page).find('[data-toggle="tooltip"]').tooltip('hide');
        }
    });

    const today = new Date().toISOString().slice(0, 10);
    $('#accessEffectiveFrom').value = today;
    loadRoles();
}());

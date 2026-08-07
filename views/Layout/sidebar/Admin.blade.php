@php
    use app\Model\AnggotaNew;
    // dd(AnggotaNew::getBelumVerif());
@endphp
<ul class="navbar-nav bg-1 shadow sidebar rounded-left sidebar-dark accordion "
    style="background-size: cover;background:no-repeat center center fixed" id="accordionSidebar">
    <!-- Sidebar - Brand -->
    <div class="py-2 px-0 rounded-left" style="background: #F1F2B5">
        <img src="upload/logo.png" alt="..." class=" img-fluid shadow-lg ">
    </div>
    <!-- Divider -->
    <hr class="sidebar-divider my-0">
    <!-- Nav Item - Dashboard -->

    <li class="nav-item <?php if ($data['link'] == 'Beranda'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Beranda">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Beranda</span></a>
    </li>

    <li class="nav-item <?php if ($data['link'] == 'Profil'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Profil">
            <i class="fas fa-fw fa-user"></i>
            <span>Profil</span></a>
    </li>

    <li class="nav-item <?php if ($data['link'] == 'Pengurus'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Pengurus">
            <i class="fas fa-fw fa-users-cog"></i>
            <span>Pengurus</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Pengawas'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Pengawas">
            <i class="fas fa-fw fa-user-secret"></i>
            <span>Pengawas</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Pegawai'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Pegawai">
            <i class="fas fa-fw fa-id-badge"></i>
            <span>Pegawai</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Anggota'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Master-Anggota">
            <div class="d-flex justify-content-between">
                <div><i class="fas fa-fw fa-users"></i>
                    <span>Anggota</span>
                </div><span class="badge badge-danger">{{ AnggotaNew::getBelumVerif()->count() }}</span>
            </div>
        </a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Simpanan'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Simpanan">
            <i class="fas fa-fw fa-handshake"></i>
            <span>Simpanan</span></a>
    </li>
    <li class="nav-item py-0 <?php if ($data['induk'] == 'TabunganUmroh'): ?> active <?php endif;?>">
        <a class="nav-link text-light py-2 collapsed" href="#" data-toggle="collapse" data-target="#collapseUmroh"
            aria-expanded="true" aria-controls="collapseUmroh">
            <i class="fas fa-fw fa-kaaba"></i>
            <span>Tabungan Umroh</span>
        </a>
        <div id="collapseUmroh" class="collapse <?php if ($data['induk'] == 'TabunganUmroh'): ?> show <?php endif;?>"
            aria-labelledby="headingUmroh" data-parent="#accordionSidebar">
            <div class="bg-white text-wrap py-2 collapse-inner rounded">
                <h6 class="collapse-header">Umroh :</h6>
                <a class="collapse-item <?php if ($data['link'] == 'TabunganUmrohAdmin'): ?> text-info active <?php endif;?>"
                    href="TabunganUmrohAdmin">Tabungan Anggota</a>
                <a class="collapse-item <?php if ($data['link'] == 'PaketUmroh'): ?> text-info active <?php endif;?>"
                    href="PaketUmroh">Paket Umroh</a>
                <a class="collapse-item <?php if ($data['link'] == 'JadwalUmroh'): ?> text-info active <?php endif;?>"
                    href="JadwalUmroh">Jadwal Keberangkatan</a>
            </div>
        </div>
    </li>
    <li class="nav-item py-0 <?php if ($data['induk'] == 'Master'): ?> active <?php endif;?>">
        <a class="nav-link text-light py-2 collapsed" href="#" data-toggle="collapse" data-target="#collapseTwo"
            aria-expanded="true" aria-controls="collapseTwo">
            <i class="fas fa-fw fa-book"></i>
            <span>Buku 16</span>
        </a>
        <div id="collapseTwo" class="collapse <?php if ($data['induk'] == 'Master'): ?> show <?php endif;?>"
            aria-labelledby="headingTwo" data-parent="#accordionSidebar">
            <div class="bg-white text-wrap py-2 collapse-inner rounded">
                <h6 class="collapse-header">Buku :</h6>
                <a class="collapse-item <?php if ($data['link'] == 'Anggota'): ?> text-info active <?php endif;?>"
                    href="Master-Anggota">Daftar Anggota</a>
                <a class="collapse-item <?php if ($data['link'] == 'Pengurus'): ?> text-info active <?php endif;?> "
                    href="Pengurus">Daftar Pengurus</a>
                <a class="collapse-item <?php if ($data['link'] == 'Pengawas'): ?> text-info active <?php endif;?> "
                    href="Pengawas">Daftar Pengawas</a>
                <a class="collapse-item <?php if ($data['link'] == 'Pegawai'): ?> text-info active <?php endif;?>"
                    href="Pegawai">Daftar Pegawai</a>
                <a class="collapse-item <?php if ($data['link'] == 'Simpanan'): ?> text-info active <?php endif;?>"
                    href="Simpanan">Daftar Simpanan</a>
                <a class="collapse-item <?php if ($data['link'] == 'NotulenRapatAnggota'): ?> text-info active <?php endif;?>"
                    href="NotulenRapatAnggota">Notulen Rapat Umum</a>
                <a class="collapse-item <?php if ($data['link'] == 'NotulenRapatPengurus'): ?> text-info active <?php endif;?>"
                    href="NotulenRapatPengurus">Notulen Rapat Pengurus</a>
                <a class="collapse-item <?php if ($data['link'] == 'NotulenRapatPengawas'): ?> text-info active <?php endif;?>"
                    href="NotulenRapatPengawas">Notulen Rapat Pengawas</a>
                <a class="collapse-item <?php if ($data['link'] == 'CatatanKejadianPenting'): ?> text-info active <?php endif;?>"
                    href="CatatanKejadianPenting">Catatan Kejadian Penting</a>
                <a class="collapse-item <?php if ($data['link'] == 'AnjuranPejabatKoperasi'): ?> text-info active <?php endif;?>"
                    href="AnjuranPejabatKoperasi">Anjuran Pejabat Koperasi</a>
                <a class="collapse-item text-wrap <?php if ($data['link'] == 'AnjuranPenjabatPemerintahLainnya'): ?> text-info active <?php endif;?>"
                    href="AnjuranPenjabatPemerintahLainnya">Anjuran Pejabat Pemerintah Lainnya</a>
                <a class="collapse-item <?php if ($data['link'] == 'SaranAnggota'): ?> text-info active <?php endif;?>"
                    href="SaranAnggota">Saran Anggota</a>
                <a class="collapse-item <?php if ($data['link'] == 'BukuTamu'): ?> text-info active <?php endif;?>" href="BukuTamu">Buku
                    Tamu</a>
                <a class="collapse-item <?php if ($data['link'] == 'Inventaris'): ?> text-info active <?php endif;?>"
                    href="Inventaris">Inventaris</a>
                <a class="collapse-item <?php if ($data['link'] == 'CatatanPengawas'): ?> text-info active <?php endif;?>"
                    href="CatatanPengawas">Catatan Pengawas</a>
                <a class="collapse-item <?php if ($data['link'] == 'AgendaSuratMasuk'): ?> text-info active <?php endif;?>"
                    href="AgendaSuratMasuk">Agenda Surat Masuk</a>
                <a class="collapse-item <?php if ($data['link'] == 'AgendaSuratKeluar'): ?> text-info active <?php endif;?>"
                    href="AgendaSuratKeluar">Agenda Surat Keluar</a>


            </div>
        </div>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Upload-data'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Upload-data">
            <i class="fas fa-fw fa-upload"></i>
            <span>Upload Data</span></a>
    </li>


    <li class="nav-item <?php if ($data['link'] == 'SuratKuasaOnline'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="SuratKuasaOnline">
            <i class="fas fa-fw fa-file-alt"></i>
            <span>Surat Kuasa Online</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Log'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Log">
            <i class="fas fa-fw fa-calendar-alt"></i>
            <span>Log</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Sessions'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Sessions">
            <i class="fas fa-fw fa-desktop"></i>
            <span>Sessions</span></a>
    </li>





    <li class="nav-item <?php if ($data['link'] == 'Logout'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Logout">
            <i class="fas fa-fw fa-sign-out-alt"></i>
            <span>Logout</span></a>
    </li>

    <!-- Divider -->
    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block">
    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button style="display: none;" class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
</ul>

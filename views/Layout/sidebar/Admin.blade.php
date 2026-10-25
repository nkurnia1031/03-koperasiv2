@php
    use app\Model\AnggotaNew;
    use app\Access\AccessPermissionGate;
    use app\Access\Kernel\NavigationProvider;
    $cooperativeNav = new NavigationProvider(new AccessPermissionGate(app\DB::con()));
    $cooperativeActorId = (int) (($Session['admin']->idAnggota ?? 0));
    $canCooperativeRoute = static fn (string $route): bool => $cooperativeNav->allowsCooperativeRoute($route, $cooperativeActorId);
    // dd(AnggotaNew::getBelumVerif());
@endphp
<nav class="cooperative-sidebar-landmark" aria-label="Navigasi koperasi">
<div class="bg-3 shadow sidebar rounded-left sidebar-dark accordion cooperative-sidebar cooperative-admin-sidebar"
    id="accordionSidebar">
    <div class="cooperative-sidebar-brand">
        <img src="upload/logo.png" alt="Logo Koperasi Pekerja Putri Tujuh" class="cooperative-sidebar-logo">
    </div>
    <div class="cooperative-sidebar-menu" ss-container>
<ul class="navbar-nav" role="list" aria-label="Navigasi koperasi">
    <!-- Divider -->
    <li class="sidebar-static-item"><hr class="sidebar-divider my-0"></li>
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

    @if ($canCooperativeRoute('Pengurus'))
    <li class="nav-item <?php if ($data['link'] == 'Pengurus'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Pengurus">
            <i class="fas fa-fw fa-users-cog"></i>
            <span>Pengurus</span></a>
    </li>
    @endif
    @if ($canCooperativeRoute('Pengawas'))
    <li class="nav-item <?php if ($data['link'] == 'Pengawas'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Pengawas">
            <i class="fas fa-fw fa-user-secret"></i>
            <span>Pengawas</span></a>
    </li>
    @endif
    @if ($canCooperativeRoute('Pegawai'))
    <li class="nav-item <?php if ($data['link'] == 'Pegawai'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Pegawai">
            <i class="fas fa-fw fa-id-badge"></i>
            <span>Pegawai</span></a>
    </li>
    @endif
    @if ($canCooperativeRoute('Master-Anggota'))
    <li class="nav-item <?php if (in_array(($data['link'] ?? ''), ['Anggota', 'Master-Anggota'], true)): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Master-Anggota">
            <div class="d-flex justify-content-between">
                <div><i class="fas fa-fw fa-users"></i>
                    <span>Anggota</span>
                </div><span class="badge badge-danger">{{ AnggotaNew::getBelumVerif()->count() }}</span>
            </div>
        </a>
    </li>
    @endif
    @if ($canCooperativeRoute('Simpanan'))
    <li class="nav-item <?php if ($data['link'] == 'Simpanan'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Simpanan">
            <i class="fas fa-fw fa-handshake"></i>
            <span>Simpanan</span></a>
    </li>
    @endif
    @if ($canCooperativeRoute('TabunganUmrohAdmin'))
    <li class="nav-item py-0 <?php if (($data['induk'] ?? '') == 'TabunganUmroh'): ?> active <?php endif;?>">
        <a class="nav-link text-light py-2 collapsed" href="#" data-toggle="collapse" data-target="#collapseUmroh"
            aria-expanded="true" aria-controls="collapseUmroh">
            <i class="fas fa-fw fa-kaaba"></i>
            <span>Tabungan Umroh</span>
        </a>
        <div id="collapseUmroh" class="collapse <?php if (($data['induk'] ?? '') == 'TabunganUmroh'): ?> show <?php endif;?>"
            aria-labelledby="headingUmroh" data-parent="#accordionSidebar">
            <div class="bg-white text-wrap py-2 collapse-inner rounded">
                <h6 class="collapse-header">Umroh :</h6>
                @if ($canCooperativeRoute('TabunganUmrohAdmin'))<a class="collapse-item <?php if ($data['link'] == 'TabunganUmrohAdmin'): ?> text-info active <?php endif;?>"
                    href="TabunganUmrohAdmin">Tabungan Anggota</a>@endif
                @if ($canCooperativeRoute('PaketUmroh'))<a class="collapse-item <?php if ($data['link'] == 'PaketUmroh'): ?> text-info active <?php endif;?>"
                    href="PaketUmroh">Paket Umroh</a>@endif
                @if ($canCooperativeRoute('JadwalUmroh'))<a class="collapse-item <?php if ($data['link'] == 'JadwalUmroh'): ?> text-info active <?php endif;?>"
                    href="JadwalUmroh">Jadwal Keberangkatan</a>@endif
            </div>
        </div>
    </li>
    @endif
    <li class="nav-item py-0 <?php if (($data['induk'] ?? '') == 'Master'): ?> active <?php endif;?>">
        <a class="nav-link text-light py-2 collapsed" href="#" data-toggle="collapse" data-target="#collapseTwo"
            aria-expanded="true" aria-controls="collapseTwo">
            <i class="fas fa-fw fa-book"></i>
            <span>Buku 16</span>
        </a>
        <div id="collapseTwo" class="collapse <?php if (($data['induk'] ?? '') == 'Master'): ?> show <?php endif;?>"
            aria-labelledby="headingTwo" data-parent="#accordionSidebar">
            <div class="bg-white text-wrap py-2 collapse-inner rounded">
                <h6 class="collapse-header">Buku :</h6>
                @if ($canCooperativeRoute('Master-Anggota'))<a class="collapse-item <?php if (in_array(($data['link'] ?? ''), ['Anggota', 'Master-Anggota'], true)): ?> text-info active <?php endif;?>"
                    href="Master-Anggota">Daftar Anggota</a>
                @endif
                @if ($canCooperativeRoute('Pengurus'))<a class="collapse-item <?php if ($data['link'] == 'Pengurus'): ?> text-info active <?php endif;?> "
                    href="Pengurus">Daftar Pengurus</a>
                @endif
                @if ($canCooperativeRoute('Pengawas'))<a class="collapse-item <?php if ($data['link'] == 'Pengawas'): ?> text-info active <?php endif;?> "
                    href="Pengawas">Daftar Pengawas</a>
                @endif
                @if ($canCooperativeRoute('Pegawai'))<a class="collapse-item <?php if ($data['link'] == 'Pegawai'): ?> text-info active <?php endif;?>"
                    href="Pegawai">Daftar Pegawai</a>
                @endif
                @if ($canCooperativeRoute('Simpanan'))<a class="collapse-item <?php if ($data['link'] == 'Simpanan'): ?> text-info active <?php endif;?>"
                    href="Simpanan">Daftar Simpanan</a>
                @endif
                @if ($canCooperativeRoute('NotulenRapatAnggota'))<a class="collapse-item <?php if ($data['link'] == 'NotulenRapatAnggota'): ?> text-info active <?php endif;?>"
                    href="NotulenRapatAnggota">Notulen Rapat Umum</a>
                @endif
                @if ($canCooperativeRoute('NotulenRapatPengurus'))<a class="collapse-item <?php if ($data['link'] == 'NotulenRapatPengurus'): ?> text-info active <?php endif;?>"
                    href="NotulenRapatPengurus">Notulen Rapat Pengurus</a>
                @endif
                @if ($canCooperativeRoute('NotulenRapatPengawas'))<a class="collapse-item <?php if ($data['link'] == 'NotulenRapatPengawas'): ?> text-info active <?php endif;?>"
                    href="NotulenRapatPengawas">Notulen Rapat Pengawas</a>
                @endif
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
                @if ($canCooperativeRoute('AgendaSuratMasuk'))<a class="collapse-item <?php if ($data['link'] == 'AgendaSuratMasuk'): ?> text-info active <?php endif;?>"
                    href="AgendaSuratMasuk">Agenda Surat Masuk</a>
                @endif
                @if ($canCooperativeRoute('AgendaSuratKeluar'))<a class="collapse-item <?php if ($data['link'] == 'AgendaSuratKeluar'): ?> text-info active <?php endif;?>"
                    href="AgendaSuratKeluar">Agenda Surat Keluar</a>
                @endif


            </div>
        </div>
    </li>
    @if ($canCooperativeRoute('Koperasi-Access-Role'))
    <li class="nav-item py-0 {{ (($data['link'] ?? '') === 'Koperasi-Access-Role') ? 'active' : '' }}">
        <a class="nav-link" href="Koperasi-Access-Role">
            <i class="fas fa-user-shield" aria-hidden="true"></i><span>Role &amp; Akses Koperasi</span>
        </a>
    </li>
    @endif
    @if (!empty($Session['hrdCanAccess']))
    <li class="nav-item cooperative-workspace-switch-item">
        <form method="post" action="Workspace-Switch" class="cooperative-workspace-switch-form">
            <input type="hidden" name="workspace" value="hrd">
            <input type="hidden" name="_hrd_csrf" value="{{ (new \app\HRD\Support\CsrfGuard())->token() }}">
            <button type="submit" class="btn btn-sm btn-outline-light btn-block text-left cooperative-sidebar-switch" title="Buka workspace HRIS">
                <i class="fas fa-exchange-alt mr-1" aria-hidden="true"></i>Buka HRIS KJPPT
            </button>
        </form>
    </li>
    @endif
    @if ($canCooperativeRoute('Upload-data'))
    <li class="nav-item <?php if ($data['link'] == 'Upload-data'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Upload-data">
            <i class="fas fa-fw fa-upload"></i>
            <span>Upload Data</span></a>
    </li>
    @endif


    @if ($canCooperativeRoute('SuratKuasaOnline'))
    <li class="nav-item <?php if ($data['link'] == 'SuratKuasaOnline'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="SuratKuasaOnline">
            <i class="fas fa-fw fa-file-alt"></i>
            <span>Surat Kuasa Online</span></a>
    </li>
    @endif
    @if ($canCooperativeRoute('Log'))
    <li class="nav-item <?php if ($data['link'] == 'Log'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Log">
            <i class="fas fa-fw fa-calendar-alt"></i>
            <span>Log</span></a>
    </li>
    @endif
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
    <li class="sidebar-static-item"><hr class="sidebar-divider d-none d-md-block"></li>
    <!-- Sidebar Toggler (Sidebar) -->
    <li class="sidebar-static-item text-center d-none d-md-inline">
        <button style="display: none;" class="rounded-circle border-0" id="sidebarToggle"></button>
    </li>
</ul>
</div>
</div>
</nav>

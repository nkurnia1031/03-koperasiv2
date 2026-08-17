@php
    use app\Access\AccessPermissionGate;
    use app\Access\Kernel\NavigationProvider;
    $cooperativeNav = new NavigationProvider(new AccessPermissionGate(app\DB::con()));
    $cooperativeActorId = (int) (($Session['admin']->idAnggota ?? 0));
    $canCooperativeRoute = static fn (string $route): bool => $cooperativeNav->allowsCooperativeRoute($route, $cooperativeActorId);
@endphp
<nav class="cooperative-sidebar-landmark" aria-label="Navigasi koperasi">
<ul class="navbar-nav bg-3 shadow sidebar rounded-left sidebar-dark accordion cooperative-sidebar"
    id="accordionSidebar" role="list" aria-label="Navigasi koperasi">
    <!-- Sidebar - Brand -->
    <li class="sidebar-static-item p-0">
        <div class="cooperative-sidebar-brand">
            <img src="upload/logo.png" alt="Logo Koperasi Pekerja Putri Tujuh" class="cooperative-sidebar-logo">
        </div>
    </li>
    <!-- Divider -->
    <li class="sidebar-static-item"><hr class="sidebar-divider my-0"></li>
    <!-- Nav Item - Dashboard -->

    <li class="nav-item <?php if ($data['link'] == 'Beranda'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Beranda" <?php if ($data['link'] == 'Beranda'): ?> aria-current="page" <?php endif;?> >
            <i class="fas fa-fw fa-home"></i>
            <span>Beranda</span></a>
    </li>

    <li class="nav-item <?php if ($data['link'] == 'Profil'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Profil" <?php if ($data['link'] == 'Profil'): ?> aria-current="page" <?php endif;?> >
            <i class="fas fa-fw fa-user"></i>
            <span>Profil</span></a>
    </li>


    @if ($canCooperativeRoute('Simpanan'))
    <li class="nav-item <?php if ($data['link'] == 'Simpanan'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Simpanan" <?php if ($data['link'] == 'Simpanan'): ?> aria-current="page" <?php endif;?> >
            <i class="fas fa-fw fa-handshake"></i>
            <span>Simpanan</span></a>
    </li>
    @endif
    @if ($canCooperativeRoute('TabunganUmroh'))
    <li class="nav-item <?php if ($data['link'] == 'TabunganUmroh'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="TabunganUmroh" <?php if ($data['link'] == 'TabunganUmroh'): ?> aria-current="page" <?php endif;?> >
            <i class="fas fa-fw fa-kaaba"></i>
            <span>Tabungan Umroh</span></a>
    </li>
    @endif
    <li class="nav-item <?php if ($data['link'] == 'SaranAnggota'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="SaranAnggota" <?php if ($data['link'] == 'SaranAnggota'): ?> aria-current="page" <?php endif;?> >
            <i class="fas fa-fw fa-comments"></i>
            <span>Saran Anggota</span></a>
    </li>
    @if ($canCooperativeRoute('SuratKuasaOnline'))
    <li class="nav-item <?php if ($data['link'] == 'SuratKuasaOnline'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="SuratKuasaOnline" <?php if ($data['link'] == 'SuratKuasaOnline'): ?> aria-current="page" <?php endif;?> >
            <i class="fas fa-fw fa-file-alt"></i>
            <span>Surat Kuasa Online</span></a>
    </li>
    @endif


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
</nav>

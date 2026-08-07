<ul class="navbar-nav bg-1 shadow sidebar rounded-left sidebar-dark accordion"
    style="background-size: cover;background:no-repeat center center fixed" id="accordionSidebar">
    <!-- Sidebar - Brand -->
    <div class="py-2 px-0 rounded-left" style="background: #F1F2B5">
        <img src="upload/logo.png" alt="..." class=" img-fluid shadow-lg ">
    </div>
    <!-- Divider -->
    <hr class="sidebar-divider my-0">
    <!-- Nav Item - Dashboard -->

    <li class="nav-item <?php if ($data['link'] == 'Profil'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Profil">
            <i class="fas fa-fw fa-user"></i>
            <span>Profil</span></a>
    </li>


    <li class="nav-item <?php if ($data['link'] == 'Simpanan'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Simpanan">
            <i class="fas fa-fw fa-handshake"></i>
            <span>Simpanan</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'TabunganUmroh'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="TabunganUmroh">
            <i class="fas fa-fw fa-kaaba"></i>
            <span>Tabungan Umroh</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'SaranAnggota'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="SaranAnggota">
            <i class="fas fa-fw fa-comments"></i>
            <span>Saran Anggota</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'SuratKuasaOnline'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="SuratKuasaOnline">
            <i class="fas fa-fw fa-file-alt"></i>
            <span>Surat Kuasa Online</span></a>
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

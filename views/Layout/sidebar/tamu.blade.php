<nav class="cooperative-sidebar-landmark" aria-label="Navigasi koperasi">
<div class="bg-3 shadow sidebar rounded-left sidebar-dark accordion cooperative-sidebar"
    id="accordionSidebar">
    <div class="cooperative-sidebar-brand">
        <img src="upload/logo.png" alt="Logo Koperasi Pekerja Putri Tujuh" class="cooperative-sidebar-logo">
    </div>
    <div class="cooperative-sidebar-menu" ss-container>
<ul class="navbar-nav" role="list" aria-label="Navigasi koperasi">
    <!-- Divider -->
    <li class="sidebar-static-item"><hr class="sidebar-divider my-0"></li>
    <!-- Nav Item - Dashboard -->
    <li class="nav-item <?php if ($data['link'] == 'Daftar'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Daftar">
            <i class="fas fa-fw fa-address-card"></i>
            <span>Daftar</span></a>
    </li>
    <li class="nav-item <?php if ($data['link'] == 'Login'): ?> active <?php endif;?> ">
        <a class="nav-link text-white" href="Login">
            <i class="fas fa-fw fa-lock"></i>
            <span>Login</span></a>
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

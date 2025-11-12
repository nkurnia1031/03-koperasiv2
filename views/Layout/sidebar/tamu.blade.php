<ul class="navbar-nav bg-1 shadow sidebar rounded-left sidebar-dark accordion"
    style="background-size: cover;background:no-repeat center center fixed" id="accordionSidebar">
    <!-- Sidebar - Brand -->
    <div class="py-2 px-0 rounded-left" style="background: #F1F2B5">
        <img src="upload/logo.png" alt="..." class=" img-fluid shadow-lg ">
    </div>
    <!-- Divider -->
    <hr class="sidebar-divider my-0">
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
    <hr class="sidebar-divider d-none d-md-block">
    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button style="display: none;" class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
</ul>

<!DOCTYPE html>
<html lang="en">
@include('Layout.head')
@yield('css')

<body id="page-top" class="bg-1">

    <!-- Page Wrapper -->
    <div id="wrapper" class="bg-1 rounded"
        style="padding-right: 2vw;padding-left: 2vw;padding-top: 3vh;padding-bottom: 3vh; ">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-1 shadow sidebar rounded-left sidebar-dark accordion"
            style="background-size: cover;background:no-repeat center center fixed" id="accordionSidebar">
            <!-- Sidebar - Brand -->
            <div class="py-2 px-0 rounded-left" style="background: #F1F2B5">
                <img src="upload/logo.png" alt="..." class=" img-fluid shadow-lg ">
            </div>
            <!-- Divider -->
            <hr class="sidebar-divider my-0">
            <!-- Nav Item - Dashboard -->

            <?php if (isset($Session['admin'])): ?>

            <?php if (in_array($Session['admin']->level, ['Admin'])): ?>
            <li class="nav-item <?php if ($data['link'] == 'Anggota'): ?> active <?php endif;?> ">
                <a class="nav-link text-white" href="Master-Anggota">
                    <i class="fas fa-fw fa-users"></i>
                    <span>Data Anggota</span></a>
            </li>


            <?php endif;?>

            <li class="nav-item <?php if ($data['link'] == 'Profil'): ?> active <?php endif;?> ">
                <a class="nav-link text-white" href="Profil">
                    <i class="fas fa-fw fa-user"></i>
                    <span>Profil</span></a>
            </li>


            <li class="nav-item <?php if ($data['link'] == 'Logout'): ?> active <?php endif;?> ">
                <a class="nav-link text-white" href="Logout">
                    <i class="fas fa-fw fa-sign-out-alt"></i>
                    <span>Logout</span></a>
            </li>
            <?php else: ?>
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
            <?php endif;?>
            <!-- Divider -->
            <!-- Divider -->
            <hr class="sidebar-divider d-none d-md-block">
            <!-- Sidebar Toggler (Sidebar) -->
            <div class="text-center d-none d-md-inline">
                <button style="display: none;" class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>
        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex rounded-right shadow-lg flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <!-- Sidebar Toggle (Topbar) -->
                    <div class="d-flex align-items-center">
                        <button id="sidebarToggleTop" class="btn btn-link  rounded-circle mr-3">
                            <i class="fa fa-bars"></i>
                        </button>
                        <h5 class="py-0 my-0">
                            <i class="fa text-info <?php echo $data['icon']; ?>"></i>
                            <?php echo $data['judul']; ?>
                        </h5>
                    </div>
                    <!-- Topbar Search -->
                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ml-auto">
                        <!-- Nav Item - Search Dropdown (Visible Only XS) -->
                        <!-- Nav Item - Alerts -->
                        <li class="nav-item dropdown no-arrow ml-0">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="btn btn-outline-dark" id="datetime">Selamat Datang,
                                    <strong>Pengunjung</strong></span>
                            </a>
                            <!-- Dropdown - User Information -->
                        </li>

                        <div class="topbar-divider d-none d-sm-block mr-0">
                        </div>
                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow ml-0">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <?php if (isset($Session['admin'])): ?>
                                <div class="d-flex flex-column">
                                    <span class=" d-none d-lg-inline text-gray-600 small">Selamat Datang, <strong>
                                            <?php echo $Session['admin']->level; ?></strong></span>
                                    <span class="small text-dark"> <?php echo $Session['admin']->nama; ?></span>
                                </div>
                                <?php if ($Session['admin']->level): ?>
                                <?php else: ?>
                                <?php endif;?>

                                <?php else: ?>
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">Selamat Datang,
                                    <strong>Pengunjung</strong></span>
                                <?php endif;?>
                            </a>
                            <!-- Dropdown - User Information -->
                        </li>
                    </ul>
                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">
                    {{ $GLOBALS['msg']->display() }}
                    @yield('isi')

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; Koperasi Pekerja Putri Tujuh 2023</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="login.html">Logout</a>
                </div>
            </div>
        </div>
    </div>
    @yield('modal')
    @include('Layout.js')
    @yield('js')
</body>

</html>

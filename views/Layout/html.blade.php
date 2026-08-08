<!DOCTYPE html>
<html lang="en">
@php use app\HRD\Support\CsrfGuard; @endphp
@include('Layout.head')
@yield('css')

<body id="page-top" class="bg-1 {{ (($data['workspace'] ?? '') === 'hrd') ? 'hris-workspace' : ((isset($Session['admin'])) ? 'cooperative-workspace' : '') }}">

    @if (($data['workspace'] ?? '') === 'hrd')
    <style>
        .hris-sidebar-brand { background: #F1F2B5; }
        .hris-sidebar-brand img { display: block; width: 100%; max-height: 104px; object-fit: contain; }
        .hris-sidebar-title { letter-spacing: .08em; border-bottom: 1px solid rgba(255,255,255,.18); }
        .hris-sidebar .nav-item .nav-link { transition: background-color .15s ease, padding-left .15s ease; }
        .hris-sidebar .nav-item.active .nav-link,
        .hris-sidebar .nav-item .nav-link:hover { background: rgba(255,255,255,.12); padding-left: 1.15rem; }
        .hris-sidebar .nav-item.active .nav-link i { color: #fff; }
        .hris-bottom-nav { display: none; }
        @media (max-width: 991.98px) {
            .hris-workspace #wrapper { padding: 0 0 74px !important; min-height: 100vh; }
            .hris-workspace #content-wrapper { width: 100%; min-width: 0; }
            .hris-workspace .hris-sidebar { position: fixed; z-index: 1050; top: 0; bottom: 0; left: 0; width: 15rem !important; min-height: 100vh; overflow-y: auto; transform: translateX(0); transition: transform .2s ease; }
            .hris-workspace .hris-sidebar.toggled { width: 15rem !important; transform: translateX(-105%); overflow-y: auto; }
            .hris-workspace .hris-sidebar .nav-item .nav-link { width: 15rem; text-align: left; padding: .85rem 1rem; }
            .hris-workspace .hris-sidebar .nav-item .nav-link span { display: inline; font-size: .85rem; }
            .hris-workspace .hris-sidebar .nav-item .nav-link i { margin-right: .35rem; }
            .hris-workspace .hris-sidebar .sidebar-divider { margin-left: 1rem; margin-right: 1rem; }
            .hris-workspace .hris-sidebar-title { padding-top: .8rem !important; padding-bottom: .8rem !important; }
            .hris-bottom-nav { position: fixed; z-index: 1040; right: 0; bottom: 0; left: 0; display: grid; grid-template-columns: repeat(4, 1fr); min-height: 64px; padding: .35rem .25rem calc(.35rem + env(safe-area-inset-bottom)); background: rgba(255,255,255,.98); border-top: 1px solid #e3e6f0; box-shadow: 0 -3px 14px rgba(58,59,69,.12); }
            .hris-bottom-link { display: flex; min-width: 0; flex-direction: column; align-items: center; justify-content: center; border: 0; background: transparent; color: #858796; font-size: .7rem; line-height: 1.1; text-decoration: none; }
            .hris-bottom-link i { margin-bottom: .25rem; color: #36b9cc; font-size: 1rem; }
            .hris-bottom-link.active, .hris-bottom-link:focus, .hris-bottom-link:hover { color: #224abe; text-decoration: none; }
            .hris-bottom-link.active i { color: #224abe; }
        }
    </style>
    @endif
    @if (($data['workspace'] ?? '') !== 'hrd' && isset($Session['admin']))
    <style>
        .cooperative-bottom-nav { display: none; }
        @media (max-width: 991.98px) {
            .cooperative-workspace #wrapper { padding: 0 0 74px !important; min-height: 100vh; }
            .cooperative-workspace #content-wrapper { width: 100%; min-width: 0; }
            .cooperative-workspace #wrapper > .sidebar { position: fixed; z-index: 1050; top: 0; bottom: 0; left: 0; width: 15rem !important; min-height: 100vh; overflow-y: auto; transform: translateX(0); transition: transform .2s ease; }
            .cooperative-workspace #wrapper > .sidebar.toggled { width: 15rem !important; transform: translateX(-105%); overflow-y: auto; }
            .cooperative-workspace #wrapper > .sidebar .nav-item .nav-link { width: 15rem; text-align: left; padding: .85rem 1rem; }
            .cooperative-workspace #wrapper > .sidebar .nav-item .nav-link span { display: inline; font-size: .85rem; }
            .cooperative-workspace #wrapper > .sidebar .nav-item .nav-link i { margin-right: .35rem; }
            .cooperative-bottom-nav { position: fixed; z-index: 1040; right: 0; bottom: 0; left: 0; display: grid; grid-template-columns: repeat(5, 1fr); min-height: 64px; padding: .35rem .25rem calc(.35rem + env(safe-area-inset-bottom)); background: rgba(255,255,255,.98); border-top: 1px solid #e3e6f0; box-shadow: 0 -3px 14px rgba(58,59,69,.12); }
            .cooperative-bottom-link { display: flex; min-width: 0; flex-direction: column; align-items: center; justify-content: center; border: 0; background: transparent; color: #858796; font-size: .7rem; line-height: 1.1; text-decoration: none; }
            .cooperative-bottom-link i { margin-bottom: .25rem; color: #36b9cc; font-size: 1rem; }
            .cooperative-bottom-link.active, .cooperative-bottom-link:focus, .cooperative-bottom-link:hover { color: #224abe; text-decoration: none; }
            .cooperative-bottom-link.active i { color: #224abe; }
        }
    </style>
    @endif

    <!-- Page Wrapper -->
    <div id="wrapper" class="bg-1 rounded"
        style="padding-right: 2vw;padding-left: 2vw;padding-top: 3vh;padding-bottom: 3vh; ">

        <!-- Sidebar -->
        @if (($data['workspace'] ?? '') === 'hrd')
            @include('Layout.sidebar.HRD')
        @elseif (isset($Session['admin']))
            @if ($Session['admin']->level == 'Anggota')
                @include('Layout.sidebar.Anggota')
            @else
                @include('Layout.sidebar.Admin')
            @endif
            @include('Layout.sidebar.MobileCooperative')
        @else
            @include('Layout.sidebar.tamu')
        @endif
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
                        @if (($data['workspace'] ?? '') !== 'hrd' && isset($Session['admin']) && in_array($Session['admin']->level, ['Admin', 'Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I', 'Bendahara II', 'Pengawas', 'Manajemen', 'Management'], true))
                            <li class="nav-item mr-2 d-flex align-items-center">
                                <form method="post" action="Workspace-Switch" class="m-0">
                                    <input type="hidden" name="workspace" value="hrd">
                                    <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                                    <button type="submit" class="btn btn-sm btn-outline-info" title="Buka workspace HRD">
                                        <i class="fas fa-exchange-alt mr-1"></i> Buka HRIS KJPPT
                                    </button>
                                </form>
                            </li>
                        @endif
                        <!-- Nav Item - Search Dropdown (Visible Only XS) -->
                        <!-- Nav Item - Alerts -->
                        <li class="nav-item dropdown no-arrow ml-0">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="btn btn-outline-dark d-none d-lg-block " id="datetime">Selamat Datang,
                                    <strong>Pengunjung</strong></span>
                            </a>
                            <!-- Dropdown - User Information -->
                        </li>

                        <div class="topbar-divider d-none d-sm-block mr-0">
                        </div>
                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown d-none d-lg-block no-arrow ml-0">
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
                        <span>Copyright &copy; Koperasi Jasa Pekerja Putri Tujuh {{ date('Y') }}</span>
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

    @if (($data['workspace'] ?? '') === 'hrd')
    <script>
        (function () {
            var menuButton = document.getElementById('hrisMobileMenuButton');
            var topToggle = document.getElementById('sidebarToggleTop');
            if (menuButton && topToggle) {
                menuButton.addEventListener('click', function () {
                    topToggle.click();
                });
            }
        })();
    </script>
    @endif
    @if (($data['workspace'] ?? '') !== 'hrd' && isset($Session['admin']))
    <script>
        (function () {
            var menuButton = document.getElementById('cooperativeMobileMenuButton');
            var topToggle = document.getElementById('sidebarToggleTop');
            if (menuButton && topToggle) {
                menuButton.addEventListener('click', function () {
                    topToggle.click();
                });
            }
        })();
    </script>
    @endif

</body>

</html>

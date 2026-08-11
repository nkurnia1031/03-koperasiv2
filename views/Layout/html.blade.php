<!DOCTYPE html>
<html lang="id">
@php
    use app\HRD\Support\CsrfGuard;
    $isHrdWorkspace = (($data['workspace'] ?? '') === 'hrd');
    $layoutAdmin = \app\HRD\Support\SessionAdmin::fromSession($Session ?? []);
    $layoutAdminName = (string) ($layoutAdmin->nama ?? 'Pengunjung');
    $layoutAdminLevel = (string) ($layoutAdmin->level ?? 'Pengunjung');
@endphp
@include('Layout.head')

<body id="page-top" class="{{ $isHrdWorkspace ? 'kj-app hris-workspace' : 'bg-1' }} {{ (!$isHrdWorkspace && isset($Session['admin'])) ? 'cooperative-workspace' : '' }}">
    @if ($isHrdWorkspace)
    <a class="kj-skip-link" href="#main-content">Lewati ke konten utama</a>
    @endif

    {{-- Mobile koperasi memakai bottom navigation; sidebar dibuka hanya saat diminta. --}}
    @if (!$isHrdWorkspace && isset($Session['admin']))
    <style>
        .cooperative-bottom-nav { display: none; }
        @media (max-width: 991.98px) {
            .cooperative-workspace #wrapper { padding: 0 0 74px !important; min-height: 100vh; }
            .cooperative-workspace #content-wrapper { width: 100%; min-width: 0; }
            .cooperative-workspace #wrapper > .sidebar { position: fixed; z-index: 1050; top: 0; bottom: 0; left: 0; width: 15rem !important; min-height: 100vh; overflow-y: auto; transform: translateX(-105%); transition: transform .2s ease; }
            .cooperative-workspace #wrapper > .sidebar.toggled { width: 15rem !important; transform: translateX(0); overflow-y: auto; }
            .cooperative-workspace #wrapper > .sidebar:not(.mobile-open), .cooperative-workspace #wrapper > .sidebar.toggled:not(.mobile-open) { transform: translateX(-105%); }
            .cooperative-workspace #wrapper > .sidebar.mobile-open { transform: translateX(0); }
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

    <div id="wrapper" class="{{ $isHrdWorkspace ? 'hris-shell' : 'bg-1 rounded' }}"
        @if (!$isHrdWorkspace) style="padding-right: 2vw;padding-left: 2vw;padding-top: 3vh;padding-bottom: 3vh;" @endif>

        @if ($isHrdWorkspace)
            @include('Layout.sidebar.HRD')
        @elseif (isset($Session['admin']))
            @if ($layoutAdminLevel === 'Anggota')
                @include('Layout.sidebar.Anggota')
            @else
                @include('Layout.sidebar.Admin')
            @endif
            @include('Layout.sidebar.MobileCooperative')
        @else
            @include('Layout.sidebar.tamu')
        @endif

        @if ($isHrdWorkspace)
        <button type="button" class="hris-drawer-backdrop" id="hrisDrawerBackdrop" aria-label="Tutup menu" hidden></button>
        @endif

        <div id="content-wrapper" class="d-flex flex-column {{ $isHrdWorkspace ? 'hris-content-wrapper' : 'rounded-right shadow-lg' }}">
            <div id="content">
                <nav class="navbar navbar-expand navbar-light bg-white topbar {{ $isHrdWorkspace ? 'hris-topbar' : 'mb-4 static-top shadow' }}" aria-label="Bilah atas">
                    <div class="d-flex align-items-center min-width-0">
                        <button id="sidebarToggleTop" class="btn btn-link rounded-circle mr-3" type="button"
                            aria-label="Buka atau tutup menu" aria-controls="accordionSidebar" aria-expanded="false">
                            <i class="fa fa-bars" aria-hidden="true"></i>
                        </button>
                        @if ($isHrdWorkspace)
                        <div class="hris-topbar-heading">
                            <span class="hris-topbar-eyebrow">HRIS KJPPT</span>
                            <h1><i class="fa {{ $data['icon'] }}" aria-hidden="true"></i>{{ $data['judul'] }}</h1>
                        </div>
                        @else
                        <h5 class="py-0 my-0"><i class="fa text-info {{ $data['icon'] }}"></i>{{ $data['judul'] }}</h5>
                        @endif
                    </div>

                    <ul class="navbar-nav ml-auto align-items-center">
                        @if (!$isHrdWorkspace && !empty($Session['hrdCanAccess']))
                        <li class="nav-item mr-2 d-flex align-items-center">
                            <form method="post" action="Workspace-Switch" class="m-0">
                                <input type="hidden" name="workspace" value="hrd">
                                <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                                <button type="submit" class="btn btn-sm btn-outline-info" title="Buka workspace HRD">
                                    <i class="fas fa-exchange-alt mr-1" aria-hidden="true"></i>Buka HRIS KJPPT
                                </button>
                            </form>
                        </li>
                        @endif

                        @if ($isHrdWorkspace)
                            @if (in_array('cooperative', $availableWorkspaces ?? [], true))
                            <li class="nav-item d-none d-lg-flex mr-3">
                                <form method="post" action="Workspace-Switch" class="m-0">
                                    <input type="hidden" name="workspace" value="cooperative">
                                    <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                                    <button type="submit" class="btn btn-sm btn-outline-primary hris-workspace-switch">
                                        <i class="fas fa-exchange-alt mr-1" aria-hidden="true"></i>Kelola Koperasi
                                    </button>
                                </form>
                            </li>
                            @endif
                            <li class="nav-item d-none d-md-flex hris-current-time">
                                <i class="far fa-clock" aria-hidden="true"></i><time id="datetime">Waktu server</time>
                            </li>
                            <li class="nav-item hris-account-summary">
                                <span class="hris-account-name">{{ $layoutAdminName }}</span>
                                <span class="hris-account-role">{{ $layoutAdminLevel }}</span>
                            </li>
                            <li class="nav-item ml-2">
                                <button class="btn btn-sm btn-light hris-logout-button" type="button" data-toggle="modal" data-target="#logoutModal" aria-label="Keluar dari aplikasi">
                                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                                </button>
                            </li>
                        @else
                            <li class="nav-item no-arrow ml-0">
                                <span class="nav-link"><span class="btn btn-outline-dark d-none d-lg-block" id="datetime">Selamat Datang, <strong>Pengunjung</strong></span></span>
                            </li>
                            <div class="topbar-divider d-none d-sm-block mr-0"></div>
                            <li class="nav-item d-none d-lg-block no-arrow ml-0">
                                <span class="nav-link">
                                    <span class="d-flex flex-column">
                                        <span class="d-none d-lg-inline text-gray-600 small">Selamat Datang, <strong>{{ $layoutAdminLevel }}</strong></span>
                                        <span class="small text-dark">{{ $layoutAdminName }}</span>
                                    </span>
                                </span>
                            </li>
                        @endif
                    </ul>
                </nav>

                @if ($isHrdWorkspace && !empty($Session['hrd_impersonation']))
                <div class="alert alert-warning hris-impersonation-banner" role="status">
                    <div class="mr-3"><i class="fas fa-user-secret mr-1" aria-hidden="true"></i><strong>Mode uji coba:</strong> Anda sedang masuk sebagai karyawan. OTP dilewati dan akun Admin tersimpan sementara.</div>
                    <form method="post" action="HRD-Karyawan-Stop-Impersonation" class="mt-2 mt-md-0">
                        <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                        <button type="submit" class="btn btn-sm btn-warning"><i class="fas fa-undo mr-1" aria-hidden="true"></i>Kembali ke Admin</button>
                    </form>
                </div>
                @endif

                @if ($isHrdWorkspace)
                <main id="main-content" class="container-fluid hris-main-content" tabindex="-1">
                    {{ $GLOBALS['msg']->display() }}
                    @yield('isi')
                </main>
                @else
                <div class="container-fluid">
                    {{ $GLOBALS['msg']->display() }}
                    @yield('isi')
                </div>
                @endif
            </div>

            <footer class="sticky-footer bg-white {{ $isHrdWorkspace ? 'hris-footer' : '' }}">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>&copy; Koperasi Jasa Pekerja Putri Tujuh {{ date('Y') }}{{ $isHrdWorkspace ? ' · HRIS KJPPT' : '' }}</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <a class="scroll-to-top rounded" href="#page-top" aria-label="Kembali ke atas">
        <i class="fas fa-angle-up" aria-hidden="true"></i>
    </a>

    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="logoutModalLabel">Keluar dari aplikasi?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">Sesi aktif akan diakhiri. Pastikan pekerjaan yang sedang diisi sudah disimpan.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                    <a class="btn btn-primary" href="Logout">Keluar</a>
                </div>
            </div>
        </div>
    </div>

    @yield('modal')
    @include('Layout.js')
    @yield('js')

    @if ($isHrdWorkspace)
    <script src="assets/mine/kjppt-ui.js"></script>
    <script src="assets/mine/kjppt-hris-shell.js"></script>
    @endif
    @if (!$isHrdWorkspace && isset($Session['admin']))
    <script>
        (function () {
            var sidebar = document.getElementById('accordionSidebar');
            var menuButton = document.getElementById('cooperativeMobileMenuButton');
            var topToggle = document.getElementById('sidebarToggleTop');
            var mobileQuery = window.matchMedia('(max-width: 991.98px)');
            function resetMobileSidebar() {
                if (sidebar && mobileQuery.matches) sidebar.classList.remove('toggled', 'mobile-open');
            }
            resetMobileSidebar();
            if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', resetMobileSidebar);
            if (topToggle && sidebar) {
                topToggle.addEventListener('click', function () {
                    if (mobileQuery.matches) sidebar.classList.toggle('mobile-open');
                });
            }
            if (menuButton && topToggle) {
                menuButton.addEventListener('click', function () { topToggle.click(); });
            }
        })();
    </script>
    @endif
</body>
</html>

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

<body id="page-top" class="{{ $isHrdWorkspace ? 'kj-app hris-workspace' : 'cooperative-workspace' }} {{ (($data['link'] ?? '') === 'Migration-Web') ? 'migration-web-page' : '' }}">
    @if ($isHrdWorkspace)
    <a class="kj-skip-link" href="#main-content">Lewati ke konten utama</a>
    @endif

    <div id="wrapper" class="{{ $isHrdWorkspace ? 'hris-shell' : 'cooperative-shell bg-1 ' }}">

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
            @include('Layout.sidebar.MobileCooperative')
        @endif

        @if ($isHrdWorkspace)
        <button type="button" class="hris-drawer-backdrop" id="hrisDrawerBackdrop" aria-label="Tutup menu" hidden></button>
        @else
        <button type="button" class="cooperative-drawer-backdrop" id="cooperativeDrawerBackdrop" aria-label="Tutup menu" hidden></button>
        @endif

        <div id="content-wrapper" class="d-flex flex-column {{ $isHrdWorkspace ? 'hris-content-wrapper' : 'rounded-right shadow-lg' }}">
            <div id="content">
                <nav class="navbar navbar-expand navbar-light bg-white topbar {{ $isHrdWorkspace ? 'hris-topbar' : 'cooperative-topbar' }}" aria-label="Bilah atas">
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
                            <li class="topbar-divider d-none d-sm-block mr-0" aria-hidden="true"></li>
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

                @if (\app\Access\CooperativeMemberImpersonationService::enabledForCurrentRequest()
                    && !empty($Session['cooperative_impersonation']))
                <div class="alert alert-warning cooperative-impersonation-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between" role="status">
                    <div class="mr-md-3 mb-2 mb-md-0">
                        <i class="fas fa-user-secret mr-1" aria-hidden="true"></i>
                        <strong>Mode uji local dev:</strong> Anda sedang melihat aplikasi sebagai anggota
                        <strong>{{ $Session['cooperative_impersonation']['member']['nama'] ?? 'koperasi' }}</strong>.
                        Izin aplikasi mengikuti akun anggota.
                    </div>
                    <form method="post" action="Anggota-Stop-Login-As" class="m-0">
                        <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                        <button type="submit" class="btn btn-sm btn-warning text-nowrap">
                            <i class="fas fa-undo mr-1" aria-hidden="true"></i>Kembali ke Admin
                        </button>
                    </form>
                </div>
                @endif

                @if ($isHrdWorkspace)
                <main id="main-content" class="container-fluid hris-main-content" tabindex="-1">
                    {{ $GLOBALS['msg']->display() }}
                    @yield('isi')
                </main>
                @else
                <main id="main-content" class="container-fluid cooperative-main-content" tabindex="-1">
                    {{ $GLOBALS['msg']->display() }}
                    @yield('isi')
                </main>
                @endif
            </div>

            <footer class="sticky-footer bg-white {{ $isHrdWorkspace ? 'hris-footer' : 'cooperative-footer' }}">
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
    @if ($isHrdWorkspace)
    <script src="assets/mine/kjppt-hris-ui.js?v={{ is_file('assets/mine/kjppt-hris-ui.js') ? filemtime('assets/mine/kjppt-hris-ui.js') : '1' }}"></script>
    @endif
    @yield('js')

    <script src="assets/mine/simple-scrollbar.min.js?v={{ is_file('assets/mine/simple-scrollbar.min.js') ? filemtime('assets/mine/simple-scrollbar.min.js') : '1' }}"></script>
    @if ($isHrdWorkspace)
    <script src="assets/mine/kjppt-ui.js?v={{ is_file('assets/mine/kjppt-ui.js') ? filemtime('assets/mine/kjppt-ui.js') : '1' }}"></script>
    <script src="assets/mine/kjppt-hris-shell.js?v={{ is_file('assets/mine/kjppt-hris-shell.js') ? filemtime('assets/mine/kjppt-hris-shell.js') : '1' }}"></script>
    <script>
    (function () {
        function normalizeQuantities(root) {
            if (!root || root.nodeType !== 1) return;
            root.querySelectorAll('table').forEach(function (table) {
                var headers = Array.prototype.map.call(table.querySelectorAll('thead th'), function (header) {
                    return header.textContent.trim().toLowerCase();
                });
                table.querySelectorAll('tbody tr').forEach(function (row) {
                    row.querySelectorAll('td').forEach(function (cell, index) {
                        var value = cell.textContent.trim();
                        var header = headers[index] || '';
                        if (/hari|jumlah|kuantitas|qty|menit|durasi|total jam/i.test(header) && /^-?\d+[.,]00$/.test(value)) {
                            cell.textContent = value.replace(/[.,]00$/, '');
                        }
                    });
                });
            });
            var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
            var nodes = [], node;
            while ((node = walker.nextNode())) nodes.push(node);
            nodes.forEach(function (textNode) {
                if (!textNode.nodeValue || textNode.parentElement.closest('script,style,textarea,input,select')) return;
                textNode.nodeValue = textNode.nodeValue.replace(/(-?\d+)[.,]00(\s+(?:hari|jam|menit|malam|km|orang|pengajuan|data)\b)/gi, '$1$2');
            });
        }
        normalizeQuantities(document.body);
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType === 1) normalizeQuantities(node);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }());
    </script>
    @endif
    @if (!$isHrdWorkspace)
    <script src="assets/mine/kjppt-cooperative-shell.js?v={{ is_file('assets/mine/kjppt-cooperative-shell.js') ? filemtime('assets/mine/kjppt-cooperative-shell.js') : '1' }}"></script>
    @endif
</body>
</html>

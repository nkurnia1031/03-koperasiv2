@php use app\HRD\Support\CsrfGuard; @endphp
<aside class="navbar-nav sidebar sidebar-dark accordion hris-sidebar" id="accordionSidebar" aria-label="Navigasi HRIS">
    <div class="py-2 px-0 rounded hris-sidebar-brand">
        <a href="HRD-Dashboard" class="d-block" aria-label="Buka dashboard HRIS KJPPT">
            <img src="upload/logo.png" alt="Koperasi Pekerja Putri Tujuh" class="img-fluid">
        </a>
    </div>
    <div class="text-center small font-weight-bold py-2 hris-sidebar-title">HRIS KJPPT</div>
    <hr class="sidebar-divider my-0">

    <nav class="hris-sidebar-menu" id="hrisSidebarMenu" aria-label="Menu HRIS" ss-container>
        <ul class="navbar-nav">
            @forelse (($navigation ?? []) as $item)
                @php $isActiveHrdItem = (($activeRoute ?? $data['link'] ?? '') === $item['route']); @endphp
                <li class="nav-item {{ $isActiveHrdItem ? 'active' : '' }}">
                    <a class="nav-link text-white" href="{{ $item['route'] }}" @if ($isActiveHrdItem) aria-current="page" @endif>
                        <i class="{{ $item['icon'] }} fa-fw" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @empty
                <li class="nav-item px-3 py-2 text-white-50 small">Belum ada menu yang tersedia untuk akun ini.</li>
            @endforelse

            @if (in_array('cooperative', $availableWorkspaces ?? [], true))
                <li class="nav-item mt-3 px-3">
                    <form method="post" action="Workspace-Switch">
                        <input type="hidden" name="workspace" value="cooperative">
                        <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                        <button type="submit" class="btn btn-sm btn-outline-light btn-block text-left hris-sidebar-switch">
                            <i class="fas fa-exchange-alt mr-1" aria-hidden="true"></i>Kelola Koperasi
                        </button>
                    </form>
                </li>
            @endif
            <li class="nav-item">
                <a class="nav-link text-white" href="Logout"><i class="fas fa-fw fa-sign-out-alt" aria-hidden="true"></i><span>Keluar</span></a>
            </li>
        </ul>
    </nav>
    <hr class="sidebar-divider d-none d-md-block">
    <div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle" type="button" aria-label="Ringkas menu samping"></button></div>
</aside>

@php
    $hrisImportantRoutes = ['HRD-ESS', 'HRD-Dashboard', 'HRD-Karyawan', 'HRD-Absensi'];
    $hrisBottomItems = array_values(array_filter(($navigation ?? []), static fn (array $item): bool => in_array($item['route'] ?? '', $hrisImportantRoutes, true)));
@endphp
<nav class="hris-bottom-nav d-lg-none" aria-label="Navigasi utama HRIS">
    @foreach ($hrisBottomItems as $item)
        @php
            $bottomLabel = ['HRD-ESS' => 'Beranda', 'HRD-Dashboard' => 'Dashboard', 'HRD-Karyawan' => 'Karyawan', 'HRD-Absensi' => 'Absensi'][$item['route']] ?? $item['label'];
            $isActiveBottomItem = (($activeRoute ?? $data['link'] ?? '') === $item['route']);
        @endphp
        <a href="{{ $item['route'] }}" class="hris-bottom-link {{ $isActiveBottomItem ? 'active' : '' }}" @if ($isActiveBottomItem) aria-current="page" @endif>
            <i class="{{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $bottomLabel }}</span>
        </a>
    @endforeach
    <button type="button" class="hris-bottom-link" id="hrisMobileMenuButton" aria-label="Buka semua menu"
        aria-controls="accordionSidebar" aria-expanded="false">
        <i class="fas fa-bars" aria-hidden="true"></i><span>Menu</span>
    </button>
</nav>

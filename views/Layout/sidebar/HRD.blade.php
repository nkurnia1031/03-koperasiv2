@php use app\HRD\Support\CsrfGuard; @endphp
<ul class="navbar-nav bg-3 shadow sidebar rounded-left sidebar-dark accordion "
    style="background-size: cover" id="accordionSidebar">
    <div class="py-2 px-0 rounded-left hris-sidebar-brand">
        <a href="HRD-Dashboard" class="d-block" aria-label="Buka HRIS KJPPT">
            <img src="upload/logo.png" alt="Koperasi Pekerja Putri Tujuh" class="img-fluid shadow-lg">
        </a>
    </div>
    <div class="text-center text-white small font-weight-bold py-2 hris-sidebar-title">HRIS KJPPT</div>
    <hr class="sidebar-divider my-0">
    @foreach (($navigation ?? []) as $item)
        <li class="nav-item {{ ($activeRoute ?? $data['link'] ?? '') === $item['route'] ? 'active' : '' }}">
            <a class="nav-link text-white" href="{{ $item['route'] }}">
                <i class="{{ $item['icon'] }} fa-fw"></i><span>{{ $item['label'] }}</span>
            </a>
        </li>
    @endforeach
    @if (in_array('cooperative', $availableWorkspaces ?? [], true))
        <li class="nav-item mt-3 px-3">
            <form method="post" action="Workspace-Switch">
                <input type="hidden" name="workspace" value="cooperative">
                <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                <button type="submit" class="btn btn-sm btn-outline-light btn-block text-left">
                    <i class="fas fa-exchange-alt mr-1"></i> Kelola Koperasi
                </button>
            </form>
        </li>
    @endif
    <li class="nav-item">
        <a class="nav-link text-white" href="Logout"><i class="fas fa-fw fa-sign-out-alt"></i><span>Logout</span></a>
    </li>
    <hr class="sidebar-divider d-none d-md-block">
    <div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle"></button></div>
</ul>

@php
    $hrisImportantRoutes = ['HRD-Dashboard', 'HRD-Karyawan', 'HRD-Absensi'];
    $hrisBottomItems = array_values(array_filter(($navigation ?? []), static fn (array $item): bool => in_array($item['route'] ?? '', $hrisImportantRoutes, true)));
@endphp
<nav class="hris-bottom-nav d-lg-none" aria-label="Navigasi utama HRIS">
    @foreach ($hrisBottomItems as $item)
        @php $bottomLabel = ['HRD-Dashboard' => 'Beranda', 'HRD-Karyawan' => 'Karyawan', 'HRD-Absensi' => 'Absensi'][$item['route']] ?? $item['label']; @endphp
        <a href="{{ $item['route'] }}" class="hris-bottom-link {{ ($activeRoute ?? $data['link'] ?? '') === $item['route'] ? 'active' : '' }}">
            <i class="{{ $item['icon'] }}"></i><span>{{ $bottomLabel }}</span>
        </a>
    @endforeach
    <button type="button" class="hris-bottom-link" id="hrisMobileMenuButton" aria-label="Buka semua menu">
        <i class="fas fa-bars"></i><span>Menu</span>
    </button>
</nav>

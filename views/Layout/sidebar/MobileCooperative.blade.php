@php
    use app\Access\AccessPermissionGate;
    use app\Access\Kernel\NavigationProvider;
    $isMemberWorkspace = isset($Session['admin']) && ($Session['admin']->level ?? '') === 'Anggota';
    $cooperativeNav = new NavigationProvider(new AccessPermissionGate(app\DB::con()));
    $cooperativeActorId = (int) (($Session['admin']->idAnggota ?? 0));
    $cooperativeMobileItems = $isMemberWorkspace
        ? [
            ['label' => 'Profil', 'route' => 'Profil', 'icon' => 'fas fa-user'],
            ['label' => 'Simpanan', 'route' => 'Simpanan', 'icon' => 'fas fa-handshake'],
            ['label' => 'Umroh', 'route' => 'TabunganUmroh', 'icon' => 'fas fa-kaaba'],
            ['label' => 'Saran', 'route' => 'SaranAnggota', 'icon' => 'fas fa-comments'],
        ]
        : [
            ['label' => 'Beranda', 'route' => 'Beranda', 'icon' => 'fas fa-tachometer-alt'],
            ['label' => 'Anggota', 'route' => 'Master-Anggota', 'icon' => 'fas fa-users'],
            ['label' => 'Simpanan', 'route' => 'Simpanan', 'icon' => 'fas fa-handshake'],
            ['label' => 'Umroh', 'route' => 'TabunganUmrohAdmin', 'icon' => 'fas fa-kaaba'],
        ];
    $cooperativeMobileItems = array_values(array_filter(
        $cooperativeMobileItems,
        static fn (array $item): bool => $cooperativeNav->allowsCooperativeRoute(
            (string) ($item['route'] ?? ''),
            $cooperativeActorId
        )
    ));
    $cooperativeActiveRoute = (string) ($data['link'] ?? '');
    $cooperativeMobileRoutes = array_column($cooperativeMobileItems, 'route');
    $cooperativeMenuActive = !in_array($cooperativeActiveRoute, $cooperativeMobileRoutes, true);
@endphp

<nav class="cooperative-bottom-nav d-lg-none" aria-label="Navigasi utama koperasi">
    @foreach ($cooperativeMobileItems as $item)
        @php
            $active = $cooperativeActiveRoute === $item['route']
                || ($item['route'] === 'Master-Anggota' && in_array($cooperativeActiveRoute, ['Anggota', 'Master-Anggota'], true));
        @endphp
        <a href="{{ $item['route'] }}" class="cooperative-bottom-link {{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
            <i class="{{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
        </a>
    @endforeach
    <button type="button" class="cooperative-bottom-link {{ $cooperativeMenuActive ? 'active' : '' }}" id="cooperativeMobileMenuButton" @if ($cooperativeMenuActive) aria-current="page" @endif aria-label="Buka semua menu koperasi">
        <i class="fas fa-bars"></i><span>Menu</span>
    </button>
</nav>

@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
    <section class="kj-panel hrd-admin-hero" aria-labelledby="hrdDashboardTitle">
        <div class="kj-panel__body d-flex flex-wrap justify-content-between align-items-center">
            <div class="kj-page-header__content">
                <p class="kj-eyebrow">Workspace aktif</p>
                <h2 class="kj-page-title" id="hrdDashboardTitle">HRIS KJPPT</h2>
                <p class="kj-page-description">Pusat kerja untuk memantau karyawan, persetujuan, dan payroll secara terkontrol.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center mt-3 mt-md-0" style="gap:.5rem;">
                <a class="kj-btn kj-btn--secondary" href="HRD-Guide-Detail?key=hrd-dashboard"><i class="fas fa-book-open" aria-hidden="true"></i> Panduan HRIS</a>
                @if (in_array('cooperative', $availableWorkspaces ?? [], true))
                    <form method="post" action="Workspace-Switch" class="mb-0">
                        <input type="hidden" name="workspace" value="cooperative">
                        <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                        <button class="kj-btn kj-btn--secondary" type="submit"><i class="fas fa-exchange-alt" aria-hidden="true"></i> Kembali ke Kelola Koperasi</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <section aria-labelledby="hrdModulesTitle">
        <div class="d-flex align-items-end justify-content-between mb-3">
            <div><p class="kj-eyebrow mb-1">Akses cepat</p><h3 class="kj-panel__title" id="hrdModulesTitle">Modul kerja Anda</h3></div>
            <span class="kj-status kj-status--info">{{ count(array_filter($navigation, fn ($item) => $item['route'] !== 'HRD-Dashboard')) }} modul tersedia</span>
        </div>
        <div class="row">
        @forelse (array_values(array_filter($navigation, fn ($item) => $item['route'] !== 'HRD-Dashboard')) as $item)
            <div class="col-md-6 col-xl-4 mb-3">
                <a href="{{ $item['route'] }}" class="kj-panel h-100 d-flex text-decoration-none hrd-module-card">
                    <div class="kj-panel__body"><span class="hrd-module-icon"><i class="{{ $item['icon'] }}" aria-hidden="true"></i></span><h4 class="hrd-module-card__title">{{ $item['label'] }}</h4><p class="kj-help mb-0">Buka modul: {{ $item['label'] }}.</p><span class="hrd-module-card__arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span></div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="kj-panel kj-state"><span class="kj-state__icon"><i class="fas fa-lock" aria-hidden="true"></i></span><h4 class="kj-state__title">Belum ada modul tambahan</h4><p class="kj-state__message">Modul HRD lain akan muncul sesuai izin akun Anda.</p></div></div>
        @endforelse
        </div>
    </section>
</div>
@endsection

@section('css')
<style>
    .hrd-admin-page .hrd-admin-hero { border-left: 4px solid var(--kj-color-info); }
    .hrd-admin-page .hrd-module-card { color: inherit; transition: border-color var(--kj-motion-fast), box-shadow var(--kj-motion-fast), transform var(--kj-motion-fast); }
    .hrd-admin-page .hrd-module-card:hover { border-color: var(--kj-color-info); box-shadow: var(--kj-shadow-md); transform: translateY(-2px); }
    .hrd-admin-page .hrd-module-card__title { color: var(--kj-color-ink); font-size: var(--kj-font-size-lg); margin: var(--kj-space-4) 0 var(--kj-space-2); }
    .hrd-admin-page .hrd-module-icon { align-items: center; background: var(--kj-color-info-soft); border-radius: var(--kj-radius-md); color: var(--kj-color-brand); display: inline-flex; height: 2.75rem; justify-content: center; width: 2.75rem; }
    .hrd-admin-page .hrd-module-card__arrow { color: var(--kj-color-info); float: right; margin-top: var(--kj-space-3); }
</style>
@endsection

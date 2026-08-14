@extends('Layout.html')

@section('isi')
<div class="kj-page guide-page">
    <header class="guide-hero kj-panel mb-4">
        <div class="kj-panel__body">
            <p class="kj-eyebrow">Panduan penggunaan</p>
            <h2 class="kj-page-title">Temukan cara menggunakan aplikasi</h2>
            <p class="kj-page-description mb-0">Pilih panduan yang sesuai. Setiap panduan menjelaskan langkah, hasil yang diharapkan, dan masalah yang umum terjadi.</p>
        </div>
    </header>

    <form class="kj-panel mb-4" method="get" action="HRD-Guide" role="search">
        <div class="kj-panel__body row align-items-end">
            <div class="col-md-7 mb-3 mb-md-0"><label for="guideSearch">Cari panduan</label><input id="guideSearch" name="q" value="{{ $query ?? '' }}" class="form-control" placeholder="Contoh: absensi, karyawan, Umroh"></div>
            <div class="col-md-3 mb-3 mb-md-0"><label for="guideCategory">Kategori</label><select id="guideCategory" name="category" class="form-control"><option value="">Semua kategori</option>@foreach (($categories ?? []) as $categoryOption)<option value="{{ $categoryOption }}" {{ ($categoryFilter ?? '') === $categoryOption ? 'selected' : '' }}>{{ $categoryOption }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="kj-btn kj-btn--primary btn-block" type="submit"><i class="fas fa-search" aria-hidden="true"></i> Cari</button></div>
        </div>
    </form>

    <div class="d-flex align-items-end justify-content-between mb-3"><div><p class="kj-eyebrow mb-1">Pilihan panduan</p><h3 class="kj-panel__title mb-0">{{ count($guides ?? []) }} panduan</h3></div></div>
    <div class="row">
        @forelse (($guides ?? []) as $guide)
            <div class="col-md-6 col-xl-4 mb-3"><article class="kj-panel guide-card h-100"><div class="kj-panel__body d-flex flex-column"><span class="guide-card__category">{{ $guide['category'] }}</span><h4 class="guide-card__title">{{ $guide['title'] }}</h4><p class="kj-help flex-grow-1">{{ $guide['summary'] }}</p><a class="kj-btn kj-btn--secondary align-self-start" href="HRD-Guide-Detail?key={{ urlencode($guide['id']) }}">Buka panduan <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div></article></div>
        @empty
            <div class="col-12"><div class="kj-panel kj-state"><span class="kj-state__icon"><i class="fas fa-search" aria-hidden="true"></i></span><h4 class="kj-state__title">Panduan belum ditemukan</h4><p class="kj-state__message">Coba kata kunci lain atau tampilkan semua kategori.</p><a class="kj-btn kj-btn--secondary" href="HRD-Guide">Tampilkan semua panduan</a></div></div>
        @endforelse
    </div>
</div>
@endsection

@section('css')
<link rel="stylesheet" href="assets/mine/kjppt-guide.css">
@endsection

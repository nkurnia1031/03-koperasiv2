@extends('Layout.html')

@section('isi')
<div class="kj-page guide-page">
    <nav class="guide-breadcrumb mb-3" aria-label="Lokasi halaman"><a href="HRD-Guide">Panduan</a><span aria-hidden="true">/</span><span>{{ $guide['category'] }}</span></nav>
    <header class="guide-hero kj-panel mb-4"><div class="kj-panel__body"><span class="guide-card__category">{{ $guide['category'] }}</span><h2 class="kj-page-title">{{ $guide['title'] }}</h2><p class="kj-page-description mb-0">{{ $guide['summary'] }}</p></div></header>
    @if (!empty($guide['video']['src']))
        <section class="kj-panel guide-video mb-4" aria-labelledby="guide-video-title">
            <div class="kj-panel__body">
                <h3 class="kj-panel__title mb-2" id="guide-video-title"><i class="fas fa-play-circle text-info mr-1" aria-hidden="true"></i>{{ $guide['video']['title'] ?? 'Video Panduan' }}</h3>
                @if (!empty($guide['video']['caption']))
                    <p class="text-muted small mb-3">{{ $guide['video']['caption'] }}</p>
                @endif
                <div class="border rounded overflow-hidden bg-dark" style="max-width: 960px;">
                    <video controls preload="metadata" playsinline style="display:block;width:100%;height:auto;max-height:540px;">
                        <source src="{{ $guide['video']['src'] }}" type="video/mp4">
                        Browser Anda belum mendukung pemutar video HTML5. <a href="{{ $guide['video']['src'] }}">Unduh video panduan (MP4)</a>.
                    </video>
                </div>
            </div>
        </section>
    @endif
    <div class="guide-steps">
        @foreach (($guide['steps'] ?? []) as $index => $step)
            <article class="kj-panel guide-step mb-3"><div class="kj-panel__body"><div class="guide-step__number" aria-hidden="true">{{ $index + 1 }}</div><div class="guide-step__content"><h3 class="guide-step__title">{{ $step['title'] }}</h3><p>{{ $step['description'] }}</p>@if (!empty($step['screenshots']['desktop']) && !empty($step['screenshots']['mobile']))<figure class="guide-step__figure"><picture class="guide-step__picture"><source media="(max-width: 767px)" srcset="{{ $step['screenshots']['mobile'] }}"><img class="guide-step__image" src="{{ $step['screenshots']['desktop'] }}" alt="{{ $step['alt'] }}"></picture></figure>@endif<div class="guide-step__result"><strong>Hasil yang diharapkan</strong><span>{{ $step['result'] }}</span></div></div></div></article>
        @endforeach
    </div>
    @if (!empty($guide['tips']))
        <aside class="kj-panel guide-help mb-3" aria-labelledby="guide-help-title">
            <div class="kj-panel__body">
                <h3 class="kj-panel__title" id="guide-help-title">Kalau mengalami kendala</h3>
                <div class="guide-help__list">
                    @foreach ($guide['tips'] as $tip)
                        <section class="guide-help__item">
                            <h4>{{ $tip['title'] }}</h4>
                            <p>{{ $tip['text'] }}</p>
                        </section>
                    @endforeach
                </div>
            </div>
        </aside>
    @endif
    <aside class="kj-panel guide-next"><div class="kj-panel__body"><div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><a class="kj-btn kj-btn--secondary {{ empty($previousGuide) ? 'disabled' : '' }}" href="{{ !empty($previousGuide) ? 'HRD-Guide-Detail?key=' . urlencode($previousGuide['id']) : '#' }}" {{ empty($previousGuide) ? 'aria-disabled="true" tabindex="-1"' : '' }}><i class="fas fa-arrow-left" aria-hidden="true"></i> Sebelumnya</a><a class="kj-btn kj-btn--secondary {{ empty($nextGuide) ? 'disabled' : '' }}" href="{{ !empty($nextGuide) ? 'HRD-Guide-Detail?key=' . urlencode($nextGuide['id']) : '#' }}" {{ empty($nextGuide) ? 'aria-disabled="true" tabindex="-1"' : '' }}>Berikutnya <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div><h3 class="kj-panel__title">Siap mencoba?</h3><p class="kj-help">Buka halaman fitur untuk mengikuti langkah di atas.</p><a class="kj-btn kj-btn--primary" href="{{ $guide['route'] }}">Buka {{ $guide['category'] }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div></aside>
</div>
@endsection

@section('css')
<link rel="stylesheet" href="assets/mine/kjppt-guide.css">
@endsection

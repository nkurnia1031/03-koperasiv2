@extends('Layout.html')

@section('isi')
@php
    $guideVideos = $guide['videos'] ?? [];
    $currentVideo = $activeVideo ?? ($guide['video'] ?? null);
@endphp
<div class="kj-page guide-page">
    <nav class="guide-breadcrumb mb-3" aria-label="Lokasi halaman"><a href="HRD-Guide">Panduan</a><span aria-hidden="true">/</span><span>{{ $guide['category'] }}</span></nav>
    <header class="guide-hero kj-panel mb-4"><div class="kj-panel__body"><span class="guide-card__category">{{ $guide['category'] }}</span><h2 class="kj-page-title">{{ $guide['title'] }}</h2><p class="kj-page-description mb-0">{{ $guide['summary'] }}</p></div></header>

    @if (!empty($currentVideo['src']))
        <section class="kj-panel guide-video mb-4" aria-labelledby="guide-video-title">
            <div class="kj-panel__body">
                <div class="guide-video-stage__badges">
                    @if (!empty($currentVideo['code']))
                        <span id="detailVideoCode" class="guide-ep-code">{{ $currentVideo['code'] }}</span>
                    @endif
                    @if (!empty($currentVideo['babak_label']))
                        <span id="detailVideoBabak" class="guide-ep-babak">{{ $currentVideo['babak_label'] }}</span>
                    @endif
                    @if (!empty($currentVideo['duration']))
                        <span id="detailVideoDuration" class="guide-ep-duration"><i class="far fa-clock mr-1" aria-hidden="true"></i>{{ $currentVideo['duration'] }}</span>
                    @endif
                </div>
                <h3 class="kj-panel__title mb-2" id="guide-video-title">
                    <i class="fas fa-play-circle text-info mr-1" aria-hidden="true"></i><span id="detailVideoTitle">{{ $currentVideo['title'] ?? 'Video Panduan' }}</span>
                </h3>
                @if (!empty($currentVideo['caption']))
                    <p id="detailVideoCaption" class="text-muted small mb-3">{{ $currentVideo['caption'] }}</p>
                @endif
                <div class="guide-video-stage" style="max-width: 960px;">
                    <video
                        id="guideDetailPlayer"
                        class="guide-video-stage__player"
                        controls
                        preload="metadata"
                        playsinline
                        width="1920"
                        height="1080"
                        src="{{ $currentVideo['src'] }}"
                    >
                        Browser Anda belum mendukung pemutar video HTML5. <a href="{{ $currentVideo['src'] }}">Unduh video panduan (MP4)</a>.
                    </video>
                </div>
                <div id="guideDetailError" class="guide-video-error d-none" role="alert">
                    Video gagal dimuat. Coba muat ulang halaman atau unduh berkas video MP4 secara langsung.
                </div>

                @if (count($guideVideos) > 1)
                    <div class="guide-detail-playlist" aria-label="Episode video terkait">
                        <p class="guide-detail-playlist__label">Episode video terkait ({{ count($guideVideos) }} episode)</p>
                        <div class="guide-detail-playlist__grid">
                            @foreach ($guideVideos as $videoItem)
                                @php $isCurrent = (($videoItem['id'] ?? '') === ($currentVideo['id'] ?? '')); @endphp
                                <button
                                    type="button"
                                    class="guide-detail-ep-btn {{ $isCurrent ? 'is-active' : '' }}"
                                    data-ep-id="{{ $videoItem['id'] ?? '' }}"
                                    data-ep-code="{{ $videoItem['code'] ?? '' }}"
                                    data-ep-babak-label="{{ $videoItem['babak_label'] ?? '' }}"
                                    data-ep-duration="{{ $videoItem['duration'] ?? '' }}"
                                    data-ep-title="{{ $videoItem['title'] ?? '' }}"
                                    data-ep-caption="{{ $videoItem['caption'] ?? '' }}"
                                    data-ep-src="{{ $videoItem['src'] ?? '' }}"
                                    aria-pressed="{{ $isCurrent ? 'true' : 'false' }}"
                                >
                                    <span class="guide-detail-ep-btn__top">
                                        <span class="guide-ep-code">{{ $videoItem['code'] ?? 'VIDEO' }}</span>
                                        <span class="guide-ep-duration">{{ $videoItem['duration'] ?? '' }}</span>
                                    </span>
                                    <span class="guide-detail-ep-btn__title">{{ $videoItem['title'] ?? '' }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <div class="guide-steps">
        @foreach (($guide['steps'] ?? []) as $index => $step)
            <article class="kj-panel guide-step mb-3"><div class="kj-panel__body"><div class="guide-step__number" aria-hidden="true">{{ $index + 1 }}</div><div class="guide-step__content"><h3 class="guide-step__title">{{ $step['title'] }}</h3><p>{{ $step['description'] }}</p><div class="guide-step__result"><strong>Hasil yang diharapkan</strong><span>{{ $step['result'] }}</span></div></div></div></article>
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
<link rel="stylesheet" href="assets/mine/kjppt-guide.css?v={{ is_file('assets/mine/kjppt-guide.css') ? filemtime('assets/mine/kjppt-guide.css') : '1' }}">
@endsection

@section('js')
<script>
(function () {
    var player = document.getElementById('guideDetailPlayer');
    if (!player) {
        return;
    }

    var errorBox = document.getElementById('guideDetailError');
    var codeEl = document.getElementById('detailVideoCode');
    var babakEl = document.getElementById('detailVideoBabak');
    var durationEl = document.getElementById('detailVideoDuration');
    var titleEl = document.getElementById('detailVideoTitle');
    var captionEl = document.getElementById('detailVideoCaption');
    var buttons = document.querySelectorAll('.guide-detail-ep-btn');

    player.addEventListener('error', function () {
        if (errorBox) errorBox.classList.remove('d-none');
    });
    player.addEventListener('loadedmetadata', function () {
        if (errorBox) errorBox.classList.add('d-none');
    });

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var src = btn.getAttribute('data-ep-src') || '';
            if (!src) return;

            if (errorBox) errorBox.classList.add('d-none');
            player.pause();
            player.setAttribute('src', src);
            player.load();
            var playPromise = player.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {});
            }

            if (codeEl) codeEl.textContent = btn.getAttribute('data-ep-code') || '';
            if (babakEl) babakEl.textContent = btn.getAttribute('data-ep-babak-label') || '';
            if (durationEl) durationEl.innerHTML = '<i class="far fa-clock mr-1" aria-hidden="true"></i>' + (btn.getAttribute('data-ep-duration') || '');
            if (titleEl) titleEl.textContent = btn.getAttribute('data-ep-title') || '';
            if (captionEl) captionEl.textContent = btn.getAttribute('data-ep-caption') || '';

            buttons.forEach(function (item) {
                var active = item === btn;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });
    });
})();
</script>
@endsection

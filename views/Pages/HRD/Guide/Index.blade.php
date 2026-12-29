@extends('Layout.html')

@section('isi')
@php
    $videoSeriesList = $videoSeries ?? [];
    $videoBabakList = $videoBabaks ?? [];
    $activeEp = $selectedEpisode ?? ($videoSeriesList[0] ?? null);
    $showVideoHub = !empty($videoSeriesList);
@endphp
<div class="kj-page guide-page">
    <header class="guide-hero kj-panel mb-4">
        <div class="kj-panel__body">
            <p class="kj-eyebrow">Panduan penggunaan</p>
            <h2 class="kj-page-title">Temukan cara menggunakan aplikasi</h2>
            <p class="kj-page-description mb-0">Tonton seri video tutorial interaktif HRIS KJPPT (12 episode dalam 4 babak) atau baca panduan langkah demi langkah sesuai peran Anda.</p>
        </div>
    </header>

    @if ($showVideoHub && $activeEp !== null)
    <section class="kj-panel guide-video-hub mb-4" aria-labelledby="video-series-heading">
        <div class="kj-panel__body">
            <div class="guide-video-hub__header">
                <div>
                    <p class="kj-eyebrow mb-1">Seri video tutorial HRIS</p>
                    <h3 class="kj-panel__title mb-0" id="video-series-heading">{{ count($videoSeriesList) }} Episode Interaktif dalam {{ count($videoBabakList) }} Babak</h3>
                </div>
                <span class="kj-help mb-0">Pilih babak atau episode di daftar untuk memutar langsung.</span>
            </div>

            <div class="guide-video-hub__layout">
                <div>
                    <div class="guide-video-stage">
                        <video
                            id="guideSeriesPlayer"
                            class="guide-video-stage__player"
                            controls
                            preload="metadata"
                            playsinline
                            width="1920"
                            height="1080"
                            src="{{ $activeEp['src'] }}"
                        >
                            Browser Anda belum mendukung pemutar video HTML5.
                        </video>
                    </div>
                    <div id="guideSeriesError" class="guide-video-error d-none" role="alert">
                        Video gagal dimuat. Coba muat ulang halaman atau unduh berkas melalui tombol di bawah.
                    </div>
                    <div class="guide-video-stage__meta">
                        <div class="guide-video-stage__badges">
                            <span id="guideSeriesCode" class="guide-ep-code">{{ $activeEp['code'] }}</span>
                            <span id="guideSeriesBabak" class="guide-ep-babak">{{ $activeEp['babak_label'] }}</span>
                            <span id="guideSeriesDuration" class="guide-ep-duration"><i class="far fa-clock mr-1" aria-hidden="true"></i>{{ $activeEp['duration'] }}</span>
                        </div>
                        <h4 id="guideSeriesTitle" class="guide-video-stage__title">{{ $activeEp['title'] }}</h4>
                        <p id="guideSeriesCaption" class="guide-video-stage__caption">{{ $activeEp['caption'] }}</p>
                        <div class="guide-video-stage__actions">
                            <a id="guideSeriesGuideLink" class="kj-btn kj-btn--primary" href="HRD-Guide-Detail?key={{ urlencode($activeEp['guide_id']) }}&amp;ep={{ urlencode($activeEp['id']) }}">
                                <i class="fas fa-book-open mr-1" aria-hidden="true"></i> Buka panduan tertulis
                            </a>
                            <a id="guideSeriesDownloadLink" class="kj-btn kj-btn--secondary" href="{{ $activeEp['src'] }}" download>
                                <i class="fas fa-download mr-1" aria-hidden="true"></i> Unduh MP4
                            </a>
                        </div>
                    </div>
                </div>

                <div class="guide-playlist" aria-label="Daftar episode video tutorial HRIS">
                    <div class="guide-babak-tabs" role="group" aria-label="Filter babak video">
                        <button type="button" class="guide-babak-tab is-active" data-babak="all" aria-pressed="true">Semua ({{ count($videoSeriesList) }})</button>
                        @foreach ($videoBabakList as $babak)
                            <button type="button" class="guide-babak-tab" data-babak="{{ $babak['id'] }}" aria-pressed="false" title="{{ $babak['title'] }}">{{ $babak['label'] }}</button>
                        @endforeach
                    </div>
                    <div class="guide-episode-list" id="guideEpisodeList">
                        @foreach ($videoSeriesList as $episode)
                            @php $isCurrent = ($episode['id'] === $activeEp['id']); @endphp
                            <button
                                type="button"
                                class="guide-episode-btn {{ $isCurrent ? 'is-active' : '' }}"
                                data-ep-id="{{ $episode['id'] }}"
                                data-ep-code="{{ $episode['code'] }}"
                                data-ep-babak="{{ $episode['babak'] }}"
                                data-ep-babak-label="{{ $episode['babak_label'] }}"
                                data-ep-title="{{ $episode['title'] }}"
                                data-ep-duration="{{ $episode['duration'] }}"
                                data-ep-caption="{{ $episode['caption'] }}"
                                data-ep-src="{{ $episode['src'] }}"
                                data-ep-guide-url="HRD-Guide-Detail?key={{ urlencode($episode['guide_id']) }}&ep={{ urlencode($episode['id']) }}"
                                aria-pressed="{{ $isCurrent ? 'true' : 'false' }}"
                            >
                                <span class="guide-episode-btn__code">{{ $episode['code'] }}</span>
                                <span class="guide-episode-btn__body">
                                    <span class="guide-episode-btn__title">{{ $episode['title'] }}</span>
                                    <span class="guide-episode-btn__sub">Babak {{ $episode['babak'] }} &middot; {{ $episode['duration'] }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <form class="kj-panel mb-4" method="get" action="HRD-Guide" role="search">
        <div class="kj-panel__body row align-items-end">
            <div class="col-md-7 mb-3 mb-md-0"><label for="guideSearch">Cari panduan</label><input id="guideSearch" name="q" value="{{ $query ?? '' }}" class="form-control" placeholder="Contoh: absensi, lembur, payroll, PPh 21, EP10"></div>
            <div class="col-md-3 mb-3 mb-md-0"><label for="guideCategory">Kategori</label><select id="guideCategory" name="category" class="form-control"><option value="">Semua kategori</option>@foreach (($categories ?? []) as $categoryOption)<option value="{{ $categoryOption }}" {{ ($categoryFilter ?? '') === $categoryOption ? 'selected' : '' }}>{{ $categoryOption }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="kj-btn kj-btn--primary btn-block" type="submit"><i class="fas fa-search" aria-hidden="true"></i> Cari</button></div>
        </div>
    </form>

    <div class="d-flex align-items-end justify-content-between mb-3"><div><p class="kj-eyebrow mb-1">Pilihan panduan tertulis</p><h3 class="kj-panel__title mb-0">{{ count($guides ?? []) }} panduan</h3></div></div>
    <div class="row">
        @forelse (($guides ?? []) as $guide)
            @php
                $guideVideos = $guide['videos'] ?? [];
                $primaryVideo = $guide['video'] ?? null;
            @endphp
            <div class="col-md-6 col-xl-4 mb-3">
                <article class="kj-panel guide-card h-100">
                    <div class="kj-panel__body d-flex flex-column">
                        <div class="guide-card__top">
                            <span class="guide-card__category">{{ $guide['category'] }}</span>
                            @if ($primaryVideo !== null)
                                <span class="guide-card__video-tag">
                                    <i class="fas fa-play-circle" aria-hidden="true"></i>
                                    @if (count($guideVideos) > 1)
                                        {{ count($guideVideos) }} video
                                    @else
                                        {{ $primaryVideo['code'] }} &middot; {{ $primaryVideo['duration'] }}
                                    @endif
                                </span>
                            @endif
                        </div>
                        <h4 class="guide-card__title">{{ $guide['title'] }}</h4>
                        <p class="kj-help flex-grow-1">{{ $guide['summary'] }}</p>
                        <a class="kj-btn kj-btn--secondary align-self-start" href="HRD-Guide-Detail?key={{ urlencode($guide['id']) }}">Buka panduan <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12"><div class="kj-panel kj-state"><span class="kj-state__icon"><i class="fas fa-search" aria-hidden="true"></i></span><h4 class="kj-state__title">Panduan belum ditemukan</h4><p class="kj-state__message">Coba kata kunci lain atau tampilkan semua kategori.</p><a class="kj-btn kj-btn--secondary" href="HRD-Guide">Tampilkan semua panduan</a></div></div>
        @endforelse
    </div>
</div>
@endsection

@section('css')
<link rel="stylesheet" href="assets/mine/kjppt-guide.css?v={{ is_file('assets/mine/kjppt-guide.css') ? filemtime('assets/mine/kjppt-guide.css') : '1' }}">
@endsection

@section('js')
<script>
(function () {
    var player = document.getElementById('guideSeriesPlayer');
    if (!player) {
        return;
    }

    var errorBox = document.getElementById('guideSeriesError');
    var codeEl = document.getElementById('guideSeriesCode');
    var babakEl = document.getElementById('guideSeriesBabak');
    var durationEl = document.getElementById('guideSeriesDuration');
    var titleEl = document.getElementById('guideSeriesTitle');
    var captionEl = document.getElementById('guideSeriesCaption');
    var guideLinkEl = document.getElementById('guideSeriesGuideLink');
    var downloadLinkEl = document.getElementById('guideSeriesDownloadLink');
    var babakTabs = document.querySelectorAll('.guide-babak-tab');
    var episodeButtons = document.querySelectorAll('.guide-episode-btn');

    player.addEventListener('error', function () {
        if (errorBox) {
            errorBox.classList.remove('d-none');
        }
    });
    player.addEventListener('loadedmetadata', function () {
        if (errorBox) {
            errorBox.classList.add('d-none');
        }
    });

    function selectEpisode(btn, shouldPlay) {
        var src = btn.getAttribute('data-ep-src') || '';
        var epId = btn.getAttribute('data-ep-id') || '';
        if (!src) {
            return;
        }

        if (errorBox) {
            errorBox.classList.add('d-none');
        }
        player.pause();
        player.setAttribute('src', src);
        player.load();
        if (shouldPlay) {
            var playPromise = player.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {});
            }
        }

        if (codeEl) codeEl.textContent = btn.getAttribute('data-ep-code') || '';
        if (babakEl) babakEl.textContent = btn.getAttribute('data-ep-babak-label') || '';
        if (durationEl) durationEl.innerHTML = '<i class="far fa-clock mr-1" aria-hidden="true"></i>' + (btn.getAttribute('data-ep-duration') || '');
        if (titleEl) titleEl.textContent = btn.getAttribute('data-ep-title') || '';
        if (captionEl) captionEl.textContent = btn.getAttribute('data-ep-caption') || '';
        if (guideLinkEl) guideLinkEl.setAttribute('href', btn.getAttribute('data-ep-guide-url') || 'HRD-Guide');
        if (downloadLinkEl) downloadLinkEl.setAttribute('href', src);

        episodeButtons.forEach(function (item) {
            var active = item === btn;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (window.history && typeof window.history.replaceState === 'function' && epId) {
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('ep', epId);
                window.history.replaceState(null, '', url.toString());
            } catch (e) {}
        }
    }

    episodeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            selectEpisode(btn, true);
        });
    });

    babakTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var selectedBabak = tab.getAttribute('data-babak') || 'all';
            babakTabs.forEach(function (t) {
                var active = t === tab;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            var firstVisible = null;
            var activeVisible = false;
            episodeButtons.forEach(function (btn) {
                var matches = selectedBabak === 'all' || btn.getAttribute('data-ep-babak') === selectedBabak;
                btn.classList.toggle('d-none', !matches);
                if (matches) {
                    if (!firstVisible) {
                        firstVisible = btn;
                    }
                    if (btn.classList.contains('is-active')) {
                        activeVisible = true;
                    }
                }
            });

            if (!activeVisible && firstVisible) {
                selectEpisode(firstVisible, false);
            }
        });
    });
})();
</script>
@endsection

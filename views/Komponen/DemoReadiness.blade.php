@php
    $demoReadiness = $demoReadiness ?? ['items' => [], 'total_gap' => 0, 'partial' => 0, 'not_ready' => 0];
@endphp
@if (($demoReadiness['total_gap'] ?? 0) > 0)
<section class="alert alert-warning shadow-sm demo-readiness-alert" role="status" aria-labelledby="demoReadinessTitle">
    <div class="d-flex flex-wrap align-items-center justify-content-between">
        <div class="mr-3"><strong id="demoReadinessTitle"><i class="fas fa-flask mr-1" aria-hidden="true"></i>Demo belum mencakup seluruh proses bisnis production.</strong><div class="small mt-1">{{ (int)$demoReadiness['partial'] }} partial · {{ (int)$demoReadiness['not_ready'] }} belum tersedia. Data ini adalah status demo, bukan data production.</div></div>
        <button class="btn btn-sm btn-outline-dark mt-2 mt-md-0" type="button" data-toggle="modal" data-target="#demoReadinessModal">Lihat status demo</button>
    </div>
</section>
<div class="modal fade" id="demoReadinessModal" tabindex="-1" role="dialog" aria-labelledby="demoReadinessModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="demoReadinessModalTitle">Status kesiapan demo</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">
        <p class="text-muted small">Ringkasan ini membantu persiapan UAT. Jangan gunakan data demo untuk keputusan production.</p>
        @foreach (($demoReadiness['items'] ?? []) as $item)
            <article class="border rounded p-3 mb-2"><div class="d-flex flex-wrap justify-content-between"><strong>{{ $item['module'] }}</strong><span class="badge badge-{{ $item['status'] === 'partial' ? 'warning' : 'danger' }}">{{ $item['status'] === 'partial' ? 'Partial' : 'Belum tersedia' }}</span></div><div class="small mt-2"><strong>Sudah berjalan:</strong> {{ $item['ready'] }}</div><div class="small mt-1"><strong>Kekurangan:</strong> {{ $item['gap'] }}</div><div class="small text-muted mt-1"><strong>Rekomendasi:</strong> {{ $item['recommendation'] }}</div><a class="btn btn-sm btn-link px-0 mt-1" href="{{ $item['route'] }}">Buka modul terkait <span aria-hidden="true">→</span></a></article>
        @endforeach
    </div></div></div>
</div>
@endif

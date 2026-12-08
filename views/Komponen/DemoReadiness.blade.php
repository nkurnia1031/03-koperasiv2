@php
    $demoReadiness = $demoReadiness ?? \app\DemoReadinessCatalog::emptySummary();
    $readinessItems = is_array($demoReadiness['items'] ?? null) ? $demoReadiness['items'] : [];
    $latestUpdatedAt = (string) ($demoReadiness['updated_at'] ?? '');
    $statusLabels = [
        'ready' => 'Siap digunakan',
        'partial' => 'Sedang disempurnakan',
        'not_ready' => 'Belum siap untuk penggunaan resmi',
    ];
    $statusClasses = [
        'ready' => 'success',
        'partial' => 'warning',
        'not_ready' => 'secondary',
    ];
@endphp
@if (($demoReadiness['total_gap'] ?? 0) > 0)
<section class="alert alert-warning shadow-sm demo-readiness-alert" role="status" aria-labelledby="demoReadinessTitle">
    <div class="d-flex flex-wrap align-items-center justify-content-between">
        <div class="mr-3">
            <strong id="demoReadinessTitle"><i class="fas fa-clipboard-list mr-1" aria-hidden="true"></i>Status kesiapan modul (catatan rilis)</strong>
            <div class="small mt-1">
                {{ (int) $demoReadiness['partial'] }} modul masih memiliki catatan penyempurnaan dan {{ (int) $demoReadiness['not_ready'] }} bagian belum siap untuk aktivasi produksi resmi.@if($latestUpdatedAt !== '') <span class="text-muted">Diperbarui {{ $latestUpdatedAt }}.</span>@endif
            </div>
        </div>
        <button class="btn btn-sm btn-outline-dark mt-2 mt-md-0" type="button" data-toggle="modal" data-target="#demoReadinessModal">Lihat rincian kesiapan</button>
    </div>
</section>

<div class="modal fade" id="demoReadinessModal" tabindex="-1" role="dialog" aria-labelledby="demoReadinessModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="demoReadinessModalTitle">Rincian kesiapan modul per revisi</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Daftar ini diperbarui setiap revisi untuk memantau bagian sistem yang sudah berjalan dan bagian yang masih menunggu verifikasi atau gate produksi.</p>
                @foreach ($readinessItems as $item)
                    @php
                        $status = (string) ($item['status'] ?? 'not_ready');
                        $statusLabel = $statusLabels[$status] ?? $statusLabels['not_ready'];
                        $statusClass = $statusClasses[$status] ?? $statusClasses['not_ready'];
                    @endphp
                    <article class="border rounded p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center">
                            <strong>{{ $item['module'] }}</strong>
                            <span class="badge badge-{{ $statusClass }}">{{ $statusLabel }}</span>
                        </div>
                        <div class="small mt-2"><strong>Yang sudah berjalan:</strong> {{ $item['ready'] ?? $item['public_ready'] ?? '' }}</div>
                        <div class="small mt-1"><strong>Yang masih disiapkan:</strong> {{ $item['gap'] ?? $item['public_gap'] ?? '' }}</div>
                        <div class="small text-muted mt-1"><strong>Tindak lanjut:</strong> {{ $item['recommendation'] ?? $item['public_recommendation'] ?? '' }}</div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center mt-2">
                            <a class="btn btn-sm btn-link px-0" href="{{ $item['route'] }}">Buka modul <span aria-hidden="true">&rarr;</span></a>
                            @if(!empty($item['updated_at']))
                                <small class="text-muted">Revisi {{ $item['updated_at'] }}</small>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

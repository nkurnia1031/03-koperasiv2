@php
    $demoReadiness = $demoReadiness ?? ['items' => [], 'total_gap' => 0, 'partial' => 0, 'not_ready' => 0];
    $statusLabels = [
        'ready' => 'Siap dicoba',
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
            <strong id="demoReadinessTitle"><i class="fas fa-flask mr-1" aria-hidden="true"></i>Demo masih dalam tahap penyempurnaan</strong>
            <div class="small mt-1">{{ (int) $demoReadiness['partial'] }} bagian sedang disempurnakan dan {{ (int) $demoReadiness['not_ready'] }} bagian belum siap digunakan secara resmi.</div>
        </div>
        <button class="btn btn-sm btn-outline-dark mt-2 mt-md-0" type="button" data-toggle="modal" data-target="#demoReadinessModal">Lihat yang bisa dicoba</button>
    </div>
</section>

<div class="modal fade" id="demoReadinessModal" tabindex="-1" role="dialog" aria-labelledby="demoReadinessModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="demoReadinessModalTitle">Yang bisa dicoba di demo</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Gunakan halaman ini untuk memahami alur aplikasi. Data yang tampil adalah data contoh dan belum digunakan untuk keputusan resmi.</p>
                @foreach (($demoReadiness['items'] ?? []) as $item)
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
                        <div class="small mt-2"><strong>Yang sudah bisa dicoba:</strong> {{ $item['public_ready'] ?? $item['ready'] }}</div>
                        <div class="small mt-1"><strong>Yang masih disiapkan:</strong> {{ $item['public_gap'] ?? $item['gap'] }}</div>
                        <div class="small text-muted mt-1"><strong>Saran berikutnya:</strong> {{ $item['public_recommendation'] ?? $item['recommendation'] }}</div>
                        <a class="btn btn-sm btn-link px-0 mt-2" href="{{ $item['route'] }}">Coba fitur ini <span aria-hidden="true">&rarr;</span></a>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

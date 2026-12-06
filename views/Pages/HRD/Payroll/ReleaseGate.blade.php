@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $evidence = $evidence ?? [];
    $blockers = $blockers ?? [];
    $ready = !empty($ready);
    $accepted = !empty($accepted);
    $active = !empty($active);
    $gateLabel = $active ? 'Aktif' : ($accepted ? 'Diterima' : ($ready ? 'Siap ditinjau' : 'Belum siap'));
    $gateBadge = $active ? 'success' : ($accepted ? 'primary' : ($ready ? 'info' : 'warning'));
    $acceptedCount = count(array_filter($evidence, static fn (array $item): bool => ($item['status'] ?? '') === 'accepted'));
    $totalEvidenceCount = count($evidence);
    $step1Class = $ready || $accepted || $active ? 'is-done' : 'is-current';
    $step2Class = $accepted || $active ? 'is-done' : ($ready ? 'is-current' : '');
    $step3Class = $active ? 'is-done' : ($accepted ? 'is-current' : '');
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page payroll-release-gate-page">
    <header class="d-flex flex-wrap justify-content-between align-items-start mb-3">
        <div class="pr-md-3">
            <span class="text-uppercase text-info small font-weight-bold">Payroll · Release Produksi</span>
            <h2 class="mb-1">Gate kesiapan payroll produksi</h2>
            <p class="text-muted mb-0">Catat bukti rilis, terima kesiapan, lalu aktifkan finalisasi sebagai aksi terpisah.</p>
        </div>
        <a class="btn btn-outline-secondary mt-3 mt-md-0" style="min-height:44px" href="HRD-Payroll"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Payroll</a>
    </header>

    @include('Pages.HRD.Payroll.Partials.WorkflowStepper', [
        'activeStep' => 4,
        'guideKey' => 'hrd-payroll-workflow',
        'guideLabel' => 'Panduan Alur Payroll',
        'stepperPermissions' => $stepperPermissions ?? [],
        'hint' => 'Gate ini adalah pengaman fail-closed sebelum finalisasi payroll produksi diizinkan. Aktivasi hanya membuka tombol Finalisasi, bukan menjalankan transfer.',
    ])

    <div id="payrollReleaseMessage" class="alert d-none" role="alert" aria-live="polite" tabindex="-1"></div>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="releaseStatusTitle">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <h3 id="releaseStatusTitle" class="h5 mb-0">Status gate</h3>
                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                    'label' => 'Cara kerja mode fail-closed',
                    'text' => 'Fail-closed berarti finalisasi payroll produksi tetap terkunci sampai ketiga langkah (Bukti lengkap, Terima gate, dan Aktivasi) selesai secara berurutan.',
                ])
            </div>
            <span class="badge badge-{{ $gateBadge }}">{{ $gateLabel }}</span>
        </div>
        <div class="card-body">
            <ol class="kj-release-progress" aria-label="Progres kesiapan gate produksi">
                <li class="kj-release-progress__step {{ $step1Class }}">
                    <span class="kj-release-progress__title">1. Lengkapi Bukti</span>
                    <span class="kj-release-progress__meta">{{ $acceptedCount }} / {{ $totalEvidenceCount }} kriteria diterima</span>
                </li>
                <li class="kj-release-progress__step {{ $step2Class }}">
                    <span class="kj-release-progress__title">2. Terima Gate</span>
                    <span class="kj-release-progress__meta">{{ $accepted || $active ? 'Sudah diterima' : ($ready ? 'Siap diterima Pimpinan' : 'Menunggu seluruh bukti') }}</span>
                </li>
                <li class="kj-release-progress__step {{ $step3Class }}">
                    <span class="kj-release-progress__title">3. Aktifkan Finalisasi</span>
                    <span class="kj-release-progress__meta">{{ $active ? 'Finalisasi produksi aktif' : ($accepted ? 'Siap diaktifkan terpisah' : 'Menunggu penerimaan gate') }}</span>
                </li>
            </ol>

            @if($active)
                <div class="alert alert-success mb-0" role="status">
                    Finalisasi payroll produksi aktif sejak {{ $activated_at ?: '-' }} (aktor #{{ (int) ($activated_by ?? 0) }}).
                    Periode Desember sementara diproses dengan tarif bulanan normal hingga rekonsiliasi pajak tahunan Pasal 17 diimplementasikan.
                </div>
            @elseif($accepted)
                <div class="alert alert-info mb-0" role="status">
                    Gate diterima pada {{ $accepted_at ?: '-' }} (aktor #{{ (int) ($accepted_by ?? 0) }}). Finalisasi belum aktif; aktivasi adalah aksi terpisah.
                </div>
            @elseif($ready)
                <div class="alert alert-info mb-0" role="status">Semua bukti tersedia. Gate menunggu penerimaan yang tercatat; finalisasi tetap fail-closed sampai aktivasi.</div>
            @else
                <div class="alert alert-warning" role="status">Finalisasi payroll tetap fail-closed. Lengkapi setiap bukti yang kurang atau gagal sebelum penerimaan.</div>
                <ul class="mb-0">
                    @foreach($blockers as $blocker)
                        <li>{{ $evidence[$blocker['evidence_key']]['label'] ?? $blocker['evidence_key'] }}: {{ $blocker['message'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="mb-4" aria-labelledby="releaseEvidenceTitle">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <h3 id="releaseEvidenceTitle" class="h5 mb-0">Bukti yang wajib tersedia</h3>
                    @include('Pages.HRD.Payroll.Partials.HelpTip', [
                        'label' => 'Dampak perubahan bukti',
                        'text' => 'Mencatat ulang atau mengubah salah satu bukti otomatis membatalkan penerimaan dan aktivasi gate sebelumnya agar peninjauan selalu berbasis bukti terbaru.',
                    ])
                </div>
                <p class="small text-muted mb-0">Setiap perubahan bukti membatalkan penerimaan dan aktivasi sebelumnya.</p>
            </div>
            <span class="badge badge-light mt-2">{{ $acceptedCount }} / {{ $totalEvidenceCount }} diterima</span>
        </div>
        <div class="row">
            @foreach($evidence as $key => $item)
                @php
                    $itemStatus = (string) ($item['status'] ?? 'missing');
                    $itemLabel = $itemStatus === 'accepted' ? 'Diterima' : ($itemStatus === 'failed' ? 'Gagal' : 'Belum ada');
                    $itemBadge = $itemStatus === 'accepted' ? 'success' : ($itemStatus === 'failed' ? 'danger' : 'secondary');
                @endphp
                <div class="col-12 col-xl-6 mb-3">
                    <article class="card h-100 border shadow-sm release-evidence-card">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start mb-2">
                                <h4 class="h6 mb-2 mr-2">{{ $item['label'] }}</h4>
                                <span class="badge badge-{{ $itemBadge }}">{{ $itemLabel }}</span>
                            </div>
                            @if(!empty($item['reference']))
                                <p class="small mb-2"><a href="{{ $item['reference'] }}" target="_blank" rel="noopener noreferrer">Buka referensi bukti</a></p>
                            @else
                                <p class="small text-muted mb-2">Referensi belum dicatat.</p>
                            @endif
                            @if($key === 'pph21_approval')
                                <p class="small text-muted mb-2">Sumber/versi: {{ $item['version'] ?: 'belum dicatat' }}</p>
                            @endif
                            @if(!empty($item['recorded_at']))
                                <p class="small text-muted mb-0">Dicatat {{ $item['recorded_at'] }} oleh aktor #{{ (int) $item['actor_id'] }}</p>
                            @endif
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </section>

    @if(!empty($canManageEvidence))
        <section class="card border-0 shadow-sm mb-4" aria-labelledby="recordEvidenceTitle">
            <div class="card-header bg-white"><h3 id="recordEvidenceTitle" class="h5 mb-0">Catat bukti</h3></div>
            <div class="card-body">
                <form id="releaseEvidenceForm" novalidate>
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                    <div class="form-group">
                        <label for="releaseEvidenceKey">Kriteria bukti</label>
                        <select class="form-control" id="releaseEvidenceKey" name="evidence_key" required>
                            @foreach($evidence as $key => $item)
                                <option value="{{ $key }}">{{ $item['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="releaseEvidenceStatus">Hasil pemeriksaan</label>
                        <select class="form-control" id="releaseEvidenceStatus" name="evidence_status" required>
                            <option value="accepted">Diterima</option>
                            <option value="failed">Gagal</option>
                        </select>
                        <small class="form-text text-muted">Pilih gagal bila bukti menunjukkan blocker atau belum memenuhi kriteria.</small>
                    </div>
                    <div class="form-group">
                        <label for="releaseEvidenceReference">Tautan bukti HTTPS</label>
                        <input class="form-control" id="releaseEvidenceReference" type="url" name="reference_url" maxlength="1024" placeholder="https://github.com/organisasi/repo/actions/runs/123" required>
                        <small class="form-text text-muted">Gunakan tautan tanpa kredensial, token query, atau data sensitif di URL.</small>
                    </div>
                    <div class="form-group">
                        <div class="d-flex align-items-center mb-2">
                            <label class="mb-0" for="releaseEvidenceVersion">Versi sumber PPh21</label>
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Versi sumber PPh21',
                                'text' => 'Isi nomor/versi regulasi atau tabel TER & PTKP yang disetujui (mis. PMK-168/2023 v1) saat mencatat kriteria persetujuan PPh21.',
                            ])
                        </div>
                        <input class="form-control" id="releaseEvidenceVersion" name="evidence_version" maxlength="160" aria-describedby="releaseEvidenceVersionHelp">
                        <small class="form-text text-muted" id="releaseEvidenceVersionHelp">Wajib untuk bukti persetujuan PPh21; kosongkan untuk kriteria lain.</small>
                    </div>
                    <button class="btn btn-primary" type="submit" style="min-height:44px">Catat bukti</button>
                </form>
            </div>
        </section>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="releaseDecisionTitle">
        <div class="card-header bg-white">
            <div class="d-flex align-items-center">
                <h3 id="releaseDecisionTitle" class="h5 mb-0">Penerimaan dan aktivasi</h3>
                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                    'label' => 'Pemisahan penerimaan dan aktivasi',
                    'text' => 'Terima gate mencatat persetujuan atas seluruh bukti, sedangkan Aktifkan finalisasi produksi adalah langkah terpisah untuk membuka tombol Finalisasi di menu Payroll.',
                ])
            </div>
        </div>
        <div class="card-body">
            <p class="text-muted">Penerimaan mencatat bahwa seluruh bukti saat ini telah ditinjau. Aktivasi menyalakan finalisasi payroll produksi dan tidak menjalankan payroll atau transfer bank.</p>
            @if(!empty($canAccept))
                <button class="btn btn-outline-primary mr-2 mb-2" type="button" data-release-action="accept" {{ !$ready || $accepted ? 'disabled' : '' }} style="min-height:44px">Terima gate</button>
            @endif
            @if(!empty($canActivate))
                <button class="btn btn-danger mb-2" type="button" data-release-action="activate" {{ !$accepted || $active ? 'disabled' : '' }} style="min-height:44px">Aktifkan finalisasi produksi</button>
            @endif
            @if(empty($canAccept) && empty($canActivate))
                <p class="small text-muted mb-0">Mode baca. Penerimaan dan aktivasi hanya tersedia dengan permission khusus.</p>
            @endif
        </div>
    </section>
</div>
@endsection

@section('css')
<style>.release-evidence-card{overflow-wrap:anywhere}.payroll-release-gate-page .form-control{min-height:44px}</style>
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf);
    const message = document.getElementById('payrollReleaseMessage');
    const evidenceForm = document.getElementById('releaseEvidenceForm');

    function show(type, text) {
        if (window.KjHrisUi) {
            KjHrisUi.setMessage(message, type, text);
        } else {
            message.className = 'alert alert-' + type;
            message.textContent = text;
        }
        message.focus();
    }

    async function send(route, body) {
        const response = await fetch(route, { method: 'POST', body, headers: { Accept: 'application/json' } });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload || !payload.status) {
            throw new Error(payload && payload.message ? payload.message : 'Permintaan belum dapat diproses.');
        }
        return payload;
    }

    async function submit(button, route, body, confirmText) {
        if (confirmText && !window.confirm(confirmText)) return;
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }
        body.set('_hrd_csrf', csrf);
        try {
            const result = await send(route, body);
            show('success', result.message || 'Status gate payroll tersimpan.');
            window.setTimeout(function () { window.location.reload(); }, 700);
        } catch (error) {
            show('danger', error.message);
            if (button) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }
        }
    }

    if (evidenceForm) {
        evidenceForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!evidenceForm.checkValidity()) {
                evidenceForm.classList.add('was-validated');
                return;
            }
            submit(evidenceForm.querySelector('[type="submit"]'), 'HRD-Payroll-Release-Evidence', new FormData(evidenceForm));
        });
    }

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-release-action]');
        if (!button) return;
        const action = button.dataset.releaseAction;
        const route = action === 'accept' ? 'HRD-Payroll-Release-Accept' : 'HRD-Payroll-Release-Activate';
        const confirmText = action === 'activate'
            ? 'Aktifkan finalisasi payroll produksi? Aksi ini tidak menjalankan payroll atau transfer bank.'
            : 'Catat penerimaan gate berdasarkan bukti yang tersedia?';
        submit(button, route, new FormData(), confirmText);
    });
})();
</script>
@endsection

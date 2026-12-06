@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $uatPolicy = $uatPolicy ?? [];
    $policy = $uatPolicy['policy'] ?? null;
    $config = $uatPolicy['config'] ?? [];
    $finalizationAllowed = !empty($finalizationAllowed);
    $schedule = $config['work_schedule'] ?? ['daily_minutes' => 480, 'weekly_days' => 5, 'weeks_per_month' => 4, 'monthly_minutes' => 9600];
    $recommendedPeriod = $recommendedPeriod ?? [];
    $statusMetaMap = [
        'draft' => ['label' => 'Draft', 'badge' => 'badge-secondary'],
        'calculating' => ['label' => 'Menghitung', 'badge' => 'badge-warning'],
        'review' => ['label' => 'Review', 'badge' => 'badge-info'],
        'pending_approval' => ['label' => 'Menunggu Persetujuan', 'badge' => 'badge-primary'],
        'approved' => ['label' => 'Disetujui', 'badge' => 'badge-success'],
        'finalized' => ['label' => 'Final', 'badge' => 'badge-dark'],
    ];
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page payroll-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div class="pr-md-3">
            <span class="text-uppercase text-info small font-weight-bold">Payroll · Siklus Penggajian</span>
            <h2 class="mb-1">Payroll</h2>
            <p class="text-muted mb-0">Susun, hitung, dan pantau periode payroll berdasarkan data kehadiran, izin, dan komponen gaji yang sudah disetujui.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2">
            @if(!isset($canReview) || !empty($canReview))
                <a class="btn btn-outline-info mr-2 mb-2" href="HRD-Payroll-Review"><i class="fas fa-clipboard-check mr-1" aria-hidden="true"></i>Buka Review</a>
            @endif
            @if(!empty($canViewPayments))
                <a class="btn btn-outline-secondary mr-2 mb-2" href="HRD-Payroll-Payments"><i class="fas fa-receipt mr-1" aria-hidden="true"></i>Pembayaran</a>
            @endif
            @if(!empty($canViewReleaseGate))
                <a class="btn btn-outline-secondary mr-2 mb-2" href="HRD-Payroll-Release-Gate"><i class="fas fa-shield-alt mr-1" aria-hidden="true"></i>Gate Produksi</a>
            @endif
            <button class="btn btn-info mb-2" data-toggle="modal" data-target="#periodModal" type="button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Buat Periode Draft</button>
        </div>
    </div>

    @include('Pages.HRD.Payroll.Partials.WorkflowStepper', [
        'activeStep' => 1,
        'guideKey' => 'hrd-payroll-workflow',
        'guideLabel' => 'Panduan Alur Payroll',
        'stepperPermissions' => $stepperPermissions ?? [],
        'hint' => 'Mulai dari memeriksa kalender dan komponen gaji, lalu buat periode draft dan jalankan Hitung Draft sebelum masuk ke halaman Review.',
    ])

    <div id="payrollMessage" class="alert d-none" role="alert" aria-live="polite"></div>

    @if($finalizationAllowed)
        <div class="alert alert-info">
            <strong>Gate produksi aktif.</strong>
            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                'label' => 'Gate produksi aktif',
                'text' => 'Finalisasi produksi telah diaktifkan. Setiap periode tetap memerlukan persetujuan Pimpinan pada revisi perhitungan yang tepat sebelum difinalisasi.',
            ])
            Finalisasi tetap membutuhkan approval Pimpinan untuk revisi yang tepat; periode Desember sementara diproses dengan tarif bulanan normal.
        </div>
    @else
        <div class="alert alert-warning">
            <strong>Finalisasi masih fail-closed.</strong>
            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                'label' => 'Mode fail-closed',
                'text' => 'Mode fail-closed mengunci tombol Finalisasi produksi sampai seluruh bukti kesiapan pada Gate Produksi diterima dan diaktifkan secara terpisah.',
            ])
            Draft dapat dihitung dan direview. Release gate #54 belum mengaktifkan finalisasi produksi.
        </div>
    @endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="text-uppercase text-info small font-weight-bold">Aturan Perhitungan Aktif</div>
                    <h5 class="mb-1">
                        Gaji pokok dihitung dari menit berbayar
                        @include('Pages.HRD.Payroll.Partials.HelpTip', [
                            'label' => 'Rumus gaji pokok dan menit berbayar',
                            'text' => 'Tarif per jam = Gaji Pokok Bulanan ÷ 160 jam. Menit berbayar mencakup absensi valid, libur nasional, sakit disetujui, cuti berbayar, dan perjalanan dinas disetujui.',
                        ])
                    </h5>
                    <p class="text-muted mb-2">Tarif per jam = gaji pokok bulanan ÷ 160 jam. Menit dibayar berasal dari absensi valid, libur nasional, sakit yang disetujui, cuti berbayar, dan perjalanan dinas yang disetujui.</p>
                    <div class="small text-muted">Periode kerja bulan sebelumnya dibayar setiap tanggal 25 bulan berjalan. Lembur dan klaim dinas masuk setelah memenuhi syarat approval dan cutoff.</div>
                </div>
                <div class="col-md-4 text-md-right mt-3 mt-md-0">
                    <a class="btn btn-outline-info" href="HRD-Payroll-Calendar"><i class="fas fa-calendar-alt mr-1" aria-hidden="true"></i>Kelola Kalender Payroll</a>
                </div>
            </div>
        </div>
    </div>

    @if(!empty($Error))
        <div class="alert alert-danger">{{ $Error }}</div>
    @endif

    <div id="payrollPolicySummary" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>
                Konfigurasi Payroll
                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                    'label' => 'Versi policy payroll',
                    'text' => 'Setiap perubahan policy membuat versi baru yang berlaku sejak tanggal efektif, tanpa mengubah hasil payroll historis yang sudah tersimpan.',
                ])
            </strong>
            <span class="badge badge-{{ !empty($canManagePolicy) ? 'warning' : 'secondary' }}">{{ !empty($canManagePolicy) ? 'Admin dapat mengatur' : 'Read-only' }}</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-6 col-md-4 mb-3">
                    <div class="small text-muted">Policy aktif</div>
                    <strong>{{ $policy->code ?? 'Belum tersedia' }}{{ isset($policy->version) ? ' v' . $policy->version : '' }}</strong>
                    <div class="small text-muted">Efektif {{ $policy->effective_from ?? '-' }}</div>
                </div>
                <div class="col-6 col-md-2 mb-3">
                    <div class="small text-muted">Standar harian</div>
                    <strong>{{ (int) ($schedule['daily_minutes'] ?? 480) / 60 }} Jam</strong>
                    <div class="small text-muted">{{ (int) ($schedule['weekly_days'] ?? 5) }} hari/minggu</div>
                </div>
                <div class="col-6 col-md-2 mb-3">
                    <div class="small text-muted">Target bulanan</div>
                    <strong>{{ number_format((int) ($schedule['monthly_minutes'] ?? 9600), 0, ',', '.') }}</strong>
                    <div class="small text-muted">menit berbayar</div>
                </div>
                <div class="col-6 col-md-2 mb-3">
                    <div class="small text-muted">
                        BPJS
                        @include('Pages.HRD.Payroll.Partials.HelpTip', [
                            'label' => 'Pengaturan BPJS manual',
                            'text' => 'BPJS dicatat manual per karyawan melalui menu Atur Komponen Gaji agar potongan karyawan dan kontribusi perusahaan terpisah jelas.',
                        ])
                    </div>
                    <strong class="text-secondary">Manual per karyawan</strong>
                </div>
                <div class="col-6 col-md-2 mb-3">
                    <div class="small text-muted">
                        PPh21
                        @include('Pages.HRD.Payroll.Partials.HelpTip', [
                            'label' => 'Status PPh21',
                            'text' => 'Jika aktif, PPh21 dihitung mengikuti aturan pajak TER dan PTKP aktif. Periode Desember sementara menggunakan tarif bulanan normal.',
                        ])
                    </div>
                    <strong class="text-{{ !empty($uatPolicy['pph21_enabled']) ? 'success' : 'secondary' }}">{{ !empty($uatPolicy['pph21_enabled']) ? 'Aktif' : 'Nonaktif' }}</strong>
                </div>
            </div>
            <hr>
            <div class="small text-muted">
                Komponen sumber:
                @forelse(($uatPolicy['components'] ?? []) as $component)
                    <span class="badge badge-light mr-1">{{ $component->name }}</span>
                @empty
                    Belum ada komponen
                @endforelse
            </div>
            <div class="mt-3">
                <a class="btn btn-info btn-sm mr-2 mb-1" href="HRD-Payroll-Components"><i class="fas fa-sliders-h mr-1" aria-hidden="true"></i>Atur Komponen Gaji</a>
                @if(!empty($canManagePolicy))
                    <button class="btn btn-outline-primary btn-sm mb-1" data-toggle="modal" data-target="#policyModal" type="button"><i class="fas fa-cog mr-1" aria-hidden="true"></i>Atur Policy</button>
                @endif
            </div>
            <div class="small text-muted mt-2">Perubahan policy menjadi versi baru dan tidak mengubah payroll historis yang sudah tersimpan.</div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <strong>Periode Payroll</strong>
                <span class="d-block small text-muted">Hitung draft terlebih dahulu, tinjau di halaman Review, lalu finalisasi setelah disetujui.</span>
            </div>
        </div>
        <div class="table-responsive">
            <table id="payrollPeriodTable" class="table table-hover mb-0 w-100 tb2">
                <thead class="thead-light">
                    <tr>
                        <th>Kode</th>
                        <th>Periode Kerja</th>
                        <th>Tanggal Bayar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse(($periods ?? []) as $period)
                    @php
                        $periodStatus = strtolower(trim((string) ($period->status ?? '')));
                        $statusMeta = $statusMetaMap[$periodStatus] ?? ['label' => (string) ($period->status ?? '-'), 'badge' => 'badge-secondary'];
                    @endphp
                    <tr>
                        <td class="font-weight-bold">{{ $period->code }}</td>
                        <td>{{ $period->start_date }} s/d {{ $period->end_date }}</td>
                        <td>{{ $period->payment_date }}</td>
                        <td>
                            <span class="badge {{ $statusMeta['badge'] }}" data-period-status="{{ $periodStatus }}">{{ $statusMeta['label'] }}</span>
                        </td>
                        <td>
                            @if(in_array($periodStatus, ['draft', 'calculating', 'review'], true))
                                <button class="btn btn-sm btn-outline-warning calculate-payroll mr-1 mb-1" data-id="{{ $period->id }}" type="button">Hitung Draft</button>
                                @if($periodStatus === 'review' && (!isset($canReview) || !empty($canReview)))
                                    <a class="btn btn-sm btn-outline-info mb-1" href="HRD-Payroll-Review?period_id={{ (int) $period->id }}">Review</a>
                                @endif
                            @elseif($periodStatus === 'pending_approval')
                                @if(!isset($canReview) || !empty($canReview))
                                    <a class="btn btn-sm btn-outline-primary mb-1" href="HRD-Payroll-Review?period_id={{ (int) $period->id }}">Tinjau Persetujuan</a>
                                @else
                                    <span class="text-muted">Menunggu persetujuan</span>
                                @endif
                            @elseif($periodStatus === 'approved' && !$finalizationAllowed)
                                <span class="text-muted">Gate produksi belum aktif</span>
                            @elseif($periodStatus === 'approved' && empty($canFinalize))
                                <span class="text-muted">Permission finalisasi tidak tersedia</span>
                            @elseif($periodStatus === 'approved' && $finalizationAllowed)
                                <button class="btn btn-sm btn-outline-success finalize-payroll" data-id="{{ $period->id }}" type="button">Finalisasi</button>
                            @elseif($periodStatus === 'finalized')
                                <a class="btn btn-sm btn-outline-info mr-1 mb-1" href="HRD-Payroll-Slip?period_id={{ (int) $period->id }}">Lihat Slip</a>
                                @if(!empty($canViewPayments))
                                    <a class="btn btn-sm btn-outline-secondary mb-1" href="HRD-Payroll-Payments?period_id={{ (int) $period->id }}">Pembayaran</a>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">Belum ada periode payroll. Gunakan tombol <strong>Buat Periode Draft</strong> untuk memulai.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="periodModal" tabindex="-1" aria-labelledby="periodModalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="periodForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="periodModalTitle">Buat Periode Payroll Draft</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                    <div class="form-group">
                        <label for="periodCode">Kode Periode</label>
                        <input id="periodCode" class="form-control" name="code" value="{{ $recommendedPeriod['code'] ?? '' }}" placeholder="PAY-2026-08">
                        <small class="form-text text-muted">Boleh dikosongkan untuk dibuat otomatis oleh sistem.</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-12 col-sm-6">
                            <label for="periodStart">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input id="periodStart" class="form-control" type="date" name="start_date" value="{{ $recommendedPeriod['start_date'] ?? '' }}" required>
                        </div>
                        <div class="form-group col-12 col-sm-6">
                            <label for="periodEnd">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input id="periodEnd" class="form-control" type="date" name="end_date" value="{{ $recommendedPeriod['end_date'] ?? '' }}" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-12 col-sm-6">
                            <div class="d-flex align-items-center mb-2">
                                <label class="mb-0" for="periodCutoff">Cutoff Absensi <span class="text-danger">*</span></label>
                                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                    'label' => 'Cutoff absensi',
                                    'text' => 'Batas akhir data absensi, lembur, dan klaim yang otomatis masuk periode ini. Pengajuan setelah cutoff tetap diaudit sebagai lembur terlambat di halaman Review.',
                                ])
                            </div>
                            <input id="periodCutoff" class="form-control" type="date" name="attendance_cutoff" value="{{ $recommendedPeriod['attendance_cutoff'] ?? '' }}" required>
                        </div>
                        <div class="form-group col-12 col-sm-6">
                            <label for="periodPayment">Tanggal Bayar <span class="text-danger">*</span></label>
                            <input id="periodPayment" class="form-control" type="date" name="payment_date" value="{{ $recommendedPeriod['payment_date'] ?? '' }}" required>
                            <small class="form-text text-muted">Gunakan tanggal 25 bulan berikutnya.</small>
                        </div>
                    </div>
                    @if(!empty($recommendedPeriod['payment_is_weekend']))
                        <div class="alert alert-warning small mb-0">Tanggal 25 jatuh pada akhir pekan. Sesuai policy, tanggal pembayaran tetap tanggal 25.</div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-dismiss="modal">Batal</button>
                    <button class="btn btn-info" type="submit">Buat Draft</button>
                </div>
            </form>
        </div>
    </div>

    @if(!empty($canManagePolicy))
        <div class="modal fade" id="policyModal" tabindex="-1" aria-labelledby="policyModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form class="modal-content" id="policyForm" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="policyModalTitle">Policy Payroll Baru</h5>
                        <button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                        <div class="form-group">
                            <label for="policyEffective">Berlaku Mulai <span class="text-danger">*</span></label>
                            <input id="policyEffective" class="form-control" type="date" name="effective_from" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="alert alert-info small">Gaji pokok memakai pembagi tetap 160 jam. Kekurangan jam mengurangi gaji pokok berdasarkan menit berbayar, bukan potongan kekurangan jam terpisah.</div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="policyDailyMinutes">Menit Kerja / Hari</label>
                                <input id="policyDailyMinutes" class="form-control" type="number" name="daily_work_minutes" value="480" min="60" max="1440" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="policyWeeklyDays">Hari Kerja / Minggu</label>
                                <input id="policyWeeklyDays" class="form-control" type="number" name="weekly_work_days" value="5" min="1" max="7" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="policyWeeksPerMonth">Minggu / Bulan</label>
                                <input id="policyWeeksPerMonth" class="form-control" type="number" name="weeks_per_month" value="4" min="1" max="6" required>
                            </div>
                        </div>
                        <div class="alert alert-info small" role="note"><strong>BPJS dicatat manual per karyawan.</strong> Rate, cap, dan status BPJS di policy tidak digunakan untuk perhitungan payroll baru. Tambahkan potongan karyawan atau kontribusi perusahaan melalui komponen dan assignment.</div>
                        <div class="form-group mb-0">
                            <div class="custom-control custom-checkbox">
                                <input id="policyPph21Enabled" class="custom-control-input" type="checkbox" name="pph21_enabled">
                                <label class="custom-control-label" for="policyPph21Enabled">Aktifkan PPh21</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-light" type="button" data-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit">Simpan Policy</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@section('css')
<style>
    #periodModal .modal-dialog, #policyModal .modal-dialog { display: flex; max-height: calc(100% - 1rem); }
    #periodModal .modal-content, #policyModal .modal-content { max-height: calc(100vh - 1rem); overflow: hidden; }
    #periodModal .modal-body, #policyModal .modal-body { overflow-y: auto; }
</style>
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf);
    const message = document.getElementById('payrollMessage');
    function show(type, text) {
        if (window.KjHrisUi) {
            KjHrisUi.setMessage(message, type, text);
        } else {
            message.className = 'alert alert-' + type;
            message.textContent = text;
        }
    }
    async function send(URL, options) {
        const response = await fetch(URL, options);
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload || !payload.status) throw new Error(payload && payload.message ? payload.message : 'Permintaan belum dapat diproses.');
        return payload;
    }
    function busy(button, state) {
        if (button) {
            button.disabled = state;
            button.setAttribute('aria-busy', state ? 'true' : 'false');
        }
    }
    async function refreshAfterSuccess(text, selector) {
        try {
            await KjHrisUi.refreshTable(selector || '#payrollPeriodTable');
            show('success', text);
        } catch (error) {
            show('warning', text + ' ' + error.message);
        }
    }
    function postForm(form, URL, onSuccess) {
        if (form) form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }
            const button = form.querySelector('[type="submit"]');
            busy(button, true);
            const body = new FormData(form);
            body.set('_hrd_csrf', csrf);
            try {
                const result = await send(URL, { method: 'POST', body: body, headers: { Accept: 'application/json' } });
                await onSuccess(result, button);
            } catch (error) {
                show('danger', error.message);
                busy(button, false);
            }
        });
    }
    postForm(document.getElementById('periodForm'), 'HRD-Payroll-Period', async function (result, button) {
        if (window.jQuery) $('#periodModal').modal('hide');
        await refreshAfterSuccess(result.message || 'Periode payroll berhasil dibuat.');
        busy(button, false);
    });
    postForm(document.getElementById('policyForm'), 'HRD-Payroll-Policy', async function (result, button) {
        if (window.jQuery) $('#policyModal').modal('hide');
        try {
            await KjHrisUi.refreshFragment('#payrollPolicySummary');
            show('success', result.message);
        } catch (error) {
            show('warning', (result.message || 'Policy tersimpan.') + ' ' + error.message);
        }
        busy(button, false);
    });
    document.addEventListener('click', async function (event) {
        const button = event.target.closest('.calculate-payroll, .finalize-payroll');
        if (!button) return;
        const finalize = button.matches('.finalize-payroll');
        if (!window.confirm(finalize ? 'Finalisasi payroll dan buat slip immutable?' : 'Hitung ulang payroll draft?')) return;
        busy(button, true);
        const body = new FormData();
        body.set('_hrd_csrf', csrf);
        body.set(finalize ? 'period_id' : 'id', button.dataset.id);
        try {
            const result = await send(finalize ? 'HRD-Payroll-Finalize' : 'HRD-Payroll-Calculate', { method: 'POST', body: body, headers: { Accept: 'application/json' } });
            await refreshAfterSuccess(result.message || 'Payroll berhasil diperbarui.');
        } catch (error) {
            show('danger', error.message);
            busy(button, false);
        }
    });
})();
</script>
@endsection

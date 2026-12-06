@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $calendarRows = $calendarRows ?? [];
    $calendarYear = (int) ($calendarYear ?? date('Y'));
    $policy = $payrollPolicy ?? [];
@endphp
@extends('Layout.html')

@section('css')
<style>
    .payroll-calendar-page .calendar-year-controls { align-items: center; display: flex; gap: .5rem; }
    .payroll-calendar-page .calendar-year-controls .form-control { width: 5.5rem; }
    @media (max-width: 575.98px) {
        .payroll-calendar-page .calendar-year-controls { align-items: stretch; flex-wrap: wrap; margin-top: .75rem; width: 100%; }
        .payroll-calendar-page .calendar-year-controls .form-control { flex: 1 1 8rem; width: auto; }
        .payroll-calendar-page .calendar-year-controls .btn { flex: 0 0 auto; }
        .payroll-calendar-page .card-header > strong { flex: 1 1 100%; }
    }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-admin-page payroll-calendar-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div class="pr-md-3">
            <span class="text-uppercase text-info small font-weight-bold">Payroll · Kalender Kerja</span>
            <h2 class="mb-1">Hari Kerja dan Libur</h2>
            <p class="text-muted mb-0">Payroll menggunakan kalender lokal yang sudah diverifikasi dan tidak mengambil data langsung dari internet saat perhitungan berjalan.</p>
        </div>
        <div class="mt-2 d-flex flex-wrap align-items-center">
            <a class="btn btn-light mr-2 mb-2" href="HRD-Payroll"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Payroll</a>
            @if(!empty($canManagePolicy))
                <button class="btn btn-outline-info mr-2 mb-2" id="syncCalendar" type="button"><i class="fas fa-sync-alt mr-1" aria-hidden="true"></i>Ambil Pembaruan</button>
                <button class="btn btn-info mb-2" data-toggle="modal" data-target="#calendarOverrideModal" type="button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah / Ubah Tanggal</button>
            @endif
        </div>
    </div>

    @include('Pages.HRD.Payroll.Partials.WorkflowStepper', [
        'activeStep' => 1,
        'guideKey' => 'hrd-payroll-calendar',
        'guideLabel' => 'Panduan Kalender Payroll',
        'stepperPermissions' => $stepperPermissions ?? [],
        'hint' => 'Periksa daftar hari libur nasional sebelum menjalankan Hitung Draft agar menit berbayar karyawan akurat.',
    ])

    <div id="calendarMessage" class="alert d-none" role="alert" aria-live="polite"></div>

    <div class="alert alert-info small">
        <strong>
            Aturan aktif:
            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                'label' => 'Perbedaan libur nasional dan cuti bersama',
                'text' => 'Hanya Libur Nasional yang otomatis menambah 480 menit berbayar. Cuti Bersama tidak otomatis berbayar kecuali ditambahkan secara manual oleh Admin dengan alasan tercatat.',
            ])
        </strong>
        Senin–Jumat, 8 jam per hari, 4 minggu per bulan (9.600 menit). Hanya libur nasional yang menambah menit berbayar. Cuti bersama perlu ditinjau sebelum dimasukkan.
        <span class="d-block mt-1">
            Pembaruan online hanya mengisi cache lokal.
            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                'label' => 'Cache lokal kalender payroll',
                'text' => 'Ambil Pembaruan hanya menyalin daftar libur nasional ke database lokal dan tidak menimpa tanggal yang sudah di-override Admin. Perhitungan gaji selalu membaca database lokal.',
            ])
            Admin tetap memeriksa sumber resmi dan dapat memperbaiki tanggal secara manual.
        </span>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <strong id="calendarYearLabel">Kalender {{ $calendarYear }}</strong>
            <form id="calendarYearForm" class="calendar-year-controls mt-2 mt-md-0" method="get" action="HRD-Payroll-Calendar">
                <label class="sr-only" for="calendarYear">Tahun</label>
                <input id="calendarYear" class="form-control form-control-sm mr-2" type="number" name="year" min="2000" max="2100" value="{{ $calendarYear }}">
                <button class="btn btn-sm btn-outline-secondary" type="submit">Tampilkan</button>
            </form>
        </div>
        <div class="table-responsive">
            <table id="payrollCalendarTable" class="table table-hover mb-0 w-100 tb2">
                <thead class="thead-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama</th>
                        <th>Tipe</th>
                        <th>Menit Dibayar</th>
                        <th>Sumber</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($calendarRows as $row)
                    <tr>
                        <td>{{ date('d M Y', strtotime((string) $row->holiday_date)) }}</td>
                        <td>{{ $row->name }}</td>
                        <td>{{ $row->day_type === 'company_workday' ? 'Hari kerja kantor' : 'Libur nasional' }}</td>
                        <td>{{ number_format((int) $row->paid_minutes, 0, ',', '.') }} menit</td>
                        <td><span class="badge badge-light">{{ $row->source ?: 'manual' }}</span></td>
                        <td>
                            @if((int) $row->is_override === 1)
                                <span class="badge badge-warning">Override Admin</span>
                            @else
                                <span class="badge badge-success">Tersedia</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="fas fa-calendar-times fa-2x d-block mb-2" aria-hidden="true"></i>
                            Belum ada data kalender untuk tahun ini. Gunakan <strong>Ambil Pembaruan</strong> atau <strong>Tambah / Ubah Tanggal</strong> secara manual.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="calendarOverrideModal" tabindex="-1" aria-labelledby="calendarOverrideTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="calendarOverrideForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="calendarOverrideTitle">Tambah atau Ubah Tanggal</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                    <div class="form-group">
                        <label for="overrideDate">Tanggal <span class="text-danger">*</span></label>
                        <input id="overrideDate" class="form-control" type="date" name="holiday_date" required>
                        <div class="invalid-feedback">Tanggal wajib diisi.</div>
                    </div>
                    <div class="form-group">
                        <div class="d-flex align-items-center mb-2">
                            <label class="mb-0" for="overrideType">Tipe Kalender</label>
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Tipe kalender payroll',
                                'text' => 'Libur nasional memberi menit berbayar (default 480 menit). Pilih Hari kerja kantor (0 menit) jika tanggal tersebut diperlakukan sebagai hari kerja normal.',
                            ])
                        </div>
                        <select id="overrideType" class="form-control" name="day_type">
                            <option value="national_holiday">Libur nasional (tetap dibayar)</option>
                            <option value="company_workday">Hari kerja kantor</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="overrideName">Nama Tanggal <span class="text-danger">*</span></label>
                        <input id="overrideName" class="form-control" name="name" maxlength="160" required placeholder="Contoh: Libur nasional pengganti">
                        <div class="invalid-feedback">Nama tanggal wajib diisi.</div>
                    </div>
                    <div class="form-group">
                        <label for="overrideMinutes">Menit Dibayar</label>
                        <input id="overrideMinutes" class="form-control" type="number" name="paid_minutes" min="0" max="1440" value="480">
                        <small class="form-text text-muted">Untuk hari kerja kantor gunakan 0; libur nasional biasanya 480 menit (8 jam).</small>
                    </div>
                    <div class="form-group mb-0">
                        <label for="overrideReason">Alasan Perubahan <span class="text-danger">*</span></label>
                        <textarea id="overrideReason" class="form-control" name="override_reason" rows="3" maxlength="255" required placeholder="Contoh: Koreksi berdasarkan Surat Keputusan terbaru"></textarea>
                        <div class="invalid-feedback">Alasan wajib diisi agar perubahan dapat ditelusuri.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-dismiss="modal">Batal</button>
                    <button class="btn btn-info" type="submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf);
    const message = document.getElementById('calendarMessage');
    const syncButton = document.getElementById('syncCalendar');
    const form = document.getElementById('calendarOverrideForm');
    const yearForm = document.getElementById('calendarYearForm');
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
    function busy(button, state) { if (button) { button.disabled = state; button.setAttribute('aria-busy', state ? 'true' : 'false'); } }
    if (yearForm) yearForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!yearForm.checkValidity()) { yearForm.classList.add('was-validated'); return; }
        const button = yearForm.querySelector('[type="submit"]');
        busy(button, true);
        const year = yearForm.querySelector('[name="year"]').value;
        const query = new URLSearchParams(new FormData(yearForm));
        try {
            await KjHrisUi.refreshTable('#payrollCalendarTable', 'HRD-Payroll-Calendar?' + query.toString());
            document.getElementById('calendarYearLabel').textContent = 'Kalender ' + year;
            show('success', 'Kalender tahun ' + year + ' ditampilkan.');
            busy(button, false);
        } catch (error) { show('danger', error.message); busy(button, false); }
    });
    if (syncButton) syncButton.addEventListener('click', async function () {
        if (!window.confirm('Ambil daftar libur dari sumber yang dikonfigurasi? Tanggal yang sudah di-override tidak akan ditimpa.')) return;
        busy(syncButton, true);
        const body = new FormData(); body.set('_hrd_csrf', csrf); body.set('year', String({{ $calendarYear }}));
        try {
            const result = await send('HRD-Payroll-Calendar-Sync', { method: 'POST', body: body, headers: { Accept: 'application/json' } });
            try { await KjHrisUi.refreshTable('#payrollCalendarTable'); show('success', result.message + ' Kalender diperbarui.'); }
            catch (error) { show('warning', result.message + ' ' + error.message); }
            busy(syncButton, false);
        } catch (error) { show('danger', error.message); busy(syncButton, false); }
    });
    if (form) form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!form.checkValidity()) { form.classList.add('was-validated'); return; }
        const submit = form.querySelector('[type="submit"]'); busy(submit, true);
        const body = new FormData(form); body.set('_hrd_csrf', csrf);
        try {
            const result = await send('HRD-Payroll-Calendar-Override', { method: 'POST', body: body, headers: { Accept: 'application/json' } });
            if (window.jQuery) $('#calendarOverrideModal').modal('hide');
            form.reset();
            form.classList.remove('was-validated');
            try { await KjHrisUi.refreshTable('#payrollCalendarTable'); show('success', result.message); }
            catch (error) { show('warning', result.message + ' ' + error.message); }
            busy(submit, false);
        } catch (error) { show('danger', error.message); busy(submit, false); }
    });
    const type = document.getElementById('overrideType');
    const minutes = document.getElementById('overrideMinutes');
    if (type && minutes) type.addEventListener('change', () => { minutes.value = type.value === 'company_workday' ? '0' : '480'; });
}());
</script>
@endsection

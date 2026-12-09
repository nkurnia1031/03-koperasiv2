@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $overtime = $overtime ?? [];
    $justifications = $overtime['justifications'] ?? [];
@endphp
@extends('Layout.html')
@section('isi')
<div class="kj-page hrd-employee-page">
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span>
        <h2 class="mb-1">Lembur</h2>
            <p class="text-muted mb-0">Ajukan lembur berdasarkan tanggal dan interval kerja. Persetujuan berjenjang: <strong>1. Manager SDM &rarr; 2. Bendahara (I/II) &rarr; 3. Ketua / Admin</strong>.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center mt-2" style="gap:.5rem;">
        <a href="HRD-Guide-Detail?key=hrd-overtime" class="btn btn-light border"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Lembur</a>
        <button data-tour-action="create" class="btn btn-info" data-toggle="modal" data-target="#overtimeModal">
            <i class="fas fa-plus mr-1"></i>Ajukan lembur
        </button>
    </div>
</div>

<div id="overtimeMessage" class="alert d-none"></div>

@if(empty($overtime['employee']) && empty($overtime['Employee']))
    <div class="alert alert-warning">Profil karyawan aktif belum tersedia.</div>
@else
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white"><strong>Riwayat pengajuan</strong></div>
        <div class="table-responsive">
            <table id="overtimeRequestTable" class="table table-hover mb-0 w-100 js-hrd-datatable">
                <thead class="thead-light">
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Total Jam</th>
                        <th>Jam mulai lembur</th>
                        <th>Jam selesai lembur</th>
                        <th>Status &amp; Tahap Persetujuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse(($overtime['requests'] ?? []) as $item)
                    @php
                        $statusCode = (string) ($item->status ?? '');
                        $statusBadge = match ($statusCode) {
                            'approved', 'payroll_locked' => ['badge-success', $statusCode === 'payroll_locked' ? 'Terkunci Payroll' : 'Disetujui'],
                            'rejected' => ['badge-danger', 'Ditolak'],
                            'returned' => ['badge-warning', 'Dikembalikan'],
                            'cancelled' => ['badge-secondary', 'Dibatalkan'],
                            'in_approval', 'submitted', 'pending_approval' => ['badge-info', 'Menunggu Persetujuan'],
                            default => ['badge-light', $statusCode !== '' ? $statusCode : '-'],
                        };
                        $stepNo = (int) ($item->current_sequence ?? 0);
                        $totalSteps = (int) ($item->approval_total_steps ?? 0);
                        $stepLabel = trim((string) ($item->approval_step_label ?? ''));
                    @endphp
                    <tr>
                        <td>{{ $item->request_number }}</td>
                        <td>{{ date('d M Y', strtotime($item->work_date)) }}</td>
                        <td>{{ number_format((float)($item->eligible_minutes ?? $item->actual_minutes ?? 0) / 60, 2, ',', '.') }} Jam</td>
                        <td>{{ date('H:i', strtotime($item->planned_start)) }}</td>
                        <td>{{ date('H:i', strtotime($item->planned_end)) }}</td>
                        <td>
                            <span class="badge {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                            @if(in_array($statusCode, ['submitted', 'in_approval', 'pending_approval'], true) && $stepNo > 0)
                                <small class="d-block text-muted mt-1">Tahap {{ $stepNo }}/{{ $totalSteps > 0 ? $totalSteps : 3 }}{{ $stepLabel !== '' ? ' · ' . $stepLabel : '' }}</small>
                            @endif
                        </td>
                        <td>
                            @if(!empty($item->can_edit))
                                <button type="button" class="btn btn-sm btn-outline-info edit-overtime mr-1" data-toggle="modal" data-target="#overtimeModal" data-id="{{ $item->id }}" data-date="{{ $item->work_date }}" data-start="{{ date('H:i', strtotime($item->planned_start)) }}" data-end="{{ date('H:i', strtotime($item->planned_end)) }}" data-project="{{ htmlspecialchars((string) ($item->project ?? ''), ENT_QUOTES, 'UTF-8') }}" data-justifications="{{ htmlspecialchars((string) ($item->justification_codes ?? '[]'), ENT_QUOTES, 'UTF-8') }}">Edit</button>
                                <button class="btn btn-sm btn-outline-danger cancel-overtime" data-id="{{ $item->id }}">Batalkan</button>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan lembur.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="modal fade" id="overtimeModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="overtimeForm">
            <div class="modal-header">
                <h5 class="modal-title">Ajukan lembur</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <div class="alert alert-info small">Bukti absensi pada tanggal yang dipilih bersifat opsional. Total jam dihitung dari interval lembur yang Anda isi.</div>
                <div class="form-group">
                    <label>Tanggal kerja <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" name="work_date" required>
                    <small class="text-muted">Jika tersedia, absensi pada tanggal yang sama akan disimpan sebagai referensi.</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Jam mulai lembur <span class="text-danger">*</span></label>
                        <input class="form-control" type="time" name="planned_start" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Jam selesai lembur <span class="text-danger">*</span></label>
                        <input class="form-control" type="time" name="planned_end" required>
                    </div>
                </div>
                <div id="overtimeDuration" class="small text-muted mb-3" role="status" aria-live="polite">Isi jam mulai dan selesai untuk melihat durasi.</div>
                <div class="form-group">
                    <label>Jenis pekerjaan</label>
                    <input class="form-control" name="project" maxlength="160" placeholder="Contoh: Penginputan payroll akhir bulan">
                </div>
                <div class="form-group">
                    <label>Justifikasi <span class="text-danger">*</span></label>
                    @forelse($justifications as $justification)
                        <div class="custom-control custom-checkbox mb-1"><input class="custom-control-input Overtime-justification" type="checkbox" id="justification{{ $justification->id }}" name="justifications[]" value="{{ $justification->code }}"><label class="custom-control-label" for="justification{{ $justification->id }}">{{ $justification->label }}</label></div>
                    @empty
                        <div class="text-danger small">Justifikasi belum diatur oleh admin HRD.</div>
                    @endforelse
                    <div class="invalid-feedback d-block" id="justificationError"></div>
                </div>
                <small class="text-muted d-block mt-2">Absensi bersifat referensi; total jam mengikuti interval di atas dan aturan lembur aktif.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button class="btn btn-info" type="submit">Kirim pengajuan</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection

@section('js')
<script>
(function(){document.addEventListener('click',function(event){if(event.target.closest('.edit-overtime')){const button=document.querySelector('#overtimeForm button[type="submit"]');if(button)button.textContent='Simpan perubahan';}});}());
</script>
<script>
(function(){
    const csrf = @json($csrf);
    const message = document.getElementById('overtimeMessage');
    function show(type, text){message.className='alert alert-'+type;message.textContent=text;}
    async function send(URL, options){
        const response = await fetch(URL, options);
        const payload = await response.json();
        if(!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.');
        return payload;
    }

    document.getElementById('overtimeForm').addEventListener('submit', async event => {
        event.preventDefault();
        if (!event.target.checkValidity()) { event.target.reportValidity(); return; }
        const button = event.target.querySelector('button[type="submit"]');
        if (!event.target.querySelector('.Overtime-justification:checked')) { document.getElementById('justificationError').textContent = 'Pilih minimal satu Justifikasi.'; return; }
        button.disabled = true;
        try {
            const data = new FormData(event.target);
            data.set('_hrd_csrf', csrf);
            await send('HRD-Overtime-Submit', {method:'POST', body:data, headers:{Accept:'application/json'}});
            show('success', 'pengajuan lembur dikirim.');
            await KjHrisUi.refreshTable('#overtimeRequestTable'); $('#overtimeModal').modal('hide'); event.target.reset();
        } catch(Error) {
            show('danger', Error.message);
            button.disabled = false;
        }
    });

    document.addEventListener('click', async event => {
        const button = event.target.closest('.cancel-overtime');
        if (!button || button.disabled || !confirm('Batalkan pengajuan lembur ini?')) return;
        button.disabled = true;
        const data = new FormData();
        data.set('_hrd_csrf', csrf);
        data.set('id', button.dataset.id);
        try {
            await send('HRD-Overtime-Cancel', {method:'POST', body:data, headers:{Accept:'application/json'}});
            await KjHrisUi.refreshTable('#overtimeRequestTable');
            show('success', 'Pengajuan lembur berhasil dibatalkan.');
        } catch(Error) {
            show('danger', Error.message);
            button.disabled = false;
        }
    });
    if (window.jQuery && $.fn.dataTable) KjHrisUi.initDataTable('#overtimeRequestTable');
})();
</script>
<script>
(function(){
    const csrf=@json($csrf),form=document.getElementById('overtimeForm'),message=document.getElementById('overtimeMessage');
    const duration=document.getElementById('overtimeDuration');
    function updateDuration(){
        const startValue=form.elements.planned_start.value,endValue=form.elements.planned_end.value;
        const parseTime=value=>{const match=/^(\d{2}):(\d{2})$/.exec(value);return match?Number(match[1])*60+Number(match[2]):null;};
        const start=parseTime(startValue),end=parseTime(endValue);
        form.elements.planned_end.setCustomValidity('');
        form.elements.planned_end.removeAttribute('aria-invalid');
        if(start===null||end===null){duration.className='small text-muted mb-3';duration.textContent=startValue||endValue?'Lengkapi jam mulai dan selesai untuk melihat durasi.':'Isi jam mulai dan selesai untuk melihat durasi.';return;}
        if(end<=start){duration.className='small text-danger mb-3';duration.textContent='Jam selesai harus setelah jam mulai.';form.elements.planned_end.setAttribute('aria-invalid','true');form.elements.planned_end.setCustomValidity('Jam selesai harus setelah jam mulai.');return;}
        const minutes=end-start,hours=Math.floor(minutes/60),remaining=minutes%60,parts=[];
        if(hours>0)parts.push(hours+' jam');if(remaining>0)parts.push(remaining+' menit');
        duration.className='small text-info font-weight-bold mb-3';duration.textContent='Anda lembur selama '+parts.join(' ')+'.';
    }
    form.addEventListener('input',updateDuration);form.addEventListener('change',updateDuration);updateDuration();
    function reset(){form.dataset.editId='';form.reset();document.querySelectorAll('.Overtime-justification').forEach(function(input){input.checked=false;});const title=form.querySelector('.modal-title');if(title)title.textContent='Ajukan lembur';updateDuration();}
    document.addEventListener('click',function(event){const button=event.target.closest('.edit-overtime');if(!button)return;form.dataset.editId=button.dataset.id;form.elements.work_date.value=button.dataset.date;form.elements.planned_start.value=button.dataset.start;form.elements.planned_end.value=button.dataset.end;form.elements.project.value=button.dataset.project;let codes=[];try{codes=JSON.parse(button.dataset.justifications||'[]');}catch(error){}document.querySelectorAll('.Overtime-justification').forEach(function(input){input.checked=codes.includes(input.value);});const title=form.querySelector('.modal-title');if(title)title.textContent='Edit lembur';updateDuration();});
    document.addEventListener('submit',async function(event){if(event.target!==form||!form.dataset.editId)return;event.preventDefault();event.stopImmediatePropagation();if(!form.checkValidity())return;const data=new FormData(form),button=form.querySelector('[type="submit"]');button.disabled=true;data.set('_hrd_csrf',csrf);data.set('request_id',form.dataset.editId);try{const response=await fetch('HRD-Overtime-Update',{method:'POST',body:data,headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Perubahan belum dapat disimpan.');$('#overtimeModal').modal('hide');await KjHrisUi.refreshTable('#overtimeRequestTable');message.className='alert alert-success';message.textContent=payload.message||'Perubahan lembur berhasil disimpan.';}catch(error){message.className='alert alert-danger';message.textContent=error.message;}finally{button.disabled=false;}},true);
    if(window.jQuery)$('#overtimeModal').on('hidden.bs.modal',reset);
}());
</script>
@endsection

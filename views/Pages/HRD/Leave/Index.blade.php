@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $leave = $leave ?? [];
    $types = $leave['types'] ?? [];
    $permissions = $leave['permissions'] ?? [];
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-employee-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span>
            <h2 class="mb-1">Cuti dan Izin</h2>
            <p class="text-muted mb-0">Ajukan ketidakhadiran, keterlambatan, atau pulang cepat dengan status approval yang jelas.</p>
        </div>
        <div class="mt-2">
            <button data-tour-action="create" class="btn btn-outline-info mr-1" data-toggle="modal" data-target="#permissionModal"><i class="fas fa-clock mr-1"></i>Ajukan Izin</button>
            <button class="btn btn-info" data-toggle="modal" data-target="#leaveModal"><i class="fas fa-calendar-plus mr-1"></i>Ajukan Cuti</button>
        </div>
    </div>

    <div id="leaveMessage" class="alert d-none" role="alert" aria-live="polite"></div>
    @if(empty($leave['employee']))
        <div class="alert alert-warning">Profil karyawan aktif belum tersedia.</div>
    @else
        <div class="row mb-4">
            @forelse(($leave['balances'] ?? []) as $balance)
                <div class="col-md-4 mb-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <div class="text-muted small">{{ $balance->type_name }}</div>
                            <div class="h4 mb-1">{{ number_format((float)$balance->opening + (float)$balance->earned + (float)$balance->adjusted - (float)$balance->used - (float)$balance->reserved, 2, ',', '.') }} hari</div>
                            <small class="text-muted">Saldo tersedia setelah reservasi</small>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="alert alert-info">Saldo cuti belum dibuat. Saldo akan dibuat saat pengajuan pertama sesuai kebijakan aktif.</div></div>
            @endforelse
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Riwayat Cuti</strong><span class="text-muted small">Hari kerja dihitung server</span></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light"><tr><th>Jenis</th><th>Tanggal</th><th>Hari</th><th>Status</th><th>Lampiran</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse(($leave['requests'] ?? []) as $item)
                        <tr><td>{{ $item->type_name }}</td><td>{{ date('d M Y', strtotime($item->start_date)) }} - {{ date('d M Y', strtotime($item->end_date)) }}</td><td>{{ $item->requested_days }}</td><td><span class="badge badge-info">{{ $item->status }}</span></td><td>{{ empty($item->attachment_path) ? '—' : 'Ada' }}</td><td>@if(in_array($item->status, ['submitted', 'in_progress'], true))<button class="btn btn-sm btn-outline-danger cancel-request" data-kind="leave" data-id="{{ $item->id }}">Batalkan</button>@else — @endif</td></tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan cuti.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Riwayat Izin</strong><span class="text-muted small">Approval Manager</span></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light"><tr><th>Jenis</th><th>Tanggal</th><th>Waktu</th><th>Status</th><th>Lampiran</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse($permissions as $item)
                        <tr><td>{{ ['late'=>'Terlambat','early'=>'Pulang cepat','early_leave'=>'Pulang cepat','absent'=>'Tidak masuk'][$item->kind] ?? $item->kind }}</td><td>{{ date('d M Y', strtotime($item->permission_date)) }}</td><td>{{ $item->start_at ? date('H:i', strtotime($item->start_at)) : '—' }}{{ $item->end_at ? ' - '.date('H:i', strtotime($item->end_at)) : '' }}</td><td><span class="badge badge-info">{{ $item->status }}</span></td><td>{{ empty($item->attachment_path) ? '—' : 'Ada' }}</td><td>@if(in_array($item->status, ['submitted', 'in_progress'], true))<button class="btn btn-sm btn-outline-danger cancel-request" data-kind="permission" data-id="{{ $item->id }}">Batalkan</button>@else — @endif</td></tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan izin.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="modal fade" id="leaveModal" tabindex="-1" aria-labelledby="leaveModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <form class="modal-content" id="leaveForm" enctype="multipart/form-data" novalidate>
                <div class="modal-header"><h5 class="modal-title" id="leaveModalTitle">Ajukan Cuti</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                    <div class="form-group"><label for="leaveType">Jenis cuti</label><select class="form-control" id="leaveType" name="leave_type" required>@foreach($types as $type)<option value="{{ $type->code }}" data-requires-attachment="{{ (int)$type->requires_attachment }}">{{ $type->name }}</option>@endforeach</select><div class="invalid-feedback">Pilih jenis cuti.</div></div>
                    <div class="form-row"><div class="form-group col-md-6"><label for="leaveStartDate">Mulai</label><input class="form-control" id="leaveStartDate" type="date" name="start_date" required aria-describedby="leaveStartError"><div class="invalid-feedback" id="leaveStartError">Isi tanggal mulai.</div></div><div class="form-group col-md-6"><label for="leaveEndDate">Selesai</label><input class="form-control" id="leaveEndDate" type="date" name="end_date" required aria-describedby="leaveEndError"><div class="invalid-feedback" id="leaveEndError">Isi tanggal selesai setelah tanggal mulai.</div></div></div>
                    <div class="form-group"><label for="leaveReason">Alasan</label><textarea class="form-control" id="leaveReason" name="reason" rows="3" required aria-describedby="leaveReasonError"></textarea><div class="invalid-feedback" id="leaveReasonError">Alasan cuti wajib diisi.</div></div>
                    <div class="form-group"><label for="leaveAttachment">Lampiran <span class="text-muted small" id="leaveAttachmentHint">(opsional)</span></label><input class="form-control-file" id="leaveAttachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="leaveAttachmentHelp"><small class="form-text text-muted" id="leaveAttachmentHelp">PDF, JPG, JPEG, atau PNG maksimal 5 MB.</small></div>
                    <div class="border rounded bg-light p-3 d-none" id="leavePreview" aria-live="polite"><div class="font-weight-bold mb-2">Estimasi pengajuan</div><div class="row small"><div class="col-4"><span class="text-muted d-block">Hari kerja</span><strong id="previewDays">—</strong></div><div class="col-4"><span class="text-muted d-block">Saldo tersedia</span><strong id="previewBalance">—</strong></div><div class="col-4"><span class="text-muted d-block">Sisa</span><strong id="previewRemaining">—</strong></div></div><div class="small text-muted mt-2" id="previewMessage">Hasil akhir tetap divalidasi server.</div></div>
                    <small class="text-muted">Hasil adalah estimasi. Pengajuan menjadi reservasi saldo dan menunggu approval Manager.</small>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit" id="leaveSubmitButton">Kirim Pengajuan</button></div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="permissionModal" tabindex="-1" aria-labelledby="permissionModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <form class="modal-content" id="permissionForm" enctype="multipart/form-data" novalidate>
                <div class="modal-header"><h5 class="modal-title" id="permissionModalTitle">Ajukan Izin</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                    <div class="form-group"><label for="permissionKind">Jenis izin</label><select class="form-control" id="permissionKind" name="kind" required><option value="late">Terlambat</option><option value="early_leave">Pulang cepat</option><option value="absent">Tidak masuk</option></select><div class="invalid-feedback">Pilih jenis izin.</div></div>
                    <div class="form-group"><label for="permissionDate">Tanggal</label><input class="form-control" id="permissionDate" type="date" name="permission_date" required><div class="invalid-feedback">Isi tanggal izin.</div></div>
                    <div class="form-group permission-late"><label for="permissionStart">Jam datang aktual</label><input class="form-control" id="permissionStart" type="datetime-local" name="start_at"><small class="form-text text-muted">Isi untuk izin terlambat.</small></div>
                    <div class="form-group permission-early d-none"><label for="permissionEnd">Jam pulang aktual</label><input class="form-control" id="permissionEnd" type="datetime-local" name="end_at"><small class="form-text text-muted">Isi untuk izin pulang cepat.</small></div>
                    <div class="form-group"><label for="permissionReason">Alasan</label><textarea class="form-control" id="permissionReason" name="permission_reason" rows="3" required></textarea><div class="invalid-feedback">Alasan izin wajib diisi.</div></div>
                    <div class="form-group"><label for="permissionAttachment">Lampiran <span class="text-muted small">(opsional)</span></label><input class="form-control-file" id="permissionAttachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"><small class="form-text text-muted">PDF, JPG, JPEG, atau PNG maksimal 5 MB.</small></div>
                    <small class="text-muted">Pengajuan izin dikirim ke approval Manager. Jangan unggah dokumen yang tidak diperlukan.</small>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit" id="permissionSubmitButton">Kirim Pengajuan</button></div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
(function(){
    const csrf=@json($csrf), message=document.getElementById('leaveMessage'), leaveForm=document.getElementById('leaveForm'), permissionForm=document.getElementById('permissionForm');
    const start=leaveForm?.elements.start_date, end=leaveForm?.elements.end_date, leaveType=leaveForm?.elements.leave_type, preview=document.getElementById('leavePreview');
    function show(type,text){if(!message)return;message.className='alert alert-'+type;message.textContent=text;message.classList.remove('d-none');}
    async function send(url, options){const response=await fetch(url,options), payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Permintaan belum dapat diproses.');return payload;}
    function validateRange(){if(!start||!end)return false;end.setCustomValidity('');if(start.value&&end.value&&end.value<start.value){end.setCustomValidity('Tanggal selesai harus sama atau setelah tanggal mulai.');return false;}return true;}
    function setPreview(payload){const data=payload?.data||{};preview?.classList.remove('d-none');document.getElementById('previewDays').textContent=(data.working_days??'—')+' hari';document.getElementById('previewBalance').textContent=data.deducts_balance?(data.balance_available===null?'—':Number(data.balance_available).toLocaleString('id-ID')+' hari'):'Tidak dipotong';document.getElementById('previewRemaining').textContent=data.deducts_balance&&data.balance_after_request!==null?Number(data.balance_after_request).toLocaleString('id-ID')+' hari':'—';document.getElementById('previewMessage').textContent=data.policy_available?'Estimasi belum menggantikan validasi saldo saat dikirim.':'Kebijakan saldo belum tersedia untuk jenis cuti ini.';}
    let previewTimer;
    async function loadPreview(){if(!leaveType?.value||!start?.value||!end?.value||!validateRange()){preview?.classList.add('d-none');return;}clearTimeout(previewTimer);previewTimer=setTimeout(async()=>{try{const query=new URLSearchParams({leave_type:leaveType.value,start_date:start.value,end_date:end.value});setPreview(await send('HRD-Leave-Preview-Api?'+query.toString(),{headers:{Accept:'application/json'}}));}catch(error){preview?.classList.remove('d-none');document.getElementById('previewMessage').textContent=error.message;}},180);}
    if(leaveForm){const attachment=leaveForm.elements.attachment, hint=document.getElementById('leaveAttachmentHint');function syncAttachment(){const required=leaveType.selectedOptions[0]?.dataset.requiresAttachment==='1';attachment.required=required;hint.textContent=required?'(wajib untuk jenis ini)':'(opsional)';}leaveType.addEventListener('change',()=>{syncAttachment();loadPreview();});start.addEventListener('change',()=>{end.min=start.value||'';validateRange();loadPreview();});end.addEventListener('change',()=>{validateRange();loadPreview();});syncAttachment();leaveForm.addEventListener('submit',async e=>{e.preventDefault();const valid=validateRange();leaveForm.classList.add('was-validated');if(!valid||!leaveForm.checkValidity())return;const button=document.getElementById('leaveSubmitButton');button.disabled=true;button.textContent='Mengirim...';try{const data=new FormData(leaveForm);data.set('_hrd_csrf',csrf);await send('HRD-Leave-Submit',{method:'POST',body:data,headers:{Accept:'application/json'}});show('success','Pengajuan cuti berhasil dikirim untuk approval.');setTimeout(()=>location.reload(),700);}catch(error){show('danger',error.message);}finally{button.disabled=false;button.textContent='Kirim Pengajuan';}});}
    if(permissionForm){const kind=permissionForm.elements.kind, late=permissionForm.elements.start_at, early=permissionForm.elements.end_at;function syncKind(){const isLate=kind.value==='late',isEarly=kind.value==='early_leave';document.querySelector('.permission-late')?.classList.toggle('d-none',!isLate);document.querySelector('.permission-early')?.classList.toggle('d-none',!isEarly);late.required=isLate;early.required=isEarly;if(!isLate)late.value='';if(!isEarly)early.value='';}kind.addEventListener('change',syncKind);syncKind();permissionForm.addEventListener('submit',async e=>{e.preventDefault();permissionForm.classList.add('was-validated');if(!permissionForm.checkValidity())return;const button=document.getElementById('permissionSubmitButton');button.disabled=true;button.textContent='Mengirim...';try{const data=new FormData(permissionForm);data.set('_hrd_csrf',csrf);await send('HRD-Permission-Submit',{method:'POST',body:data,headers:{Accept:'application/json'}});show('success','Pengajuan izin berhasil dikirim untuk approval.');setTimeout(()=>location.reload(),700);}catch(error){show('danger',error.message);}finally{button.disabled=false;button.textContent='Kirim Pengajuan';}});}
    document.querySelectorAll('.cancel-request').forEach(button=>button.addEventListener('click',async()=>{if(!confirm('Batalkan pengajuan ini?'))return;const data=new FormData();data.set('_hrd_csrf',csrf);data.set('id',button.dataset.id);const endpoint=button.dataset.kind==='permission'?'HRD-Permission-Cancel':'HRD-Leave-Cancel';try{await send(endpoint,{method:'POST',body:data,headers:{Accept:'application/json'}});location.reload();}catch(error){show('danger',error.message);}}));
})();
</script>
@endsection

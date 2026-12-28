@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $management = $leave_management ?? [];
    $rows = $management['rows'] ?? [];
    $policy = $management['annual_policy'] ?? null;
    $canManageLeaveTypes = !empty($can_manage_leave_types);
    $leaveTypes = $leave_types ?? [];
@endphp
@extends('Layout.html')
@section('isi')
<div class="kj-page hrd-admin-page">
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><div><span class="text-uppercase text-info small font-weight-bold">HRD / Cuti &amp; Izin</span><h2 class="mb-1">Manajemen Cuti &amp; Izin</h2><p class="text-muted mb-0">Atur batas cuti tahunan dan validasi pengajuan oleh Admin atau Ketua.</p></div><a class="btn btn-light border btn-sm mt-2 mt-md-0" href="HRD-Guide-Detail?key=hrd-leave"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Cuti &amp; Izin</a></div>
<div id="leaveManagementMessage" class="alert d-none" role="alert" aria-live="polite"></div>

<div class="card shadow-sm border-0 mb-4"><div class="card-body d-flex flex-wrap justify-content-between align-items-center"><div><strong>Batas cuti tahunan</strong><div class="small text-muted">Berlaku untuk kebijakan baru mulai tanggal yang dipilih.</div></div><form id="annualPolicyForm" class="form-inline mt-3 mt-md-0"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><label class="mr-2" for="annualEntitlement">Hari per tahun</label><input id="annualEntitlement" class="form-control mr-2" type="number" name="entitlement_days" min="0" max="365" step="0.5" value="{{ $policy->entitlement_days ?? 12 }}" required><label class="mr-2" for="annualEffective">Mulai</label><input id="annualEffective" class="form-control mr-2" type="date" name="effective_from" value="{{ $policy->effective_from ?? date('Y-01-01') }}" required><button class="btn btn-outline-info" type="submit">Simpan batas</button></form></div></div>

@if($canManageLeaveTypes)
<div class="card shadow-sm border-0 mb-4" id="leaveTypesMasterCard">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <strong>Master Jenis Cuti</strong>
            <div class="small text-muted">Kelola status berbayar (Menit dibayar), potong saldo, kewajiban lampiran, dan status aktif. Semua perubahan dicatat ke audit log.</div>
        </div>
        <button type="button" class="btn btn-sm btn-info mt-2 mt-md-0" id="addLeaveTypeButton" data-toggle="modal" data-target="#leaveTypeModal">Tambah jenis cuti</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 w-100" id="leaveTypesTable">
            <thead class="thead-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Kuota Default</th>
                    <th>Payroll</th>
                    <th>Potong Saldo</th>
                    <th>Wajib Lampiran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($leaveTypes as $lt)
                <tr data-leave-type-id="{{ (int) $lt['id'] }}">
                    <td><code>{{ $lt['code'] }}</code></td>
                    <td>{{ $lt['name'] }}</td>
                    <td class="text-capitalize">{{ $lt['category'] }}</td>
                    <td>{{ number_format((float) $lt['default_days'], (float) $lt['default_days'] != floor((float) $lt['default_days']) ? 2 : 0, ',', '.') }} Hari</td>
                    <td><span class="badge {{ (int) $lt['is_paid'] === 1 ? 'badge-success' : 'badge-secondary' }}">{{ (int) $lt['is_paid'] === 1 ? 'Berbayar' : 'Tidak berbayar' }}</span></td>
                    <td>{{ (int) $lt['deducts_balance'] === 1 ? 'Ya' : 'Tidak' }}</td>
                    <td>{{ (int) $lt['requires_attachment'] === 1 ? 'Wajib' : 'Opsional' }}</td>
                    <td><span class="badge {{ (int) $lt['active'] === 1 ? 'badge-info' : 'badge-light border text-muted' }}">{{ (int) $lt['active'] === 1 ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-info edit-leave-type mr-1" data-type="{{ htmlspecialchars((string) json_encode($lt, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}">Edit</button>
                        <button type="button" class="btn btn-sm {{ (int) $lt['active'] === 1 ? 'btn-outline-secondary' : 'btn-outline-success' }} toggle-leave-type" data-id="{{ (int) $lt['id'] }}" data-next-active="{{ (int) $lt['active'] === 1 ? '0' : '1' }}">{{ (int) $lt['active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-3">Belum ada master jenis cuti.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card shadow-sm border-0 mb-4"><div class="card-body"><form id="leaveMonthForm" method="GET" action="" class="form-inline"><label class="mr-2" for="leaveMonth">Bulan pengajuan:</label><input id="leaveMonth" type="month" name="month" value="{{ $management['month'] ?? date('Y-m') }}" class="form-control mr-2" required><button type="submit" class="btn btn-info">Tampilkan</button></form></div></div>

<div class="card shadow-sm border-0"><div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center"><strong>Daftar pengajuan</strong><span class="text-muted small">Status approved pada izin menjadi justifikasi payroll; status rejected tidak menambah menit dibayar.</span></div><div class="card-body border-bottom py-2"><div class="form-inline"><div class="custom-control custom-checkbox mr-3"><input class="custom-control-input" type="checkbox" id="selectAllLeave"><label class="custom-control-label" for="selectAllLeave">Pilih semua</label></div><select id="bulkLeaveDecision" class="form-control form-control-sm mr-2"><option value="approved">Setujui</option><option value="rejected">Tolak / tidak valid</option><option value="returned">Kembalikan</option></select><button id="bulkLeaveButton" class="btn btn-sm btn-info" type="button">Proses pilihan</button></div></div><div class="table-responsive"><table class="table table-hover mb-0 w-100 js-hrd-datatable" id="leaveManagementTable"><thead class="thead-light"><tr><th></th><th>Jenis</th><th>Karyawan</th><th>Tanggal</th><th>Jumlah</th><th>Alasan</th><th>Status</th><th>Payroll</th><th>Langkah</th><th>Aksi</th></tr></thead><tbody>
@forelse($rows as $item)
    @php
        $active = in_array($item->status, ['submitted','in_progress'], true) && !empty($item->approval_request_id);
        $amount = $item->amount;
        $amountUnit = $item->amount_unit ?? ($item->request_type === 'leave' ? 'Hari' : 'Jam');
        $amountDecimals = $amount !== null && (float) $amount != floor((float) $amount) ? 2 : 0;
    @endphp
    <tr>
        <td>@if($active)<input class="leave-select" type="checkbox" data-id="{{ $item->approval_request_id }}" data-type="{{ $item->request_type }}" aria-label="Pilih pengajuan {{ $item->id }}">@endif</td>
        <td>{{ $item->request_label }}<div class="small text-muted text-capitalize">{{ $item->request_type }}</div></td>
        <td>
            <button type="button" class="btn btn-link p-0 text-left font-weight-bold employee-summary-trigger" data-employee-id="{{ (int) $item->employee_id }}" data-request-type="{{ $item->request_type }}" data-period="{{ $item->request_type === 'leave' ? date('Y', strtotime($item->request_date)) : date('Y-m', strtotime($item->request_date)) }}" aria-label="Lihat ringkasan {{ $item->employee_name }}">
                {{ $item->employee_name }}
            </button>
            <div class="small text-muted">{{ $item->employee_number }}</div>
        </td>
        <td>{{ date('d M Y', strtotime($item->request_date)) }}@if($item->request_end !== $item->request_date)<br><span class="small text-muted">s/d {{ date('d M Y', strtotime($item->request_end)) }}</span>@endif</td>
        <td class="text-nowrap">@if($amount !== null){{ number_format((float) $amount, $amountDecimals, ',', '.') }} {{ $amountUnit }}@else<span class="text-muted">Belum tersedia</span>@endif</td>
        <td>{{ $item->reason }}</td>
        <td data-status-cell><span class="badge badge-info status-badge">{{ $item->status }}</span></td>
        <td>@if($item->request_type === 'permission')<span class="badge {{ $item->payroll_status === 'valid' ? 'badge-success' : ($item->payroll_status === 'invalid' ? 'badge-danger' : 'badge-secondary') }}">{{ $item->payroll_status === 'valid' ? 'valid' : ($item->payroll_status === 'invalid' ? 'Tidak valid' : 'Menunggu') }}</span>@else <span class="text-muted">-</span>@endif</td>
        <td>{{ $item->action_label ?? 'selesai' }}</td>
        <td><div class="hris-action-group">@if($active)<button type="button" class="btn btn-sm btn-outline-success decide-leave" data-id="{{ $item->approval_request_id }}" data-type="{{ $item->request_type }}" data-decision="approved" title="Setujui"><i class="fas fa-check"></i><span class="sr-only">Setujui</span></button><button type="button" class="btn btn-sm btn-outline-danger decide-leave" data-id="{{ $item->approval_request_id }}" data-type="{{ $item->request_type }}" data-decision="rejected" title="Tolak / tidak valid"><i class="fas fa-times"></i><span class="sr-only">Tolak</span></button>@endif</div></td>
    </tr>
@empty
    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada pengajuan pada bulan ini.</td></tr>
@endforelse
</tbody></table></div></div>
</div>
@endsection
@section('css')
<style>
    .employee-summary-trigger { color: #138496; min-width: 0; }
    .employee-summary-trigger:hover, .employee-summary-trigger:focus { color: #0c5460; text-decoration: underline; }
    .employee-summary-trigger:focus { box-shadow: 0 0 0 .2rem rgba(23, 162, 184, .25); border-radius: .25rem; }
    .employee-summary-stat { height: 100%; padding: .75rem; border: 1px solid #e3e7ed; border-radius: .5rem; background: #f8f9fb; }
    .employee-summary-stat-label { color: #6c757d; font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; }
    .employee-summary-stat-value { color: #26384a; font-size: 1.05rem; font-weight: 600; }
    .employee-summary-profile { border-bottom: 1px solid #e3e7ed; padding-bottom: .75rem; margin-bottom: 1rem; }
    .employee-summary-profile dt { color: #6c757d; font-size: .75rem; font-weight: 400; margin-bottom: .15rem; }
    .employee-summary-profile dd { color: #26384a; font-weight: 500; margin-bottom: .5rem; }
    #employeeSummaryModal .employee-summary-table th, #employeeSummaryModal .employee-summary-table td { padding: .55rem .65rem; vertical-align: middle; }
    #employeeSummaryModal .employee-summary-table th { white-space: nowrap; }
</style>
@endsection
@section('modal')
<div class="modal fade" id="employeeSummaryModal" tabindex="-1" role="dialog" aria-labelledby="employeeSummaryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="employeeSummaryModalTitle">Ringkasan karyawan</h5>
                    <div class="small text-muted" id="employeeSummaryContext">Memuat periode...</div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="employeeSummaryBody">
                <div class="text-center text-muted py-4" role="status"><span class="spinner-border spinner-border-sm mr-2" aria-hidden="true"></span>Memuat ringkasan...</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
@if($canManageLeaveTypes)
<div class="modal fade" id="leaveTypeModal" tabindex="-1" role="dialog" aria-labelledby="leaveTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <form class="modal-content" id="leaveTypeForm" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="leaveTypeModalTitle">Tambah Jenis Cuti</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <input type="hidden" name="id" id="leaveTypeId" value="">
                <div id="leaveTypeFormError" class="alert alert-danger d-none" role="alert"></div>
                <div class="form-group">
                    <label for="leaveTypeCode">Kode jenis cuti</label>
                    <input type="text" class="form-control" id="leaveTypeCode" name="code" pattern="[a-z][a-z0-9_]{1,59}" maxlength="60" required placeholder="misal: paternity">
                    <small class="form-text text-muted">Huruf kecil, angka, atau garis bawah (diawali huruf, 2-60 karakter).</small>
                </div>
                <div class="form-group">
                    <label for="leaveTypeName">Nama jenis cuti</label>
                    <input type="text" class="form-control" id="leaveTypeName" name="name" minlength="2" maxlength="120" required placeholder="misal: Cuti Istri Melahirkan">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="leaveTypeCategory">Kategori</label>
                        <select class="form-control" id="leaveTypeCategory" name="category" required>
                            <option value="special">Khusus (special)</option>
                            <option value="annual">Tahunan (annual)</option>
                            <option value="unpaid">Tanpa upah (unpaid)</option>
                            <option value="sick">Sakit (sick)</option>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="leaveTypeDefaultDays">Kuota default (hari)</label>
                        <input type="number" class="form-control" id="leaveTypeDefaultDays" name="default_days" min="0" max="365" step="0.5" value="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="leaveTypeIsPaid">Dampak payroll</label>
                    <select class="form-control" id="leaveTypeIsPaid" name="is_paid">
                        <option value="1">Berbayar (menambah Menit dibayar)</option>
                        <option value="0">Tidak berbayar (0 menit dibayar)</option>
                    </select>
                    <small class="form-text text-muted">Cuti berbayar menambah Menit dibayar saat disetujui, namun tidak pernah menjadi Hari hadir valid.</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="leaveTypeDeductsBalance">Potong saldo cuti</label>
                        <select class="form-control" id="leaveTypeDeductsBalance" name="deducts_balance">
                            <option value="0">Tidak memotong saldo</option>
                            <option value="1">Ya, potong saldo</option>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="leaveTypeRequiresAttachment">Kewajiban lampiran</label>
                        <select class="form-control" id="leaveTypeRequiresAttachment" name="requires_attachment">
                            <option value="0">Opsional</option>
                            <option value="1">Wajib lampiran</option>
                        </select>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label for="leaveTypeActive">Status awal</label>
                    <select class="form-control" id="leaveTypeActive" name="active">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info" id="leaveTypeSubmitButton">Simpan jenis cuti</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
@section('js')
<script>
(function(){
    const csrf=@json($csrf), message=document.getElementById('leaveManagementMessage'), selected=new Map();
    function show(type,text){message.className='alert alert-'+type;message.textContent=text;}
    async function send(URL,options){const response=await fetch(URL,options),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Permintaan belum dapat diproses.');return payload;}
    function noteFor(decision){return ['rejected','returned'].includes(decision)?(prompt('Catatan wajib untuk keputusan ini:')||''):null;}
    function sync(){document.querySelectorAll('.leave-select').forEach(e=>e.checked=selected.has(e.dataset.id));const all=[...document.querySelectorAll('.leave-select')],checked=all.filter(e=>e.checked),master=document.getElementById('selectAllLeave');master.checked=all.length>0&&checked.length===all.length;master.indeterminate=checked.length>0&&checked.length<all.length;}
    function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));}
    function number(value){return new Intl.NumberFormat('id-ID',{maximumFractionDigits:2}).format(Number(value||0));}
    function date(value){const match=String(value||'').match(/^(\d{4})-(\d{2})-(\d{2})/);return match?match[3]+' '+['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][Number(match[2])]+' '+match[1]:'-';}
    function rowMarkup(item){const active=['submitted','in_progress'].includes(String(item.status||''))&&item.approval_request_id,amount=item.amount===null||item.amount===undefined?'<span class="text-muted">Belum tersedia</span>':number(item.amount)+' '+(item.amount_unit||(item.request_type==='leave'?'Hari':'Jam'));const actions=active?'<button type="button" class="btn btn-sm btn-outline-success decide-leave" data-id="'+escapeHtml(item.approval_request_id)+'" data-type="'+escapeHtml(item.request_type)+'" data-decision="approved" title="Setujui"><i class="fas fa-check"></i><span class="sr-only">Setujui</span></button><button type="button" class="btn btn-sm btn-outline-danger decide-leave" data-id="'+escapeHtml(item.approval_request_id)+'" data-type="'+escapeHtml(item.request_type)+'" data-decision="rejected" title="Tolak / tidak valid"><i class="fas fa-times"></i><span class="sr-only">Tolak</span></button>':'';return '<tr><td>'+(active?'<input class="leave-select" type="checkbox" data-id="'+escapeHtml(item.approval_request_id)+'" data-type="'+escapeHtml(item.request_type)+'" aria-label="Pilih pengajuan '+escapeHtml(item.id)+'">':'')+'</td><td>'+escapeHtml(item.request_label||'-')+'<div class="small text-muted text-capitalize">'+escapeHtml(item.request_type||'-')+'</div></td><td><button type="button" class="btn btn-link p-0 text-left font-weight-bold employee-summary-trigger" data-employee-id="'+escapeHtml(item.employee_id)+'" data-request-type="'+escapeHtml(item.request_type)+'" data-period="'+(item.request_type==='leave'?String(item.request_date||'').slice(0,4):String(item.request_date||'').slice(0,7))+'" aria-label="Lihat ringkasan '+escapeHtml(item.employee_name)+'">'+escapeHtml(item.employee_name||'-')+'</button><div class="small text-muted">'+escapeHtml(item.employee_number||'-')+'</div></td><td>'+escapeHtml(date(item.request_date))+(item.request_end&&item.request_end!==item.request_date?'<br><span class="small text-muted">s/d '+escapeHtml(date(item.request_end))+'</span>':'')+'</td><td class="text-nowrap">'+amount+'</td><td>'+escapeHtml(item.reason||'-')+'</td><td data-status-cell><span class="badge badge-info status-badge">'+escapeHtml(item.status||'-')+'</span></td><td>'+(item.request_type==='permission'?'<span class="badge badge-secondary">Menunggu</span>':'<span class="text-muted">-</span>')+'</td><td>'+escapeHtml(item.action_label||'selesai')+'</td><td><div class="hris-action-group">'+actions+'</div></td></tr>';}
    function renderRows(rows){const table='#leaveManagementTable';if(window.jQuery&&$.fn.dataTable&&$.fn.dataTable.isDataTable(table))$(table).DataTable().destroy();document.querySelector(table+' tbody').innerHTML=rows.length?rows.map(rowMarkup).join(''):'<tr><td colspan="10" class="text-center text-muted py-4">Belum ada pengajuan pada bulan ini.</td></tr>';if(window.KjHrisUi)KjHrisUi.initDataTable(table);selected.clear();sync();}
    async function loadMonth(){const month=document.getElementById('leaveMonth').value;try{const response=await fetch('HRD-Leave-Management-Api?month='+encodeURIComponent(month),{headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Data cuti dan izin belum dapat dimuat.');renderRows(payload.data.rows||[]);show('success','Daftar pengajuan berhasil diperbarui.');}catch(error){show('danger',error.message);}}
    if(window.jQuery&&$.fn.dataTable){KjHrisUi.initDataTable('#leaveManagementTable',{responsive:true,pageLength:25,order:[],language:{search:'Cari:',lengthMenu:'Tampilkan _MENU_',info:'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',zeroRecords:'Data tidak ditemukan',paginate:{previous:'Sebelumnya',next:'Berikutnya'}}});$('#leaveManagementTable').on('draw.dt',sync);}
    document.addEventListener('change',e=>{if(e.target.classList.contains('leave-select')){e.target.checked?selected.set(e.target.dataset.id,e.target.dataset.type):selected.delete(e.target.dataset.id);sync();}if(e.target.id==='selectAllLeave'){document.querySelectorAll('.leave-select').forEach(input=>{input.checked=e.target.checked;e.target.checked?selected.set(input.dataset.id,input.dataset.type):selected.delete(input.dataset.id);});sync();}});
    document.getElementById('annualPolicyForm').addEventListener('submit',async e=>{e.preventDefault();try{await send('HRD-Leave-Policy-Save',{method:'POST',body:new FormData(e.target),headers:{Accept:'application/json'}});show('success','Batas cuti tahunan berhasil disimpan.');}catch(Error){show('danger',Error.message);}});
    async function decide(id,type,decision,note){const data=new FormData();data.set('_hrd_csrf',csrf);data.set('approval_request_id',id);data.set('request_type',type);data.set('decision',decision);if(note!==null)data.set('note',note);await send('HRD-Leave-Management-Decide',{method:'POST',body:data,headers:{Accept:'application/json'}});}
    document.getElementById('leaveMonthForm').addEventListener('submit',async event=>{event.preventDefault();await loadMonth();});
    document.addEventListener('click',async event=>{const button=event.target.closest('.decide-leave');if(!button)return;const note=noteFor(button.dataset.decision);if(['rejected','returned'].includes(button.dataset.decision)&&!note)return;try{button.disabled=true;await decide(button.dataset.id,button.dataset.type,button.dataset.decision,note);const row=button.closest('tr');KjHrisUi.updateRowStatus(row,button.dataset.decision,button.dataset.decision==='approved'?'Disetujui':'Ditolak',button.dataset.decision==='approved'?'badge-success':'badge-danger');KjHrisUi.finishAction({button,row,hideSiblingActions:true,messageElement:message,message:'Validasi berhasil disimpan.'});}catch(Error){button.disabled=false;show('danger',Error.message);}});
    document.getElementById('bulkLeaveButton').addEventListener('click',async()=>{if(!selected.size){show('warning','Pilih minimal satu pengajuan.');return;}const decision=document.getElementById('bulkLeaveDecision').value,note=noteFor(decision);if(['rejected','returned'].includes(decision)&&!note)return;const groups={leave:[],permission:[]};selected.forEach((type,id)=>{if(groups[type])groups[type].push(id);});try{for(const type of Object.keys(groups)){if(!groups[type].length)continue;const data=new FormData();data.set('_hrd_csrf',csrf);data.set('request_type',type);data.set('decision',decision);if(note!==null)data.set('note',note);groups[type].forEach(id=>data.append('approval_request_ids[]',id));await send('HRD-Leave-Management-Bulk-Decide',{method:'POST',body:data,headers:{Accept:'application/json'}});}selected.clear();sync();show('success','Pengajuan terpilih berhasil divalidasi.');}catch(Error){show('danger',Error.message);}});
    const leaveTypeForm=document.getElementById('leaveTypeForm'), leaveTypesBody=document.querySelector('#leaveTypesTable tbody'), leaveTypeError=document.getElementById('leaveTypeFormError');
    function leaveTypeRowMarkup(lt){
        const isPaid=Number(lt.is_paid)===1, isActive=Number(lt.active)===1, deducts=Number(lt.deducts_balance)===1, reqAttach=Number(lt.requires_attachment)===1;
        return '<tr data-leave-type-id="'+escapeHtml(lt.id)+'"><td><code>'+escapeHtml(lt.code)+'</code></td><td>'+escapeHtml(lt.name)+'</td><td class="text-capitalize">'+escapeHtml(lt.category)+'</td><td>'+escapeHtml(number(lt.default_days))+' Hari</td><td><span class="badge '+(isPaid?'badge-success':'badge-secondary')+'">'+(isPaid?'Berbayar':'Tidak berbayar')+'</span></td><td>'+(deducts?'Ya':'Tidak')+'</td><td>'+(reqAttach?'Wajib':'Opsional')+'</td><td><span class="badge '+(isActive?'badge-info':'badge-light border text-muted')+'">'+(isActive?'Aktif':'Nonaktif')+'</span></td><td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-info edit-leave-type mr-1" data-type=\''+escapeHtml(JSON.stringify(lt))+'\'>Edit</button><button type="button" class="btn btn-sm '+(isActive?'btn-outline-secondary':'btn-outline-success')+' toggle-leave-type" data-id="'+escapeHtml(lt.id)+'" data-next-active="'+(isActive?'0':'1')+'">'+(isActive?'Nonaktifkan':'Aktifkan')+'</button></td></tr>';
    }
    async function refreshLeaveTypes(){
        if(!leaveTypesBody)return;
        const payload=await send('HRD-Leave-Types-Api',{headers:{Accept:'application/json'}});
        const list=(payload.data&&payload.data.types)||[];
        leaveTypesBody.innerHTML=list.length?list.map(leaveTypeRowMarkup).join(''):'<tr><td colspan="9" class="text-center text-muted py-3">Belum ada master jenis cuti.</td></tr>';
    }
    function openLeaveTypeModal(lt){
        if(!leaveTypeForm)return;
        leaveTypeError.classList.add('d-none');leaveTypeError.textContent='';
        document.getElementById('leaveTypeModalTitle').textContent=lt?'Edit Jenis Cuti':'Tambah Jenis Cuti';
        document.getElementById('leaveTypeId').value=lt?String(lt.id):'';
        document.getElementById('leaveTypeCode').value=lt?String(lt.code):'';
        document.getElementById('leaveTypeName').value=lt?String(lt.name):'';
        document.getElementById('leaveTypeCategory').value=lt?String(lt.category):'special';
        document.getElementById('leaveTypeDefaultDays').value=lt?String(lt.default_days??0):'0';
        document.getElementById('leaveTypeIsPaid').value=lt?String(lt.is_paid??1):'1';
        document.getElementById('leaveTypeDeductsBalance').value=lt?String(lt.deducts_balance??0):'0';
        document.getElementById('leaveTypeRequiresAttachment').value=lt?String(lt.requires_attachment??0):'0';
        document.getElementById('leaveTypeActive').value=lt?String(lt.active??1):'1';
        if(window.jQuery)$('#leaveTypeModal').modal('show');
    }
    const addLeaveTypeBtn=document.getElementById('addLeaveTypeButton');
    if(addLeaveTypeBtn){addLeaveTypeBtn.addEventListener('click',()=>openLeaveTypeModal(null));}
    if(leaveTypeForm){
        leaveTypeForm.addEventListener('submit',async event=>{
            event.preventDefault();
            leaveTypeError.classList.add('d-none');
            const submitBtn=document.getElementById('leaveTypeSubmitButton');
            submitBtn.disabled=true;
            try{
                await send('HRD-Leave-Type-Save',{method:'POST',body:new FormData(leaveTypeForm),headers:{Accept:'application/json'}});
                if(window.jQuery)$('#leaveTypeModal').modal('hide');
                await refreshLeaveTypes();
                show('success','Master jenis cuti berhasil disimpan.');
            }catch(error){
                leaveTypeError.textContent=error.message;
                leaveTypeError.classList.remove('d-none');
            }finally{
                submitBtn.disabled=false;
            }
        });
    }
    document.addEventListener('click',async event=>{
        const editBtn=event.target.closest('.edit-leave-type');
        if(editBtn){
            try{openLeaveTypeModal(JSON.parse(editBtn.dataset.type||'null'));}catch(e){}
            return;
        }
        const toggleBtn=event.target.closest('.toggle-leave-type');
        if(!toggleBtn||toggleBtn.disabled)return;
        const nextActive=toggleBtn.dataset.nextActive==='1';
        toggleBtn.disabled=true;
        try{
            const data=new FormData();
            data.set('_hrd_csrf',csrf);
            data.set('id',toggleBtn.dataset.id);
            data.set('active',nextActive?'1':'0');
            await send('HRD-Leave-Type-Toggle',{method:'POST',body:data,headers:{Accept:'application/json'}});
            await refreshLeaveTypes();
            show('success',nextActive?'Jenis cuti diaktifkan.':'Jenis cuti dinonaktifkan.');
        }catch(error){
            toggleBtn.disabled=false;
            show('danger',error.message);
        }
    });
    sync();
})();
</script>
<script>
(function(){
    const summaryModal=$('#employeeSummaryModal'), body=document.getElementById('employeeSummaryBody'), title=document.getElementById('employeeSummaryModalTitle'), context=document.getElementById('employeeSummaryContext');
    const monthNames=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));}
    function formatNumber(value){return new Intl.NumberFormat('id-ID',{maximumFractionDigits:2}).format(Number(value||0));}
    function formatDate(value){const match=String(value||'').match(/^(\d{4})-(\d{2})-(\d{2})/);if(!match)return '-';return match[3]+' '+monthNames[Number(match[2])-1]+' '+match[1];}
    function formatStatus(value){const status=String(value||'').toLowerCase();const labels={approved:'Disetujui',rejected:'Ditolak',in_progress:'Menunggu',submitted:'Menunggu',returned:'Dikembalikan'};const colors={approved:'success',rejected:'danger',in_progress:'secondary',submitted:'secondary',returned:'warning'};return '<span class="badge badge-'+(colors[status]||'light')+'">'+escapeHtml(labels[status]||value||'Tidak diketahui')+'</span>';}
    function employeeMarkup(employee){const status=employee.employment_status==='active'?'Aktif':(employee.employment_status||'Tidak diketahui');return '<dl class="row employee-summary-profile mb-0"><div class="col-6 col-md-3"><dt>Nomor pegawai</dt><dd>'+escapeHtml(employee.employee_number||'-')+'</dd></div><div class="col-6 col-md-3"><dt>Jabatan</dt><dd>'+escapeHtml(employee.position_name||'-')+'</dd></div><div class="col-6 col-md-3"><dt>Departemen</dt><dd>'+escapeHtml(employee.department_name||'-')+'</dd></div><div class="col-6 col-md-3"><dt>Status kerja</dt><dd>'+escapeHtml(status)+'</dd></div></dl>';}
    function statsMarkup(data){const summary=data.summary||{}, cards=[['Total pengajuan',formatNumber(summary.total_requests)],['Disetujui',formatNumber(summary.approved)],['Ditolak',formatNumber(summary.rejected)]];if(data.request_type==='leave')cards.push(['Total hari',formatNumber(summary.total_days)+' Hari']);else cards.push(['Durasi',formatNumber(summary.total_days)+' Hari + '+formatNumber(summary.total_hours)+' Jam']);return '<div class="row employee-summary-stats mb-3">'+cards.map(card=>'<div class="col-6 col-md-3 mb-2"><div class="employee-summary-stat"><div class="employee-summary-stat-label">'+escapeHtml(card[0])+'</div><div class="employee-summary-stat-value">'+escapeHtml(card[1])+'</div></div></div>').join('')+'</div>';}
    function rowsMarkup(data){const rows=data.rows||[],leave=data.request_type==='leave';if(!rows.length)return '<div class="alert alert-light border text-muted mb-0">Belum ada histori yang sudah diproses pada periode ini.</div>';const cells=rows.map(row=>leave?'<tr><td>'+escapeHtml(row.request_label||'-')+'</td><td>'+escapeHtml(formatDate(row.start_date))+' - '+escapeHtml(formatDate(row.end_date))+'</td><td class="text-nowrap">'+escapeHtml(formatNumber(row.amount))+' Hari</td><td>'+formatStatus(row.status)+'</td></tr>':'<tr><td>'+escapeHtml(row.request_label||'-')+'</td><td>'+escapeHtml(formatDate(row.permission_date))+'</td><td class="text-nowrap">'+escapeHtml(formatNumber(row.amount))+' '+escapeHtml(row.amount_unit||'Jam')+'</td><td>'+formatStatus(row.status)+'</td></tr>').join('');const head=leave?'<tr><th>Jenis</th><th>Periode</th><th>Jumlah</th><th>Status</th></tr>':'<tr><th>Jenis</th><th>Tanggal</th><th>Jumlah</th><th>Status</th></tr>';return '<div class="table-responsive"><table class="table table-sm table-hover w-100 employee-summary-table"><thead class="thead-light">'+head+'</thead><tbody>'+cells+'</tbody></table></div>';}
    async function openSummary(button){const requestType=button.dataset.requestType, period=button.dataset.period;title.textContent='Ringkasan '+(button.textContent.trim()||'karyawan');context.textContent=requestType==='leave'?'Cuti yang sudah diproses pada tahun '+period:'Izin pada '+(monthNames[Number(period.slice(5,7))-1]||'bulan terpilih')+' '+period.slice(0,4);body.innerHTML='<div class="text-center text-muted py-4" role="status"><span class="spinner-border spinner-border-sm mr-2" aria-hidden="true"></span>Memuat ringkasan...</div>';summaryModal.modal('show');button.setAttribute('aria-busy','true');try{const response=await fetch('HRD-Leave-Employee-Summary?employee_id='+encodeURIComponent(button.dataset.employeeId)+'&request_type='+encodeURIComponent(requestType)+'&period='+encodeURIComponent(period),{headers:{Accept:'application/json'}});const payload=await response.json().catch(()=>({}));if(!response.ok||!payload.status)throw new Error(payload.message||'Ringkasan belum dapat dimuat.');const employee=payload.data.employee||{};title.textContent=employee.nama||button.textContent.trim()||'Karyawan';body.innerHTML=employeeMarkup(employee)+statsMarkup(payload.data)+rowsMarkup(payload.data);}catch(error){body.innerHTML='<div class="alert alert-danger mb-0" role="alert">'+escapeHtml(error.message)+'</div>';}finally{button.removeAttribute('aria-busy');}}
    document.addEventListener('click',function(event){const button=event.target.closest('.employee-summary-trigger');if(!button)return;event.preventDefault();openSummary(button);});
})();
</script>
<script>
document.querySelectorAll('.hrd-admin-page table tbody td').forEach(function (cell) {
    var value = cell.textContent.trim();
    if (/^-?\d+[.,]00(?:\sHari)?$/.test(value)) {
        cell.textContent = value.replace(/[.,]00(?=\sHari|$)/, '');
    }
});
</script>
@endsection

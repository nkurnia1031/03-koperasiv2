@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
@php $csrf = (new CsrfGuard())->token(); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><div><span class="text-uppercase text-info small font-weight-bold">Workflow HRD</span><h2 class="mb-1">Inbox Approval</h2><p class="text-muted mb-0">Keputusan dilakukan berurutan sesuai role dan tidak dapat diubah setelah tersimpan.</p></div><div class="d-flex flex-wrap align-items-center mt-3 mt-md-0" style="gap:.5rem;"><a href="HRD-Guide" class="btn btn-light border"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan HRIS</a><a href="HRD-Notifikasi" class="btn btn-outline-info"><i class="fas fa-bell mr-1"></i>Notifikasi <span class="badge badge-info">{{ count($notifications ?? []) }}</span></a></div></div>
<div id="workflowMessage" class="alert d-none" role="alert"></div>
<div class="card shadow-sm border-0"><div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Menunggu tindakan saya</strong><span class="badge badge-info">{{ count($inbox ?? []) }} pengajuan</span></div><div class="table-responsive"><table class="table table-hover mb-0 w-100"><thead class="thead-light"><tr><th>Pengajuan</th><th>Pemohon</th><th>Langkah</th><th>Dikirim</th><th>Aksi</th></tr></thead><tbody>@forelse (($inbox ?? []) as $item)<tr><td><strong>{{ $item->entity_type ?? '-' }}</strong><div class="small text-muted">#{{ $item->entity_id ?? '-' }}</div><button type="button" class="btn btn-link btn-sm p-0 d-lg-none detail-approval" data-id="{{ (int) ($item->id ?? 0) }}"><i class="fas fa-eye mr-1" aria-hidden="true"></i>Detail</button></td><td>{{ $item->requester_name ?? ('Akun #'.($item->requester_id ?? '-')) }}</td><td>{{ $item->action_label ?? '-' }}<div class="small text-muted">{{ $item->approver_role_code ?? '-' }}</div></td><td>{{ $item->submitted_at ?? '-' }}</td><td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-secondary detail-approval" data-id="{{ (int) ($item->id ?? 0) }}"><i class="fas fa-eye"></i><span class="sr-only">Detail</span></button>@if((string) ($item->entity_type ?? '') === 'payroll_period')<a class="btn btn-sm btn-info ml-1" href="HRD-Payroll-Review?period_id={{ (int) ($item->entity_id ?? 0) }}">Review payroll</a>@else<button type="button" class="btn btn-sm btn-outline-success decide-approval ml-1" data-id="{{ (int) ($item->id ?? 0) }}" data-decision="approved"><i class="fas fa-check mr-1"></i>Setujui</button><button type="button" class="btn btn-sm btn-outline-warning decide-approval ml-1" data-id="{{ (int) ($item->id ?? 0) }}" data-decision="returned"><i class="fas fa-undo mr-1"></i>Kembalikan</button><button type="button" class="btn btn-sm btn-outline-danger decide-approval ml-1" data-id="{{ (int) ($item->id ?? 0) }}" data-decision="rejected"><i class="fas fa-times mr-1"></i>Tolak</button>@endif</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-5"><i class="fas fa-check-circle fa-2x mb-3 d-block"></i>Tidak ada approval yang menunggu tindakan.</td></tr>@endforelse</tbody></table></div></div>
</div>
@endsection

@section('modal')
<div class="modal fade" id="approvalDetailModal" tabindex="-1" role="dialog"><div class="modal-dialog modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Timeline Approval</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body" id="approvalDetailBody"><div class="text-center text-muted">Memuat...</div></div></div></div></div>
<div class="modal fade" id="approvalDecisionModal" tabindex="-1" role="dialog"><div class="modal-dialog" role="document"><form class="modal-content" id="approvalDecisionForm"><div class="modal-header"><h5 class="modal-title">Konfirmasi Keputusan</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="request_id"><input type="hidden" name="decision"><p id="decisionHint" class="mb-2"></p><label for="decisionNote">Catatan</label><textarea id="decisionNote" name="note" class="form-control" rows="4" placeholder="Opsional untuk setujui, wajib disarankan untuk tolak/kembalikan"></textarea></div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-info">Simpan Keputusan</button></div></form></div></div>
@endsection

@section('js')
<script>
(function(){
    if(window.jQuery&&$.fn.DataTable) KjHrisUi.initDataTable($('.table-responsive > table.table').addClass('w-100'),{responsive:true,pageLength:25,order:[],language:{search:'Cari:',lengthMenu:'Tampilkan _MENU_',info:'Menampilkan _START_–_END_ dari _TOTAL_ data',zeroRecords:'Data tidak ditemukan',paginate:{previous:'‹',next:'›'}}});
})();
</script>
<script>
(function(){const csrf=@json($csrf),message=document.getElementById('workflowMessage'),decisionForm=document.getElementById('approvalDecisionForm');function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));}function notify(type,text){message.className='alert alert-'+type;message.textContent=text;}async function json(url,options={}){const response=await fetch(url,options),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Permintaan belum dapat diproses.');return payload;}document.querySelectorAll('.detail-approval').forEach(button=>button.addEventListener('click',async()=>{const body=document.getElementById('approvalDetailBody');body.innerHTML='<div class="text-center text-muted">Memuat...</div>';$('#approvalDetailModal').modal('show');try{const payload=await json('HRD-Approval-Detail-Api?request_id='+encodeURIComponent(button.dataset.id),{headers:{Accept:'application/json'}}),rows=(payload.data.decisions||[]).map(item=>'<tr><td>'+escapeHtml(item.decided_at)+'</td><td>'+escapeHtml(item.actor_name||('- #'+item.actor_id))+'</td><td>'+escapeHtml(item.action_label||item.decision)+'</td><td>'+escapeHtml(item.decision)+'</td><td>'+escapeHtml(item.note||'-')+'</td></tr>').join('');body.innerHTML='<div class="mb-3"><strong>'+escapeHtml(payload.data.request.entity_type)+' #'+escapeHtml(payload.data.request.entity_id)+'</strong><span class="badge badge-info ml-2">'+escapeHtml(payload.data.request.status)+'</span></div><div class="table-responsive"><table class="table table-sm w-100"><thead><tr><th>Waktu</th><th>Actor</th><th>Langkah</th><th>Keputusan</th><th>Catatan</th></tr></thead><tbody>'+(rows||'<tr><td colspan="5" class="text-center text-muted">Belum ada keputusan.</td></tr>')+'</tbody></table></div>';}catch(error){body.innerHTML='<div class="alert alert-danger">'+escapeHtml(error.message)+'</div>';}}));document.querySelectorAll('.decide-approval').forEach(button=>button.addEventListener('click',()=>{decisionForm.elements.request_id.value=button.dataset.id;decisionForm.elements.decision.value=button.dataset.decision;document.getElementById('decisionHint').textContent='Keputusan: '+button.dataset.decision+'. Pastikan data sudah diperiksa sebelum menyimpan.';document.getElementById('decisionNote').value='';$('#approvalDecisionModal').modal('show');}));decisionForm.addEventListener('submit',async event=>{event.preventDefault();const data=new FormData(decisionForm);data.set('_hrd_csrf',csrf);try{await json('HRD-Approval-Decide',{method:'POST',body:data,headers:{Accept:'application/json'}});notify('success','Keputusan berhasil disimpan.');$('#approvalDecisionModal').modal('hide');const requestId=decisionForm.elements.request_id.value,action=Array.from(document.querySelectorAll('.decide-approval')).find(item=>item.dataset.id===requestId),row=action&&action.closest('tr'),table=row&&row.closest('table');if(row&&window.jQuery&&$.fn.dataTable&&$.fn.dataTable.isDataTable(table))$(table).DataTable().row(row).remove().draw(false);else if(row)row.remove();const count=document.querySelector('.card-header .badge-info');if(count){const remaining=Math.max(0,(parseInt(count.textContent,10)||0)-1);count.textContent=remaining+' pengajuan';}notify('success','Keputusan tersimpan dan baris inbox diperbarui.');}catch(error){notify('danger',error.message);}});})();
</script>
<script>
(function(){
    const form=document.getElementById('approvalDecisionForm');
    if(!form)return;
    document.addEventListener('click',function(event){
        const button=event.target.closest('.decide-approval');
        if(!button||!button.closest('tr.child'))return;
        form.elements.request_id.value=button.dataset.id;
        form.elements.decision.value=button.dataset.decision;
        document.getElementById('decisionHint').textContent='Keputusan: '+button.dataset.decision+'. Pastikan data sudah diperiksa sebelum menyimpan.';
        document.getElementById('decisionNote').value='';
        $('#approvalDecisionModal').modal('show');
    });
})();
</script>
<script>
(function(){
    const form=document.getElementById('approvalDecisionForm');
    if(!form)return;

    $('#approvalDecisionModal').on('show.bs.modal',function(){
        const labels={approved:'menyetujui',returned:'mengembalikan',rejected:'menolak'};
        const decision=form.elements.decision.value;
        document.getElementById('decisionHint').textContent='Anda akan '+(labels[decision]||'memproses')+' pengajuan ini. Pastikan data sudah diperiksa sebelum menyimpan keputusan.';
    });

    document.querySelectorAll('.decide-approval[data-request-id]').forEach(button=>{
        button.dataset.id=button.dataset.requestId;
    });

    document.querySelectorAll('.detail-approval.d-lg-none').forEach(detailButton=>{
        const row=detailButton.closest('tr');
        if(!row)return;
        const sourceButtons=Array.from(row.querySelectorAll('.decide-approval'));
        if(sourceButtons.length===0)return;

        const group=document.createElement('div');
        group.className='d-lg-none d-flex flex-wrap mt-2';
        group.setAttribute('role','group');
        group.setAttribute('aria-label','Tindakan approval');
        const label=document.createElement('span');
        label.className='small text-muted w-100 mb-1';
        label.textContent='Tindakan';
        group.appendChild(label);

        sourceButtons.forEach(sourceButton=>{
            const button=sourceButton.cloneNode(true);
            button.dataset.id=sourceButton.dataset.requestId||sourceButton.dataset.id;
            button.classList.remove('ml-1');
            button.classList.add('mr-1','mb-1');
            button.addEventListener('click',()=>{
                form.elements.request_id.value=button.dataset.id;
                form.elements.decision.value=button.dataset.decision;
                document.getElementById('decisionHint').textContent='Pastikan data pengajuan sudah diperiksa sebelum menyimpan keputusan.';
                document.getElementById('decisionNote').value='';
                $('#approvalDecisionModal').modal('show');
            });
            group.appendChild(button);
        });

        detailButton.after(group);
    });
})();
</script>
@endsection

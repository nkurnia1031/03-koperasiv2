@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $review = $review ?? ['period' => null, 'rows' => [], 'components' => []];
    $period = $review['period'] ?? null;
    $approval = $review['approval'] ?? null;
    $rows = $review['rows'] ?? [];
    $components = $review['components'] ?? [];
@endphp
@extends('Layout.html')

@section('css')
<style>
    .payroll-review-page .review-metric { min-width: 7rem; }
    .payroll-review-page .adjustment-row td { vertical-align: top; }
    @media (max-width: 575.98px) {
        .payroll-review-page .review-actions { width: 100%; }
        .payroll-review-page .review-actions .btn { width: 100%; margin: .25rem 0 0 !important; }
        .payroll-review-page .table { min-width: 720px; }
    }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-admin-page payroll-review-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">payroll maker-checker</span>
            <h2 class="mb-1">Review dan Penyesuaian</h2>
            <p class="text-muted mb-0">Absensi asli tidak diubah; koreksi Ini hanya Berlaku pada payroll Periode Ini.</p>
        </div>
        <div class="review-actions mt-2" id="payrollReviewActions">
            <a class="btn btn-light mr-1" href="HRD-Payroll"><i class="fas fa-trrow-left mr-1"></i>payroll</a>
            @if($period && (String)($period->status ?? '') === 'review' && !empty($canAdjust))
                <button class="btn btn-info" id="SubmitApproval" type="button" data-period-id="{{ (int)$period->id }}"><i class="fas fa-paper-plane mr-1"></i>Kirim ke approval</button>
            @endif
            @if($approval && !empty($canApprove) && in_array((String)($approval->status ?? ''), ['submitted','in_progress'], true))
                <button class="btn btn-success ml-1 approval-decision" type="button" data-request-id="{{ (int)$approval->id }}" data-decision="approved">Setujui</button>
                <button class="btn btn-outline-warning ml-1 approval-decision" type="button" data-request-id="{{ (int)$approval->id }}" data-decision="returned">Kembalikan</button>
                <button class="btn btn-outline-danger ml-1 approval-decision" type="button" data-request-id="{{ (int)$approval->id }}" data-decision="rejected">Tolak</button>
            @endif
            @if(!empty($canAdjust))
                <button class="btn btn-outline-info ml-1" type="button" data-toggle="modal" data-target="#adjustmentModal"><i class="fas fa-plus mr-1"></i>Usul koreksi</button>
            @endif
        </div>
    </div>
    <div id="reviewMessage" class="alert d-none" role="alert" aria-live="polite"></div>
    <form class="card card-body shadow-sm border-0 mb-3" method="get" action="HRD-Payroll-Review">
        <div class="form-row align-items-end">
            <div class="col-md-6">
                <label for="reviewPeriod">Periode payroll</label>
                <select id="reviewPeriod" name="period_id" class="form-control">
                    @foreach(($periods ?? []) as $item)
                        <option value="{{ (int)$item->id }}" @if($period && (int)$period->id === (int)$item->id) selected @endif>{{ $item->code }} · {{ $item->status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mt-2 mt-md-0"><button class="btn btn-outline-secondary btn-block" type="submit">Tampilkan</button></div>
        </div>
    </form>
    <div id="payrollPeriodStatus" class="alert alert-info small"><strong>status:</strong> {{ $period->status ?? 'belum ada Periode' }}. hanya adjustment <code>accepted</code> masuk preview. net negatif boleh terlihat di draft, tetapi memblokir Finalisasi.</div>
    <div id="payrollApprovalSummary">@if($approval)
        <div class="alert alert-secondary small" role="status">approval: <strong>{{ $approval->status }}</strong>@if(!empty($approval->action_label)) · {{ $approval->action_label }}@endif</div>
    @endif</div>
    <div id="payrollReviewRows">
    @forelse($rows as $row)
        @php
            $payroll = $row['payroll'];
            $preview = $row['preview'];
            $after = $preview['adjusted'];
            $statutoryDetails = array_values(array_filter($after['details'] ?? [], static function ($Detail): bool {
                $source = (String)($Detail['source'] ?? '');
                return $source === 'payroll_adjustment' || str_starts_with($source, 'bpjs_') || $source === 'pph21_ter';
            }));
        @endphp
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
                <div><strong>{{ $payroll->employee_name ?? ('Employee #'.($payroll->employee_id ?? '-')) }}</strong><div class="small text-muted">{{ $payroll->employee_number ?? '-' }}</div></div>
                <span class="badge badge-{{ $after['can_finalize'] ? 'success' : 'warning' }}">{{ $after['can_finalize'] ? 'siap ditinjau' : 'perlu koreksi' }}</span>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap mb-3">
                    <div class="review-metric mr-4"><div class="small text-muted">gross</div><strong>{{ number_format((float)$preview['before_after']['gross']['after'], 2, ',', '.') }}</strong><div class="small text-{{ $preview['before_after']['gross']['delta'] >= 0 ? 'success' : 'danger' }}">{{ $preview['before_after']['gross']['delta'] >= 0 ? '+' : '' }}{{ number_format((float)$preview['before_after']['gross']['delta'], 2, ',', '.') }}</div></div>
                    <div class="review-metric mr-4"><div class="small text-muted">Potongan</div><strong>{{ number_format((float)$preview['before_after']['deductions']['after'], 2, ',', '.') }}</strong><div class="small text-warning">delta {{ number_format((float)$preview['before_after']['deductions']['delta'], 2, ',', '.') }}</div></div>
                    <div class="review-metric mr-4"><div class="small text-muted">net</div><strong>{{ number_format((float)$preview['before_after']['net']['after'], 2, ',', '.') }}</strong><div class="small text-{{ $after['net'] < 0 ? 'danger' : 'success' }}">sebelum {{ number_format((float)$preview['before_after']['net']['before'], 2, ',', '.') }}</div></div>
                    <div class="review-metric"><div class="small text-muted">paid minutes</div><strong>{{ number_format((int)$preview['adjusted_paid_minutes'], 0, ',', '.') }}</strong><div class="small text-muted">delta {{ $preview['before_after']['paid_minutes']['delta'] >= 0 ? '+' : '' }}{{ (int)$preview['before_after']['paid_minutes']['delta'] }}</div></div>
                </div>
                @if(($after['warnings'] ?? []) !== [])
                    <div class="alert alert-warning small">@foreach($after['warnings'] as $warning)<div><i class="fas fa-exclamation-triangle mr-1"></i>{{ $warning }}</div>@endforeach</div>
                @endif
                @if($statutoryDetails !== [])
                    <div class="small border rounded p-2 mb-3"><strong>rincian taxable / BPJS</strong>
                        @foreach($statutoryDetails as $Detail)
                            <div class="d-flex flex-wrap justify-content-between"><span>{{ $Detail['description'] ?? '-' }}@if(isset($Detail['metadata']['taxable'])) · {{ (int)$Detail['metadata']['taxable'] === 1 ? 'Taxable' : 'Non-taxable' }}@endif</span><span>{{ number_format(abs((float)($Detail['amount'] ?? 0)), 2, ',', '.') }}@if(!empty($Detail['metadata']['classification'])) · {{ $Detail['metadata']['classification'] }}@endif</span></div>
                        @endforeach
                    </div>
                @endif
                @if(!empty($row['adjustments']))
                <div class="table-responsive">
                    <table class="table table-sm w-100 table-hover mb-0 tb2 js-hrd-datatable"><thead class="thead-light"><tr><th>adjustment</th><th>status</th><th>Nilai</th><th>bukti / Sumber</th><th>Aksi</th></tr></thead><tbody>
                    @foreach($row['adjustments'] as $adjustment)
                        <tr class="adjustment-row"><td><strong>{{ $adjustment->adjustment_type ?? '-' }}</strong><div class="small text-muted">{{ $adjustment->reason ?? '-' }}</div></td><td><span class="badge badge-light">{{ $adjustment->status ?? '-' }}</span></td><td>{{ $adjustment->minutes_delta !== null ? ((int)$adjustment->minutes_delta).' menit' : number_format((float)$adjustment->amount, 2, ',', '.') }}</td><td><span class="small">{{ $adjustment->evidence_reference ?? '-' }}</span><div class="small text-muted">{{ $adjustment->source_reference ?? 'Tanpa Referensi Sumber' }}</div></td><td>@if(!empty($canReviewAdjustment) && (String)($adjustment->status ?? '') === 'proposed')<button type="button" class="btn btn-sm btn-outline-success adjustment-decision" data-id="{{ (int)$adjustment->id }}" data-version="{{ (int)($adjustment->version ?? 1) }}" data-decision="accepted">Terima</button><button type="button" class="btn btn-sm btn-outline-danger adjustment-decision ml-1" data-id="{{ (int)$adjustment->id }}" data-version="{{ (int)($adjustment->version ?? 1) }}" data-decision="rejected">Tolak</button>@else<span class="text-muted small">Tidak ada Aksi</span>@endif</td></tr>
                    @endforeach
                    </tbody></table>
                </div>
                @else
                    <div class="alert alert-light border text-muted small mb-0" role="status"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Belum ada penyesuaian payroll untuk karyawan ini.</div>
                @endif
            </div>
        </div>
    @empty
        <div class="card card-body shadow-sm border-0 text-center text-muted py-5"><i class="fas fa-file-invoice-dollar fa-2x mb-3"></i>Belum ada payroll hasil kalkulasi pada periode ini.</div>
    @endforelse
    </div>
</div>
@endsection

@section('modal')
@if(!empty($canAdjust))
<div class="modal fade" id="adjustmentModal" tabindex="-1" role="dialog"><div class="modal-dialog modal-lg" role="document"><form class="modal-content" id="adjustmentForm"><div class="modal-header"><h5 class="modal-title">Usul koreksi payroll</h5><button class="close" type="button" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body">
    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="period_id" id="adjustmentPeriod" value="{{ (int)($period->id ?? 0) }}">
    <div class="form-row"><div class="form-group col-md-6"><label>karyawan</label><select class="form-control" name="employee_id" required>@foreach($rows as $row)<option value="{{ (int)$row['payroll']->employee_id }}">{{ $row['payroll']->employee_name ?? ('Employee #'.$row['payroll']->employee_id) }}</option>@endforeach</select></div><div class="form-group col-md-6"><label>Jenis</label><select class="form-control" name="adjustment_type" id="adjustmentType" required><option value="paid_minutes_delta">koreksi menit berbayar</option><option value="bonus">bonus one-off</option><option value="allowance_one_off">Tunjangan one-off</option><option value="deduction">Potongan</option><option value="overtime_correction">koreksi lembur</option><option value="claim_correction">koreksi Klaim</option><option value="statutory_recalculation">Hitung Ulang Statutory</option><option value="post_final_correction">koreksi pasca-final / carry-forward</option></select></div></div>
    <div id="postFinalFields" class="border rounded p-2 mb-3 d-none"><div class="small text-info mb-2"><strong>koreksi pasca-final</strong> diposting ke Periode carry-forward dan merujuk Slip final; payroll final tidak diubah.</div><div class="form-row"><div class="form-group col-md-6 mb-2"><label>Periode carry-forward</label><select class="form-control" name="target_period_id" id="targetPeriod">@foreach(($periods ?? []) as $target)<option value="{{ (int)$target->id }}">{{ $target->code }} · {{ $target->status }}</option>@endforeach</select></div><div class="form-group col-md-6 mb-2"><label>payroll/Slip final Sumber</label><select class="form-control" name="reference_payroll_id" id="referencePayroll">@foreach($rows as $row)<option value="{{ (int)$row['payroll']->id }}" data-employee-id="{{ (int)$row['payroll']->employee_id }}">{{ $row['payroll']->employee_name ?? ('Employee #'.$row['payroll']->employee_id) }} · #{{ (int)$row['payroll']->id }} · {{ $row['payroll']->status }}</option>@endforeach</select></div></div></div>
    <div class="form-group"><label>Komponen</label><select class="form-control" name="component_id"><option value="">Pilih bila Jenis memerlukan Komponen</option>@foreach($components as $component)<option value="{{ (int)$component->id }}">{{ $component->name }} · {{ $component->code }} · {{ (int)$component->taxable === 1 ? 'Taxable' : 'Non-taxable' }}</option>@endforeach</select><small class="form-text text-muted">untuk bonus, tunjangan one-off, atau Potongan, Komponen wajib dipilih.</small></div>
    <div class="form-row"><div class="form-group col-md-4"><label>menit signed</label><input class="form-control" type="Number" name="minutes_delta" value="0"><small class="form-text text-muted">wajib untuk koreksi menit.</small></div><div class="form-group col-md-4"><label>Nominal</label><input class="form-control" type="Number" step="0.01" name="amount" value="0.00"><small class="form-text text-muted">untuk deduction Gunakan Nominal negatif.</small></div><div class="form-group col-md-4"><label>Arth</label><select class="form-control" name="direction"><option value="earning">earning</option><option value="deduction">deduction</option><option value="neutral">neutral</option></select></div></div>
    <div class="form-group"><label>Referensi bukti</label><input class="form-control" name="evidence_reference" maxlength="255" required placeholder="Nomor dokumen / Referensi berizin"></div><div class="form-group"><label>Referensi Sumber</label><input class="form-control" name="source_reference" maxlength="255" placeholder="attendance / lembur / Settlement / payroll"></div><div class="form-group"><label>Alasan</label><textarea class="form-control" name="reason" rows="3" maxlength="4000" required></textarea></div><p class="small text-muted mb-0">Usulan dicatat di ledger terpisah dan tidak mengubah Absensi asli.</p>
</div><div class="modal-footer"><button class="btn btn-light" type="button" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Simpan Usulan</button></div></form></div></div>
@endif
@endsection

@section('js')
<script>
(function(){const csrf=@json($csrf),message=document.getElementById('reviewMessage');function show(type,text){KjHrisUi.setMessage(message,type,text);}async function send(URL,options){const response=await fetch(URL,options),payload=await response.json().catch(()=>null);if(!response.ok||!payload||!payload.status)throw new Error(payload&&payload.message?payload.message:'Permintaan belum dapat diproses.');return payload;}function busy(button,state){if(button){button.disabled=state;button.setAttribute('aria-busy',state?'true':'false');}}async function refreshReview(withApproval){const selectors=['#payrollReviewRows'];if(withApproval)selectors.push('#payrollReviewActions','#payrollPeriodStatus','#payrollApprovalSummary');try{await KjHrisUi.refreshFragments(selectors);return true;}catch(error){show('warning','Perubahan tersimpan. '+error.message);return false;}}const form=document.getElementById('adjustmentForm');if(form)form.addEventListener('submit',async function(event){event.preventDefault();if(!form.checkValidity()){form.classList.add('was-validated');return;}const button=form.querySelector('[type="submit"]');busy(button,true);const data=new FormData(form);data.set('_hrd_csrf',csrf);try{const result=await send('HRD-Payroll-Adjustment-Create',{method:'POST',body:data,headers:{Accept:'application/json'}});if(window.jQuery)$('#adjustmentModal').modal('hide');form.reset();form.classList.remove('was-validated');if(await refreshReview(false))show('success',result.message||'Usulan penyesuaian tersimpan.');busy(button,false);}catch(error){show('danger',error.message);busy(button,false);}});document.addEventListener('click',async function(event){const adjustment=event.target.closest('.adjustment-decision');const submitApproval=event.target.closest('#SubmitApproval');const button=adjustment||submitApproval;if(!button)return;let URL,body,withApproval=!!submitApproval;if(adjustment){if(!window.confirm('Simpan keputusan '+button.dataset.decision+' untuk penyesuaian ini?'))return;URL='HRD-Payroll-Adjustment-Review';body=new FormData();body.set('_hrd_csrf',csrf);body.set('id',button.dataset.id);body.set('version',button.dataset.version);body.set('decision',button.dataset.decision);}else{if(!window.confirm('Kirim periode ini ke alur Bendahara lalu Pimpinan?'))return;URL='HRD-Payroll-Review-Submit';body=new FormData();body.set('_hrd_csrf',csrf);body.set('period_id',button.dataset.periodId);}busy(button,true);try{const result=await send(URL,{method:'POST',body:body,headers:{Accept:'application/json'}});if(await refreshReview(withApproval))show('success',result.message||'Perubahan payroll tersimpan.');}catch(error){show('danger',error.message);busy(button,false);}});})();
</script>
<script>
(function(){const type=document.getElementById('adjustmentType'),minutes=document.querySelector('#adjustmentForm [name="minutes_delta"]'),fields=document.getElementById('postFinalFields'),target=document.getElementById('targetPeriod'),period=document.getElementById('adjustmentPeriod'),reference=document.getElementById('referencePayroll'),Employee=document.querySelector('#adjustmentForm [name="employee_id"]');if(!type||!minutes)return;const basePeriod=period?period.value:'';const sync=function(){const postFinal=type.value==='post_final_correction';if(type.value!=='paid_minutes_delta')minutes.value='';if(fields)fields.classList.toggle('d-none',!postFinal);if(period)period.value=postFinal&&target?target.value:basePeriod;if(postFinal&&reference&&Employee){const option=reference.options[reference.selectedIndex];if(option&&option.dataset.employeeId)Employee.value=option.dataset.employeeId;}};type.addEventListener('change',sync);if(target)target.addEventListener('change',sync);if(reference)reference.addEventListener('change',sync);sync();})();
</script>
<script>
(function(){const csrf=@json($csrf),message=document.getElementById('reviewMessage');function show(type,text){KjHrisUi.setMessage(message,type,text);}document.addEventListener('click',async function(event){const button=event.target.closest('.approval-decision');if(!button)return;const decision=button.dataset.decision;let note='';if(decision!=='approved'){note=window.prompt('Catatan wajib untuk keputusan ini:')||'';if(!note.trim()){show('warning','Catatan wajib diisi.');return;}}if(!window.confirm('Simpan keputusan approval '+decision+'?'))return;button.disabled=true;button.setAttribute('aria-busy','true');const data=new FormData();data.set('_hrd_csrf',csrf);data.set('request_id',button.dataset.requestId);data.set('decision',decision);data.set('note',note);try{const response=await fetch('HRD-Payroll-Approval-Decision',{method:'POST',body:data,headers:{Accept:'application/json'}});const payload=await response.json().catch(()=>null);if(!response.ok||!payload||!payload.status)throw new Error(payload&&payload.message?payload.message:'Keputusan approval belum dapat diproses.');try{await KjHrisUi.refreshFragments(['#payrollReviewRows','#payrollReviewActions','#payrollPeriodStatus','#payrollApprovalSummary']);show('success',payload.message||'Keputusan approval tersimpan.');}catch(error){show('warning','Keputusan tersimpan. '+error.message);}}catch(error){show('danger',error.message);button.disabled=false;button.setAttribute('aria-busy','false');}});})();
</script>
@endsection

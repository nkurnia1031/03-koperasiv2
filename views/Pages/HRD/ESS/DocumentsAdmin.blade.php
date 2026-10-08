@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
    <div class="mb-4"><span class="text-uppercase text-info small font-weight-bold">Administrasi HRD</span><h2 class="mb-1">Dokumen Karyawan</h2><p class="text-muted mb-0">Unggah file privat untuk satu karyawan. Hanya HR berizin dan karyawan terpilih yang dapat mengunduh.</p></div>
    <div id="documentMessage" class="alert d-none" role="status" aria-live="polite"></div>
    <section class="card shadow-sm border-0 mb-4" aria-labelledby="documentUploadTitle">
        <div class="card-header bg-white"><h3 class="h5 mb-0" id="documentUploadTitle">Unggah dokumen</h3></div>
        <div class="card-body">
            @if (count($employees ?? []) === 0)
                <div class="alert alert-warning mb-0">Belum ada karyawan aktif yang dapat menerima dokumen.</div>
            @else
                <form id="documentUploadForm" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                    <div class="form-row align-items-end">
                        <div class="form-group col-lg-4"><label for="documentEmployee">Karyawan penerima *</label><select id="documentEmployee" name="employee_id" class="form-control" required><option value="">Pilih karyawan...</option>@foreach ($employees as $employee)<option value="{{ (int) $employee->id }}">{{ $employee->nama }} · {{ $employee->employee_number }}</option>@endforeach</select></div>
                        <div class="form-group col-lg-5"><label for="employeeDocument">File *</label><input id="employeeDocument" name="document" type="file" class="form-control-file" accept=".pdf,.docx,.xlsx,.pptx,application/pdf" required><small class="form-text text-muted">PDF, DOCX, XLSX, atau PPTX; maksimal {{ number_format((int) $maxUploadBytes / 1048576, 1, ',', '.') }} MB.</small></div>
                        <div class="form-group col-lg-3"><button id="documentUploadButton" type="submit" class="btn btn-info btn-block"><i class="fas fa-upload mr-1" aria-hidden="true"></i>Unggah untuk karyawan</button></div>
                    </div>
                    <p class="small text-muted mb-0">File disimpan privat, tidak dikirim melalui email, dan pencabutan akses dicatat.</p>
                </form>
            @endif
        </div>
    </section>
    <section class="card shadow-sm border-0" aria-labelledby="documentListTitle">
        <div class="card-header bg-white d-flex justify-content-between align-items-center"><h3 class="h5 mb-0" id="documentListTitle">Dokumen terunggah</h3><span class="badge badge-info">{{ count($documents ?? []) }} file</span></div>
        @if (count($documents ?? []) === 0)
            <div class="card-body text-center text-muted py-5">Belum ada dokumen yang dibagikan.</div>
        @else
            <div class="table-responsive"><table class="table table-hover w-100 mb-0"><thead class="thead-light"><tr><th>Nama file</th><th>Karyawan</th><th>Ukuran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($documents as $document)
                    <tr><td><strong>{{ $document->original_name }}</strong><small class="d-block text-muted">{{ $document->created_at }}</small></td><td>{{ $document->employee_name }}<small class="d-block text-muted">{{ $document->employee_number }}</small></td><td>{{ max(1, (int) ceil((int) $document->file_size / 1024)) }} KB</td><td>@if (!empty($document->archived_at))<span class="badge badge-secondary">Diarsipkan · {{ $document->archived_at }}</span>@else<span class="badge badge-success">Aktif</span>@endif</td><td class="text-nowrap">@if (empty($document->archived_at))<a class="btn btn-sm btn-outline-info" href="HRD-ESS-Document-Admin-Download?id={{ (int) $document->id }}">Unduh</a> <button class="btn btn-sm btn-outline-danger archive-document" type="button" data-id="{{ (int) $document->id }}" data-name="{{ htmlspecialchars((string) $document->original_name, ENT_QUOTES, 'UTF-8') }}">Arsipkan</button>@else<span class="text-muted">Akses dicabut</span>@endif</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
</div>
@endsection

@section('js')
<script>
(function(){
    const message=document.getElementById('documentMessage'),form=document.getElementById('documentUploadForm'),uploadButton=document.getElementById('documentUploadButton');
    function show(type,text){message.className='alert alert-'+type;message.textContent=text;message.focus?.();}
    async function post(route,data){const response=await fetch(route,{method:'POST',body:data,headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Permintaan belum dapat diproses.');return payload;}
    form?.addEventListener('submit',async event=>{event.preventDefault();message.className='alert d-none';if(!form.checkValidity()){form.classList.add('was-validated');return;}uploadButton.disabled=true;uploadButton.textContent='Mengunggah...';try{const payload=await post('HRD-ESS-Document-Upload',new FormData(form));show('success',payload.message||'Dokumen berhasil diunggah.');window.setTimeout(()=>window.location.reload(),350);}catch(error){show('danger',error.message);}finally{uploadButton.disabled=false;uploadButton.innerHTML='<i class="fas fa-upload mr-1" aria-hidden="true"></i>Unggah untuk karyawan';}});
    document.addEventListener('click',async event=>{const button=event.target.closest('.archive-document');if(!button)return;if(!window.confirm('Arsipkan “'+button.dataset.name+'”? Karyawan tidak lagi dapat mengunduhnya.'))return;button.disabled=true;const data=new FormData();data.set('_hrd_csrf',@json($csrf));data.set('id',button.dataset.id);try{const payload=await post('HRD-ESS-Document-Archive',data);show('success',payload.message||'Dokumen diarsipkan.');window.setTimeout(()=>window.location.reload(),350);}catch(error){show('danger',error.message);button.disabled=false;}});
})();
</script>
@endsection

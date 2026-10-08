@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
    <div class="mb-4"><span class="text-uppercase text-info small font-weight-bold">Employee self service</span><h2 class="mb-1">Unduhan Saya</h2><p class="text-muted mb-0">Dokumen yang diunggah HR untuk akun Anda.</p></div>
    @if (count($documents ?? []) === 0)
        <div class="card shadow-sm border-0"><div class="card-body text-center py-5"><i class="fas fa-folder-open fa-2x text-muted mb-3" aria-hidden="true"></i><h3 class="h5">Belum ada dokumen</h3><p class="text-muted mb-0">Dokumen resmi yang dibagikan HR akan muncul di halaman ini.</p></div></div>
    @else
        <div class="row">
            @foreach ($documents as $document)
                <div class="col-md-6 col-xl-4 mb-3"><article class="card shadow-sm border-0 h-100"><div class="card-body d-flex flex-column"><div class="d-flex align-items-start"><i class="fas fa-file-alt text-info mr-3 mt-1" aria-hidden="true"></i><div class="flex-grow-1"><h3 class="h6 mb-1">{{ $document->original_name }}</h3><p class="small text-muted mb-2">{{ strtoupper(pathinfo((string) $document->original_name, PATHINFO_EXTENSION)) }} · {{ number_format((int) $document->file_size / 1024, 0, ',', '.') }} KB</p><p class="small text-muted mb-3">Diunggah {{ $document->created_at }}{{ !empty($document->uploaded_by_name) ? ' oleh '.$document->uploaded_by_name : '' }}</p></div></div><a class="btn btn-outline-info btn-sm mt-auto align-self-start" href="HRD-ESS-Document-Download?id={{ (int) $document->id }}"><i class="fas fa-download mr-1" aria-hidden="true"></i>Unduh dokumen</a></div></article></div>
            @endforeach
        </div>
    @endif
</div>
@endsection

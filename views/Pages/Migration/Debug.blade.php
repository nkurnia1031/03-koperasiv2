@extends('Layout.html')

@section('isi')
<div class="row justify-content-center"><div class="col-xl-9"><div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><h5 class="mb-0"><i class="fas fa-stethoscope text-info mr-2"></i>Diagnosis Session & Workspace</h5><a href="Migration-Web" class="btn btn-sm btn-outline-secondary">Kembali</a></div>
    <div class="card-body">
        @if ($error)<div class="alert alert-danger">{{ $error }}</div>@else
            <div class="alert alert-info">Data di bawah adalah metadata diagnosis. Nilai cookie, JWT, password, dan secret tidak ditampilkan.</div>
            <div class="table-responsive"><table class="table table-sm table-bordered"><tbody>
                @foreach ($snapshot as $key => $value)
                    <tr><th style="width:35%">{{ $key }}</th><td>@if (is_array($value))<code>{{ implode(', ', array_map('strval', $value)) ?: '(kosong)' }}</code>@elseif (is_bool($value))<span class="badge badge-{{ $value ? 'success' : 'secondary' }}">{{ $value ? 'true' : 'false' }}</span>@else<code>{{ $value === null || $value === '' ? '(kosong)' : $value }}</code>@endif</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </div>
</div></div></div>
@endsection

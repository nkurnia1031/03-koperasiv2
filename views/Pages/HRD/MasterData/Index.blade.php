@extends('Layout.html')

@section('isi')
    <div class="mb-4"><span class="text-uppercase text-info small font-weight-bold">Master HRD</span><h2 class="mb-1">Data Karyawan & Organisasi</h2><p class="text-muted mb-0">Lookup organisasi dan assignment disiapkan untuk modul HRD berikutnya.</p></div>
    @if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
    <div class="row mb-4">
        @foreach ([['departments','Departemen','fa-sitemap'],['positions','Jabatan','fa-id-badge'],['grades','Grade','fa-layer-group'],['locations','Lokasi Kerja','fa-map-marker-alt'],['schedules','Jadwal Kerja','fa-clock']] as $card)
            <div class="col-md-6 col-xl mb-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><i class="fas {{ $card[2] }} text-info fa-lg mb-3"></i><div class="text-muted small">{{ $card[1] }}</div><div class="h3 mb-0">{{ count($lookups[$card[0]] ?? []) }}</div></div></div></div>
        @endforeach
    </div>
    <div class="row">
        <div class="col-lg-7 mb-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Karyawan dengan Assignment</strong></div><div class="table-responsive"><table class="table table-hover mb-0"><thead class="thead-light"><tr><th>Nomor</th><th>Nama</th><th>Email</th></tr></thead><tbody>@forelse (($employees ?? []) as $employee)<tr><td>{{ $employee->employee_number ?? '-' }}</td><td>{{ $employee->nama ?? '-' }}</td><td>{{ $employee->email ?? '-' }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-4">Belum ada karyawan.</td></tr>@endforelse</tbody></table></div></div></div>
        <div class="col-lg-5 mb-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Langkah berikutnya</strong></div><div class="card-body text-muted"><p><i class="fas fa-check text-success mr-2"></i>Master organisasi sudah tersedia.</p><p><i class="fas fa-arrow-right text-info mr-2"></i>Hubungkan karyawan ke departemen, jabatan, grade, lokasi, dan jadwal kerja.</p><p class="mb-0"><small>Pengelolaan assignment lengkap akan diperluas setelah modul approval tersedia.</small></p></div></div></div>
    </div>
@endsection

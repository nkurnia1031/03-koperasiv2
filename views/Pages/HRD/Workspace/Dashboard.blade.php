@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-left-info">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase text-info small font-weight-bold">Workspace aktif</div>
                        <h3 class="mb-1">HRIS KJPPT</h3>
                        <p class="mb-0 text-muted">Kelola data karyawan dan organisasi tanpa login ulang.</p>
                    </div>
                    @if (in_array('cooperative', $availableWorkspaces ?? [], true))
                        <form method="post" action="Workspace-Switch" class="mt-3 mt-md-0">
                            <input type="hidden" name="workspace" value="cooperative">
                            <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}">
                            <button class="btn btn-outline-primary" type="submit"><i class="fas fa-exchange-alt mr-1"></i> Kembali ke Kelola Koperasi</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        @forelse (array_values(array_filter($navigation, fn ($item) => $item['route'] !== 'HRD-Dashboard')) as $item)
            <div class="col-md-4 mb-3">
                <a href="{{ $item['route'] }}" class="card shadow-sm h-100 text-decoration-none">
                    <div class="card-body"><i class="{{ $item['icon'] }} text-info fa-lg mb-3"></i><h5 class="text-dark">{{ $item['label'] }}</h5><p class="text-muted mb-0">Buka modul {{ $item['label'] }}.</p></div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-info">Modul HRD lain akan muncul sesuai izin akun Anda.</div></div>
        @endforelse
    </div>
</div>
@endsection

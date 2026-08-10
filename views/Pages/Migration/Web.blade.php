@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
<div class="row justify-content-center">
    <div class="col-xl-9">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-database text-info mr-2"></i>Migration Deployment</h5></div>
            <div class="card-body">
                <div class="alert alert-warning"><strong>Operasi sensitif.</strong> Jalankan hanya setelah backup database dan pastikan tidak ada deployment lain yang sedang mengubah schema.</div>
                @if (!$status['enabled'])
                    <div class="alert alert-secondary mb-0">Runner web belum diaktifkan. Set <code>MIGRATION_WEB_ENABLED=true</code> dan <code>MIGRATION_WEB_SECRET</code> pada environment production.</div>
                @else
                    @if ($error)<div class="alert alert-danger">{{ $error }}</div>@endif
                    @if ($result && empty($error))<div class="alert alert-success">Migration selesai diproses. Pending saat ini: <strong>{{ (int)($status['pending_count'] ?? 0) }}</strong>.</div>@endif
                    <div class="row text-center mb-4">
                        <div class="col-sm-4 mb-2"><div class="border rounded p-3"><div class="small text-muted">Pending</div><strong class="h4">{{ (int)($status['pending_count'] ?? 0) }}</strong></div></div>
                        <div class="col-sm-4 mb-2"><div class="border rounded p-3"><div class="small text-muted">Total</div><strong class="h4">{{ count($status['migrations'] ?? []) }}</strong></div></div>
                        <div class="col-sm-4 mb-2"><div class="border rounded p-3"><div class="small text-muted">Environment</div><strong class="h5">web/.env</strong></div></div>
                    </div>
                    <form method="post" action="Migration-Web-Run" autocomplete="off" onsubmit="return confirm('Jalankan seluruh migration pending pada database aktif? Pastikan backup sudah tersedia.');">
                        <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                        <div class="form-group"><label for="migrationSecret">Migration secret</label><input id="migrationSecret" name="migration_secret" type="password" class="form-control" required minlength="32" autocomplete="current-password"><small class="form-text text-muted">Secret hanya dikirim melalui POST dan tidak ditampilkan kembali.</small></div>
                        <button type="submit" class="btn btn-info"><i class="fas fa-play mr-1"></i>Jalankan Migration Pending</button>
                    </form>
                    <hr>
                    <form method="post" action="Migration-Web-Debug" autocomplete="off">
                        <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                        <div class="form-group"><label for="debugMigrationSecret">Secret untuk diagnosis</label><input id="debugMigrationSecret" name="migration_secret" type="password" class="form-control" required minlength="32" autocomplete="off"></div>
                        <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-stethoscope mr-1"></i>Lihat Diagnosis Session</button>
                    </form>
                    @if (!empty($status['migrations']))
                        <hr><h6>Daftar Migration</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Status</th><th>ID</th><th>Nama</th></tr></thead><tbody>@foreach ($status['migrations'] as $migration)<tr><td><span class="badge badge-{{ ($migration['migration_status'] ?? '') === 'down' ? 'warning' : 'success' }}">{{ $migration['migration_status'] ?? '-' }}</span></td><td>{{ trim($migration['migration_id'] ?? '-') }}</td><td>{{ $migration['migration_name'] ?? '-' }}</td></tr>@endforeach</tbody></table></div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

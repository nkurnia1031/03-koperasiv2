@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
@php
    $backup = $status['backup'] ?? [];
    $latestBackup = $backup['latest'] ?? null;
    $rollback = $status['rollback_preview'] ?? null;
    $migrationCount = count($status['migrations'] ?? []);
    $diagnostic = $backup['last_diagnostic'] ?? $backup['diagnostic'] ?? null;
@endphp
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between">
                <div><h5 class="mb-1"><i class="fas fa-database text-info mr-2" aria-hidden="true"></i>Migration Deployment</h5><small class="text-muted">Operasi schema hanya untuk Admin dan dilakukan pada database aktif.</small></div>
                <span class="badge badge-{{ ($status['enabled'] ?? false) ? 'success' : 'secondary' }}">{{ ($status['enabled'] ?? false) ? 'Aktif sementara' : 'Nonaktif' }}</span>
            </div>
            <div class="card-body">
                <div class="alert alert-warning"><strong>Operasi sensitif.</strong> Setiap migrasi atau rollback wajib membuat backup penuh terverifikasi terlebih dahulu. Backup disimpan di luar web root.</div>
                @if (!($status['enabled'] ?? false))
                    <div class="alert alert-secondary mb-0">Runner web belum diaktifkan. Set <code>MIGRATION_WEB_ENABLED=true</code>, secret minimal 32 karakter, dan folder backup privat pada environment server.</div>
                @else
                    @if ($error)<div class="alert alert-danger" role="alert">{{ $error }}</div>@endif
                    @if (!empty($status['status_error']))<div class="alert alert-danger" role="alert">{{ $status['status_error'] }}</div>@endif
                    @if ($result && empty($error))
                        @if (($result['status'] ?? '') === 'no_pending')
                            <div class="alert alert-info" role="status">{{ $result['message'] ?? 'Tidak ada migration pending.' }}</div>
                        @else
                            <div class="alert alert-success" role="status">Operasi <strong>{{ $result['action'] ?? 'database' }}</strong> selesai. Backup terverifikasi dibuat sebelum operasi dijalankan.</div>
                        @endif
                    @endif
                    <div class="row text-center mb-4">
                        <div class="col-sm-4 mb-2"><div class="border rounded p-3 h-100"><div class="small text-muted">Migration pending</div><strong class="h4">{{ (int)($status['pending_count'] ?? 0) }}</strong></div></div>
                        <div class="col-sm-4 mb-2"><div class="border rounded p-3 h-100"><div class="small text-muted">Total migration</div><strong class="h4">{{ $migrationCount }}</strong></div></div>
                        <div class="col-sm-4 mb-2"><div class="border rounded p-3 h-100"><div class="small text-muted">Kesiapan backup</div><strong class="h6 text-{{ ($backup['ready'] ?? false) ? 'success' : 'danger' }}">{{ ($backup['ready'] ?? false) ? 'Siap' : 'Belum siap' }}</strong></div></div>
                    </div>

                    @if (!($backup['ready'] ?? false))
                        <div class="alert alert-danger"><strong>Migration diblokir.</strong> {{ $backup['message'] ?? 'Backup belum siap.' }}</div>
                    @endif
                    @if (is_array($diagnostic) && !empty($diagnostic['copy_text']))
                        <div class="card border-danger mb-3">
                            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between">
                                <strong><i class="fas fa-stethoscope text-danger mr-1" aria-hidden="true"></i>Log diagnosis terakhir</strong>
                                <span class="small text-muted">Kode: {{ $diagnostic['diagnostic_id'] ?? '-' }}</span>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted mb-2">Salin teks berikut dan kirimkan kepada administrator. Secret, password, dan isi database tidak dicatat.</p>
                                <textarea id="migrationDiagnostic" class="form-control text-monospace small" rows="8" readonly>{{ $diagnostic['copy_text'] }}</textarea>
                                <button type="button" class="btn btn-outline-danger btn-sm mt-2" data-copy-target="migrationDiagnostic"><i class="fas fa-copy mr-1" aria-hidden="true"></i>Salin log diagnosis</button>
                                @if (($diagnostic['logged'] ?? false) === true)
                                    <span class="small text-muted ml-2">File privat: {{ $diagnostic['log_file'] ?? 'migration-web-diagnostics.jsonl' }}</span>
                                @else
                                    <span class="small text-warning ml-2">File log privat belum dapat ditulis; teks di atas tetap dapat disalin.</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="card border-info h-100">
                                <div class="card-header bg-white"><strong><i class="fas fa-play-circle text-info mr-1" aria-hidden="true"></i>Migrasi Pending</strong></div>
                                <div class="card-body">
                                    <p class="small text-muted">Membuat backup penuh, lalu menjalankan seluruh migration pending Phinx. Tidak menghapus database.</p>
                                    <form method="post" action="Migration-Web-Run" autocomplete="off" onsubmit="return confirm('Buat backup penuh lalu jalankan seluruh migration pending?');">
                                        <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                        <label for="migrationSecret">Migration secret</label>
                                        <input id="migrationSecret" name="migration_secret" type="password" class="form-control mb-2" required minlength="32" autocomplete="current-password">
                                        <button type="submit" class="btn btn-info" {{ !($backup['ready'] ?? false) ? 'disabled' : '' }}><i class="fas fa-play mr-1" aria-hidden="true"></i>Jalankan Pending</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 mb-3">
                            <div class="card border-warning h-100">
                                <div class="card-header bg-white"><strong><i class="fas fa-undo text-warning mr-1" aria-hidden="true"></i>Rollback Batch Terakhir</strong></div>
                                <div class="card-body">
                                    @if (($rollback['available'] ?? false) === true)
                                        <p class="small text-muted">Migration yang diturunkan: <strong>{{ implode(', ', $rollback['applied_versions'] ?? []) }}</strong>. Target: {{ $rollback['target_version'] ?? 0 }}.</p>
                                        <form method="post" action="Migration-Web-Rollback" autocomplete="off" onsubmit="return confirm('Backup penuh dibuat lebih dulu. Lanjutkan rollback batch terakhir?');">
                                            <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                            <label for="rollbackConfirm" class="small">Ketik <code>ROLLBACK BATCH</code></label>
                                            <input id="rollbackConfirm" name="rollback_confirm" type="text" class="form-control mb-2" required pattern="ROLLBACK BATCH" autocomplete="off">
                                            <label for="rollbackSecret">Migration secret</label>
                                            <input id="rollbackSecret" name="migration_secret" type="password" class="form-control mb-2" required minlength="32" autocomplete="current-password">
                                            <button type="submit" class="btn btn-warning text-dark" {{ !($backup['ready'] ?? false) ? 'disabled' : '' }}><i class="fas fa-undo mr-1" aria-hidden="true"></i>Rollback Batch Terakhir</button>
                                        </form>
                                    @else
                                        <p class="small text-muted mb-0">{{ $rollback['message'] ?? 'Belum ada batch yang dapat di-rollback.' }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body">
                            <h6 class="font-weight-bold">Backup dan pemulihan</h6>
                            <div class="d-flex flex-wrap align-items-end">
                                <form method="post" action="Migration-Web-Backup" class="mr-2 mb-2" onsubmit="return confirm('Buat backup database penuh sekarang?');">
                                    <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                    <label for="backupSecret" class="small mb-1">Secret</label>
                                    <input id="backupSecret" name="migration_secret" type="password" class="form-control form-control-sm mb-2" required minlength="32" autocomplete="current-password">
                                    <button class="btn btn-outline-info btn-sm" type="submit" {{ !($backup['ready'] ?? false) ? 'disabled' : '' }}><i class="fas fa-save mr-1" aria-hidden="true"></i>Buat Backup Sekarang</button>
                                </form>
                                @if (is_array($latestBackup))
                                    <div class="mb-2 mr-3 small"><div class="text-muted">Backup terverifikasi terakhir</div><strong>{{ $latestBackup['finished_at'] ?? '-' }}</strong><br><span class="text-monospace">{{ $latestBackup['sha256'] ?? '-' }}</span></div>
                                    <a class="btn btn-outline-secondary btn-sm mb-2 mr-2" href="Migration-Web-Backup-Download?key={{ urlencode((string)($latestBackup['backup_id'] ?? '')) }}"><i class="fas fa-download mr-1" aria-hidden="true"></i>Download Backup</a>
                                    <form method="post" action="Migration-Web-Restore" class="mb-2" onsubmit="return confirm('Database aktif akan dikembalikan ke backup terverifikasi terakhir. Lanjutkan?');">
                                        <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                        <label for="restoreConfirm" class="small">Ketik <code>RESTORE LAST BACKUP</code></label>
                                        <input id="restoreConfirm" name="restore_confirm" type="text" class="form-control form-control-sm mb-2" required pattern="RESTORE LAST BACKUP" autocomplete="off">
                                        <label for="restoreSecret" class="small mb-1">Secret pemulihan</label>
                                        <input id="restoreSecret" name="migration_secret" type="password" class="form-control form-control-sm mb-2" required minlength="32" autocomplete="current-password">
                                        <button class="btn btn-outline-danger btn-sm" type="submit"><i class="fas fa-history mr-1" aria-hidden="true"></i>Pulihkan Backup Terakhir</button>
                                    </form>
                                @else
                                    <p class="small text-muted mb-2">Belum ada backup terverifikasi.</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="card border-primary mb-3">
                        <div class="card-header bg-white"><strong><i class="fas fa-file-archive text-primary mr-1" aria-hidden="true"></i>Upload ZIP Release</strong></div>
                        <div class="card-body">
                            <p class="small text-muted mb-2">Upload ZIP menerapkan file aplikasi yang telah ditandatangani manifest. Updater stabil berada di <code>deployment/</code> dan sengaja tidak boleh ikut masuk ZIP, sehingga proses tetap berjalan walaupun <code>index.php</code>, controller, atau view sedang diganti.</p>
                            <div class="alert alert-warning small"><strong>Database tidak disentuh otomatis.</strong> Setelah file berhasil diterapkan, lakukan pemeriksaan halaman lalu gunakan <strong>Migrasi Pending</strong> untuk migration database. Backup database tetap wajib dibuat sebelum migrasi.</div>
                            @if (is_array($releaseUpload))
                                <form method="post" action="deployment/release-updater.php" enctype="multipart/form-data" autocomplete="off">
                                    <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                    <input type="hidden" name="_release_timestamp" value="{{ $releaseUpload['timestamp'] ?? '' }}">
                                    <input type="hidden" name="_release_token" value="{{ $releaseUpload['token'] ?? '' }}">
                                    <div class="form-row align-items-end">
                                        <div class="col-md-5 mb-2"><label for="releaseZip">ZIP release</label><input id="releaseZip" name="release_zip" type="file" class="form-control-file" accept=".zip,application/zip" required><small class="form-text text-muted">Wajib berisi <code>release-manifest.json</code> dan checksum setiap file.</small></div>
                                        <div class="col-md-4 mb-2"><label for="releaseSecret">Migration secret</label><input id="releaseSecret" name="migration_secret" type="password" class="form-control" minlength="32" autocomplete="current-password" required></div>
                                        <div class="col-md-3 mb-2"><button type="submit" class="btn btn-primary btn-block"><i class="fas fa-upload mr-1" aria-hidden="true"></i>Validasi &amp; Terapkan</button></div>
                                    </div>
                                </form>
                            @else
                                <div class="alert alert-secondary mb-0">Updater ZIP aktif setelah <code>MIGRATION_WEB_ENABLED=true</code> dan secret minimal 32 karakter. Pastikan folder release privat sudah dikonfigurasi di luar web root.</div>
                            @endif
                        </div>
                    </div>

                    <form method="post" action="Migration-Web-Debug" autocomplete="off" class="mb-4">
                        <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                        <div class="form-row align-items-end"><div class="col-md-8"><label for="debugMigrationSecret">Secret untuk diagnosis</label><input id="debugMigrationSecret" name="migration_secret" type="password" class="form-control" required minlength="32" autocomplete="off"></div><div class="col-md-4 mt-2 mt-md-0"><button type="submit" class="btn btn-outline-secondary"><i class="fas fa-stethoscope mr-1" aria-hidden="true"></i>Lihat Diagnosis Session</button></div></div>
                    </form>

                    @if (!empty($status['migrations']))
                        <h6>Daftar Migration</h6>
                        <div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>Status</th><th>ID</th><th>Nama</th></tr></thead><tbody>@foreach ($status['migrations'] as $migration)<tr><td><span class="badge badge-{{ ($migration['migration_status'] ?? '') === 'down' ? 'warning' : 'success' }}">{{ $migration['migration_status'] ?? '-' }}</span></td><td>{{ trim($migration['migration_id'] ?? '-') }}</td><td>{{ $migration['migration_name'] ?? '-' }}</td></tr>@endforeach</tbody></table></div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('js')
<script>
(function () {
    document.querySelectorAll('[data-copy-target]').forEach(function (button) {
        button.addEventListener('click', function () {
            var target = document.getElementById(button.getAttribute('data-copy-target'));
            if (!target) return;
            target.select();
            target.setSelectionRange(0, target.value.length);
            var copied = function () {
                var original = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check mr-1" aria-hidden="true"></i>Tersalin';
                setTimeout(function () { button.innerHTML = original; }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(target.value).then(copied).catch(function () {
                    document.execCommand('copy');
                    copied();
                });
                return;
            }
            document.execCommand('copy');
            copied();
        });
    });
}());
</script>
@endsection

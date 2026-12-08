@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
@php
    $backup = $status['backup'] ?? [];
    $latestBackup = $backup['latest'] ?? null;
    $rollback = $status['rollback_preview'] ?? null;
    $migrationCount = count($status['migrations'] ?? []);
    $diagnostic = $backup['last_diagnostic'] ?? $backup['diagnostic'] ?? null;
    $whitelist = is_array($whitelist ?? null) ? $whitelist : ['ready' => false, 'entries' => [], 'active_entries' => [], 'effective_active_count' => 0];
    $activeSuperadminCount = (int) ($whitelist['effective_active_count'] ?? 0);
    $salaryProposalImport = is_array($salaryProposalImport ?? null) ? $salaryProposalImport : ['staged' => false, 'row_count' => 0, 'matched_count' => 0, 'new_count' => 0, 'worker_number_match_count' => 0, 'name_match_count' => 0, 'name_mismatch_count' => 0, 'name_mismatch_rows' => [], 'skipped_count' => 0, 'skipped_rows' => [], 'skipped' => [], 'tariff_count' => 0, 'created_at' => null];
    $proposalMigrationPending = false;
    foreach (($status['migrations'] ?? []) as $migrationItem) {
        if (is_array($migrationItem) && (string) ($migrationItem['migration_id'] ?? '') === '20261010020000' && ($migrationItem['migration_status'] ?? '') === 'down') {
            $proposalMigrationPending = true;
            break;
        }
    }
    $canRunMigrations = (bool) ($backup['ready'] ?? false) && (!$proposalMigrationPending || ($salaryProposalImport['staged'] ?? false));
    $canRevokeAnySuperadmin = false;
    foreach (($whitelist['active_entries'] ?? []) as $activeEntry) {
        if (!($activeEntry['account_active'] ?? false) || $activeSuperadminCount > 1) {
            $canRevokeAnySuperadmin = true;
            break;
        }
    }
@endphp
@section('css')
<style>
    body.migration-web-page .topbar h5,
    body.migration-web-page .topbar .text-gray-600,
    body.migration-web-page .migration-web-content,
    body.migration-web-page .migration-web-content h1,
    body.migration-web-page .migration-web-content h2,
    body.migration-web-page .migration-web-content label,
    body.migration-web-page .migration-web-content strong,
    body.migration-web-page .migration-web-content .text-muted,
    body.migration-web-page .migration-web-content .text-success { color: #1f2933 !important; }
    body.migration-web-page .migration-web-content .badge-success,
    body.migration-web-page .migration-web-content .btn-info,
    body.migration-web-page .migration-web-content .btn-outline-info,
    body.migration-web-page .migration-web-content .btn-outline-secondary,
    body.migration-web-page .migration-web-content table,
    body.migration-web-page .migration-web-content th,
    body.migration-web-page .migration-web-content td { color: #1f2933 !important; }
    body.migration-web-page .copyright { color: #1f2933 !important; }
    body.migration-web-page .migration-web-content textarea { color: #1f2933 !important; }
    body.migration-web-page .migration-web-content .btn-outline-danger { color: #a61b1b !important; }
</style>
@endsection
<div class="row justify-content-center migration-web-content">
    <div class="col-12 col-xl-10">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between">
                <div><h1 class="h5 mb-1"><i class="fas fa-database text-info mr-2" aria-hidden="true"></i>Migration Deployment</h1><small class="text-muted">Operasi schema hanya untuk superadmin dan dijalankan pada database aktif.</small></div>
                <span class="badge badge-{{ ($status['enabled'] ?? false) ? 'success' : 'secondary' }}">{{ ($status['enabled'] ?? false) ? 'Aktif sementara' : 'Nonaktif' }}</span>
            </div>
            <div class="card-body">
                <div class="alert alert-warning"><strong>Operasi sensitif.</strong> Setiap migrasi atau rollback wajib membuat backup penuh terverifikasi terlebih dahulu. Backup disimpan di luar web root.</div>
                @if ($error)<div class="alert alert-danger" role="alert">{{ $error }}</div>@endif
                @if ($result && in_array(($result['action'] ?? ''), ['superadmin_whitelist_added', 'superadmin_whitelist_revoked'], true))
                    <div class="alert alert-success" role="status">{{ $result['message'] ?? 'Whitelist superadmin berhasil diperbarui.' }}</div>
                @endif

                @include('Komponen.DemoReadiness')

                <section class="card border-primary mb-4" aria-labelledby="superadminWhitelistTitle">
                    <div class="card-header bg-white">
                        <h2 id="superadminWhitelistTitle" class="h6 mb-0"><i class="fas fa-user-shield text-primary mr-1" aria-hidden="true"></i>Whitelist Superadmin</h2>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted">Akses penuh ditentukan dari <strong>nomorPekerja</strong> akun yang sedang login dan status akun aktif. Setiap perubahan memerlukan CSRF dan migration secret; hasilnya masuk audit.</p>
                        @if ($whitelist['bootstrap_available'] ?? false)
                            <div class="alert alert-info" role="status">Belum ada superadmin yang terhubung ke akun aktif. Admin dapat mengakses Migration Web sementara untuk menyiapkan superadmin. Pembatasan kembali khusus superadmin otomatis setelah akun aktif masuk whitelist.</div>
                        @endif
                        @if (!($whitelist['ready'] ?? false))
                            <div class="alert alert-info" role="status">
                                Daftar permanen belum tersedia. Migration awal akan memasukkan nomor <code>000000</code> dan <code>111111</code>. Akun nonaktif atau nomor yang belum terhubung tidak dihitung sebagai superadmin tersedia.
                            </div>
                            <div class="table-responsive" aria-label="Nomor bootstrap superadmin">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead><tr><th scope="col">Nomor pekerja</th><th scope="col">Sumber akses</th></tr></thead>
                                    <tbody>
                                        @foreach (($whitelist['entries'] ?? []) as $entry)
                                            <tr><td>{{ $entry['nomorPekerja'] ?? '' }}</td><td>Bootstrap sementara sampai migration awal diterapkan</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            @if (!empty($whitelist['entries']))
                                <div class="table-responsive mb-3" aria-label="Daftar nomor superadmin">
                                    <table class="table table-sm table-striped table-bordered mb-0">
                                        <thead><tr><th scope="col">Nomor pekerja</th><th scope="col">Status</th><th scope="col">Akun</th><th scope="col">Tanggal perubahan</th></tr></thead>
                                        <tbody>
                                            @foreach ($whitelist['entries'] as $entry)
                                                <tr>
                                                    <td>{{ $entry['nomorPekerja'] ?? '' }}</td>
                                                    <td>{{ !($entry['is_active'] ?? false) ? 'Dicabut' : (($entry['account_active'] ?? false) ? 'Aktif' : 'Tidak efektif — akun nonaktif atau belum terhubung') }}</td>
                                                    <td>{{ ($entry['account_active'] ?? false) ? 'Terhubung ke akun aktif' : (($entry['account_linked'] ?? false) ? 'Akun terhubung tetapi nonaktif' : 'Belum terhubung ke akun dengan nomor yang sama') }}</td>
                                                    <td>{{ ($entry['is_active'] ?? false) ? ($entry['created_at'] ?? '-') : ($entry['revoked_at'] ?? '-') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="alert alert-secondary" role="status">Belum ada nomor superadmin pada daftar.</div>
                            @endif

                            <div class="row">
                                <div class="col-lg-6 mb-3">
                                    <div class="border rounded p-3 h-100">
                                        <h3 class="h6">Tambah atau aktifkan kembali</h3>
                                        <p class="small text-muted">Nomor harus cocok dengan tepat satu akun aktif pada `anggota.nomorPekerja`.</p>
                                        <form method="post" action="Migration-Web" autocomplete="off">
                                            <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                            <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
                                            <input type="hidden" name="whitelist_action" value="add">
                                            <label for="superadminWorkerNumber">No. Pekerja</label>
                                            <input id="superadminWorkerNumber" name="whitelist_worker_number" type="text" class="form-control mb-2" maxlength="64" required autocomplete="off">
                                            <label for="superadminAddSecret">Migration secret untuk aksi ini</label>
                                            <input id="superadminAddSecret" name="migration_secret" type="password" class="form-control mb-2" required minlength="32" autocomplete="new-password">
                                            <button type="submit" class="btn btn-primary" {{ !($status['enabled'] ?? false) ? 'disabled' : '' }}>Tambah ke whitelist</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="col-lg-6 mb-3">
                                    <div class="border rounded p-3 h-100">
                                        <h3 class="h6">Cabut akses superadmin</h3>
                                        <p class="small text-muted">Akun dan histori tetap disimpan; akses penuh berakhir pada permintaan berikutnya.</p>
                                        <form method="post" action="Migration-Web" autocomplete="off" onsubmit="return confirm('Cabut akses superadmin untuk nomor pekerja yang dipilih?');">
                                            <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                            <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
                                            <input type="hidden" name="whitelist_action" value="revoke">
                                            <label for="superadminRevokeNumber">Pilih No. Pekerja</label>
                                            <select id="superadminRevokeNumber" name="whitelist_worker_number" class="form-control mb-2" required {{ empty($whitelist['active_entries']) || !$canRevokeAnySuperadmin ? 'disabled' : '' }}>
                                                <option value="">Pilih nomor pekerja</option>
                                                @foreach (($whitelist['active_entries'] ?? []) as $entry)
                                                    <option value="{{ $entry['nomorPekerja'] ?? '' }}" {{ ($activeSuperadminCount <= 1 && ($entry['account_linked'] ?? false)) ? 'disabled' : '' }}>{{ $entry['nomorPekerja'] ?? '' }}{{ !($entry['account_linked'] ?? false) ? ' (akun belum terhubung)' : '' }}</option>
                                                @endforeach
                                            </select>
                                            <label for="superadminRevokeSecret">Migration secret untuk aksi ini</label>
                                            <input id="superadminRevokeSecret" name="migration_secret" type="password" class="form-control mb-2" required minlength="32" autocomplete="new-password" {{ empty($whitelist['active_entries']) || !$canRevokeAnySuperadmin ? 'disabled' : '' }}>
                                            <button type="submit" class="btn btn-outline-danger" {{ !($status['enabled'] ?? false) || empty($whitelist['active_entries']) || !$canRevokeAnySuperadmin ? 'disabled' : '' }}>Cabut akses</button>
                                            @if (!$canRevokeAnySuperadmin)<small class="form-text text-muted">Akses superadmin aktif terakhir tidak dapat dicabut.</small>@endif
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @if (!($status['enabled'] ?? false))
                                <div class="alert alert-secondary mb-0" role="status">Aksi whitelist terkunci sampai runner web-migration diaktifkan. Migration secret tetap harus dimasukkan setiap kali melakukan perubahan.</div>
                            @endif
                        @endif
                    </div>
                </section>

                @if (!($status['enabled'] ?? false))
                    <div class="alert alert-secondary mb-0">Runner web belum diaktifkan. Set <code>MIGRATION_WEB_ENABLED=true</code>, secret minimal 32 karakter, dan folder backup privat pada environment server.</div>
                @else
                    @if (!empty($status['status_error']))<div class="alert alert-danger" role="alert">{{ $status['status_error'] }}</div>@endif
                    @if (($result['action'] ?? '') === 'salary_proposal_import_preview')
                        @if ($result['staged'] ?? false)
                            <div class="alert alert-success" role="status" aria-live="polite">
                                <strong>Pratinjau lolos.</strong> {{ max(0, (int) ($result['row_count'] ?? 0) - (int) ($result['skipped_count'] ?? 0)) }} baris karyawan siap diproses; {{ (int) ($result['matched_count'] ?? 0) }} cocok ke akun HRIS (Nopek {{ (int) ($result['worker_number_match_count'] ?? 0) }}, nama {{ (int) ($result['name_match_count'] ?? 0) }}), {{ (int) ($result['new_count'] ?? 0) }} akun baru akan berstatus tertunda, dan {{ (int) ($result['tariff_count'] ?? 0) }} tarif diperiksa. Belum ada data database yang diubah.
                            </div>
                            @if (!empty($result['skipped']))
                                <div class="alert alert-warning" role="status">
                                    <strong>Baris dilewati tanpa mengubah akun:</strong>
                                    <ul class="mb-0 mt-1">@foreach ($result['skipped'] as $skippedRow)<li>@if (($skippedRow['code'] ?? '') === 'worker_number_owned_by_cooperative_member') Nopek pada baris karyawan yang hanya terdaftar sebagai anggota koperasi: baris @else {{ $skippedRow['code'] ?? 'baris dilewati' }}: baris @endif{{ implode(', ', $skippedRow['rows'] ?? []) }}</li>@endforeach</ul>
                                </div>
                            @endif
                            @if (!empty($result['name_mismatch_rows']))
                                <div class="alert alert-warning" role="status">Nopek cocok ke profil HRIS, tetapi nama workbook berbeda pada baris {{ implode(', ', $result['name_mismatch_rows']) }}. Import memakai akun pemilik Nopek dan mempertahankan nama serta Nopek yang tersimpan.</div>
                            @endif
                        @else
                            <div class="alert alert-danger" role="alert" aria-live="assertive">
                                <strong>Import dihentikan sebelum perubahan.</strong> Koreksi konflik workbook/database berikut, lalu unggah ulang.
                                @if (!empty($result['conflicts']))
                                    <ul class="mb-0 mt-2">@foreach ($result['conflicts'] as $conflict)<li><code>{{ $conflict['code'] ?? 'conflict' }}</code> — baris {{ implode(', ', $conflict['rows'] ?? []) }}</li>@endforeach</ul>
                                @else
                                    <p class="mb-0 mt-1">Workbook tidak dapat diproses.</p>
                                @endif
                            </div>
                        @endif
                    @endif
                    <section class="card border-primary mb-4" aria-labelledby="salaryProposalImportTitle">
                        <div class="card-header bg-white"><h2 id="salaryProposalImportTitle" class="h6 mb-0"><i class="fas fa-file-import text-primary mr-1" aria-hidden="true"></i>Import Usulan Gaji dan Tarif Dinas</h2></div>
                        <div class="card-body">
                            <p class="small text-muted">Nopek menjadi kunci pencocokan utama; nama dipakai bila Nopek belum terdaftar pada akun. Baris Nopek milik anggota koperasi tanpa profil HRIS dilewati. Pratinjau juga memeriksa tanggal payroll, komponen gaji, dan tarif dinas tanpa mengubah database. Payload detail disimpan privat di luar web root dan dihapus setelah migration berhasil.</p>
                            @if ($salaryProposalImport['staged'] ?? false)
                                <div class="alert alert-info" role="status">Workbook tervalidasi dan siap dipakai Migration-Web: {{ max(0, (int) ($salaryProposalImport['row_count'] ?? 0) - (int) ($salaryProposalImport['skipped_count'] ?? 0)) }} baris diproses; cocok Nopek {{ (int) ($salaryProposalImport['worker_number_match_count'] ?? 0) }}, cocok nama {{ (int) ($salaryProposalImport['name_match_count'] ?? 0) }}, {{ (int) ($salaryProposalImport['new_count'] ?? 0) }} akun pending, {{ (int) ($salaryProposalImport['tariff_count'] ?? 0) }} tarif. {{ (int) ($salaryProposalImport['skipped_count'] ?? 0) }} baris dilewati. Waktu staging: {{ $salaryProposalImport['created_at'] ?? '-' }}.</div>
                                @if (!empty($salaryProposalImport['name_mismatch_rows']))
                                    <div class="alert alert-warning" role="status">Nama workbook berbeda dengan profil HRIS pada baris {{ implode(', ', $salaryProposalImport['name_mismatch_rows']) }}. Import memakai akun pemilik Nopek dan mempertahankan nama serta Nopek tersimpan.</div>
                                @endif
                                @if (!empty($salaryProposalImport['skipped']))
                                    <div class="alert alert-warning" role="status"><strong>Baris dilewati tanpa mengubah akun:</strong><ul class="mb-0 mt-1">@foreach ($salaryProposalImport['skipped'] as $skippedRow)<li>@if (($skippedRow['code'] ?? '') === 'worker_number_owned_by_cooperative_member') Nopek pada akun anggota koperasi tanpa profil HRIS: baris @else {{ $skippedRow['code'] ?? 'baris dilewati' }}: baris @endif{{ implode(', ', $skippedRow['rows'] ?? []) }}</li>@endforeach</ul></div>
                                @endif
                            @else
                                <div class="alert alert-secondary" role="status">Belum ada workbook tervalidasi. Migration import tidak dapat dijalankan sebelum pratinjau lolos.</div>
                            @endif
                            <form method="post" action="Migration-Web-Import-Preview" enctype="multipart/form-data" autocomplete="off">
                                <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
                                <div class="form-row align-items-end">
                                    <div class="form-group col-lg-5 mb-2"><label for="salaryProposalWorkbook">Workbook XLSX</label><input id="salaryProposalWorkbook" name="salary_proposal_workbook" type="file" class="form-control-file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required><small class="form-text text-muted">Maksimal 15 MB. Data personal dan nominal tidak ditampilkan pada pratinjau.</small></div>
                                    <div class="form-group col-lg-5 mb-2"><label for="salaryProposalMigrationSecret">Migration secret untuk aksi ini</label><input id="salaryProposalMigrationSecret" name="migration_secret" type="password" class="form-control" required minlength="32" autocomplete="new-password"></div>
                                    <div class="form-group col-lg-2 mb-2"><button type="submit" class="btn btn-primary btn-block" {{ !($status['enabled'] ?? false) ? 'disabled' : '' }}><i class="fas fa-search mr-1" aria-hidden="true"></i>Pratinjau workbook</button></div>
                                </div>
                            </form>
                        </div>
                    </section>
                    @if ($result && empty($error) && !in_array(($result['action'] ?? ''), ['superadmin_whitelist_added', 'superadmin_whitelist_revoked', 'salary_proposal_import_preview'], true))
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
                                <label for="migrationDiagnostic" class="sr-only">Log diagnosis yang dapat disalin</label>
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
                                        <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
                                        <label for="migrationSecret">Migration secret</label>
                                        <input id="migrationSecret" name="migration_secret" type="password" class="form-control mb-2" required minlength="32" autocomplete="current-password">
                                        <button type="submit" class="btn btn-info" {{ !$canRunMigrations ? 'disabled' : '' }}><i class="fas fa-play mr-1" aria-hidden="true"></i>Jalankan Pending</button>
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
                                            <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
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
                            <h2 class="h6 font-weight-bold">Backup dan pemulihan</h2>
                            <div class="d-flex flex-wrap align-items-end">
                                <form method="post" action="Migration-Web-Backup" class="mr-2 mb-2" onsubmit="return confirm('Buat backup database penuh sekarang?');">
                                    <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                    <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
                                    <label for="backupSecret" class="small mb-1">Secret</label>
                                    <input id="backupSecret" name="migration_secret" type="password" class="form-control form-control-sm mb-2" required minlength="32" autocomplete="current-password">
                                    <button class="btn btn-outline-info btn-sm" type="submit" {{ !($backup['ready'] ?? false) ? 'disabled' : '' }}><i class="fas fa-save mr-1" aria-hidden="true"></i>Buat Backup Sekarang</button>
                                </form>
                                @if (is_array($latestBackup))
                                    <div class="mb-2 mr-3 small"><div class="text-muted">Backup terverifikasi terakhir</div><strong>{{ $latestBackup['finished_at'] ?? '-' }}</strong><br><span class="text-monospace">{{ $latestBackup['sha256'] ?? '-' }}</span></div>
                                    <a class="btn btn-outline-secondary btn-sm mb-2 mr-2" href="Migration-Web-Backup-Download?key={{ urlencode((string)($latestBackup['backup_id'] ?? '')) }}"><i class="fas fa-download mr-1" aria-hidden="true"></i>Download Backup</a>
                                    <form method="post" action="Migration-Web-Restore" class="mb-2" onsubmit="return confirm('Database aktif akan dikembalikan ke backup terverifikasi terakhir. Lanjutkan?');">
                                        <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                                        <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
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

                    <form method="post" action="Migration-Web-Debug" autocomplete="off" class="mb-4">
                        <input type="hidden" name="_migration_csrf" value="{{ $migrationCsrf }}">
                        <input type="hidden" name="_hrd_csrf" value="{{ $hrdCsrf }}">
                        <div class="form-row align-items-end"><div class="col-md-8"><label for="debugMigrationSecret">Secret untuk diagnosis</label><input id="debugMigrationSecret" name="migration_secret" type="password" class="form-control" required minlength="32" autocomplete="off"></div><div class="col-md-4 mt-2 mt-md-0"><button type="submit" class="btn btn-outline-secondary"><i class="fas fa-stethoscope mr-1" aria-hidden="true"></i>Lihat Diagnosis Session</button></div></div>
                    </form>

                    @if (!empty($status['migrations']))
                        <h2 class="h6">Daftar Migration</h2>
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

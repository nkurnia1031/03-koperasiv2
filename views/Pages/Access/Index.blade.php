@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('css')
<link rel="stylesheet" href="assets/mine/kjppt-access.css?v={{ is_file('assets/mine/kjppt-access.css') ? filemtime('assets/mine/kjppt-access.css') : '1' }}">
@endsection

@section('isi')
<div class="kj-page kj-access-page" id="accessPage"
    data-csrf="{{ $csrf ?? (new CsrfGuard())->token() }}"
    data-can-manage="{{ !empty($canManageRoles) ? '1' : '0' }}"
    data-can-assign="{{ !empty($canAssignRoles) ? '1' : '0' }}"
    data-can-audit="{{ !empty($canViewAudit) ? '1' : '0' }}"
    data-workspace="{{ $initialWorkspace ?? 'cooperative' }}">
    <header class="kj-access-header">
        <div>
            <span class="kj-eyebrow">ADMINISTRASI AKSES</span>
            <h2>Role &amp; Akses</h2>
            <p>Atur siapa yang boleh membuka fitur Koperasi dan HRIS dari satu tempat.</p>
        </div>
        <div class="kj-access-header-actions">
            <button class="btn btn-light border" type="button" id="accessAuditButton" {{ empty($canViewAudit) ? 'disabled' : '' }}>
                <i class="fas fa-history mr-1" aria-hidden="true"></i>Audit perubahan
            </button>
            @if (!empty($canManageRoles))
            <button class="btn btn-info" type="button" id="accessNewRoleButton">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i>Role baru
            </button>
            @endif
        </div>
    </header>

    <div class="kj-access-notice" id="accessMessage" role="status" aria-live="polite" hidden></div>

    <div class="kj-access-toolbar">
        <div class="kj-segmented" role="tablist" aria-label="Workspace akses">
            <button type="button" class="kj-segmented-button is-active" data-workspace-tab="cooperative" role="tab" aria-selected="true">
                <i class="fas fa-building mr-1" aria-hidden="true"></i>Koperasi
            </button>
            <button type="button" class="kj-segmented-button" data-workspace-tab="hrd" role="tab" aria-selected="false">
                <i class="fas fa-users-cog mr-1" aria-hidden="true"></i>HRIS
            </button>
        </div>
        <label class="kj-access-search">
            <span class="sr-only">Cari role</span>
            <i class="fas fa-search" aria-hidden="true"></i>
            <input type="search" id="accessRoleSearch" placeholder="Cari role atau kode..." autocomplete="off">
        </label>
        <label class="kj-access-archive-toggle">
            <input type="checkbox" id="accessIncludeArchived">
            <span>Tampilkan arsip</span>
        </label>
        <button class="btn btn-sm btn-outline-secondary" type="button" id="accessRefreshButton" title="Muat ulang data">
            <i class="fas fa-sync-alt" aria-hidden="true"></i><span class="sr-only">Muat ulang</span>
        </button>
    </div>

    <div class="kj-access-layout">
        <aside class="kj-access-role-panel" aria-label="Daftar role">
            <div class="kj-access-panel-heading">
                <div><span class="kj-panel-kicker">WORKSPACE</span><strong id="accessWorkspaceLabel">Koperasi</strong></div>
                <span class="badge badge-light" id="accessRoleCount">0</span>
            </div>
            <div class="kj-access-role-list" id="accessRoleList" aria-live="polite">
                <div class="kj-access-skeleton"></div><div class="kj-access-skeleton"></div><div class="kj-access-skeleton"></div>
            </div>
            <div class="kj-access-empty" id="accessRoleEmpty" hidden>
                <i class="fas fa-user-shield" aria-hidden="true"></i><strong>Belum ada role</strong><span>Buat role custom untuk mengatur akses yang lebih spesifik.</span>
            </div>
        </aside>

        <section class="kj-access-detail-panel" aria-label="Detail role" id="accessDetailPanel">
            <div class="kj-access-detail-empty" id="accessDetailEmpty">
                <div class="kj-access-empty-icon"><i class="fas fa-layer-group" aria-hidden="true"></i></div>
                <h3>Pilih role untuk mulai</h3>
                <p>Detail permission, akun yang terhubung, dan perubahan terakhir akan tampil di sini.</p>
            </div>

            <div id="accessDetailContent" hidden>
                <div class="kj-access-detail-heading">
                    <div>
                        <span class="kj-panel-kicker">DETAIL ROLE</span>
                        <h3 id="accessRoleTitle">Role</h3>
                        <p id="accessRoleMeta">-</p>
                    </div>
                    <div class="kj-access-detail-actions">
                        <span class="badge" id="accessRoleStatus">Aktif</span>
                        <button type="button" class="btn btn-sm btn-outline-warning" id="accessArchiveButton" hidden><i class="fas fa-archive mr-1"></i>Arsipkan</button>
                        <button type="button" class="btn btn-sm btn-outline-success" id="accessRestoreButton" hidden><i class="fas fa-undo mr-1"></i>Pulihkan</button>
                    </div>
                </div>

                <form class="kj-access-role-form" id="accessRoleForm" novalidate>
                    <div class="form-group"><label for="accessRoleCode">Kode role <span class="text-danger">*</span></label><input class="form-control" id="accessRoleCode" name="code" required pattern="[a-z][a-z0-9._-]{2,79}"><small class="form-text text-muted">Gunakan format stabil, contoh <code>cooperative_frontdesk</code>.</small></div>
                    <div class="form-group"><label for="accessRoleName">Nama tampilan <span class="text-danger">*</span></label><input class="form-control" id="accessRoleName" name="name" required><small class="form-text text-muted">Nama ini terlihat oleh Admin saat memilih role.</small></div>
                    <div class="form-group"><label for="accessRoleWorkspace">Workspace</label><select class="form-control" id="accessRoleWorkspace" name="workspace"><option value="cooperative">Koperasi</option><option value="hrd">HRIS</option></select></div>
                    <div class="kj-access-system-note" id="accessSystemNote" hidden><i class="fas fa-lock mr-1" aria-hidden="true"></i>Role sistem dilindungi. Kelola role custom untuk perubahan baru.</div>
                </form>

                <section class="kj-access-section" aria-labelledby="accessPermissionHeading">
                    <div class="kj-access-section-heading"><div><h4 id="accessPermissionHeading">Permission</h4><p>Pilih hanya akses yang dibutuhkan role ini. Permission berisiko tinggi diberi tanda.</p></div><div class="kj-access-section-tools"><button type="button" class="btn btn-sm btn-light border" id="accessReadPreset">Preset baca</button><button type="button" class="btn btn-sm btn-light border" id="accessClearPreset">Bersihkan</button></div></div>
                    <div id="accessPermissionMessage" class="small text-muted mb-2">Memuat katalog permission...</div>
                    <div class="kj-access-permission-groups" id="accessPermissionGroups"></div>
                </section>

                <section class="kj-access-section" aria-labelledby="accessAssignmentHeading">
                    <div class="kj-access-section-heading"><div><h4 id="accessAssignmentHeading">Akun terhubung</h4><p>Assignment aktif menentukan role yang berlaku hari ini.</p></div><span class="badge badge-light" id="accessAssignmentCount">0 akun</span></div>
                    <form class="kj-access-assignment-form" id="accessAssignmentForm" novalidate>
                        <div class="form-group"><label for="accessAccount">Akun</label><select id="accessAccount" name="account_id" class="form-control"><option value="">Pilih akun...</option></select></div>
                        <div class="form-group"><label for="accessEffectiveFrom">Mulai</label><input id="accessEffectiveFrom" name="effective_from" type="date" class="form-control"></div>
                        <div class="form-group"><label for="accessEffectiveUntil">Sampai <span class="text-muted">(opsional)</span></label><input id="accessEffectiveUntil" name="effective_until" type="date" class="form-control"></div>
                        <button class="btn btn-outline-info" type="submit" id="accessAssignButton"><i class="fas fa-link mr-1" aria-hidden="true"></i>Hubungkan</button>
                    </form>
                    <div class="table-responsive kj-access-assignment-table-wrap"><table class="table table-sm mb-0"><thead><tr><th>Akun</th><th>Periode</th><th class="text-right">Aksi</th></tr></thead><tbody id="accessAssignmentRows"><tr><td colspan="3" class="text-muted text-center py-3">Belum ada assignment.</td></tr></tbody></table></div>
                </section>

                <div class="kj-access-save-bar"><div id="accessDiff" class="small text-muted">Belum ada perubahan.</div><button type="button" class="btn btn-info" id="accessSaveButton"><i class="fas fa-save mr-1" aria-hidden="true"></i>Simpan perubahan</button></div>
            </div>
        </section>
    </div>

    <section class="kj-access-audit-panel" id="accessAuditPanel" hidden aria-labelledby="accessAuditHeading">
        <div class="kj-access-section-heading"><div><h4 id="accessAuditHeading">Audit perubahan akses</h4><p>Catatan perubahan role dan assignment. Password, token, dan secret tidak pernah ditampilkan.</p></div><button type="button" class="btn btn-sm btn-light border" id="accessAuditClose">Tutup</button></div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Waktu</th><th>Actor</th><th>Aksi</th><th>Target</th><th>Workspace</th></tr></thead><tbody id="accessAuditRows"><tr><td colspan="5" class="text-muted text-center py-3">Belum dimuat.</td></tr></tbody></table></div>
    </section>
</div>
@endsection

@section('js')
<script src="assets/mine/kjppt-access.js?v={{ is_file('assets/mine/kjppt-access.js') ? filemtime('assets/mine/kjppt-access.js') : '1' }}"></script>
@endsection

(function () {
    'use strict';

    const page = document.getElementById('accessPage');
    if (!page) return;

    const state = {
        workspace: page.dataset.workspace || 'cooperative',
        roles: [],
        assignments: [],
        accounts: [],
        permissions: [],
        originalPermissionCodes: [],
        selectedRoleId: 0,
        creating: false,
        dirty: false,
        loading: false,
        pendingWorkspace: null
    };
    const canManage = page.dataset.canManage === '1';
    const canAssign = page.dataset.canAssign === '1';
    const canAudit = page.dataset.canAudit === '1';
    const csrf = page.dataset.csrf || '';
    const $ = (selector) => page.querySelector(selector);
    const $$ = (selector) => Array.from(page.querySelectorAll(selector));
    const labels = { cooperative: 'Koperasi', hrd: 'HRIS' };

    function text(value, fallback) {
        const result = value === null || value === undefined || value === '' ? fallback : value;
        return String(result === undefined ? '-' : result);
    }

    function showMessage(message, type) {
        const box = $('#accessMessage');
        if (!box) return;
        box.hidden = !message;
        box.textContent = message || '';
        box.className = 'kj-access-notice' + (type ? ' is-' + type : '');
    }

    function setLoading(loading) {
        state.loading = loading;
        const button = $('#accessSaveButton');
        if (button) {
            const role = selectedRole();
            button.disabled = loading || !canManage || !role || Number(role.is_system) === 1 || roleIsArchived(role) || !state.dirty;
        }
        const refresh = $('#accessRefreshButton');
        if (refresh) refresh.disabled = loading;
    }

    async function requestJson(url, options) {
        const response = await fetch(url, Object.assign({ credentials: 'same-origin', headers: { Accept: 'application/json' } }, options || {}));
        let payload;
        try { payload = await response.json(); } catch (error) { throw new Error('Server mengirim respons yang tidak dapat dibaca.'); }
        if (!response.ok || !payload.status) {
            const detail = payload.errors && typeof payload.errors === 'object' ? Object.values(payload.errors).flat().join(' ') : '';
            throw new Error([payload.message, detail].filter(Boolean).join(' ') || 'Permintaan belum dapat diproses.');
        }
        return payload;
    }

    function params(values) {
        const data = new URLSearchParams();
        Object.keys(values || {}).forEach((key) => {
            const value = values[key];
            if (value !== undefined && value !== null) data.set(key, value);
        });
        data.set('_hrd_csrf', csrf);
        return data;
    }

    function roleById(id) {
        return state.roles.find((role) => Number(role.id) === Number(id)) || null;
    }

    function selectedRole() {
        if (state.creating) return { id: 0, code: '', name: 'Role baru', workspace: state.workspace, is_system: 0, is_active: 1, permission_codes: [] };
        return roleById(state.selectedRoleId);
    }

    function roleIsArchived(role) {
        return role && (!Number(role.is_active) || Boolean(role.deleted_at));
    }

    function markDirty(dirty) {
        state.dirty = dirty;
        const diff = $('#accessDiff');
        const current = new Set(permissionCodesFromForm());
        const original = new Set(state.originalPermissionCodes);
        const added = Array.from(current).filter((code) => !original.has(code)).length;
        const removed = Array.from(original).filter((code) => !current.has(code)).length;
        if (diff) {
            diff.textContent = dirty
                ? ((added || removed) ? ('Permission: +' + added + ' ditambah, -' + removed + ' dicabut.') : 'Ada perubahan detail role yang belum disimpan.')
                : 'Belum ada perubahan.';
        }
        const role = selectedRole();
        const save = $('#accessSaveButton');
        if (save) save.disabled = state.loading || !canManage || !role || Number(role.is_system) === 1 || roleIsArchived(role) || !dirty;
    }

    function renderRoleList() {
        const list = $('#accessRoleList');
        const empty = $('#accessRoleEmpty');
        const query = ($('#accessRoleSearch')?.value || '').trim().toLowerCase();
        const visible = state.roles.filter((role) => !query || text(role.name, '').toLowerCase().includes(query) || text(role.code, '').toLowerCase().includes(query));
        $('#accessWorkspaceLabel').textContent = labels[state.workspace];
        $('#accessRoleCount').textContent = String(visible.length);
        list.replaceChildren();
        empty.hidden = visible.length > 0;
        visible.forEach((role) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'kj-access-role-item' + (Number(role.id) === Number(state.selectedRoleId) && !state.creating ? ' is-selected' : '');
            button.dataset.roleId = role.id;
            button.setAttribute('aria-label', 'Pilih role ' + text(role.name, role.code));
            const name = document.createElement('span');
            name.className = 'kj-access-role-name';
            const title = document.createElement('span');
            title.textContent = text(role.name, role.code);
            name.appendChild(title);
            if (roleIsArchived(role)) {
                const badge = document.createElement('span');
                badge.className = 'badge badge-warning';
                badge.textContent = 'Arsip';
                name.appendChild(badge);
            }
            const code = document.createElement('span');
            code.className = 'kj-access-role-code';
            code.textContent = text(role.code, '-');
            const meta = document.createElement('span');
            meta.className = 'kj-access-role-meta';
            meta.textContent = (Number(role.is_system) ? 'Sistem' : 'Custom') + ' · ' + text(role.active_accounts, '0') + ' akun';
            button.append(name, code, meta);
            button.addEventListener('click', () => selectRole(Number(role.id)));
            list.appendChild(button);
        });
    }

    function renderRoleDetail() {
        const role = selectedRole();
        const empty = $('#accessDetailEmpty');
        const content = $('#accessDetailContent');
        if (!role) {
            empty.hidden = false;
            content.hidden = true;
            return;
        }
        empty.hidden = true;
        content.hidden = false;
        const system = Number(role.is_system) === 1;
        const archived = roleIsArchived(role);
        $('#accessRoleTitle').textContent = text(role.name, 'Role baru');
        $('#accessRoleMeta').textContent = state.creating ? 'Buat role custom untuk ' + labels[state.workspace] : text(role.code, '-') + ' · ' + labels[text(role.workspace, state.workspace)];
        const status = $('#accessRoleStatus');
        status.textContent = archived ? 'Diarsipkan' : 'Aktif';
        status.className = 'badge' + (archived ? ' is-archived' : '');
        $('#accessRoleCode').value = text(role.code, '');
        $('#accessRoleName').value = text(role.name, '');
        $('#accessRoleWorkspace').value = text(role.workspace, state.workspace) === 'hrd' ? 'hrd' : 'cooperative';
        $('#accessRoleCode').disabled = system || (!canManage && !state.creating);
        $('#accessRoleName').disabled = system || (!canManage && !state.creating);
        $('#accessRoleWorkspace').disabled = system || (!canManage && !state.creating);
        $('#accessSystemNote').hidden = !system;
        $('#accessArchiveButton').hidden = !canManage || system || archived || state.creating;
        $('#accessRestoreButton').hidden = !canManage || system || !archived || state.creating;
        state.originalPermissionCodes = Array.isArray(role.permission_codes) ? role.permission_codes.slice() : [];
        renderPermissions(role, system || !canManage || archived);
        renderAssignments(role);
        renderAccountOptions(role);
        markDirty(state.dirty);
    }

    function renderPermissions(role, disabled) {
        const container = $('#accessPermissionGroups');
        container.replaceChildren();
        const selected = new Set(Array.isArray(role.permission_codes) ? role.permission_codes : []);
        const groups = {};
        state.permissions.forEach((permission) => {
            const group = text(permission.group_label, text(permission.module, 'Lainnya'));
            if (!groups[group]) groups[group] = [];
            groups[group].push(permission);
        });
        const names = Object.keys(groups).sort();
        if (!names.length) {
            $('#accessPermissionMessage').textContent = 'Katalog permission belum tersedia untuk workspace ini.';
            return;
        }
        $('#accessPermissionMessage').textContent = disabled ? (Number(role.is_system) ? 'Role sistem tidak dapat diubah.' : 'Anda tidak memiliki hak untuk mengubah role ini.') : 'Permission yang terlihat sudah dibatasi sesuai akses Anda.';
        names.forEach((group) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'kj-access-permission-group';
            const heading = document.createElement('h5');
            const groupTitle = document.createElement('span');
            groupTitle.textContent = group;
            const count = document.createElement('span');
            count.className = 'text-muted font-weight-normal';
            count.textContent = String(groups[group].length);
            heading.append(groupTitle, count);
            wrapper.appendChild(heading);
            groups[group].forEach((permission) => {
                const label = document.createElement('label');
                label.className = 'kj-access-permission';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.value = permission.code;
                checkbox.checked = selected.has(permission.code);
                checkbox.disabled = disabled;
                checkbox.addEventListener('change', () => markDirty(true));
                const main = document.createElement('span');
                main.className = 'kj-access-permission-main';
                const title = document.createElement('span');
                title.className = 'kj-access-permission-title';
                const name = document.createElement('span');
                name.textContent = text(permission.name, permission.code);
                const risk = document.createElement('span');
                const riskName = text(permission.risk_level, 'medium').toLowerCase();
                risk.className = 'kj-access-risk kj-access-risk-' + riskName;
                risk.textContent = riskName;
                title.append(name, risk);
                const code = document.createElement('span');
                code.className = 'kj-access-permission-code';
                code.textContent = text(permission.code, '-');
                main.append(title, code);
                label.append(checkbox, main);
                wrapper.appendChild(label);
            });
            container.appendChild(wrapper);
        });
    }

    function renderAccountOptions(role) {
        const select = $('#accessAccount');
        const previous = select.value;
        select.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = state.accounts.length ? 'Pilih akun...' : 'Tidak ada akun yang tersedia';
        select.appendChild(placeholder);
        state.accounts.forEach((account) => {
            const option = document.createElement('option');
            option.value = account.idAnggota;
            option.textContent = text(account.nama, 'Tanpa nama') + ' · ' + text(account.employee_number || account.nomorPekerja || account.email, 'tanpa nomor');
            select.appendChild(option);
        });
        select.value = previous;
        select.disabled = !canAssign || state.creating || !role || roleIsArchived(role);
        $('#accessAssignButton').disabled = select.disabled;
    }

    function renderAssignments(role) {
        const rows = $('#accessAssignmentRows');
        const list = role ? state.assignments.filter((assignment) => Number(assignment.role_id) === Number(role.id)) : [];
        $('#accessAssignmentCount').textContent = list.length + ' akun';
        rows.replaceChildren();
        if (!list.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 3;
            td.className = 'text-muted text-center py-3';
            td.textContent = 'Belum ada assignment aktif.';
            tr.appendChild(td);
            rows.appendChild(tr);
            return;
        }
        list.forEach((assignment) => {
            const tr = document.createElement('tr');
            const account = document.createElement('td');
            account.textContent = text(assignment.nama, 'Akun #' + assignment.idAnggota);
            const period = document.createElement('td');
            period.textContent = text(assignment.effective_from, '-') + ' s/d ' + text(assignment.effective_until, 'sekarang');
            const action = document.createElement('td');
            action.className = 'text-right';
            const revoke = document.createElement('button');
            revoke.type = 'button';
            revoke.className = 'btn btn-sm btn-outline-danger';
            revoke.textContent = 'Cabut';
            revoke.disabled = !canAssign;
            revoke.addEventListener('click', () => revokeAssignment(assignment.id));
            action.appendChild(revoke);
            tr.append(account, period, action);
            rows.appendChild(tr);
        });
    }

    async function loadRoles(preferredId) {
        setLoading(true);
        try {
            const query = new URLSearchParams({ workspace: state.workspace, include_archived: $('#accessIncludeArchived').checked ? '1' : '0' });
            const payload = await requestJson('Access-Role-Api?' + query.toString());
            state.roles = Array.isArray(payload.data?.roles) ? payload.data.roles : [];
            state.assignments = Array.isArray(payload.data?.assignments) ? payload.data.assignments : [];
            state.accounts = Array.isArray(payload.data?.accounts) ? payload.data.accounts : [];
            const target = preferredId || state.selectedRoleId;
            state.creating = false;
            state.selectedRoleId = state.roles.some((role) => Number(role.id) === Number(target)) ? Number(target) : Number(state.roles[0]?.id || 0);
            renderRoleList();
            renderRoleDetail();
            await loadPermissions();
            renderRoleDetail();
        } catch (error) {
            showMessage(error.message, 'error');
            state.roles = [];
            state.assignments = [];
            renderRoleList();
            renderRoleDetail();
        } finally {
            setLoading(false);
            if (state.pendingWorkspace) {
                const nextWorkspace = state.pendingWorkspace;
                state.pendingWorkspace = null;
                if (nextWorkspace !== state.workspace) {
                    state.workspace = nextWorkspace;
                    setWorkspaceTabVisual(state.workspace);
                    void loadRoles();
                }
            }
        }
    }

    async function loadPermissions() {
        try {
            const query = new URLSearchParams({ workspace: state.workspace });
            const payload = await requestJson('Access-Permission-Api?' + query.toString());
            state.permissions = Array.isArray(payload.data?.permissions) ? payload.data.permissions : [];
        } catch (error) {
            state.permissions = [];
            $('#accessPermissionMessage').textContent = error.message;
        }
    }

    function selectRole(id) {
        state.creating = false;
        state.selectedRoleId = id;
        markDirty(false);
        renderRoleList();
        renderRoleDetail();
    }

    function startNewRole() {
        state.creating = true;
        state.selectedRoleId = 0;
        markDirty(false);
        renderRoleList();
        renderRoleDetail();
        $('#accessRoleCode').focus();
    }

    function permissionCodesFromForm() {
        return $$('#accessPermissionGroups input[type="checkbox"]:checked').map((input) => input.value);
    }

    async function saveRole() {
        const form = $('#accessRoleForm');
        if (!form.checkValidity()) { form.classList.add('was-validated'); showMessage('Lengkapi kode dan nama role dengan format yang benar.', 'error'); return; }
        const role = selectedRole();
        if (!role || (!state.creating && Number(role.is_system))) return;
        const button = $('#accessSaveButton');
        button.disabled = true;
        try {
            const crud = await requestJson('Access-Role-CRUD', { method: 'POST', body: params({
                id: state.creating ? '' : role.id,
                code: $('#accessRoleCode').value.trim(),
                name: $('#accessRoleName').value.trim(),
                workspace: $('#accessRoleWorkspace').value,
                original_code: state.creating ? '' : role.code,
                original_name: state.creating ? '' : role.name
            }), headers: { Accept: 'application/json' } });
            const id = Number(crud.data?.role_id || role.id);
            const permissionPayload = await requestJson('Access-Role-Permissions', { method: 'POST', body: params({ role_id: id, permissions: JSON.stringify(permissionCodesFromForm()), expected_permissions: JSON.stringify(state.originalPermissionCodes) }), headers: { Accept: 'application/json' } });
            void permissionPayload;
            state.creating = false;
            state.selectedRoleId = id;
            markDirty(false);
            showMessage('Role dan permission berhasil disimpan.', 'success');
            await loadRoles(id);
        } catch (error) {
            showMessage(error.message, 'error');
        } finally { button.disabled = false; }
    }

    async function archiveOrRestore(restore) {
        const role = selectedRole();
        if (!role || Number(role.is_system) || !canManage) return;
        const action = restore ? 'pulihkan' : 'arsipkan';
        if (!window.confirm('Yakin ingin ' + action + ' role ' + text(role.name, role.code) + '?')) return;
        try {
            await requestJson(restore ? 'Access-Role-Restore' : 'Access-Role-Archive', { method: 'POST', body: params({ role_id: role.id }), headers: { Accept: 'application/json' } });
            showMessage('Role berhasil ' + (restore ? 'dipulihkan.' : 'diarsipkan.'), 'success');
            await loadRoles(role.id);
        } catch (error) { showMessage(error.message, 'error'); }
    }

    async function assignRole(event) {
        event.preventDefault();
        const role = selectedRole();
        const account = $('#accessAccount').value;
        if (!role || !account || !canAssign) { showMessage('Pilih akun dan pastikan role aktif.', 'error'); return; }
        try {
            await requestJson('Access-Account-Roles', { method: 'POST', body: params({ account_id: account, role_code: role.code, effective_from: $('#accessEffectiveFrom').value || new Date().toISOString().slice(0, 10), effective_until: $('#accessEffectiveUntil').value }), headers: { Accept: 'application/json' } });
            showMessage('Role berhasil diberikan kepada akun.', 'success');
            $('#accessAssignmentForm').reset();
            await loadRoles(role.id);
        } catch (error) { showMessage(error.message, 'error'); }
    }

    async function revokeAssignment(id) {
        if (!canAssign || !window.confirm('Cabut role dari akun ini?')) return;
        try {
            const query = new URLSearchParams({ assignment_id: id });
            query.set('_hrd_csrf', csrf);
            await requestJson('Access-Account-Roles?' + query.toString(), { method: 'DELETE', headers: { Accept: 'application/json', 'X-HRD-CSRF': csrf } });
            showMessage('Assignment berhasil dicabut.', 'success');
            await loadRoles(state.selectedRoleId);
        } catch (error) { showMessage(error.message, 'error'); }
    }

    async function showAudit() {
        if (!canAudit) return;
        const panel = $('#accessAuditPanel');
        const rows = $('#accessAuditRows');
        panel.hidden = false;
        rows.replaceChildren();
        const loading = document.createElement('tr');
        const cell = document.createElement('td'); cell.colSpan = 5; cell.className = 'text-muted text-center py-3'; cell.textContent = 'Memuat audit...'; loading.appendChild(cell); rows.appendChild(loading);
        try {
            const payload = await requestJson('Access-Audit-Api?workspace=' + encodeURIComponent(state.workspace));
            rows.replaceChildren();
            const logs = Array.isArray(payload.data?.logs) ? payload.data.logs : [];
            if (!logs.length) { cell.textContent = 'Belum ada perubahan tercatat.'; rows.appendChild(loading); return; }
            logs.forEach((log) => {
                const tr = document.createElement('tr');
                [log.created_at, log.actor_name || ('Akun #' + log.actor_id), log.action, text(log.target_type, '-') + ' #' + text(log.target_id, '-'), log.workspace].forEach((value) => { const td = document.createElement('td'); td.textContent = text(value, '-'); tr.appendChild(td); });
                rows.appendChild(tr);
            });
        } catch (error) { showMessage(error.message, 'error'); }
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function setWorkspaceTabVisual(workspace) {
        $$('[data-workspace-tab]').forEach((item) => { const active = item.dataset.workspaceTab === workspace; item.classList.toggle('is-active', active); item.setAttribute('aria-selected', active ? 'true' : 'false'); });
    }

    $$('[data-workspace-tab]').forEach((button) => button.addEventListener('click', async () => {
        const workspace = button.dataset.workspaceTab;
        if (workspace === state.workspace && !state.pendingWorkspace) return;
        if (state.loading) {
            state.pendingWorkspace = workspace;
            setWorkspaceTabVisual(workspace);
            return;
        }
        state.workspace = workspace;
        state.selectedRoleId = 0;
        setWorkspaceTabVisual(workspace);
        await loadRoles();
    }));
    $('#accessRoleSearch')?.addEventListener('input', renderRoleList);
    $('#accessIncludeArchived')?.addEventListener('change', () => loadRoles());
    $('#accessRefreshButton')?.addEventListener('click', () => loadRoles(state.selectedRoleId));
    $('#accessNewRoleButton')?.addEventListener('click', startNewRole);
    $('#accessSaveButton')?.addEventListener('click', saveRole);
    $('#accessArchiveButton')?.addEventListener('click', () => archiveOrRestore(false));
    $('#accessRestoreButton')?.addEventListener('click', () => archiveOrRestore(true));
    $('#accessAssignmentForm')?.addEventListener('submit', assignRole);
    $('#accessAuditButton')?.addEventListener('click', showAudit);
    $('#accessAuditClose')?.addEventListener('click', () => { $('#accessAuditPanel').hidden = true; });
    $('#accessReadPreset')?.addEventListener('click', () => { if (!canManage) return; $$('#accessPermissionGroups input[type="checkbox"]').forEach((input) => { input.checked = /(^|\.)(view|self)(\.|$)/i.test(input.value) || /\.dashboard\.view$/.test(input.value); }); markDirty(true); });
    $('#accessClearPreset')?.addEventListener('click', () => { if (!canManage) return; $$('#accessPermissionGroups input[type="checkbox"]').forEach((input) => { input.checked = false; }); markDirty(true); });
    $('#accessRoleForm')?.addEventListener('input', () => markDirty(true));

    const today = new Date().toISOString().slice(0, 10);
    $('#accessEffectiveFrom').value = today;
    loadRoles();
}());

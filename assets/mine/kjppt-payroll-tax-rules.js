(function () {
    'use strict';

    const page = document.querySelector('[data-tax-rules]');
    if (!page) return;

    const csrf = page.dataset.csrf || '';
    const canManage = page.dataset.canManage === '1';
    const canApprove = page.dataset.canApprove === '1';
    const state = {
        versions: (window.KJPPT_TAX_RULES && window.KJPPT_TAX_RULES.versions) || [],
        brackets: (window.KJPPT_TAX_RULES && window.KJPPT_TAX_RULES.brackets) || [],
        employees: (window.KJPPT_TAX_RULES && window.KJPPT_TAX_RULES.employees) || [],
        ptkpCodes: (window.KJPPT_TAX_RULES && window.KJPPT_TAX_RULES.ptkpCodes) || [],
        selectedId: null,
        newDraft: false,
        loading: false
    };

    const versionSelect = page.querySelector('#taxVersionSelect');
    const versionForm = page.querySelector('#taxVersionForm');
    const bracketForm = page.querySelector('#taxBracketForm');
    const message = page.querySelector('#taxRulesMessage');
    const versionStatus = page.querySelector('#taxVersionStatus');

    function showMessage(kind, text) {
        if (!message) return;
        message.className = 'alert alert-' + kind;
        message.textContent = text;
        message.classList.remove('d-none');
        message.focus();
    }

    function hideMessage() {
        if (!message) return;
        message.classList.add('d-none');
        message.textContent = '';
    }

    function clearFieldErrors(form) {
        if (!form) return;
        Array.from(form.querySelectorAll('input, select, textarea')).forEach(function (field) {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
        });
        Array.from(form.querySelectorAll('[data-error-for]')).forEach(function (error) {
            error.textContent = '';
            error.classList.remove('d-block');
        });
    }

    function showFieldErrors(form, error) {
        if (!form || !error || !error.errors || typeof error.errors !== 'object') return;
        Object.keys(error.errors).forEach(function (name) {
            const field = Array.from(form.elements).find(function (item) { return item.name === name; });
            const target = Array.from(form.querySelectorAll('[data-error-for]')).find(function (item) { return item.dataset.errorFor === name; });
            if (field) {
                field.classList.add('is-invalid');
                field.setAttribute('aria-invalid', 'true');
            }
            if (!target) return;
            const messages = Array.isArray(error.errors[name]) ? error.errors[name] : [error.errors[name]];
            target.textContent = messages.map(String).join(' ');
            target.classList.add('d-block');
        });
    }

    async function request(route, options) {
        const response = await fetch(route, options || {});
        const contentType = response.headers.get('content-type') || '';
        const payload = contentType.indexOf('application/json') !== -1 ? await response.json() : null;
        if (!response.ok || !payload || !payload.status) {
            const error = new Error(payload && payload.message ? payload.message : 'Permintaan belum dapat diproses. Silakan coba lagi.');
            error.status = response.status;
            error.errors = payload && payload.errors && typeof payload.errors === 'object' ? payload.errors : {};
            throw error;
        }
        return payload;
    }

    function selectedVersion() {
        return state.versions.find(function (version) { return Number(version.id) === Number(state.selectedId); }) || null;
    }

    function setField(name, value) {
        const field = versionForm && versionForm.elements.namedItem(name);
        if (field) field.value = value == null ? '' : String(value);
    }

    function renderVersions() {
        const body = page.querySelector('#taxVersionTable tbody');
        if (!body) return;
        body.replaceChildren();
        if (state.versions.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 7;
            cell.className = 'kj-empty';
            cell.textContent = 'Belum ada versi pajak. Pastikan migrasi aturan pajak sudah diterapkan.';
            row.appendChild(cell);
            body.appendChild(row);
            return;
        }
        state.versions.forEach(function (version) {
            const row = document.createElement('tr');
            [version.source_version, version.effective_from, String(version.status || '').toUpperCase(), version.bracket_count || 0,
                version.approved_by || '—', version.approved_at || '—'].forEach(function (value) {
                const cell = document.createElement('td');
                cell.textContent = String(value);
                row.appendChild(cell);
            });
            const action = document.createElement('td');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-outline-info select-tax-version';
            button.dataset.id = String(version.id);
            button.textContent = Number(version.id) === Number(state.selectedId) ? 'Dipilih' : 'Pilih';
            button.setAttribute('aria-pressed', Number(version.id) === Number(state.selectedId) ? 'true' : 'false');
            action.appendChild(button);
            row.appendChild(action);
            body.appendChild(row);
        });
    }

    function renderVersionForm() {
        const version = selectedVersion();
        if (state.newDraft) {
            versionForm.elements.id.value = '';
            setField('source_version', '');
            setField('source_reference', '');
            setField('effective_from', '');
            versionStatus.textContent = 'Draft baru akan menyalin bracket versi terakhir yang disetujui.';
        } else if (version) {
            versionForm.elements.id.value = String(version.id);
            setField('source_version', version.source_version);
            setField('source_reference', version.source_reference);
            setField('effective_from', version.effective_from);
            versionStatus.textContent = version.status === 'approved'
                ? 'Disetujui oleh ' + (version.approved_by || '—') + ' pada ' + (version.approved_at || '—') + '. Versi ini terkunci.'
                : 'Draft · ' + Number(version.bracket_count || 0) + ' bracket aktif.';
        } else {
            versionForm.elements.id.value = '';
            setField('source_version', '');
            setField('source_reference', '');
            setField('effective_from', '');
            versionStatus.textContent = 'Pilih draft atau mulai dengan versi awal hasil migrasi.';
        }

        const editable = canManage && (state.newDraft || (version && version.status === 'draft'));
        ['source_version', 'source_reference', 'effective_from'].forEach(function (name) {
            const field = versionForm.elements.namedItem(name);
            if (field) field.disabled = !editable;
        });
        const saveButton = page.querySelector('#taxSaveVersion');
        if (saveButton) saveButton.disabled = !editable || state.loading;
        const approveButton = page.querySelector('#taxApproveVersion');
        if (approveButton) {
            approveButton.hidden = !(canApprove && version && version.status === 'draft');
            approveButton.disabled = state.loading;
        }
        const newButton = page.querySelector('#taxNewVersion');
        if (newButton) {
            newButton.disabled = !canManage || !state.versions.some(function (item) { return item.status === 'approved'; }) || state.loading;
        }
    }

    function rupiah(value) {
        const amount = Number(value || 0);
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount);
    }

    function renderBrackets() {
        const body = page.querySelector('#taxBracketTable tbody');
        const version = selectedVersion();
        if (!body) return;
        body.replaceChildren();
        if (!version || state.newDraft) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 7;
            cell.className = 'kj-empty';
            cell.textContent = 'Simpan draft versi baru terlebih dahulu untuk mengelola bracket.';
            row.appendChild(cell);
            body.appendChild(row);
            return;
        }
        const rows = state.brackets.filter(function (bracket) { return Number(bracket.tax_rule_version_id) === Number(version.id); });
        if (rows.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 7;
            cell.className = 'kj-empty';
            cell.textContent = 'Belum ada bracket untuk versi ini.';
            row.appendChild(cell);
            body.appendChild(row);
        }
        rows.forEach(function (bracket) {
            const row = document.createElement('tr');
            [bracket.ptkp_status, 'Rp ' + rupiah(bracket.gross_min), bracket.gross_max == null ? 'Tanpa batas' : 'Rp ' + rupiah(bracket.gross_max),
                String(bracket.rate_percent) + '%', bracket.effective_from, Number(bracket.active) === 1 ? 'Aktif' : 'Diarsipkan'].forEach(function (value) {
                const cell = document.createElement('td');
                cell.textContent = String(value);
                row.appendChild(cell);
            });
            const action = document.createElement('td');
            if (canManage && version.status === 'draft' && Number(bracket.active) === 1) {
                const edit = document.createElement('button');
                edit.type = 'button';
                edit.className = 'btn btn-sm btn-outline-info edit-tax-rule-bracket mr-1';
                edit.dataset.id = String(bracket.id);
                edit.textContent = 'Edit';
                action.appendChild(edit);
                const archive = document.createElement('button');
                archive.type = 'button';
                archive.className = 'btn btn-sm btn-outline-danger archive-tax-rule-bracket';
                archive.dataset.id = String(bracket.id);
                archive.textContent = 'Arsipkan';
                action.appendChild(archive);
            } else if (version.status === 'approved') {
                action.textContent = 'Terkunci';
            } else {
                action.textContent = '—';
            }
            row.appendChild(action);
            body.appendChild(row);
        });

        const editable = canManage && version.status === 'draft' && !state.loading;
        const addButton = page.querySelector('#taxAddBracket');
        if (addButton) addButton.disabled = !editable;
        if (bracketForm) {
            bracketForm.querySelectorAll('input, select, button').forEach(function (field) { field.disabled = !editable; });
            bracketForm.elements.tax_rule_version_id.value = String(version.id);
        }
    }

    function renderEmployeeStatuses() {
        const body = page.querySelector('#taxEmployeeStatusTable tbody');
        if (!body) return;
        body.replaceChildren();
        if (state.employees.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 3;
            cell.className = 'kj-empty';
            cell.textContent = 'Tidak ada karyawan aktif.';
            row.appendChild(cell);
            body.appendChild(row);
            return;
        }
        state.employees.forEach(function (employee) {
            const row = document.createElement('tr');
            const number = document.createElement('td');
            number.textContent = String(employee.employee_number || '—');
            row.appendChild(number);
            const statusCell = document.createElement('td');
            const form = document.createElement('form');
            form.className = 'form-inline tax-employee-status-form';
            form.id = 'taxEmployeeStatusForm-' + Number(employee.id);
            form.dataset.employeeId = String(employee.id);
            const select = document.createElement('select');
            select.name = 'ptkp_status';
            select.className = 'custom-select custom-select-sm mr-2';
            select.required = true;
            select.setAttribute('aria-label', 'Status PTKP untuk karyawan ' + (employee.employee_number || employee.id));
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Pilih status PTKP';
            placeholder.disabled = true;
            select.appendChild(placeholder);
            state.ptkpCodes.forEach(function (code) {
                const option = document.createElement('option');
                option.value = String(code);
                option.textContent = code === '0' ? '0 — Pajak tidak diterapkan' : String(code);
                select.appendChild(option);
            });
            select.value = employee.ptkp_status || '';
            if (!select.value) placeholder.selected = true;
            select.dataset.original = select.value;
            const fieldError = document.createElement('div');
            fieldError.className = 'invalid-feedback';
            fieldError.dataset.errorFor = 'ptkp_status';
            fieldError.id = form.id + '-ptkp-error';
            select.setAttribute('aria-describedby', fieldError.id);
            form.appendChild(select);
            form.appendChild(fieldError);
            statusCell.appendChild(form);
            row.appendChild(statusCell);
            const action = document.createElement('td');
            const save = document.createElement('button');
            save.type = 'submit';
            save.className = 'btn btn-sm btn-outline-info';
            save.textContent = 'Simpan';
            save.setAttribute('form', form.id);
            save.disabled = !select.value;
            action.appendChild(save);
            row.appendChild(action);
            body.appendChild(row);
        });
    }

    async function loadEmployeeStatuses() {
        if (!canManage || !page.querySelector('#taxEmployeeStatusTable')) return;
        try {
            const payload = await request(page.dataset.employeesApi, { headers: { Accept: 'application/json' } });
            state.employees = Array.isArray(payload.data) ? payload.data : [];
            renderEmployeeStatuses();
        } catch (error) {
            showMessage('danger', error.message);
        }
    }

    function render() {
        const version = selectedVersion();
        if (versionSelect) {
            versionSelect.replaceChildren();
            state.versions.forEach(function (item) {
                const option = document.createElement('option');
                option.value = String(item.id);
                option.textContent = item.source_version + ' · ' + item.effective_from + ' · ' + String(item.status).toUpperCase();
                option.selected = !state.newDraft && Number(item.id) === Number(state.selectedId);
                versionSelect.appendChild(option);
            });
            versionSelect.disabled = state.versions.length === 0 || state.loading || state.newDraft;
        }
        renderVersions();
        renderVersionForm();
        renderBrackets();
    }

    async function reload(selectedId) {
        state.loading = true;
        render();
        try {
            const payload = await request(page.dataset.api, { headers: { Accept: 'application/json' } });
            state.versions = Array.isArray(payload.data.versions) ? payload.data.versions : [];
            state.brackets = Array.isArray(payload.data.brackets) ? payload.data.brackets : [];
            const target = selectedId || state.selectedId;
            state.selectedId = state.versions.some(function (version) { return Number(version.id) === Number(target); })
                ? Number(target)
                : (state.versions[0] ? Number(state.versions[0].id) : null);
            state.newDraft = false;
            render();
        } catch (error) {
            showMessage('danger', error.message);
        } finally {
            state.loading = false;
            render();
        }
    }

    async function submitForm(form, route, keepVersion) {
        clearFieldErrors(form);
        if (!form.reportValidity()) return;
        hideMessage();
        const button = form.querySelector('[type="submit"]');
        if (button) button.disabled = true;
        try {
            const data = new FormData(form);
            data.set('_hrd_csrf', csrf);
            const payload = await request(route, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            showMessage('success', payload.message || 'Data berhasil disimpan.');
            if (form === bracketForm) {
                form.reset();
                form.elements.tax_rule_version_id.value = String(state.selectedId || '');
            }
            await reload(keepVersion ? state.selectedId : Number(payload.data.id));
        } catch (error) {
            showMessage('danger', error.message);
            showFieldErrors(form, error);
        } finally {
            if (button) button.disabled = false;
        }
    }

    versionForm.addEventListener('submit', function (event) {
        event.preventDefault();
        submitForm(versionForm, page.dataset.versionSave, false);
    });
    bracketForm && bracketForm.addEventListener('submit', function (event) {
        event.preventDefault();
        submitForm(bracketForm, page.dataset.bracketSave, true);
    });
    versionSelect && versionSelect.addEventListener('change', function () {
        state.selectedId = Number(versionSelect.value) || null;
        state.newDraft = false;
        render();
    });
    page.querySelector('#taxNewVersion')?.addEventListener('click', function () {
        state.selectedId = null;
        state.newDraft = true;
        if (bracketForm) bracketForm.reset();
        render();
        versionForm.querySelector('[name="source_version"]').focus();
    });
    page.querySelector('#taxAddBracket')?.addEventListener('click', function () {
        if (!bracketForm) return;
        bracketForm.reset();
        bracketForm.elements.tax_rule_version_id.value = String(state.selectedId || '');
        page.querySelector('#taxBracketFormTitle').textContent = 'Tambah bracket pada draft';
        bracketForm.elements.ptkp_status.focus();
    });
    page.addEventListener('click', async function (event) {
        const select = event.target.closest('.select-tax-version');
        if (select) {
            state.selectedId = Number(select.dataset.id);
            state.newDraft = false;
            render();
            return;
        }
        const edit = event.target.closest('.edit-tax-rule-bracket');
        if (edit && bracketForm) {
            const bracket = state.brackets.find(function (row) { return Number(row.id) === Number(edit.dataset.id); });
            if (!bracket) return;
            bracketForm.elements.id.value = String(bracket.id);
            bracketForm.elements.tax_rule_version_id.value = String(bracket.tax_rule_version_id);
            bracketForm.elements.ptkp_status.value = bracket.ptkp_status;
            bracketForm.elements.gross_min.value = bracket.gross_min;
            bracketForm.elements.gross_max.value = bracket.gross_max == null ? '' : bracket.gross_max;
            bracketForm.elements.rate_percent.value = bracket.rate_percent;
            page.querySelector('#taxBracketFormTitle').textContent = 'Edit bracket draft';
            bracketForm.elements.ptkp_status.focus();
            return;
        }
        const archive = event.target.closest('.archive-tax-rule-bracket');
        if (archive) {
            const bracket = state.brackets.find(function (row) { return Number(row.id) === Number(archive.dataset.id); });
            if (!bracket || !window.confirm('Arsipkan bracket ' + bracket.ptkp_status + ' mulai Rp ' + rupiah(bracket.gross_min) + '? Versi tidak dapat disetujui sampai rentangnya lengkap kembali.')) return;
            archive.disabled = true;
            const data = new FormData();
            data.set('id', String(bracket.id));
            data.set('_hrd_csrf', csrf);
            try {
                const payload = await request(page.dataset.bracketArchive, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
                showMessage('success', payload.message || 'Bracket diarsipkan.');
                await reload(state.selectedId);
            } catch (error) {
                showMessage('danger', error.message);
            } finally {
                if (archive.isConnected) archive.disabled = false;
            }
        }
    });
    page.addEventListener('change', function (event) {
        const select = event.target.closest('.tax-employee-status-form select[name="ptkp_status"]');
        if (!select) return;
        const form = select.closest('form');
        const save = form && page.querySelector('button[form="' + form.id + '"]');
        if (save) save.disabled = select.value === select.dataset.original;
    });
    page.addEventListener('submit', async function (event) {
        const form = event.target.closest('.tax-employee-status-form');
        if (!form) return;
        event.preventDefault();
        if (!form.reportValidity()) return;
        clearFieldErrors(form);
        const button = page.querySelector('button[form="' + form.id + '"]');
        button.disabled = true;
        const data = new FormData(form);
        data.set('employee_id', form.dataset.employeeId);
        data.set('_hrd_csrf', csrf);
        try {
            const payload = await request(page.dataset.employeePtkpSave, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            showMessage('success', payload.message || 'Status PTKP disimpan.');
            await loadEmployeeStatuses();
        } catch (error) {
            showMessage('danger', error.message);
            showFieldErrors(form, error);
            button.disabled = false;
        }
    });
    page.querySelector('#taxApproveVersion')?.addEventListener('click', async function (event) {
        const version = selectedVersion();
        if (!version || version.status !== 'draft') return;
        if (!window.confirm('Setujui versi ' + version.source_version + ' yang berlaku mulai ' + version.effective_from + '? Versi ini akan dipakai pada perhitungan berikutnya dan terkunci. Revisi payroll yang tersimpan tidak berubah.')) return;
        const button = event.currentTarget;
        clearFieldErrors(versionForm);
        button.disabled = true;
        const data = new FormData();
        data.set('id', String(version.id));
        data.set('_hrd_csrf', csrf);
        try {
            const payload = await request(page.dataset.versionApprove, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            showMessage('success', payload.message || 'Versi pajak disetujui.');
            await reload(version.id);
        } catch (error) {
            showMessage('danger', error.message);
            showFieldErrors(versionForm, error);
        } finally {
            button.disabled = false;
        }
    });

    const initial = versionSelect && versionSelect.value ? Number(versionSelect.value) : null;
    state.selectedId = initial || (state.versions[0] ? Number(state.versions[0].id) : null);
    render();
    reload(state.selectedId);
    loadEmployeeStatuses();
}());

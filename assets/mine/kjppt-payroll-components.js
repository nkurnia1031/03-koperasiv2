(function () {
    'use strict';

    const page = document.querySelector('[data-payroll-components]');
    if (!page) return;

    const csrf = page.dataset.csrf || '';
    const catalog = window.KJPPT_SALARY_CATALOG || { components: [], levels: [] };
    const overviewApi = page.dataset.overviewApi || 'HRD-Payroll-Employee-Overview-Api';
    const employeeOptionsApi = page.dataset.employeeOptionsApi || 'HRD-Payroll-Employee-Options-Api';
    const assignmentApi = page.dataset.assignmentApi || 'HRD-Payroll-Employee-Compensation-Api';
    const assignmentCrud = page.dataset.assignmentCrud || 'HRD-Payroll-Employee-Compensation-CRUD';
    const assignmentArchive = page.dataset.assignmentArchive || 'HRD-Payroll-Employee-Compensation-Archive';
    const canManageComponents = page.dataset.canManageComponents === '1';
    const canManageTax = page.dataset.canManageTax === '1';
    const canManageAssignments = page.dataset.canManageAssignments === '1';
    const state = {
        employeeId: null,
        summary: null,
        overview: { query: '', limit: 25, offset: 0, total: 0, loading: false, request: 0 },
        overviewItems: [],
        rowSequence: 0,
        requestSequence: 0,
        employeeLoading: false,
        summaryLoading: false
    };

    const overviewContent = page.querySelector('#payrollOverviewContent');
    const employeeEditor = page.querySelector('#payrollEmployeeEditor');
    const overviewSearch = page.querySelector('#payrollOverviewSearch');
    const overviewSearchButton = page.querySelector('#payrollOverviewSearchButton');
    const overviewStatus = page.querySelector('#payrollOverviewStatus');
    const overviewTableBody = page.querySelector('#payrollOverviewTableBody');
    const overviewCards = page.querySelector('#payrollOverviewCards');
    const overviewPage = page.querySelector('#payrollOverviewPage');
    const overviewPrevious = page.querySelector('#payrollOverviewPrevious');
    const overviewNext = page.querySelector('#payrollOverviewNext');
    const backToOverview = page.querySelector('#payrollBackToOverview');
    const employeeSearch = page.querySelector('#payrollEmployeeSearch');
    const employeeSelect = page.querySelector('#payrollEmployeeSelect');
    const employeeSearchButton = page.querySelector('#payrollEmployeeSearchButton');
    const employeeResults = page.querySelector('#payrollEmployeeResults');
    const workspace = page.querySelector('#payrollEmployeeWorkspace');
    const pageMessage = page.querySelector('#payrollComponentsMessage');
    const assignmentForm = page.querySelector('#payrollAssignmentForm');
    const assignmentRows = page.querySelector('#payrollAssignmentRows');
    const addAssignmentButton = page.querySelector('#addAssignmentButton');
    const saveAssignmentButton = page.querySelector('#saveAssignmentButton');
    const preview = page.querySelector('#payrollChangePreview');
    const catalogTable = page.querySelector('#salaryCatalogTable');

    const componentLabels = {
        base_salary: 'Gaji pokok',
        position_allowance: 'Tunjangan jabatan',
        transport_allowance: 'Tunjangan transport',
        bpjs: 'BPJS',
        jamsostek: 'Jamsostek',
        overtime: 'Lembur',
        other: 'Komponen lainnya',
        regular_income_gross_up: 'Penghasilan gross-up'
    };

    function categoryFor(item) {
        const category = item && item.category ? String(item.category) : 'other';
        if (category !== 'other') return category;

        const code = item && (item.code || item.component_code);
        return ['bpjs', 'jamsostek', 'position_allowance', 'transport_allowance'].indexOf(code) !== -1
            ? code
            : category;
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function money(value) {
        const amount = Number(value || 0);
        if (!Number.isFinite(amount)) return 'Rp 0';
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(amount);
    }

    function dateLabel(value) {
        if (!value) return 'Belum ditentukan';
        const parsed = new Date(value + 'T00:00:00');
        if (Number.isNaN(parsed.getTime())) return value;
        return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(parsed);
    }

    function showMessage(type, text) {
        if (!pageMessage) return;
        pageMessage.className = 'alert alert-' + type;
        pageMessage.textContent = text;
        pageMessage.hidden = false;
        pageMessage.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function hideMessage() {
        if (!pageMessage) return;
        pageMessage.hidden = true;
        pageMessage.textContent = '';
    }

    async function requestJson(url, options) {
        const response = await fetch(url, options || {});
        const contentType = response.headers.get('content-type') || '';
        const payload = contentType.indexOf('application/json') !== -1
            ? await response.json()
            : null;
        if (!response.ok || !payload || !payload.status) {
            const error = new Error(payload && payload.message
                ? payload.message
                : 'Permintaan belum dapat diproses. Silakan coba lagi.');
            error.fields = payload && payload.errors ? payload.errors : {};
            error.status = response.status;
            throw error;
        }
        return payload;
    }

    function activeComponents() {
        return (catalog.components || []).filter(function (component) {
            return Number(component.active) === 1 && !component.deleted_at;
        });
    }

    function componentById(id) {
        return activeComponents().find(function (component) {
            return Number(component.id) === Number(id);
        }) || null;
    }

    function levelsForComponent(id) {
        return (catalog.levels || []).filter(function (level) {
            return Number(level.component_id) === Number(id)
                && Number(level.active) === 1
                && !level.deleted_at;
        });
    }

    function presetsForComponent(id) {
        return ((state.summary && state.summary.presets) || []).filter(function (preset) {
            return Number(preset.component_id) === Number(id);
        }).slice(0, 3);
    }

    function componentOptions(selected) {
        return '<option value="">Pilih komponen...</option>' + activeComponents().map(function (component) {
            const isSelected = Number(selected) === Number(component.id) ? ' selected' : '';
            return '<option value="' + Number(component.id) + '"' + isSelected + '>'
                + escapeHtml(component.name) + '</option>';
        }).join('');
    }

    function setFieldError(field, message) {
        if (!field) return;
        field.classList.add('is-invalid');
        const feedback = field.closest('.form-group, .kj-assignment-row')
            ? field.closest('.form-group, .kj-assignment-row').querySelector('[data-field-error]')
            : null;
        if (feedback) feedback.textContent = message || 'Periksa isian ini.';
    }

    function clearFieldErrors(root) {
        (root || page).querySelectorAll('.is-invalid').forEach(function (field) {
            field.classList.remove('is-invalid');
        });
        (root || page).querySelectorAll('[data-field-error]').forEach(function (feedback) {
            feedback.textContent = '';
        });
    }

    function browserValidationMessage(field) {
        if (!field || !field.validity) return 'Periksa isian ini.';
        if (field.validity.valueMissing) return 'Bagian ini wajib diisi.';
        if (field.validity.typeMismatch) return 'Gunakan format yang benar.';
        if (field.validity.patternMismatch) return 'Gunakan format kode yang diperbolehkan.';
        if (field.validity.rangeUnderflow) return 'Nilai tidak boleh kurang dari ' + field.min + '.';
        if (field.validity.rangeOverflow) return 'Nilai tidak boleh lebih dari ' + field.max + '.';
        if (field.validity.stepMismatch) return 'Gunakan angka sesuai kelipatan yang diperbolehkan.';
        return 'Periksa isian ini.';
    }

    function validateMasterForm(form) {
        clearFieldErrors(form);
        form.classList.add('was-validated');
        const invalidFields = Array.from(form.elements).filter(function (field) {
            return field.willValidate && !field.validity.valid;
        });
        invalidFields.forEach(function (field) {
            setFieldError(field, browserValidationMessage(field));
        });
        if (invalidFields.length) {
            invalidFields[0].focus({ preventScroll: true });
            invalidFields[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            return false;
        }
        return true;
    }

    function showServerErrors(errors, root) {
        const scope = root || page;
        Object.keys(errors || {}).forEach(function (field) {
            const target = scope.querySelector('[name="' + field + '"], [data-field-name="' + field + '"]');
            setFieldError(target, Array.isArray(errors[field]) ? errors[field].join(' ') : errors[field]);
        });
    }

    function employeeText(employee) {
        return [employee.nama, employee.employee_number, employee.nomorPekerja].filter(Boolean).join(' — ');
    }

    function overviewComponents(items) {
        if (!items || !items.length) return '<span class="kj-overview-empty">Belum ada</span>';
        return '<ul class="kj-overview-components-list">' + items.map(function (item) {
            const level = item.level_name || item.level_code;
            return '<li><span><strong>' + escapeHtml(item.component_name || item.component_code || 'Komponen gaji') + '</strong>'
                + (level ? '<small>Level ' + escapeHtml(level) + '</small>' : '')
                + '</span><b>' + money(item.amount) + '</b></li>';
        }).join('') + '</ul>';
    }

    function overviewIdentity(employee) {
        const details = [];
        if (employee.employee_number) details.push('No. Karyawan: ' + employee.employee_number);
        if (employee.nomorPekerja) details.push('No. Pekerja: ' + employee.nomorPekerja);
        return '<strong>' + escapeHtml(employee.nama || 'Karyawan') + '</strong>'
            + (details.length ? '<small>' + details.map(escapeHtml).join(' / ') + '</small>' : '');
    }

    function overviewGroup(title, items) {
        return '<section class="kj-overview-mobile-group"><h4>' + escapeHtml(title) + '</h4>' + overviewComponents(items) + '</section>';
    }

    function renderOverview(data) {
        const items = Array.isArray(data.items) ? data.items : [];
        state.overviewItems = items;
        state.overview.total = Number(data.total || 0);
        state.overview.offset = Number(data.offset || 0);
        state.overview.limit = Number(data.limit || state.overview.limit);

        if (overviewTableBody) {
            overviewTableBody.innerHTML = items.length ? items.map(function (employee) {
                const groups = employee.groups || {};
                const action = canManageAssignments
                    ? '<button type="button" class="btn btn-sm btn-outline-info edit-employee-components" data-employee-id="' + Number(employee.id) + '" aria-label="Atur komponen untuk ' + escapeHtml(employee.nama) + '">Atur komponen</button>'
                    : '<span class="text-muted small">Lihat saja</span>';
                return '<tr><td class="kj-overview-employee">' + overviewIdentity(employee) + '</td>'
                    + '<td>' + overviewComponents(groups.income) + '</td>'
                    + '<td>' + overviewComponents(groups.deductions) + '</td>'
                    + '<td>' + overviewComponents(groups.gross_up) + '</td>'
                    + '<td>' + overviewComponents(groups.contributions) + '</td>'
                    + '<td class="kj-overview-action">' + action + '</td></tr>';
            }).join('') : '<tr><td colspan="6" class="kj-empty">' + (state.overview.query ? 'Tidak ada karyawan yang cocok dengan pencarian.' : 'Belum ada karyawan aktif.') + '</td></tr>';
        }

        if (overviewCards) {
            overviewCards.innerHTML = items.length ? items.map(function (employee) {
                const groups = employee.groups || {};
                const action = canManageAssignments
                    ? '<button type="button" class="btn btn-sm btn-outline-info edit-employee-components" data-employee-id="' + Number(employee.id) + '" aria-label="Atur komponen untuk ' + escapeHtml(employee.nama) + '">Atur komponen</button>'
                    : '';
                return '<article class="kj-overview-card"><header>' + overviewIdentity(employee) + '</header>'
                    + overviewGroup('Pendapatan', groups.income)
                    + overviewGroup('Potongan', groups.deductions)
                    + overviewGroup('Gross-up', groups.gross_up)
                    + overviewGroup('Kontribusi perusahaan', groups.contributions)
                    + (action ? '<footer>' + action + '</footer>' : '')
                    + '</article>';
            }).join('') : '<div class="kj-empty">' + (state.overview.query ? 'Tidak ada karyawan yang cocok dengan pencarian.' : 'Belum ada karyawan aktif.') + '</div>';
        }

        const start = state.overview.total === 0 ? 0 : state.overview.offset + 1;
        const end = Math.min(state.overview.offset + items.length, state.overview.total);
        if (overviewStatus) {
            overviewStatus.textContent = window.matchMedia('(max-width: 767.98px)').matches
                ? start + '-' + end + ' / ' + state.overview.total + ' karyawan aktif · efektif hari ini'
                : 'Menampilkan ' + start + '-' + end + ' dari ' + state.overview.total
                    + ' karyawan aktif. Komponen efektif per ' + dateLabel(data.as_of || '');
        }
        const pageNumber = Math.floor(state.overview.offset / state.overview.limit) + 1;
        const pageCount = Math.max(1, Math.ceil(state.overview.total / state.overview.limit));
        if (overviewPage) overviewPage.textContent = 'Halaman ' + pageNumber + ' dari ' + pageCount;
        if (overviewPrevious) overviewPrevious.disabled = state.overview.offset <= 0;
        if (overviewNext) overviewNext.disabled = state.overview.offset + state.overview.limit >= state.overview.total;
    }

    function renderOverviewError(message) {
        state.overviewItems = [];
        if (overviewTableBody) overviewTableBody.innerHTML = '<tr><td colspan="6" class="kj-empty text-danger">' + escapeHtml(message) + '</td></tr>';
        if (overviewCards) overviewCards.innerHTML = '<div class="kj-empty text-danger">' + escapeHtml(message) + '</div>';
        if (overviewStatus) overviewStatus.textContent = 'Ringkasan karyawan tidak dapat dimuat.';
    }

    async function loadOverview() {
        if (state.overview.loading) return false;
        state.overview.loading = true;
        const request = ++state.overview.request;
        const params = new URLSearchParams({ q: state.overview.query, limit: String(state.overview.limit), offset: String(state.overview.offset) });
        if (overviewStatus) overviewStatus.textContent = 'Memuat ringkasan karyawan...';
        if (overviewSearchButton) overviewSearchButton.disabled = true;
        if (overviewPrevious) overviewPrevious.disabled = true;
        if (overviewNext) overviewNext.disabled = true;
        try {
            const payload = await requestJson(overviewApi + '?' + params.toString(), { headers: { Accept: 'application/json' } });
            if (request !== state.overview.request) return false;
            renderOverview(payload.data || {});
            return true;
        } catch (error) {
            if (request === state.overview.request) {
                renderOverviewError(error.message);
                showMessage(error.status === 403 ? 'warning' : 'danger', error.message);
            }
            return false;
        } finally {
            state.overview.loading = false;
            if (overviewSearchButton) overviewSearchButton.disabled = false;
        }
    }

    function ensureEmployeeOption(employee) {
        if (!employeeSelect || !employee) return;
        const id = String(employee.id);
        if (!Array.from(employeeSelect.options).some(function (option) { return option.value === id; })) {
            employeeSelect.add(new Option(employeeText(employee), id));
        }
        employeeSelect.value = id;
        employeeSelect.disabled = false;
    }

    async function openEmployeeEditor(employee) {
        if (!canManageAssignments || !employee) return;
        hideMessage();
        ensureEmployeeOption(employee);
        if (overviewContent) overviewContent.hidden = true;
        if (employeeEditor) employeeEditor.hidden = false;
        const loaded = await loadSummary(employee.id);
        if (loaded) page.querySelector('#assignmentEditorTitle')?.focus();
    }

    function closeEmployeeEditor() {
        if (employeeEditor) employeeEditor.hidden = true;
        if (overviewContent) overviewContent.hidden = false;
        page.querySelector('#payrollOverviewTitle')?.focus();
    }

    function renderEmployeeOptions(items) {
        if (!employeeSelect) return;
        employeeSelect.innerHTML = '<option value="">Pilih karyawan aktif...</option>' + items.map(function (employee) {
            return '<option value="' + Number(employee.id) + '">' + escapeHtml(employeeText(employee)) + '</option>';
        }).join('');
        employeeSelect.disabled = items.length === 0;
        if (employeeResults) {
            employeeResults.textContent = items.length
                ? items.length + ' karyawan ditemukan. Pilih satu untuk melihat komponennya.'
                : 'Karyawan aktif belum ditemukan.';
        }
    }

    async function loadEmployees() {
        if (state.employeeLoading) return;
        state.employeeLoading = true;
        if (employeeSearchButton) employeeSearchButton.disabled = true;
        if (employeeResults) employeeResults.textContent = 'Mencari karyawan...';
        try {
            const query = encodeURIComponent((employeeSearch && employeeSearch.value || '').trim());
            const payload = await requestJson(employeeOptionsApi + '?q=' + query + '&limit=50&offset=0', {
                headers: { Accept: 'application/json' }
            });
            renderEmployeeOptions((payload.data && payload.data.items) || []);
        } catch (error) {
            renderEmployeeOptions([]);
            showMessage('danger', error.message);
        } finally {
            state.employeeLoading = false;
            if (employeeSearchButton) employeeSearchButton.disabled = false;
        }
    }

    function assignmentAmount(assignment) {
        const amount = Number(assignment && assignment.amount || 0);
        return Number.isFinite(amount) ? amount : 0;
    }

    function assignmentName(assignment) {
        return assignment.component_name || componentLabels[categoryFor(assignment)] || 'Komponen gaji';
    }

    function activeAssignments() {
        return ((state.summary && state.summary.assignments) || []).filter(function (assignment) {
            return assignment.status === 'active';
        });
    }

    function renderSummary(summary) {
        const employee = summary.employee || {};
        const active = activeAssignments();
        const groups = {
            fixed: active.filter(function (item) { return ['base_salary', 'position_allowance', 'transport_allowance'].indexOf(categoryFor(item)) !== -1; }),
            contributions: active.filter(function (item) { return ['bpjs', 'jamsostek'].indexOf(categoryFor(item)) !== -1; }),
            grossUp: active.filter(function (item) {
                return Number(item.include_in_gross_up) === 1
                    && (item.type === 'deduction' || item.treatment === 'employee_deduction')
                    && item.treatment !== 'employer_contribution';
            }),
            other: active.filter(function (item) { return categoryFor(item) === 'other' || ['base_salary', 'position_allowance', 'transport_allowance', 'bpjs', 'jamsostek', 'regular_income_gross_up'].indexOf(categoryFor(item)) === -1; }),
            history: (summary.assignments || []).slice(0, 8)
        };
        page.querySelector('#payrollEmployeeName').textContent = employee.nama || 'Karyawan terpilih';
        page.querySelector('#payrollEmployeeMeta').textContent = [
            employee.employee_number ? 'No. karyawan: ' + employee.employee_number : null,
            employee.nomorPekerja ? 'Login: ' + employee.nomorPekerja : null,
            employee.employment_status === 'active' ? 'Aktif' : employee.employment_status
        ].filter(Boolean).join(' · ');
        renderSummaryList('payrollFixedSummary', groups.fixed, 'Belum ada pendapatan tetap.');
        renderSummaryList('payrollContributionSummary', groups.contributions, 'Belum ada BPJS atau Jamsostek khusus.');
        renderSummaryList('payrollGrossUpSummary', groups.grossUp, 'Belum ada potongan karyawan yang dipilih untuk gross-up.');
        renderSummaryList('payrollOtherSummary', groups.other, 'Belum ada komponen tambahan.');
        renderHistory(groups.history);
        workspace.hidden = false;
        page.querySelector('#payrollLoadingState').hidden = true;
        updatePreview();
    }

    function renderSummaryList(id, items, emptyText) {
        const target = page.querySelector('#' + id);
        if (!target) return;
        target.innerHTML = items.length
            ? items.map(function (item) {
                return '<li><span>' + escapeHtml(assignmentName(item)) + '</span><strong>' + money(assignmentAmount(item)) + '</strong></li>';
            }).join('')
            : '<li class="kj-empty">' + escapeHtml(emptyText) + '</li>';
    }

    function renderHistory(items) {
        const target = page.querySelector('#payrollHistorySummary');
        if (!target) return;
        target.innerHTML = items.length
            ? items.map(function (item) {
                const status = item.status === 'active' ? 'Aktif' : 'Dibatalkan';
                return '<li><span>' + escapeHtml(assignmentName(item)) + '<small class="d-block text-muted">Mulai ' + escapeHtml(dateLabel(item.effective_from)) + '</small></span><strong>' + escapeHtml(status) + '</strong></li>';
            }).join('')
            : '<li class="kj-empty">Belum ada riwayat assignment.</li>';
    }

    async function loadSummary(employeeId, options) {
        if (!employeeId || state.summaryLoading) return;
        const preserveMessage = options && options.preserveMessage;
        state.employeeId = Number(employeeId);
        state.summaryLoading = true;
        if (!preserveMessage) hideMessage();
        workspace.hidden = true;
        page.querySelector('#payrollLoadingState').hidden = false;
        try {
            const payload = await requestJson(assignmentApi + '?employee_id=' + encodeURIComponent(employeeId), {
                headers: { Accept: 'application/json' }
            });
            state.summary = payload.data || null;
            renderSummary(state.summary || {});
            resetAssignmentRows();
            return true;
        } catch (error) {
            state.summary = null;
            page.querySelector('#payrollLoadingState').hidden = true;
            showMessage('danger', error.message);
            return false;
        } finally {
            state.summaryLoading = false;
        }
    }

    function createRow(selected) {
        state.rowSequence += 1;
        const row = document.createElement('div');
        row.className = 'kj-assignment-row';
        row.dataset.rowId = String(state.rowSequence);
        row.innerHTML = '<div class="kj-row-heading"><span><span class="kj-row-number">' + state.rowSequence + '</span><strong class="ml-2">Komponen baru</strong></span><button type="button" class="btn btn-sm btn-link text-danger remove-assignment" aria-label="Hapus baris komponen">Hapus baris</button></div>'
            + '<div class="form-row">'
            + '<div class="form-group col-md-5"><label>Komponen *</label><select class="custom-select assignment-component" name="component_id" required>' + componentOptions(selected && selected.component_id) + '</select><div class="invalid-feedback" data-field-error></div></div>'
            + '<div class="form-group col-md-7 assignment-value-area"><div class="kj-assignment-empty-hint">Pilih komponen untuk menentukan level atau nominal.</div></div>'
            + '</div>'
            + '<div class="form-row assignment-date-area">'
            + '<div class="form-group col-md-4"><label>Berlaku mulai *</label><input type="date" class="form-control assignment-from" name="effective_from" required value="' + escapeHtml((selected && selected.effective_from) || new Date().toISOString().slice(0, 10)) + '"><div class="invalid-feedback" data-field-error></div></div>'
            + '<div class="form-group col-md-4"><label>Berlaku sampai <span class="font-weight-normal text-muted">(opsional)</span></label><input type="date" class="form-control assignment-until" name="effective_until" value="' + escapeHtml((selected && selected.effective_until) || '') + '"><div class="invalid-feedback" data-field-error></div></div>'
            + '<div class="form-group col-md-4"><label>Catatan</label><div class="form-control-plaintext small text-muted assignment-row-hint">Perubahan berlaku untuk periode baru.</div></div>'
            + '</div>';
        assignmentRows.appendChild(row);
        const component = row.querySelector('.assignment-component');
        component.addEventListener('change', function () { renderValueArea(row); updatePreview(); });
        row.querySelectorAll('input, select').forEach(function (field) {
            field.addEventListener('input', function () { clearFieldErrors(row); updatePreview(); });
            field.addEventListener('change', function () { updatePreview(); });
        });
        row.querySelector('.remove-assignment').addEventListener('click', function () {
            row.remove();
            renumberRows();
            updatePreview();
        });
        renderValueArea(row, selected);
        return row;
    }

    function renderValueArea(row, selected) {
        const area = row.querySelector('.assignment-value-area');
        const componentId = row.querySelector('.assignment-component').value;
        const component = componentById(componentId);
        if (!component) {
            area.innerHTML = '<div class="kj-assignment-empty-hint">Pilih komponen untuk menentukan level atau nominal.</div>';
            return;
        }
        if (component.assignment_mode === 'level') {
            const levels = levelsForComponent(component.id);
            area.innerHTML = '<label>Level ' + escapeHtml(component.name) + ' *</label><select class="custom-select assignment-level" name="level_id" required><option value="">Pilih level...</option>'
                + levels.map(function (level) {
                    const isSelected = selected && Number(selected.level_id) === Number(level.id) ? ' selected' : '';
                    return '<option value="' + Number(level.id) + '" data-amount="' + escapeHtml(level.amount) + '"' + isSelected + '>' + escapeHtml(level.level_name || level.level_code) + ' — ' + money(level.amount) + '</option>';
                }).join('') + '</select><div class="invalid-feedback" data-field-error></div><div class="kj-amount-preview assignment-level-amount">Pilih level untuk melihat nominal.</div>';
            if (!levels.length) {
                area.innerHTML += '<div class="small text-danger mt-2">Belum ada level aktif. Tambahkan level di katalog di bawah.</div>';
            }
            const level = area.querySelector('.assignment-level');
            level.addEventListener('change', function () {
                const option = level.options[level.selectedIndex];
                area.querySelector('.assignment-level-amount').textContent = option && option.dataset.amount ? money(option.dataset.amount) : 'Pilih level untuk melihat nominal.';
                updatePreview();
            });
            level.dispatchEvent(new Event('change'));
            return;
        }
        const presets = presetsForComponent(component.id);
        const defaultAmount = selected && selected.amount != null ? selected.amount : component.default_amount;
        area.innerHTML = '<label>Nominal khusus karyawan *</label><input type="number" min="0" step="0.01" class="form-control assignment-amount" name="amount" required value="' + escapeHtml(defaultAmount || '0') + '"><div class="invalid-feedback" data-field-error></div>'
            + '<div class="small text-muted mt-1">Nominal ini khusus untuk karyawan terpilih.</div>'
            + (presets.length ? '<div class="kj-presets" aria-label="Nominal yang sering digunakan">' + presets.map(function (preset) {
                return '<button type="button" class="kj-preset-button" data-amount="' + escapeHtml(preset.amount) + '">' + money(preset.amount) + '</button>';
            }).join('') + '</div>' : '')
            + '<label class="mt-2">Perlakuan payroll</label><select class="custom-select assignment-treatment" name="treatment" aria-label="Perlakuan payroll">'
            + treatmentOptions(component, selected && selected.treatment)
            + '</select>';
        area.querySelectorAll('.kj-preset-button').forEach(function (button) {
            button.addEventListener('click', function () {
                area.querySelector('.assignment-amount').value = button.dataset.amount;
                area.querySelectorAll('.kj-preset-button').forEach(function (item) { item.classList.remove('is-selected'); });
                button.classList.add('is-selected');
                updatePreview();
            });
        });
    }

    function treatmentOptions(component, selectedTreatment) {
        const category = categoryFor(component);
        const allowed = ['bpjs', 'jamsostek'].indexOf(category) !== -1
            ? [
                ['employee_deduction', 'Potongan dari karyawan'],
                ['employer_contribution', 'Kontribusi perusahaan']
            ]
            : category === 'overtime'
                ? [['employee_earning', 'Tambahan penghasilan']]
                : [
                    ['employee_deduction', 'Potongan dari karyawan'],
                    ['employee_earning', 'Tambahan penghasilan']
                ];
        const defaultTreatment = selectedTreatment || (component.type === 'deduction' ? 'employee_deduction' : 'employee_earning');
        return allowed.map(function (option) {
            return '<option value="' + option[0] + '"' + (option[0] === defaultTreatment ? ' selected' : '') + '>' + escapeHtml(option[1]) + '</option>';
        }).join('');
    }

    function renumberRows() {
        assignmentRows.querySelectorAll('.kj-assignment-row').forEach(function (row, index) {
            row.querySelector('.kj-row-number').textContent = String(index + 1);
        });
    }

    function resetAssignmentRows() {
        assignmentRows.innerHTML = '';
        createRow();
        updatePreview();
    }

    function rowsData() {
        return Array.from(assignmentRows.querySelectorAll('.kj-assignment-row')).map(function (row) {
            const component = row.querySelector('.assignment-component');
            const level = row.querySelector('.assignment-level');
            const amount = row.querySelector('.assignment-amount');
            const treatment = row.querySelector('.assignment-treatment');
            return {
                row: row,
                componentId: component && component.value,
                levelId: level && level.value,
                amount: amount && amount.value,
                treatment: treatment && treatment.value,
                from: row.querySelector('.assignment-from').value,
                until: row.querySelector('.assignment-until').value
            };
        });
    }

    function rowAmount(item) {
        const level = item.row.querySelector('.assignment-level option:checked');
        if (level && level.dataset.amount) return Number(level.dataset.amount);
        return Number(item.amount || 0);
    }

    function updatePreview() {
        if (!preview) return;
        const before = activeAssignments().reduce(function (total, item) { return total + assignmentAmount(item); }, 0);
        const additions = rowsData().filter(function (item) { return item.componentId; });
        const after = before + additions.reduce(function (total, item) { return total + (Number.isFinite(rowAmount(item)) ? rowAmount(item) : 0); }, 0);
        preview.querySelector('[data-preview="before"]').textContent = money(before);
        preview.querySelector('[data-preview="after"]').textContent = money(after);
        preview.querySelector('[data-preview="date"]').textContent = additions[0] && additions[0].from ? dateLabel(additions[0].from) : 'Belum diisi';
        preview.querySelector('[data-preview="impact"]').textContent = additions.length
            ? additions.length + ' perubahan disiapkan. Dampak final mengikuti tanggal efektif dan payroll draft.'
            : 'Pilih komponen untuk melihat perubahan yang disiapkan.';
    }

    function validateRows() {
        let valid = true;
        clearFieldErrors(assignmentForm);
        if (!state.employeeId) {
            showMessage('warning', 'Pilih karyawan terlebih dahulu.');
            valid = false;
        }
        rowsData().forEach(function (item) {
            const component = componentById(item.componentId);
            if (!component) {
                setFieldError(item.row.querySelector('.assignment-component'), 'Pilih komponen.');
                valid = false;
            }
            if (component && component.assignment_mode === 'level' && !item.levelId) {
                setFieldError(item.row.querySelector('.assignment-level'), 'Pilih level gaji.');
                valid = false;
            }
            if (component && component.assignment_mode !== 'level' && (!item.amount || Number(item.amount) < 0)) {
                setFieldError(item.row.querySelector('.assignment-amount'), 'Isi nominal nol atau lebih.');
                valid = false;
            }
            if (!item.from) {
                setFieldError(item.row.querySelector('.assignment-from'), 'Isi tanggal mulai.');
                valid = false;
            }
            if (item.until && item.from && item.until < item.from) {
                setFieldError(item.row.querySelector('.assignment-until'), 'Tanggal akhir tidak boleh sebelum tanggal mulai.');
                valid = false;
            }
        });
        if (!rowsData().length) {
            showMessage('warning', 'Tambahkan setidaknya satu perubahan komponen.');
            valid = false;
        }
        return valid;
    }

    function formDataForRows() {
        const formData = new FormData();
        formData.set('_hrd_csrf', csrf);
        formData.set('employee_id', String(state.employeeId));
        formData.set('operation', 'append');
        formData.set('idempotency_key', '20e-' + Date.now() + '-' + (++state.requestSequence));
        rowsData().forEach(function (item, index) {
            const prefix = 'assignments[' + index + ']';
            formData.set(prefix + '[component_id]', item.componentId || '');
            formData.set(prefix + '[level_id]', item.levelId || '');
            formData.set(prefix + '[amount]', item.amount || '');
            formData.set(prefix + '[treatment]', item.treatment || '');
            formData.set(prefix + '[effective_from]', item.from || '');
            formData.set(prefix + '[effective_until]', item.until || '');
        });
        return formData;
    }

    async function saveAssignments(event) {
        event.preventDefault();
        hideMessage();
        if (!validateRows()) return;
        saveAssignmentButton.disabled = true;
        saveAssignmentButton.setAttribute('aria-busy', 'true');
        saveAssignmentButton.querySelector('[data-save-label]').textContent = 'Menyimpan...';
        try {
            const payload = await requestJson(assignmentCrud, {
                method: 'POST',
                body: formDataForRows(),
                headers: { Accept: 'application/json' }
            });
            const refreshed = await loadSummary(state.employeeId, { preserveMessage: true });
            const overviewRefreshed = await loadOverview();
            closeEmployeeEditor();
            if (refreshed && overviewRefreshed) showMessage('success', payload.message || 'Perubahan komponen gaji berhasil disimpan.');
            else showMessage('warning', 'Perubahan sudah disimpan, tetapi ringkasan belum berhasil diperbarui. Muat ulang halaman untuk melihat data terbaru.');
        } catch (error) {
            showMessage('danger', error.message);
            showServerErrors(error.fields);
        } finally {
            saveAssignmentButton.disabled = false;
            saveAssignmentButton.removeAttribute('aria-busy');
            saveAssignmentButton.querySelector('[data-save-label]').textContent = 'Simpan perubahan';
        }
    }

    function renderCatalog() {
        if (!catalogTable) return;
        const components = catalog.components || [];
        const levels = catalog.levels || [];
        const body = catalogTable.querySelector('tbody');
        if (!body) return;
        if (window.jQuery && window.jQuery.fn.dataTable && window.jQuery.fn.dataTable.isDataTable(catalogTable)) {
            window.jQuery(catalogTable).DataTable().destroy();
        }
        body.innerHTML = components.length ? components.map(function (component) {
            const levelCount = levels.filter(function (level) { return Number(level.component_id) === Number(component.id); }).length;
            const levelAction = canManageComponents && component.assignment_mode === 'level'
                ? '<button type="button" class="btn btn-sm btn-outline-info add-level" data-component-id="' + Number(component.id) + '">Tambah level</button>'
                : '<span class="text-muted small">Nominal karyawan</span>';
            const editAction = canManageComponents && Number(component.active) === 1
                ? '<button type="button" class="btn btn-sm btn-outline-secondary edit-component" data-id="' + Number(component.id) + '">Ubah</button>'
                : '';
            const archiveAction = canManageComponents && Number(component.active) === 1
                ? '<button type="button" class="btn btn-sm btn-link text-danger archive-component" data-id="' + Number(component.id) + '">Arsipkan</button>'
                : canManageComponents ? '<button type="button" class="btn btn-sm btn-link text-success restore-component" data-id="' + Number(component.id) + '">Pulihkan</button>' : '';
            const category = categoryFor(component);
            const grossUpStatus = Number(component.include_in_gross_up) === 1
                ? '<span class="badge badge-success">Ya</span>'
                : '<span class="text-muted">Tidak</span>';
            return '<tr><td><strong>' + escapeHtml(component.name) + '</strong><small class="d-block text-muted">' + escapeHtml(component.code) + '</small></td><td>' + escapeHtml(componentLabels[category] || category) + '</td><td>' + (component.assignment_mode === 'level' ? levelCount + ' level' : 'Per karyawan') + '</td><td>' + grossUpStatus + '</td><td><span class="kj-status ' + (Number(component.active) === 1 ? 'kj-status-active' : 'kj-status-archived') + '">' + (Number(component.active) === 1 ? 'Aktif' : 'Diarsipkan') + '</span></td><td class="text-nowrap">' + editAction + ' ' + levelAction + ' ' + archiveAction + '</td></tr>';
        }).join('') : '<tr><td colspan="6" class="kj-empty">Belum ada komponen gaji aktif.</td></tr>';
        initializeCatalogTable();
    }

    function initializeCatalogTable() {
        if (!window.jQuery || !window.jQuery.fn.DataTable) return;
        [catalogTable, page.querySelector('#taxBracketTable')].filter(Boolean).forEach(function (table) {
            if (window.jQuery.fn.dataTable.isDataTable(table)) return;
            window.jQuery(table).addClass('w-100').DataTable({
            responsive: true,
            pageLength: 10,
            order: [],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                zeroRecords: 'Data tidak ditemukan',
                paginate: { previous: '‹', next: '›' }
            }
            });
        });
    }

    if (window.jQuery) {
        window.jQuery('#payrollComponentsTabs a[data-toggle="tab"]').on('shown.bs.tab', function (event) {
            const pane = page.querySelector(event.target.getAttribute('href'));
            if (!pane || !window.jQuery.fn.DataTable) return;
            pane.querySelectorAll('table').forEach(function (table) {
                if (!window.jQuery.fn.dataTable.isDataTable(table)) return;
                const instance = window.jQuery(table).DataTable();
                instance.columns.adjust();
                if (instance.responsive) instance.responsive.recalc();
            });
        });
    }

    async function saveMasterForm(form, endpoint) {
        if (!validateMasterForm(form)) return;
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            const data = new FormData(form);
            data.set('_hrd_csrf', csrf);
            const payload = await requestJson(endpoint, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            showMessage('success', payload.message || 'Data master berhasil disimpan.');
            if (form.id === 'salaryComponentForm') {
                updateComponentCatalog(form, Number(payload.data && payload.data.id));
                if (window.jQuery) window.jQuery('#salaryComponentModal').modal('hide');
                if (state.employeeId) loadSummary(state.employeeId);
            } else {
                window.setTimeout(function () { window.location.reload(); }, 500);
            }
        } catch (error) {
            showMessage('danger', error.message);
            showServerErrors(error.fields, form);
        } finally {
            button.disabled = false;
        }
    }

    function updateComponentCatalog(form, savedId) {
        if (!savedId) return;
        const category = form.elements.category.value;
        let type = form.elements.type.value;
        if (['bpjs', 'jamsostek'].indexOf(category) !== -1) type = 'deduction';
        if (['base_salary', 'position_allowance', 'transport_allowance'].indexOf(category) !== -1) type = 'earning';
        const existing = (catalog.components || []).find(function (item) { return Number(item.id) === savedId; });
        const component = Object.assign({}, existing || { id: savedId, active: 1, deleted_at: null, level_count: 0 }, {
            id: savedId,
            code: form.elements.code.value.trim(),
            name: form.elements.name.value.trim(),
            category: category,
            type: type,
            taxable: form.querySelector('[name="taxable"]').checked ? 1 : 0,
            include_in_gross_up: type === 'deduction' && form.querySelector('[name="include_in_gross_up"][type="checkbox"]').checked ? 1 : 0,
            is_fixed: 1,
            default_amount: form.elements.default_amount.value || '0',
            assignment_mode: ['base_salary', 'position_allowance', 'transport_allowance'].indexOf(category) !== -1 ? 'level' : 'employee_amount',
            calculation_basis: category === 'overtime' ? 'hourly' : 'monthly'
        });
        const index = (catalog.components || []).findIndex(function (item) { return Number(item.id) === savedId; });
        if (index === -1) catalog.components.push(component);
        else catalog.components[index] = component;
        renderCatalog();
        syncLevelComponentOptions();
    }

    function syncLevelComponentOptions() {
        const select = document.querySelector('#salaryLevelComponent');
        if (!select) return;
        const selected = select.value;
        const options = activeComponents().filter(function (component) {
            return component.assignment_mode === 'level';
        });
        select.innerHTML = '<option value="">Pilih komponen...</option>' + options.map(function (component) {
            return '<option value="' + Number(component.id) + '">' + escapeHtml(component.name) + '</option>';
        }).join('');
        if (options.some(function (component) { return Number(component.id) === Number(selected); })) {
            select.value = selected;
        }
    }

    function syncGrossUpInput(form) {
        const category = form.elements.category.value;
        if (['bpjs', 'jamsostek'].indexOf(category) !== -1) form.elements.type.value = 'deduction';
        if (['base_salary', 'position_allowance', 'transport_allowance'].indexOf(category) !== -1) form.elements.type.value = 'earning';
        const type = form.elements.type.value;
        const checkbox = form.querySelector('[name="include_in_gross_up"][type="checkbox"]');
        if (!checkbox) return;
        if (type !== 'deduction') checkbox.checked = false;
        checkbox.disabled = type !== 'deduction';
    }

    function openComponentModal(componentId) {
        const form = document.querySelector('#salaryComponentForm');
        if (!form) return;
        form.reset();
        form.elements.id.value = '';
        form.elements.default_amount.value = '0';
        const component = (catalog.components || []).find(function (item) { return Number(item.id) === Number(componentId); });
        if (component) {
            Object.keys(component).forEach(function (key) {
                if (form.elements[key] && !['taxable', 'include_in_gross_up'].includes(key)) {
                    form.elements[key].value = component[key] == null ? '' : component[key];
                }
            });
            form.elements.id.value = component.id;
            form.querySelector('[name="taxable"]').checked = Number(component.taxable) === 1;
            form.querySelector('[name="include_in_gross_up"][type="checkbox"]').checked = Number(component.include_in_gross_up) === 1;
            form.querySelector('#salaryComponentModalTitle').textContent = 'Ubah komponen gaji';
        } else {
            form.querySelector('#salaryComponentModalTitle').textContent = 'Tambah komponen gaji';
        }
        syncGrossUpInput(form);
        if (window.jQuery) window.jQuery('#salaryComponentModal').modal('show');
    }

    function openLevelModal(componentId) {
        const form = document.querySelector('#salaryLevelForm');
        if (!form) return;
        form.reset();
        form.elements.component_id.value = componentId || '';
        form.elements.effective_from.value = new Date().toISOString().slice(0, 10);
        if (window.jQuery) window.jQuery('#salaryLevelModal').modal('show');
    }

    employeeSearchButton && employeeSearchButton.addEventListener('click', loadEmployees);
    employeeSearch && employeeSearch.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); loadEmployees(); }
    });
    employeeSelect && employeeSelect.addEventListener('change', function () { loadSummary(employeeSelect.value); });
    overviewSearchButton && overviewSearchButton.addEventListener('click', function () {
        state.overview.query = (overviewSearch && overviewSearch.value || '').trim();
        state.overview.offset = 0;
        loadOverview();
    });
    overviewSearch && overviewSearch.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            overviewSearchButton?.click();
        }
    });
    overviewPrevious && overviewPrevious.addEventListener('click', function () {
        state.overview.offset = Math.max(0, state.overview.offset - state.overview.limit);
        loadOverview();
    });
    overviewNext && overviewNext.addEventListener('click', function () {
        if (state.overview.offset + state.overview.limit >= state.overview.total) return;
        state.overview.offset += state.overview.limit;
        loadOverview();
    });
    backToOverview && backToOverview.addEventListener('click', closeEmployeeEditor);
    addAssignmentButton && addAssignmentButton.addEventListener('click', function () { createRow(); updatePreview(); });
    assignmentForm && assignmentForm.addEventListener('submit', saveAssignments);
    document.querySelector('#salaryComponentForm')?.addEventListener('submit', function (event) {
        event.preventDefault();
        saveMasterForm(event.target, 'HRD-Payroll-Component-CRUD');
    });
    document.querySelector('#salaryComponentForm')?.elements.type.addEventListener('change', function () {
        syncGrossUpInput(document.querySelector('#salaryComponentForm'));
    });
    document.querySelector('#salaryComponentForm')?.elements.category.addEventListener('change', function () {
        syncGrossUpInput(document.querySelector('#salaryComponentForm'));
    });
    document.querySelector('#salaryLevelForm')?.addEventListener('submit', function (event) {
        event.preventDefault();
        saveMasterForm(event.target, 'HRD-Payroll-Level-CRUD');
    });
    document.querySelector('#taxBracketForm')?.addEventListener('submit', function (event) {
        event.preventDefault();
        saveMasterForm(event.target, 'HRD-Payroll-Tax-Bracket-CRUD');
    });
    page.querySelector('#addTaxBracketButton')?.addEventListener('click', function () {
        const form = document.querySelector('#taxBracketForm');
        if (!form) return;
        form.reset();
        form.elements.effective_from.value = new Date().toISOString().slice(0, 10);
        if (window.jQuery) window.jQuery('#taxBracketModal').modal('show');
    });
    page.querySelector('#addSalaryComponentButton')?.addEventListener('click', function () {
        openComponentModal(null);
    });
    page.addEventListener('click', async function (event) {
        const editEmployee = event.target.closest('.edit-employee-components');
        if (editEmployee) {
            const employee = state.overviewItems.find(function (item) { return Number(item.id) === Number(editEmployee.dataset.employeeId); });
            if (employee) openEmployeeEditor(employee);
            return;
        }
        const componentEdit = canManageComponents && event.target.closest('.edit-component');
        if (componentEdit) { openComponentModal(componentEdit.dataset.id); return; }
        const levelButton = event.target.closest('.add-level');
        if (levelButton) { openLevelModal(levelButton.dataset.componentId); return; }
        const taxEdit = canManageTax && event.target.closest('.edit-tax-bracket');
        if (taxEdit) {
            const form = document.querySelector('#taxBracketForm');
            const bracket = (catalog.tax_brackets || []).find(function (item) { return Number(item.id) === Number(taxEdit.dataset.id); });
            if (!form || !bracket) return;
            form.reset();
            Object.keys(bracket).forEach(function (key) { if (form.elements[key]) form.elements[key].value = bracket[key] == null ? '' : bracket[key]; });
            if (window.jQuery) window.jQuery('#taxBracketModal').modal('show');
            return;
        }
        const taxArchive = canManageTax && event.target.closest('.archive-tax-bracket');
        if (taxArchive) {
            if (!window.confirm('Arsipkan acuan pajak ini? Histori payroll tetap aman.')) return;
            const data = new FormData();
            data.set('_hrd_csrf', csrf);
            data.set('id', taxArchive.dataset.id);
            try {
                const payload = await requestJson('HRD-Payroll-Tax-Bracket-Archive', { method: 'POST', body: data, headers: { Accept: 'application/json' } });
                showMessage('success', payload.message || 'Acuan pajak diarsipkan.');
                window.setTimeout(function () { window.location.reload(); }, 500);
            } catch (error) { showMessage('danger', error.message); }
            return;
        }
        const archiveButton = canManageComponents && event.target.closest('.archive-component, .restore-component');
        if (!archiveButton) return;
        const isArchive = archiveButton.classList.contains('archive-component');
        if (isArchive && !window.confirm('Arsipkan komponen ini? Assignment dan histori payroll tetap aman.')) return;
        const formData = new FormData();
        formData.set('_hrd_csrf', csrf);
        formData.set('id', archiveButton.dataset.id);
        try {
            const endpoint = isArchive ? 'HRD-Payroll-Component-Archive' : 'HRD-Payroll-Component-Restore';
            const payload = await requestJson(endpoint, { method: 'POST', body: formData, headers: { Accept: 'application/json' } });
            showMessage('success', payload.message || 'Status komponen diperbarui.');
            window.setTimeout(function () { window.location.reload(); }, 500);
        } catch (error) {
            showMessage('danger', error.message);
        }
    });

    renderCatalog();
    initializeCatalogTable();
    loadOverview();
    if (state.employeeId) loadSummary(state.employeeId);
})();

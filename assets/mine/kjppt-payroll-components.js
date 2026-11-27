(function () {
    'use strict';

    const page = document.querySelector('[data-payroll-components]');
    if (!page) return;

    const csrf = page.dataset.csrf || '';
    const catalog = window.KJPPT_SALARY_CATALOG || { components: [], levels: [] };
    const catalogApi = page.dataset.catalogApi || 'HRD-Payroll-Components-Api';
    const taxApi = page.dataset.taxApi || 'HRD-Payroll-Tax-Brackets-Api';
    catalog.pending_component_changes = catalog.pending_component_changes || {};
    catalog.pending_catalog_changes = catalog.pending_catalog_changes || [];
    catalog.can_access_approval = Boolean(catalog.can_access_approval);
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
    const archiveHistoryTableBody = page.querySelector('#salaryArchiveHistoryTableBody');
    const archiveHistoryLoadMore = page.querySelector('#salaryArchiveHistoryLoadMore');
    const archiveHistoryStatus = page.querySelector('#salaryArchiveHistoryStatus');

    const componentLabels = {
        base_salary: 'Gaji pokok',
        position_allowance: 'Tunjangan jabatan',
        attendance_allowance: 'Tunjangan kehadiran',
        overtime_rate: 'Tarif lembur',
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
        return ['bpjs', 'jamsostek', 'position_allowance', 'attendance_allowance', 'overtime_rate', 'transport_allowance'].indexOf(code) !== -1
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

    function displayNumber(value) {
        const amount = Number(value || 0);
        if (!Number.isFinite(amount)) return '0,00';
        return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount);
    }

    function moneyWithPrecision(value) {
        const amount = Number(value || 0);
        if (!Number.isFinite(amount)) return 'Rp 0,00';
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount);
    }

    function formulaType(item) {
        if (item && item.formula_type) return String(item.formula_type);
        if (item && item.formula_key) return String(item.formula_key).split(':')[0];
        return 'fixed_monthly';
    }

    function formulaDefinition(item) {
        const definitions = catalog.formula_definitions || {};
        return definitions[formulaType(item)] || {};
    }

    function componentNameByCode(code) {
        const component = (catalog.components || []).find(function (item) {
            return item.code === code || item.component_code === code;
        });
        return component ? (component.name || component.component_name || code) : (code || 'komponen dasar');
    }

    function formulaDescription(item) {
        const definition = formulaDefinition(item);
        const sourceLabels = catalog.quantity_source_labels || {};
        const source = sourceLabels[item && item.quantity_source_code]
            || (item && item.quantity_source_code)
            || 'sumber HRIS tervalidasi';
        const base = componentNameByCode(item && item.base_component_code);
        return String(definition.description || 'Formula tersimpan pada katalog komponen')
            .replace(/\{quantity_source\}/g, source)
            .replace(/\{base_component\}/g, base);
    }

    function assignmentValue(item) {
        const value = Number(item && item.amount || 0);
        const definition = formulaDefinition(item);
        if (definition.amount_kind === 'percentage') return displayNumber(value) + (definition.amount_suffix || '%');
        if (definition.amount_unit) return moneyWithPrecision(value) + ' / ' + definition.amount_unit;
        return moneyWithPrecision(value);
    }

    function baseSalaryMonthlyNominal() {
        let amount = null;
        let hasBaseSalaryRow = false;
        assignmentRows.querySelectorAll('.kj-assignment-row').forEach(function (row) {
            const component = componentById(row.querySelector('.assignment-component')?.value);
            if ((component && (component.component_code || component.code)) !== 'base_salary') return;
            hasBaseSalaryRow = true;
            const level = row.querySelector('.assignment-level');
            if (level) {
                const option = level.options[level.selectedIndex];
                amount = option && option.value !== '' && option.dataset.amount !== ''
                    && Number.isFinite(Number(option.dataset.amount))
                    ? Number(option.dataset.amount)
                    : null;
                return;
            }
            const input = row.querySelector('.assignment-amount');
            amount = input && input.value !== '' && Number.isFinite(Number(input.value))
                ? Number(input.value)
                : null;
        });
        if (hasBaseSalaryRow) return amount;

        const currentBase = activeAssignments().find(function (assignment) {
            return (assignment.component_code || assignment.code) === 'base_salary';
        });
        return currentBase ? assignmentAmount(currentBase) : null;
    }

    function updatePositionAllowancePreviews() {
        const baseAmount = baseSalaryMonthlyNominal();
        assignmentRows.querySelectorAll('[data-position-formula-preview]').forEach(function (preview) {
            const rateInput = preview.closest('.kj-assignment-row')?.querySelector('.assignment-amount');
            const rate = Number(rateInput && rateInput.value || 0);
            if (baseAmount === null) {
                preview.textContent = displayNumber(rate) + '% × Upah Tetap Awal periode / 100 = nominal periode; nominal aktual tampil setelah kalkulasi payroll.';
                return;
            }
            const fullMonthEstimate = Math.round((baseAmount * rate / 100) * 100) / 100;
            preview.textContent = displayNumber(rate) + '% × ' + moneyWithPrecision(baseAmount)
                + ' Upah Tetap Awal (nominal bulanan) / 100 = ' + moneyWithPrecision(fullMonthEstimate)
                + ' (estimasi bulan penuh; payroll memakai basis periode setelah menit dibayar).';
        });
    }

    function dateLabel(value) {
        if (!value) return 'Belum ditentukan';
        const parsed = new Date(value + 'T00:00:00');
        if (Number.isNaN(parsed.getTime())) return value;
        return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(parsed);
    }

    function todayLocal() {
        const today = new Date();
        return [today.getFullYear(), String(today.getMonth() + 1).padStart(2, '0'), String(today.getDate()).padStart(2, '0')].join('-');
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

    function createArchiveHistoryRow(history) {
        const row = document.createElement('tr');
        row.dataset.archiveHistoryRow = '1';

        function cell(label) {
            const element = document.createElement('td');
            element.dataset.label = label;
            return element;
        }

        function detail(parent, value) {
            const element = document.createElement('span');
            element.className = 'd-block small text-muted';
            element.textContent = String(value || '');
            parent.appendChild(element);
        }

        const reference = cell('Jenis dan referensi');
        const title = document.createElement('strong');
        title.textContent = String(history.event_type || 'Riwayat komponen');
        reference.appendChild(title);
        detail(reference, history.reference);
        row.appendChild(reference);

        const transition = cell('Perubahan status');
        transition.appendChild(document.createTextNode(String(history.before_status || '—') + ' '));
        const arrow = document.createElement('span');
        arrow.setAttribute('aria-label', 'menjadi');
        arrow.textContent = '→';
        transition.appendChild(arrow);
        transition.appendChild(document.createTextNode(' ' + String(history.after_status || '—')));
        row.appendChild(transition);

        const actor = cell('Aktor');
        actor.textContent = String(history.actor || '—');
        row.appendChild(actor);

        const source = cell('Waktu dan sumber');
        const time = document.createElement('time');
        time.dateTime = String(history.recorded_at || '');
        time.textContent = String(history.recorded_at || '—');
        source.appendChild(time);
        detail(source, history.source);
        row.appendChild(source);

        return row;
    }

    async function loadMoreArchiveHistory() {
        if (!archiveHistoryLoadMore || archiveHistoryLoadMore.disabled || !archiveHistoryTableBody) return;
        const offset = Math.max(0, Number(archiveHistoryLoadMore.dataset.nextOffset || 0));
        const pageSize = Math.max(1, Number(archiveHistoryLoadMore.dataset.pageSize || 25));
        archiveHistoryLoadMore.disabled = true;
        archiveHistoryLoadMore.textContent = 'Memuat riwayat...';
        if (archiveHistoryStatus) archiveHistoryStatus.textContent = 'Memuat riwayat berikutnya.';

        try {
            const payload = await requestJson(
                'HRD-Payroll-Components-Api?history_offset=' + encodeURIComponent(String(offset)),
                { headers: { Accept: 'application/json' } }
            );
            const data = payload.data || {};
            const items = Array.isArray(data.archive_history) ? data.archive_history : [];
            items.forEach(function (item) {
                archiveHistoryTableBody.appendChild(createArchiveHistoryRow(item));
            });

            const loaded = archiveHistoryTableBody.querySelectorAll('[data-archive-history-row]').length;
            const total = Math.max(0, Number(data.archive_history_total || 0));
            archiveHistoryLoadMore.dataset.total = String(total);
            archiveHistoryLoadMore.dataset.nextOffset = String(offset + items.length);
            if (archiveHistoryStatus) archiveHistoryStatus.textContent = 'Menampilkan ' + loaded + ' dari ' + total + ' peristiwa.';

            if (items.length === 0 || loaded >= total) {
                archiveHistoryLoadMore.textContent = 'Semua riwayat sudah dimuat';
                archiveHistoryLoadMore.hidden = true;
                return;
            }

            archiveHistoryLoadMore.textContent = 'Muat ' + Math.min(pageSize, total - loaded) + ' riwayat berikutnya';
            archiveHistoryLoadMore.disabled = false;
        } catch (error) {
            if (archiveHistoryStatus) archiveHistoryStatus.textContent = 'Riwayat berikutnya belum berhasil dimuat.';
            archiveHistoryLoadMore.textContent = 'Coba lagi';
            archiveHistoryLoadMore.disabled = false;
            showMessage('danger', error.message || 'Riwayat berikutnya belum berhasil dimuat.');
        }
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
                + '<small>' + escapeHtml(formulaDescription(item)) + '</small></span><b>' + escapeHtml(assignmentValue(item)) + '</b></li>';
        }).join('') + '</ul>';
    }

    function overviewIdentity(employee) {
        const details = [];
        if (employee.employee_number) details.push('No. Karyawan: ' + employee.employee_number);
        if (employee.nomorPekerja) details.push('No. Pekerja: ' + employee.nomorPekerja);
        return '<strong>' + escapeHtml(employee.nama || 'Karyawan') + '</strong>'
            + (details.length ? '<small>' + details.map(escapeHtml).join(' / ') + '</small>' : '');
    }

    function overviewMetric(metric) {
        metric = metric || {};
        const count = Number(metric.count || 0);
        const monthlyCount = Number(metric.monthly_count || 0);
        const variableCount = Number(metric.variable_count || 0);
        return '<strong>' + count + ' komponen</strong>'
            + (monthlyCount ? '<small>' + escapeHtml(money(metric.monthly_total || 0)) + ' nominal bulanan</small>' : '')
            + (variableCount ? '<small>' + variableCount + ' tarif/formula variabel</small>' : '')
            + (count === 0 ? '<small class="text-muted">Belum ada</small>' : '');
    }

    function overviewDetailTarget(employeeId, mobile) {
        return 'payroll-component-detail-' + Number(employeeId) + (mobile ? '-mobile' : '');
    }

    function overviewAction(employee) {
        const id = Number(employee.id);
        return '<button type="button" class="btn btn-sm btn-outline-secondary toggle-employee-detail" data-employee-id="' + id + '" data-detail-target="' + overviewDetailTarget(id, false) + '" aria-expanded="false">Rincian</button>'
            + (canManageAssignments ? ' <button type="button" class="btn btn-sm btn-outline-info edit-employee-components" data-employee-id="' + id + '" aria-label="Atur komponen untuk ' + escapeHtml(employee.nama) + '">Atur</button>' : '');
    }

    function renderEmployeeDetails(employeeId, data) {
        const employee = data.employee || {};
        const assignments = Array.isArray(data.assignments) ? data.assignments : [];
        if (!assignments.length) return '<p class="kj-detail-empty mb-0">Belum ada assignment komponen untuk karyawan ini.</p>';
        const todayValue = todayLocal();
        const protectedCodes = ['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'];
        return '<div class="kj-employee-detail-heading"><div><strong>' + escapeHtml(employee.nama || 'Rincian komponen') + '</strong><small>Rumus, nilai assignment, masa berlaku, dan status.</small></div>'
            + (canManageAssignments ? '<button type="button" class="btn btn-sm btn-outline-info edit-employee-components" data-employee-id="' + Number(employeeId) + '">Ubah assignment</button>' : '')
            + '</div><div class="kj-employee-detail-list">' + assignments.map(function (item) {
                const status = String(item.status || '') === 'active' ? 'Aktif' : 'Diarsipkan';
                const active = String(item.status || '') === 'active';
                const canArchive = canManageAssignments && active && protectedCodes.indexOf(String(item.component_code || '')) < 0;
                const effective = dateLabel(item.effective_from || '') + (item.effective_until ? ' s.d. ' + dateLabel(item.effective_until) : ' seterusnya');
                const editAction = canManageAssignments && active
                    ? '<button type="button" class="btn btn-sm btn-outline-info edit-employee-assignment" data-employee-id="' + Number(employeeId) + '" data-assignment-id="' + Number(item.id) + '" aria-label="Ubah ' + escapeHtml(assignmentName(item)) + '">Ubah</button>'
                    : '';
                const archiveAction = canArchive
                    ? '<div class="kj-assignment-archive-action"><label>Tidak berlaku mulai <input class="form-control form-control-sm assignment-archive-date" type="date" value="' + todayValue + '" required></label><button type="button" class="btn btn-sm btn-outline-danger archive-employee-assignment" data-employee-id="' + Number(employeeId) + '" data-assignment-id="' + Number(item.id) + '">Arsipkan</button></div>'
                    : '';
                const action = editAction || archiveAction
                    ? '<div class="kj-assignment-actions">' + editAction + archiveAction + '</div>'
                    : '';
                return '<article class="kj-employee-detail-item"><div class="kj-employee-detail-main"><div><strong>' + escapeHtml(assignmentName(item)) + '</strong><small>' + escapeHtml(formulaDescription(item)) + '</small><small>Efektif ' + escapeHtml(effective) + ' · ' + escapeHtml(status) + '</small></div><b>' + escapeHtml(assignmentValue(item)) + '</b></div>' + action + '</article>';
            }).join('') + '</div>';
    }

    async function loadEmployeeDetails(employeeId, container) {
        if (!container || container.dataset.loading === '1') return;
        container.dataset.loading = '1';
        container.innerHTML = '<p class="small text-muted mb-0" role="status">Memuat rincian komponen...</p>';
        try {
            const payload = await requestJson(assignmentApi + '?employee_id=' + encodeURIComponent(String(employeeId)), {
                headers: { Accept: 'application/json' }
            });
            container.innerHTML = renderEmployeeDetails(employeeId, payload.data || {});
            container.dataset.loaded = '1';
        } catch (error) {
            container.innerHTML = '<p class="small text-danger mb-0" role="alert">' + escapeHtml(error.message || 'Rincian komponen gagal dimuat.') + '</p>';
            container.dataset.loaded = '0';
        } finally {
            container.dataset.loading = '0';
        }
    }

    async function toggleEmployeeDetails(button) {
        const target = document.getElementById(button.dataset.detailTarget || '');
        if (!target) return;
        const row = target.closest('.kj-overview-detail-row');
        const opening = row ? row.hidden : target.hidden;
        if (row) row.hidden = !opening;
        else target.hidden = !opening;
        button.setAttribute('aria-expanded', opening ? 'true' : 'false');
        button.textContent = opening ? 'Tutup rincian' : 'Rincian';
        if (opening && target.dataset.loaded !== '1') {
            await loadEmployeeDetails(button.dataset.employeeId, target);
        }
    }

    function renderOverview(data) {
        const items = Array.isArray(data.items) ? data.items : [];
        state.overviewItems = items;
        state.overview.total = Number(data.total || 0);
        state.overview.offset = Number(data.offset || 0);
        state.overview.limit = Number(data.limit || state.overview.limit);

        if (overviewTableBody) {
            overviewTableBody.innerHTML = items.length ? items.map(function (employee) {
                const summary = employee.summary || {};
                const id = Number(employee.id);
                return '<tr><td class="kj-overview-employee">' + overviewIdentity(employee) + '<span class="badge ' + (employee.status === 'Lengkap' ? 'badge-success' : 'badge-warning') + ' mt-1">' + escapeHtml(employee.status || 'Status belum diketahui') + '</span></td>'
                    + '<td>' + overviewMetric(summary.income) + '</td>'
                    + '<td>' + overviewMetric(summary.deductions) + '</td>'
                    + '<td>' + overviewMetric(summary.gross_up) + '</td>'
                    + '<td>' + overviewMetric(summary.contributions) + '</td>'
                    + '<td class="kj-overview-action">' + overviewAction(employee) + '</td></tr>'
                    + '<tr id="' + overviewDetailTarget(id, false) + '-row" class="kj-overview-detail-row" hidden><td colspan="6"><div id="' + overviewDetailTarget(id, false) + '" class="kj-overview-detail-content" data-employee-detail="' + id + '"></div></td></tr>';
            }).join('') : '<tr><td colspan="6" class="kj-empty">' + (state.overview.query ? 'Tidak ada karyawan yang cocok dengan pencarian.' : 'Belum ada karyawan aktif.') + '</td></tr>';
        }

        if (overviewCards) {
            overviewCards.innerHTML = items.length ? items.map(function (employee) {
                const summary = employee.summary || {};
                const id = Number(employee.id);
                const detailId = overviewDetailTarget(id, true);
                return '<article class="kj-overview-card"><header>' + overviewIdentity(employee) + '<span class="badge ' + (employee.status === 'Lengkap' ? 'badge-success' : 'badge-warning') + ' mt-2">' + escapeHtml(employee.status || 'Status belum diketahui') + '</span></header>'
                    + '<dl class="kj-overview-metrics"><div><dt>Pendapatan</dt><dd>' + overviewMetric(summary.income) + '</dd></div><div><dt>Potongan</dt><dd>' + overviewMetric(summary.deductions) + '</dd></div><div><dt>Gross-up</dt><dd>' + overviewMetric(summary.gross_up) + '</dd></div><div><dt>Kontribusi perusahaan</dt><dd>' + overviewMetric(summary.contributions) + '</dd></div></dl>'
                    + '<button type="button" class="btn btn-sm btn-outline-secondary toggle-employee-detail" data-employee-id="' + id + '" data-detail-target="' + detailId + '" aria-expanded="false">Rincian</button>'
                    + (canManageAssignments ? ' <button type="button" class="btn btn-sm btn-outline-info edit-employee-components" data-employee-id="' + id + '">Atur</button>' : '')
                    + '<div id="' + detailId + '" class="kj-overview-detail-content mt-3" data-employee-detail="' + id + '" hidden></div>'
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
        if (!canManageAssignments) return false;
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

    async function openEmployeeEditor(employee, assignmentId) {
        if (!canManageAssignments || !employee) return;
        hideMessage();
        ensureEmployeeOption(employee);
        if (overviewContent) overviewContent.hidden = true;
        if (employeeEditor) employeeEditor.hidden = false;
        const loaded = await loadSummary(employee.id, { assignmentId: assignmentId || null });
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
            fixed: active.filter(function (item) {
                const code = item.component_code || item.code;
                return ['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'].indexOf(code) !== -1
                    || ['base_salary', 'position_allowance', 'transport_allowance', 'attendance_allowance', 'overtime_rate'].indexOf(categoryFor(item)) !== -1;
            }),
            contributions: active.filter(function (item) {
                return ['bpjs', 'jamsostek'].indexOf(categoryFor(item)) !== -1 && item.treatment !== 'employer_contribution';
            }),
            employerContributions: active.filter(function (item) { return item.treatment === 'employer_contribution'; }),
            grossUp: active.filter(function (item) {
                return Number(item.include_in_gross_up) === 1
                    && (item.type === 'deduction' || item.treatment === 'employee_deduction')
                    && item.treatment !== 'employer_contribution';
            }),
            other: active.filter(function (item) {
                return item.treatment !== 'employer_contribution'
                    && ['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate', 'transport_allowance', 'bpjs', 'jamsostek', 'regular_income_gross_up'].indexOf(categoryFor(item)) === -1;
            }),
            history: (summary.assignments || []).slice(0, 8)
        };
        page.querySelector('#payrollEmployeeName').textContent = employee.nama || 'Karyawan terpilih';
        page.querySelector('#payrollEmployeeMeta').textContent = [
            employee.employee_number ? 'No. karyawan: ' + employee.employee_number : null,
            employee.nomorPekerja ? 'Login: ' + employee.nomorPekerja : null,
            employee.employment_status === 'active' ? 'Aktif' : employee.employment_status
        ].filter(Boolean).join(' · ');
        renderSummaryList('payrollFixedSummary', groups.fixed, 'Belum ada assignment komponen wajib.');
        renderSummaryList('payrollContributionSummary', groups.contributions, 'Belum ada BPJS atau Jamsostek khusus.');
        renderSummaryList('payrollEmployerContributionSummary', groups.employerContributions, 'Belum ada kontribusi perusahaan khusus.');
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
                return '<li><span>' + escapeHtml(assignmentName(item)) + '<small class="d-block text-muted">' + escapeHtml(formulaDescription(item)) + '</small></span><strong>' + escapeHtml(assignmentValue(item)) + '</strong></li>';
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
            const selectedAssignmentId = Number(options && options.assignmentId || 0);
            const selectedAssignment = selectedAssignmentId > 0
                ? (Array.isArray(state.summary.assignments) ? state.summary.assignments : []).find(function (item) {
                    return Number(item.id) === selectedAssignmentId && String(item.status || '') === 'active';
                })
                : null;
            if (selectedAssignmentId > 0 && !selectedAssignment) {
                showMessage('warning', 'Assignment tidak lagi aktif. Periksa rincian karyawan sebelum mengubah data.');
            }
            resetAssignmentRows(selectedAssignment || null);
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
        if (selected && Number(selected.id) > 0) row.dataset.assignmentId = String(Number(selected.id));
        const rowTitle = selected && Number(selected.id) > 0 ? 'Ubah assignment tersimpan' : 'Komponen baru';
        const removeLabel = selected && Number(selected.id) > 0 ? 'Batalkan edit' : 'Hapus baris';
        row.innerHTML = '<div class="kj-row-heading"><span><span class="kj-row-number">' + state.rowSequence + '</span><strong class="ml-2">' + rowTitle + '</strong></span><button type="button" class="btn btn-sm btn-link text-danger remove-assignment" aria-label="' + removeLabel + '">' + removeLabel + '</button></div>'
            + '<div class="form-row">'
            + '<div class="form-group col-md-5"><label>Komponen *</label><select class="custom-select assignment-component" name="component_id" required>' + componentOptions(selected && selected.component_id) + '</select><div class="invalid-feedback" data-field-error></div></div>'
            + '<div class="form-group col-md-7 assignment-value-area"><div class="kj-assignment-empty-hint">Pilih komponen untuk menentukan level atau nominal.</div></div>'
            + '</div>'
            + '<div class="form-row assignment-date-area">'
            + '<div class="form-group col-md-4"><label>Berlaku mulai *</label><input type="date" class="form-control assignment-from" name="effective_from" required value="' + escapeHtml((selected && selected.effective_from) || todayLocal()) + '"><div class="invalid-feedback" data-field-error></div></div>'
            + '<div class="form-group col-md-4"><label>Berlaku sampai <span class="font-weight-normal text-muted">(opsional)</span></label><input type="date" class="form-control assignment-until" name="effective_until" value="' + escapeHtml((selected && selected.effective_until) || '') + '"><div class="invalid-feedback" data-field-error></div></div>'
            + '<div class="form-group col-md-4"><label>Catatan</label><div class="form-control-plaintext small text-muted assignment-row-hint">Perubahan berlaku untuk periode baru.</div></div>'
            + '</div>';
        assignmentRows.appendChild(row);
        const component = row.querySelector('.assignment-component');
        if (selected && Number(selected.id) > 0) component.disabled = true;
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
                    return '<option value="' + Number(level.id) + '" data-amount="' + escapeHtml(level.amount) + '"' + isSelected + '>' + escapeHtml(level.level_name || level.level_code) + ' — ' + escapeHtml(assignmentValue(Object.assign({}, component, { amount: level.amount }))) + '</option>';
                }).join('') + '</select><div class="invalid-feedback" data-field-error></div><div class="kj-amount-preview assignment-level-amount">Pilih level untuk melihat nominal.</div>';
            if (!levels.length) {
                area.innerHTML += '<div class="small text-danger mt-2">Belum ada level aktif. Tambahkan level di katalog di bawah.</div>';
            }
            const level = area.querySelector('.assignment-level');
            level.addEventListener('change', function () {
                const option = level.options[level.selectedIndex];
                area.querySelector('.assignment-level-amount').textContent = option && option.dataset.amount
                    ? assignmentValue(Object.assign({}, component, { amount: option.dataset.amount }))
                    : 'Pilih level untuk melihat nominal.';
                updatePreview();
            });
            level.dispatchEvent(new Event('change'));
            return;
        }
        const presets = presetsForComponent(component.id);
        const defaultAmount = selected && selected.amount != null ? selected.amount : component.default_amount;
        const definition = formulaDefinition(component);
        const isPercentage = definition.amount_kind === 'percentage';
        const rateLabel = definition.amount_label || 'Nominal khusus karyawan *';
        area.innerHTML = '<label>' + rateLabel + '</label><input type="number" min="0" step="0.01" class="form-control assignment-amount" name="amount" required value="' + escapeHtml(defaultAmount || '0') + '"><div class="invalid-feedback" data-field-error></div>'
            + '<div class="small text-muted mt-1">' + escapeHtml(formulaDescription(component)) + '</div>'
            + (definition.position_period_preview
                ? '<div class="small text-muted mt-1" data-position-formula-preview></div>'
                : '')
            + (presets.length ? '<div class="kj-presets" aria-label="Tarif yang sering digunakan">' + presets.map(function (preset) {
                return '<button type="button" class="kj-preset-button" data-amount="' + escapeHtml(preset.amount) + '">' + escapeHtml(assignmentValue(Object.assign({}, component, { amount: preset.amount }))) + '</button>';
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
        updatePositionAllowancePreviews();
    }

    function treatmentOptions(component, selectedTreatment) {
        let allowed;
        if (formulaDefinition(component).protected) {
            allowed = [['employee_earning', 'Tambahan penghasilan']];
        } else if (Number(component.include_in_gross_up) === 1) {
            allowed = [['employee_deduction', 'Potongan dari karyawan']];
        } else {
            allowed = [
                ['employee_deduction', 'Potongan dari karyawan'],
                ['employee_earning', 'Tambahan penghasilan'],
                ['employer_contribution', 'Kontribusi perusahaan']
            ];
        }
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

    function resetAssignmentRows(selectedAssignment) {
        assignmentRows.innerHTML = '';
        createRow(selectedAssignment || null);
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
                assignmentId: row.dataset.assignmentId || '',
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
        const additions = rowsData().filter(function (item) { return item.componentId; });
        preview.querySelector('[data-preview="before"]').textContent = activeAssignments().length + ' assignment aktif';
        preview.querySelector('[data-preview="after"]').textContent = additions.length + ' perubahan disiapkan';
        preview.querySelector('[data-preview="date"]').textContent = additions[0] && additions[0].from ? dateLabel(additions[0].from) : 'Belum diisi';
        preview.querySelector('[data-preview="impact"]').textContent = additions.length
            ? 'Nilai periode mengikuti formula dan sumber tervalidasi. Perubahan tersimpan dengan audit; payroll yang sudah dihitung perlu hitung ulang eksplisit.'
            : 'Pilih komponen untuk melihat formula, tarif, dan tanggal efektif.';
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
            if (item.assignmentId) formData.set(prefix + '[id]', item.assignmentId);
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
            const isSystemDefault = Number(component.is_system_default) === 1;
            const status = (catalog.global_statuses || {})[String(component.code)] || { is_enabled: true };
            const globallyEnabled = !isSystemDefault || component.code === 'base_salary' || status.is_enabled !== false;
            const levelCount = levels.filter(function (level) { return Number(level.component_id) === Number(component.id); }).length;
            const levelAction = canManageComponents && !isSystemDefault && component.assignment_mode === 'level'
                ? '<button type="button" class="btn btn-sm btn-outline-info add-level" data-component-id="' + Number(component.id) + '">Tambah level</button>'
                : isSystemDefault && component.assignment_mode === 'level'
                    ? '<span class="text-muted small">Level bawaan terkunci</span>'
                    : '<span class="text-muted small">Nominal karyawan</span>';
            const editAction = canManageComponents && !isSystemDefault && Number(component.active) === 1
                ? '<button type="button" class="btn btn-sm btn-outline-secondary edit-component" data-id="' + Number(component.id) + '">Ubah</button>' : '';
            const archiveAction = canManageComponents && !isSystemDefault
                ? (Number(component.active) === 1
                    ? '<button type="button" class="btn btn-sm btn-link text-danger archive-component" data-id="' + Number(component.id) + '">Arsipkan</button>'
                    : '<button type="button" class="btn btn-sm btn-link text-success restore-component" data-id="' + Number(component.id) + '">Pulihkan</button>') : '';
            const defaultAction = !isSystemDefault ? '' : component.code === 'base_salary'
                ? '<span class="text-muted small">Selalu aktif · tidak dapat dinonaktifkan</span>'
                : canManageComponents
                    ? '<label class="kj-effective-date-label">Efektif mulai<input class="form-control form-control-sm global-status-date" type="date" value="' + todayLocal() + '"></label><button type="button" class="btn btn-sm btn-outline-' + (globallyEnabled ? 'danger' : 'success') + ' toggle-system-component" data-id="' + Number(component.id) + '" data-enabled="' + (globallyEnabled ? '0' : '1') + '">' + (globallyEnabled ? 'Nonaktifkan global' : 'Aktifkan global') + '</button>'
                    : '<span class="text-muted small">Global ' + (globallyEnabled ? 'aktif' : 'nonaktif') + '</span>';
            const category = categoryFor(component);
            const grossUpStatus = Number(component.include_in_gross_up) === 1 ? '<span class="badge badge-success">Ya</span>' : '<span class="text-muted">Tidak</span>';
            const stateLabel = isSystemDefault ? (globallyEnabled ? 'Aktif global' : 'Nonaktif global') : (Number(component.active) === 1 ? 'Aktif' : 'Diarsipkan');
            const lockedBadge = isSystemDefault ? '<span class="badge badge-info mt-1">Bawaan sistem · terkunci</span>' : '';
            const effectiveDate = canManageComponents && !isSystemDefault
                ? '<label class="kj-effective-date-label">Efektif mulai<input class="form-control form-control-sm component-effective-date" type="date" value="' + todayLocal() + '"></label>' : '';
            return '<tr><td><strong>' + escapeHtml(component.name) + '</strong><small class="d-block text-muted">' + escapeHtml(component.code) + '</small>' + lockedBadge + '</td><td>' + escapeHtml(componentLabels[category] || category) + '</td><td>' + (component.assignment_mode === 'level' ? levelCount + ' level' : 'Per karyawan') + '</td><td>' + grossUpStatus + '</td><td><span class="kj-status ' + (globallyEnabled ? 'kj-status-active' : 'kj-status-archived') + '">' + stateLabel + '</span></td><td>' + effectiveDate + '<div class="kj-component-row-actions">' + editAction + ' ' + levelAction + ' ' + archiveAction + ' ' + defaultAction + '</div></td></tr>';
        }).join('') : '';
        const pendingPanel = page.querySelector('#pendingCatalogChangesPanel');
        if (pendingPanel) pendingPanel.hidden = true;
        initializeCatalogTable();
    }

    function renderTaxBrackets() {
        const table = page.querySelector('#taxBracketTable');
        const body = table && table.querySelector('tbody');
        if (!body) return;
        if (window.jQuery && window.jQuery.fn.dataTable && window.jQuery.fn.dataTable.isDataTable(table)) {
            window.jQuery(table).DataTable().destroy();
        }

        const brackets = Array.isArray(catalog.tax_brackets) ? catalog.tax_brackets : [];
        body.replaceChildren();
        if (brackets.length) {
            brackets.forEach(function (bracket) {
                const row = document.createElement('tr');
                const values = [
                    bracket.ptkp_status,
                    money(bracket.gross_min),
                    bracket.gross_max == null ? 'Tanpa batas' : money(bracket.gross_max),
                    new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 }).format(Number(bracket.rate_percent || 0)) + '%',
                    String(bracket.effective_from || '') + ' s/d ' + (bracket.effective_until || 'selanjutnya')
                ];
                values.forEach(function (value) {
                    const cell = document.createElement('td');
                    cell.textContent = String(value == null ? '' : value);
                    row.appendChild(cell);
                });
                const statusCell = document.createElement('td');
                const status = document.createElement('span');
                const active = Number(bracket.active) === 1;
                status.className = 'kj-status ' + (active ? 'kj-status-active' : 'kj-status-archived');
                status.textContent = active ? 'Aktif' : 'Diarsipkan';
                statusCell.appendChild(status);
                row.appendChild(statusCell);
                if (canManageTax) {
                    const actionCell = document.createElement('td');
                    const editButton = document.createElement('button');
                    editButton.type = 'button';
                    editButton.className = 'btn btn-sm btn-outline-info edit-tax-bracket';
                    editButton.dataset.id = String(Number(bracket.id));
                    editButton.textContent = 'Edit';
                    const archiveButton = document.createElement('button');
                    archiveButton.type = 'button';
                    archiveButton.className = 'btn btn-sm btn-outline-danger archive-tax-bracket ml-1';
                    archiveButton.dataset.id = String(Number(bracket.id));
                    archiveButton.textContent = 'Arsipkan';
                    actionCell.append(editButton, archiveButton);
                    row.appendChild(actionCell);
                }
                body.appendChild(row);
            });
        }
        initializeCatalogTable();
    }

    async function refreshMasterData(refreshTax) {
        const catalogPayload = await requestJson(catalogApi, { headers: { Accept: 'application/json' } });
        Object.assign(catalog, catalogPayload.data || {});
        renderCatalog();
        syncLevelComponentOptions();
        if (refreshTax) {
            const taxPayload = await requestJson(taxApi, { headers: { Accept: 'application/json' } });
            catalog.tax_brackets = Array.isArray(taxPayload.data) ? taxPayload.data : [];
            renderTaxBrackets();
        }
    }

    function initializeCatalogTable() {
        if (!window.jQuery || !window.jQuery.fn.DataTable) return;
        [catalogTable, page.querySelector('#taxBracketTable')].filter(Boolean).forEach(function (table) {
            if (window.jQuery.fn.dataTable.isDataTable(table)) return;
            const body = table.querySelector('tbody');
            if (body) {
                body.querySelectorAll('tr').forEach(function (row) {
                    const emptyCell = row.querySelector('td.kj-empty');
                    if (emptyCell && (emptyCell.colSpan > 1 || emptyCell.rowSpan > 1)) row.remove();
                });
            }
            window.jQuery(table).addClass('w-100').DataTable({
            responsive: true,
            pageLength: 10,
            order: [],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                emptyTable: table.id === 'taxBracketTable' ? 'Belum ada acuan pajak.' : 'Belum ada komponen gaji aktif.',
                zeroRecords: 'Data tidak ditemukan',
                paginate: { previous: '‹', next: '›' }
            }
            });
        });
    }

    function idempotencyKeyForForm(form, formData) {
        const fingerprint = JSON.stringify(Array.from(formData.entries())
            .filter(function (entry) { return entry[0] !== '_hrd_csrf' && entry[0] !== 'idempotency_key'; })
            .map(function (entry) { return [entry[0], String(entry[1])]; }));
        if (!form.dataset.idempotencyKey || form.dataset.idempotencyPayload !== fingerprint) {
            const randomId = window.crypto && typeof window.crypto.randomUUID === 'function'
                ? window.crypto.randomUUID()
                : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
            form.dataset.idempotencyKey = 'component-' + randomId;
            form.dataset.idempotencyPayload = fingerprint;
        }
        return form.dataset.idempotencyKey;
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
            if (form.id === 'salaryComponentForm') data.set('idempotency_key', idempotencyKeyForForm(form, data));
            const payload = await requestJson(endpoint, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            if (form.id === 'salaryComponentForm' && window.jQuery) window.jQuery('#salaryComponentModal').modal('hide');
            try {
                await refreshMasterData(form.id === 'taxBracketForm');
                if (form.id === 'salaryComponentForm') {
                    delete form.dataset.idempotencyKey;
                    delete form.dataset.idempotencyPayload;
                }
                showMessage('success', payload.message || 'Data master berhasil disimpan.');
            } catch (refreshError) {
                showMessage('warning', (payload.message || 'Data master berhasil disimpan.') + ' Tampilan belum berhasil diperbarui; muat ulang halaman untuk melihat data terbaru.');
            }
        } catch (error) {
            showMessage('danger', error.message);
            showServerErrors(error.fields, form);
        } finally {
            button.disabled = false;
        }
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

    function syncFormulaInputs(form) {
        const formulaType = form.elements.formula_type?.value || '';
        const definition = (catalog.formula_definitions || {})[formulaType] || {};
        const sourceGroup = form.querySelector('#salaryComponentQuantitySourceGroup');
        const sourceSelect = form.elements.quantity_source_code;
        const baseGroup = form.querySelector('#salaryComponentBaseComponentGroup');
        const baseSelect = form.elements.base_component_code;
        const currentSource = sourceSelect?.value || '';
        const currentBase = baseSelect?.value || '';
        const allowedSources = Array.isArray(definition.quantity_source_codes)
            ? definition.quantity_source_codes
            : (definition.default_quantity_source_code ? [definition.default_quantity_source_code] : []);
        const sourceLabels = catalog.quantity_source_labels || {};

        if (sourceSelect) {
            sourceSelect.replaceChildren(new Option('Pilih sumber kuantitas...', ''));
            allowedSources.forEach(function (sourceCode) {
                sourceSelect.add(new Option(sourceLabels[sourceCode] || sourceCode, sourceCode));
            });
            sourceSelect.required = allowedSources.length > 0;
            sourceSelect.value = allowedSources.indexOf(currentSource) >= 0
                ? currentSource
                : (allowedSources.length === 1 ? allowedSources[0] : '');
        }
        sourceGroup?.classList.toggle('d-none', allowedSources.length === 0);

        const requiresBase = definition.requires_base_component === true;
        if (baseSelect) {
            const componentCode = String(form.elements.code?.value || '').trim();
            Array.from(baseSelect.options).forEach(function (option) {
                option.disabled = option.value !== '' && option.dataset.componentCode === componentCode;
            });
            baseSelect.required = requiresBase;
            baseSelect.value = requiresBase && currentBase !== componentCode ? currentBase : '';
        }
        baseGroup?.classList.toggle('d-none', !requiresBase);
    }

    function openComponentModal(componentId) {
        const form = document.querySelector('#salaryComponentForm');
        if (!form) return;
        form.reset();
        form.elements.id.value = '';
        form.elements.default_amount.value = '0';
        const now = new Date();
        form.elements.effective_from.value = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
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
        syncFormulaInputs(form);
        if (window.jQuery) window.jQuery('#salaryComponentModal').modal('show');
    }

    function openLevelModal(componentId) {
        const form = document.querySelector('#salaryLevelForm');
        if (!form) return;
        form.reset();
        form.elements.component_id.value = componentId || '';
        form.elements.effective_from.value = todayLocal();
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
    archiveHistoryLoadMore && archiveHistoryLoadMore.addEventListener('click', loadMoreArchiveHistory);
    backToOverview && backToOverview.addEventListener('click', closeEmployeeEditor);
    addAssignmentButton && addAssignmentButton.addEventListener('click', function () { createRow(); updatePreview(); });
    assignmentForm && assignmentForm.addEventListener('submit', saveAssignments);
    assignmentForm && assignmentForm.addEventListener('input', updatePositionAllowancePreviews);
    assignmentForm && assignmentForm.addEventListener('change', updatePositionAllowancePreviews);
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
    document.querySelector('#salaryComponentForm')?.elements.formula_type.addEventListener('change', function () {
        syncFormulaInputs(document.querySelector('#salaryComponentForm'));
    });
    document.querySelector('#salaryComponentForm')?.elements.code.addEventListener('input', function () {
        syncFormulaInputs(document.querySelector('#salaryComponentForm'));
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
        form.elements.effective_from.value = todayLocal();
        if (window.jQuery) window.jQuery('#taxBracketModal').modal('show');
    });
    page.querySelector('#addSalaryComponentButton')?.addEventListener('click', function () {
        openComponentModal(null);
    });
    page.addEventListener('click', async function (event) {
        const editEmployee = event.target.closest('.edit-employee-components');
        const editAssignment = canManageAssignments && event.target.closest('.edit-employee-assignment');
        const detailToggle = event.target.closest('.toggle-employee-detail');
        if (detailToggle) {
            await toggleEmployeeDetails(detailToggle);
            return;
        }
        const assignmentArchiveButton = canManageAssignments && event.target.closest('.archive-employee-assignment');
        if (assignmentArchiveButton) {
            const detailContainer = assignmentArchiveButton.closest('[data-employee-detail]');
            const detailId = detailContainer ? detailContainer.id : '';
            const dateInput = assignmentArchiveButton.closest('.kj-assignment-archive-action')?.querySelector('.assignment-archive-date');
            if (!dateInput || !dateInput.value) {
                if (dateInput) dateInput.reportValidity();
                return;
            }
            if (!window.confirm('Arsipkan assignment mulai ' + dateInput.value + '? Snapshot payroll tersimpan tetap utuh; draft hanya berubah setelah hitung ulang eksplisit.')) return;
            assignmentArchiveButton.disabled = true;
            try {
                const form = new FormData();
                form.set('_hrd_csrf', csrf);
                form.set('employee_id', assignmentArchiveButton.dataset.employeeId);
                form.set('id', assignmentArchiveButton.dataset.assignmentId);
                form.set('effective_from', dateInput.value);
                const result = await requestJson(assignmentArchive, { method: 'POST', body: form, headers: { Accept: 'application/json' } });
                showMessage('success', result.message || 'Assignment berhasil diarsipkan.');
                await loadOverview();
                const refreshedContainer = document.getElementById(detailId);
                if (refreshedContainer) {
                    const refreshedRow = refreshedContainer.closest('.kj-overview-detail-row');
                    if (refreshedRow) refreshedRow.hidden = false;
                    else refreshedContainer.hidden = false;
                    const refreshedButton = Array.from(page.querySelectorAll('.toggle-employee-detail')).find(function (button) { return button.dataset.detailTarget === detailId; });
                    if (refreshedButton) {
                        refreshedButton.setAttribute('aria-expanded', 'true');
                        refreshedButton.textContent = 'Tutup rincian';
                    }
                    refreshedContainer.dataset.loaded = '0';
                    await loadEmployeeDetails(assignmentArchiveButton.dataset.employeeId, refreshedContainer);
                }
            } catch (error) {
                showMessage('danger', error.message || 'Assignment belum berhasil diarsipkan.');
                assignmentArchiveButton.disabled = false;
            }
            return;
        }
        if (editAssignment) {
            const employee = state.overviewItems.find(function (item) { return Number(item.id) === Number(editAssignment.dataset.employeeId); });
            if (employee) openEmployeeEditor(employee, Number(editAssignment.dataset.assignmentId));
            return;
        }
        if (editEmployee) {
            const employee = state.overviewItems.find(function (item) { return Number(item.id) === Number(editEmployee.dataset.employeeId); });
            if (employee) openEmployeeEditor(employee);
            return;
        }
        const componentEdit = canManageComponents && event.target.closest('.edit-component');
        if (componentEdit) { openComponentModal(componentEdit.dataset.id); return; }
        const systemToggle = canManageComponents && event.target.closest('.toggle-system-component');
        if (systemToggle) {
            const component = (catalog.components || []).find(function (item) { return Number(item.id) === Number(systemToggle.dataset.id); });
            if (!component || systemToggle.disabled) return;
            const dateInput = systemToggle.closest('td')?.querySelector('.global-status-date');
            if (!dateInput || !dateInput.value) {
                if (dateInput) dateInput.reportValidity();
                return;
            }
            const enabled = systemToggle.dataset.enabled === '1';
            const confirmMessage = (enabled ? 'Aktifkan' : 'Nonaktifkan') + ' ' + component.name + ' secara global mulai ' + dateInput.value + '? Draft payroll tersimpan tidak berubah sampai hitung ulang eksplisit.';
            if (!window.confirm(confirmMessage)) return;
            systemToggle.disabled = true;
            try {
                const form = new FormData();
                form.set('_hrd_csrf', csrf);
                form.set('id', String(component.id));
                form.set('active', enabled ? '1' : '0');
                form.set('effective_from', dateInput.value);
                const result = await requestJson('HRD-Payroll-Component-Toggle-System', { method: 'POST', body: form, headers: { Accept: 'application/json' } });
                try {
                    await refreshMasterData(false);
                    showMessage('success', result.message || 'Status global komponen berhasil disimpan.');
                } catch (refreshError) {
                    showMessage('warning', (result.message || 'Status global komponen berhasil disimpan.') + ' Tampilan belum berhasil diperbarui; muat ulang halaman untuk melihat status terbaru.');
                }
            } catch (error) {
                showMessage('danger', error.message || 'Status global komponen belum berhasil disimpan.');
                systemToggle.disabled = false;
            }
            return;
        }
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
                try {
                    await refreshMasterData(true);
                    showMessage('success', payload.message || 'Acuan pajak diarsipkan.');
                } catch (refreshError) {
                    showMessage('warning', (payload.message || 'Acuan pajak diarsipkan.') + ' Tampilan belum berhasil diperbarui; muat ulang halaman untuk melihat status terbaru.');
                }
            } catch (error) { showMessage('danger', error.message); }
            return;
        }
        const archiveButton = canManageComponents && event.target.closest('.archive-component, .restore-component');
        if (!archiveButton) return;
        const isArchive = archiveButton.classList.contains('archive-component');
        const effectiveDate = archiveButton.closest('td')?.querySelector('.component-effective-date');
        if (!effectiveDate || !effectiveDate.value) {
            if (effectiveDate) effectiveDate.reportValidity();
            return;
        }
        if (isArchive && !window.confirm('Arsipkan komponen ini mulai ' + effectiveDate.value + '? Assignment dan histori payroll tetap tersimpan.')) return;
        const formData = new FormData();
        formData.set('_hrd_csrf', csrf);
        formData.set('id', archiveButton.dataset.id);
        formData.set('effective_from', effectiveDate.value);
        try {
            const endpoint = isArchive ? 'HRD-Payroll-Component-Archive' : 'HRD-Payroll-Component-Restore';
            const payload = await requestJson(endpoint, { method: 'POST', body: formData, headers: { Accept: 'application/json' } });
            try {
                await refreshMasterData(false);
                showMessage('success', payload.message || 'Status komponen diperbarui.');
            } catch (refreshError) {
                showMessage('warning', (payload.message || 'Status komponen diperbarui.') + ' Tampilan belum berhasil diperbarui; muat ulang halaman untuk melihat status terbaru.');
            }
        } catch (error) {
            showMessage('danger', error.message);
        }
    });

    renderCatalog();
    initializeCatalogTable();
    loadOverview();
    if (state.employeeId) loadSummary(state.employeeId);
})();

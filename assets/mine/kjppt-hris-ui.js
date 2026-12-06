(function (window, document, $) {
    'use strict';

    const language = {
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_',
        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
        emptyTable: 'Belum ada data.',
        zeroRecords: 'Data tidak ditemukan',
        paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
    };

    function prioritizeActionColumns(table) {
        const element = typeof table === 'string' ? document.querySelector(table) : (table && table.jquery ? table[0] : table);
        if (!element || !element.tHead) return element;

        const headers = element.tHead.querySelectorAll('th');
        const body = element.tBodies && element.tBodies[0];
        headers.forEach(function (header, index) {
            const label = (header.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
            const namedAction = /^(aksi|action|tindakan)$/.test(label) || header.hasAttribute('data-action-column');
            const blankAction = !label && body && Array.from(body.rows).some(function (row) {
                const cell = row.cells && row.cells[index];
                return cell && cell.querySelector('button, a, input, select, textarea');
            });

            if (namedAction || blankAction) header.setAttribute('data-priority', '1');
        });

        return element;
    }

    function getActionColumnTargets(table) {
        const element = prioritizeActionColumns(table);
        if (!element || !element.tHead) return [];

        return Array.from(element.tHead.querySelectorAll('th[data-priority="1"]')).map(function (header) {
            return Array.prototype.indexOf.call(header.parentNode.children, header);
        });
    }

    function prepareDataTable(table) {
        const element = typeof table === 'string' ? document.querySelector(table) : (table && table.jquery ? table[0] : table);
        prioritizeActionColumns(element);
        const body = element && element.tBodies && element.tBodies[0];
        if (!body || body.rows.length !== 1) return null;

        const row = body.rows[0];
        if (row.cells.length !== 1 || !row.cells[0].hasAttribute('colspan')) return null;

        const message = (row.cells[0].textContent || '').replace(/\s+/g, ' ').trim();
        row.remove();
        return message || null;
    }

    function setMessage(message, type, text) {
        if (!message) return;
        message.className = 'alert alert-' + type;
        message.textContent = text || '';
        message.classList.remove('d-none');
        message.setAttribute('role', 'alert');
        message.setAttribute('aria-live', 'polite');
    }

    function finishAction(options) {
        options = options || {};
        const button = options.button;
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'false');
            button.classList.add('is-complete');
            if (options.hideSiblingActions) {
                const cell = button.closest('td, .modal-footer, .form-group');
                if (cell) cell.querySelectorAll('button[data-decision], .decide-trip, .decide-leave, .decide-overtime, .js-invalidate, .js-restore').forEach(function (item) {
                    item.disabled = true;
                });
            }
        }
        if (options.row) {
            options.row.classList.add('kj-ajax-updated');
            options.row.setAttribute('data-ajax-state', options.state || 'updated');
            if (options.status) {
                const status = options.row.querySelector('[data-status-cell] .badge, .status-badge');
                if (status) status.textContent = options.status;
            }
        }
        if (options.messageElement && options.message) setMessage(options.messageElement, 'success', options.message);
        document.dispatchEvent(new CustomEvent('hris:action-success', { detail: options }));
    }

    function initDataTable(table, options) {
        if (!$ || !$.fn || !$.fn.dataTable || !table) return null;
        const element = typeof table === 'string' ? $(table) : $(table);
        if (!element.length) return null;
        const actionTargets = getActionColumnTargets(element[0]);
        if ($.fn.dataTable.isDataTable(element[0])) return element.DataTable();
        const emptyMessage = prepareDataTable(element[0]);
        const config = Object.assign({
            responsive: true,
            pageLength: 25,
            order: [],
            language: language
        }, options || {});
        config.language = Object.assign({}, language, (options && options.language) || {});
        config.columnDefs = (config.columnDefs || []).concat(actionTargets.length ? [{ targets: actionTargets, responsivePriority: 1 }] : []);
        if (emptyMessage) config.language.emptyTable = emptyMessage;
        return element.DataTable(config);
    }

    function adjustTables(root) {
        if (!$ || !$.fn || !$.fn.dataTable) return;
        const scope = root || document;
        $(scope).find('.js-hrd-datatable, table.w-100').each(function () {
            if ($.fn.dataTable.isDataTable(this)) $(this).DataTable().columns.adjust();
        });
    }

    function clearSelection(selector) {
        document.querySelectorAll(selector || 'input[type="checkbox"][data-id]').forEach(function (input) {
            input.checked = false;
        });
        document.querySelectorAll('input[type="checkbox"][id^="selectAll"]').forEach(function (input) {
            input.checked = false;
            input.indeterminate = false;
        });
    }

    function updateRowStatus(row, status, label, badgeClass) {
        if (!row) return;
        const cell = row.querySelector('[data-status-cell]');
        if (!cell) return;
        cell.innerHTML = '<span class="badge ' + (badgeClass || 'badge-info') + ' status-badge">' + String(label || status || '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        }) + '</span>';
    }

    function setLoading(element, state) {
        if (!element) return;
        element.classList.toggle('is-loading', !!state);
        element.setAttribute('aria-busy', state ? 'true' : 'false');
    }

    // Reuse server-rendered rows without replacing forms or executing fetched scripts.
    async function refreshTable(selector, requestUrl) {
        const table = document.querySelector(selector);
        if (!table) throw new Error('Tabel tidak tersedia.');
        setLoading(table, true);
        try {
            const response = await fetch(requestUrl || window.location.href, { headers: { Accept: 'text/html' }, cache: 'no-store' });
            if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('text/html')) {
                throw new Error('Data tersimpan, tetapi tabel belum dapat diperbarui. Segarkan halaman untuk memeriksa hasil.');
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = page.querySelector(selector + ' tbody');
            if (!fresh) throw new Error('Tabel tidak tersedia pada respons. Periksa sesi dan hak akses Anda.');
            const rows = Array.from(fresh.rows).filter(function (row) { return !row.querySelector('td[colspan]'); });
            disposeHelpTips(table.tBodies && table.tBodies[0] ? table.tBodies[0] : table);
            if ($ && $.fn.dataTable && $.fn.dataTable.isDataTable(table)) {
                const api = $(table).DataTable();
                const currentPage = api.page();
                api.clear().rows.add(rows).draw(false);
                api.page(Math.min(currentPage, Math.max(0, api.page.info().pages - 1))).draw('page');
            } else {
                table.tBodies[0].replaceChildren(...Array.from(fresh.rows));
            }
            initHelpTips(table);
        } finally {
            setLoading(table, false);
        }
    }

    async function refreshFragments(selectors) {
        const targets = (selectors || []).map(function (selector) {
            return { selector: selector, current: document.querySelector(selector) };
        });
        if (!targets.length || targets.some(function (item) { return !item.current; })) throw new Error('Bagian halaman tidak tersedia.');
        targets.forEach(function (item) { setLoading(item.current, true); });
        try {
            const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, cache: 'no-store' });
            if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('text/html')) {
                throw new Error('Data tersimpan, tetapi bagian halaman belum dapat diperbarui.');
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const replacements = targets.map(function (item) {
                const fresh = page.querySelector(item.selector);
                if (!fresh) throw new Error('Bagian halaman tidak tersedia pada respons. Periksa sesi dan hak akses Anda.');
                return { selector: item.selector, current: item.current, fresh: fresh };
            });
            replacements.forEach(function (item) {
                disposeHelpTips(item.current);
                const freshNode = document.importNode ? document.importNode(item.fresh, true) : item.fresh.cloneNode(true);
                const currentTables = Array.from(item.current.querySelectorAll('table'));
                const freshTables = Array.from(freshNode.querySelectorAll('table'));
                currentTables.forEach(function (currentTable, index) {
                    const freshTable = freshTables[index];
                    if (!freshTable) return;
                    const isDataTable = $ && $.fn && $.fn.dataTable && $.fn.dataTable.isDataTable(currentTable);
                    if (isDataTable) {
                        const freshRows = Array.from(freshTable.tBodies[0] ? freshTable.tBodies[0].rows : []).filter(function (row) {
                            return !row.querySelector('td[colspan]');
                        }).map(function (row) { return document.importNode ? document.importNode(row, true) : row.cloneNode(true); });
                        $(currentTable).DataTable().clear().rows.add(freshRows).draw(false);
                        const wrapper = currentTable.closest('.dataTables_wrapper');
                        freshTable.replaceWith(wrapper && item.current.contains(wrapper) ? wrapper : currentTable);
                    }
                });
                item.current.replaceWith(freshNode);
            });
            if ($ && $.fn && $.fn.dataTable) {
                replacements.forEach(function (item) {
                    const target = document.querySelector(item.selector);
                    if (!target) return;
                    const tables = [];
                    if (target.matches('table.js-hrd-datatable, table.bt-data-table')) tables.push(target);
                    target.querySelectorAll('table.js-hrd-datatable, table.bt-data-table').forEach(function (table) { tables.push(table); });
                    tables.forEach(function (table) {
                        if ($.fn.dataTable.isDataTable(table)) return;
                        initDataTable(table, { pageLength: 10 });
                    });
                });
            }
            document.dispatchEvent(new CustomEvent('hris:fragments-refreshed', { detail: { selectors: selectors } }));
        } finally {
            targets.forEach(function (item) { setLoading(item.current, false); });
        }
    }

    function refreshFragment(selector) { return refreshFragments([selector]); }

    function collectBoundHelpTips(root) {
        const scope = root || document;
        const nodes = [];
        if (scope.nodeType === 1 && scope.getAttribute('data-kj-help-bound') === '1') nodes.push(scope);
        if (scope.querySelectorAll) {
            scope.querySelectorAll('[data-kj-help-bound="1"]').forEach(function (node) { nodes.push(node); });
        }
        return nodes;
    }

    function disposeHelpTips(root) {
        if (!$ || !$.fn || typeof $.fn.tooltip !== 'function') return;
        collectBoundHelpTips(root).forEach(function (node) {
            try { $(node).tooltip('dispose'); } catch (error) { /* ignore detached node */ }
            node.removeAttribute('data-kj-help-bound');
        });
    }

    function hideHelpTips(root, exceptElement) {
        if (!$ || !$.fn || typeof $.fn.tooltip !== 'function') return;
        collectBoundHelpTips(root).forEach(function (node) {
            if (exceptElement && node === exceptElement) return;
            try { $(node).tooltip('hide'); } catch (error) { /* ignore detached node */ }
        });
    }

    function initHelpTips(root) {
        if (!$ || !$.fn || typeof $.fn.tooltip !== 'function') return;
        const scope = root || document;
        const nodes = [];
        if (scope.nodeType === 1 && scope.hasAttribute('data-kj-help')) nodes.push(scope);
        if (scope.querySelectorAll) {
            scope.querySelectorAll('[data-kj-help]').forEach(function (node) { nodes.push(node); });
        }
        nodes.forEach(function (node) {
            if (node.getAttribute('data-kj-help-bound') === '1') return;
            const text = (node.getAttribute('data-kj-help') || '').trim();
            if (!text) return;
            const placement = node.getAttribute('data-kj-help-placement') || 'top';
            node.setAttribute('data-kj-help-bound', '1');
            $(node).tooltip({
                container: 'body',
                placement: placement,
                trigger: 'hover focus click',
                html: false,
                boundary: 'viewport',
                title: function () { return this.getAttribute('data-kj-help') || ''; },
                template: '<div class="tooltip kj-help-tooltip" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>'
            });
        });
    }

    window.KjHrisUi = window.KjHrisUi || {};
    window.KjHrisUi.language = language;
    window.KjHrisUi.prioritizeActionColumns = prioritizeActionColumns;
    window.KjHrisUi.getActionColumnTargets = getActionColumnTargets;
    window.KjHrisUi.prepareDataTable = prepareDataTable;
    window.KjHrisUi.setMessage = setMessage;
    window.KjHrisUi.finishAction = finishAction;
    window.KjHrisUi.initDataTable = initDataTable;
    window.KjHrisUi.adjustTables = adjustTables;
    window.KjHrisUi.clearSelection = clearSelection;
    window.KjHrisUi.updateRowStatus = updateRowStatus;
    window.KjHrisUi.setLoading = setLoading;
    window.KjHrisUi.refreshTable = refreshTable;
    window.KjHrisUi.refreshFragment = refreshFragment;
    window.KjHrisUi.refreshFragments = refreshFragments;
    window.KjHrisUi.initHelpTips = initHelpTips;
    window.KjHrisUi.hideHelpTips = hideHelpTips;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initHelpTips(document); });
    } else {
        initHelpTips(document);
    }

    document.addEventListener('hris:fragments-refreshed', function () {
        initHelpTips(document);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' || event.key === 'Esc') {
            hideHelpTips(document);
        }
    });

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest ? event.target.closest('[data-kj-help]') : null;
        if (trigger) {
            hideHelpTips(document, trigger);
            return;
        }
        if (event.target.closest && event.target.closest('.kj-help-tooltip')) return;
        hideHelpTips(document);
    });

    if ($ && $.fn) {
        $(document).on('shown.bs.modal', function (event) {
            initHelpTips(event.target || document);
        });
    }

    document.addEventListener('shown.bs.collapse', function () {
        adjustTables(document);
    });
}(window, document, window.jQuery));

const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

function fixture(response) {
    const busy = [];
    const table = { classList: { toggle() {} }, setAttribute(name, value) { busy.push([name, value]); }, tBodies: [{ replaceChildren(...rows) { table.rows = rows; } }] };
    const document = { querySelector() { return table; }, addEventListener() {} };
    const window = { location: { href: 'https://example.test/HRD-BusinessTrip' } };
    const rows = [{ querySelector() { return null; } }];
    const context = { window, document, fetch: async () => response, DOMParser: class { parseFromString() { return { querySelector() { return { rows }; } }; } } };
    vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../../assets/mine/kjppt-hris-ui.js'), 'utf8'), context);
    return { ui: window.KjHrisUi, table, rows, busy };
}

function fragmentFixture(response) {
    const busy = [];
    const events = [];
    const current = {
        classList: { toggle() {} },
        setAttribute(name, value) { busy.push([name, value]); },
        querySelectorAll() { return []; },
        replaceWith(node) { current.replacement = node; }
    };
    const fresh = { querySelectorAll() { return []; } };
    const document = {
        querySelector(selector) { return selector === '#summary' ? current : null; },
        importNode(node) { return node; },
        addEventListener() {},
        dispatchEvent(event) { events.push(event); }
    };
    const window = { location: { href: 'https://example.test/HRD-Payroll-Review' } };
    const context = {
        window,
        document,
        CustomEvent: class { constructor(type, init) { this.type = type; this.detail = init.detail; } },
        fetch: async () => response,
        DOMParser: class { parseFromString() { return { querySelector(selector) { return selector === '#summary' ? fresh : null; } }; } }
    };
    vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../../assets/mine/kjppt-hris-ui.js'), 'utf8'), context);
    return { ui: window.KjHrisUi, current, fresh, busy, events };
}

function emptyTableFixture() {
    const body = { rows: [] };
    const row = {
        cells: [{ hasAttribute(name) { return name === 'colspan'; }, textContent: '  Belum ada   pengajuan.  ' }],
        remove() { body.rows = body.rows.filter(item => item !== row); }
    };
    body.rows.push(row);
    const table = { tBodies: [body] };
    const document = { querySelector() { return table; }, addEventListener() {} };
    const window = { location: { href: 'https://example.test/HRD-Payroll-Review' } };
    const context = { window, document };
    vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../../assets/mine/kjppt-hris-ui.js'), 'utf8'), context);
    return { ui: window.KjHrisUi, body, row, table };
}

function actionPriorityFixture() {
    const actionHeader = {
        textContent: 'Aksi',
        attributes: {},
        hasAttribute(name) { return Object.prototype.hasOwnProperty.call(this.attributes, name); },
        setAttribute(name, value) { this.attributes[name] = value; }
    };
    const regularHeader = {
        textContent: 'Nama',
        attributes: {},
        hasAttribute(name) { return Object.prototype.hasOwnProperty.call(this.attributes, name); },
        setAttribute(name, value) { this.attributes[name] = value; }
    };
    const headerRow = { children: [regularHeader, actionHeader] };
    regularHeader.parentNode = headerRow;
    actionHeader.parentNode = headerRow;
    const table = {
        tHead: { querySelectorAll(selector) {
            const headers = [regularHeader, actionHeader];
            return selector.includes('data-priority')
                ? headers.filter(header => header.attributes['data-priority'] === '1')
                : headers;
        } },
        tBodies: [{ rows: [{ cells: [{}, { querySelector() { return {}; } }] }] }]
    };
    const document = { querySelector() { return table; }, addEventListener() {} };
    const window = { location: { href: 'https://example.test/HRD-Karyawan' } };
    const context = { window, document };
    vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../../assets/mine/kjppt-hris-ui.js'), 'utf8'), context);
    return { ui: window.KjHrisUi, actionHeader, regularHeader, table };
}

test('refresh replaces server rows and clears loading', async () => {
    const f = fixture({ ok: true, redirected: false, headers: { get() { return 'text/html'; } }, text: async () => '<table></table>' });
    await f.ui.refreshTable('#trips');
    assert.equal(f.table.rows[0], f.rows[0]);
    assert.deepEqual(f.busy, [['aria-busy', 'true'], ['aria-busy', 'false']]);
});

test('fragment refresh swaps server content and announces completion', async () => {
    const f = fragmentFixture({ ok: true, redirected: false, headers: { get() { return 'text/html'; } }, text: async () => '<section></section>' });
    await f.ui.refreshFragment('#summary');
    assert.equal(f.current.replacement, f.fresh);
    assert.deepEqual(f.busy, [['aria-busy', 'true'], ['aria-busy', 'false']]);
    assert.equal(f.events[0].type, 'hris:fragments-refreshed');
    assert.deepEqual(Array.from(f.events[0].detail.selectors), ['#summary']);
});

test('DataTables empty placeholder is converted to a localized empty-state message', () => {
    const f = emptyTableFixture();
    assert.equal(f.ui.prepareDataTable(f.table), 'Belum ada pengajuan.');
    assert.deepEqual(f.body.rows, []);
});

test('DataTables action columns stay visible in responsive mode', () => {
    const f = actionPriorityFixture();
    f.ui.prioritizeActionColumns(f.table);
    assert.equal(f.actionHeader.attributes['data-priority'], '1');
    assert.equal(f.regularHeader.attributes['data-priority'], undefined);
    assert.deepEqual(Array.from(f.ui.getActionColumnTargets(f.table)), [1]);
});

for (const response of [
    { ok: false, redirected: false },
    { ok: true, redirected: true },
    { ok: true, redirected: false, headers: { get() { return 'application/json'; } } }
]) test('refresh rejects denied, redirected or non-HTML responses without replacing data', async () => {
    const f = fixture(response);
    await assert.rejects(f.ui.refreshTable('#trips'));
    assert.equal(f.table.rows, undefined);
    assert.equal(f.busy.at(-1)[1], 'false');
});

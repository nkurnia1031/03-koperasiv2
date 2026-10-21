const { test, expect } = require('@playwright/test');
const path = require('node:path');

const uiScript = path.resolve(__dirname, '../../../assets/mine/kjppt-hris-ui.js');
const origin = 'https://ci.test';
const initialPage = `<!doctype html>
<html lang="id">
  <body>
    <table id="trips">
      <thead><tr><th>Perjalanan</th><th>Aksi</th></tr></thead>
      <tbody><tr id="old-row"><td>Data lama</td><td><button>Lihat</button></td></tr></tbody>
    </table>
    <section id="summary"><p>Ringkasan lama</p></section>
  </body>
</html>`;

async function loadUi(page, responses = {}) {
  const requests = [];
  let initialPageServed = false;

  await page.route(`${origin}/**`, async (route) => {
    const request = route.request();
    const pathname = new URL(request.url()).pathname;
    requests.push(request);

    if (pathname === '/' && !initialPageServed) {
      initialPageServed = true;
      await route.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body: initialPage });
      return;
    }

    const response = responses[pathname];
    if (!response) {
      await route.abort();
      return;
    }

    await route.fulfill({
      status: response.status || 200,
      headers: response.headers,
      contentType: response.contentType || 'text/html; charset=utf-8',
      body: response.body || ''
    });
  });

  await page.goto(`${origin}/`);
  await page.addScriptTag({ path: uiScript });
  return { requests };
}

test('refreshTable replaces rows from an HTML response and clears its loading state', async ({ page }) => {
  const { requests } = await loadUi(page, {
    '/fresh': {
      body: '<table id="trips"><tbody><tr id="new-row"><td>Data terbaru</td><td><button>Buka</button></td></tr></tbody></table>'
    }
  });

  await page.evaluate(() => window.KjHrisUi.refreshTable('#trips', 'https://ci.test/fresh'));

  await expect(page.locator('#old-row')).toHaveCount(0);
  await expect(page.locator('#new-row')).toContainText('Data terbaru');
  await expect(page.locator('#trips')).toHaveAttribute('aria-busy', 'false');
  await expect(page.locator('#trips')).not.toHaveClass(/is-loading/);

  const refreshRequest = requests.find((request) => request.url() === `${origin}/fresh`);
  expect(refreshRequest).toBeTruthy();
  expect(refreshRequest.headers()['accept']).toContain('text/html');
});

test('refreshTable preserves current rows after a redirected login response', async ({ page }) => {
  await loadUi(page);
  await page.evaluate(() => {
    window.fetch = async () => ({
      ok: true,
      redirected: true,
      headers: { get: () => 'text/html; charset=utf-8' },
      text: async () => '<!doctype html><html><body>Silakan masuk</body></html>'
    });
  });

  const message = await page.evaluate(async () => {
    try {
      await window.KjHrisUi.refreshTable('#trips', 'https://ci.test/fresh');
      return '';
    } catch (error) {
      return error.message;
    }
  });

  expect(message).toContain('tabel belum dapat diperbarui');
  await expect(page.locator('#old-row')).toHaveCount(1);
  await expect(page.locator('#trips')).toHaveAttribute('aria-busy', 'false');
  await expect(page.locator('#trips')).not.toHaveClass(/is-loading/);
});

test('refreshFragment replaces the section and announces which fragment refreshed', async ({ page }) => {
  await loadUi(page, {
    '/': { body: '<!doctype html><html><body><section id="summary"><p>Ringkasan terbaru</p></section></body></html>' }
  });

  const eventDetail = await page.evaluate(async () => {
    let detail = null;
    document.addEventListener('hris:fragments-refreshed', (event) => { detail = event.detail; }, { once: true });
    await window.KjHrisUi.refreshFragment('#summary');
    return detail;
  });

  await expect(page.locator('#summary')).toContainText('Ringkasan terbaru');
  expect(eventDetail.selectors).toEqual(['#summary']);
});

test('action columns stay prioritized and empty placeholders become a message', async ({ page }) => {
  await loadUi(page);
  await page.setContent(`<!doctype html>
    <table id="employees">
      <thead><tr><th>Nama</th><th>Aksi</th></tr></thead>
      <tbody><tr><td>Contoh</td><td><button>Edit</button></td></tr></tbody>
    </table>
    <table id="empty">
      <tbody><tr><td colspan="2">  Belum ada   data.  </td></tr></tbody>
    </table>`);

  const result = await page.evaluate(() => ({
    actionTargets: window.KjHrisUi.getActionColumnTargets('#employees'),
    emptyMessage: window.KjHrisUi.prepareDataTable('#empty'),
    emptyRowCount: document.querySelector('#empty tbody').rows.length
  }));

  expect(result.actionTargets).toEqual([1]);
  expect(result.emptyMessage).toBe('Belum ada data.');
  expect(result.emptyRowCount).toBe(0);
});

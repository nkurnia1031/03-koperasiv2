const { expect } = require('@playwright/test');

const fatalTextPatterns = [
  /Array to string conversion/i,
  /Warning:\s/i,
  /Fatal error:/i,
  /Uncaught (?:Exception|Error)/i,
  /\\cache\\.*\.blade/i,
  /Terjadi kesalahan pada layanan HRD/i,
  /SQLSTATE\[/i
];

function monitorRuntimeErrors(page) {
  const errors = [];
  page.on('pageerror', error => errors.push(`pageerror: ${error.message}${error.stack ? `\n${error.stack}` : ''}`));
  page.on('console', message => {
    if (message.type() === 'error') {
      const location = message.location();
      let source = '';
      if (location.url) {
        try {
          const url = new URL(location.url);
          source = ` (${url.host}${url.pathname})`;
        } catch (_) {
          source = '';
        }
      }
      errors.push(`console${source}: ${message.text()}`);
    }
  });
  return errors;
}

async function expectHealthyHtmlPage(page, response, routePattern) {
  expect(response, 'Halaman tidak mengembalikan response navigasi').not.toBeNull();
  expect(response.status(), 'Status HTTP halaman').toBeLessThan(400);
  expect(response.headers()['content-type'] || '', 'Route halaman harus HTML').toContain('text/html');
  await expect(page).toHaveURL(routePattern);

  const bodyText = await page.locator('body').innerText();
  for (const pattern of fatalTextPatterns) {
    expect(bodyText, `Halaman memuat error mentah: ${pattern}`).not.toMatch(pattern);
  }
}

async function expectNoHorizontalOverflow(page) {
  const overflow = await page.evaluate(() => ({
    viewport: document.documentElement.clientWidth,
    document: document.documentElement.scrollWidth,
    body: document.body.scrollWidth
  }));

  expect(
    Math.max(overflow.document, overflow.body),
    `Lebar halaman melampaui viewport: ${JSON.stringify(overflow)}`
  ).toBeLessThanOrEqual(overflow.viewport + 2);
}

async function expectInsideViewport(locator) {
  await expect(locator).toBeVisible();
  const box = await locator.boundingBox();
  const viewport = locator.page().viewportSize();
  expect(box).not.toBeNull();
  expect(viewport).not.toBeNull();
  expect(box.x).toBeGreaterThanOrEqual(0);
  expect(box.y).toBeGreaterThanOrEqual(0);
  expect(box.x + box.width).toBeLessThanOrEqual(viewport.width + 1);
  expect(box.y + box.height).toBeLessThanOrEqual(viewport.height + 1);
}

module.exports = {
  expectHealthyHtmlPage,
  expectInsideViewport,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
};

const { test, expect } = require('@playwright/test');
const {
  expectHealthyHtmlPage,
  expectNoHorizontalOverflow,
  monitorRuntimeErrors
} = require('./helpers/page-health');

test.use({ screenshot: 'off', trace: 'off', video: 'off' });

test.describe('HRD employee compact list', () => {
  test('keeps worker number and name visible and action menu usable at every target width', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    const response = await page.goto('HRD-Karyawan', { waitUntil: 'domcontentloaded' });
    await expectHealthyHtmlPage(page, response, /\/HRD-Karyawan(?:$|[?#])/);

    const table = page.locator('#employeeTable');
    await expect(table).toBeVisible();
    const identity = table.locator('tbody .employee-identity').first();
    const rowCount = await identity.count();
    test.skip(rowCount === 0, 'The local employee list needs at least one approved fixture to assert the visible identity cell.');

    await expect(identity.locator('.employee-worker-number')).not.toBeEmpty();
    await expect(identity.locator('.employee-name')).not.toBeEmpty();

    for (const width of [320, 375, 390, 768, 1024, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));

      const visibleIdentity = await identity.evaluate(cell => {
        const cellRect = cell.getBoundingClientRect();
        const wrapperRect = cell.closest('.employee-table-wrap').getBoundingClientRect();
        const worker = cell.querySelector('.employee-worker-number').getBoundingClientRect();
        const name = cell.querySelector('.employee-name').getBoundingClientRect();
        const workerVisible = worker.width > 0 && worker.height > 0;
        const nameVisible = name.width > 0 && name.height > 0;
        const inViewport = cellRect.left >= 0 && cellRect.right <= document.documentElement.clientWidth;
        const inScroller = cellRect.left >= wrapperRect.left && cellRect.right <= wrapperRect.right;
        return workerVisible && nameVisible && inViewport && inScroller;
      });

      expect(visibleIdentity, `identity should be visible at ${width}px without horizontal scrolling`).toBe(true);
      await expectNoHorizontalOverflow(page);
    }

    await page.setViewportSize({ width: 320, height: 900 });
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    const row = identity.locator('xpath=..');
    const toggle = row.getByRole('button', { name: /^Aksi untuk/ });
    const menuId = await toggle.getAttribute('aria-controls');
    const menu = page.locator(`#${menuId}`);

    await toggle.focus();
    await page.keyboard.press('Enter');
    await expect(menu).toBeVisible();
    const menuFitsViewport = await menu.evaluate(element => {
      const rect = element.getBoundingClientRect();
      return rect.left >= 0 && rect.right <= document.documentElement.clientWidth;
    });
    expect(menuFitsViewport, 'action menu should fit the narrow viewport').toBe(true);
    const idCardAction = menu.getByRole('link', { name: 'Cetak ID card' });
    await expect(idCardAction).toBeVisible();
    for (const selector of ['.edit-employee', '.salary-employee', '.separate-employee', '.activate-pending-account', '.archive-employee', 'form[action="HRD-Karyawan-Login-As"] button']) {
      const availableAction = row.locator(selector);
      if (await availableAction.count()) await expect(availableAction.first()).toBeVisible();
    }
    await page.keyboard.press('ArrowDown');
    await expect(idCardAction).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();
    await expect(toggle).toBeFocused();

    await toggle.click();
    await expect(menu).toBeVisible();
    await toggle.click();
    await expect(menu).toBeHidden();

    expect(runtimeErrors).toEqual([]);
  });

  test('does not disclose the employee table without an authenticated session', async ({ browser, baseURL }) => {
    const guestContext = await browser.newContext({
      viewport: { width: 390, height: 844 },
      storageState: { cookies: [], origins: [] },
      screenshot: 'off',
      trace: 'off',
      video: 'off'
    });

    try {
      const guestPage = await guestContext.newPage();
      await guestPage.goto(new URL('HRD-Karyawan', baseURL).toString(), { waitUntil: 'domcontentloaded' });
      await expect(guestPage.locator('#employeeTable')).toHaveCount(0);
    } finally {
      await guestContext.close();
    }
  });
});

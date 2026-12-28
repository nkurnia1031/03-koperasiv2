const { test, expect } = require('@playwright/test');
const { randomBytes } = require('node:crypto');
const { expectHealthyHtmlPage, expectNoHorizontalOverflow, monitorRuntimeErrors } = require('./helpers/page-health');

function uniqueRoleSuffix() {
  return randomBytes(8).toString('hex');
}

async function archiveCreatedRole(page, roleId, workspace) {
  const csrf = await page.locator('#accessPage').getAttribute('data-csrf');
  const response = await page.request.post(new URL('Access-Role-Archive', page.url()).toString(), {
    form: { _hrd_csrf: csrf, role_id: roleId, workspace },
    maxRedirects: 0
  });
  expect([200, 409]).toContain(response.status());
}

async function openRolePage(page) {
  const response = await page.goto('Access-Role', { waitUntil: 'domcontentloaded' });
  await expectHealthyHtmlPage(page, response, /\/Access-Role(?:$|[?#])/);
  await expect(page.locator('#accessPage')).toHaveAttribute('data-can-manage', '1');
  await expect(page.getByRole('button', { name: /Pilih peran/ }).first()).toBeVisible();
  await expect(page.locator('#accessRefreshButton')).toBeEnabled();
  await expect(page.locator('#accessPermissionGroups input[type="checkbox"]').first()).toBeVisible();
}

async function openCooperativeRolePage(page) {
  const response = await page.goto('Koperasi-Access-Role', { waitUntil: 'domcontentloaded' });
  await expectHealthyHtmlPage(page, response, /\/Koperasi-Access-Role(?:$|[?#])/);
  await expect(page.locator('#accessPage')).toHaveAttribute('data-can-manage', '1');
  await expect(page.locator('#accessPage')).toHaveAttribute('data-workspace-locked', '1');
  await expect(page.locator('#accessPage')).toHaveAttribute('data-workspace', 'cooperative');
}

test.describe('16D Role & Akses', () => {
  test('admin dapat melihat role, mengganti workspace, dan membuka detail', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    await openRolePage(page);
    await expect(page.getByRole('heading', { name: 'Role & Akses' }).first()).toBeVisible();
    await expect(page.getByRole('tab', { name: 'Koperasi' })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.getByRole('tab', { name: 'HRIS' }).click();
    await expect(page.locator('#accessWorkspaceLabel')).toHaveText('HRIS');
    await expectNoHorizontalOverflow(page);

    await page.getByRole('tab', { name: 'Koperasi' }).click();
    await expect(page.locator('#accessWorkspaceLabel')).toHaveText('Koperasi');
    expect(runtimeErrors, 'Tidak boleh ada error JavaScript pada halaman Role & Akses').toEqual([]);
  });

  test('admin dapat membuat lalu mengarsipkan role custom', async ({ page }) => {
    await openRolePage(page);
    const suffix = uniqueRoleSuffix();
    const name = `E2E Role Akses ${suffix}`;
    let roleId = 0;
    let roleArchived = false;
    let roleCrudResponse = null;
    try {
      await page.getByRole('button', { name: 'Peran baru' }).click();
      await page.locator('#accessRoleCode').fill(`e2e_access_${suffix}`);
      await page.locator('#accessRoleName').fill(name);
      const roleCreated = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Access-Role-CRUD');
      }).then(response => {
        roleCrudResponse = response;
        return response;
      });
      await page.getByRole('button', { name: 'Simpan perubahan' }).click();
      const createResponse = await roleCreated;
      expect(createResponse.status()).toBe(200);
      expect(createResponse.headers()['content-type'] || '').toContain('application/json');
      const createdRole = await createResponse.json();
      roleId = Number(createdRole.data?.role_id || createdRole.role_id || 0);
      expect(roleId).toBeGreaterThan(0);
      await expect(page.getByText('Peran dan izin berhasil disimpan.')).toBeVisible();
      const roleButton = page.getByRole('button', { name: `Pilih peran ${name}` });
      await expect(roleButton).toBeVisible();
      await roleButton.click();
      page.once('dialog', dialog => dialog.accept());
      const archived = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Access-Role-Archive');
      });
      await page.getByRole('button', { name: 'Arsipkan' }).click();
      const archiveResponse = await archived;
      expect(archiveResponse.status()).toBe(200);
      await expect(page.getByText('Peran berhasil diarsipkan.')).toBeVisible({ timeout: 10_000 });
      roleArchived = true;
    } finally {
      if (!roleArchived && roleId <= 0 && roleCrudResponse) {
        const createdRole = await roleCrudResponse.json().catch(() => ({}));
        roleId = Number(createdRole.data?.role_id || createdRole.role_id || 0);
      }
      if (!roleArchived && roleId > 0) {
        await archiveCreatedRole(page, roleId, await page.locator('#accessRoleWorkspace').inputValue());
      }
    }
  });

  test('grant permission route root tersimpan dan tetap aktif setelah muat ulang', async ({ page }, testInfo) => {
    await openRolePage(page);

    const suffix = uniqueRoleSuffix();
    const name = `E2E Grant ${testInfo.project.name} ${suffix}`;
    let roleId = 0;
    let roleArchived = false;
    let roleCrudResponse = null;
    try {
      await page.getByRole('button', { name: 'Peran baru' }).click();
      await page.locator('#accessRoleCode').fill(`e2e_grant_${suffix}`);
      await page.locator('#accessRoleName').fill(name);

      const permission = page.locator('#accessPermissionGroups input[type="checkbox"][value="coop.member.view"]');
      await expect(permission).toBeVisible();
      await permission.check();
      const roleCreated = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Access-Role-CRUD');
      }).then(response => {
        roleCrudResponse = response;
        return response;
      });
      await page.locator('#accessSaveButton').click();
      const createResponse = await roleCreated;
      expect(createResponse.status()).toBe(200);
      expect(createResponse.headers()['content-type'] || '').toContain('application/json');
      const createdRole = await createResponse.json();
      roleId = Number(createdRole.data?.role_id || createdRole.role_id || 0);
      expect(roleId).toBeGreaterThan(0);
      await expect(page.getByText('Peran dan izin berhasil disimpan.')).toBeVisible();
      await expect(permission).toBeChecked();

      await page.reload({ waitUntil: 'domcontentloaded' });
      const roleButton = page.getByRole('button', { name: `Pilih peran ${name}` });
      await expect(roleButton).toBeVisible();
      await roleButton.click();
      const persistedPermission = page.locator('#accessPermissionGroups input[type="checkbox"][value="coop.member.view"]');
      await expect(persistedPermission).toBeChecked();

      page.once('dialog', dialog => dialog.accept());
      const archived = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Access-Role-Archive');
      });
      await page.locator('#accessArchiveButton').click();
      const archiveResponse = await archived;
      expect(archiveResponse.status()).toBe(200);
      await expect(page.getByText('Peran berhasil diarsipkan.')).toBeVisible({ timeout: 10_000 });
      roleArchived = true;
    } finally {
      if (!roleArchived && roleId <= 0 && roleCrudResponse) {
        const createdRole = await roleCrudResponse.json().catch(() => ({}));
        roleId = Number(createdRole.data?.role_id || createdRole.role_id || 0);
      }
      if (!roleArchived && roleId > 0) {
        await archiveCreatedRole(page, roleId, await page.locator('#accessRoleWorkspace').inputValue());
      }
    }
  });
});

test.describe('COOP-ACCESS-44 Role & Akses Koperasi', () => {
  test('konteks Koperasi dikunci, izin dijelaskan, role tersimpan, dan tampering ditolak', async ({ page }, testInfo) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    await openCooperativeRolePage(page);

    await expect(page.getByRole('tab', { name: 'HRIS' })).toHaveCount(0);
    await expect(page.locator('#accessRoleWorkspace')).toHaveValue('cooperative');
    await expect(page.getByRole('heading', { name: 'Izin menu dan tindakan' })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    const roleButton = page.getByRole('button', { name: /Pilih peran/ }).first();
    await expect(roleButton).toBeVisible();
    await roleButton.click();

    const memberManage = page.locator('#accessPermissionGroups input[type="checkbox"][value="coop.member.records.manage"]');
    const memberManageRow = memberManage.locator('xpath=ancestor::div[contains(concat(" ", normalize-space(@class), " "), " kj-access-permission ")]');
    await expect(memberManage).toBeVisible();
    await expect(memberManageRow).toContainText('Kelola data anggota: tambah, ubah, hapus');

    const explanation = memberManageRow.getByRole('button', { name: 'Penjelasan untuk izin: Kelola data anggota: tambah, ubah, hapus' });
    await explanation.focus();
    await expect(explanation).toBeFocused();
    await expect(page.locator('.tooltip.kj-access-permission-tooltip .tooltip-inner'))
      .toContainText('membuat anggota baru, mengubah data/status anggota, atau menghapus data anggota');

    const tamperedWorkspace = await page.request.get(new URL('Koperasi-Access-Role-Api?workspace=hrd', page.url()).toString(), { maxRedirects: 0 });
    expect(tamperedWorkspace.status()).toBe(403);
    expect(tamperedWorkspace.headers()['content-type'] || '').toContain('application/json');

    const csrf = await page.locator('#accessPage').getAttribute('data-csrf');
    const tamperedMutation = await page.request.post(new URL('Koperasi-Access-Role-CRUD', page.url()).toString(), {
      form: { _hrd_csrf: csrf, workspace: 'hrd', code: 'e2e_coop44_tampered', name: 'Workspace Tampered' },
      maxRedirects: 0
    });
    expect(tamperedMutation.status()).toBe(403);
    expect(tamperedMutation.headers()['content-type'] || '').toContain('application/json');

    const accountsResponse = await page.request.get(new URL('Koperasi-Access-Role-Api?resource=accounts&workspace=cooperative&page=1&per_page=10', page.url()).toString(), { maxRedirects: 0 });
    expect(accountsResponse.status()).toBe(200);
    expect(accountsResponse.headers()['content-type'] || '').toContain('application/json');
    const accountsPayload = await accountsResponse.json();
    const accountId = accountsPayload.data?.items?.[0]?.id ? String(accountsPayload.data.items[0].id) : null;
    expect(accountId, 'Fixture harus menyediakan akun sintetis melalui pencarian AJAX untuk menguji penolakan role global').not.toBeNull();
    const globalRoleAssignment = await page.request.post(new URL('Koperasi-Access-Account-Roles', page.url()).toString(), {
      form: {
        _hrd_csrf: csrf,
        account_id: accountId,
        role_code: 'super_admin',
        workspace: 'cooperative',
        effective_from: new Date().toISOString().slice(0, 10)
      },
      maxRedirects: 0
    });
    expect(globalRoleAssignment.status()).toBe(403);
    expect(globalRoleAssignment.headers()['content-type'] || '').toContain('application/json');
    const globalRolePayload = await globalRoleAssignment.json();
    const globalRoleMessage = globalRolePayload.message || globalRolePayload.data?.message || globalRolePayload.data?.msg || '';
    expect(globalRoleMessage).toContain('workspace Koperasi');

    const suffix = uniqueRoleSuffix();
    const roleName = `E2E Koperasi ${testInfo.project.name} ${suffix}`;
    const roleCode = `e2e_coop44_${suffix}_${testInfo.project.name}`;
    let createdRoleId = 0;
    let roleArchived = false;
    let roleCrudResponse = null;
    try {
      await page.getByRole('button', { name: 'Peran baru' }).click();
      await page.locator('#accessRoleCode').fill(roleCode);
      await page.locator('#accessRoleName').fill(roleName);
      await memberManage.check();

      const roleCreated = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Koperasi-Access-Role-CRUD');
      }).then(response => {
        roleCrudResponse = response;
        return response;
      });
      const permissionsSaved = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Koperasi-Access-Role-Permissions');
      });
      await page.locator('#accessSaveButton').click();
      const [createResponse, saveResponse] = await Promise.all([roleCreated, permissionsSaved]);
      expect(createResponse.status()).toBe(200);
      expect(createResponse.headers()['content-type'] || '').toContain('application/json');
      const createdRole = await createResponse.json();
      createdRoleId = Number(createdRole.data?.role_id || createdRole.role_id || 0);
      expect(createdRoleId).toBeGreaterThan(0);
      expect(saveResponse.status()).toBe(200);
      expect(saveResponse.headers()['content-type'] || '').toContain('application/json');
      await expect(page.getByText(/berhasil disimpan\./i)).toBeVisible();

      await page.reload({ waitUntil: 'domcontentloaded' });
      const savedRole = page.getByRole('button', { name: `Pilih peran ${roleName}` });
      await expect(savedRole).toBeVisible();
      await savedRole.click();
      await expect(page.locator('#accessPermissionGroups input[type="checkbox"][value="coop.member.records.manage"]')).toBeChecked();

      page.once('dialog', dialog => dialog.accept());
      const archived = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Koperasi-Access-Role-Archive');
      });
      await page.locator('#accessArchiveButton').click();
      const archiveResponse = await archived;
      expect(archiveResponse.status()).toBe(200);
      expect(archiveResponse.headers()['content-type'] || '').toContain('application/json');
      await expect(page.getByText(/berhasil diarsipkan\./i)).toBeVisible();
      roleArchived = true;
    } finally {
      if (!roleArchived) {
        if (createdRoleId <= 0 && roleCrudResponse) {
          const createdRole = await roleCrudResponse.json().catch(() => ({}));
          createdRoleId = Number(createdRole.data?.role_id || createdRole.role_id || 0);
        }
        if (createdRoleId > 0) {
          const cleanup = await page.request.post(new URL('Koperasi-Access-Role-Archive', page.url()).toString(), {
            form: { _hrd_csrf: csrf, role_id: createdRoleId, workspace: 'cooperative' },
            maxRedirects: 0
          });
          expect([200, 409]).toContain(cleanup.status());
        }
      }
    }
    expect(runtimeErrors, 'Konteks Koperasi tidak boleh menghasilkan error JavaScript').toEqual([]);
  });
});

test.describe('ACCESS-ROLE-UX-47 Role & Akses HRIS dan Koperasi', () => {
  test('tab HRIS memakai copy Indonesia, tooltip ikon (i) via keyboard, Select2 AJAX, dan bebas overflow di mobile', async ({ page }) => {
    const runtimeErrors = monitorRuntimeErrors(page);
    await openRolePage(page);

    const hrisPermissionsLoaded = page.waitForResponse(response => {
      const url = new URL(response.url());
      return response.request().method() === 'GET'
        && url.pathname.endsWith('/Access-Permission-Api')
        && url.searchParams.get('workspace') === 'hrd';
    });
    await page.getByRole('tab', { name: 'HRIS' }).click();
    await hrisPermissionsLoaded;
    await expect(page.locator('#accessWorkspaceLabel')).toHaveText('HRIS');
    await expect(page.locator('#accessRefreshButton')).toBeEnabled();
    await expect(page.getByRole('heading', { name: 'Izin menu dan tindakan' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Peran baru' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Riwayat perubahan' })).toBeVisible();
    await expectNoHorizontalOverflow(page);

    const infoButton = page.locator('#accessPermissionGroups .kj-access-permission-info').first();
    await expect(infoButton).toBeVisible();
    await infoButton.focus();
    await expect(infoButton).toBeFocused();
    await expect(page.locator('.tooltip.kj-access-permission-tooltip .tooltip-inner')).toBeVisible();
    await page.keyboard.press('Escape');

    // Open Select2 AJAX account picker and verify empty search state
    const select2Selection = page.locator('.kj-access-account-group .select2-selection--single');
    await expect(select2Selection).toBeVisible();
    const initialAccountsRequest = page.waitForResponse(response => {
      const url = new URL(response.url());
      return response.request().method() === 'GET'
        && url.pathname.endsWith('/Access-Role-Api')
        && url.searchParams.get('resource') === 'accounts'
        && url.searchParams.get('workspace') === 'hrd';
    });
    await select2Selection.click();
    const initialAccountsResponse = await initialAccountsRequest;
    expect(initialAccountsResponse.status()).toBe(200);
    expect(initialAccountsResponse.headers()['content-type'] || '').toContain('application/json');
    const initialAccountsPayload = await initialAccountsResponse.json();
    expect(initialAccountsPayload.status).toBe(true);
    expect(initialAccountsPayload.data?.per_page).toBe(10);

    const searchInput = page.locator('.select2-container--open .select2-search__field');
    await expect(searchInput).toBeVisible();
    const emptySearchRequest = page.waitForResponse(response => {
      const url = new URL(response.url());
      return response.request().method() === 'GET'
        && url.pathname.endsWith('/Access-Role-Api')
        && url.searchParams.get('resource') === 'accounts'
        && url.searchParams.get('q') === 'ZZZ_TIDAK_ADA_99999';
    });
    await searchInput.fill('ZZZ_TIDAK_ADA_99999');
    await emptySearchRequest;
    await expect(page.locator('.select2-results__message')).toContainText('Akun tidak ditemukan.');
    await page.keyboard.press('Escape');

    // If fixture has an eligible HRIS account, verify select -> assign -> reload persistence -> revoke cleanup
    const firstEligible = initialAccountsPayload.data?.items?.[0];
    if (firstEligible && firstEligible.id) {
      const targetQuery = firstEligible.nomorPekerja || firstEligible.nama;
      await select2Selection.click();
      const matchRequest = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'GET'
          && url.pathname.endsWith('/Access-Role-Api')
          && url.searchParams.get('resource') === 'accounts'
          && url.searchParams.get('q') === targetQuery;
      });
      await page.locator('.select2-container--open .select2-search__field').fill(targetQuery);
      await matchRequest;
      const option = page.locator('.select2-results__option').filter({ hasText: firstEligible.label }).first();
      await expect(option).toBeVisible();
      await option.click();

      const assignResponsePromise = page.waitForResponse(response => {
        const url = new URL(response.url());
        return response.request().method() === 'POST' && url.pathname.endsWith('/Access-Account-Roles');
      });
      await page.locator('#accessAssignButton').click();
      const assignResponse = await assignResponsePromise;
      expect([200, 409]).toContain(assignResponse.status());

      if (assignResponse.status() === 200) {
        await expect(page.getByText('Peran berhasil diberikan kepada akun.')).toBeVisible();
        await page.reload({ waitUntil: 'domcontentloaded' });
        const reloadHrisPermissions = page.waitForResponse(response => {
          const url = new URL(response.url());
          return response.request().method() === 'GET'
            && url.pathname.endsWith('/Access-Permission-Api')
            && url.searchParams.get('workspace') === 'hrd';
        });
        await page.getByRole('tab', { name: 'HRIS' }).click();
        await reloadHrisPermissions;
        await expect(page.locator('#accessRefreshButton')).toBeEnabled();
        await expect(page.locator('#accessAssignmentRows')).toContainText(firstEligible.nama);

        // Cleanup assignment to keep fixture clean
        const assignedRow = page.locator('#accessAssignmentRows tr', { hasText: firstEligible.nama }).first();
        const revokeButton = assignedRow.getByRole('button', { name: /Cabut|Batalkan/ });
        if (await revokeButton.count()) {
          page.once('dialog', dialog => dialog.accept());
          const revokeResponsePromise = page.waitForResponse(response => {
            const url = new URL(response.url());
            return response.request().method() === 'DELETE' && url.pathname.endsWith('/Access-Account-Roles');
          });
          await revokeButton.click();
          const revokeResponse = await revokeResponsePromise;
          expect(revokeResponse.status()).toBe(200);
        }
      }
    }

    // Mobile viewport check without horizontal overflow
    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoHorizontalOverflow(page);
    expect(runtimeErrors, 'Tab HRIS Role & Akses tidak boleh menghasilkan error JavaScript').toEqual([]);
  });
});

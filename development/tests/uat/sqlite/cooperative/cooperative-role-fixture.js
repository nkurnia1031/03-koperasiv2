const { execFileSync } = require('node:child_process');
const path = require('node:path');

const root = path.resolve(__dirname, '../../../../..');
const catalogScript = path.join(__dirname, 'cooperative-role-catalog.php');
const profileStateScript = path.join(__dirname, 'read-cooperative-role-profile.php');
const provisionScript = path.join(__dirname, 'provision-cooperative-role-fixture.php');
const { memberFixtureState, provisionMemberFixture } = require('../members/member-fixture');

function provisionCooperativeRoleFixture() {
  const memberFixture = provisionMemberFixture();
  const output = execFileSync('php', [provisionScript], {
    cwd: root,
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const result = JSON.parse(output.trim());
  if (result.status !== 'ready' || result.synthetic_only !== true || result.adjusted_assignments < 1) {
    throw new Error('The isolated cooperative role fixture did not stabilize synthetic actors.');
  }
  return memberFixture;
}

function cooperativeRoleCatalog() {
  const output = execFileSync('php', [catalogScript], {
    cwd: root,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const catalog = JSON.parse(output.trim());
  if (!Array.isArray(catalog.roles)
    || catalog.roles.some(code => typeof code !== 'string')
    || catalog.super_admin_seeded !== true
    || typeof catalog.routes !== 'object'
    || catalog.blocked_protected_get_route?.method !== 'GET'
  ) {
    throw new Error('The live synthetic cooperative role catalog is incomplete.');
  }
  return catalog;
}

function cooperativeRoleProfileState(roleCode) {
  if (typeof roleCode !== 'string' || !/^cooperative_[a-z0-9_]{1,56}$/.test(roleCode) || roleCode === 'cooperative_member') {
    throw new Error('Role profile state reads require a synthetic non-member cooperative role code.');
  }
  const output = execFileSync('php', [profileStateScript, roleCode], {
    cwd: root,
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const result = JSON.parse(output.trim());
  if (result.role_code !== roleCode || result.synthetic_only !== true || !Number.isInteger(result.actor_id)) {
    throw new Error('Role profile state response did not match the synthetic role scope.');
  }
  return result;
}

module.exports = {
  cooperativeRoleCatalog,
  cooperativeRoleProfileState,
  memberFixtureState,
  provisionCooperativeRoleFixture
};

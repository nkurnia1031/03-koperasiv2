const { execFileSync } = require('node:child_process');
const path = require('node:path');

const root = path.resolve(__dirname, '../../../../..');
const catalogScript = path.join(__dirname, 'hrd-role-catalog.php');
const provisionScript = path.join(__dirname, 'provision-hrd-role-fixture.php');
const ownershipScript = path.join(__dirname, 'prepare-hrd-ownership-fixture.php');
const sessionStateScript = path.join(__dirname, 'read-hrd-session-state.php');

function runFixtureScript(scriptPath) {
  const output = execFileSync('php', [scriptPath], {
    cwd: root,
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const fixture = JSON.parse(output.trim());
  return fixture;
}

function provisionHrdRoleFixture() {
  const fixture = runFixtureScript(provisionScript);
  if (fixture.status !== 'ready'
    || fixture.synthetic_only !== true
    || !Number.isInteger(fixture.active_hrd_roles)
    || fixture.active_hrd_roles < 1
  ) {
    throw new Error('The HRD role fixture did not activate synthetic actors in disposable SQLite.');
  }
  return fixture;
}

function prepareHrdOwnershipFixture() {
  const fixture = runFixtureScript(ownershipScript);
  if (fixture.status !== 'ready'
    || fixture.synthetic_only !== true
    || !Number.isInteger(fixture.foreign_document_id)
    || fixture.foreign_document_id < 1
  ) {
    throw new Error('The HRD ownership fixture could not be isolated to synthetic SQLite.');
  }
  return fixture;
}

function hrdRoleCatalog() {
  const output = execFileSync('php', [catalogScript], {
    cwd: root,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const catalog = JSON.parse(output.trim());
  if (!Array.isArray(catalog.roles)
    || catalog.roles.some(code => typeof code !== 'string')
    || catalog.roles.length === 0
    || catalog.super_admin_seeded !== true
    || typeof catalog.permissions !== 'object'
    || typeof catalog.routes !== 'object'
    || catalog.blocked_protected_get_route?.method !== 'GET'
  ) {
    throw new Error('The live synthetic HRD role catalog is incomplete.');
  }
  return catalog;
}

function readHrdSessionState(sessionId) {
  if (typeof sessionId !== 'string' || !/^[A-Za-z0-9,-]{22,256}$/.test(sessionId)) {
    throw new Error('HRD synthetic session reads require a valid local PHP session id.');
  }
  const output = execFileSync('php', [sessionStateScript, sessionId], {
    cwd: root,
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const state = JSON.parse(output.trim());
  if (state.synthetic_only !== true
    || !Number.isInteger(state.actor_id)
    || !Array.isArray(state.role_codes)
    || typeof state.csrf_token !== 'string'
    || !/^[a-f0-9]{64}$/.test(state.csrf_token)
  ) {
    throw new Error('The HRD session state response was not restricted to the synthetic SQLite run.');
  }
  return state;
}

module.exports = { hrdRoleCatalog, prepareHrdOwnershipFixture, provisionHrdRoleFixture, readHrdSessionState };

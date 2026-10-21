const { execFileSync } = require('node:child_process');
const path = require('node:path');

const root = path.resolve(__dirname, '../../../../..');
const fixtureScript = path.join(__dirname, 'provision-member-fixture.php');

function provisionMemberFixture() {
  const output = execFileSync('php', [fixtureScript], {
    cwd: root,
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const result = JSON.parse(output.trim());
  if (result.status !== 'ready' || result.synthetic_only !== true || result.role_code !== 'cooperative_member') {
    throw new Error('The isolated member fixture did not report its expected synthetic scope.');
  }
  return result;
}

function memberRoleCodes() {
  const script = path.join(__dirname, 'member-role-catalog.php');
  const output = execFileSync('php', [script], {
    cwd: root,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const codes = JSON.parse(output.trim());
  if (!Array.isArray(codes) || codes.some(code => typeof code !== 'string')) {
    throw new Error('Runtime member role catalog returned an invalid list.');
  }
  return codes;
}

function memberFixtureState(scenario) {
  if (!['other-profile', 'other-signature', 'other-suggestion', 'umrah-ownership'].includes(scenario)) {
    throw new Error('Member fixture state reads require a named synthetic-only scenario.');
  }
  const script = path.join(__dirname, 'read-member-fixture-state.php');
  const output = execFileSync('php', [script, scenario], {
    cwd: root,
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const result = JSON.parse(output.trim());
  if (result.scenario !== scenario || result.synthetic_only !== true) {
    throw new Error('Member fixture state response did not match the synthetic test scope.');
  }
  if (scenario === 'umrah-ownership') {
    return result.value;
  }
  return {
    namaIbuKandung: scenario === 'other-profile' ? result.value : undefined,
    signatureIsSet: scenario === 'other-signature' ? result.value === 1 : undefined,
    saran: scenario === 'other-suggestion' ? result.value : undefined
  };
}

module.exports = { memberFixtureState, memberRoleCodes, provisionMemberFixture };

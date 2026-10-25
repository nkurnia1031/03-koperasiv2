const { execFileSync } = require('node:child_process');
const path = require('node:path');

const root = path.resolve(__dirname, '../../../../..');
const provisionScript = path.join(__dirname, 'provision-surat-kuasa-fixture.php');

function provisionSuratKuasaFixture() {
  const output = execFileSync('php', [provisionScript], {
    cwd: root,
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe']
  });
  const result = JSON.parse(output.trim());
  if (result.status !== 'ready'
    || result.synthetic_only !== true
    || result.approved_count !== 4
    || result.cohort_count !== 5
    || !Number.isInteger(result.campaign_id)
  ) {
    throw new Error('Isolated Surat Kuasa SQLite fixture did not meet the expected synthetic scope.');
  }
  return result;
}

module.exports = { provisionSuratKuasaFixture };

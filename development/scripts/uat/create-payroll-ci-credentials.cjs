'use strict';

const crypto = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');

function requiredEnvironment(name) {
  const value = process.env[name];
  if (!value) throw new Error(`Missing required GitHub Actions environment value: ${name}`);
  return value;
}

function isWithinOrEqual(child, parent) {
  const relative = path.relative(parent, child);
  return relative === '' || (relative !== '..' && !relative.startsWith(`..${path.sep}`) && !path.isAbsolute(relative));
}

const runnerTemp = fs.realpathSync(requiredEnvironment('RUNNER_TEMP'));
const repositoryRoot = fs.realpathSync(path.resolve(__dirname, '../../..'));
const environmentFile = path.resolve(requiredEnvironment('GITHUB_ENV'));
const environmentDirectory = fs.realpathSync(path.dirname(environmentFile));
const resolvedEnvironmentFile = fs.realpathSync(environmentFile);
const runId = requiredEnvironment('GITHUB_RUN_ID');
const runAttempt = requiredEnvironment('GITHUB_RUN_ATTEMPT');

if (!isWithinOrEqual(environmentDirectory, runnerTemp)
  || isWithinOrEqual(environmentDirectory, repositoryRoot)
  || !isWithinOrEqual(resolvedEnvironmentFile, runnerTemp)
  || isWithinOrEqual(resolvedEnvironmentFile, repositoryRoot)
  || fs.lstatSync(environmentFile).isSymbolicLink()) {
  throw new Error('GitHub Actions environment file must be outside the repository and inside runner temp.');
}
if (!/^\d{1,16}$/.test(runId) || !/^\d{1,3}$/.test(runAttempt)) {
  throw new Error('GitHub Actions run identifiers are not valid for a disposable schema name.');
}

const target = `kjppt_28b_uat_ci_${runId}_${runAttempt}`;
const passwords = {
  PAYROLL_UAT_ADMIN_PASSWORD: crypto.randomBytes(36).toString('base64url'),
  PAYROLL_UAT_BENDAHARA_PASSWORD: crypto.randomBytes(36).toString('base64url'),
  PAYROLL_UAT_EMPLOYEE_PASSWORD: crypto.randomBytes(36).toString('base64url')
};
if (process.env.PAYROLL_UAT_LIGHT_SMOKE === '1' || process.env.HRIS_E2E_75 === '1') {
  passwords.PAYROLL_UAT_PIMPINAN_PASSWORD = crypto.randomBytes(36).toString('base64url');
}
if (process.env.HRIS_E2E_75 === '1') {
  passwords.PAYROLL_UAT_AUDITOR_PASSWORD = crypto.randomBytes(36).toString('base64url');
}

const values = {
  PAYROLL_UAT_CI: '1',
  PAYROLL_UAT_TARGET_SCHEMA: target,
  PAYROLL_UAT_PROVISION_CONFIRM: target,
  PAYROLL_UAT_ADMIN_LOGIN: 'UAT-ADMIN',
  PAYROLL_UAT_BENDAHARA_LOGIN: 'UAT-BENDAHARA',
  ...passwords
};
if (process.env.PAYROLL_UAT_LIGHT_SMOKE === '1' || process.env.HRIS_E2E_75 === '1') {
  values.PAYROLL_UAT_PIMPINAN_LOGIN = 'UAT-PIMPINAN';
}
if (process.env.HRIS_E2E_75 === '1') {
  values.PAYROLL_UAT_AUDITOR_LOGIN = 'UAT-AUDITOR';
}

for (const [name, value] of Object.entries(passwords)) {
  if (/[:\r\n\0]/.test(value)) throw new Error('A generated credential contains an invalid delimiter.');
  process.stdout.write(`::add-mask::${value}\n`);
}

for (const value of [target, values.PAYROLL_UAT_ADMIN_LOGIN, values.PAYROLL_UAT_BENDAHARA_LOGIN, values.PAYROLL_UAT_PIMPINAN_LOGIN, values.PAYROLL_UAT_AUDITOR_LOGIN, 'UAT-EMP-EMPLOYEE'].filter(Boolean)) {
  process.stdout.write(`::add-mask::${value}\n`);
}

const entries = Object.entries(values).map(([name, value]) => {
  if (!/^[A-Z0-9_]+$/.test(name) || /[\r\n\0]/.test(value)) {
    throw new Error('Generated payroll UAT environment contains an invalid value.');
  }
  return `${name}=${value}\n`;
}).join('');
fs.appendFileSync(environmentFile, entries, { encoding: 'utf8', mode: 0o600 });
process.stdout.write('Ephemeral payroll UAT credentials generated for this GitHub Actions attempt.\n');

'use strict';

const fs = require('node:fs');
const path = require('node:path');

function maskPayrollUatValue(value) {
  if (process.env.GITHUB_ACTIONS !== 'true') return;
  if (value === null || value === undefined) return;

  const stringValue = String(value);
  if (stringValue.trim() === '') return;

  const candidates = new Set([stringValue]);
  const numeric = Number(value);
  const isNumericInput = typeof value === 'number'
    || (typeof value === 'string' && Number.isFinite(numeric));
  if (isNumericInput && Number.isFinite(numeric)) {
    candidates.add(numeric.toString());
    candidates.add(numeric.toFixed(2));
    candidates.add(new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(numeric));
    candidates.add(new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(numeric));
  }

  for (const maskedValue of candidates) {
    if (maskedValue !== '') process.stdout.write(`::add-mask::${maskedValue}\n`);
  }
}

function maskPayrollUatAmounts(value, field = '') {
  if (Array.isArray(value)) {
    value.forEach((item) => maskPayrollUatAmounts(item, field));
    return;
  }
  if (value && typeof value === 'object') {
    Object.entries(value).forEach(([name, item]) => maskPayrollUatAmounts(item, name));
    return;
  }

  const isAmountField = /(?:amount|gross|net|deduction|earning|salary|wage|thp|tax|ter|bpjs|allowance|compensation|nominal|rate|contribution|payment|payroll)/i.test(field);
  const isNumeric = typeof value === 'number' || (typeof value === 'string' && /^-?\d+(?:\.\d+)?$/.test(value.trim()));
  if (isAmountField && isNumeric) maskPayrollUatValue(value);
}

async function readPayrollUatJson(response) {
  const payload = await response.json();
  maskPayrollUatAmounts(payload);
  return payload;
}

function loadPayrollUatFixture() {
  const fixturePath = process.env.PAYROLL_UAT_FIXTURE_FILE;
  if (!fixturePath) return {};

  try {
    if (fs.lstatSync(fixturePath).isSymbolicLink()) throw new Error('invalid fixture path');
    const resolvedPath = fs.realpathSync(fixturePath);
    const runnerTemp = fs.realpathSync(process.env.RUNNER_TEMP || '');
    if (path.basename(resolvedPath) !== 'payroll-uat-fixture.json' || path.dirname(resolvedPath) !== runnerTemp) {
      throw new Error('invalid fixture path');
    }

    const fixture = JSON.parse(fs.readFileSync(resolvedPath, 'utf8'));
    if (!fixture || typeof fixture !== 'object' || Array.isArray(fixture)) throw new Error('invalid fixture data');
    if (process.env.GITHUB_ACTIONS === 'true') {
      Object.values(fixture).forEach(maskPayrollUatValue);
    }

    return fixture;
  } catch (_) {
    if (process.env.GITHUB_ACTIONS === 'true') throw new Error('Payroll UAT fixture file is unavailable or outside runner temp.');
    return {};
  }
}

module.exports = { loadPayrollUatFixture, maskPayrollUatAmounts, maskPayrollUatValue, readPayrollUatJson };

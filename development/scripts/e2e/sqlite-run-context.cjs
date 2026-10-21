const crypto = require('node:crypto');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const SYNTHETIC_ENVIRONMENT = Object.freeze({
  APP_ENV: 'testing',
  DB_DRIVER: 'sqlite',
  DB_NAME: 'kjppt_sqlite_e2e',
  DB_USER: 'synthetic',
  DB_PASS: 'synthetic-only',
  JWT_KEY: 'sqlite-e2e-only',
  KJPPT_SQLITE_E2E: '1'
});

function isWithin(candidate, parent) {
  const relative = path.relative(parent, candidate);
  return relative === '' || (relative !== '..' && !relative.startsWith(`..${path.sep}`) && !path.isAbsolute(relative));
}

function assertWithin(candidate, parent, description) {
  const resolvedCandidate = path.resolve(candidate);
  const resolvedParent = path.resolve(parent);
  if (!isWithin(resolvedCandidate, resolvedParent) || resolvedCandidate === resolvedParent) {
    throw new Error(`${description} must be inside its dedicated parent directory.`);
  }
  return resolvedCandidate;
}

function safeExistingDirectory(candidate, parent, description) {
  const resolved = assertWithin(candidate, parent, description);
  const stat = fs.lstatSync(resolved);
  if (!stat.isDirectory() || stat.isSymbolicLink()) {
    throw new Error(`${description} must be a real directory.`);
  }
  const real = fs.realpathSync(resolved);
  const realParent = fs.realpathSync(parent);
  if (!isWithin(real, realParent) || real === realParent) {
    throw new Error(`${description} resolves outside its dedicated parent directory.`);
  }
  return real;
}

function safeRunId(value) {
  const base = String(value || 'local').toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 27);
  return `${base || 'local'}-${crypto.randomBytes(16).toString('hex')}`;
}

function createRunContext({ repositoryRoot, temporaryRoot = os.tmpdir(), runLabel = 'local' } = {}) {
  if (!repositoryRoot) {
    throw new Error('A repository root is required to create a SQLite Playwright run.');
  }

  const realTemporaryRoot = fs.realpathSync(temporaryRoot);
  const systemTemporaryRoot = fs.realpathSync(os.tmpdir());
  if (!isWithin(realTemporaryRoot, systemTemporaryRoot)) {
    throw new Error('SQLite Playwright runtime must be created under the system temporary directory.');
  }

  const realRepositoryRoot = fs.realpathSync(repositoryRoot);
  const runId = safeRunId(runLabel);
  const runDirectory = fs.mkdtempSync(path.join(realTemporaryRoot, 'kjppt-sqlite-e2e-'));
  const outputRoot = path.join(realRepositoryRoot, 'development', 'test-results', 'sqlite-e2e');
  let realOutputRoot = null;
  let outputDirectory = null;
  let outputDirectoryCreated = false;

  try {
    fs.mkdirSync(path.join(runDirectory, 'sessions'), { mode: 0o700 });
    fs.mkdirSync(path.join(runDirectory, 'blade-cache'), { mode: 0o700 });
    fs.mkdirSync(outputRoot, { recursive: true });
    realOutputRoot = safeExistingDirectory(outputRoot, realRepositoryRoot, 'Playwright output root');
    outputDirectory = path.join(realOutputRoot, runId);
    fs.mkdirSync(outputDirectory, { mode: 0o700 });
    outputDirectoryCreated = true;
  } catch (error) {
    removeSafeDirectory(runDirectory, realTemporaryRoot, 'SQLite Playwright run directory');
    if (outputDirectoryCreated && outputDirectory && realOutputRoot) {
      removeSafeDirectory(outputDirectory, realOutputRoot, 'Playwright output directory');
    }
    throw error;
  }

  return {
    runId,
    repositoryRoot: realRepositoryRoot,
    temporaryRoot: realTemporaryRoot,
    runDirectory: fs.realpathSync(runDirectory),
    databasePath: path.join(runDirectory, 'authorization.sqlite'),
    sessionDirectory: fs.realpathSync(path.join(runDirectory, 'sessions')),
    cacheDirectory: fs.realpathSync(path.join(runDirectory, 'blade-cache')),
    outputRoot: realOutputRoot,
    outputDirectory: fs.realpathSync(outputDirectory)
  };
}

function buildRuntimeEnvironment(context, port, baseEnvironment = process.env) {
  if (!Number.isInteger(Number(port)) || Number(port) < 1 || Number(port) > 65535) {
    throw new Error('SQLite Playwright server port is invalid.');
  }

  const safeInheritedKeys = [
    'PATH', 'PATHEXT', 'SYSTEMROOT', 'WINDIR', 'COMSPEC', 'TEMP', 'TMP',
    'HOME', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA', 'CI', 'GITHUB_ACTIONS',
    'PLAYWRIGHT_BROWSERS_PATH'
  ];
  const environment = {};
  for (const key of safeInheritedKeys) {
    if (typeof baseEnvironment[key] === 'string') {
      environment[key] = baseEnvironment[key];
    }
  }

  const baseURL = `http://127.0.0.1:${Number(port)}`;
  return {
    ...environment,
    ...SYNTHETIC_ENVIRONMENT,
    DB_SQLITE_PATH: context.databasePath,
    baseURL,
    KJPPT_SQLITE_E2E_RUN_ID: context.runId,
    KJPPT_SQLITE_E2E_RUN_DIR: context.runDirectory,
    KJPPT_SQLITE_E2E_SESSION_DIR: context.sessionDirectory,
    KJPPT_SQLITE_E2E_CACHE_DIR: context.cacheDirectory,
    KJPPT_SQLITE_E2E_OUTPUT_DIR: context.outputDirectory,
    KJPPT_SQLITE_E2E_PORT: String(Number(port)),
    KJPPT_SQLITE_E2E_BASE_URL: baseURL
  };
}

function resolvePlaywrightTestFilters(filters, developmentRoot) {
  if (!Array.isArray(filters) || !developmentRoot) {
    throw new Error('SQLite Playwright filters must be provided as scoped test paths.');
  }
  if (filters.length === 0) {
    return [];
  }

  const realDevelopmentRoot = fs.realpathSync(developmentRoot);
  const sqliteUatRoot = path.join(realDevelopmentRoot, 'tests', 'uat', 'sqlite');
  const runtimeSmokePath = path.join(realDevelopmentRoot, 'tests', 'e2e', 'sqlite-runtime.spec.js');
  const realRuntimeSmokePath = fs.realpathSync(runtimeSmokePath);

  return filters.map((filter) => {
    if (typeof filter !== 'string' || filter.trim() === '' || filter.startsWith('-')) {
      throw new Error('Only SQLite UAT spec paths can be passed to the dedicated Playwright runner.');
    }
    const candidate = path.resolve(realDevelopmentRoot, filter);
    const isRuntimeSmoke = candidate === runtimeSmokePath;
    if (!isRuntimeSmoke && !isWithin(candidate, sqliteUatRoot)) {
      throw new Error('Playwright filters are limited to the shared smoke test and tests/uat/sqlite/.');
    }

    const stat = fs.lstatSync(candidate);
    if (stat.isSymbolicLink() || (!stat.isDirectory() && !stat.isFile())) {
      throw new Error('SQLite Playwright filters must point to a real test file or directory.');
    }
    const realCandidate = fs.realpathSync(candidate);
    if (isRuntimeSmoke) {
      if (realCandidate !== realRuntimeSmokePath || !stat.isFile()) {
        throw new Error('The shared SQLite runtime smoke test path is invalid.');
      }
    } else {
      const sqliteUatRootStat = fs.lstatSync(sqliteUatRoot);
      if (!sqliteUatRootStat.isDirectory() || sqliteUatRootStat.isSymbolicLink()) {
        throw new Error('SQLite UAT test root must be a real in-repository directory.');
      }
      const realSqliteUatRoot = fs.realpathSync(sqliteUatRoot);
      if (path.relative(realDevelopmentRoot, realSqliteUatRoot)
        !== path.relative(realDevelopmentRoot, sqliteUatRoot)
      ) {
        throw new Error('SQLite UAT test root cannot resolve through a symbolic link.');
      }
      if (!isWithin(realCandidate, realSqliteUatRoot)) {
        throw new Error('SQLite Playwright filters cannot escape the SQLite UAT test directory.');
      }
    }

    return path.relative(realDevelopmentRoot, realCandidate).split(path.sep).join('/');
  });
}

function validateRuntimeEnvironment(environment, { repositoryRoot } = {}) {
  if (!environment || environment.APP_ENV !== SYNTHETIC_ENVIRONMENT.APP_ENV) {
    throw new Error('SQLite Playwright requires APP_ENV=testing.');
  }
  if (environment.DB_DRIVER !== SYNTHETIC_ENVIRONMENT.DB_DRIVER) {
    throw new Error('SQLite Playwright requires DB_DRIVER=sqlite; MySQL fallback is disabled.');
  }
  if (environment.KJPPT_SQLITE_E2E !== SYNTHETIC_ENVIRONMENT.KJPPT_SQLITE_E2E) {
    throw new Error('SQLite Playwright must be started by its isolated run harness.');
  }
  for (const [key, expected] of Object.entries(SYNTHETIC_ENVIRONMENT)) {
    if (environment[key] !== expected) {
      throw new Error(`SQLite Playwright requires the synthetic ${key} value.`);
    }
  }
  if (!repositoryRoot) {
    throw new Error('Repository root is required to validate SQLite Playwright settings.');
  }

  const systemTemporaryRoot = fs.realpathSync(os.tmpdir());
  const runDirectory = safeExistingDirectory(
    environment.KJPPT_SQLITE_E2E_RUN_DIR,
    systemTemporaryRoot,
    'SQLite Playwright run directory'
  );
  if (typeof environment.DB_SQLITE_PATH !== 'string' || !path.isAbsolute(environment.DB_SQLITE_PATH)) {
    throw new Error('SQLite Playwright requires a run-specific SQLite database file.');
  }
  const databasePath = path.resolve(environment.DB_SQLITE_PATH);
  if (!isWithin(databasePath, runDirectory) || path.dirname(databasePath) !== runDirectory) {
    throw new Error('SQLite Playwright database must be inside its run-specific directory.');
  }
  const databaseStat = fs.lstatSync(databasePath);
  if (!databaseStat.isFile() || databaseStat.isSymbolicLink()) {
    throw new Error('SQLite Playwright requires a real run-specific SQLite database file.');
  }
  const realDatabasePath = fs.realpathSync(databasePath);
  if (!isWithin(realDatabasePath, runDirectory) || path.dirname(realDatabasePath) !== runDirectory) {
    throw new Error('SQLite Playwright database must be inside its run-specific directory.');
  }

  for (const [key, description] of [
    ['KJPPT_SQLITE_E2E_SESSION_DIR', 'SQLite Playwright session directory'],
    ['KJPPT_SQLITE_E2E_CACHE_DIR', 'SQLite Playwright Blade cache directory']
  ]) {
    safeExistingDirectory(environment[key], runDirectory, description);
  }

  const realRepositoryRoot = fs.realpathSync(repositoryRoot);
  const outputRoot = safeExistingDirectory(
    path.join(realRepositoryRoot, 'development', 'test-results', 'sqlite-e2e'),
    realRepositoryRoot,
    'Playwright output root'
  );
  const outputDirectory = safeExistingDirectory(
    environment.KJPPT_SQLITE_E2E_OUTPUT_DIR,
    outputRoot,
    'Playwright run output directory'
  );
  const runId = String(environment.KJPPT_SQLITE_E2E_RUN_ID || '');
  if (!/^[a-z0-9-]{1,60}$/.test(runId) || path.basename(outputDirectory) !== runId) {
    throw new Error('SQLite Playwright run identifier does not match its output directory.');
  }

  const port = Number(environment.KJPPT_SQLITE_E2E_PORT);
  if (!Number.isInteger(port) || port < 1 || port > 65535) {
    throw new Error('SQLite Playwright server port is invalid.');
  }
  const baseURL = new URL(String(environment.KJPPT_SQLITE_E2E_BASE_URL || ''));
  if (baseURL.protocol !== 'http:' || baseURL.hostname !== '127.0.0.1'
    || Number(baseURL.port) !== port || baseURL.pathname !== '/' || baseURL.search || baseURL.hash
  ) {
    throw new Error('SQLite Playwright server must bind only to its configured loopback port.');
  }

  for (const key of Object.keys(environment)) {
    if (/^MYSQL_/i.test(key)) {
      throw new Error('SQLite Playwright environment cannot include MySQL credentials.');
    }
  }

  return { runId, runDirectory, databasePath: realDatabasePath, outputDirectory, port, baseURL: baseURL.origin };
}

function removeSafeDirectory(candidate, parent, description) {
  const resolved = assertWithin(candidate, parent, description);
  if (!fs.existsSync(resolved)) {
    return;
  }
  const stat = fs.lstatSync(resolved);
  if (!stat.isDirectory() || stat.isSymbolicLink()) {
    throw new Error(`${description} cleanup target must be a real directory.`);
  }
  const real = fs.realpathSync(resolved);
  const realParent = fs.realpathSync(parent);
  if (!isWithin(real, realParent) || real === realParent) {
    throw new Error(`${description} cleanup target resolved outside its dedicated parent.`);
  }
  fs.rmSync(real, { recursive: true, force: true });
}

function cleanupRunContext(context, { preserveOutput = false } = {}) {
  if (!context || !context.temporaryRoot || !context.runDirectory || !context.outputRoot || !context.outputDirectory) {
    throw new Error('Cannot clean an incomplete SQLite Playwright run context.');
  }
  removeSafeDirectory(context.runDirectory, context.temporaryRoot, 'SQLite Playwright run directory');
  if (!preserveOutput) {
    removeSafeDirectory(context.outputDirectory, context.outputRoot, 'Playwright run output directory');
  }
}

module.exports = {
  buildRuntimeEnvironment,
  cleanupRunContext,
  createRunContext,
  resolvePlaywrightTestFilters,
  validateRuntimeEnvironment
};

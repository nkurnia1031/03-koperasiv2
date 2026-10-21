const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const test = require('node:test');

const {
  buildRuntimeEnvironment,
  cleanupRunContext,
  createRunContext,
  resolvePlaywrightTestFilters,
  validateRuntimeEnvironment
} = require('../../scripts/e2e/sqlite-run-context.cjs');

function temporaryRepository(t) {
  const root = fs.mkdtempSync(path.join(fs.realpathSync(os.tmpdir()), 'kjppt-run-context-test-'));
  t.after(() => fs.rmSync(root, { recursive: true, force: true }));
  return root;
}

test('each run receives private SQLite, session, cache, and Playwright output paths', (t) => {
  const repositoryRoot = temporaryRepository(t);
  const first = createRunContext({ repositoryRoot });
  const second = createRunContext({ repositoryRoot });
  t.after(() => cleanupRunContext(first));
  t.after(() => cleanupRunContext(second));

  assert.notEqual(first.runId, second.runId);
  assert.notEqual(first.runDirectory, second.runDirectory);
  assert.notEqual(first.databasePath, second.databasePath);
  assert.notEqual(first.sessionDirectory, second.sessionDirectory);
  assert.notEqual(first.cacheDirectory, second.cacheDirectory);
  assert.notEqual(first.outputDirectory, second.outputDirectory);
  assert.equal(fs.existsSync(first.sessionDirectory), true);
  assert.equal(fs.existsSync(first.cacheDirectory), true);
  assert.equal(fs.existsSync(first.outputDirectory), true);
  assert.equal(fs.existsSync(first.databasePath), false);
});

test('the runtime environment is explicit SQLite test mode and does not inherit database credentials', (t) => {
  const repositoryRoot = temporaryRepository(t);
  const context = createRunContext({ repositoryRoot });
  t.after(() => cleanupRunContext(context));

  fs.writeFileSync(context.databasePath, 'synthetic database placeholder');
  const environment = buildRuntimeEnvironment(context, 43127, {
    PATH: process.env.PATH,
    DB_NAME: 'production_database',
    DB_USER: 'production_user',
    DB_PASS: 'must-not-pass-through',
    MYSQL_PASSWORD: 'must-not-pass-through'
  });

  assert.equal(environment.APP_ENV, 'testing');
  assert.equal(environment.DB_DRIVER, 'sqlite');
  assert.equal(environment.DB_SQLITE_PATH, context.databasePath);
  assert.equal(environment.DB_NAME, 'kjppt_sqlite_e2e');
  assert.equal(environment.DB_USER, 'synthetic');
  assert.equal(environment.DB_PASS, 'synthetic-only');
  assert.equal('MYSQL_PASSWORD' in environment, false);
  assert.equal(validateRuntimeEnvironment(environment, { repositoryRoot }).runId, context.runId);
});

test('invalid or missing runtime settings fail closed instead of selecting MySQL', (t) => {
  const repositoryRoot = temporaryRepository(t);
  const context = createRunContext({ repositoryRoot });
  t.after(() => cleanupRunContext(context));
  fs.writeFileSync(context.databasePath, 'synthetic database placeholder');

  const valid = buildRuntimeEnvironment(context, 43128, {});
  assert.throws(() => validateRuntimeEnvironment({}), /APP_ENV=testing/);
  assert.throws(
    () => validateRuntimeEnvironment({ ...valid, DB_DRIVER: 'mysql' }, { repositoryRoot }),
    /DB_DRIVER=sqlite/
  );
  assert.throws(
    () => validateRuntimeEnvironment({ ...valid, APP_ENV: 'development' }, { repositoryRoot }),
    /APP_ENV=testing/
  );
  assert.throws(
    () => validateRuntimeEnvironment({ ...valid, DB_SQLITE_PATH: path.join(os.tmpdir(), 'outside.sqlite') }, { repositoryRoot }),
    /run-specific directory/
  );
});

test('the dedicated Playwright config refuses to start without runner-provided SQLite settings', () => {
  const repositoryRoot = path.resolve(__dirname, '../../..');
  const configPath = path.join(repositoryRoot, 'development', 'playwright.sqlite.config.js');
  const result = spawnSync(
    process.execPath,
    ['-e', `require(${JSON.stringify(configPath)})`],
    { cwd: repositoryRoot, env: {}, encoding: 'utf8' }
  );

  assert.notEqual(result.status, 0);
  assert.match(result.stderr, /SQLite Playwright requires APP_ENV=testing/);
});

test('Playwright filters are restricted to the shared smoke spec and SQLite UAT tree', (t) => {
  const repositoryRoot = temporaryRepository(t);
  const developmentRoot = path.join(repositoryRoot, 'development');
  const smokePath = path.join(developmentRoot, 'tests', 'e2e', 'sqlite-runtime.spec.js');
  const memberSpecPath = path.join(developmentRoot, 'tests', 'uat', 'sqlite', 'members', 'profile.spec.js');
  fs.mkdirSync(path.dirname(smokePath), { recursive: true });
  fs.mkdirSync(path.dirname(memberSpecPath), { recursive: true });
  fs.writeFileSync(smokePath, '');
  fs.writeFileSync(memberSpecPath, '');

  assert.deepEqual(
    resolvePlaywrightTestFilters(['tests/uat/sqlite/members', 'tests/e2e/sqlite-runtime.spec.js'], developmentRoot),
    ['tests/uat/sqlite/members', 'tests/e2e/sqlite-runtime.spec.js']
  );
  assert.throws(
    () => resolvePlaywrightTestFilters(['tests/browser'], developmentRoot),
    /limited to the shared smoke test and tests\/uat\/sqlite\//
  );
  assert.throws(
    () => resolvePlaywrightTestFilters(['tests/uat/sqlite/..'], developmentRoot),
    /limited to the shared smoke test and tests\/uat\/sqlite\//
  );
  assert.throws(
    () => resolvePlaywrightTestFilters(['--config=playwright.config.js'], developmentRoot),
    /Only SQLite UAT spec paths/
  );
});

test('Playwright filters reject a symlinked SQLite UAT root', (t) => {
  const repositoryRoot = temporaryRepository(t);
  const developmentRoot = path.join(repositoryRoot, 'development');
  const smokePath = path.join(developmentRoot, 'tests', 'e2e', 'sqlite-runtime.spec.js');
  const testRoot = path.join(developmentRoot, 'tests');
  const sqliteUatRoot = path.join(testRoot, 'uat', 'sqlite');
  const externalRoot = path.join(testRoot, 'other-suite');
  fs.mkdirSync(path.dirname(smokePath), { recursive: true });
  fs.mkdirSync(externalRoot, { recursive: true });
  fs.writeFileSync(smokePath, '');
  fs.writeFileSync(path.join(externalRoot, 'member.spec.js'), '');

  try {
    fs.mkdirSync(path.dirname(sqliteUatRoot), { recursive: true });
    fs.symlinkSync(externalRoot, sqliteUatRoot, process.platform === 'win32' ? 'junction' : 'dir');
  } catch (error) {
    if (['EPERM', 'EACCES', 'ENOTSUP', 'UNKNOWN'].includes(error.code)) {
      t.skip(`This environment does not permit directory symlinks: ${error.code}`);
      return;
    }
    throw error;
  }

  assert.throws(
    () => resolvePlaywrightTestFilters(['tests/uat/sqlite/member.spec.js'], developmentRoot),
    /SQLite UAT test root must be a real in-repository directory/
  );
});

test('SQLite fixture provisioning rejects database paths outside the unique run directory', (t) => {
  const temporaryRoot = fs.realpathSync(os.tmpdir());
  const runDirectory = fs.mkdtempSync(path.join(temporaryRoot, 'kjppt-sqlite-e2e-provision-guard-'));
  const outsideDirectory = fs.mkdtempSync(path.join(temporaryRoot, 'kjppt-sqlite-e2e-outside-'));
  const databasePath = path.join(outsideDirectory, 'authorization.sqlite');
  const repositoryRoot = path.resolve(__dirname, '../../..');
  const provisionerPath = path.join(repositoryRoot, 'development', 'scripts', 'e2e', 'provision-sqlite-run.php');
  t.after(() => fs.rmSync(runDirectory, { recursive: true, force: true }));
  t.after(() => fs.rmSync(outsideDirectory, { recursive: true, force: true }));

  const result = spawnSync('php', [provisionerPath], {
    cwd: repositoryRoot,
    env: {
      ...process.env,
      APP_ENV: 'testing',
      DB_DRIVER: 'sqlite',
      DB_SQLITE_PATH: databasePath,
      KJPPT_SQLITE_E2E: '1',
      KJPPT_SQLITE_E2E_RUN_DIR: runDirectory,
      KJPPT_SQLITE_E2E_RUN_ID: 'provision-guard-test'
    },
    encoding: 'utf8',
    timeout: 10_000
  });

  assert.notEqual(result.status, 0);
  assert.match(result.stderr, /run-specific directory/);
  assert.equal(fs.existsSync(databasePath), false);
});

test('cleanup removes the private runtime and output paths only', (t) => {
  const repositoryRoot = temporaryRepository(t);
  const context = createRunContext({ repositoryRoot });
  const unrelatedFile = path.join(repositoryRoot, 'keep.txt');
  fs.writeFileSync(unrelatedFile, 'keep');
  fs.writeFileSync(context.databasePath, 'synthetic database placeholder');

  cleanupRunContext(context);

  assert.equal(fs.existsSync(context.runDirectory), false);
  assert.equal(fs.existsSync(context.outputDirectory), false);
  assert.equal(fs.readFileSync(unrelatedFile, 'utf8'), 'keep');
});

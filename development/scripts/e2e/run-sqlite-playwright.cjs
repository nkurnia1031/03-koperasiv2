const { spawn } = require('node:child_process');
const fs = require('node:fs');
const net = require('node:net');
const path = require('node:path');

const {
  buildRuntimeEnvironment,
  cleanupRunContext,
  createRunContext,
  resolvePlaywrightTestFilters,
  validateRuntimeEnvironment
} = require('./sqlite-run-context.cjs');

function availablePort() {
  return new Promise((resolve, reject) => {
    const server = net.createServer();
    server.once('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const address = server.address();
      if (!address || typeof address === 'string') {
        server.close(() => reject(new Error('Could not reserve a local test port.')));
        return;
      }
      const port = address.port;
      server.close((error) => error ? reject(error) : resolve(port));
    });
  });
}

function runChild(command, args, options, onSpawn = null) {
  return new Promise((resolve) => {
    const child = spawn(command, args, options);
    const stdout = [];
    const stderr = [];
    child.stdout?.on('data', (chunk) => stdout.push(chunk.toString()));
    child.stderr?.on('data', (chunk) => stderr.push(chunk.toString()));
    if (onSpawn) {
      onSpawn(child);
    }
    child.once('error', (error) => resolve({
      code: 1,
      signal: null,
      error,
      stdout: stdout.join(''),
      stderr: stderr.join('')
    }));
    child.once('close', (code, signal) => resolve({
      code: code ?? 1,
      signal,
      error: null,
      stdout: stdout.join(''),
      stderr: stderr.join('')
    }));
  });
}

function signalExitCode(signal) {
  return signal === 'SIGINT' ? 130 : 143;
}

function terminateChild(child) {
  if (child && child.exitCode === null && child.signalCode === null) {
    try {
      child.kill();
    } catch {
      // Cleanup in the main finally block still runs if a child already exited.
    }
  }
}

function appendBounded(chunks, chunk) {
  chunks.push(chunk.toString());
  while (chunks.join('').length > 120_000) {
    chunks.shift();
  }
}

function relevantServerOutput(chunks) {
  const lines = chunks.join('').split(/\r?\n/).filter(Boolean);
  const relevant = lines.filter((line) =>
    /Development Server|Fatal error|Warning|Notice|Deprecated|SQLite E2E|\[(?:401|403|404|405|419|500)\]/i.test(line)
    && !/\[200\]: GET \/assets\//.test(line)
  );
  return (relevant.length > 0 ? relevant : lines.slice(-30)).join('\n').slice(-12_000);
}

function canConnect(port) {
  return new Promise((resolve) => {
    const socket = net.createConnection({ host: '127.0.0.1', port });
    const finish = (connected) => {
      socket.destroy();
      resolve(connected);
    };
    socket.setTimeout(300);
    socket.once('connect', () => finish(true));
    socket.once('timeout', () => finish(false));
    socket.once('error', () => finish(false));
  });
}

async function waitForServer(server, port, output) {
  const deadline = Date.now() + 20_000;
  while (Date.now() < deadline) {
    if (server.spawnError) {
      throw server.spawnError;
    }
    if (server.exitCode !== null || server.signalCode !== null) {
      throw new Error('The isolated PHP application server exited before accepting requests.');
    }
    if (await canConnect(port)) {
      return;
    }
    await new Promise((resolve) => setTimeout(resolve, 100));
  }
  throw new Error(`The isolated PHP application server did not start. ${output.join('').slice(-4000)}`);
}

async function stopServer(server) {
  if (!server || !server.pid || server.exitCode !== null || server.signalCode !== null) {
    return;
  }
  const stopped = new Promise((resolve) => server.once('exit', resolve));
  server.kill();
  const timeout = new Promise((resolve) => setTimeout(() => resolve('timeout'), 5_000));
  const result = await Promise.race([stopped, timeout]);
  if (result === 'timeout' && server.exitCode === null && server.signalCode === null) {
    server.kill('SIGKILL');
  }
}

async function main() {
  const repositoryRoot = path.resolve(__dirname, '../../..');
  const developmentRoot = path.join(repositoryRoot, 'development');
  const phpBinary = 'php';
  const testFilters = resolvePlaywrightTestFilters(process.argv.slice(2), developmentRoot);
  let context = null;
  let server = null;
  let provisionChild = null;
  let playwrightChild = null;
  let serverOutput = [];
  let exitCode = 1;
  let interruptedSignal = null;

  const handleSignal = (signal) => {
    if (interruptedSignal !== null) {
      return;
    }
    interruptedSignal = signal;
    terminateChild(provisionChild);
    terminateChild(playwrightChild);
    terminateChild(server);
  };
  const onSigInt = () => handleSignal('SIGINT');
  const onSigTerm = () => handleSignal('SIGTERM');
  process.once('SIGINT', onSigInt);
  process.once('SIGTERM', onSigTerm);

  try {
    const runLabel = process.env.GITHUB_RUN_ID
      ? `ci-${process.env.GITHUB_RUN_ID}-${process.env.GITHUB_RUN_ATTEMPT || '1'}`
      : 'local';
    const port = await availablePort();
    if (interruptedSignal !== null) {
      throw new Error('SQLite Playwright run was interrupted before setup.');
    }
    context = createRunContext({ repositoryRoot, runLabel });
    const environment = buildRuntimeEnvironment(context, port, process.env);
    const provision = await runChild(
      phpBinary,
      [path.join(developmentRoot, 'scripts', 'e2e', 'provision-sqlite-run.php')],
      { cwd: repositoryRoot, env: environment, stdio: ['ignore', 'pipe', 'pipe'] },
      (child) => { provisionChild = child; }
    );
    provisionChild = null;
    if (interruptedSignal !== null) {
      throw new Error('SQLite Playwright run was interrupted during fixture setup.');
    }
    if (provision.stdout) process.stdout.write(provision.stdout);
    if (provision.error || provision.code !== 0) {
      if (provision.stderr) process.stderr.write(provision.stderr);
      throw provision.error || new Error('Synthetic SQLite fixture provisioning failed.');
    }

    validateRuntimeEnvironment(environment, { repositoryRoot });
    server = spawn(
      phpBinary,
      [
        '-S', `127.0.0.1:${port}`,
        '-t', repositoryRoot,
        path.join(developmentRoot, 'scripts', 'e2e', 'sqlite-server-router.php')
      ],
      { cwd: repositoryRoot, env: environment, stdio: ['ignore', 'pipe', 'pipe'] }
    );
    server.stdout.on('data', (chunk) => appendBounded(serverOutput, chunk));
    server.stderr.on('data', (chunk) => appendBounded(serverOutput, chunk));
    server.once('error', (error) => {
      server.spawnError = error;
    });
    await waitForServer(server, port, serverOutput);
    if (interruptedSignal !== null) {
      throw new Error('SQLite Playwright run was interrupted while starting the application.');
    }

    const playwrightCli = path.join(developmentRoot, 'node_modules', '@playwright', 'test', 'cli.js');
    if (!fs.existsSync(playwrightCli) || !fs.statSync(playwrightCli).isFile()) {
      throw new Error('Playwright is not installed under development/node_modules.');
    }
    const result = await runChild(
      process.execPath,
      [playwrightCli, 'test', '--config=playwright.sqlite.config.js', ...testFilters],
      { cwd: developmentRoot, env: environment, stdio: 'inherit' },
      (child) => { playwrightChild = child; }
    );
    playwrightChild = null;
    if (result.error) {
      throw result.error;
    }
    exitCode = interruptedSignal === null ? result.code : signalExitCode(interruptedSignal);
  } catch (error) {
    if (interruptedSignal === null) {
      process.stderr.write(`SQLite Playwright runner failed: ${error.message}\n`);
      exitCode = 1;
    } else {
      exitCode = signalExitCode(interruptedSignal);
    }
  } finally {
    terminateChild(provisionChild);
    terminateChild(playwrightChild);
    await stopServer(server);
    if (exitCode !== 0 && serverOutput.length > 0) {
      process.stderr.write('\n--- Isolated PHP server output ---\n');
      process.stderr.write(relevantServerOutput(serverOutput));
      process.stderr.write('\n--- End server output ---\n');
    }

    if (context) {
      const preserveOutput = exitCode !== 0 && String(process.env.CI).toLowerCase() === 'true';
      try {
        cleanupRunContext(context, { preserveOutput });
        if (preserveOutput) {
          process.stderr.write(`SQLite Playwright diagnostics: ${path.relative(repositoryRoot, context.outputDirectory)}\n`);
        }
      } catch (error) {
        process.stderr.write(`SQLite Playwright cleanup failed: ${error.message}\n`);
        exitCode = 1;
      }
    }
    if (interruptedSignal !== null) {
      exitCode = signalExitCode(interruptedSignal);
    }
    process.removeListener('SIGINT', onSigInt);
    process.removeListener('SIGTERM', onSigTerm);
  }

  return exitCode;
}

main().then((code) => {
  process.exitCode = code;
}).catch((error) => {
  process.stderr.write(`SQLite Playwright runner failed: ${error.message}\n`);
  process.exitCode = 1;
});

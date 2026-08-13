<?php

declare(strict_types=1);

namespace app;

use RuntimeException;
use Throwable;

final class MigrationDatabaseBackup
{
    private const RETENTION = 5;

    public function __construct(private readonly string $rootDirectory)
    {
    }

    /** @return array<string, mixed> */
    public function preflight(): array
    {
        try {
            $directory = $this->backupDirectory();
            $this->ensureDirectory($directory);
            $dumpBinary = $this->findBinary('MIGRATION_WEB_MYSQLDUMP', 'mysqldump');
            $mysqlBinary = $this->findBinary('MIGRATION_WEB_MYSQL', 'mysql');
            $config = $this->databaseConfig();

            if (!$this->binaryAvailable($dumpBinary) || !$this->binaryAvailable($mysqlBinary)) {
                throw new RuntimeException('Binary backup database tidak tersedia.');
            }
            if (!$this->databaseAccessible($config, $mysqlBinary)) {
                throw new RuntimeException('Database aktif tidak dapat diakses.');
            }

            return [
                'ready' => true,
                'directory_configured' => $this->hasConfiguredDirectory(),
                'mysqldump' => basename($dumpBinary),
                'mysql' => basename($mysqlBinary),
                'retention' => self::RETENTION,
                'message' => 'Backup penuh siap digunakan.',
            ];
        } catch (Throwable $exception) {
            error_log('[MigrationWeb] backup preflight: ' . $exception::class . ': ' . $exception->getMessage());

            return [
                'ready' => false,
                'directory_configured' => $this->hasConfiguredDirectory(),
                'retention' => self::RETENTION,
                'message' => 'Backup penuh belum siap. Periksa folder privat, koneksi database, dan binary MySQL.',
            ];
        }
    }

    /** @return array<string, mixed> */
    public function create(string $operation, ?int $actorId, ?string $batchBefore = null): array
    {
        $this->assertReady();
        $directory = $this->backupDirectory();
        $startedAt = gmdate('c');
        $backupId = gmdate('YmdHis') . '-' . bin2hex(random_bytes(6));
        $filename = $backupId . '.sql';
        $temporaryPath = $directory . DIRECTORY_SEPARATOR . $filename . '.part';
        $finalPath = $directory . DIRECTORY_SEPARATOR . $filename;
        $metadataPath = $directory . DIRECTORY_SEPARATOR . $backupId . '.json';
        $config = $this->databaseConfig();
        $dumpBinary = $this->findBinary('MIGRATION_WEB_MYSQLDUMP', 'mysqldump');
        $command = $this->dumpCommand($config, $dumpBinary);

        try {
            $this->runDump($command, $temporaryPath, $config['password']);
            if (!is_file($temporaryPath) || (int) filesize($temporaryPath) <= 0) {
                throw new RuntimeException('File backup kosong.');
            }

            if (!rename($temporaryPath, $finalPath)) {
                throw new RuntimeException('File backup tidak dapat dipindahkan ke lokasi privat.');
            }

            $metadata = [
                'backup_id' => $backupId,
                'operation' => $operation,
                'status' => 'verified',
                'started_at' => $startedAt,
                'finished_at' => gmdate('c'),
                'database' => $this->maskDatabase($config['name']),
                'contents' => ['schema', 'data', 'views', 'routines', 'triggers', 'events', 'foreign_keys', 'binary'],
                'migration_batch_before' => $batchBefore,
                'filename' => $filename,
                'size' => (int) filesize($finalPath),
                'sha256' => hash_file('sha256', $finalPath),
                'actor_id' => $actorId,
                'correlation_id' => $backupId,
            ];
            $this->writeJson($metadataPath, $metadata);
            $this->pruneOldBackups();

            return $metadata;
        } catch (Throwable $exception) {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
            if (is_file($finalPath) && !is_file($metadataPath)) {
                @unlink($finalPath);
            }
            error_log('[MigrationWeb] backup create: ' . $exception::class . ': ' . $exception->getMessage());
            throw new MigrationWebException(
                'Backup database penuh gagal dibuat. Migration tidak dijalankan.',
                503
            );
        }
    }

    /** @return array<string, mixed>|null */
    public function latestVerified(): ?array
    {
        $backups = $this->verifiedBackups();

        return $backups[0] ?? null;
    }

    /** @return list<array<string, mixed>> */
    public function verifiedBackups(): array
    {
        try {
            $directory = $this->backupDirectory();
        } catch (Throwable) {
            return [];
        }

        if (!is_dir($directory)) {
            return [];
        }

        $items = [];
        foreach (glob($directory . DIRECTORY_SEPARATOR . '*.json') ?: [] as $metadataPath) {
            $metadata = json_decode((string) file_get_contents($metadataPath), true);
            if (!is_array($metadata) || ($metadata['status'] ?? '') !== 'verified') {
                continue;
            }
            if (!$this->verifyMetadata($metadata, $directory)) {
                continue;
            }
            $items[] = $metadata;
        }

        usort($items, static fn (array $left, array $right): int => strcmp(
            (string) ($right['finished_at'] ?? ''),
            (string) ($left['finished_at'] ?? '')
        ));

        return $items;
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $preflight = $this->preflight();
        $latest = $this->latestVerified();

        return [
            ...$preflight,
            'latest' => $latest === null ? null : [
                'backup_id' => $latest['backup_id'] ?? null,
                'finished_at' => $latest['finished_at'] ?? null,
                'size' => $latest['size'] ?? 0,
                'sha256' => $latest['sha256'] ?? null,
                'operation' => $latest['operation'] ?? null,
                'actor_id' => $latest['actor_id'] ?? null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function restoreLatest(): array
    {
        $backup = $this->latestVerified();
        if ($backup === null) {
            throw new MigrationWebException('Belum ada backup terverifikasi yang dapat dipulihkan.', 404);
        }

        $this->assertReady();
        $directory = $this->backupDirectory();
        $path = $this->verifiedPath($backup, $directory);
        $config = $this->databaseConfig();
        $command = $this->mysqlCommand($config, $this->findBinary('MIGRATION_WEB_MYSQL', 'mysql'));

        try {
            $this->runRestore($command, $path, $config['password']);
        } catch (Throwable $exception) {
            error_log('[MigrationWeb] backup restore: ' . $exception::class . ': ' . $exception->getMessage());
            throw new MigrationWebException(
                'Backup tidak dapat dipulihkan. Periksa status database sebelum mengulangi operasi.',
                503
            );
        }

        return $backup;
    }

    public function downloadPath(string $backupId): string
    {
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $backupId)) {
            throw new MigrationWebException('Backup tidak ditemukan.', 404);
        }

        $directory = $this->backupDirectory();
        $metadataPath = $directory . DIRECTORY_SEPARATOR . $backupId . '.json';
        if (!is_file($metadataPath)) {
            throw new MigrationWebException('Backup tidak ditemukan.', 404);
        }

        $metadata = json_decode((string) file_get_contents($metadataPath), true);
        if (!is_array($metadata) || ($metadata['status'] ?? '') !== 'verified' || !$this->verifyMetadata($metadata, $directory)) {
            throw new MigrationWebException('Backup tidak lolos verifikasi checksum.', 409);
        }

        return $this->verifiedPath($metadata, $directory);
    }

    public function lockPath(): string
    {
        $directory = $this->backupDirectory();
        $this->ensureDirectory($directory);

        return $directory . DIRECTORY_SEPARATOR . 'migration-web.lock';
    }

    public function operationsPath(): string
    {
        $directory = $this->backupDirectory();
        $this->ensureDirectory($directory);

        return $directory . DIRECTORY_SEPARATOR . 'migration-web-operations.jsonl';
    }

    /** @param array<string, mixed> $operation */
    public function appendOperation(array $operation): void
    {
        $line = json_encode($operation, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($line === false || file_put_contents($this->operationsPath(), $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new MigrationWebException('Manifest operasi migration tidak dapat disimpan.', 503);
        }
    }

    /** @return list<array<string, mixed>> */
    public function operations(): array
    {
        try {
            $path = $this->operationsPath();
        } catch (Throwable) {
            return [];
        }
        if (!is_file($path)) {
            return [];
        }

        $operations = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $operation = json_decode($line, true);
            if (is_array($operation)) {
                $operations[] = $operation;
            }
        }

        return $operations;
    }

    private function assertReady(): void
    {
        $preflight = $this->preflight();
        if (($preflight['ready'] ?? false) !== true) {
            throw new MigrationWebException((string) ($preflight['message'] ?? 'Backup belum siap.'), 503);
        }
    }

    /** @return array{host:string,port:string,name:string,user:string,password:string} */
    private function databaseConfig(): array
    {
        $config = [
            'host' => $this->env('DB_HOST', 'localhost'),
            'port' => $this->env('DB_PORT', '3306'),
            'name' => $this->env('DB_NAME'),
            'user' => $this->env('DB_USER'),
            'password' => $this->env('DB_PASS'),
        ];
        if ($config['name'] === '' || $config['user'] === '') {
            throw new RuntimeException('Konfigurasi database backup tidak lengkap.');
        }

        return $config;
    }

    private function assertDatabaseConfig(): void
    {
        $this->databaseConfig();
    }

    private function backupDirectory(): string
    {
        $configured = trim($this->env('MIGRATION_WEB_BACKUP_DIR'));
        $environment = strtolower($this->env('ENV', 'production'));
        if ($configured === '') {
            if (!in_array($environment, ['development', 'local', 'testing'], true)) {
                throw new RuntimeException('Folder backup production belum dikonfigurasi.');
            }
            $configured = dirname($this->rootDirectory) . DIRECTORY_SEPARATOR . 'migration-backups';
        }

        $directory = $this->normalizePath($configured);
        $root = $this->normalizePath($this->rootDirectory);
        $rootPrefix = rtrim($root, '\\/') . DIRECTORY_SEPARATOR;
        $directoryForCompare = rtrim($directory, '\\/') . DIRECTORY_SEPARATOR;
        $rootForCompare = $rootPrefix;
        if (str_starts_with(strtolower($directoryForCompare), strtolower($rootForCompare))) {
            throw new RuntimeException('Folder backup harus berada di luar web root.');
        }

        return rtrim($directory, '\\/');
    }

    private function hasConfiguredDirectory(): bool
    {
        return trim($this->env('MIGRATION_WEB_BACKUP_DIR')) !== '';
    }

    private function ensureDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }
        if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder backup privat tidak dapat dibuat.');
        }
        @chmod($directory, 0700);
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (is_dir($path)) {
            $real = realpath($path);
            if ($real !== false) {
                return rtrim($real, '\\/');
            }
        }

        return rtrim($path, '\\/');
    }

    private function findBinary(string $envKey, string $fallback): string
    {
        $configured = trim($this->env($envKey));
        if ($configured !== '') {
            return $configured;
        }

        $patterns = $fallback === 'mysqldump'
            ? ['D:\\Laragon\\bin\\mysql\\*\\bin\\mysqldump.exe', 'C:\\xampp\\mysql\\bin\\mysqldump.exe']
            : ['D:\\Laragon\\bin\\mysql\\*\\bin\\mysql.exe', 'C:\\xampp\\mysql\\bin\\mysql.exe'];
        foreach ($patterns as $pattern) {
            $matches = glob($pattern) ?: [];
            if ($matches !== []) {
                sort($matches);

                return (string) end($matches);
            }
        }

        return $fallback;
    }

    private function binaryAvailable(string $binary): bool
    {
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = @proc_open([$binary, '--version'], $descriptors, $pipes, $this->rootDirectory, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            return false;
        }
        foreach ($pipes as $pipe) {
            stream_get_contents($pipe);
            fclose($pipe);
        }

        return proc_close($process) === 0;
    }

    /** @param array{host:string,port:string,name:string,user:string,password:string} $config */
    private function databaseAccessible(array $config, string $binary): bool
    {
        $command = [
            $binary,
            '--host=' . $config['host'],
            '--port=' . $config['port'],
            '--user=' . $config['user'],
            '--batch',
            '--skip-column-names',
            '--execute=SELECT 1',
            $config['name'],
        ];
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = @proc_open($command, $descriptors, $pipes, $this->rootDirectory, $this->processEnvironment($config['password']), ['bypass_shell' => true]);
        if (!is_resource($process)) {
            return false;
        }
        foreach ($pipes as $pipe) {
            stream_get_contents($pipe);
            fclose($pipe);
        }

        return proc_close($process) === 0;
    }

    /** @param array{host:string,port:string,name:string,user:string,password:string} $config */
    private function dumpCommand(array $config, string $binary): array
    {
        $command = [
            $binary,
            '--host=' . $config['host'],
            '--port=' . $config['port'],
            '--user=' . $config['user'],
            '--single-transaction',
            '--routines',
            '--triggers',
            '--events',
            '--hex-blob',
        ];
        if (($this->binaryMajorVersion($binary) ?? 0) >= 8) {
            $command[] = '--column-statistics=0';
        }

        $command[] = $config['name'];

        return $command;
    }

    private function binaryMajorVersion(string $binary): ?int
    {
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = @proc_open([$binary, '--version'], $descriptors, $pipes, $this->rootDirectory, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            return null;
        }

        $output = '';
        foreach ($pipes as $pipe) {
            $output .= (string) stream_get_contents($pipe);
            fclose($pipe);
        }
        proc_close($process);

        return preg_match('/(?:Ver|Distrib)\s+(\d+)/i', $output, $matches) === 1
            ? (int) $matches[1]
            : null;
    }

    /** @param array{host:string,port:string,name:string,user:string,password:string} $config */
    private function mysqlCommand(array $config, string $binary): array
    {
        return [
            $binary,
            '--host=' . $config['host'],
            '--port=' . $config['port'],
            '--user=' . $config['user'],
            '--binary-mode=1',
            $config['name'],
        ];
    }

    /** @param list<string> $command */
    private function runDump(array $command, string $outputPath, string $password): void
    {
        $descriptors = [0 => ['pipe', 'r'], 1 => ['file', $outputPath, 'wb'], 2 => ['pipe', 'w']];
        $process = @proc_open($command, $descriptors, $pipes, $this->rootDirectory, $this->processEnvironment($password), ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('Proses mysqldump tidak dapat dimulai.');
        }
        fclose($pipes[0]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            throw new RuntimeException('mysqldump gagal: ' . trim((string) $errorOutput));
        }
    }

    /** @param list<string> $command */
    private function runRestore(array $command, string $inputPath, string $password): void
    {
        $descriptors = [0 => ['file', $inputPath, 'rb'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = @proc_open($command, $descriptors, $pipes, $this->rootDirectory, $this->processEnvironment($password), ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('Proses mysql tidak dapat dimulai.');
        }
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            throw new RuntimeException('mysql restore gagal: ' . trim((string) $errorOutput . ' ' . (string) $output));
        }
    }

    /** @return array<string, string> */
    private function processEnvironment(string $password): array
    {
        $environment = getenv();
        if (!is_array($environment)) {
            $environment = [];
        }
        $environment = array_merge($environment, $_ENV);
        $environment['MYSQL_PWD'] = $password;

        return $environment;
    }

    /** @param array<string, mixed> $metadata */
    private function verifyMetadata(array $metadata, string $directory): bool
    {
        $filename = (string) ($metadata['filename'] ?? '');
        if ($filename === '' || !preg_match('/^[A-Za-z0-9._-]+\.sql$/', $filename)) {
            return false;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path) || (int) filesize($path) !== (int) ($metadata['size'] ?? -1)) {
            return false;
        }

        return is_string($metadata['sha256'] ?? null)
            && hash_equals($metadata['sha256'], (string) hash_file('sha256', $path));
    }

    /** @param array<string, mixed> $metadata */
    private function verifiedPath(array $metadata, string $directory): string
    {
        $path = $directory . DIRECTORY_SEPARATOR . (string) $metadata['filename'];
        if (!$this->verifyMetadata($metadata, $directory)) {
            throw new MigrationWebException('Backup tidak lolos verifikasi checksum.', 409);
        }

        return $path;
    }

    private function pruneOldBackups(): void
    {
        $backups = $this->verifiedBackups();
        foreach (array_slice($backups, self::RETENTION) as $metadata) {
            $filename = (string) ($metadata['filename'] ?? '');
            $backupId = (string) ($metadata['backup_id'] ?? '');
            if ($filename !== '') {
                @unlink($this->backupDirectory() . DIRECTORY_SEPARATOR . $filename);
            }
            if ($backupId !== '') {
                @unlink($this->backupDirectory() . DIRECTORY_SEPARATOR . $backupId . '.json');
            }
        }
    }

    private function writeJson(string $path, array $payload): void
    {
        $temporary = $path . '.part';
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || file_put_contents($temporary, $json . PHP_EOL, LOCK_EX) === false || !rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException('Metadata backup tidak dapat disimpan.');
        }
        @chmod($path, 0600);
    }

    private function maskDatabase(string $name): string
    {
        if ($name === '') {
            return '***';
        }

        return substr($name, 0, 1) . '***';
    }

    private function env(string $key, string $default = ''): string
    {
        $value = $_ENV[$key] ?? getenv($key);

        return is_string($value) ? trim($value, " \t\n\r\0\x0B'\"") : $default;
    }
}

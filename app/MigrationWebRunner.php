<?php

declare(strict_types=1);

namespace app;

use Phinx\Config\Config;
use Phinx\Migration\Manager;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

final class MigrationWebRunner
{
    private const ENVIRONMENT = 'web';

    private MigrationDatabaseBackup $backup;

    public function __construct(private readonly string $rootDirectory)
    {
        $this->backup = new MigrationDatabaseBackup($rootDirectory);
    }

    public function isEnabled(): bool
    {
        $flag = $_ENV['MIGRATION_WEB_ENABLED'] ?? getenv('MIGRATION_WEB_ENABLED') ?: '';

        return filter_var($flag, FILTER_VALIDATE_BOOLEAN) === true && $this->secret() !== '';
    }

    public function assertSecret(string $provided): void
    {
        if (!$this->isEnabled() || $provided === '' || !hash_equals($this->secret(), $provided)) {
            throw new MigrationWebException('Runner migration web belum diaktifkan atau secret tidak sesuai.', 422);
        }
    }

    /**
     * Token pendek untuk form yang langsung dikirim ke updater stabil.
     * Updater tersebut sengaja tidak memuat class aplikasi karena file aplikasi
     * dapat sedang diganti saat release diterapkan.
     *
     * @return array{timestamp: int, token: string}|null
     */
    public function releaseUploadToken(): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $timestamp = time();

        return [
            'timestamp' => $timestamp,
            'token' => hash_hmac('sha256', 'release-upload|' . $timestamp, $this->secret()),
        ];
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        $base = [
            'enabled' => $this->isEnabled(),
            'pending_count' => 0,
            'migrations' => [],
            'backup' => $this->backup->summary(),
            'rollback_preview' => null,
        ];
        if (!$base['enabled']) {
            return $base;
        }

        $payload = $this->migrationStatus();
        $payload['enabled'] = true;
        $payload['backup'] = $base['backup'];
        $payload['rollback_preview'] = $this->rollbackPreview($payload);

        return $payload;
    }

    /** @return array<string, mixed> */
    public function migrate(string $providedSecret, ?int $actorId = null): array
    {
        $this->assertSecret($providedSecret);

        return $this->withLock(function () use ($actorId): array {
            if (function_exists('set_time_limit')) {
                @set_time_limit(300);
            }

            $before = $this->migrationStatus();
            if ((int) ($before['pending_count'] ?? 0) === 0) {
                return [
                    'action' => 'migrate',
                    'status' => 'no_pending',
                    'message' => 'Tidak ada migration pending. Database tidak diubah dan backup tidak dibuat.',
                    'before' => $before,
                    'after' => $before,
                    'backup' => null,
                    'applied_versions' => [],
                ];
            }
            $beforeVersions = $this->upVersions($before);
            $batchBefore = $this->lastVersion($beforeVersions);
            $backup = $this->backup->create('migration', $actorId, $batchBefore);
            $operationId = 'migration-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(4));
            $output = new BufferedOutput();

            try {
                $this->manager($output)->migrate(self::ENVIRONMENT);
                $after = $this->migrationStatus();
                $afterVersions = $this->upVersions($after);
                $appliedVersions = array_values(array_diff($afterVersions, $beforeVersions));
                sort($appliedVersions, SORT_NUMERIC);
                $this->backup->appendOperation([
                    'operation_id' => $operationId,
                    'type' => 'migrate',
                    'status' => 'completed',
                    'started_at' => gmdate('c'),
                    'finished_at' => gmdate('c'),
                    'actor_id' => $actorId,
                    'before_versions' => $beforeVersions,
                    'after_versions' => $afterVersions,
                    'applied_versions' => $appliedVersions,
                    'backup_id' => $backup['backup_id'] ?? null,
                ]);

                return [
                    'action' => 'migrate',
                    'operation_id' => $operationId,
                    'before' => $before,
                    'after' => $after,
                    'backup' => $backup,
                    'applied_versions' => $appliedVersions,
                    'output' => $this->safeOutput($output->fetch()),
                ];
            } catch (Throwable $exception) {
                $diagnostic = $this->recordFailedOperation($operationId, 'migrate', $actorId, $beforeVersions, $backup, $exception);
                throw new MigrationWebException(
                    'Migration gagal setelah backup dibuat. Kode diagnosis: ' . ($diagnostic['diagnostic_id'] ?? 'tidak tersedia') . '. Periksa status migration sebelum mengulangi operasi.',
                    500
                );
            }
        });
    }

    /** @return array<string, mixed> */
    public function createBackup(string $providedSecret, ?int $actorId = null): array
    {
        $this->assertSecret($providedSecret);

        return $this->withLock(function () use ($actorId): array {
            $status = $this->migrationStatus();
            $backup = $this->backup->create('manual', $actorId, $this->lastVersion($this->upVersions($status)));

            return [
                'action' => 'backup',
                'backup' => $backup,
                'status' => $status,
            ];
        });
    }

    /** @return array<string, mixed> */
    public function rollbackLastBatch(string $providedSecret, ?int $actorId = null): array
    {
        $this->assertSecret($providedSecret);

        return $this->withLock(function () use ($actorId): array {
            if (function_exists('set_time_limit')) {
                @set_time_limit(300);
            }

            $before = $this->migrationStatus();
            $preview = $this->rollbackPreview($before);
            if (($preview['available'] ?? false) !== true) {
                throw new MigrationWebException((string) ($preview['message'] ?? 'Batch migration terakhir belum dapat ditentukan.'), 409);
            }

            $beforeVersions = $this->upVersions($before);
            $backup = $this->backup->create('rollback', $actorId, $this->lastVersion($beforeVersions));
            $operationId = 'rollback-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(4));
            $output = new BufferedOutput();

            try {
                $target = (int) ($preview['target_version'] ?? 0);
                $this->manager($output)->rollback(self::ENVIRONMENT, $target, false, true);
                $after = $this->migrationStatus();
                $rolledBackVersions = array_values(array_diff($beforeVersions, $this->upVersions($after)));
                sort($rolledBackVersions, SORT_NUMERIC);
                $this->backup->appendOperation([
                    'operation_id' => $operationId,
                    'type' => 'rollback',
                    'status' => 'completed',
                    'started_at' => gmdate('c'),
                    'finished_at' => gmdate('c'),
                    'actor_id' => $actorId,
                    'rollback_of' => $preview['operation_id'] ?? null,
                    'target_version' => $target,
                    'rolled_back_versions' => $rolledBackVersions,
                    'backup_id' => $backup['backup_id'] ?? null,
                ]);

                return [
                    'action' => 'rollback',
                    'operation_id' => $operationId,
                    'before' => $before,
                    'after' => $after,
                    'backup' => $backup,
                    'rolled_back_versions' => $rolledBackVersions,
                    'output' => $this->safeOutput($output->fetch()),
                ];
            } catch (Throwable $exception) {
                $diagnostic = $this->recordFailedOperation($operationId, 'rollback', $actorId, $beforeVersions, $backup, $exception);
                throw new MigrationWebException(
                    'Rollback gagal setelah backup dibuat. Kode diagnosis: ' . ($diagnostic['diagnostic_id'] ?? 'tidak tersedia') . '. Periksa status migration dan gunakan backup terakhir jika diperlukan.',
                    500
                );
            }
        });
    }

    /** @return array<string, mixed> */
    public function restoreLatest(string $providedSecret, ?int $actorId = null): array
    {
        $this->assertSecret($providedSecret);

        return $this->withLock(function () use ($actorId): array {
            $backup = $this->backup->restoreLatest();
            $this->backup->appendOperation([
                'operation_id' => 'restore-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(4)),
                'type' => 'restore',
                'status' => 'completed',
                'finished_at' => gmdate('c'),
                'actor_id' => $actorId,
                'backup_id' => $backup['backup_id'] ?? null,
            ]);

            return [
                'action' => 'restore',
                'backup' => $backup,
            ];
        });
    }

    public function downloadBackup(string $backupId): string
    {
        return $this->backup->downloadPath($backupId);
    }

    /** @return array<string, mixed> */
    private function migrationStatus(): array
    {
        $output = new BufferedOutput();
        $manager = $this->manager($output);
        $manager->printStatus(self::ENVIRONMENT, 'json');
        $payload = $this->decodeStatus($output->fetch());
        $payload['migrations'] = is_array($payload['migrations'] ?? null) ? $payload['migrations'] : [];

        return $payload;
    }

    /** @param array<string, mixed> $current */
    private function rollbackPreview(array $current): ?array
    {
        $operations = $this->backup->operations();
        $rolledBack = [];
        foreach ($operations as $operation) {
            if (($operation['type'] ?? '') === 'rollback' && ($operation['status'] ?? '') === 'completed' && !empty($operation['rollback_of'])) {
                $rolledBack[] = (string) $operation['rollback_of'];
            }
        }

        for ($index = count($operations) - 1; $index >= 0; $index--) {
            $operation = $operations[$index];
            $operationId = (string) ($operation['operation_id'] ?? '');
            if (($operation['type'] ?? '') !== 'migrate' || ($operation['status'] ?? '') !== 'completed' || in_array($operationId, $rolledBack, true)) {
                continue;
            }

            $expected = $this->normalizeVersions($operation['after_versions'] ?? []);
            $actual = $this->upVersions($current);
            if ($expected !== $actual) {
                return [
                    'available' => false,
                    'message' => 'Status database berubah di luar runner web. Rollback batch diblokir untuk keamanan.',
                ];
            }

            $beforeVersions = $this->normalizeVersions($operation['before_versions'] ?? []);
            return [
                'available' => true,
                'operation_id' => $operationId,
                'target_version' => $this->lastVersion($beforeVersions) ?? 0,
                'applied_versions' => $this->normalizeVersions($operation['applied_versions'] ?? []),
                'message' => 'Batch migration terakhir siap diturunkan.',
            ];
        }

        return [
            'available' => false,
            'message' => 'Belum ada batch migration yang dijalankan melalui runner web.',
        ];
    }

    /** @return array<string, mixed> */
    private function withLock(callable $operation): array
    {
        $lockPath = $this->backup->lockPath();
        $lock = fopen($lockPath, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            throw new MigrationWebException('Operasi migration lain sedang berjalan. Coba lagi setelah selesai.', 409);
        }

        try {
            return $operation();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @param array<string, mixed> $status @return list<int> */
    private function upVersions(array $status): array
    {
        $versions = [];
        foreach ($status['migrations'] ?? [] as $migration) {
            if (!is_array($migration) || ($migration['migration_status'] ?? '') !== 'up') {
                continue;
            }
            $version = filter_var(trim((string) ($migration['migration_id'] ?? '')), FILTER_VALIDATE_INT);
            if ($version !== false) {
                $versions[] = (int) $version;
            }
        }
        sort($versions, SORT_NUMERIC);

        return array_values(array_unique($versions));
    }

    /** @param mixed $versions @return list<int> */
    private function normalizeVersions(mixed $versions): array
    {
        if (!is_array($versions)) {
            return [];
        }
        $normalized = [];
        foreach ($versions as $version) {
            if (is_numeric($version)) {
                $normalized[] = (int) $version;
            }
        }
        sort($normalized, SORT_NUMERIC);

        return array_values(array_unique($normalized));
    }

    /** @param list<int> $versions */
    private function lastVersion(array $versions): ?string
    {
        if ($versions === []) {
            return null;
        }

        return (string) max($versions);
    }

    private function secret(): string
    {
        return trim((string) ($_ENV['MIGRATION_WEB_SECRET'] ?? getenv('MIGRATION_WEB_SECRET') ?: ''));
    }

    private function manager(BufferedOutput $output): Manager
    {
        $configValues = require $this->rootDirectory . DIRECTORY_SEPARATOR . 'phinx.php';
        $development = $configValues['environments']['development'] ?? null;
        if (!is_array($development) || empty($development['name']) || empty($development['user'])) {
            throw new MigrationWebException('Konfigurasi database migration tidak lengkap.', 503);
        }

        $configValues['environments'][self::ENVIRONMENT] = $development;
        $configValues['environments']['default_environment'] = self::ENVIRONMENT;

        return new Manager(
            new Config($configValues, $this->rootDirectory . DIRECTORY_SEPARATOR . 'phinx.php'),
            new ArrayInput([]),
            $output
        );
    }

    /** @return array<string, mixed> */
    private function decodeStatus(string $output): array
    {
        if (preg_match('/\{\s*"pending_count".*\}\s*$/s', $output, $matches)) {
            $json = json_decode($matches[0], true);
            if (is_array($json)) {
                return $json;
            }
        }

        throw new MigrationWebException('Status migration tidak dapat dibaca.', 503);
    }

    private function safeOutput(string $output): string
    {
        $output = trim(strip_tags($output));

        return strlen($output) > 2000 ? substr($output, -2000) : $output;
    }

    /** @param list<int> $beforeVersions @param array<string, mixed> $backup @return array<string, mixed> */
    private function recordFailedOperation(string $operationId, string $type, ?int $actorId, array $beforeVersions, array $backup, Throwable $exception): array
    {
        $diagnostic = [];
        try {
            $diagnostic = $this->backup->recordFailure('migration.' . $type, $exception, $actorId, [
                'operation_id' => $operationId,
                'backup_id' => $backup['backup_id'] ?? null,
            ]);
        } catch (Throwable $loggingException) {
            error_log('[MigrationWeb] diagnostic failure log: ' . $loggingException->getMessage());
        }

        try {
            $this->backup->appendOperation([
                'operation_id' => $operationId,
                'type' => $type,
                'status' => 'failed',
                'finished_at' => gmdate('c'),
                'actor_id' => $actorId,
                'before_versions' => $beforeVersions,
                'backup_id' => $backup['backup_id'] ?? null,
                'error_class' => $exception::class,
                'diagnostic_id' => $diagnostic['diagnostic_id'] ?? null,
            ]);
        } catch (Throwable $loggingException) {
            error_log('[MigrationWeb] failed operation log: ' . $loggingException->getMessage());
        }

        return $diagnostic;
    }
}

<?php

declare(strict_types=1);

namespace app;

use Phinx\Config\Config;
use Phinx\Migration\Manager;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use RuntimeException;

final class MigrationWebRunner
{
    private const ENVIRONMENT = 'web';

    public function __construct(private readonly string $rootDirectory)
    {
    }

    public function isEnabled(): bool
    {
        $flag = $_ENV['MIGRATION_WEB_ENABLED'] ?? getenv('MIGRATION_WEB_ENABLED') ?: '';

        return filter_var($flag, FILTER_VALIDATE_BOOLEAN) === true && $this->secret() !== '';
    }

    public function assertSecret(string $provided): void
    {
        if (!$this->isEnabled() || $provided === '' || !hash_equals($this->secret(), $provided)) {
            throw new RuntimeException('Runner migration web belum diaktifkan atau kredensial tidak sesuai.');
        }
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        if (!$this->isEnabled()) {
            return ['enabled' => false, 'pending_count' => 0, 'migrations' => []];
        }

        $output = new BufferedOutput();
        $manager = $this->manager($output);
        $manager->printStatus(self::ENVIRONMENT, 'json');
        $payload = $this->decodeStatus($output->fetch());
        $payload['enabled'] = true;

        return $payload;
    }

    /** @return array<string, mixed> */
    public function migrate(string $providedSecret): array
    {
        $this->assertSecret($providedSecret);
        $lockPath = $this->rootDirectory . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'migration-web.lock';
        $lockDirectory = dirname($lockPath);
        if (!is_dir($lockDirectory) && !mkdir($lockDirectory, 0750, true) && !is_dir($lockDirectory)) {
            throw new RuntimeException('Folder lock migration tidak dapat dibuat.');
        }

        $lock = fopen($lockPath, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            throw new RuntimeException('Migration lain sedang berjalan. Tunggu sampai selesai lalu coba lagi.');
        }

        try {
            if (function_exists('set_time_limit')) @set_time_limit(300);
            $before = $this->status();
            $output = new BufferedOutput();
            $this->manager($output)->migrate(self::ENVIRONMENT);
            $after = $this->status();

            return [
                'before' => $before,
                'after' => $after,
                'output' => trim(strip_tags($output->fetch())),
            ];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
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
            throw new RuntimeException('Konfigurasi database migration tidak lengkap.');
        }

        // Environment web selalu memakai database aktif dari .env, bukan
        // kredensial production hardcode yang ada pada konfigurasi lama.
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
        $json = null;
        if (preg_match('/\{\s*"pending_count".*\}\s*$/s', $output, $matches)) {
            $json = json_decode($matches[0], true);
        }

        if (!is_array($json)) {
            throw new RuntimeException('Status migration tidak dapat dibaca.');
        }

        $json['migrations'] = is_array($json['migrations'] ?? null) ? $json['migrations'] : [];

        return $json;
    }
}

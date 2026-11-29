<?php

namespace app\Database;

use PDO;
use RuntimeException;

final class DatabaseConfig
{
    private function __construct(
        public readonly string $driver,
        public readonly string $dsn,
        private readonly ?string $username,
        private readonly ?string $password,
        private readonly array $options
    ) {
    }

    /**
     * Resolve database settings without opening a connection.
     *
     * SQLite is deliberately available only when APP_ENV=testing and
     * DB_DRIVER=sqlite are both explicit. In that environment, MySQL is never
     * selected as a fallback.
     */
    public static function fromEnvironment(array $environment, array $legacyGlobals = []): self
    {
        $applicationEnvironment = strtolower(trim((string) ($environment['APP_ENV'] ?? '')));
        $requestedDriver = strtolower(trim((string) ($environment['DB_DRIVER'] ?? '')));

        if ($applicationEnvironment === 'testing') {
            if ($requestedDriver !== 'sqlite') {
                throw new RuntimeException('Testing environment requires DB_DRIVER=sqlite.');
            }

            $path = $environment['DB_SQLITE_PATH'] ?? null;
            if (!is_string($path)) {
                throw new RuntimeException('Testing environment requires a valid DB_SQLITE_PATH.');
            }

            return new self(
                'sqlite',
                self::sqliteDsn($path),
                null,
                null,
                self::pdoOptions()
            );
        }

        if ($requestedDriver === 'sqlite') {
            throw new RuntimeException('SQLite database access is restricted to APP_ENV=testing.');
        }

        if ($requestedDriver !== '' && $requestedDriver !== 'mysql') {
            throw new RuntimeException('Unsupported database driver.');
        }

        $database = $legacyGlobals['db'] ?? $environment['DB_NAME'] ?? null;
        $username = $legacyGlobals['user'] ?? $environment['DB_USER'] ?? null;
        $password = $legacyGlobals['pass'] ?? $environment['DB_PASS'] ?? null;

        if (!is_string($database) || $database === '' || str_contains($database, ';') || str_contains($database, "\0")) {
            throw new RuntimeException('MySQL database name is missing or invalid.');
        }

        if ($username !== null && !is_string($username)) {
            throw new RuntimeException('MySQL username configuration is invalid.');
        }

        if ($password !== null && !is_string($password)) {
            throw new RuntimeException('MySQL password configuration is invalid.');
        }

        $hostValue = $environment['DB_HOST'] ?? 'localhost';
        if (!is_string($hostValue)) {
            throw new RuntimeException('MySQL host configuration is invalid.');
        }
        $host = trim($hostValue);
        if ($host === '') {
            $host = 'localhost';
        }
        if (preg_match('/^[A-Za-z0-9._:-]+$/D', $host) !== 1) {
            throw new RuntimeException('MySQL host configuration is invalid.');
        }

        $portValue = $environment['DB_PORT'] ?? 3306;
        if ($portValue === '') {
            $portValue = 3306;
        }
        if ((!is_string($portValue) && !is_int($portValue))
            || preg_match('/^[0-9]+$/D', (string) $portValue) !== 1) {
            throw new RuntimeException('MySQL port configuration is invalid.');
        }
        $port = (int) $portValue;
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('MySQL port configuration is invalid.');
        }

        return new self(
            'mysql',
            "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
            $username,
            $password,
            self::pdoOptions()
        );
    }

    public function connect(): PDO
    {
        return new PDO($this->dsn, $this->username, $this->password, $this->options);
    }

    private static function sqliteDsn(string $path): string
    {
        if ($path === ':memory:') {
            return 'sqlite::memory:';
        }

        if ($path === '' || str_contains($path, "\0") || str_contains($path, ';') || !self::isAbsolutePath($path)) {
            throw new RuntimeException('SQLite test database path must be an absolute disposable path.');
        }

        $temporaryRoot = realpath(sys_get_temp_dir());
        $parentDirectory = realpath(dirname($path));
        $fileName = basename($path);

        if ($temporaryRoot === false || $parentDirectory === false || $fileName === '' || $fileName === '.' || $fileName === '..') {
            throw new RuntimeException('SQLite test database path is invalid.');
        }

        $resolvedPath = $parentDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (is_link($path) || file_exists($path)) {
            $resolvedPath = realpath($path);
            if ($resolvedPath === false || !is_file($resolvedPath)) {
                throw new RuntimeException('SQLite test database path must identify a file.');
            }
        }

        if (!self::isWithinDirectory($resolvedPath, $temporaryRoot)) {
            throw new RuntimeException('SQLite test database must be inside the system temporary directory.');
        }

        return 'sqlite:' . $resolvedPath;
    }

    private static function isAbsolutePath(string $path): bool
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1
                || str_starts_with($path, '\\\\')
                || str_starts_with($path, '//');
        }

        return str_starts_with($path, '/');
    }

    private static function isWithinDirectory(string $path, string $directory): bool
    {
        $normalizedPath = str_replace('\\', '/', $path);
        $normalizedDirectory = rtrim(str_replace('\\', '/', $directory), '/');

        if (DIRECTORY_SEPARATOR === '\\') {
            $normalizedPath = strtolower($normalizedPath);
            $normalizedDirectory = strtolower($normalizedDirectory);
        }

        return $normalizedPath === $normalizedDirectory
            || str_starts_with($normalizedPath, $normalizedDirectory . '/');
    }

    private static function pdoOptions(): array
    {
        return [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        ];
    }
}

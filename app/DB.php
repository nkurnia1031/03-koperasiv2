<?php

/**
 *
 */

namespace app;

use app\Database\DatabaseConfig;
use ParagonIE\EasyDB\EasyDB;
use \PDO;

class DB
{
    private static ?EasyDB $_instance = null;
    private static ?DatabaseConfig $_config = null;

    public $db;

    public function __construct()
    {
        $this->db = self::con();
    }

    public static function con(): EasyDB
    {
        if (self::$_instance === null) {
            $config = self::config();
            self::$_instance = new EasyDB(
                $config->connect(),
                $config->driver,
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ]
            );
        }

        return self::$_instance;
    }

    public static function pdo(): PDO
    {
        return self::con()->getPdo();
    }

    public static function driver(): string
    {
        return self::con()->getDriver();
    }

    private static function config(): DatabaseConfig
    {
        if (self::$_config === null) {
            $dotenv = \Dotenv\Dotenv::createImmutable(dirname(__DIR__));
            $applicationEnvironment = strtolower(trim((string) (
                $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: ''
            )));
            if ($applicationEnvironment !== 'testing') {
                $dotenv->safeLoad();
            }

            self::$_config = DatabaseConfig::fromEnvironment(
                array_merge($_SERVER, $_ENV),
                [
                    'db' => $GLOBALS['db'] ?? null,
                    'user' => $GLOBALS['user'] ?? null,
                    'pass' => $GLOBALS['pass'] ?? null,
                ]
            );
        }

        return self::$_config;
    }
}

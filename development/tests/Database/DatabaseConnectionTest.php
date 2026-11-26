<?php

use app\Crud;
use app\DB;
use app\Database\DatabaseConfig;
use app\Model\ModelNew;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class DatabaseConnectionTest extends TestCase
{
    public function test_mysql_remains_the_default_connection(): void
    {
        $config = DatabaseConfig::fromEnvironment([
            'DB_NAME' => 'cooperative_test',
            'DB_USER' => 'synthetic-user',
            'DB_PASS' => 'synthetic-password',
        ]);

        self::assertSame('mysql', $config->driver);
        self::assertSame('mysql:host=localhost;port=3306;dbname=cooperative_test;charset=utf8mb4', $config->dsn);
    }

    public function test_mysql_uses_the_configured_host_and_port(): void
    {
        $config = DatabaseConfig::fromEnvironment([
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3307',
            'DB_NAME' => 'cooperative_test',
            'DB_USER' => 'synthetic-user',
            'DB_PASS' => 'synthetic-password',
        ]);

        self::assertSame('mysql:host=127.0.0.1;port=3307;dbname=cooperative_test;charset=utf8mb4', $config->dsn);
    }

    public function test_mysql_defaults_blank_host_and_port_to_the_legacy_connection_values(): void
    {
        $config = DatabaseConfig::fromEnvironment([
            'DB_HOST' => '',
            'DB_PORT' => '',
            'DB_NAME' => 'cooperative_test',
        ]);

        self::assertSame('mysql:host=localhost;port=3306;dbname=cooperative_test;charset=utf8mb4', $config->dsn);
    }

    public function test_mysql_rejects_a_host_that_can_inject_dsn_options(): void
    {
        $this->expectException(\RuntimeException::class);

        DatabaseConfig::fromEnvironment([
            'DB_HOST' => 'localhost;dbname=unexpected',
            'DB_NAME' => 'cooperative_test',
        ]);
    }

    public function test_mysql_rejects_an_invalid_port(): void
    {
        $this->expectException(\RuntimeException::class);

        DatabaseConfig::fromEnvironment([
            'DB_PORT' => '3306;unix_socket=/tmp/mysql.sock',
            'DB_NAME' => 'cooperative_test',
        ]);
    }

    public function test_sqlite_is_rejected_outside_the_testing_environment(): void
    {
        $this->expectException(\RuntimeException::class);

        DatabaseConfig::fromEnvironment([
            'APP_ENV' => 'development',
            'DB_DRIVER' => 'sqlite',
            'DB_SQLITE_PATH' => ':memory:',
        ]);
    }

    public function test_testing_environment_requires_an_explicit_sqlite_driver(): void
    {
        $this->expectException(\RuntimeException::class);

        DatabaseConfig::fromEnvironment(['APP_ENV' => 'testing']);
    }

    public function test_sqlite_memory_connection_is_available_in_testing(): void
    {
        $config = DatabaseConfig::fromEnvironment([
            'APP_ENV' => 'testing',
            'DB_DRIVER' => 'sqlite',
            'DB_SQLITE_PATH' => ':memory:',
        ]);

        $pdo = $config->connect();

        self::assertSame('sqlite', $config->driver);
        self::assertSame('sqlite', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    }

    public function test_sqlite_file_connection_is_confined_to_the_system_temp_directory(): void
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-' . bin2hex(random_bytes(8)) . '.sqlite';
        $pdo = null;

        try {
            $config = DatabaseConfig::fromEnvironment([
                'APP_ENV' => 'testing',
                'DB_DRIVER' => 'sqlite',
                'DB_SQLITE_PATH' => $path,
            ]);

            $pdo = $config->connect();
            $pdo->exec('CREATE TABLE connection_probe (id INTEGER PRIMARY KEY, value TEXT NOT NULL)');
            $pdo->exec("INSERT INTO connection_probe (value) VALUES ('temporary-fixture')");

            self::assertSame('sqlite', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
            self::assertSame('temporary-fixture', $pdo->query('SELECT value FROM connection_probe')->fetchColumn());
        } finally {
            $pdo = null;
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_sqlite_file_outside_the_system_temp_directory_is_rejected(): void
    {
        $this->expectException(\RuntimeException::class);

        DatabaseConfig::fromEnvironment([
            'APP_ENV' => 'testing',
            'DB_DRIVER' => 'sqlite',
            'DB_SQLITE_PATH' => __DIR__ . DIRECTORY_SEPARATOR . 'not-a-test-database.sqlite',
        ]);
    }

    public function test_easydb_and_crud_share_sqlite_connection_and_support_crud_metadata(): void
    {
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
        $_ENV['DB_DRIVER'] = $_SERVER['DB_DRIVER'] = 'sqlite';
        $_ENV['DB_SQLITE_PATH'] = $_SERVER['DB_SQLITE_PATH'] = ':memory:';

        $easyDb = DB::con();
        $pdo = $easyDb->getPdo();
        $pdo->exec(
            'CREATE TABLE crud_connection_probe (' .
            'id INTEGER PRIMARY KEY AUTOINCREMENT, ' .
            'name VARCHAR(80) NOT NULL' .
            ')'
        );

        $crud = new Crud();

        self::assertSame($pdo, DB::pdo());
        self::assertSame($pdo, $crud->mysqli);
        self::assertSame('sqlite', DB::driver());

        $easyDbId = $easyDb->insert('crud_connection_probe', ['name' => 'EasyDB']);
        self::assertSame(1, $easyDbId);
        $easyDbRow = $easyDb->run(
            'SELECT name FROM crud_connection_probe WHERE id = ?',
            $easyDbId
        )[0] ?? null;
        self::assertNotNull($easyDbRow);
        self::assertSame('EasyDB', $easyDbRow->name);

        $pdo->beginTransaction();
        $transactionId = Crud::table('crud_connection_probe')
            ->insert(['name' => 'rolled-back'])
            ->execute();
        $transactionRow = $easyDb->run(
            'SELECT name FROM crud_connection_probe WHERE id = ?',
            $transactionId
        )[0] ?? null;
        self::assertNotNull($transactionRow);
        self::assertSame('rolled-back', $transactionRow->name);
        $pdo->rollBack();
        self::assertSame(
            [],
            $easyDb->run(
                'SELECT name FROM crud_connection_probe WHERE id = ?',
                $transactionId
            )
        );

        $id = Crud::table('crud_connection_probe')->insert(['name' => 'Ada'])->execute();
        self::assertSame('2', (string) $id);

        $row = Crud::table('crud_connection_probe')->select()->where('id', $id)->get()[0] ?? null;
        self::assertNotNull($row);
        self::assertSame('Ada', $row->name);

        Crud::table('crud_connection_probe')->update(['name' => 'Grace'])->where('id', $id)->execute();
        $updated = Crud::table('crud_connection_probe')->select()->where('id', $id)->get()[0] ?? null;
        self::assertSame('Grace', $updated->name);

        $fields = (new Crud())->getFields('crud_connection_probe')->toArray();
        self::assertSame('number', $fields['id']['type']);
        self::assertSame('text', $fields['name']['type']);
        self::assertSame(80, $fields['name']['max']);
        self::assertSame('name', $fields['name']['label']);

        $model = new class extends ModelNew {
            protected $table = 'crud_connection_probe';

            public function ProsesField($Request)
            {
                return $Request;
            }
        };
        self::assertSame('number', $model->fields->id->type);
        self::assertSame('text', $model->fields->name->type);
        self::assertSame(80, $model->fields->name->max);

        $nextId = (new Crud())->auto('crud_connection_probe')->first();
        self::assertSame(3, (int) $nextId->AUTO_INCREMENT);

        Crud::table('crud_connection_probe')->delete()->where('id', $id)->execute();
        self::assertSame([], Crud::table('crud_connection_probe')->select()->where('id', $id)->get());
    }
}

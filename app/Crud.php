<?php

/**
 *
 */

namespace app;

use app\Database\SqliteCompatibleTranslator;
use ClanCats\Hydrahon\Builder;
use \PDO as PDO;
use RuntimeException;

class Crud
{
    private static $_instance = null;
    private static bool $sqliteGrammarRegistered = false;
    public $mysqli;
    public $mysqli2;
    public $dbname = '';

    public $result;
    public function __construct()
    {
        $this->dbname = $GLOBALS['db'] ?? $_ENV['DB_NAME'] ?? '';
        $this->mysqli = DB::pdo();
        $this->mysqli->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->mysqli->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);

        $driver = (string) $this->mysqli->getAttribute(PDO::ATTR_DRIVER_NAME);
        $grammar = self::grammarFor($driver);
        $connection = $this->mysqli;

        $this->mysqli2 = new Builder($grammar, function ($query, $queryString, $queryParameters) use ($connection) {
            $statement = $connection->prepare($queryString);
            $statement->execute($queryParameters);

            if ($query instanceof \ClanCats\Hydrahon\Query\Sql\FetchableInterface) {
                return $statement->fetchAll(PDO::FETCH_OBJ);
            }

            if ($query instanceof \ClanCats\Hydrahon\Query\Sql\Insert) {
                return $connection->lastInsertId();
            }

            return null;
        });
    }

    private static function grammarFor(string $driver): string
    {
        if ($driver === 'mysql') {
            return 'mysql';
        }

        if ($driver !== 'sqlite') {
            throw new RuntimeException('Crud does not support the configured database driver.');
        }

        if (!self::$sqliteGrammarRegistered) {
            Builder::extend(
                'app_sqlite_compatible',
                \ClanCats\Hydrahon\Query\Sql::class,
                SqliteCompatibleTranslator::class
            );
            self::$sqliteGrammarRegistered = true;
        }

        return 'app_sqlite_compatible';
    }

    public static function idupin()
    {
        if (self::$_instance === null) {
            self::$_instance = new self;
        }

        return self::$_instance;
    }
    public static function table($tb)
    {
        if (self::$_instance === null) {
            self::$_instance = new self;
        }
        return self::$_instance->mysqli2->table($tb);
    }

    public static function mysqli()
    {

        // self::$mysqli = $mysqli;
        //self::$mysqli->prepare($raw);
        //return $this;

    }
    public function raw($raw)
    {
        $this->result = $this->mysqli->query($raw)->fetchAll();
        return $this;
    }

    public function auto($tb)
    {
        if ($this->mysqli->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            return $this->sqliteAuto($tb);
        }

        $tes = $this->raw("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = '" . $this->dbname . "' AND TABLE_NAME = '" . $tb . "'")->result;

        return collect($tes);
    }
    public function getFields($tb)
    {
        $hasil = [];

        if ($this->mysqli->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $quotedTable = self::quoteSqliteIdentifier($tb);
            $tes = $this->mysqli->query("PRAGMA table_info($quotedTable)")->fetchAll(PDO::FETCH_OBJ);

            foreach ($tes as $column) {
                $name = (string) $column->name;
                $declaredType = (string) ($column->type ?? '');
                $dataType = self::sqliteDataType($declaredType);
                $maximumLength = null;

                if (preg_match('/\((\d+)\s*\)/', $declaredType, $matches) === 1) {
                    $maximumLength = (int) $matches[1];
                }

                $hasil[$name] = [
                    'name' => $name,
                    'label' => $name,
                    'type' => Fungsi::$type[$dataType] ?? 'text',
                    'max' => $maximumLength,
                    'val' => null,
                    'red' => '',
                    'input' => true,
                ];
            }

            return collect($hasil);
        }

        $tes = $this->raw("SELECT * FROM information_schema.columns where TABLE_NAME='$tb' and table_schema='$this->dbname'")->result;
        foreach ($tes as $k) {
            $x = [];
            $x['name'] = $k->COLUMN_NAME;
            $x['label'] = $k->COLUMN_COMMENT;
            $x['type'] = Fungsi::$type[$k->DATA_TYPE];
            $x['max'] = $k->CHARACTER_MAXIMUM_LENGTH;

            // $x['pnj'] = 12;
            $x['val'] = null;
            $x['red'] = "";
            $x['input'] = true;
            // $x['up'] = true;
            // $x['tb'] = true;

            $hasil[$k->COLUMN_NAME] = $x;
        }
        return collect($hasil);
    }

    private function sqliteAuto(string $table)
    {
        $tableExists = $this->mysqli->prepare(
            "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?"
        );
        $tableExists->execute([$table]);
        $definition = $tableExists->fetchColumn();

        if (!is_string($definition)) {
            return collect([]);
        }

        if (stripos($definition, 'AUTOINCREMENT') === false) {
            return collect([]);
        }

        $sequenceTableExists = $this->mysqli->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'sqlite_sequence'"
        )->fetchColumn();

        if ($sequenceTableExists === false) {
            return collect([(object) ['AUTO_INCREMENT' => 1]]);
        }

        $sequence = $this->mysqli->prepare(
            'SELECT seq + 1 AS AUTO_INCREMENT FROM sqlite_sequence WHERE name = ?'
        );
        $sequence->execute([$table]);
        $next = $sequence->fetch(PDO::FETCH_OBJ);

        return collect([$next ?: (object) ['AUTO_INCREMENT' => 1]]);
    }

    private static function quoteSqliteIdentifier(string $identifier): string
    {
        if ($identifier === '' || str_contains($identifier, "\0")) {
            throw new RuntimeException('SQLite table name is invalid.');
        }

        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    private static function sqliteDataType(string $declaration): string
    {
        $declaredType = strtolower(trim((string) preg_replace('/\s*\(.*$/', '', $declaration)));
        $aliases = [
            'integer' => 'int',
            'mediumint' => 'int',
            'real' => 'float',
            'double' => 'float',
            'numeric' => 'decimal',
            'boolean' => 'tinyint',
            'bool' => 'tinyint',
            'nchar' => 'char',
            'nvarchar' => 'varchar',
            'clob' => 'text',
            'blob' => 'text',
        ];
        $dataType = $aliases[$declaredType] ?? $declaredType;

        return array_key_exists($dataType, Fungsi::$type) ? $dataType : 'text';
    }
}

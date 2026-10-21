<?php

declare(strict_types=1);

use app\DB;
use Tests\Access\SqliteAuthorizationFixture;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once __DIR__ . '/Access/SqliteAuthorizationFixture.php';

// Every test run using this bootstrap is confined to a synthetic in-memory DB.
foreach ([
    'APP_ENV' => 'testing',
    'DB_DRIVER' => 'sqlite',
    'DB_SQLITE_PATH' => ':memory:',
] as $name => $value) {
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
    putenv($name . '=' . $value);
}

SqliteAuthorizationFixture::install(DB::pdo());

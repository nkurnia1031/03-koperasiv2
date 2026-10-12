<?php
return [
    'paths' => [
        'migrations' => __DIR__ . DIRECTORY_SEPARATOR . 'payroll-27-migrations',
        'seeds' => dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'seeds',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'payroll_test',
        'payroll_test' => [
            'adapter' => 'mysql',
            'host' => 'localhost',
            'name' => 'kjppt_payroll_27e_20261012_01',
            'user' => 'root',
            'pass' => '',
            'port' => '3306',
            'charset' => 'utf8',
        ],
    ],
    'version_order' => 'creation',
];
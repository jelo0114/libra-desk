<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PDO;

abstract class TestCase extends BaseTestCase
{
    protected static bool $testDatabasePrepared = false;

    protected function setUp(): void
    {
        if (! static::$testDatabasePrepared && env('DB_CONNECTION') === 'mysql') {
            $host = env('DB_HOST', '127.0.0.1');
            $port = env('DB_PORT', '3306');
            $database = env('DB_DATABASE', 'libra_desk_test');
            $username = env('DB_USERNAME', 'root');
            $password = env('DB_PASSWORD', '');

            $pdo = new PDO("mysql:host={$host};port={$port}", $username, $password);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            static::$testDatabasePrepared = true;
        }

        parent::setUp();
    }
}

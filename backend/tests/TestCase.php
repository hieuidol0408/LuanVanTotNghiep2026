<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    private static bool $autoIncrementGuardRegistered = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$autoIncrementGuardRegistered && app()->environment('testing')) {
            self::$autoIncrementGuardRegistered = true;

            $dbConfig = config('database.connections.' . config('database.default'), []);
            register_shutdown_function(static function () use ($dbConfig): void {
                if (($dbConfig['driver'] ?? null) !== 'mysql') {
                    return;
                }

                try {
                    $dsn = sprintf(
                        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                        $dbConfig['host'] ?? '127.0.0.1',
                        $dbConfig['port'] ?? '3306',
                        $dbConfig['database'] ?? ''
                    );
                    $pdo = new \PDO($dsn, $dbConfig['username'] ?? '', $dbConfig['password'] ?? '', [
                        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    ]);

                    $stmt = $pdo->prepare('
                        SELECT TABLE_NAME
                        FROM information_schema.TABLES
                        WHERE TABLE_SCHEMA = ? AND AUTO_INCREMENT IS NOT NULL
                    ');
                    $stmt->execute([$dbConfig['database'] ?? '']);
                    foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $table) {
                        $pdo->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
                    }
                } catch (\Throwable) {
                    // Ignore cleanup failures at shutdown
                }
            });
        }
    }
}

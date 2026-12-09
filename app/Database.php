<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $db = app_config()['db'] ?? null;
        if (!is_array($db) || ($db['name'] ?? '') === '' || ($db['user'] ?? '') === '') {
            throw new RuntimeException('db_not_configured');
        }
        self::$pdo = self::connect($db);

        return self::$pdo;
    }

    /** @param array<string, mixed> $db */
    public static function connect(array $db): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) ($db['host'] ?? 'localhost'),
            (int) ($db['port'] ?? 3306),
            (string) ($db['name'] ?? ''),
            (string) ($db['charset'] ?? 'utf8mb4')
        );
        try {
            $pdo = new PDO($dsn, (string) ($db['user'] ?? ''), (string) ($db['pass'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            app_log('db connect: ' . $e->getMessage());
            throw new RuntimeException('db_connect_failed', 0, $e);
        }
        $pdo->exec("SET time_zone = '+09:00'");

        return $pdo;
    }
}

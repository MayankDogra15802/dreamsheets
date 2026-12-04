<?php
/**
 * DreamSheets - Database Connection (PDO)
 * Supports SQLite (instant zero-configuration local database) 
 * and MySQL (production / XAMPP / MariaDB).
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;
    private static ?string $connectionError = null;
    private static string $driver = 'sqlite';

    public static function getConnection(): ?PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $connectionType = strtolower(env('DB_CONNECTION', 'sqlite'));

        // 1. If configured for SQLite (or fallback)
        if ($connectionType === 'sqlite') {
            return self::connectSqlite();
        }

        // 2. Try MySQL if connectionType is mysql
        $host = env('DB_HOST', '127.0.0.1');
        $port = (int)env('DB_PORT', 3306);
        $dbname = env('DB_DATABASE', 'dreamsheets');
        $username = env('DB_USERNAME', 'root');
        $password = env('DB_PASSWORD', '');

        // Fast non-blocking socket check
        $fp = @fsockopen($host, $port, $errno, $errstr, 0.15);
        if ($fp) {
            fclose($fp);
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 1,
            ];
            if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
                $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            }

            try {
                self::$instance = new PDO($dsn, $username, $password, $options);
                self::$connectionError = null;
                self::$driver = 'mysql';
                return self::$instance;
            } catch (\Throwable $e) {
                // If MySQL failed, fallback to SQLite
            }
        }

        // Auto-fallback to SQLite so the site ALWAYS has a working database
        return self::connectSqlite();
    }

    private static function connectSqlite(): ?PDO {
        $sqliteFile = dirname(__DIR__) . '/database/dreamsheets.sqlite';
        if (!file_exists($sqliteFile)) {
            // Auto initialize if needed
            $initScript = dirname(__DIR__) . '/database/init_sqlite.php';
            if (file_exists($initScript)) {
                @include_once $initScript;
            }
        }

        try {
            self::$instance = new PDO("sqlite:" . $sqliteFile, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            self::$connectionError = null;
            self::$driver = 'sqlite';
            return self::$instance;
        } catch (\Throwable $e) {
            self::$connectionError = "SQLite connection error: " . $e->getMessage();
            return null;
        }
    }

    public static function isConnected(): bool {
        return self::getConnection() !== null;
    }

    public static function getDriver(): string {
        return self::$driver;
    }

    public static function getError(): ?string {
        if (self::$instance === null) {
            self::getConnection();
        }
        return self::$connectionError;
    }
}

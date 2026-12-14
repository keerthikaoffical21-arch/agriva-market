<?php
namespace Agriva\Core;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            if (getenv('DB_SSL') === 'true') {
                foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem'] as $caFile) {
                    if (file_exists($caFile)) {
                        $options[PDO::MYSQL_ATTR_SSL_CA] = $caFile;
                        break;
                    }
                }
                if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }
            }

            try {
                if (getenv('FORCE_SQLITE_DEMO') === '1') {
                    throw new PDOException('Forced SQLite demo mode.');
                }
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                self::ensureSchemaIfEmpty(self::$instance);
            } catch (PDOException $e) {
                $hasExplicitCloudDb = getenv('DB_HOST') !== false && getenv('DB_HOST') !== '' && getenv('DB_HOST') !== '127.0.0.1';
                if (!$hasExplicitCloudDb && extension_loaded('pdo_sqlite')) {
                    $sqlitePath = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'agriva_cloud_demo.sqlite';
                    self::$instance = new SqliteCompatPdo($sqlitePath);
                    return self::$instance;
                }
                // In production, log error. For dev, return clean message.
                error_log("Database Connection Error: " . $e->getMessage());
                throw new \Exception("Database connection error: " . $e->getMessage());
            }
        }

        return self::$instance;
    }

    public static function beginTransaction(): bool {
        return self::getConnection()->beginTransaction();
    }

    public static function commit(): bool {
        return self::getConnection()->commit();
    }

    public static function rollBack(): bool {
        return self::getConnection()->rollBack();
    }

    public static function lastInsertId(): string {
        return self::getConnection()->lastInsertId();
    }

    /**
     * Auto-import schema.sql & seed.sql once if connected to an empty cloud MySQL database.
     */
    private static function ensureSchemaIfEmpty(PDO $pdo): void {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        if (DB_HOST === '127.0.0.1' && !getenv('VERCEL')) {
            return;
        }

        try {
            $hasUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
            if ($hasUsers) return;

            $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
            foreach ([$root . '/database/schema.sql', $root . '/database/seed.sql'] as $sqlFile) {
                if (!file_exists($sqlFile)) continue;
                $sql = file_get_contents($sqlFile);
                $statements = array_filter(array_map('trim', explode(';', $sql)));
                foreach ($statements as $rawStmt) {
                    $stmt = preg_replace('!/\*.*?\*/!s', '', $rawStmt);
                    $stmt = preg_replace('/^[\t ]*(--|#)[^\r\n]*/m', '', $stmt);
                    $stmt = trim($stmt);
                    if ($stmt !== '') {
                        $pdo->exec($stmt);
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("Auto Schema Init Error: " . $e->getMessage());
        }
    }
}

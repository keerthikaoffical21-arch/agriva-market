<?php
namespace Agriva\Core;

use PDO;
use PDOStatement;

/**
 * Drop-in SQLite PDO wrapper that translates AGRIVA's MySQL queries for zero-config cloud/demo environments.
 */
class SqliteCompatPdo extends PDO {
    public function __construct(string $sqlitePath) {
        parent::__construct('sqlite:' . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);

        $this->exec('PRAGMA foreign_keys = OFF;');
        $this->sqliteCreateFunction('NOW', fn() => date('Y-m-d H:i:s'), 0);
        $this->sqliteCreateFunction('CURDATE', fn() => date('Y-m-d'), 0);
        $this->sqliteCreateFunction('GREATEST', fn(...$args) => empty($args) ? 0 : max($args));

        $this->ensureInitialized();
    }

    public function prepare(string $query, array $options = []): PDOStatement|false {
        return parent::prepare($this->translateSql($query), $options);
    }

    public function exec(string $statement): int|false {
        return parent::exec($this->translateSql($statement));
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        $translated = $this->translateSql($query);
        if ($fetchMode === null) {
            return parent::query($translated);
        }
        return parent::query($translated, $fetchMode, ...$fetchModeArgs);
    }

    private function translateSql(string $sql): string {
        // Strip row locks not supported by SQLite
        $sql = preg_replace('/\bFOR\s+UPDATE\b/i', '', $sql);

        // INSERT IGNORE -> INSERT OR IGNORE
        $sql = preg_replace('/\bINSERT\s+IGNORE\s+INTO\b/i', 'INSERT OR IGNORE INTO', $sql);

        // DATE_ADD / DATE_SUB relative to NOW()
        $sql = preg_replace_callback(
            '/DATE_ADD\s*\(\s*NOW\s*\(\s*\)\s*,\s*INTERVAL\s+(\d+)\s+(HOUR|MINUTE|DAY)\s*\)/i',
            fn($m) => "DATETIME('now', '+" . $m[1] . " " . strtolower($m[2]) . "s')",
            $sql
        );
        $sql = preg_replace_callback(
            '/DATE_SUB\s*\(\s*NOW\s*\(\s*\)\s*,\s*INTERVAL\s+(\d+)\s+(HOUR|MINUTE|DAY)\s*\)/i',
            fn($m) => "DATETIME('now', '-" . $m[1] . " " . strtolower($m[2]) . "s')",
            $sql
        );

        // ON DUPLICATE KEY UPDATE -> SQLite ON CONFLICT(...) DO UPDATE SET
        if (stripos($sql, 'ON DUPLICATE KEY UPDATE') !== false) {
            $conflictCols = 'id';
            if (stripos($sql, 'system_settings') !== false) {
                $conflictCols = 'setting_key';
            } elseif (stripos($sql, 'product_daily_availability') !== false) {
                $conflictCols = 'product_id, availability_date';
            }
            $sql = preg_replace('/\bVALUES\s*\(\s*([a-zA-Z0-9_]+)\s*\)/i', 'excluded.$1', $sql);
            $sql = preg_replace('/\bON\s+DUPLICATE\s+KEY\s+UPDATE\b/i', "ON CONFLICT($conflictCols) DO UPDATE SET", $sql);
        }

        return $sql;
    }

    private function ensureInitialized(): void {
        $hasUsers = parent::query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
        if ($hasUsers) {
            return;
        }

        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        $schemaPath = $root . '/database/schema.sql';
        $seedPath = $root . '/database/seed.sql';

        if (file_exists($schemaPath)) {
            $schemaSql = $this->convertSchemaToSqlite(file_get_contents($schemaPath));
            foreach ($this->splitStatements($schemaSql) as $stmt) {
                parent::exec($stmt);
            }
        }

        if (file_exists($seedPath)) {
            $seedSql = $this->translateSql(file_get_contents($seedPath));
            foreach ($this->splitStatements($seedSql) as $stmt) {
                parent::exec($stmt);
            }
        }
    }

    private function convertSchemaToSqlite(string $sql): string {
        $sql = preg_replace('/SET\s+FOREIGN_KEY_CHECKS\s*=\s*\d+\s*;/i', '', $sql);
        $sql = preg_replace('/\bINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        $sql = preg_replace('/\bENUM\s*\([^)]*\)/i', 'TEXT', $sql);
        $sql = preg_replace('/\bBOOLEAN\b/i', 'INTEGER', $sql);
        $sql = preg_replace('/\bDEFAULT\s+TRUE\b/i', 'DEFAULT 1', $sql);
        $sql = preg_replace('/\bDEFAULT\s+FALSE\b/i', 'DEFAULT 0', $sql);
        $sql = preg_replace('/\bON\s+UPDATE\s+CURRENT_TIMESTAMP\b/i', '', $sql);
        $sql = preg_replace('/\bDECIMAL\s*\(\s*\d+\s*,\s*\d+\s*\)/i', 'REAL', $sql);
        $sql = preg_replace('/\bDATETIME\b/i', 'TEXT', $sql);
        $sql = preg_replace('/\bTIMESTAMP\b/i', 'TEXT', $sql);
        $sql = preg_replace('/\bJSON\b/i', 'TEXT', $sql);
        $sql = preg_replace('/\bUNIQUE\s+KEY\s+[a-zA-Z0-9_]+\s*\(([^)]+)\)/i', 'UNIQUE ($1)', $sql);
        $sql = preg_replace('/\)\s*ENGINE\s*=\s*InnoDB[^;]*;/i', ');', $sql);
        return $sql;
    }

    private function splitStatements(string $sql): array {
        $sql = preg_replace('/^[\t ]*(--|#)[^\r\n]*/m', '', $sql);
        $sql = preg_replace('!/\*.*?\*/!s', '', $sql);
        $sql = preg_replace('/SET\s+FOREIGN_KEY_CHECKS\s*=\s*\d+\s*;/i', '', $sql);

        $stmts = [];
        $current = '';
        $inQuote = false;
        $quoteChar = '';
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($inQuote) {
                $current .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $current .= $sql[++$i];
                } elseif ($ch === $quoteChar) {
                    if ($i + 1 < $len && $sql[$i + 1] === $quoteChar) {
                        $current .= $sql[++$i];
                    } else {
                        $inQuote = false;
                    }
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $inQuote = true;
                    $quoteChar = $ch;
                    $current .= $ch;
                } elseif ($ch === ';') {
                    $trimmed = trim($current);
                    if ($trimmed !== '') {
                        $stmts[] = $trimmed;
                    }
                    $current = '';
                } else {
                    $current .= $ch;
                }
            }
        }
        $trimmed = trim($current);
        if ($trimmed !== '') {
            $stmts[] = $trimmed;
        }
        return $stmts;
    }
}

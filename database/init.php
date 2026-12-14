<?php
/**
 * AGRIVA Database Setup & Migration Script
 */

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = 'agriva_db';

echo "=== AGRIVA Database Initialization ===\n";

try {
    // Step 1: Connect to MySQL server without selecting database
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "[✓] Connected to MySQL Server.\n";

    // Step 2: Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    echo "[✓] Database `$dbname` ensured.\n";

    // Step 3: Connect to the specific database
    $pdo->exec("USE `$dbname`;");

    // Step 4: Import schema.sql statement by statement
    $schemaFile = __DIR__ . '/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("schema.sql not found at $schemaFile");
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $schemaSql = file_get_contents($schemaFile);
    $schemaStatements = array_filter(array_map('trim', explode(';', $schemaSql)));
    foreach ($schemaStatements as $index => $rawStmt) {
        // Strip SQL comments
        $stmt = preg_replace('!/\*.*?\*/!s', '', $rawStmt);
        $stmt = preg_replace('/^[\t ]*(--|#)[^\r\n]*/m', '', $stmt);
        $stmt = trim($stmt);
        if (empty($stmt)) continue;

        try {
            $pdo->exec($stmt);
        } catch (PDOException $ex) {
            echo "[!] Failed at schema statement #" . ($index + 1) . ":\n" . substr($stmt, 0, 120) . "...\n";
            echo "Error: " . $ex->getMessage() . "\n";
            throw $ex;
        }
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "[✓] Schema imported successfully.\n";

    // Step 5: Import seed.sql statement by statement
    $seedFile = __DIR__ . '/seed.sql';
    if (!file_exists($seedFile)) {
        throw new Exception("seed.sql not found at $seedFile");
    }
    $seedSql = file_get_contents($seedFile);
    $statements = array_filter(array_map('trim', explode(';', $seedSql)));
    foreach ($statements as $index => $rawStmt) {
        $stmt = preg_replace('!/\*.*?\*/!s', '', $rawStmt);
        $stmt = preg_replace('/^[\t ]*(--|#)[^\r\n]*/m', '', $stmt);
        $stmt = trim($stmt);
        if (empty($stmt)) continue;

        try {
            $pdo->exec($stmt);
        } catch (PDOException $ex) {
            echo "[!] Failed at seed statement #" . ($index + 1) . ":\n" . substr($stmt, 0, 120) . "...\n";
            echo "Error: " . $ex->getMessage() . "\n";
            throw $ex;
        }
    }
    echo "[✓] Seed data imported successfully.\n";

    // Verification check
    $stmt = $pdo->query("SELECT COUNT(*) FROM users;");
    $userCount = $stmt->fetchColumn();
    $stmt = $pdo->query("SELECT COUNT(*) FROM products;");
    $productCount = $stmt->fetchColumn();

    echo "=== Setup Complete! Users: $userCount | Products: $productCount ===\n";

} catch (PDOException $e) {
    echo "[✗] Database Error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "[✗] Error: " . $e->getMessage() . "\n";
    exit(1);
}

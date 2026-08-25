<?php
/**
 * ParkSense Database Configuration
 * PDO Database Connection
 */

// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'parksense');
define('DB_USER', 'root');
define('DB_PASS', '');

// Error Reporting (Disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create PDO Connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

/**
 * Get Database Connection
 * @return PDO
 */
function getDB() {
    global $pdo;
    return $pdo;
}

/**
 * Execute Query and Fetch All
 * @param string $query
 * @param array $params
 * @return array
 */
function fetchAll($query, $params = []) {
    try {
        $stmt = getDB()->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Execute Query and Fetch One
 * @param string $query
 * @param array $params
 * @return array|false
 */
function fetchOne($query, $params = []) {
    try {
        $stmt = getDB()->prepare($query);
        $stmt->execute($params);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Execute Query (INSERT, UPDATE, DELETE)
 * @param string $query
 * @param array $params
 * @return bool
 */
function execute($query, $params = []) {
    try {
        $stmt = getDB()->prepare($query);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get Last Insert ID
 * @return string
 */
function lastInsertId() {
    return getDB()->lastInsertId();
}

/**
 * Begin Transaction
 */
function beginTransaction() {
    return getDB()->beginTransaction();
}

/**
 * Commit Transaction
 */
function commit() {
    return getDB()->commit();
}

/**
 * Rollback Transaction
 */
function rollback() {
    return getDB()->rollBack();
}

<?php
/**
 * NexAI Database Configuration & PDO Connection Factory
 *
 * Uses optional config/config.local.php if present (gitignored) so production
 * credentials are never committed to GitHub. Defaults to XAMPP local setup
 * with automatic port detection (3307 / 3306).
 */

$localConfigFile = __DIR__ . '/config.local.php';
if (file_exists($localConfigFile)) {
    require_once $localConfigFile;
}

if (!defined('DB_HOST'))    define('DB_HOST', '127.0.0.1');
if (!defined('DB_NAME'))    define('DB_NAME', 'nexai_database');
if (!defined('DB_USER'))    define('DB_USER', 'root');
if (!defined('DB_PASS'))    define('DB_PASS', '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance for nexai_database.
 */
function get_db_connection(bool $selectDb = true): PDO
{
    static $connections = [];
    $key = $selectDb ? 'db' : 'server';

    if (isset($connections[$key]) && $connections[$key] instanceof PDO) {
        return $connections[$key];
    }

    $ports = [3307, 3306];
    if (defined('DB_PORT') && DB_PORT) {
        array_unshift($ports, (int) DB_PORT);
        $ports = array_values(array_unique($ports));
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    $lastException = null;
    $pdo = null;

    foreach ($ports as $port) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . $port . ';charset=' . DB_CHARSET;
            if ($selectDb) {
                $dsn .= ';dbname=' . DB_NAME;
            }
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            break;
        } catch (PDOException $e) {
            $lastException = $e;
        }
    }

    if (!$pdo) {
        error_log('NexAI DB Connection Error: ' . ($lastException ? $lastException->getMessage() : 'Unknown'));
        throw new PDOException('Unable to connect to the NexAI database. Please ensure MySQL is running.');
    }

    $connections[$key] = $pdo;
    return $pdo;
}

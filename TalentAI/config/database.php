<?php
/**
 * Database Connection (PDO)
 * Connects to talentai_database using prepared statements and exception mode.
 */

require_once __DIR__ . '/config.php';

function get_db_connection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $ports = array_unique([DB_PORT, DB_FALLBACK_PORT]);
    $lastException = null;

    foreach ($ports as $port) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            $port,
            DB_NAME,
            DB_CHARSET
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        } catch (PDOException $e) {
            $lastException = $e;
        }
    }

    error_log('Database connection failed: ' . ($lastException ? $lastException->getMessage() : 'Unknown error'));
    http_response_code(500);
    exit('Database connection unavailable. Please ensure MySQL/MariaDB is running and talentai_database is imported.');
}

$pdo = get_db_connection();

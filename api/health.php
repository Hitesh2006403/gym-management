<?php
/**
 * Health check endpoint to verify PHP + PDO + Aiven MySQL connectivity & schema.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

try {
    $pdo = get_db();
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $userCount = in_array('users', $tables, true)
        ? (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()
        : 0;

    json_success([
        'mysql_version' => $version,
        'tables_count'  => count($tables),
        'users_count'   => $userCount,
        'ssl_ca_set'    => (getenv('GYM_DB_SSL_CA') ?: '') !== '',
        'ssl_ca_exists' => (getenv('GYM_DB_SSL_CA') ?: '') !== '' && file_exists((string) getenv('GYM_DB_SSL_CA')),
        'uri_set'       => (getenv('GYM_DB_URI') ?: getenv('DATABASE_URL') ?: '') !== '',
    ], 'Database connection healthy.');
} catch (Throwable $e) {
    json_error('Database connection failed: ' . $e->getMessage(), 500);
}

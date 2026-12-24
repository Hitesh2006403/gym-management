<?php
/**
 * Database connection configuration using PHP PDO (MySQL).
 *
 * Supports:
 * 1. Aiven.io / Cloud MySQL via GYM_DB_URI (or DATABASE_URL) + optional GYM_DB_SSL_CA (ca.pem)
 * 2. Individual env vars: GYM_DB_HOST, GYM_DB_PORT, GYM_DB_NAME, GYM_DB_USER, GYM_DB_PASS, GYM_DB_SOCKET
 * 3. Default local XAMPP credentials (127.0.0.1:3306, root, empty password, gym_management_db)
 */

declare(strict_types=1);

function env_val(string $key, string $default = ''): string
{
    $v = getenv($key);
    if ($v !== false && $v !== '') {
        return (string) $v;
    }
    if (!empty($_ENV[$key])) {
        return (string) $_ENV[$key];
    }
    if (!empty($_SERVER[$key])) {
        return (string) $_SERVER[$key];
    }
    return $default;
}

function get_db(): PDO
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

    $uri = env_val('GYM_DB_URI') ?: env_val('DATABASE_URL');
    if ($uri !== '') {
        $parts  = parse_url($uri);
        $host   = $parts['host'] ?? '127.0.0.1';
        $port   = (string) ($parts['port'] ?? '3306');
        $dbname = ltrim($parts['path'] ?? '/defaultdb', '/');
        $user   = urldecode($parts['user'] ?? 'avnadmin');
        $pass   = urldecode($parts['pass'] ?? '');
        $dsn    = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    } else {
        $host   = env_val('GYM_DB_HOST', '127.0.0.1');
        $port   = env_val('GYM_DB_PORT', '3306');
        $dbname = env_val('GYM_DB_NAME', 'gym_management_db');
        $user   = env_val('GYM_DB_USER', 'root');
        $pass   = env_val('GYM_DB_PASS', '');
        $socket = env_val('GYM_DB_SOCKET', '');

        if ($socket !== '') {
            $dsn = "mysql:unix_socket={$socket};dbname={$dbname};charset=utf8mb4";
        } else {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        }
    }

    // SSL/TLS support for managed MySQL (e.g., Aiven.io ca.pem)
    $sslCa = env_val('GYM_DB_SSL_CA');
    if ($sslCa !== '' && file_exists($sslCa)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

<?php
/**
 * Entry point: bypasses login page and opens the Admin Dashboard directly.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    try {
        auto_login_role('admin');
    } catch (Throwable $e) {
        $uri = env_val('GYM_DB_URI') ?: env_val('DATABASE_URL');
        $parts = $uri !== '' ? parse_url($uri) : [];
        $dbgHost = $parts['host'] ?? env_val('GYM_DB_HOST', '127.0.0.1');
        $dbgPort = (string) ($parts['port'] ?? env_val('GYM_DB_PORT', '3306'));
        $dbgSsl  = env_val('GYM_DB_SSL_CA');
        http_response_code(500);
        echo '<div style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:24px;border:1px solid #fecaca;background:#fee2e2;color:#991b1b;border-radius:10px;">';
        echo '<h2 style="margin-top:0;">Database Connection Error</h2>';
        echo '<p>' . e($e->getMessage()) . '</p>';
        echo '<hr style="border:none;border-top:1px solid #fca5a5;margin:14px 0;">';
        echo '<div style="font-size:13px;"><strong>Target Host:</strong> ' . e($dbgHost) . ' &nbsp;|&nbsp; <strong>Port:</strong> ' . e($dbgPort) . '<br>';
        echo '<strong>GYM_DB_URI set:</strong> ' . ($uri !== '' ? 'Yes' : 'No') . ' &nbsp;|&nbsp; <strong>SSL CA exists:</strong> ' . ($dbgSsl !== '' && file_exists($dbgSsl) ? 'Yes' : 'No') . '</div>';
        echo '</div>';
        exit;
    }
}

$user = current_user();
header('Location: ' . base_url(ltrim(role_home_url($user['role']), '/')));
exit;

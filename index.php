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
        http_response_code(500);
        echo '<div style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:24px;border:1px solid #fecaca;background:#fee2e2;color:#991b1b;border-radius:10px;">';
        echo '<h2 style="margin-top:0;">Database Connection Error</h2>';
        echo '<p>' . e($e->getMessage()) . '</p>';
        echo '</div>';
        exit;
    }
}

$user = current_user();
header('Location: ' . base_url(ltrim(role_home_url($user['role']), '/')));
exit;

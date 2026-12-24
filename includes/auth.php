<?php
/**
 * Session management, authentication, role-based access control, and CSRF protection.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $postToken   = $_POST['csrf_token'] ?? '';
    $token = $headerToken !== '' ? $headerToken : $postToken;

    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $token)) {
        json_error('Invalid or expired security token. Please refresh the page.', 403);
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']['user_id']);
}

function role_home_url(string $role): string
{
    return match ($role) {
        'admin'   => '/admin/dashboard.php',
        'trainer' => '/trainer/dashboard.php',
        'member'  => '/member/portal.php',
        default   => '/index.php',
    };
}

/**
 * Compute base URL path relative to document root so app works both at `/` and `/subfolder/`.
 */
function base_url(string $path = ''): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    // Normalize if called from /admin/*, /member/*, /trainer/*, /api/*
    $base = preg_replace('#/(admin|member|trainer|api)$#', '', rtrim($scriptDir, '/'));
    if ($base === '/') {
        $base = '';
    }
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return $base;
    }
    return $base . '/' . $cleanPath;
}

/**
 * Guard for HTML pages: redirects to login or role home if unauthorized.
 */
function require_page_role(array|string $allowedRoles): array
{
    $allowed = (array) $allowedRoles;
    if (!is_logged_in()) {
        header('Location: ' . base_url('index.php'));
        exit;
    }
    $user = current_user();
    if (!in_array($user['role'], $allowed, true)) {
        header('Location: ' . base_url(ltrim(role_home_url($user['role']), '/')));
        exit;
    }
    return $user;
}

/**
 * Guard for JSON API endpoints: returns 401/403 JSON if unauthorized.
 */
function require_api_role(array|string $allowedRoles): array
{
    $allowed = (array) $allowedRoles;
    if (!is_logged_in()) {
        json_error('Authentication required.', 401);
    }
    $user = current_user();
    if (!in_array($user['role'], $allowed, true)) {
        json_error('Access denied. Insufficient permissions.', 403);
    }
    return $user;
}

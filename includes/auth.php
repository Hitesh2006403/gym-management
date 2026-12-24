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
 * Automatically sign in as the first active user for a given role.
 */
function auto_login_role(string $role): array
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.username, u.email, u.role, u.member_id, u.trainer_id, u.is_active,
                COALESCE(m.full_name, t.full_name, u.username) AS display_name
         FROM users u
         LEFT JOIN members m ON m.member_id = u.member_id
         LEFT JOIN trainers t ON t.trainer_id = u.trainer_id
         WHERE u.role = ? AND u.is_active = 1
         ORDER BY u.user_id ASC
         LIMIT 1'
    );
    $stmt->execute([$role]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new RuntimeException("No active {$role} account found in database.");
    }

    $_SESSION['user'] = [
        'user_id'      => (int) $user['user_id'],
        'username'     => $user['username'],
        'email'        => $user['email'],
        'role'         => $user['role'],
        'member_id'    => $user['member_id'] !== null ? (int) $user['member_id'] : null,
        'trainer_id'   => $user['trainer_id'] !== null ? (int) $user['trainer_id'] : null,
        'display_name' => $user['display_name'],
    ];

    return $_SESSION['user'];
}

/**
 * Guard for HTML pages: auto-authenticates into the requested role if not signed in.
 */
function require_page_role(array|string $allowedRoles): array
{
    $allowed = (array) $allowedRoles;
    if (!is_logged_in()) {
        return auto_login_role($allowed[0]);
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

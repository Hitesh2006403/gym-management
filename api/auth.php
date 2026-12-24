<?php
/**
 * Authentication API endpoint (login / logout).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'login') {
    verify_csrf();
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($identity === '' || $password === '') {
        json_error('Email/username and password are required.', 422);
    }

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare(
            'SELECT u.user_id, u.username, u.email, u.password_hash, u.role, u.member_id, u.trainer_id, u.is_active,
                    COALESCE(m.full_name, t.full_name, u.username) AS display_name
             FROM users u
             LEFT JOIN members m ON m.member_id = u.member_id
             LEFT JOIN trainers t ON t.trainer_id = u.trainer_id
             WHERE u.username = ? OR u.email = ?
             LIMIT 1'
        );
        $stmt->execute([$identity, $identity]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        json_error('Database error: ' . $e->getMessage(), 500);
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_error('Invalid username/email or password.', 401);
    }

    if ((int) $user['is_active'] !== 1) {
        json_error('Your account is deactivated. Please contact gym admin.', 403);
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'user_id'      => (int) $user['user_id'],
        'username'     => $user['username'],
        'email'        => $user['email'],
        'role'         => $user['role'],
        'member_id'    => $user['member_id'] !== null ? (int) $user['member_id'] : null,
        'trainer_id'   => $user['trainer_id'] !== null ? (int) $user['trainer_id'] : null,
        'display_name' => $user['display_name'],
    ];

    $redirect = base_url(ltrim(role_home_url($user['role']), '/'));
    json_success(['redirect' => $redirect, 'role' => $user['role']], 'Login successful.');
}

if ($method === 'POST' && $action === 'guest_login') {
    verify_csrf();
    $role = trim((string) ($_POST['role'] ?? ''));
    if (!in_array($role, ['admin', 'trainer', 'member'], true)) {
        json_error('Invalid guest role.', 422);
    }

    try {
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
    } catch (Throwable $e) {
        json_error('Database error: ' . $e->getMessage(), 500);
    }

    if (!$user) {
        json_error("No active {$role} account found in database.", 404);
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'user_id'      => (int) $user['user_id'],
        'username'     => $user['username'],
        'email'        => $user['email'],
        'role'         => $user['role'],
        'member_id'    => $user['member_id'] !== null ? (int) $user['member_id'] : null,
        'trainer_id'   => $user['trainer_id'] !== null ? (int) $user['trainer_id'] : null,
        'display_name' => $user['display_name'],
    ];

    $redirect = base_url(ltrim(role_home_url($user['role']), '/'));
    json_success(['redirect' => $redirect, 'role' => $user['role']], 'Guest login successful.');
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_success(['redirect' => base_url('index.php')], 'Signed out.');
}

json_error('Invalid auth action.', 400);

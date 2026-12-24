<?php
/**
 * Login Page (Role-aware redirect if already authenticated).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $user = current_user();
    header('Location: ' . base_url(ltrim(role_home_url($user['role']), '/')));
    exit;
}

$csrf = csrf_token();
$base = base_url('');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <meta name="app-base" content="<?= e($base) ?>">
    <title>Sign In — IronPulse Gym Portal</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body class="login-body">
<div class="login-wrapper">
    <div class="login-card">
        <div class="login-brand">
            <div class="brand-logo lg">IP</div>
            <h1>IronPulse Gym</h1>
            <p>Management &amp; Fitness Services Portal</p>
        </div>

        <form id="loginForm" class="stack-form" novalidate>
            <div class="form-group">
                <label for="identity">Email or Username</label>
                <input type="text" id="identity" name="identity" placeholder="e.g. admin@gym.local" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
            </div>
            <div id="loginError" class="alert alert-danger hidden" role="alert"></div>
            <button type="submit" class="btn btn-primary btn-block" id="loginBtn">Sign In</button>
        </form>

        <div class="demo-box">
            <div class="demo-title">One-Click Guest Sign In</div>
            <div class="demo-pills">
                <button type="button" class="demo-pill guest-btn" data-role="admin">
                    <strong>Admin Guest</strong><span>Full Portal</span>
                </button>
                <button type="button" class="demo-pill guest-btn" data-role="trainer">
                    <strong>Trainer Guest</strong><span>Workouts</span>
                </button>
                <button type="button" class="demo-pill guest-btn" data-role="member">
                    <strong>Member Guest</strong><span>My Portal</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(base_url('assets/js/jquery-3.7.1.min.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<script>
$(function () {
    $('.guest-btn').on('click', function () {
        const $btn = $(this);
        const role = $btn.data('role');
        const $err = $('#loginError');

        $err.addClass('hidden').text('');
        $('.guest-btn').prop('disabled', true);
        $btn.find('span').text('Signing in...');

        apiPost('api/auth.php', { action: 'guest_login', role: role })
            .done(function (res) {
                if (res.success && res.data && res.data.redirect) {
                    window.location.href = res.data.redirect;
                }
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Guest login failed. Check database connection.';
                $err.removeClass('hidden').text(msg);
                $('.guest-btn').prop('disabled', false);
                $('[data-role="admin"] span').text('Full Portal');
                $('[data-role="trainer"] span').text('Workouts');
                $('[data-role="member"] span').text('My Portal');
            });
    });

    $('#loginForm').on('submit', function (e) {
        e.preventDefault();
        const identity = $.trim($('#identity').val());
        const password = $('#password').val();
        const $err = $('#loginError');
        const $btn = $('#loginBtn');

        $err.addClass('hidden').text('');
        if (!identity || !password) {
            $err.removeClass('hidden').text('Please enter both email/username and password.');
            return;
        }

        $btn.prop('disabled', true).text('Signing in...');
        apiPost('api/auth.php', { action: 'login', identity, password })
            .done(function (res) {
                if (res.success && res.data && res.data.redirect) {
                    window.location.href = res.data.redirect;
                }
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Login failed. Please check credentials.';
                $err.removeClass('hidden').text(msg);
                $btn.prop('disabled', false).text('Sign In');
            });
    });
});
</script>
</body>
</html>

<?php
/**
 * Shared HTML5 layout helper for Admin, Trainer, and Member portals.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function render_header(string $pageTitle, string $activeNav, array $user): void
{
    $role = $user['role'];
    $base = base_url('');
    $csrf = csrf_token();

    $navItems = [];
    if ($role === 'admin') {
        $navItems = [
            'dashboard'   => ['label' => 'Dashboard',     'href' => base_url('admin/dashboard.php'),   'icon' => '📊'],
            'members'     => ['label' => 'Members',       'href' => base_url('admin/members.php'),     'icon' => '👥'],
            'memberships' => ['label' => 'Memberships',   'href' => base_url('admin/memberships.php'), 'icon' => '🪪'],
            'payments'    => ['label' => 'Payments',      'href' => base_url('admin/payments.php'),    'icon' => '💳'],
            'attendance'  => ['label' => 'Attendance',    'href' => base_url('admin/attendance.php'),  'icon' => '🕒'],
            'trainers'    => ['label' => 'Trainers',      'href' => base_url('admin/trainers.php'),    'icon' => '🏋️'],
            'workouts'    => ['label' => 'Workout Plans', 'href' => base_url('admin/workouts.php'),    'icon' => '📋'],
            'reports'     => ['label' => 'Reports',       'href' => base_url('admin/reports.php'),     'icon' => '📈'],
        ];
    } elseif ($role === 'trainer') {
        $navItems = [
            'trainer_dashboard' => ['label' => 'Trainer Portal', 'href' => base_url('trainer/dashboard.php'), 'icon' => '🏋️'],
        ];
    } else {
        $navItems = [
            'member_portal' => ['label' => 'My Portal', 'href' => base_url('member/portal.php'), 'icon' => '🏃'],
        ];
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <meta name="app-base" content="<?= e($base) ?>">
    <title><?= e($pageTitle) ?> — IronPulse Gym Portal</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body data-role="<?= e($role) ?>">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">IP</div>
            <div>
                <div class="brand-title">IronPulse Gym</div>
                <div class="brand-sub"><?= e(ucfirst($role)) ?> Portal</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($navItems as $key => $item): ?>
                <a href="<?= e($item['href']) ?>" class="nav-link <?= $activeNav === $key ? 'active' : '' ?>">
                    <span class="nav-icon"><?= $item['icon'] ?></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="user-chip">
                <div class="user-avatar"><?= e(strtoupper(substr($user['display_name'] ?? $user['username'], 0, 1))) ?></div>
                <div class="user-meta">
                    <div class="user-name"><?= e($user['display_name'] ?? $user['username']) ?></div>
                    <div class="user-role"><?= e(ucfirst($role)) ?></div>
                </div>
            </div>
            <div style="font-size:11px;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;">Switch Portal</div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;">
                <a href="<?= e(base_url('switch_role.php?role=admin')) ?>" class="btn btn-outline btn-sm" style="padding:5px 4px;font-size:11px;<?= $role === 'admin' ? 'background:#2563eb;border-color:#2563eb;color:#fff;' : '' ?>">Admin</a>
                <a href="<?= e(base_url('switch_role.php?role=trainer')) ?>" class="btn btn-outline btn-sm" style="padding:5px 4px;font-size:11px;<?= $role === 'trainer' ? 'background:#2563eb;border-color:#2563eb;color:#fff;' : '' ?>">Trainer</a>
                <a href="<?= e(base_url('switch_role.php?role=member')) ?>" class="btn btn-outline btn-sm" style="padding:5px 4px;font-size:11px;<?= $role === 'member' ? 'background:#2563eb;border-color:#2563eb;color:#fff;' : '' ?>">Member</a>
            </div>
        </div>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="sidebarToggle" aria-label="Toggle Menu">☰</button>
                <h1 class="page-heading"><?= e($pageTitle) ?></h1>
            </div>
            <div class="topbar-right">
                <span class="badge badge-neutral" id="liveDateBadge"><?= e(date('D, d M Y')) ?></span>
            </div>
        </header>

        <main class="page-content">
<?php
}

function render_footer(array $extraScripts = []): void
{
    ?>
        </main>
    </div>
</div>

<!-- Reusable Modal -->
<div class="modal-backdrop" id="appModal" aria-hidden="true">
    <div class="modal-dialog" role="dialog" aria-modal="true">
        <div class="modal-header">
            <h3 id="appModalTitle">Details</h3>
            <button type="button" class="modal-close" id="appModalClose" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body" id="appModalBody"></div>
    </div>
</div>

<!-- Toast Notification Container -->
<div class="toast-container" id="toastContainer"></div>

<script src="<?= e(base_url('assets/js/jquery-3.7.1.min.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<?php foreach ($extraScripts as $script): ?>
<script src="<?= e(base_url($script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

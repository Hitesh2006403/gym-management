<?php
/**
 * Membership Plans API: list plans and update/create plans in DB (no hard-coded fees).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

if ($method === 'GET') {
    $plans = $pdo->query('SELECT * FROM membership_plans ORDER BY duration_months ASC')->fetchAll();
    json_success(['plans' => $plans]);
}

if ($method === 'POST') {
    verify_csrf();

    $planName = trim((string) ($_POST['plan_name'] ?? ''));
    $duration = (int) ($_POST['duration_months'] ?? 0);
    $fee      = (float) ($_POST['fee'] ?? -1);
    $desc     = trim((string) ($_POST['description'] ?? ''));

    if ($planName === '' || $duration <= 0 || $fee <= 0) {
        json_error('Plan name, positive duration (months), and positive fee are required.', 422);
    }

    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO membership_plans (plan_name, duration_months, fee, description) VALUES (?, ?, ?, ?)');
        $stmt->execute([$planName, $duration, $fee, $desc]);
        json_success(['plan_id' => (int) $pdo->lastInsertId()], 'Membership plan created.', 201);
    }

    if ($action === 'update') {
        $planId = (int) ($_POST['plan_id'] ?? 0);
        if ($planId <= 0) {
            json_error('Valid plan_id is required.', 422);
        }
        $stmt = $pdo->prepare('UPDATE membership_plans SET plan_name = ?, duration_months = ?, fee = ?, description = ? WHERE plan_id = ?');
        $stmt->execute([$planName, $duration, $fee, $desc, $planId]);
        json_success([], 'Membership plan updated.');
    }
}

json_error('Unsupported request.', 400);

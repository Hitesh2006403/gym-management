<?php
/**
 * Membership Management API: list, filter, assign plan, renew plan, update status.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();
sync_expired_memberships($pdo);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

if ($method === 'GET') {
    $status = trim((string) ($_GET['status'] ?? ''));
    $search = trim((string) ($_GET['q'] ?? ''));

    $sql = "SELECT ms.*, m.member_code, m.full_name, m.mobile_no,
                   COALESCE(SUM(p.amount), 0) AS total_paid,
                   GREATEST(0, ms.fee - COALESCE(SUM(p.amount), 0)) AS pending_balance
            FROM memberships ms
            JOIN members m ON m.member_id = ms.member_id
            LEFT JOIN payments p ON p.membership_id = ms.membership_id
            WHERE 1=1";
    $params = [];

    if ($status !== '' && in_array($status, ['Active', 'Expired', 'Pending'], true)) {
        $sql .= " AND ms.status = ?";
        $params[] = $status;
    }
    if ($search !== '') {
        $sql .= " AND (m.full_name LIKE ? OR m.member_code LIKE ? OR ms.plan_type LIKE ?)";
        $like = "%{$search}%";
        array_push($params, $like, $like, $like);
    }

    $sql .= " GROUP BY ms.membership_id ORDER BY ms.membership_id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    json_success(['memberships' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    verify_csrf();

    if ($action === 'assign' || $action === 'renew') {
        $memberId  = (int) ($_POST['member_id'] ?? 0);
        $planId    = (int) ($_POST['plan_id'] ?? 0);
        $startDate = trim((string) ($_POST['start_date'] ?? date('Y-m-d')));
        $status    = trim((string) ($_POST['status'] ?? 'Active'));

        if ($memberId <= 0 || $planId <= 0 || !is_valid_date($startDate)) {
            json_error('Valid member, plan, and start date are required.', 422);
        }
        if (!in_array($status, ['Active', 'Pending'], true)) {
            json_error('Initial status must be Active or Pending.', 422);
        }

        // Verify member exists
        $mChk = $pdo->prepare('SELECT member_id, full_name FROM members WHERE member_id = ?');
        $mChk->execute([$memberId]);
        if (!$mChk->fetch()) {
            json_error('Selected member not found.', 404);
        }

        // Fetch plan from DB (no hard-coded fees or durations)
        $pStmt = $pdo->prepare('SELECT * FROM membership_plans WHERE plan_id = ? AND is_active = 1');
        $pStmt->execute([$planId]);
        $plan = $pStmt->fetch();
        if (!$plan) {
            json_error('Selected membership plan not found.', 404);
        }

        // Server-side expiry calculation
        $expiryDate = calculate_expiry_date($startDate, (int) $plan['duration_months']);
        if ($status === 'Active' && $expiryDate < date('Y-m-d')) {
            $status = 'Expired';
        }

        $stmt = $pdo->prepare(
            'INSERT INTO memberships (member_id, plan_id, plan_type, fee, start_date, expiry_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $memberId,
            (int) $plan['plan_id'],
            $plan['plan_name'],
            $plan['fee'],
            $startDate,
            $expiryDate,
            $status,
        ]);

        json_success([
            'membership_id' => (int) $pdo->lastInsertId(),
            'plan_type'     => $plan['plan_name'],
            'fee'           => (float) $plan['fee'],
            'start_date'    => $startDate,
            'expiry_date'   => $expiryDate,
            'status'        => $status,
        ], "Membership assigned ({$plan['plan_name']}, expires {$expiryDate}).", 201);
    }

    if ($action === 'activate') {
        $membershipId = (int) ($_POST['membership_id'] ?? 0);
        if ($membershipId <= 0) {
            json_error('Valid membership_id is required.', 422);
        }
        $stmt = $pdo->prepare('SELECT expiry_date FROM memberships WHERE membership_id = ?');
        $stmt->execute([$membershipId]);
        $row = $stmt->fetch();
        if (!$row) {
            json_error('Membership not found.', 404);
        }
        $nextStatus = ($row['expiry_date'] < date('Y-m-d')) ? 'Expired' : 'Active';
        $pdo->prepare('UPDATE memberships SET status = ? WHERE membership_id = ?')->execute([$nextStatus, $membershipId]);
        json_success(['status' => $nextStatus], "Membership status updated to {$nextStatus}.");
    }
}

json_error('Unsupported request.', 400);

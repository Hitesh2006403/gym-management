<?php
/**
 * Member Portal API: strictly scoped to the logged-in member's own member_id.
 * Prevents horizontal privilege escalation (accessing other members' records).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_api_role('member');
$memberId = (int) ($user['member_id'] ?? 0);

if ($memberId <= 0) {
    json_error('Member profile not linked to this account.', 403);
}

// Reject any attempt to query a different member_id
if (isset($_GET['member_id']) && (int) $_GET['member_id'] !== $memberId) {
    json_error('Access denied: you can only view your own records.', 403);
}

$pdo = get_db();
sync_expired_memberships($pdo);

$profileStmt = $pdo->prepare('SELECT member_id, member_code, full_name, email, mobile_no, joining_date, fitness_goal, status FROM members WHERE member_id = ?');
$profileStmt->execute([$memberId]);
$profile = $profileStmt->fetch();

$msStmt = $pdo->prepare(
    'SELECT ms.membership_id, ms.plan_type, ms.fee, ms.start_date, ms.expiry_date, ms.status,
            COALESCE(SUM(p.amount), 0) AS total_paid,
            GREATEST(0, ms.fee - COALESCE(SUM(p.amount), 0)) AS pending_balance
     FROM memberships ms
     LEFT JOIN payments p ON p.membership_id = ms.membership_id
     WHERE ms.member_id = ?
     GROUP BY ms.membership_id
     ORDER BY ms.membership_id DESC'
);
$msStmt->execute([$memberId]);

$payStmt = $pdo->prepare(
    'SELECT p.payment_id, p.receipt_no, p.amount, p.method, p.payment_date, p.notes, ms.plan_type
     FROM payments p
     JOIN memberships ms ON ms.membership_id = p.membership_id
     WHERE p.member_id = ?
     ORDER BY p.payment_date DESC, p.payment_id DESC'
);
$payStmt->execute([$memberId]);

$attStmt = $pdo->prepare(
    'SELECT attendance_id, attendance_date, check_in, check_out
     FROM attendance
     WHERE member_id = ?
     ORDER BY attendance_date DESC
     LIMIT 30'
);
$attStmt->execute([$memberId]);

$trStmt = $pdo->prepare(
    "SELECT t.full_name, t.specialization, t.availability, t.mobile_no, ta.assigned_on
     FROM trainer_assignments ta
     JOIN trainers t ON t.trainer_id = ta.trainer_id
     WHERE ta.member_id = ? AND ta.status = 'Active'
     ORDER BY ta.assignment_id DESC LIMIT 1"
);
$trStmt->execute([$memberId]);

$wkStmt = $pdo->prepare(
    "SELECT wp.workout_id, wp.plan_title, wp.exercise_details, wp.schedule, wp.start_date, wp.status, t.full_name AS trainer_name
     FROM workout_plans wp
     JOIN trainers t ON t.trainer_id = wp.trainer_id
     WHERE wp.member_id = ?
     ORDER BY wp.workout_id DESC"
);
$wkStmt->execute([$memberId]);

json_success([
    'profile'     => $profile,
    'memberships' => $msStmt->fetchAll(),
    'payments'    => $payStmt->fetchAll(),
    'attendance'  => $attStmt->fetchAll(),
    'trainer'     => $trStmt->fetch() ?: null,
    'workouts'    => $wkStmt->fetchAll(),
]);

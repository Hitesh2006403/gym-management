<?php
/**
 * Admin Dashboard API: KPI cards, recent registrations, payments, attendance, and alerts.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();
sync_expired_memberships($pdo);

$totalMembers = (int) $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$activeMemberships = (int) $pdo->query("SELECT COUNT(*) FROM memberships WHERE status = 'Active' AND expiry_date >= CURDATE()")->fetchColumn();
$expiredMemberships = (int) $pdo->query("SELECT COUNT(*) FROM memberships WHERE status = 'Expired'")->fetchColumn();
$pendingMemberships = (int) $pdo->query("SELECT COUNT(*) FROM memberships WHERE status = 'Pending'")->fetchColumn();
$totalTrainers = (int) $pdo->query("SELECT COUNT(*) FROM trainers WHERE status = 'Active'")->fetchColumn();
$todayAttendance = (int) $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE()")->fetchColumn();
$monthlyRevenue = (float) $pdo->query(
    "SELECT COALESCE(SUM(amount), 0) FROM payments
     WHERE YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())"
)->fetchColumn();

$recentMembers = $pdo->query(
    "SELECT member_id, member_code, full_name, email, mobile_no, joining_date, status
     FROM members ORDER BY member_id DESC LIMIT 5"
)->fetchAll();

$recentPayments = $pdo->query(
    "SELECT p.payment_id, p.receipt_no, p.amount, p.method, p.payment_date, m.full_name, m.member_code
     FROM payments p
     JOIN members m ON m.member_id = p.member_id
     ORDER BY p.payment_id DESC LIMIT 5"
)->fetchAll();

$todayCheckins = $pdo->query(
    "SELECT a.attendance_id, a.check_in, a.check_out, m.member_code, m.full_name
     FROM attendance a
     JOIN members m ON m.member_id = a.member_id
     WHERE a.attendance_date = CURDATE()
     ORDER BY a.check_in DESC LIMIT 6"
)->fetchAll();

$expiringSoon = $pdo->query(
    "SELECT ms.membership_id, ms.plan_type, ms.expiry_date, ms.status, m.member_id, m.member_code, m.full_name
     FROM memberships ms
     JOIN members m ON m.member_id = ms.member_id
     WHERE (ms.status = 'Active' AND ms.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY))
        OR ms.status = 'Expired'
     ORDER BY ms.expiry_date ASC LIMIT 6"
)->fetchAll();

json_success([
    'stats' => [
        'total_members'       => $totalMembers,
        'active_memberships'  => $activeMemberships,
        'expired_memberships' => $expiredMemberships,
        'pending_memberships' => $pendingMemberships,
        'total_trainers'      => $totalTrainers,
        'today_attendance'    => $todayAttendance,
        'monthly_revenue'     => $monthlyRevenue,
    ],
    'recent_members'  => $recentMembers,
    'recent_payments' => $recentPayments,
    'today_checkins'  => $todayCheckins,
    'alerts'          => $expiringSoon,
]);

<?php
/**
 * Reports and Search API: membership status report, monthly collections, payment history.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();
sync_expired_memberships($pdo);

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$search       = trim((string) ($_GET['q'] ?? ''));

// 1. Membership & Member Report
$msSql = "SELECT ms.membership_id, ms.plan_type, ms.fee, ms.start_date, ms.expiry_date, ms.status,
                 m.member_id, m.member_code, m.full_name, m.mobile_no, m.email,
                 COALESCE(SUM(p.amount), 0) AS total_paid,
                 GREATEST(0, ms.fee - COALESCE(SUM(p.amount), 0)) AS pending_balance
          FROM memberships ms
          JOIN members m ON m.member_id = ms.member_id
          LEFT JOIN payments p ON p.membership_id = ms.membership_id
          WHERE 1=1";
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, ['Active', 'Expired', 'Pending'], true)) {
    $msSql .= " AND ms.status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $msSql .= " AND (m.full_name LIKE ? OR m.member_code LIKE ? OR m.mobile_no LIKE ?)";
    $like = "%{$search}%";
    array_push($params, $like, $like, $like);
}
$msSql .= " GROUP BY ms.membership_id ORDER BY ms.expiry_date ASC";
$msStmt = $pdo->prepare($msSql);
$msStmt->execute($params);

// 2. Monthly Collection Summary
$monthlyCollections = $pdo->query(
    "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month_key,
            DATE_FORMAT(payment_date, '%b %Y') AS month_label,
            COUNT(*) AS transactions_count,
            COALESCE(SUM(amount), 0) AS total_collected
     FROM payments
     GROUP BY DATE_FORMAT(payment_date, '%Y-%m'), DATE_FORMAT(payment_date, '%b %Y')
     ORDER BY month_key DESC
     LIMIT 12"
)->fetchAll();

// 3. Payment Method Breakdown
$methodSummary = $pdo->query(
    "SELECT method, COUNT(*) AS tx_count, COALESCE(SUM(amount), 0) AS total_amount
     FROM payments
     GROUP BY method
     ORDER BY total_amount DESC"
)->fetchAll();

json_success([
    'memberships'         => $msStmt->fetchAll(),
    'monthly_collections' => $monthlyCollections,
    'method_summary'      => $methodSummary,
]);

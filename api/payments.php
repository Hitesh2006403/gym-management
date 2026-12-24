<?php
/**
 * Payment Management API: record payments, enforce balance rules, list receipts.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

if ($method === 'GET') {
    if ($action === 'member_memberships') {
        $memberId = (int) ($_GET['member_id'] ?? 0);
        if ($memberId <= 0) {
            json_error('Valid member_id is required.', 422);
        }
        $stmt = $pdo->prepare(
            'SELECT ms.membership_id, ms.plan_type, ms.fee, ms.start_date, ms.expiry_date, ms.status,
                    COALESCE(SUM(p.amount), 0) AS total_paid,
                    GREATEST(0, ms.fee - COALESCE(SUM(p.amount), 0)) AS pending_balance
             FROM memberships ms
             LEFT JOIN payments p ON p.membership_id = ms.membership_id
             WHERE ms.member_id = ?
             GROUP BY ms.membership_id
             ORDER BY ms.membership_id DESC'
        );
        $stmt->execute([$memberId]);
        json_success(['memberships' => $stmt->fetchAll()]);
    }

    if ($action === 'receipt') {
        $paymentId = (int) ($_GET['payment_id'] ?? 0);
        $stmt = $pdo->prepare(
            'SELECT p.*, m.member_code, m.full_name, m.email, m.mobile_no,
                    ms.plan_type, ms.fee, ms.start_date, ms.expiry_date
             FROM payments p
             JOIN members m ON m.member_id = p.member_id
             JOIN memberships ms ON ms.membership_id = p.membership_id
             WHERE p.payment_id = ?'
        );
        $stmt->execute([$paymentId]);
        $receipt = $stmt->fetch();
        if (!$receipt) {
            json_error('Receipt not found.', 404);
        }
        $bal = get_membership_balance($pdo, (int) $receipt['membership_id']);
        $receipt['total_paid'] = $bal['total_paid'];
        $receipt['pending_balance'] = $bal['pending_balance'];
        json_success(['receipt' => $receipt]);
    }

    // List all payments
    $search = trim((string) ($_GET['q'] ?? ''));
    $sql = "SELECT p.*, m.member_code, m.full_name, ms.plan_type, ms.fee
            FROM payments p
            JOIN members m ON m.member_id = p.member_id
            JOIN memberships ms ON ms.membership_id = p.membership_id
            WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (p.receipt_no LIKE ? OR m.full_name LIKE ? OR m.member_code LIKE ?)";
        $like = "%{$search}%";
        array_push($params, $like, $like, $like);
    }
    $sql .= " ORDER BY p.payment_id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_success(['payments' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'create') {
    verify_csrf();

    $memberId     = (int) ($_POST['member_id'] ?? 0);
    $membershipId = (int) ($_POST['membership_id'] ?? 0);
    $amountRaw    = $_POST['amount'] ?? '';
    $payMethod    = trim((string) ($_POST['method'] ?? 'Cash'));
    $paymentDate  = trim((string) ($_POST['payment_date'] ?? date('Y-m-d')));
    $notes        = trim((string) ($_POST['notes'] ?? ''));

    if ($memberId <= 0 || $membershipId <= 0 || !is_numeric($amountRaw)) {
        json_error('Valid member, membership, and numeric amount are required.', 422);
    }
    $amount = round((float) $amountRaw, 2);
    if ($amount <= 0) {
        json_error('Payment amount must be greater than zero. Negative or zero payments are rejected.', 422);
    }
    if (!in_array($payMethod, ['Cash', 'UPI', 'Card', 'Bank Transfer'], true)) {
        json_error('Invalid payment method.', 422);
    }
    if (!is_valid_date($paymentDate)) {
        json_error('Invalid payment date.', 422);
    }

    // Verify membership belongs to member
    $msStmt = $pdo->prepare('SELECT * FROM memberships WHERE membership_id = ? AND member_id = ?');
    $msStmt->execute([$membershipId, $memberId]);
    $membership = $msStmt->fetch();
    if (!$membership) {
        json_error('Membership record not found for this member.', 404);
    }

    $balance = get_membership_balance($pdo, $membershipId);
    if ($balance['pending_balance'] <= 0) {
        json_error('This membership is already fully paid.', 422);
    }
    if ($amount > $balance['pending_balance']) {
        json_error(
            sprintf('Over-balance payment rejected. Pending balance is ₹%.2f.', $balance['pending_balance']),
            422
        );
    }

    $pdo->beginTransaction();
    try {
        $receiptNo = generate_receipt_no($pdo);
        $ins = $pdo->prepare(
            'INSERT INTO payments (member_id, membership_id, receipt_no, amount, method, payment_date, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$memberId, $membershipId, $receiptNo, $amount, $payMethod, $paymentDate, $notes ?: null]);
        $paymentId = (int) $pdo->lastInsertId();

        // If membership was Pending and valid, activate it upon payment
        if ($membership['status'] === 'Pending' && $membership['expiry_date'] >= date('Y-m-d')) {
            $pdo->prepare("UPDATE memberships SET status = 'Active' WHERE membership_id = ?")->execute([$membershipId]);
        }

        $pdo->commit();
        $newBalance = get_membership_balance($pdo, $membershipId);

        json_success([
            'payment_id'      => $paymentId,
            'receipt_no'      => $receiptNo,
            'amount'          => $amount,
            'total_paid'      => $newBalance['total_paid'],
            'pending_balance' => $newBalance['pending_balance'],
        ], "Payment recorded. Receipt: {$receiptNo}", 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Failed to record payment.', 500);
    }
}

json_error('Unsupported request.', 400);

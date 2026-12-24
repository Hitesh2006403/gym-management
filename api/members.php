<?php
/**
 * Member Management API: list, search, detail, create, update, toggle status.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();
sync_expired_memberships($pdo);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

if ($method === 'GET') {
    if ($action === 'detail') {
        $memberId = (int) ($_GET['member_id'] ?? 0);
        if ($memberId <= 0) {
            json_error('Valid member_id is required.', 422);
        }

        $stmt = $pdo->prepare('SELECT * FROM members WHERE member_id = ?');
        $stmt->execute([$memberId]);
        $member = $stmt->fetch();
        if (!$member) {
            json_error('Member not found.', 404);
        }

        $msStmt = $pdo->prepare(
            'SELECT ms.*, COALESCE(SUM(p.amount), 0) AS total_paid,
                    GREATEST(0, ms.fee - COALESCE(SUM(p.amount), 0)) AS pending_balance
             FROM memberships ms
             LEFT JOIN payments p ON p.membership_id = ms.membership_id
             WHERE ms.member_id = ?
             GROUP BY ms.membership_id
             ORDER BY ms.membership_id DESC'
        );
        $msStmt->execute([$memberId]);

        $payStmt = $pdo->prepare(
            'SELECT p.*, ms.plan_type
             FROM payments p
             JOIN memberships ms ON ms.membership_id = p.membership_id
             WHERE p.member_id = ?
             ORDER BY p.payment_date DESC, p.payment_id DESC'
        );
        $payStmt->execute([$memberId]);

        $attStmt = $pdo->prepare(
            'SELECT * FROM attendance WHERE member_id = ? ORDER BY attendance_date DESC LIMIT 20'
        );
        $attStmt->execute([$memberId]);

        $trStmt = $pdo->prepare(
            "SELECT ta.assignment_id, ta.assigned_on, t.trainer_id, t.full_name, t.specialization, t.mobile_no
             FROM trainer_assignments ta
             JOIN trainers t ON t.trainer_id = ta.trainer_id
             WHERE ta.member_id = ? AND ta.status = 'Active'
             ORDER BY ta.assignment_id DESC LIMIT 1"
        );
        $trStmt->execute([$memberId]);

        $wkStmt = $pdo->prepare(
            "SELECT wp.*, t.full_name AS trainer_name
             FROM workout_plans wp
             JOIN trainers t ON t.trainer_id = wp.trainer_id
             WHERE wp.member_id = ?
             ORDER BY wp.workout_id DESC"
        );
        $wkStmt->execute([$memberId]);

        json_success([
            'member'      => $member,
            'memberships' => $msStmt->fetchAll(),
            'payments'    => $payStmt->fetchAll(),
            'attendance'  => $attStmt->fetchAll(),
            'trainer'     => $trStmt->fetch() ?: null,
            'workouts'    => $wkStmt->fetchAll(),
        ]);
    }

    // List & Search
    $search = trim((string) ($_GET['q'] ?? ''));
    $status = trim((string) ($_GET['status'] ?? ''));

    $sql = "SELECT m.*,
                   (SELECT ms.status FROM memberships ms WHERE ms.member_id = m.member_id ORDER BY ms.membership_id DESC LIMIT 1) AS latest_membership_status,
                   (SELECT ms.plan_type FROM memberships ms WHERE ms.member_id = m.member_id ORDER BY ms.membership_id DESC LIMIT 1) AS latest_plan
            FROM members m
            WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (m.full_name LIKE ? OR m.member_code LIKE ? OR m.email LIKE ? OR m.mobile_no LIKE ?)";
        $like = "%{$search}%";
        array_push($params, $like, $like, $like, $like);
    }
    if ($status !== '' && in_array($status, ['Active', 'Inactive'], true)) {
        $sql .= " AND m.status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY m.member_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_success(['members' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    verify_csrf();

    if ($action === 'create') {
        $fullName    = trim((string) ($_POST['full_name'] ?? ''));
        $email       = trim((string) ($_POST['email'] ?? ''));
        $mobileNo    = trim((string) ($_POST['mobile_no'] ?? ''));
        $joiningDate = trim((string) ($_POST['joining_date'] ?? date('Y-m-d')));
        $fitnessGoal = trim((string) ($_POST['fitness_goal'] ?? ''));
        $password    = (string) ($_POST['password'] ?? 'member123');

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mobileNo === '' || !is_valid_date($joiningDate)) {
            json_error('Please provide valid full name, email, mobile number, and joining date.', 422);
        }
        if (strlen($password) < 6) {
            json_error('Member login password must be at least 6 characters.', 422);
        }

        $chk = $pdo->prepare('SELECT 1 FROM members WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            json_error('A member with this email already exists.', 409);
        }

        $chkUser = $pdo->prepare('SELECT 1 FROM users WHERE email = ? OR username = ?');
        $chkUser->execute([$email, $email]);
        if ($chkUser->fetchColumn()) {
            json_error('A user account with this email already exists.', 409);
        }

        $pdo->beginTransaction();
        try {
            $memberCode = generate_member_code($pdo);
            $stmt = $pdo->prepare(
                'INSERT INTO members (member_code, full_name, email, mobile_no, joining_date, fitness_goal, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$memberCode, $fullName, $email, $mobileNo, $joiningDate, $fitnessGoal ?: 'General Fitness', 'Active']);
            $memberId = (int) $pdo->lastInsertId();

            // Create corresponding member portal login account
            $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0])) . $memberId;
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $uStmt = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, role, member_id, is_active)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $uStmt->execute([$username, $email, $hash, 'member', $memberId]);

            $pdo->commit();
            json_success([
                'member_id'   => $memberId,
                'member_code' => $memberCode,
                'username'    => $username,
            ], "Member registered successfully ({$memberCode}).", 201);
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_error('Failed to register member: ' . $e->getMessage(), 500);
        }
    }

    if ($action === 'update') {
        $memberId    = (int) ($_POST['member_id'] ?? 0);
        $fullName    = trim((string) ($_POST['full_name'] ?? ''));
        $email       = trim((string) ($_POST['email'] ?? ''));
        $mobileNo    = trim((string) ($_POST['mobile_no'] ?? ''));
        $joiningDate = trim((string) ($_POST['joining_date'] ?? ''));
        $fitnessGoal = trim((string) ($_POST['fitness_goal'] ?? ''));
        $status      = trim((string) ($_POST['status'] ?? 'Active'));

        if ($memberId <= 0 || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mobileNo === '' || !is_valid_date($joiningDate)) {
            json_error('Invalid member details provided.', 422);
        }
        if (!in_array($status, ['Active', 'Inactive'], true)) {
            json_error('Invalid status.', 422);
        }

        $chk = $pdo->prepare('SELECT 1 FROM members WHERE email = ? AND member_id <> ?');
        $chk->execute([$email, $memberId]);
        if ($chk->fetchColumn()) {
            json_error('Another member already uses this email.', 409);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE members SET full_name = ?, email = ?, mobile_no = ?, joining_date = ?, fitness_goal = ?, status = ?
                 WHERE member_id = ?'
            );
            $stmt->execute([$fullName, $email, $mobileNo, $joiningDate, $fitnessGoal, $status, $memberId]);

            $uStmt = $pdo->prepare('UPDATE users SET email = ?, is_active = ? WHERE member_id = ?');
            $uStmt->execute([$email, $status === 'Active' ? 1 : 0, $memberId]);

            $pdo->commit();
            json_success([], 'Member updated successfully.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_error('Failed to update member.', 500);
        }
    }

    if ($action === 'toggle_status') {
        $memberId = (int) ($_POST['member_id'] ?? 0);
        if ($memberId <= 0) {
            json_error('Valid member_id is required.', 422);
        }

        $stmt = $pdo->prepare('SELECT status FROM members WHERE member_id = ?');
        $stmt->execute([$memberId]);
        $current = $stmt->fetchColumn();
        if (!$current) {
            json_error('Member not found.', 404);
        }

        $next = ($current === 'Active') ? 'Inactive' : 'Active';
        $pdo->prepare('UPDATE members SET status = ? WHERE member_id = ?')->execute([$next, $memberId]);
        $pdo->prepare('UPDATE users SET is_active = ? WHERE member_id = ?')->execute([$next === 'Active' ? 1 : 0, $memberId]);

        json_success(['status' => $next], "Member status changed to {$next}.");
    }
}

json_error('Unsupported request.', 400);

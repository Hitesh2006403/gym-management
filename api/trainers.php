<?php
/**
 * Trainer Management & Member Assignment API.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

if ($method === 'GET') {
    $trainers = $pdo->query(
        "SELECT t.*,
                (SELECT COUNT(*) FROM trainer_assignments ta WHERE ta.trainer_id = t.trainer_id AND ta.status = 'Active') AS assigned_members_count
         FROM trainers t
         ORDER BY t.trainer_id DESC"
    )->fetchAll();

    $assignments = $pdo->query(
        "SELECT ta.*, m.member_code, m.full_name AS member_name, t.full_name AS trainer_name, t.specialization
         FROM trainer_assignments ta
         JOIN members m ON m.member_id = ta.member_id
         JOIN trainers t ON t.trainer_id = ta.trainer_id
         WHERE ta.status = 'Active'
         ORDER BY ta.assignment_id DESC"
    )->fetchAll();

    json_success(['trainers' => $trainers, 'assignments' => $assignments]);
}

if ($method === 'POST') {
    verify_csrf();

    if ($action === 'create') {
        $fullName       = trim((string) ($_POST['full_name'] ?? ''));
        $email          = trim((string) ($_POST['email'] ?? ''));
        $mobileNo       = trim((string) ($_POST['mobile_no'] ?? ''));
        $specialization = trim((string) ($_POST['specialization'] ?? ''));
        $availability   = trim((string) ($_POST['availability'] ?? 'Mon-Sat, 6:00 AM - 2:00 PM'));
        $password       = (string) ($_POST['password'] ?? 'trainer123');

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mobileNo === '' || $specialization === '') {
            json_error('Full name, valid email, mobile number, and specialization are required.', 422);
        }

        $chk = $pdo->prepare('SELECT 1 FROM trainers WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            json_error('A trainer with this email already exists.', 409);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO trainers (full_name, email, mobile_no, specialization, availability, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$fullName, $email, $mobileNo, $specialization, $availability, 'Active']);
            $trainerId = (int) $pdo->lastInsertId();

            $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0])) . '_t' . $trainerId;
            $uStmt = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, role, trainer_id, is_active)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $uStmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'trainer', $trainerId]);

            $pdo->commit();
            json_success(['trainer_id' => $trainerId], 'Trainer added successfully.', 201);
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_error('Failed to add trainer.', 500);
        }
    }

    if ($action === 'update') {
        $trainerId      = (int) ($_POST['trainer_id'] ?? 0);
        $fullName       = trim((string) ($_POST['full_name'] ?? ''));
        $email          = trim((string) ($_POST['email'] ?? ''));
        $mobileNo       = trim((string) ($_POST['mobile_no'] ?? ''));
        $specialization = trim((string) ($_POST['specialization'] ?? ''));
        $availability   = trim((string) ($_POST['availability'] ?? ''));
        $status         = trim((string) ($_POST['status'] ?? 'Active'));

        if ($trainerId <= 0 || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mobileNo === '' || $specialization === '') {
            json_error('Invalid trainer details.', 422);
        }

        $stmt = $pdo->prepare(
            'UPDATE trainers SET full_name = ?, email = ?, mobile_no = ?, specialization = ?, availability = ?, status = ?
             WHERE trainer_id = ?'
        );
        $stmt->execute([$fullName, $email, $mobileNo, $specialization, $availability, $status, $trainerId]);
        json_success([], 'Trainer profile updated.');
    }

    if ($action === 'assign') {
        $memberId   = (int) ($_POST['member_id'] ?? 0);
        $trainerId  = (int) ($_POST['trainer_id'] ?? 0);
        $assignedOn = trim((string) ($_POST['assigned_on'] ?? date('Y-m-d')));

        if ($memberId <= 0 || $trainerId <= 0 || !is_valid_date($assignedOn)) {
            json_error('Valid member, trainer, and assignment date are required.', 422);
        }

        $pdo->beginTransaction();
        try {
            // Deactivate any previous active assignment for this member
            $pdo->prepare("UPDATE trainer_assignments SET status = 'Inactive' WHERE member_id = ? AND status = 'Active'")
                ->execute([$memberId]);

            $ins = $pdo->prepare(
                "INSERT INTO trainer_assignments (member_id, trainer_id, assigned_on, status) VALUES (?, ?, ?, 'Active')"
            );
            $ins->execute([$memberId, $trainerId, $assignedOn]);

            $pdo->commit();
            json_success(['assignment_id' => (int) $pdo->lastInsertId()], 'Trainer assigned to member successfully.', 201);
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_error('Failed to assign trainer.', 500);
        }
    }
}

json_error('Unsupported request.', 400);

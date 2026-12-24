<?php
/**
 * Attendance Management API: check-in (unique per member per day), check-out, daily & history.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

if ($method === 'GET') {
    $date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
    $memberId = (int) ($_GET['member_id'] ?? 0);

    // Today's check-ins
    $todayStmt = $pdo->prepare(
        'SELECT a.*, m.member_code, m.full_name
         FROM attendance a
         JOIN members m ON m.member_id = a.member_id
         WHERE a.attendance_date = ?
         ORDER BY a.check_in DESC'
    );
    $todayStmt->execute([is_valid_date($date) ? $date : date('Y-m-d')]);

    // History (filtered optionally by member_id)
    $histSql = 'SELECT a.*, m.member_code, m.full_name
                FROM attendance a
                JOIN members m ON m.member_id = a.member_id
                WHERE 1=1';
    $params = [];
    if ($memberId > 0) {
        $histSql .= ' AND a.member_id = ?';
        $params[] = $memberId;
    }
    $histSql .= ' ORDER BY a.attendance_date DESC, a.check_in DESC LIMIT 50';
    $histStmt = $pdo->prepare($histSql);
    $histStmt->execute($params);

    json_success([
        'daily'   => $todayStmt->fetchAll(),
        'history' => $histStmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    verify_csrf();

    if ($action === 'check_in') {
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $date     = trim((string) ($_POST['attendance_date'] ?? date('Y-m-d')));
        $time     = trim((string) ($_POST['check_in'] ?? date('H:i:s')));

        if ($memberId <= 0 || !is_valid_date($date)) {
            json_error('Valid member and date are required.', 422);
        }

        // Verify member is Active
        $mStmt = $pdo->prepare('SELECT full_name, status FROM members WHERE member_id = ?');
        $mStmt->execute([$memberId]);
        $member = $mStmt->fetch();
        if (!$member) {
            json_error('Member not found.', 404);
        }
        if ($member['status'] !== 'Active') {
            json_error('Inactive members cannot check in.', 422);
        }

        // Application-level duplicate check (in addition to DB UNIQUE constraint uq_member_date)
        $dup = $pdo->prepare('SELECT attendance_id FROM attendance WHERE member_id = ? AND attendance_date = ?');
        $dup->execute([$memberId, $date]);
        if ($dup->fetchColumn()) {
            json_error("Duplicate check-in prevented: {$member['full_name']} already checked in on {$date}.", 409);
        }

        try {
            $ins = $pdo->prepare('INSERT INTO attendance (member_id, attendance_date, check_in) VALUES (?, ?, ?)');
            $ins->execute([$memberId, $date, $time]);
            json_success(['attendance_id' => (int) $pdo->lastInsertId()], "{$member['full_name']} checked in at {$time}.", 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                json_error("Duplicate check-in prevented for {$date}.", 409);
            }
            json_error('Failed to record check-in.', 500);
        }
    }

    if ($action === 'check_out') {
        $attendanceId = (int) ($_POST['attendance_id'] ?? 0);
        $time = trim((string) ($_POST['check_out'] ?? date('H:i:s')));

        if ($attendanceId <= 0) {
            json_error('Valid attendance_id is required.', 422);
        }

        $stmt = $pdo->prepare('SELECT check_out FROM attendance WHERE attendance_id = ?');
        $stmt->execute([$attendanceId]);
        $row = $stmt->fetch();
        if (!$row) {
            json_error('Attendance record not found.', 404);
        }
        if ($row['check_out'] !== null) {
            json_error('Member has already checked out.', 409);
        }

        $pdo->prepare('UPDATE attendance SET check_out = ? WHERE attendance_id = ?')->execute([$time, $attendanceId]);
        json_success(['check_out' => $time], "Checked out at {$time}.");
    }
}

json_error('Unsupported request.', 400);

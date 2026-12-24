<?php
/**
 * Trainer Portal API: scoped to the logged-in trainer's assigned members and workout plans.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_api_role('trainer');
$trainerId = (int) ($user['trainer_id'] ?? 0);
if ($trainerId <= 0) {
    json_error('Trainer profile not linked to this account.', 403);
}

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'overview';

if ($method === 'GET') {
    $tStmt = $pdo->prepare('SELECT * FROM trainers WHERE trainer_id = ?');
    $tStmt->execute([$trainerId]);
    $trainer = $tStmt->fetch();

    $mStmt = $pdo->prepare(
        "SELECT m.member_id, m.member_code, m.full_name, m.mobile_no, m.fitness_goal, ta.assigned_on
         FROM trainer_assignments ta
         JOIN members m ON m.member_id = ta.member_id
         WHERE ta.trainer_id = ? AND ta.status = 'Active'
         ORDER BY m.full_name ASC"
    );
    $mStmt->execute([$trainerId]);

    $wStmt = $pdo->prepare(
        "SELECT wp.*, m.member_code, m.full_name AS member_name
         FROM workout_plans wp
         JOIN members m ON m.member_id = wp.member_id
         WHERE wp.trainer_id = ?
         ORDER BY wp.workout_id DESC"
    );
    $wStmt->execute([$trainerId]);

    json_success([
        'trainer'          => $trainer,
        'assigned_members' => $mStmt->fetchAll(),
        'workouts'         => $wStmt->fetchAll(),
    ]);
}

if ($method === 'POST' && $action === 'create_workout') {
    verify_csrf();
    $memberId  = (int) ($_POST['member_id'] ?? 0);
    $planTitle = trim((string) ($_POST['plan_title'] ?? ''));
    $schedule  = trim((string) ($_POST['schedule'] ?? ''));
    $startDate = trim((string) ($_POST['start_date'] ?? date('Y-m-d')));
    $exercises = (string) ($_POST['exercise_details'] ?? '[]');

    if ($memberId <= 0 || $planTitle === '' || $schedule === '' || !is_valid_date($startDate)) {
        json_error('Assigned member, plan title, schedule, and start date are required.', 422);
    }

    // Verify member is assigned to this trainer
    $chk = $pdo->prepare("SELECT 1 FROM trainer_assignments WHERE member_id = ? AND trainer_id = ? AND status = 'Active'");
    $chk->execute([$memberId, $trainerId]);
    if (!$chk->fetchColumn()) {
        json_error('You can only create workout plans for your assigned members.', 403);
    }

    $decoded = json_decode($exercises, true);
    if (!is_array($decoded) || count($decoded) === 0) {
        json_error('Add at least one exercise.', 422);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO workout_plans (member_id, trainer_id, plan_title, exercise_details, schedule, start_date, status)
         VALUES (?, ?, ?, ?, ?, ?, 'Active')"
    );
    $stmt->execute([$memberId, $trainerId, $planTitle, json_encode($decoded, JSON_UNESCAPED_UNICODE), $schedule, $startDate]);
    json_success(['workout_id' => (int) $pdo->lastInsertId()], 'Workout plan saved.', 201);
}

json_error('Unsupported request.', 400);

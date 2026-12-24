<?php
/**
 * Workout Plan Management API (Admin).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_role('admin');
$pdo = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? 'list';

if ($method === 'GET') {
    $memberId = (int) ($_GET['member_id'] ?? 0);
    $sql = "SELECT wp.*, m.member_code, m.full_name AS member_name, t.full_name AS trainer_name
            FROM workout_plans wp
            JOIN members m ON m.member_id = wp.member_id
            JOIN trainers t ON t.trainer_id = wp.trainer_id
            WHERE 1=1";
    $params = [];
    if ($memberId > 0) {
        $sql .= " AND wp.member_id = ?";
        $params[] = $memberId;
    }
    $sql .= " ORDER BY wp.workout_id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_success(['workouts' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    verify_csrf();

    if ($action === 'create') {
        $memberId  = (int) ($_POST['member_id'] ?? 0);
        $trainerId = (int) ($_POST['trainer_id'] ?? 0);
        $planTitle = trim((string) ($_POST['plan_title'] ?? ''));
        $schedule  = trim((string) ($_POST['schedule'] ?? ''));
        $startDate = trim((string) ($_POST['start_date'] ?? date('Y-m-d')));
        $exercises = (string) ($_POST['exercise_details'] ?? '[]');

        if ($memberId <= 0 || $trainerId <= 0 || $planTitle === '' || $schedule === '' || !is_valid_date($startDate)) {
            json_error('Member, trainer, plan title, schedule, and valid start date are required.', 422);
        }

        $decoded = json_decode($exercises, true);
        if (!is_array($decoded) || count($decoded) === 0) {
            json_error('Please add at least one exercise to the workout routine.', 422);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO workout_plans (member_id, trainer_id, plan_title, exercise_details, schedule, start_date, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Active')"
        );
        $stmt->execute([$memberId, $trainerId, $planTitle, json_encode($decoded, JSON_UNESCAPED_UNICODE), $schedule, $startDate]);
        json_success(['workout_id' => (int) $pdo->lastInsertId()], 'Workout plan created.', 201);
    }

    if ($action === 'delete') {
        $workoutId = (int) ($_POST['workout_id'] ?? 0);
        if ($workoutId <= 0) {
            json_error('Valid workout_id is required.', 422);
        }
        $pdo->prepare('DELETE FROM workout_plans WHERE workout_id = ?')->execute([$workoutId]);
        json_success([], 'Workout plan deleted.');
    }
}

json_error('Unsupported request.', 400);

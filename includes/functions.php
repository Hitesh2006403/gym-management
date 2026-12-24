<?php
/**
 * Shared business logic, validation, formatting, and JSON response helpers.
 */

declare(strict_types=1);

/**
 * Output-escape HTML safely.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Send a JSON response and terminate execution.
 */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_success(array $data = [], string $message = 'OK', int $status = 200): never
{
    json_response(['success' => true, 'message' => $message, 'data' => $data], $status);
}

function json_error(string $message, int $status = 400, array $errors = []): never
{
    $payload = ['success' => false, 'message' => $message];
    if (!empty($errors)) {
        $payload['errors'] = $errors;
    }
    json_response($payload, $status);
}

/**
 * Calculate inclusive membership expiry date on the server:
 * start_date + duration_months (e.g., 2026-01-15 + 3 months = 2026-04-15, inclusive).
 */
function calculate_expiry_date(string $startDate, int $durationMonths): string
{
    $dt = new DateTimeImmutable($startDate);
    return $dt->modify("+{$durationMonths} months")->format('Y-m-d');
}

/**
 * Synchronize any Active memberships whose expiry_date has passed to 'Expired'.
 */
function sync_expired_memberships(PDO $pdo): void
{
    $pdo->exec("UPDATE memberships SET status = 'Expired' WHERE status = 'Active' AND expiry_date < CURDATE()");
}

/**
 * Generate a unique Member Code like GYM-2026-0005.
 */
function generate_member_code(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->query("SELECT COALESCE(MAX(member_id), 0) + 1 AS next_id FROM members");
    $next = (int) $stmt->fetchColumn();
    do {
        $code = sprintf('GYM-%s-%04d', $year, $next);
        $chk = $pdo->prepare('SELECT 1 FROM members WHERE member_code = ?');
        $chk->execute([$code]);
        if (!$chk->fetchColumn()) {
            return $code;
        }
        $next++;
    } while (true);
}

/**
 * Generate a unique Receipt Number like RCP-2026-0004.
 */
function generate_receipt_no(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->query("SELECT COALESCE(MAX(payment_id), 0) + 1 AS next_id FROM payments");
    $next = (int) $stmt->fetchColumn();
    do {
        $rcp = sprintf('RCP-%s-%04d', $year, $next);
        $chk = $pdo->prepare('SELECT 1 FROM payments WHERE receipt_no = ?');
        $chk->execute([$rcp]);
        if (!$chk->fetchColumn()) {
            return $rcp;
        }
        $next++;
    } while (true);
}

/**
 * Compute total paid and pending balance for a given membership.
 */
function get_membership_balance(PDO $pdo, int $membershipId): array
{
    $stmt = $pdo->prepare(
        'SELECT m.membership_id, m.fee, COALESCE(SUM(p.amount), 0) AS total_paid
         FROM memberships m
         LEFT JOIN payments p ON p.membership_id = m.membership_id
         WHERE m.membership_id = ?
         GROUP BY m.membership_id, m.fee'
    );
    $stmt->execute([$membershipId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['fee' => 0.0, 'total_paid' => 0.0, 'pending_balance' => 0.0];
    }
    $fee = (float) $row['fee'];
    $paid = (float) $row['total_paid'];
    return [
        'fee' => $fee,
        'total_paid' => $paid,
        'pending_balance' => max(0.0, round($fee - $paid, 2)),
    ];
}

function is_valid_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

function format_currency(float|string $amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

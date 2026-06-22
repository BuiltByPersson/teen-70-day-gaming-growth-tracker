<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');

$payload = read_json_body();
$week = validate_week($payload['week'] ?? null);
$goalKey = clean_text($payload['goal_key'] ?? null, 80);
$completed = bool_value($payload['completed'] ?? false);

if ($goalKey === null || !array_key_exists($goalKey, default_weekly_goals())) {
    json_response(false, null, 'Unknown weekly goal', 422);
}

$pdo = db();
$activeWeek = (int) ceil(get_active_day($pdo) / 7);
if ($week !== $activeWeek) {
    json_response(false, null, 'Cannot save to inactive week from the player dashboard.', 409);
}

ensure_weekly_goals($pdo, $activeWeek);

$now = app_now();
$stmt = $pdo->prepare('
    UPDATE weekly_goals
    SET completed = :completed,
        completed_at = :completed_at,
        updated_at = :updated_at
    WHERE week = :week AND goal_key = :goal_key
');
$stmt->execute([
    ':completed' => $completed ? 1 : 0,
    ':completed_at' => $completed ? $now : null,
    ':updated_at' => $now,
    ':week' => $week,
    ':goal_key' => $goalKey,
]);

if ($stmt->rowCount() < 1) {
    json_response(false, null, 'Weekly goal was not found', 404);
}

log_event($pdo, $completed ? 'weekly_goal_completed' : 'weekly_goal_unchecked', [
    'week' => $week,
    'goal_key' => $goalKey,
]);

$goalStmt = $pdo->prepare('SELECT week, goal_key, label, description, completed, completed_at FROM weekly_goals WHERE week = :week AND goal_key = :goal_key');
$goalStmt->execute([
    ':week' => $week,
    ':goal_key' => $goalKey,
]);
$goal = $goalStmt->fetch();
$goal['week'] = (int) $goal['week'];
$goal['completed'] = (int) $goal['completed'];

json_response(true, [
    'goal' => $goal,
], null);

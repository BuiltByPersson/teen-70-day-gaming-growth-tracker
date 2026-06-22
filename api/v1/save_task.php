<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');

$payload = read_json_body();
$day = validate_day($payload['day'] ?? null);
$taskKey = clean_text($payload['task_key'] ?? null, 80);
$completed = bool_value($payload['completed'] ?? false);

if ($taskKey === null || !array_key_exists($taskKey, default_daily_tasks())) {
    json_response(false, null, 'Unknown task', 422);
}

$pdo = db();
$activeDay = get_active_day($pdo);
if ($day !== $activeDay) {
    json_response(false, null, 'Cannot save to inactive day from the player dashboard.', 409);
}

$now = app_now();
$stmt = $pdo->prepare('
    UPDATE daily_tasks
    SET completed = :completed,
        completed_at = :completed_at,
        updated_at = :updated_at
    WHERE day = :day AND task_key = :task_key
');
$stmt->execute([
    ':completed' => $completed ? 1 : 0,
    ':completed_at' => $completed ? $now : null,
    ':updated_at' => $now,
    ':day' => $day,
    ':task_key' => $taskKey,
]);

if ($stmt->rowCount() < 1) {
    json_response(false, null, 'Task was not found', 404);
}

log_event($pdo, $completed ? 'task_completed' : 'task_unchecked', [
    'day' => $day,
    'task_key' => $taskKey,
]);

$taskStmt = $pdo->prepare('SELECT task_key, label, description, xp, completed, completed_at FROM daily_tasks WHERE day = :day AND task_key = :task_key');
$taskStmt->execute([
    ':day' => $day,
    ':task_key' => $taskKey,
]);
$task = $taskStmt->fetch();
$task['xp'] = (int) $task['xp'];
$task['completed'] = (int) $task['completed'];

json_response(true, [
    'task' => $task,
    'momentum_xp' => momentum_xp($pdo),
], null);

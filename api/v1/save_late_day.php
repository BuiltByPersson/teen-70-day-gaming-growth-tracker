<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');

function baseline_payload_has_input(array $payload): bool
{
    foreach ($payload as $key => $value) {
        if ($key === 'vod_reviewed') {
            if (bool_value($value)) {
                return true;
            }
            continue;
        }

        if (is_bool($value)) {
            if ($value) {
                return true;
            }
            continue;
        }

        if ($value !== null && trim((string) $value) !== '') {
            return true;
        }
    }

    return false;
}

$payload = read_json_body();
$day = validate_day($payload['day'] ?? null);
$lateReason = clean_text($payload['late_reason'] ?? null, 500);
$lateNote = clean_text($payload['late_note'] ?? null, 500);
$acknowledged = bool_value($payload['late_acknowledged'] ?? ($payload['late_acknowledgement'] ?? false));

if ($lateReason === null) {
    json_response(false, null, 'Late reason is required', 422);
}

if (!$acknowledged) {
    json_response(false, null, 'Late entry acknowledgement is required', 422);
}

$tasksPayload = $payload['tasks'] ?? [];
if (!is_array($tasksPayload)) {
    json_response(false, null, 'Tasks must be an object', 422);
}

$taskUpdates = [];
foreach ($tasksPayload as $taskKey => $completed) {
    $taskKey = clean_text($taskKey, 80);
    if ($taskKey === null || !array_key_exists($taskKey, default_daily_tasks())) {
        json_response(false, null, 'Unknown task', 422);
    }

    $taskUpdates[$taskKey] = bool_value($completed);
}

$baselinePayload = $payload['baseline'] ?? [];
if (!is_array($baselinePayload)) {
    json_response(false, null, 'Baseline must be an object', 422);
}

$pdo = db();
$activeDay = get_active_day($pdo);

$dayStmt = $pdo->prepare('SELECT * FROM days WHERE day = :day');
$dayStmt->execute([':day' => $day]);
$dayRow = $dayStmt->fetch();

if (!$dayRow) {
    json_response(false, null, 'Day was not found', 404);
}

if (!late_recovery_available($dayRow, $activeDay)) {
    json_response(false, null, 'Late Recovery is only available for past days that are not parent-approved.', 409);
}

$existingBaselineStmt = $pdo->prepare('SELECT COUNT(*) FROM baseline_logs WHERE day = :day');
$existingBaselineStmt->execute([':day' => $day]);
$hasExistingBaseline = (int) $existingBaselineStmt->fetchColumn() > 0;
$shouldSaveBaseline = $hasExistingBaseline || baseline_payload_has_input($baselinePayload);

if (count($taskUpdates) === 0 && !$shouldSaveBaseline) {
    json_response(false, null, 'Add at least one task or baseline value before saving a late entry.', 422);
}

$baseline = collect_baseline_values($baselinePayload);
$now = app_now();

$pdo->beginTransaction();
try {
    if (count($taskUpdates) > 0) {
        $taskStmt = $pdo->prepare('
            UPDATE daily_tasks
            SET completed = :completed,
                completed_at = :completed_at,
                updated_at = :updated_at
            WHERE day = :day AND task_key = :task_key
        ');

        foreach ($taskUpdates as $taskKey => $completed) {
            $taskStmt->execute([
                ':completed' => $completed ? 1 : 0,
                ':completed_at' => $completed ? $now : null,
                ':updated_at' => $now,
                ':day' => $day,
                ':task_key' => $taskKey,
            ]);
        }
    }

    if ($shouldSaveBaseline) {
        upsert_baseline_log($pdo, $day, $baseline, $now);
    }

    $lateStmt = $pdo->prepare('
        UPDATE days
        SET late_entry = 1,
            late_reason = :late_reason,
            late_note = :late_note,
            late_entered_at = COALESCE(late_entered_at, :late_entered_at),
            late_updated_at = :late_updated_at,
            late_edit_count = CASE WHEN late_entry = 1 THEN late_edit_count + 1 ELSE 1 END,
            penalty_points = 10,
            updated_at = :updated_at
        WHERE day = :day
    ');
    $lateStmt->execute([
        ':late_reason' => $lateReason,
        ':late_note' => $lateNote,
        ':late_entered_at' => $now,
        ':late_updated_at' => $now,
        ':updated_at' => $now,
        ':day' => $day,
    ]);

    log_event($pdo, 'late_day_saved', [
        'day' => $day,
        'task_keys' => array_keys($taskUpdates),
        'baseline_saved' => $shouldSaveBaseline,
        'penalty_points' => 10,
    ]);

    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    json_response(false, null, 'Late entry could not be saved', 500);
}

$savedDayStmt = $pdo->prepare('
    SELECT
      d.*,
      COALESCE(SUM(CASE WHEN t.completed = 1 THEN 1 ELSE 0 END), 0) AS completed_tasks,
      COUNT(t.id) AS total_tasks,
      CASE WHEN b.day IS NULL THEN 0 ELSE 1 END AS has_baseline
    FROM days d
    LEFT JOIN daily_tasks t ON t.day = d.day
    LEFT JOIN baseline_logs b ON b.day = d.day
    WHERE d.day = :day
    GROUP BY d.day
');
$savedDayStmt->execute([':day' => $day]);
$savedDay = $savedDayStmt->fetch();

$taskStmt = $pdo->prepare('
    SELECT task_key, label, description, xp, completed, completed_at
    FROM daily_tasks
    WHERE day = :day
    ORDER BY id
');
$taskStmt->execute([':day' => $day]);
$tasks = array_map(static function (array $task): array {
    $task['xp'] = (int) $task['xp'];
    $task['completed'] = (int) $task['completed'];
    return $task;
}, $taskStmt->fetchAll());

$baselineStmt = $pdo->prepare('SELECT * FROM baseline_logs WHERE day = :day');
$baselineStmt->execute([':day' => $day]);
$savedBaseline = $baselineStmt->fetch() ?: new stdClass();

json_response(true, [
    'current_day' => $activeDay,
    'selected_day' => $day,
    'is_active_day' => false,
    'week' => (int) ceil($day / 7),
    'day' => [
        'day' => (int) $savedDay['day'],
        'date' => $savedDay['date'],
        'phase' => $savedDay['phase'],
        'approved' => (int) $savedDay['approved'],
        'approved_at' => $savedDay['approved_at'],
        'parent_note' => $savedDay['parent_note'],
        'late_entry' => (int) $savedDay['late_entry'],
        'late_reason' => $savedDay['late_reason'],
        'late_note' => $savedDay['late_note'],
        'late_entered_at' => $savedDay['late_entered_at'],
        'late_updated_at' => $savedDay['late_updated_at'],
        'late_edit_count' => (int) $savedDay['late_edit_count'],
        'penalty_points' => (int) $savedDay['penalty_points'],
        'late_penalty_excused' => (int) $savedDay['late_penalty_excused'],
        'late_excused_at' => $savedDay['late_excused_at'],
        'late_excuse_note' => $savedDay['late_excuse_note'],
        'late_recovery_available' => late_recovery_available($savedDay, $activeDay),
        'completed_tasks' => (int) $savedDay['completed_tasks'],
        'total_tasks' => (int) $savedDay['total_tasks'],
        'has_baseline' => (int) $savedDay['has_baseline'],
    ],
    'tasks' => $tasks,
    'baseline' => $savedBaseline,
    'momentum_xp' => momentum_xp($pdo),
], null);

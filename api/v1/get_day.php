<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('GET');

$day = validate_day($_GET['day'] ?? null);
$pdo = db();
$activeDay = get_active_day($pdo);

$dayStmt = $pdo->prepare('
    SELECT
      d.day,
      d.date,
      d.phase,
      d.approved,
      d.approved_at,
      d.parent_note,
      d.late_entry,
      d.late_reason,
      d.late_note,
      d.late_entered_at,
      d.late_updated_at,
      d.late_edit_count,
      d.penalty_points,
      d.late_penalty_excused,
      d.late_excused_at,
      d.late_excuse_note,
      COALESCE(SUM(CASE WHEN t.completed = 1 THEN 1 ELSE 0 END), 0) AS completed_tasks,
      COUNT(t.id) AS total_tasks,
      CASE WHEN b.day IS NULL THEN 0 ELSE 1 END AS has_baseline
    FROM days d
    LEFT JOIN daily_tasks t ON t.day = d.day
    LEFT JOIN baseline_logs b ON b.day = d.day
    WHERE d.day = :day
    GROUP BY d.day
');
$dayStmt->execute([':day' => $day]);
$dayRow = $dayStmt->fetch();

if (!$dayRow) {
    json_response(false, null, 'Day was not found', 404);
}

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
$baseline = $baselineStmt->fetch() ?: new stdClass();

json_response(true, [
    'current_day' => $activeDay,
    'selected_day' => $day,
    'is_active_day' => $day === $activeDay,
    'week' => (int) ceil($day / 7),
    'day' => [
        'day' => (int) $dayRow['day'],
        'date' => $dayRow['date'],
        'phase' => $dayRow['phase'],
        'approved' => (int) $dayRow['approved'],
        'approved_at' => $dayRow['approved_at'],
        'parent_note' => $dayRow['parent_note'],
        'late_entry' => (int) ($dayRow['late_entry'] ?? 0),
        'late_reason' => $dayRow['late_reason'] ?? null,
        'late_note' => $dayRow['late_note'] ?? null,
        'late_entered_at' => $dayRow['late_entered_at'] ?? null,
        'late_updated_at' => $dayRow['late_updated_at'] ?? null,
        'late_edit_count' => (int) ($dayRow['late_edit_count'] ?? 0),
        'penalty_points' => (int) ($dayRow['penalty_points'] ?? 0),
        'late_penalty_excused' => (int) ($dayRow['late_penalty_excused'] ?? 0),
        'late_excused_at' => $dayRow['late_excused_at'] ?? null,
        'late_excuse_note' => $dayRow['late_excuse_note'] ?? null,
        'late_recovery_available' => late_recovery_available($dayRow, $activeDay),
        'completed_tasks' => (int) $dayRow['completed_tasks'],
        'total_tasks' => (int) $dayRow['total_tasks'],
        'has_baseline' => (int) $dayRow['has_baseline'],
    ],
    'tasks' => $tasks,
    'baseline' => $baseline,
], null);

<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('GET');

$pdo = db();
$dayControl = get_day_control_state($pdo);
$currentDay = $dayControl['current_day'];
$currentWeek = (int) ceil($currentDay / 7);
ensure_weekly_goals($pdo, $currentWeek);

$phase = phase_for_day($currentDay);

$dayStmt = $pdo->prepare('SELECT * FROM days WHERE day = :day');
$dayStmt->execute([':day' => $currentDay]);
$today = $dayStmt->fetch();

$taskStmt = $pdo->prepare('SELECT task_key, label, description, xp, completed, completed_at FROM daily_tasks WHERE day = :day ORDER BY id');
$taskStmt->execute([':day' => $currentDay]);
$tasks = array_map(static function (array $task): array {
    $task['completed'] = (int) $task['completed'];
    $task['xp'] = (int) $task['xp'];
    return $task;
}, $taskStmt->fetchAll());

$baselineStmt = $pdo->prepare('SELECT * FROM baseline_logs WHERE day = :day');
$baselineStmt->execute([':day' => $currentDay]);
$baseline = $baselineStmt->fetch() ?: new stdClass();

$goalStmt = $pdo->prepare('SELECT week, goal_key, label, description, completed, completed_at FROM weekly_goals WHERE week = :week ORDER BY id');
$goalStmt->execute([':week' => $currentWeek]);
$weeklyGoals = array_map(static function (array $goal): array {
    $goal['week'] = (int) $goal['week'];
    $goal['completed'] = (int) $goal['completed'];
    return $goal;
}, $goalStmt->fetchAll());

$days = [];
$daySummaryStmt = $pdo->query('
    SELECT
      d.day,
      d.date,
      d.phase,
      d.approved,
      d.late_entry,
      d.penalty_points,
      d.late_penalty_excused,
      d.late_edit_count,
      COALESCE(SUM(CASE WHEN t.completed = 1 THEN 1 ELSE 0 END), 0) AS completed_tasks,
      COUNT(t.id) AS total_tasks,
      CASE WHEN b.day IS NULL THEN 0 ELSE 1 END AS has_baseline
    FROM days d
    LEFT JOIN daily_tasks t ON t.day = d.day
    LEFT JOIN baseline_logs b ON b.day = d.day
    GROUP BY d.day
    ORDER BY d.day
');
foreach ($daySummaryStmt->fetchAll() as $row) {
    $days[(int) $row['day']] = [
        'day' => (int) $row['day'],
        'date' => $row['date'],
        'phase' => $row['phase'],
        'approved' => (int) $row['approved'],
        'late_entry' => (int) ($row['late_entry'] ?? 0),
        'penalty_points' => (int) ($row['penalty_points'] ?? 0),
        'late_penalty_excused' => (int) ($row['late_penalty_excused'] ?? 0),
        'late_edit_count' => (int) ($row['late_edit_count'] ?? 0),
        'completed_tasks' => (int) $row['completed_tasks'],
        'total_tasks' => (int) $row['total_tasks'],
        'has_baseline' => (int) $row['has_baseline'],
    ];
}

$phases = array_map(static function (array $item) use ($currentDay): array {
    if ($currentDay > $item['end']) {
        $status = 'unlocked';
    } elseif ($currentDay >= $item['start'] && $currentDay <= $item['end']) {
        $status = 'current';
    } else {
        $status = 'locked';
    }

    return [
        'key' => $item['key'],
        'name' => $item['name'],
        'range' => $item['range'],
        'purpose' => $item['purpose'],
        'unlock' => $item['unlock'],
        'status' => $status,
    ];
}, phase_definitions());

$approvedDays = (int) $pdo->query('SELECT COUNT(*) FROM days WHERE approved = 1')->fetchColumn();
$syncState = day_sync_state($pdo, $currentDay);
$intelligence = performance_intelligence($pdo, $currentDay);
$matchHistory = match_history_dashboard($pdo, $currentDay);

json_response(true, [
    'current_day' => $currentDay,
    'current_week' => $currentWeek,
    'current_day_mode' => $dayControl['current_day_mode'],
    'project_start_date' => $dayControl['project_start_date'],
    'project_timezone' => $dayControl['project_timezone'],
    'auto_current_day' => $dayControl['auto_current_day'],
    'day_timing' => $dayControl['day_timing'],
    'phase' => [
        'key' => $phase['key'],
        'name' => $phase['name'],
        'range' => $phase['range'],
        'purpose' => $phase['purpose'],
    ],
    'approved_days' => $approvedDays,
    'days' => $days,
    'today' => [
        'day' => (int) $today['day'],
        'date' => $today['date'],
        'phase' => $today['phase'],
        'approved' => (int) $today['approved'],
        'parent_note' => $today['parent_note'],
        'late_entry' => (int) ($today['late_entry'] ?? 0),
        'late_reason' => $today['late_reason'] ?? null,
        'late_note' => $today['late_note'] ?? null,
        'late_edit_count' => (int) ($today['late_edit_count'] ?? 0),
        'penalty_points' => (int) ($today['penalty_points'] ?? 0),
        'late_penalty_excused' => (int) ($today['late_penalty_excused'] ?? 0),
        'sync_count' => $syncState['sync_count'],
        'sync_remaining' => $syncState['sync_remaining'],
        'sync_cap' => $syncState['sync_cap'],
        'baseline_finalized' => $syncState['baseline_finalized'],
        'baseline_finalized_at' => $syncState['baseline_finalized_at'],
        'tasks' => $tasks,
        'baseline' => $baseline,
    ],
    'weekly_goals' => $weeklyGoals,
    'phases' => $phases,
    'metrics' => [
        'momentum_xp' => momentum_xp($pdo),
    ],
    'intelligence' => $intelligence,
    'match_history' => $matchHistory,
    'settings_public' => [
        'max_hours_per_day' => (int) get_setting($pdo, 'max_hours_per_day', '4'),
        'screen_cutoff' => get_setting($pdo, 'screen_cutoff', '22:00'),
    ],
], null);

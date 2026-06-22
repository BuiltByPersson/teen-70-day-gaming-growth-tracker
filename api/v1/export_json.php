<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('GET');
require_parent_session();

$pdo = db();

$settingsStmt = $pdo->query('SELECT key, value, updated_at FROM settings ORDER BY key');
$settings = [];
foreach ($settingsStmt->fetchAll() as $row) {
    if ($row['key'] === 'parent_password_hash') {
        $settings['parent_password_set'] = [
            'value' => true,
            'updated_at' => $row['updated_at'],
        ];
        continue;
    }

    $settings[$row['key']] = [
        'value' => $row['value'],
        'updated_at' => $row['updated_at'],
    ];
}

$daysStmt = $pdo->query('SELECT * FROM days ORDER BY day');
$tasksStmt = $pdo->query('SELECT day, task_key, label, description, xp, completed, completed_at, updated_at FROM daily_tasks ORDER BY day, id');
$baselineStmt = $pdo->query('SELECT * FROM baseline_logs ORDER BY day');
$goalsStmt = $pdo->query('SELECT week, goal_key, label, description, completed, completed_at, updated_at FROM weekly_goals ORDER BY week, id');
$eventsStmt = $pdo->query('SELECT id, event_type, payload_json, created_at FROM events ORDER BY id');

json_response(true, [
    'exported_at' => app_now(),
    'summary' => parent_summary($pdo),
    'settings' => $settings,
    'days' => $daysStmt->fetchAll(),
    'daily_tasks' => $tasksStmt->fetchAll(),
    'baseline_logs' => $baselineStmt->fetchAll(),
    'weekly_goals' => $goalsStmt->fetchAll(),
    'events' => $eventsStmt->fetchAll(),
], null);

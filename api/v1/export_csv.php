<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('GET');
require_parent_session();

$pdo = db();
$rows = parent_day_rows($pdo);
$filename = 'teen-gaming-growth-70-daily-export-' . gmdate('Ymd-His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
if ($out === false) {
    json_response(false, null, 'Could not open CSV output', 500);
}

fputcsv($out, [
    'Day',
    'Date',
    'Phase',
    'Tasks Completed',
    'Total Tasks',
    'Late Entry',
    'Late Reason',
    'Late Note',
    'Late Edit Count',
    'Late Penalty Points',
    'Late Penalty Excused',
    'Late Excuse Note',
    'Sleep Hours',
    'Exercise Minutes',
    'Game Minutes',
    'Ranked Matches',
    'Wins',
    'Losses',
    'RR Change',
    'VOD Reviewed',
    'Focus Level',
    'Tilt Level',
    'Approved',
    'Approved At',
    'Parent Note',
]);

foreach ($rows as $row) {
    fputcsv($out, [
        $row['day'],
        $row['date'],
        $row['phase'],
        $row['completed_tasks'],
        $row['total_tasks'],
        $row['late_entry'] === 1 ? 'Yes' : 'No',
        $row['late_reason'],
        $row['late_note'],
        $row['late_edit_count'],
        $row['penalty_points'],
        $row['late_penalty_excused'] === 1 ? 'Yes' : 'No',
        $row['late_excuse_note'],
        $row['sleep_hours'],
        $row['exercise_minutes'],
        $row['valorant_minutes'],
        $row['ranked_matches'],
        $row['wins'],
        $row['losses'],
        $row['rr_change'],
        $row['vod_reviewed'] === 1 ? 'Yes' : 'No',
        $row['focus_level'],
        $row['tilt_level'],
        $row['approved'] === 1 ? 'Yes' : 'No',
        $row['approved_at'],
        $row['parent_note'],
    ]);
}

fclose($out);
exit;

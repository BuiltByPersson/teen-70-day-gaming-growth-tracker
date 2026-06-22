<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');
require_parent_session();

$payload = read_json_body();
$day = validate_day($payload['day'] ?? null);
$excuseNote = clean_text($payload['late_excuse_note'] ?? null, 500);

if ($excuseNote === null) {
    json_response(false, null, 'Excuse note is required', 422);
}

$pdo = db();

$dayStmt = $pdo->prepare('SELECT day, late_entry, late_penalty_excused FROM days WHERE day = :day');
$dayStmt->execute([':day' => $day]);
$dayRow = $dayStmt->fetch();

if (!$dayRow) {
    json_response(false, null, 'Day was not found', 404);
}

if ((int) $dayRow['late_entry'] !== 1) {
    json_response(false, null, 'This day does not have a late penalty to excuse', 409);
}

if ((int) $dayRow['late_penalty_excused'] === 1) {
    json_response(false, null, 'Late penalty is already excused', 409);
}

$now = app_now();
$stmt = $pdo->prepare('
    UPDATE days
    SET late_penalty_excused = 1,
        late_excused_at = :late_excused_at,
        late_excused_by = :late_excused_by,
        late_excuse_note = :late_excuse_note,
        updated_at = :updated_at
    WHERE day = :day
');
$stmt->execute([
    ':late_excused_at' => $now,
    ':late_excused_by' => 'parent',
    ':late_excuse_note' => $excuseNote,
    ':updated_at' => $now,
    ':day' => $day,
]);

log_event($pdo, 'late_penalty_excused', [
    'day' => $day,
]);

json_response(true, [
    'day' => parent_day_row($pdo, $day),
    'summary' => parent_summary($pdo),
], null);

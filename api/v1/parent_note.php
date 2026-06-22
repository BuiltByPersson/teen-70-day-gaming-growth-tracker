<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');
require_parent_session();

$payload = read_json_body();
$day = validate_day($payload['day'] ?? null);
$parentNote = clean_text($payload['parent_note'] ?? null, 500) ?? '';

$pdo = db();
$now = app_now();

$stmt = $pdo->prepare('
    UPDATE days
    SET parent_note = :parent_note,
        updated_at = :updated_at
    WHERE day = :day
');
$stmt->execute([
    ':parent_note' => $parentNote,
    ':updated_at' => $now,
    ':day' => $day,
]);

log_event($pdo, 'parent_note_updated', [
    'day' => $day,
]);

json_response(true, [
    'day' => parent_day_row($pdo, $day),
], null);

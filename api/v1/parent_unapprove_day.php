<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');
require_parent_session();

$payload = read_json_body();
$day = validate_day($payload['day'] ?? null);

$pdo = db();
$now = app_now();

$stmt = $pdo->prepare('
    UPDATE days
    SET approved = 0,
        approved_at = NULL,
        approved_by = NULL,
        updated_at = :updated_at
    WHERE day = :day
');
$stmt->execute([
    ':updated_at' => $now,
    ':day' => $day,
]);

log_event($pdo, 'day_unapproved', [
    'day' => $day,
]);

json_response(true, [
    'day' => parent_day_row($pdo, $day),
    'summary' => parent_summary($pdo),
], null);

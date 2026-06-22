<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');
require_parent_session();

$pdo = db();
$payload = read_json_body();

$currentPassword = (string) ($payload['current_password'] ?? '');
$newPassword = (string) ($payload['new_password'] ?? '');

if ($currentPassword === '' || $newPassword === '') {
    json_response(false, null, 'Current and new password are required', 422);
}

if (strlen($newPassword) < 4 || strlen($newPassword) > 128) {
    json_response(false, null, 'New password must be 4 to 128 characters', 422);
}

$currentHash = get_setting($pdo, 'parent_password_hash');
if (!is_string($currentHash) || !password_verify($currentPassword, $currentHash)) {
    log_event($pdo, 'parent_password_change_failed');
    json_response(false, null, 'Current password is wrong', 401);
}

$stmt = $pdo->prepare('
    UPDATE settings
    SET value = :value,
        updated_at = :updated_at
    WHERE key = :key
');
$stmt->execute([
    ':value' => password_hash($newPassword, PASSWORD_DEFAULT),
    ':updated_at' => app_now(),
    ':key' => 'parent_password_hash',
]);

log_event($pdo, 'parent_password_changed');

json_response(true, [
    'changed' => true,
], null);

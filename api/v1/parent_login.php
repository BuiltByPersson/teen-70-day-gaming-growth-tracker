<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');

$pdo = db();
app_start_session();

$payload = read_json_body();
$password = (string) ($payload['password'] ?? '');

if ($_SESSION['parent_login_locked_until'] ?? false) {
    $lockedUntil = (int) $_SESSION['parent_login_locked_until'];
    if ($lockedUntil > time()) {
        json_response(false, null, 'Too many attempts. Try again shortly.', 429);
    }
    unset($_SESSION['parent_login_locked_until'], $_SESSION['parent_login_attempts']);
}

if ($password === '') {
    json_response(false, null, 'Password is required', 422);
}

$hash = get_setting($pdo, 'parent_password_hash');
$valid = is_string($hash) && password_verify($password, $hash);

if (!$valid) {
    $_SESSION['parent_login_attempts'] = (int) ($_SESSION['parent_login_attempts'] ?? 0) + 1;
    if ($_SESSION['parent_login_attempts'] >= 8) {
        $_SESSION['parent_login_locked_until'] = time() + 60;
    }

    log_event($pdo, 'parent_login_failed', [
        'attempts' => $_SESSION['parent_login_attempts'],
    ]);
    json_response(false, null, 'Wrong password', 401);
}

session_regenerate_id(true);
$_SESSION['parent_logged_in'] = true;
$_SESSION['parent_login_at'] = app_now();
unset($_SESSION['parent_login_attempts'], $_SESSION['parent_login_locked_until']);

log_event($pdo, 'parent_login', [
    'login_at' => $_SESSION['parent_login_at'],
]);

json_response(true, [
    'logged_in' => true,
    'login_at' => $_SESSION['parent_login_at'],
], null);

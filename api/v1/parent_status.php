<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('GET');

db();
app_start_session();

json_response(true, [
    'logged_in' => !empty($_SESSION['parent_logged_in']),
    'login_at' => $_SESSION['parent_login_at'] ?? null,
], null);

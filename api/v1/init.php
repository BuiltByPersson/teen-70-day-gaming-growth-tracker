<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('GET');

db();

json_response(true, [
    'database' => 'ready',
    'storage_protected' => is_file(STORAGE_DIR . DIRECTORY_SEPARATOR . '.htaccess'),
], null);

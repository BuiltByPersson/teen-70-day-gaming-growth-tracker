<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 2));
define('STORAGE_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
define('DB_PATH', STORAGE_DIR . DIRECTORY_SEPARATOR . 'gaming_growth70.sqlite');
define('APP_TOTAL_DAYS', 70);

$appConfigPath = __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
if (is_file($appConfigPath)) {
    require_once $appConfigPath;
}

function app_now(): string
{
    return gmdate('c');
}

function json_response(bool $ok, mixed $data = null, ?string $error = null, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }

    echo json_encode([
        'ok' => $ok,
        'data' => $data,
        'error' => $error,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function app_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function app_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('gaming_growth70_parent');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => app_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function parent_is_logged_in(): bool
{
    app_start_session();
    return !empty($_SESSION['parent_logged_in']);
}

function require_parent_session(): void
{
    if (!parent_is_logged_in()) {
        json_response(false, null, 'Parent login required', 401);
    }
}

function require_method(string $method): void
{
    $actual = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (strtoupper($actual) !== strtoupper($method)) {
        json_response(false, null, 'Method not allowed', 405);
    }
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_response(false, null, 'Invalid JSON body', 400);
    }

    return $data;
}

function bool_value(mixed $value): bool
{
    if (is_bool($value)) {
        return $value;
    }

    if (is_int($value)) {
        return $value === 1;
    }

    if (is_string($value)) {
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    return false;
}

function clean_text(mixed $value, int $limit = 255): ?string
{
    if ($value === null) {
        return null;
    }

    $text = trim((string) $value);
    if ($text === '') {
        return null;
    }

    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? $text;
    if (strlen($text) > $limit) {
        $text = substr($text, 0, $limit);
    }

    return $text;
}

function validate_day(mixed $value): int
{
    $day = filter_var($value, FILTER_VALIDATE_INT);
    if ($day === false || $day < 1 || $day > APP_TOTAL_DAYS) {
        json_response(false, null, 'Day must be between 1 and 70', 422);
    }

    return (int) $day;
}

function validate_week(mixed $value): int
{
    $week = filter_var($value, FILTER_VALIDATE_INT);
    if ($week === false || $week < 1 || $week > 10) {
        json_response(false, null, 'Week must be between 1 and 10', 422);
    }

    return (int) $week;
}

function phase_definitions(): array
{
    return [
        [
            'key' => 'setup',
            'name' => 'Setup / Baseline',
            'start' => 1,
            'end' => 7,
            'range' => 'Days 1-7',
            'purpose' => 'Create the baseline, record habits, and build the first review rhythm.',
            'unlock' => 'Finish the first week with real data and parent-approved balance.',
        ],
        [
            'key' => 'routine',
            'name' => 'Routine',
            'start' => 8,
            'end' => 14,
            'range' => 'Days 8-14',
            'purpose' => 'Turn sleep, warmup, ranked focus, and review into a repeatable day.',
            'unlock' => 'Keep the routine visible for a full week.',
        ],
        [
            'key' => 'mechanics',
            'name' => 'Mechanics',
            'start' => 15,
            'end' => 28,
            'range' => 'Days 15-28',
            'purpose' => 'Sharpen first contact, movement, aim discipline, and agent comfort.',
            'unlock' => 'Use the routine to support cleaner mechanics under pressure.',
        ],
        [
            'key' => 'gamesense',
            'name' => 'Gamesense',
            'start' => 29,
            'end' => 42,
            'range' => 'Days 29-42',
            'purpose' => 'Improve minimap awareness, trading, timing, and round plans.',
            'unlock' => 'Review enough rounds to find repeatable decisions.',
        ],
        [
            'key' => 'competitive',
            'name' => 'Competitive',
            'start' => 43,
            'end' => 56,
            'range' => 'Days 43-56',
            'purpose' => 'Test focus, attitude, and ranked execution without unhealthy grinding.',
            'unlock' => 'Show consistency when games get stressful.',
        ],
        [
            'key' => 'proof',
            'name' => 'Proof / Evaluation',
            'start' => 57,
            'end' => 70,
            'range' => 'Days 57-70',
            'purpose' => 'Compare the evidence, evaluate motivation, and choose the next step.',
            'unlock' => 'Complete the experiment with honest data.',
        ],
    ];
}

function phase_for_day(int $day): array
{
    foreach (phase_definitions() as $phase) {
        if ($day >= $phase['start'] && $day <= $phase['end']) {
            return $phase;
        }
    }

    return phase_definitions()[0];
}

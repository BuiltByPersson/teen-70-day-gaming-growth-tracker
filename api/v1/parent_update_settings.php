<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');
require_parent_session();

function validate_current_day_mode(mixed $value): string
{
    $mode = is_string($value) ? strtolower(trim($value)) : '';
    if (!in_array($mode, ['manual', 'auto'], true)) {
        json_response(false, null, 'Current day mode must be manual or auto', 422);
    }

    return $mode;
}

function validate_project_start_date(mixed $value): string
{
    if (!is_string($value) || trim($value) === '') {
        json_response(false, null, 'Project start date is required', 422);
    }

    $date = trim($value);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        json_response(false, null, 'Project start date must use YYYY-MM-DD', 422);
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Europe/Stockholm'));
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        json_response(false, null, 'Project start date must be a valid date', 422);
    }

    return $date;
}

$pdo = db();
$payload = read_json_body();
$existing = get_day_control_state($pdo);

$mode = array_key_exists('current_day_mode', $payload)
    ? validate_current_day_mode($payload['current_day_mode'])
    : $existing['current_day_mode'];

$currentDay = array_key_exists('current_day', $payload)
    ? validate_day($payload['current_day'])
    : (int) $existing['manual_current_day'];

$startDate = array_key_exists('project_start_date', $payload)
    ? validate_project_start_date($payload['project_start_date'])
    : $existing['project_start_date'];

$timezone = array_key_exists('project_timezone', $payload)
    ? (string) $payload['project_timezone']
    : $existing['project_timezone'];

if ($timezone !== 'Europe/Stockholm') {
    json_response(false, null, 'Project timezone must be Europe/Stockholm for v1', 422);
}

$rolloverTime = array_key_exists('day_rollover_time', $payload)
    ? (string) $payload['day_rollover_time']
    : '00:00';

if ($rolloverTime !== '00:00') {
    json_response(false, null, 'Day rollover time must be 00:00 for v1', 422);
}

set_setting($pdo, 'current_day_mode', $mode);
set_setting($pdo, 'current_day', (string) $currentDay);
set_setting($pdo, 'project_start_date', $startDate);
set_setting($pdo, 'project_timezone', $timezone);
set_setting($pdo, 'day_rollover_time', $rolloverTime);

log_event($pdo, 'parent_settings_updated', [
    'current_day_mode' => $mode,
    'current_day' => $currentDay,
    'project_start_date' => $startDate,
    'project_timezone' => $timezone,
    'day_rollover_time' => $rolloverTime,
]);

json_response(true, [
    'settings' => get_day_control_state($pdo),
    'summary' => parent_summary($pdo),
], null);

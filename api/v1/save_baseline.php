<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('POST');

function nullable_number(array $payload, string $key, float $min, float $max): int|float|null
{
    if (!array_key_exists($key, $payload) || $payload[$key] === '' || $payload[$key] === null) {
        return null;
    }

    if (!is_numeric($payload[$key])) {
        json_response(false, null, ucfirst(str_replace('_', ' ', $key)) . ' must be numeric', 422);
    }

    $number = (float) $payload[$key];
    if ($number < $min || $number > $max) {
        json_response(false, null, ucfirst(str_replace('_', ' ', $key)) . ' is outside the allowed range', 422);
    }

    return floor($number) === $number ? (int) $number : $number;
}

$payload = read_json_body();
$day = validate_day($payload['day'] ?? null);

$baseline = [
    'sleep_hours' => nullable_number($payload, 'sleep_hours', 0, 14),
    'sleep_quality' => nullable_number($payload, 'sleep_quality', 1, 10),
    'exercise_minutes' => nullable_number($payload, 'exercise_minutes', 0, 600),
    'valorant_minutes' => nullable_number($payload, 'valorant_minutes', 0, 1440),
    'ranked_matches' => nullable_number($payload, 'ranked_matches', 0, 30),
    'wins' => nullable_number($payload, 'wins', 0, 30),
    'losses' => nullable_number($payload, 'losses', 0, 30),
    'rr_change' => nullable_number($payload, 'rr_change', -300, 300),
    'main_agent' => clean_text($payload['main_agent'] ?? null, 80),
    'main_map' => clean_text($payload['main_map'] ?? null, 80),
    'hs_percent' => nullable_number($payload, 'hs_percent', 0, 100),
    'adr' => nullable_number($payload, 'adr', 0, 500),
    'kd' => nullable_number($payload, 'kd', 0, 10),
    'kast_percent' => nullable_number($payload, 'kast_percent', 0, 100),
    'competitive_lobby_avg_rank_tier' => nullable_number($payload, 'competitive_lobby_avg_rank_tier', 0, 50),
    'competitive_lobby_avg_rank' => clean_text($payload['competitive_lobby_avg_rank'] ?? null, 80),
    'competitive_lobby_players_count' => nullable_number($payload, 'competitive_lobby_players_count', 0, 100),
    'dm_matches' => nullable_number($payload, 'dm_matches', 0, 30),
    'dm_kills' => nullable_number($payload, 'dm_kills', 0, 1000),
    'dm_deaths' => nullable_number($payload, 'dm_deaths', 0, 1000),
    'dm_kd' => nullable_number($payload, 'dm_kd', 0, 100),
    'dm_hs_percent' => nullable_number($payload, 'dm_hs_percent', 0, 100),
    'dm_kills_per_minute' => nullable_number($payload, 'dm_kills_per_minute', 0, 50),
    'dm_lobby_highest_rank_tier' => nullable_number($payload, 'dm_lobby_highest_rank_tier', 0, 50),
    'dm_lobby_highest_rank' => clean_text($payload['dm_lobby_highest_rank'] ?? null, 80),
    'dm_lobby_players_count' => nullable_number($payload, 'dm_lobby_players_count', 0, 100),
    'focus_level' => nullable_number($payload, 'focus_level', 1, 10),
    'tilt_level' => nullable_number($payload, 'tilt_level', 1, 10),
    'vod_reviewed' => bool_value($payload['vod_reviewed'] ?? false) ? 1 : 0,
    'biggest_mistake' => clean_text($payload['biggest_mistake'] ?? null, 500),
    'one_fix_tomorrow' => clean_text($payload['one_fix_tomorrow'] ?? null, 500),
];

$pdo = db();
$activeDay = get_active_day($pdo);
if ($day !== $activeDay) {
    json_response(false, null, 'Cannot save to inactive day from the player dashboard.', 409);
}

$now = app_now();
$stmt = $pdo->prepare('
    INSERT INTO baseline_logs (
      day,
      sleep_hours,
      sleep_quality,
      exercise_minutes,
      valorant_minutes,
      ranked_matches,
      wins,
      losses,
      rr_change,
      main_agent,
      main_map,
      hs_percent,
      adr,
      kd,
      kast_percent,
      competitive_lobby_avg_rank_tier,
      competitive_lobby_avg_rank,
      competitive_lobby_players_count,
      dm_matches,
      dm_kills,
      dm_deaths,
      dm_kd,
      dm_hs_percent,
      dm_kills_per_minute,
      dm_lobby_highest_rank_tier,
      dm_lobby_highest_rank,
      dm_lobby_players_count,
      focus_level,
      tilt_level,
      vod_reviewed,
      biggest_mistake,
      one_fix_tomorrow,
      updated_at
    ) VALUES (
      :day,
      :sleep_hours,
      :sleep_quality,
      :exercise_minutes,
      :valorant_minutes,
      :ranked_matches,
      :wins,
      :losses,
      :rr_change,
      :main_agent,
      :main_map,
      :hs_percent,
      :adr,
      :kd,
      :kast_percent,
      :competitive_lobby_avg_rank_tier,
      :competitive_lobby_avg_rank,
      :competitive_lobby_players_count,
      :dm_matches,
      :dm_kills,
      :dm_deaths,
      :dm_kd,
      :dm_hs_percent,
      :dm_kills_per_minute,
      :dm_lobby_highest_rank_tier,
      :dm_lobby_highest_rank,
      :dm_lobby_players_count,
      :focus_level,
      :tilt_level,
      :vod_reviewed,
      :biggest_mistake,
      :one_fix_tomorrow,
      :updated_at
    )
    ON CONFLICT(day) DO UPDATE SET
      sleep_hours = excluded.sleep_hours,
      sleep_quality = excluded.sleep_quality,
      exercise_minutes = excluded.exercise_minutes,
      valorant_minutes = excluded.valorant_minutes,
      ranked_matches = excluded.ranked_matches,
      wins = excluded.wins,
      losses = excluded.losses,
      rr_change = excluded.rr_change,
      main_agent = excluded.main_agent,
      main_map = excluded.main_map,
      hs_percent = excluded.hs_percent,
      adr = excluded.adr,
      kd = excluded.kd,
      kast_percent = excluded.kast_percent,
      competitive_lobby_avg_rank_tier = excluded.competitive_lobby_avg_rank_tier,
      competitive_lobby_avg_rank = excluded.competitive_lobby_avg_rank,
      competitive_lobby_players_count = excluded.competitive_lobby_players_count,
      dm_matches = excluded.dm_matches,
      dm_kills = excluded.dm_kills,
      dm_deaths = excluded.dm_deaths,
      dm_kd = excluded.dm_kd,
      dm_hs_percent = excluded.dm_hs_percent,
      dm_kills_per_minute = excluded.dm_kills_per_minute,
      dm_lobby_highest_rank_tier = excluded.dm_lobby_highest_rank_tier,
      dm_lobby_highest_rank = excluded.dm_lobby_highest_rank,
      dm_lobby_players_count = excluded.dm_lobby_players_count,
      focus_level = excluded.focus_level,
      tilt_level = excluded.tilt_level,
      vod_reviewed = excluded.vod_reviewed,
      biggest_mistake = excluded.biggest_mistake,
      one_fix_tomorrow = excluded.one_fix_tomorrow,
      updated_at = excluded.updated_at
');

$stmt->execute([
    ':day' => $day,
    ':sleep_hours' => $baseline['sleep_hours'],
    ':sleep_quality' => $baseline['sleep_quality'],
    ':exercise_minutes' => $baseline['exercise_minutes'],
    ':valorant_minutes' => $baseline['valorant_minutes'],
    ':ranked_matches' => $baseline['ranked_matches'],
    ':wins' => $baseline['wins'],
    ':losses' => $baseline['losses'],
    ':rr_change' => $baseline['rr_change'],
    ':main_agent' => $baseline['main_agent'],
    ':main_map' => $baseline['main_map'],
    ':hs_percent' => $baseline['hs_percent'],
    ':adr' => $baseline['adr'],
    ':kd' => $baseline['kd'],
    ':kast_percent' => $baseline['kast_percent'],
    ':competitive_lobby_avg_rank_tier' => $baseline['competitive_lobby_avg_rank_tier'],
    ':competitive_lobby_avg_rank' => $baseline['competitive_lobby_avg_rank'],
    ':competitive_lobby_players_count' => $baseline['competitive_lobby_players_count'],
    ':dm_matches' => $baseline['dm_matches'],
    ':dm_kills' => $baseline['dm_kills'],
    ':dm_deaths' => $baseline['dm_deaths'],
    ':dm_kd' => $baseline['dm_kd'],
    ':dm_hs_percent' => $baseline['dm_hs_percent'],
    ':dm_kills_per_minute' => $baseline['dm_kills_per_minute'],
    ':dm_lobby_highest_rank_tier' => $baseline['dm_lobby_highest_rank_tier'],
    ':dm_lobby_highest_rank' => $baseline['dm_lobby_highest_rank'],
    ':dm_lobby_players_count' => $baseline['dm_lobby_players_count'],
    ':focus_level' => $baseline['focus_level'],
    ':tilt_level' => $baseline['tilt_level'],
    ':vod_reviewed' => $baseline['vod_reviewed'],
    ':biggest_mistake' => $baseline['biggest_mistake'],
    ':one_fix_tomorrow' => $baseline['one_fix_tomorrow'],
    ':updated_at' => $now,
]);

log_event($pdo, 'baseline_saved', ['day' => $day]);

$savedStmt = $pdo->prepare('SELECT * FROM baseline_logs WHERE day = :day');
$savedStmt->execute([':day' => $day]);

json_response(true, [
    'baseline' => $savedStmt->fetch(),
], null);

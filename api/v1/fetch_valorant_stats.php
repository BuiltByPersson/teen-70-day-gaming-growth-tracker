<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

require_method('GET');

const HENRIK_MAX_MATCHES = 10;

function henrik_config_value(string $constant): string
{
    return defined($constant) ? trim((string) constant($constant)) : '';
}

function henrik_is_configured_key(string $apiKey): bool
{
    return $apiKey !== '' && !str_contains($apiKey, 'PASTE_');
}

function henrik_http_get(string $url, string $apiKey): array
{
    $headers = [
        'Accept: application/json',
        'Authorization: ' . $apiKey,
    ];

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_USERAGENT => 'teen-gaming-growth-70/1.0',
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'status' => $status,
            'body' => $raw === false ? null : (string) $raw,
            'error' => $raw === false ? ($error ?: 'Unknown cURL error') : null,
        ];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $headers),
            'ignore_errors' => true,
            'timeout' => 12,
        ],
    ]);

    $raw = file_get_contents($url, false, $context);
    $status = 0;
    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
            $status = (int) $matches[1];
            break;
        }
    }

    return [
        'status' => $status,
        'body' => $raw === false ? null : (string) $raw,
        'error' => $raw === false ? 'Could not connect to HenrikDev API.' : null,
    ];
}

function henrik_extract_matches(array $body): array
{
    if (isset($body['data']) && is_array($body['data']) && array_is_list($body['data'])) {
        return $body['data'];
    }

    if (isset($body['data']['matches']) && is_array($body['data']['matches'])) {
        return $body['data']['matches'];
    }

    if (isset($body['matches']) && is_array($body['matches'])) {
        return $body['matches'];
    }

    return [];
}

function henrik_value_at(array $source, string $path): mixed
{
    $current = $source;
    foreach (explode('.', $path) as $part) {
        if (!is_array($current) || !array_key_exists($part, $current)) {
            return null;
        }
        $current = $current[$part];
    }

    return $current;
}

function henrik_string_at(array $source, array $paths): ?string
{
    foreach ($paths as $path) {
        $value = henrik_value_at($source, $path);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
    }

    return null;
}

function henrik_number_at(array $source, array $paths): ?float
{
    foreach ($paths as $path) {
        $value = henrik_value_at($source, $path);
        if (is_numeric($value)) {
            return (float) $value;
        }
    }

    return null;
}

function henrik_bool_at(array $source, array $paths): ?bool
{
    foreach ($paths as $path) {
        $value = henrik_value_at($source, $path);
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['true', '1', 'yes', 'won', 'win'], true)) {
                return true;
            }
            if (in_array($normalized, ['false', '0', 'no', 'lost', 'loss'], true)) {
                return false;
            }
        }
    }

    return null;
}

function henrik_normalize_tag(string $tag): string
{
    return ltrim(strtolower(trim($tag)), '#');
}

function henrik_display_name(array $player): string
{
    $name = henrik_string_at($player, ['name', 'gameName', 'game_name', 'riot_name']);
    $tag = henrik_string_at($player, ['tag', 'tagLine', 'tagline', 'riot_tag']);

    if ($name !== null && $tag !== null) {
        return strtolower($name . '#' . henrik_normalize_tag($tag));
    }

    $display = henrik_string_at($player, ['player_display_name', 'display_name', 'riot_id']);
    return $display === null ? '' : strtolower(str_replace(' ', '', $display));
}

function henrik_player_matches(array $player, string $riotName, string $riotTag): bool
{
    return henrik_display_name($player) === strtolower($riotName . '#' . henrik_normalize_tag($riotTag));
}

function henrik_match_players(array $match): array
{
    $players = [];

    if (isset($match['players']['all_players']) && is_array($match['players']['all_players'])) {
        return $match['players']['all_players'];
    }

    if (isset($match['players']) && is_array($match['players']) && array_is_list($match['players'])) {
        return $match['players'];
    }

    foreach (['red', 'blue'] as $team) {
        if (isset($match['players'][$team]) && is_array($match['players'][$team])) {
            $players = array_merge($players, $match['players'][$team]);
        }
    }

    return $players;
}

function henrik_find_player(array $match, string $riotName, string $riotTag): ?array
{
    foreach (henrik_match_players($match) as $player) {
        if (is_array($player) && henrik_player_matches($player, $riotName, $riotTag)) {
            return $player;
        }
    }

    return null;
}

function henrik_match_local_date(array $match, DateTimeZone $timezone): ?string
{
    $timestamp = henrik_number_at($match, ['metadata.game_start', 'metadata.game_start_in_ms']);
    if ($timestamp !== null) {
        if ($timestamp > 9999999999) {
            $timestamp = $timestamp / 1000;
        }

        return (new DateTimeImmutable('@' . (int) $timestamp))
            ->setTimezone($timezone)
            ->format('Y-m-d');
    }

    $startedAt = henrik_string_at($match, ['metadata.started_at', 'metadata.game_start_patched']);
    if ($startedAt === null) {
        return null;
    }

    try {
        return (new DateTimeImmutable($startedAt))->setTimezone($timezone)->format('Y-m-d');
    } catch (Exception $exception) {
        return null;
    }
}

function henrik_select_matches(array $matches, string $scope, int $limit, DateTimeZone $timezone): array
{
    $matches = array_slice($matches, 0, $limit);
    if ($scope === 'recent') {
        return $matches;
    }

    $today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');
    return array_values(array_filter($matches, static function (array $match) use ($timezone, $today): bool {
        return henrik_match_local_date($match, $timezone) === $today;
    }));
}

function henrik_round_count(array $match): int
{
    $rounds = henrik_number_at($match, ['metadata.rounds_played']);
    if ($rounds !== null && $rounds > 0) {
        return (int) $rounds;
    }

    if (isset($match['rounds']) && is_array($match['rounds'])) {
        return count($match['rounds']);
    }

    return 0;
}

function henrik_match_minutes(array $match, array $player): float
{
    $duration = henrik_number_at($match, ['metadata.game_length', 'metadata.game_length_in_ms']);
    if ($duration !== null && $duration > 0) {
        return $duration > 10000 ? $duration / 60000 : $duration / 60;
    }

    $milliseconds = henrik_number_at($player, ['session_playtime.milliseconds', 'session_playtime_in_ms']);
    if ($milliseconds !== null && $milliseconds > 0) {
        return $milliseconds / 60000;
    }

    $seconds = henrik_number_at($player, ['session_playtime.seconds']);
    if ($seconds !== null && $seconds > 0) {
        return $seconds / 60;
    }

    $minutes = henrik_number_at($player, ['session_playtime.minutes']);
    return $minutes !== null && $minutes > 0 ? $minutes : 0.0;
}

function henrik_player_team(array $player): ?string
{
    $team = henrik_string_at($player, ['team', 'team_id']);
    return $team === null ? null : strtolower($team);
}

function henrik_player_won(array $match, array $player): ?bool
{
    $team = henrik_player_team($player);
    if ($team === null) {
        return null;
    }

    foreach (['has_won', 'won'] as $winKey) {
        $value = henrik_bool_at($match, ['teams.' . $team . '.' . $winKey]);
        if ($value !== null) {
            return $value;
        }
    }

    if (isset($match['teams']) && is_array($match['teams']) && array_is_list($match['teams'])) {
        foreach ($match['teams'] as $teamRow) {
            if (!is_array($teamRow)) {
                continue;
            }

            $teamId = henrik_string_at($teamRow, ['team_id', 'team']);
            if ($teamId !== null && strtolower($teamId) === $team) {
                return henrik_bool_at($teamRow, ['won', 'has_won']);
            }
        }
    }

    $winningTeam = henrik_string_at($match, ['metadata.winning_team', 'winning_team']);
    if ($winningTeam !== null) {
        return strtolower($winningTeam) === $team;
    }

    return null;
}

function henrik_count_frequency(array &$counts, ?string $value): void
{
    if ($value === null || trim($value) === '') {
        return;
    }

    $value = trim($value);
    $counts[$value] = ($counts[$value] ?? 0) + 1;
}

function henrik_most_common(array $counts): ?string
{
    if ($counts === []) {
        return null;
    }

    arsort($counts);
    return (string) array_key_first($counts);
}

function henrik_rank_name(int $tier): ?string
{
    $ranks = [
        0 => 'Unrated',
        3 => 'Iron 1',
        4 => 'Iron 2',
        5 => 'Iron 3',
        6 => 'Bronze 1',
        7 => 'Bronze 2',
        8 => 'Bronze 3',
        9 => 'Silver 1',
        10 => 'Silver 2',
        11 => 'Silver 3',
        12 => 'Gold 1',
        13 => 'Gold 2',
        14 => 'Gold 3',
        15 => 'Platinum 1',
        16 => 'Platinum 2',
        17 => 'Platinum 3',
        18 => 'Diamond 1',
        19 => 'Diamond 2',
        20 => 'Diamond 3',
        21 => 'Ascendant 1',
        22 => 'Ascendant 2',
        23 => 'Ascendant 3',
        24 => 'Immortal 1',
        25 => 'Immortal 2',
        26 => 'Immortal 3',
        27 => 'Radiant',
    ];

    return $ranks[$tier] ?? null;
}

function henrik_player_rank(array $player): ?array
{
    $tier = henrik_number_at($player, ['currenttier', 'tier.id']);
    if ($tier === null || $tier <= 0) {
        return null;
    }

    $tier = (int) $tier;
    $name = henrik_string_at($player, ['currenttier_patched', 'tier.name']) ?? henrik_rank_name($tier);

    return [
        'tier' => $tier,
        'name' => $name,
    ];
}

function henrik_lobby_context(array $matches, string $riotName, string $riotTag): array
{
    $tiers = [];
    $highestTier = null;
    $highestRank = null;

    foreach ($matches as $match) {
        if (!is_array($match) || henrik_find_player($match, $riotName, $riotTag) === null) {
            continue;
        }

        foreach (henrik_match_players($match) as $player) {
            if (!is_array($player) || henrik_player_matches($player, $riotName, $riotTag)) {
                continue;
            }

            $rank = henrik_player_rank($player);
            if ($rank === null) {
                continue;
            }

            $tiers[] = $rank['tier'];
            if ($highestTier === null || $rank['tier'] > $highestTier) {
                $highestTier = $rank['tier'];
                $highestRank = $rank['name'];
            }
        }
    }

    $average = $tiers === [] ? null : round(array_sum($tiers) / count($tiers), 1);
    $averageName = $average === null ? null : henrik_rank_name((int) round($average));

    return [
        'average_rank_tier' => $average,
        'average_rank' => $averageName,
        'highest_rank_tier' => $highestTier,
        'highest_rank' => $highestRank,
        'players_count' => count($tiers),
    ];
}

function henrik_player_ref(array $player): array
{
    return [
        'puuid' => strtolower((string) (henrik_string_at($player, ['puuid']) ?? '')),
        'display' => henrik_display_name($player),
        'team' => henrik_player_team($player),
    ];
}

function henrik_ref_matches(array $source, array $ref, array $puuidPaths, array $displayPaths): bool
{
    foreach ($puuidPaths as $path) {
        $puuid = strtolower((string) (henrik_string_at($source, [$path]) ?? ''));
        if ($ref['puuid'] !== '' && $puuid === $ref['puuid']) {
            return true;
        }
    }

    foreach ($displayPaths as $path) {
        $display = strtolower(str_replace(' ', '', (string) (henrik_string_at($source, [$path]) ?? '')));
        if ($ref['display'] !== '' && $display === $ref['display']) {
            return true;
        }
    }

    return false;
}

function henrik_round_kill_events(array $round): array
{
    if (isset($round['kills']) && is_array($round['kills'])) {
        return $round['kills'];
    }

    $events = [];
    if (isset($round['player_stats']) && is_array($round['player_stats'])) {
        foreach ($round['player_stats'] as $playerStats) {
            if (is_array($playerStats) && isset($playerStats['kill_events']) && is_array($playerStats['kill_events'])) {
                $events = array_merge($events, $playerStats['kill_events']);
            }
        }
    }

    return $events;
}

function henrik_match_kast_counts(array $match, array $player): ?array
{
    if (!isset($match['rounds']) || !is_array($match['rounds'])) {
        return null;
    }

    $ref = henrik_player_ref($player);
    $kastRounds = 0;
    $roundCount = 0;

    foreach ($match['rounds'] as $round) {
        if (!is_array($round)) {
            continue;
        }

        $roundCount++;
        $events = henrik_round_kill_events($round);
        $killed = false;
        $assisted = false;
        $survived = true;
        $traded = false;
        $deathEvent = null;

        foreach ($events as $event) {
            if (!is_array($event)) {
                continue;
            }

            if (henrik_ref_matches($event, $ref, ['killer_puuid'], ['killer_display_name'])) {
                $killed = true;
            }

            if (henrik_ref_matches($event, $ref, ['victim_puuid'], ['victim_display_name'])) {
                $survived = false;
                $deathEvent = $event;
            }

            foreach (($event['assistants'] ?? []) as $assistant) {
                if (is_array($assistant) && henrik_ref_matches($assistant, $ref, ['assistant_puuid'], ['assistant_display_name'])) {
                    $assisted = true;
                    break;
                }
            }
        }

        if ($deathEvent !== null && $ref['team'] !== null) {
            $deathTime = henrik_number_at($deathEvent, ['kill_time_in_round']);
            $killerPuuid = strtolower((string) (henrik_string_at($deathEvent, ['killer_puuid']) ?? ''));

            foreach ($events as $event) {
                if (!is_array($event)) {
                    continue;
                }

                $victimPuuid = strtolower((string) (henrik_string_at($event, ['victim_puuid']) ?? ''));
                $killerTeam = strtolower((string) (henrik_string_at($event, ['killer_team']) ?? ''));
                $killTime = henrik_number_at($event, ['kill_time_in_round']);

                if ($killerPuuid !== '' && $victimPuuid === $killerPuuid && $killerTeam === $ref['team']) {
                    if ($deathTime === null || $killTime === null || ($killTime >= $deathTime && ($killTime - $deathTime) <= 5000)) {
                        $traded = true;
                        break;
                    }
                }
            }
        }

        if ($killed || $assisted || $survived || $traded) {
            $kastRounds++;
        }
    }

    return $roundCount > 0 ? ['rounds' => $roundCount, 'kast_rounds' => $kastRounds] : null;
}

function henrik_empty_competitive_stats(string $scope, int $returnedCount, string $today, ?string $error = null): array
{
    return [
        'ok' => $error === null,
        'mode' => 'competitive',
        'ranked_matches' => 0,
        'wins' => 0,
        'losses' => 0,
        'rr_change' => null,
        'hs_percent' => null,
        'adr' => null,
        'kd' => null,
        'kast_percent' => null,
        'main_agent' => null,
        'main_map' => null,
        'matches_considered' => 0,
        'matches_selected' => 0,
        'matches_returned' => $returnedCount,
        'scope' => $scope,
        'date' => $today,
        'lobby_context' => henrik_empty_lobby_context(),
        'message' => $error ?? ($scope === 'today' ? 'No competitive matches found for today.' : 'No matching competitive matches found.'),
    ];
}

function henrik_empty_deathmatch_stats(string $scope, int $returnedCount, string $today, ?string $error = null): array
{
    return [
        'ok' => $error === null,
        'mode' => 'deathmatch',
        'dm_matches' => 0,
        'dm_kills' => 0,
        'dm_deaths' => 0,
        'dm_kd' => null,
        'dm_hs_percent' => null,
        'dm_kills_per_minute' => null,
        'matches_considered' => 0,
        'matches_selected' => 0,
        'matches_returned' => $returnedCount,
        'scope' => $scope,
        'date' => $today,
        'lobby_context' => henrik_empty_lobby_context(),
        'message' => $error ?? ($scope === 'today' ? 'No deathmatch games found for today.' : 'No matching deathmatch games found.'),
    ];
}

function henrik_empty_lobby_context(): array
{
    return [
        'average_rank_tier' => null,
        'average_rank' => null,
        'highest_rank_tier' => null,
        'highest_rank' => null,
        'players_count' => 0,
    ];
}

function henrik_calculate_competitive_stats(array $matches, string $riotName, string $riotTag, string $scope, int $returnedCount, string $today): array
{
    $matchCount = 0;
    $wins = 0;
    $losses = 0;
    $kills = 0.0;
    $deaths = 0.0;
    $headshots = 0.0;
    $bodyshots = 0.0;
    $legshots = 0.0;
    $damageMade = 0.0;
    $damageRounds = 0;
    $kastRounds = 0;
    $kastTotalRounds = 0;
    $agentCounts = [];
    $mapCounts = [];

    foreach ($matches as $match) {
        if (!is_array($match)) {
            continue;
        }

        $player = henrik_find_player($match, $riotName, $riotTag);
        if ($player === null) {
            continue;
        }

        $matchCount++;
        $rounds = henrik_round_count($match);

        $win = henrik_player_won($match, $player);
        if ($win === true) {
            $wins++;
        } elseif ($win === false) {
            $losses++;
        }

        $kills += henrik_number_at($player, ['stats.kills', 'kills']) ?? 0;
        $deaths += henrik_number_at($player, ['stats.deaths', 'deaths']) ?? 0;
        $headshots += henrik_number_at($player, ['stats.headshots', 'headshots']) ?? 0;
        $bodyshots += henrik_number_at($player, ['stats.bodyshots', 'bodyshots']) ?? 0;
        $legshots += henrik_number_at($player, ['stats.legshots', 'legshots']) ?? 0;

        $damage = henrik_number_at($player, ['damage_made', 'stats.damage.dealt', 'stats.damage']);
        if ($damage !== null && $rounds > 0) {
            $damageMade += $damage;
            $damageRounds += $rounds;
        }

        $kast = henrik_match_kast_counts($match, $player);
        if ($kast !== null) {
            $kastRounds += (int) $kast['kast_rounds'];
            $kastTotalRounds += (int) $kast['rounds'];
        }

        henrik_count_frequency($agentCounts, henrik_string_at($player, ['agent.name', 'character']));
        henrik_count_frequency($mapCounts, henrik_string_at($match, ['metadata.map.name', 'metadata.map']));
    }

    $shots = $headshots + $bodyshots + $legshots;
    $data = henrik_empty_competitive_stats($scope, $returnedCount, $today);

    return array_merge($data, [
        'ranked_matches' => $matchCount,
        'wins' => $wins,
        'losses' => $losses,
        'hs_percent' => $shots > 0 ? round(($headshots / $shots) * 100, 1) : null,
        'adr' => $damageRounds > 0 ? round($damageMade / $damageRounds, 1) : null,
        'kd' => $deaths > 0 ? round($kills / $deaths, 2) : ($kills > 0 ? round($kills, 2) : null),
        'kast_percent' => $kastTotalRounds > 0 ? round(($kastRounds / $kastTotalRounds) * 100, 1) : null,
        'main_agent' => henrik_most_common($agentCounts),
        'main_map' => henrik_most_common($mapCounts),
        'matches_considered' => $matchCount,
        'matches_selected' => count($matches),
        'lobby_context' => henrik_lobby_context($matches, $riotName, $riotTag),
        'message' => $matchCount > 0
            ? 'Fetched competitive match stats. RR change still needs manual entry.'
            : ($scope === 'today' ? 'No competitive matches found for today.' : 'No matching competitive matches found.'),
    ]);
}

function henrik_calculate_deathmatch_stats(array $matches, string $riotName, string $riotTag, string $scope, int $returnedCount, string $today): array
{
    $matchCount = 0;
    $kills = 0.0;
    $deaths = 0.0;
    $headshots = 0.0;
    $bodyshots = 0.0;
    $legshots = 0.0;
    $minutes = 0.0;

    foreach ($matches as $match) {
        if (!is_array($match)) {
            continue;
        }

        $player = henrik_find_player($match, $riotName, $riotTag);
        if ($player === null) {
            continue;
        }

        $matchCount++;
        $kills += henrik_number_at($player, ['stats.kills', 'kills']) ?? 0;
        $deaths += henrik_number_at($player, ['stats.deaths', 'deaths']) ?? 0;
        $headshots += henrik_number_at($player, ['stats.headshots', 'headshots']) ?? 0;
        $bodyshots += henrik_number_at($player, ['stats.bodyshots', 'bodyshots']) ?? 0;
        $legshots += henrik_number_at($player, ['stats.legshots', 'legshots']) ?? 0;
        $minutes += henrik_match_minutes($match, $player);
    }

    $shots = $headshots + $bodyshots + $legshots;
    $data = henrik_empty_deathmatch_stats($scope, $returnedCount, $today);

    return array_merge($data, [
        'dm_matches' => $matchCount,
        'dm_kills' => (int) $kills,
        'dm_deaths' => (int) $deaths,
        'dm_kd' => $deaths > 0 ? round($kills / $deaths, 2) : ($kills > 0 ? round($kills, 2) : null),
        'dm_hs_percent' => $shots > 0 ? round(($headshots / $shots) * 100, 1) : null,
        'dm_kills_per_minute' => $minutes > 0 ? round($kills / $minutes, 2) : null,
        'matches_considered' => $matchCount,
        'matches_selected' => count($matches),
        'lobby_context' => henrik_lobby_context($matches, $riotName, $riotTag),
        'message' => $matchCount > 0
            ? 'Fetched deathmatch mechanics stats.'
            : ($scope === 'today' ? 'No deathmatch games found for today.' : 'No matching deathmatch games found.'),
    ]);
}

function henrik_fetch_mode_matches(string $mode, string $region, string $riotName, string $riotTag, string $apiKey, int $limit, string $scope, DateTimeZone $timezone): array
{
    $url = sprintf(
        'https://api.henrikdev.xyz/valorant/v3/matches/%s/%s/%s?mode=%s&size=%d',
        rawurlencode($region),
        rawurlencode($riotName),
        rawurlencode(henrik_normalize_tag($riotTag)),
        rawurlencode($mode),
        $limit
    );

    $response = henrik_http_get($url, $apiKey);
    if ($response['error'] !== null) {
        return [
            'ok' => false,
            'matches' => [],
            'matches_returned' => 0,
            'error' => $response['error'],
        ];
    }

    $body = json_decode((string) $response['body'], true);
    if (!is_array($body)) {
        return [
            'ok' => false,
            'matches' => [],
            'matches_returned' => 0,
            'error' => 'HenrikDev API returned invalid JSON.',
        ];
    }

    $status = (int) ($response['status'] ?: ($body['status'] ?? 0));
    if ($status >= 400) {
        return [
            'ok' => false,
            'matches' => [],
            'matches_returned' => 0,
            'error' => 'HenrikDev ' . $mode . ' request failed with HTTP ' . $status . '.',
        ];
    }

    $matches = henrik_extract_matches($body);
    return [
        'ok' => true,
        'matches' => henrik_select_matches($matches, $scope, $limit, $timezone),
        'matches_returned' => count($matches),
        'error' => null,
    ];
}

function henrik_match_id(array $match): string
{
    $id = henrik_string_at($match, ['metadata.matchid', 'metadata.match_id', 'metadata.id', 'match_id']);
    return $id !== null ? $id : hash('sha256', json_encode($match, JSON_UNESCAPED_SLASHES) ?: uniqid('match', true));
}

function henrik_match_timestamp_iso(array $match): string
{
    $timestamp = henrik_number_at($match, ['metadata.game_start', 'metadata.game_start_in_ms']);
    if ($timestamp !== null) {
        if ($timestamp > 9999999999) {
            $timestamp = $timestamp / 1000;
        }

        return (new DateTimeImmutable('@' . (int) $timestamp))->format('c');
    }

    $startedAt = henrik_string_at($match, ['metadata.started_at', 'metadata.game_start_patched']);
    if ($startedAt !== null) {
        try {
            return (new DateTimeImmutable($startedAt))->format('c');
        } catch (Exception $exception) {
            return app_now();
        }
    }

    return app_now();
}

function henrik_match_history_row(array $match, array $player, string $mode, string $riotName, string $riotTag): array
{
    $rounds = henrik_round_count($match);
    $kills = (int) (henrik_number_at($player, ['stats.kills', 'kills']) ?? 0);
    $deaths = (int) (henrik_number_at($player, ['stats.deaths', 'deaths']) ?? 0);
    $headshots = (float) (henrik_number_at($player, ['stats.headshots', 'headshots']) ?? 0);
    $bodyshots = (float) (henrik_number_at($player, ['stats.bodyshots', 'bodyshots']) ?? 0);
    $legshots = (float) (henrik_number_at($player, ['stats.legshots', 'legshots']) ?? 0);
    $shots = $headshots + $bodyshots + $legshots;
    $damage = henrik_number_at($player, ['damage_made', 'stats.damage.dealt', 'stats.damage']);
    $kast = $mode === 'competitive' ? henrik_match_kast_counts($match, $player) : null;
    $duration = henrik_match_minutes($match, $player);
    $context = henrik_lobby_context([$match], $riotName, $riotTag);

    return [
        'match_id' => henrik_match_id($match),
        'game_mode' => $mode,
        'match_timestamp' => henrik_match_timestamp_iso($match),
        'agent' => henrik_string_at($player, ['agent.name', 'character']) ?? 'Unknown',
        'map' => henrik_string_at($match, ['metadata.map.name', 'metadata.map']) ?? 'Unknown',
        'kills' => $kills,
        'deaths' => $deaths,
        'hs_percent' => $shots > 0 ? round(($headshots / $shots) * 100, 1) : null,
        'adr' => $mode === 'competitive' && $damage !== null && $rounds > 0 ? round($damage / $rounds, 1) : null,
        'kast_percent' => $kast !== null && $kast['rounds'] > 0 ? round(($kast['kast_rounds'] / $kast['rounds']) * 100, 1) : null,
        'lobby_avg_tier_id' => $context['average_rank_tier'],
        'lobby_highest_tier_id' => $context['highest_rank_tier'],
        'duration_minutes' => $duration > 0 ? round($duration, 2) : null,
        'kills_per_minute' => $duration > 0 ? round($kills / $duration, 2) : null,
        'won' => henrik_player_won($match, $player) === true ? 1 : 0,
    ];
}

function henrik_store_match_history(PDO $pdo, int $day, string $mode, array $matches, string $riotName, string $riotTag): int
{
    $stmt = $pdo->prepare('
        INSERT OR IGNORE INTO match_history (
          match_id,
          day,
          game_mode,
          match_timestamp,
          agent,
          map,
          kills,
          deaths,
          hs_percent,
          adr,
          kast_percent,
          lobby_avg_tier_id,
          lobby_highest_tier_id,
          duration_minutes,
          kills_per_minute,
          won,
          created_at
        ) VALUES (
          :match_id,
          :day,
          :game_mode,
          :match_timestamp,
          :agent,
          :map,
          :kills,
          :deaths,
          :hs_percent,
          :adr,
          :kast_percent,
          :lobby_avg_tier_id,
          :lobby_highest_tier_id,
          :duration_minutes,
          :kills_per_minute,
          :won,
          :created_at
        )
    ');

    $inserted = 0;
    foreach ($matches as $match) {
        if (!is_array($match)) {
            continue;
        }

        $player = henrik_find_player($match, $riotName, $riotTag);
        if ($player === null) {
            continue;
        }

        $row = henrik_match_history_row($match, $player, $mode, $riotName, $riotTag);
        $stmt->execute([
            ':match_id' => $row['match_id'],
            ':day' => $day,
            ':game_mode' => $row['game_mode'],
            ':match_timestamp' => $row['match_timestamp'],
            ':agent' => $row['agent'],
            ':map' => $row['map'],
            ':kills' => $row['kills'],
            ':deaths' => $row['deaths'],
            ':hs_percent' => $row['hs_percent'],
            ':adr' => $row['adr'],
            ':kast_percent' => $row['kast_percent'],
            ':lobby_avg_tier_id' => $row['lobby_avg_tier_id'],
            ':lobby_highest_tier_id' => $row['lobby_highest_tier_id'],
            ':duration_minutes' => $row['duration_minutes'],
            ':kills_per_minute' => $row['kills_per_minute'],
            ':won' => $row['won'],
            ':created_at' => app_now(),
        ]);
        $inserted += $stmt->rowCount();
    }

    return $inserted;
}

$apiKey = henrik_config_value('HENRIK_API_KEY');
$riotName = henrik_config_value('RIOT_NAME');
$riotTag = henrik_config_value('RIOT_TAG');
$region = strtolower(henrik_config_value('RIOT_REGION') ?: 'eu');

if (!henrik_is_configured_key($apiKey) || $riotName === '' || $riotTag === '') {
    json_response(false, null, 'Optional match API configuration is missing. Copy api/v1/config.example.php to api/v1/config.php and add your own values to enable sync.', 503);
}

if (!in_array($region, ['eu', 'na', 'latam', 'br', 'ap', 'kr'], true)) {
    json_response(false, null, 'Invalid Riot region configured.', 500);
}

$pdo = db();
$currentDay = get_active_day($pdo);
$syncState = day_sync_state($pdo, $currentDay);
if ($syncState['sync_count'] >= 3) {
    json_response(false, [
        'sync' => $syncState,
        'intelligence' => performance_intelligence($pdo, $currentDay),
        'match_history' => match_history_dashboard($pdo, $currentDay),
    ], 'Daily Sync Cap Reached. Focus on gameplay.', 400);
}

$limit = filter_var($_GET['limit'] ?? HENRIK_MAX_MATCHES, FILTER_VALIDATE_INT);
$limit = $limit === false ? HENRIK_MAX_MATCHES : max(1, min(HENRIK_MAX_MATCHES, (int) $limit));

$scope = strtolower((string) ($_GET['scope'] ?? 'recent'));
if (!in_array($scope, ['today', 'recent'], true)) {
    $scope = 'recent';
}

$timezone = new DateTimeZone('Europe/Stockholm');
$today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');

$competitiveFetch = henrik_fetch_mode_matches('competitive', $region, $riotName, $riotTag, $apiKey, $limit, $scope, $timezone);
$deathmatchFetch = henrik_fetch_mode_matches('deathmatch', $region, $riotName, $riotTag, $apiKey, $limit, $scope, $timezone);

$successfulPoll = $competitiveFetch['ok'] || $deathmatchFetch['ok'];
$insertedMatches = [
    'competitive' => 0,
    'deathmatch' => 0,
];
if ($successfulPoll) {
    if ($competitiveFetch['ok']) {
        $insertedMatches['competitive'] = henrik_store_match_history($pdo, $currentDay, 'competitive', $competitiveFetch['matches'], $riotName, $riotTag);
    }
    if ($deathmatchFetch['ok']) {
        $insertedMatches['deathmatch'] = henrik_store_match_history($pdo, $currentDay, 'deathmatch', $deathmatchFetch['matches'], $riotName, $riotTag);
    }
    $syncState = increment_day_sync_count($pdo, $currentDay);
    log_event($pdo, 'valorant_stats_synced', [
        'day' => $currentDay,
        'sync_count' => $syncState['sync_count'],
        'competitive_ok' => $competitiveFetch['ok'],
        'deathmatch_ok' => $deathmatchFetch['ok'],
    ]);
}

$competitive = $competitiveFetch['ok']
    ? henrik_calculate_competitive_stats($competitiveFetch['matches'], $riotName, $riotTag, $scope, $competitiveFetch['matches_returned'], $today)
    : henrik_empty_competitive_stats($scope, $competitiveFetch['matches_returned'], $today, $competitiveFetch['error']);

$deathmatch = $deathmatchFetch['ok']
    ? henrik_calculate_deathmatch_stats($deathmatchFetch['matches'], $riotName, $riotTag, $scope, $deathmatchFetch['matches_returned'], $today)
    : henrik_empty_deathmatch_stats($scope, $deathmatchFetch['matches_returned'], $today, $deathmatchFetch['error']);

$intelligence = performance_intelligence($pdo, $currentDay);
$matchHistory = match_history_dashboard($pdo, $currentDay);

json_response(true, [
    'scope' => $scope,
    'date' => $today,
    'day' => $currentDay,
    'sync' => $syncState,
    'inserted_matches' => $insertedMatches,
    'finalized' => (int) $syncState['baseline_finalized'] === 1,
    'competitive' => $competitive,
    'deathmatch' => $deathmatch,
    'today_averages' => [
        'competitive' => $intelligence['competitive']['today'],
        'deathmatch' => $intelligence['deathmatch']['today'],
    ],
    'historical_averages' => [
        'competitive' => $intelligence['competitive']['historical'],
        'deathmatch' => $intelligence['deathmatch']['historical'],
    ],
    'intelligence' => $intelligence,
    'match_history' => $matchHistory,
], null);

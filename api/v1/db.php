<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    ensure_storage_directory();

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');

    initialize_database($pdo);
    return $pdo;
}

function ensure_storage_directory(): void
{
    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0775, true);
    }

    $htaccess = STORAGE_DIR . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccess)) {
        file_put_contents($htaccess, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
}

function initialize_database(PDO $pdo): void
{
    create_tables($pdo);
    seed_defaults($pdo);
}

function create_tables(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
          key TEXT PRIMARY KEY,
          value TEXT NOT NULL,
          updated_at TEXT NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS days (
          day INTEGER PRIMARY KEY,
          date TEXT,
          phase TEXT,
          approved INTEGER NOT NULL DEFAULT 0,
          approved_at TEXT,
          approved_by TEXT,
          parent_note TEXT,
          sync_count INTEGER NOT NULL DEFAULT 0,
          baseline_finalized INTEGER NOT NULL DEFAULT 0,
          baseline_finalized_at TEXT,
          late_entry INTEGER NOT NULL DEFAULT 0,
          late_reason TEXT,
          late_note TEXT,
          late_entered_at TEXT,
          late_updated_at TEXT,
          late_edit_count INTEGER NOT NULL DEFAULT 0,
          penalty_points INTEGER NOT NULL DEFAULT 0,
          late_penalty_excused INTEGER NOT NULL DEFAULT 0,
          late_excused_at TEXT,
          late_excused_by TEXT,
          late_excuse_note TEXT,
          created_at TEXT NOT NULL,
          updated_at TEXT NOT NULL
        )
    ");
    ensure_day_late_columns($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS daily_tasks (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          day INTEGER NOT NULL,
          task_key TEXT NOT NULL,
          label TEXT NOT NULL,
          description TEXT,
          xp INTEGER NOT NULL DEFAULT 0,
          completed INTEGER NOT NULL DEFAULT 0,
          completed_at TEXT,
          updated_at TEXT NOT NULL,
          UNIQUE(day, task_key),
          FOREIGN KEY(day) REFERENCES days(day) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS baseline_logs (
          day INTEGER PRIMARY KEY,
          sleep_hours REAL,
          sleep_quality INTEGER,
          exercise_minutes INTEGER,
          valorant_minutes INTEGER,
          ranked_matches INTEGER,
          wins INTEGER,
          losses INTEGER,
          rr_change INTEGER,
          main_agent TEXT,
          main_map TEXT,
          hs_percent REAL,
          adr REAL,
          kd REAL,
          kast_percent REAL,
          competitive_lobby_avg_rank_tier REAL,
          competitive_lobby_avg_rank TEXT,
          competitive_lobby_players_count INTEGER,
          dm_matches INTEGER,
          dm_kills INTEGER,
          dm_deaths INTEGER,
          dm_kd REAL,
          dm_hs_percent REAL,
          dm_kills_per_minute REAL,
          dm_lobby_highest_rank_tier INTEGER,
          dm_lobby_highest_rank TEXT,
          dm_lobby_players_count INTEGER,
          focus_level INTEGER,
          tilt_level INTEGER,
          vod_reviewed INTEGER NOT NULL DEFAULT 0,
          biggest_mistake TEXT,
          one_fix_tomorrow TEXT,
          updated_at TEXT NOT NULL,
          FOREIGN KEY(day) REFERENCES days(day) ON DELETE CASCADE
        )
    ");
    ensure_baseline_mode_columns($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS weekly_goals (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          week INTEGER NOT NULL,
          goal_key TEXT NOT NULL,
          label TEXT NOT NULL,
          description TEXT,
          completed INTEGER NOT NULL DEFAULT 0,
          completed_at TEXT,
          updated_at TEXT NOT NULL,
          UNIQUE(week, goal_key)
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS events (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          event_type TEXT NOT NULL,
          payload_json TEXT,
          created_at TEXT NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS match_history (
          match_id TEXT PRIMARY KEY,
          day INTEGER NOT NULL,
          game_mode TEXT NOT NULL,
          match_timestamp TEXT NOT NULL,
          agent TEXT NOT NULL,
          map TEXT NOT NULL,
          kills INTEGER NOT NULL,
          deaths INTEGER NOT NULL,
          hs_percent REAL,
          adr REAL,
          kast_percent REAL,
          lobby_avg_tier_id REAL,
          lobby_highest_tier_id INTEGER,
          duration_minutes REAL,
          kills_per_minute REAL,
          won INTEGER NOT NULL,
          created_at TEXT NOT NULL,
          FOREIGN KEY(day) REFERENCES days(day)
        )
    ");
}

function ensure_baseline_mode_columns(PDO $pdo): void
{
    $columns = [];
    foreach ($pdo->query('PRAGMA table_info(baseline_logs)')->fetchAll() as $column) {
        $columns[$column['name']] = true;
    }

    $modeColumns = [
        'competitive_lobby_avg_rank_tier' => 'REAL',
        'competitive_lobby_avg_rank' => 'TEXT',
        'competitive_lobby_players_count' => 'INTEGER',
        'dm_matches' => 'INTEGER',
        'dm_kills' => 'INTEGER',
        'dm_deaths' => 'INTEGER',
        'dm_kd' => 'REAL',
        'dm_hs_percent' => 'REAL',
        'dm_kills_per_minute' => 'REAL',
        'dm_lobby_highest_rank_tier' => 'INTEGER',
        'dm_lobby_highest_rank' => 'TEXT',
        'dm_lobby_players_count' => 'INTEGER',
    ];

    foreach ($modeColumns as $name => $definition) {
        if (!isset($columns[$name])) {
            try {
                $pdo->exec('ALTER TABLE baseline_logs ADD COLUMN ' . $name . ' ' . $definition);
            } catch (PDOException $exception) {
                if (!str_contains(strtolower($exception->getMessage()), 'duplicate column')) {
                    throw $exception;
                }
            }
        }
    }
}

function ensure_day_late_columns(PDO $pdo): void
{
    $columns = [];
    foreach ($pdo->query('PRAGMA table_info(days)')->fetchAll() as $column) {
        $columns[$column['name']] = true;
    }

    $lateColumns = [
        'sync_count' => 'INTEGER NOT NULL DEFAULT 0',
        'baseline_finalized' => 'INTEGER NOT NULL DEFAULT 0',
        'baseline_finalized_at' => 'TEXT',
        'late_entry' => 'INTEGER NOT NULL DEFAULT 0',
        'late_reason' => 'TEXT',
        'late_note' => 'TEXT',
        'late_entered_at' => 'TEXT',
        'late_updated_at' => 'TEXT',
        'late_edit_count' => 'INTEGER NOT NULL DEFAULT 0',
        'penalty_points' => 'INTEGER NOT NULL DEFAULT 0',
        'late_penalty_excused' => 'INTEGER NOT NULL DEFAULT 0',
        'late_excused_at' => 'TEXT',
        'late_excused_by' => 'TEXT',
        'late_excuse_note' => 'TEXT',
    ];

    foreach ($lateColumns as $name => $definition) {
        if (!isset($columns[$name])) {
            try {
                $pdo->exec('ALTER TABLE days ADD COLUMN ' . $name . ' ' . $definition);
            } catch (PDOException $exception) {
                if (!str_contains(strtolower($exception->getMessage()), 'duplicate column')) {
                    throw $exception;
                }
            }
        }
    }
}

function default_daily_tasks(): array
{
    return [
        'sleep_target' => [
            'label' => 'Sleep target hit',
            'description' => 'Hit the 9-10h sleep target so reaction time, mood, growth, and focus are protected.',
            'xp' => 15,
        ],
        'movement_exercise' => [
            'label' => 'Move / exercise',
            'description' => 'Move the body before or after screen time so training stays healthy.',
            'xp' => 15,
        ],
        'warmup_mechanics' => [
            'label' => 'Warmup + mechanics',
            'description' => 'Warm up aim, movement, and crosshair placement before ranked pressure.',
            'xp' => 15,
        ],
        'focused_ranked' => [
            'label' => 'Focused ranked block',
            'description' => 'Play a controlled ranked block with comms, discipline, and no autopilot queue.',
            'xp' => 15,
        ],
        'vod_review' => [
            'label' => 'VOD / round review',
            'description' => 'Review at least one round or clip and turn one mistake into one fix.',
            'xp' => 15,
        ],
        'balance_rules' => [
            'label' => 'Respect balance rules',
            'description' => 'Stay inside family limits: max 4h, 22:00 cutoff, and stop after tilt.',
            'xp' => 15,
        ],
    ];
}

function default_weekly_goals(): array
{
    return [
        'minimap_awareness' => [
            'label' => 'Minimap awareness',
            'description' => 'Use the minimap before contact, after teammate calls, and during rotations so decisions are based on information.',
        ],
        'first_contact_discipline' => [
            'label' => 'First contact discipline',
            'description' => 'Take first fights with trade support, utility, or an escape plan instead of swinging alone by habit.',
        ],
        'vod_review_habit' => [
            'label' => 'VOD review habit',
            'description' => 'Review one round or clip, name one mistake, and choose one specific fix for tomorrow.',
        ],
    ];
}

function seed_defaults(PDO $pdo): void
{
    $now = app_now();
    $projectTimezone = 'Europe/Stockholm';
    $startDate = (new DateTimeImmutable('now', new DateTimeZone($projectTimezone)))->format('Y-m-d');

    ensure_setting($pdo, 'parent_password_hash', password_hash('changeme', PASSWORD_DEFAULT));
    ensure_setting($pdo, 'project_start_date', $startDate);
    ensure_setting($pdo, 'current_day', '1');
    ensure_setting($pdo, 'current_day_mode', 'manual');
    ensure_setting($pdo, 'project_timezone', $projectTimezone);
    ensure_setting($pdo, 'day_rollover_time', '00:00');
    ensure_setting($pdo, 'max_hours_per_day', '4');
    ensure_setting($pdo, 'screen_cutoff', '22:00');
    ensure_setting($pdo, 'player_name', 'Player');
    ensure_setting($pdo, 'age', '16');
    ensure_setting($pdo, 'region', 'EU');
    ensure_setting($pdo, 'riot_id', 'PlayerName #TAG');
    ensure_setting($pdo, 'current_rank', 'Unrated');
    ensure_setting($pdo, 'peak_rank', 'Unrated');
    ensure_setting($pdo, 'target', 'Build healthier practice habits and evidence over 70 days');
    ensure_setting($pdo, 'primary_role', 'Main role or playstyle');
    ensure_setting($pdo, 'agent_pool', 'Favorite characters, agents, or roles');
    ensure_setting($pdo, 'known_maps', 'Maps or modes to practice');
    ensure_setting($pdo, 'motivation', 'I want to practice with discipline, review my mistakes, and keep gaming healthy.');

    $storedStartDate = get_setting($pdo, 'project_start_date', $startDate);
    try {
        $start = new DateTimeImmutable($storedStartDate);
    } catch (Exception $exception) {
        $start = new DateTimeImmutable($startDate);
    }

    $dayStmt = $pdo->prepare('
        INSERT OR IGNORE INTO days (day, date, phase, created_at, updated_at)
        VALUES (:day, :date, :phase, :created_at, :updated_at)
    ');
    $taskStmt = $pdo->prepare('
        INSERT OR IGNORE INTO daily_tasks (day, task_key, label, description, xp, updated_at)
        VALUES (:day, :task_key, :label, :description, :xp, :updated_at)
    ');

    for ($day = 1; $day <= APP_TOTAL_DAYS; $day++) {
        $phase = phase_for_day($day);
        $date = $start->modify('+' . ($day - 1) . ' days')->format('Y-m-d');
        $dayStmt->execute([
            ':day' => $day,
            ':date' => $date,
            ':phase' => $phase['name'],
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        foreach (default_daily_tasks() as $key => $task) {
            $taskStmt->execute([
                ':day' => $day,
                ':task_key' => $key,
                ':label' => $task['label'],
                ':description' => $task['description'],
                ':xp' => $task['xp'],
                ':updated_at' => $now,
            ]);
        }
    }

    ensure_weekly_goals($pdo, 1);
}

function ensure_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('
        INSERT OR IGNORE INTO settings (key, value, updated_at)
        VALUES (:key, :value, :updated_at)
    ');
    $stmt->execute([
        ':key' => $key,
        ':value' => $value,
        ':updated_at' => app_now(),
    ]);
}

function get_setting(PDO $pdo, string $key, ?string $default = null): ?string
{
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE key = :key');
    $stmt->execute([':key' => $key]);
    $value = $stmt->fetchColumn();

    return $value === false ? $default : (string) $value;
}

function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('
        INSERT INTO settings (key, value, updated_at)
        VALUES (:key, :value, :updated_at)
        ON CONFLICT(key) DO UPDATE SET
          value = excluded.value,
          updated_at = excluded.updated_at
    ');
    $stmt->execute([
        ':key' => $key,
        ':value' => $value,
        ':updated_at' => app_now(),
    ]);
}

function clamp_day(int $day): int
{
    return max(1, min(APP_TOTAL_DAYS, $day));
}

function project_timezone(PDO $pdo): DateTimeZone
{
    $timezone = get_setting($pdo, 'project_timezone', 'Europe/Stockholm');
    if ($timezone !== 'Europe/Stockholm') {
        $timezone = 'Europe/Stockholm';
    }

    return new DateTimeZone($timezone);
}

function ensure_weekly_goals(PDO $pdo, int $week): void
{
    $stmt = $pdo->prepare('
        INSERT OR IGNORE INTO weekly_goals (week, goal_key, label, description, updated_at)
        VALUES (:week, :goal_key, :label, :description, :updated_at)
    ');

    foreach (default_weekly_goals() as $key => $goal) {
        $stmt->execute([
            ':week' => $week,
            ':goal_key' => $key,
            ':label' => $goal['label'],
            ':description' => $goal['description'],
            ':updated_at' => app_now(),
        ]);
    }
}

function log_event(PDO $pdo, string $type, array $payload = []): void
{
    $stmt = $pdo->prepare('
        INSERT INTO events (event_type, payload_json, created_at)
        VALUES (:event_type, :payload_json, :created_at)
    ');
    $stmt->execute([
        ':event_type' => $type,
        ':payload_json' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ':created_at' => app_now(),
    ]);
}

function baseline_number_value(array $payload, string $key, float $min, float $max): int|float|null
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

function collect_baseline_values(array $payload): array
{
    return [
        'sleep_hours' => baseline_number_value($payload, 'sleep_hours', 0, 14),
        'sleep_quality' => baseline_number_value($payload, 'sleep_quality', 1, 10),
        'exercise_minutes' => baseline_number_value($payload, 'exercise_minutes', 0, 600),
        'valorant_minutes' => baseline_number_value($payload, 'valorant_minutes', 0, 1440),
        'ranked_matches' => baseline_number_value($payload, 'ranked_matches', 0, 30),
        'wins' => baseline_number_value($payload, 'wins', 0, 30),
        'losses' => baseline_number_value($payload, 'losses', 0, 30),
        'rr_change' => baseline_number_value($payload, 'rr_change', -300, 300),
        'main_agent' => clean_text($payload['main_agent'] ?? null, 80),
        'main_map' => clean_text($payload['main_map'] ?? null, 80),
        'hs_percent' => baseline_number_value($payload, 'hs_percent', 0, 100),
        'adr' => baseline_number_value($payload, 'adr', 0, 500),
        'kd' => baseline_number_value($payload, 'kd', 0, 10),
        'kast_percent' => baseline_number_value($payload, 'kast_percent', 0, 100),
        'focus_level' => baseline_number_value($payload, 'focus_level', 1, 10),
        'tilt_level' => baseline_number_value($payload, 'tilt_level', 1, 10),
        'vod_reviewed' => bool_value($payload['vod_reviewed'] ?? false) ? 1 : 0,
        'biggest_mistake' => clean_text($payload['biggest_mistake'] ?? null, 500),
        'one_fix_tomorrow' => clean_text($payload['one_fix_tomorrow'] ?? null, 500),
    ];
}

function upsert_baseline_log(PDO $pdo, int $day, array $baseline, string $now): array
{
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
        ':focus_level' => $baseline['focus_level'],
        ':tilt_level' => $baseline['tilt_level'],
        ':vod_reviewed' => $baseline['vod_reviewed'],
        ':biggest_mistake' => $baseline['biggest_mistake'],
        ':one_fix_tomorrow' => $baseline['one_fix_tomorrow'],
        ':updated_at' => $now,
    ]);

    $savedStmt = $pdo->prepare('SELECT * FROM baseline_logs WHERE day = :day');
    $savedStmt->execute([':day' => $day]);
    return $savedStmt->fetch() ?: [];
}

function late_recovery_available(array $dayRow, int $activeDay): bool
{
    $day = (int) $dayRow['day'];
    return $day >= 1
        && $day <= APP_TOTAL_DAYS
        && $day < $activeDay
        && (int) $dayRow['approved'] !== 1;
}

function get_auto_current_day(PDO $pdo): int
{
    $timezone = project_timezone($pdo);
    $today = (new DateTimeImmutable('now', $timezone))->setTime(0, 0);
    $startDate = get_setting($pdo, 'project_start_date');

    if ($startDate === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        $startDate = $today->format('Y-m-d');
    }

    try {
        $start = (new DateTimeImmutable($startDate, $timezone))->setTime(0, 0);
    } catch (Exception $exception) {
        $start = $today;
    }

    $difference = (int) $start->diff($today)->format('%r%a');
    return clamp_day($difference + 1);
}

function get_active_day(PDO $pdo): int
{
    $mode = get_setting($pdo, 'current_day_mode', 'manual');
    if ($mode === 'auto') {
        return get_auto_current_day($pdo);
    }

    $day = (int) get_setting($pdo, 'current_day', '1');
    return clamp_day($day);
}

function current_day(PDO $pdo): int
{
    return get_active_day($pdo);
}

function get_day_timing(PDO $pdo): array
{
    $timezone = project_timezone($pdo);
    $timezoneName = $timezone->getName();
    $rolloverTime = get_setting($pdo, 'day_rollover_time', '00:00');
    if ($rolloverTime !== '00:00') {
        $rolloverTime = '00:00';
    }

    [$hour, $minute] = array_map('intval', explode(':', $rolloverTime));
    $now = new DateTimeImmutable('now', $timezone);
    $nextRollover = $now->setTime($hour, $minute);
    if ($nextRollover <= $now) {
        $nextRollover = $nextRollover->modify('+1 day');
    }

    return [
        'timezone' => $timezoneName,
        'rollover_time' => $rolloverTime,
        'now_local' => $now->format('Y-m-d H:i'),
        'next_rollover_local' => $nextRollover->format('Y-m-d H:i'),
        'seconds_until_rollover' => max(0, $nextRollover->getTimestamp() - $now->getTimestamp()),
    ];
}

function get_day_control_state(PDO $pdo): array
{
    $mode = get_setting($pdo, 'current_day_mode', 'manual');
    if (!in_array($mode, ['manual', 'auto'], true)) {
        $mode = 'manual';
    }

    $timezone = project_timezone($pdo)->getName();
    $startDate = get_setting($pdo, 'project_start_date');
    if ($startDate === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        $startDate = (new DateTimeImmutable('now', new DateTimeZone($timezone)))->format('Y-m-d');
    }

    return [
        'current_day' => get_active_day($pdo),
        'manual_current_day' => clamp_day((int) get_setting($pdo, 'current_day', '1')),
        'current_day_mode' => $mode,
        'project_start_date' => $startDate,
        'project_timezone' => $timezone,
        'day_rollover_time' => get_setting($pdo, 'day_rollover_time', '00:00') ?: '00:00',
        'auto_current_day' => get_auto_current_day($pdo),
        'day_timing' => get_day_timing($pdo),
    ];
}

function momentum_xp(PDO $pdo): int
{
    $value = $pdo->query('SELECT COALESCE(SUM(xp), 0) FROM daily_tasks WHERE completed = 1')->fetchColumn();
    return (int) $value;
}

function parent_day_rows(PDO $pdo): array
{
    $stmt = $pdo->query('
        SELECT
          d.day,
          d.date,
          d.phase,
          d.approved,
          d.approved_at,
          d.parent_note,
          d.late_entry,
          d.late_reason,
          d.late_note,
          d.late_entered_at,
          d.late_updated_at,
          d.late_edit_count,
          d.penalty_points,
          d.late_penalty_excused,
          d.late_excused_at,
          d.late_excuse_note,
          COALESCE(SUM(CASE WHEN t.completed = 1 THEN 1 ELSE 0 END), 0) AS completed_tasks,
          COUNT(t.id) AS total_tasks,
          b.sleep_hours,
          b.exercise_minutes,
          b.valorant_minutes,
          b.ranked_matches,
          b.wins,
          b.losses,
          b.rr_change,
          b.vod_reviewed,
          b.focus_level,
          b.tilt_level
        FROM days d
        LEFT JOIN daily_tasks t ON t.day = d.day
        LEFT JOIN baseline_logs b ON b.day = d.day
        GROUP BY d.day
        ORDER BY d.day
    ');

    return array_map(static function (array $row): array {
        return [
            'day' => (int) $row['day'],
            'date' => $row['date'],
            'phase' => $row['phase'],
            'approved' => (int) $row['approved'],
            'approved_at' => $row['approved_at'],
            'parent_note' => $row['parent_note'] ?? '',
            'late_entry' => (int) ($row['late_entry'] ?? 0),
            'late_reason' => $row['late_reason'] ?? '',
            'late_note' => $row['late_note'] ?? '',
            'late_entered_at' => $row['late_entered_at'] ?? null,
            'late_updated_at' => $row['late_updated_at'] ?? null,
            'late_edit_count' => (int) ($row['late_edit_count'] ?? 0),
            'penalty_points' => (int) ($row['penalty_points'] ?? 0),
            'late_penalty_excused' => (int) ($row['late_penalty_excused'] ?? 0),
            'late_excused_at' => $row['late_excused_at'] ?? null,
            'late_excuse_note' => $row['late_excuse_note'] ?? '',
            'completed_tasks' => (int) $row['completed_tasks'],
            'total_tasks' => (int) $row['total_tasks'],
            'sleep_hours' => $row['sleep_hours'] === null ? null : (float) $row['sleep_hours'],
            'exercise_minutes' => $row['exercise_minutes'] === null ? null : (int) $row['exercise_minutes'],
            'valorant_minutes' => $row['valorant_minutes'] === null ? null : (int) $row['valorant_minutes'],
            'ranked_matches' => $row['ranked_matches'] === null ? null : (int) $row['ranked_matches'],
            'wins' => $row['wins'] === null ? null : (int) $row['wins'],
            'losses' => $row['losses'] === null ? null : (int) $row['losses'],
            'rr_change' => $row['rr_change'] === null ? null : (int) $row['rr_change'],
            'vod_reviewed' => (int) ($row['vod_reviewed'] ?? 0),
            'focus_level' => $row['focus_level'] === null ? null : (int) $row['focus_level'],
            'tilt_level' => $row['tilt_level'] === null ? null : (int) $row['tilt_level'],
        ];
    }, $stmt->fetchAll());
}

function parent_summary(PDO $pdo): array
{
    $currentDay = current_day($pdo);
    $reviewStreak = 0;

    $reviewStmt = $pdo->prepare('
        SELECT
          COALESCE(d.late_entry, 0) AS late_entry,
          COALESCE(b.vod_reviewed, 0) AS baseline_reviewed,
          COALESCE(t.completed, 0) AS task_reviewed
        FROM days d
        LEFT JOIN baseline_logs b ON b.day = d.day
        LEFT JOIN daily_tasks t ON t.day = d.day AND t.task_key = \'vod_review\'
        WHERE d.day = :day
    ');

    for ($day = $currentDay; $day >= 1; $day--) {
        $reviewStmt->execute([':day' => $day]);
        $row = $reviewStmt->fetch();
        if (!$row || (int) $row['late_entry'] === 1 || ((int) $row['baseline_reviewed'] !== 1 && (int) $row['task_reviewed'] !== 1)) {
            break;
        }
        $reviewStreak++;
    }

    $stats = $pdo->query('
        SELECT
          (SELECT COUNT(*) FROM days WHERE approved = 1) AS approved_days,
          (SELECT COUNT(*) FROM daily_tasks WHERE completed = 1) AS completed_tasks_total,
          AVG(CASE WHEN sleep_hours IS NOT NULL THEN sleep_hours END) AS sleep_average,
          SUM(CASE WHEN exercise_minutes > 0 THEN 1 ELSE 0 END) AS exercise_days,
          AVG(CASE WHEN focus_level IS NOT NULL THEN focus_level END) AS average_focus,
          AVG(CASE WHEN tilt_level IS NOT NULL THEN tilt_level END) AS average_tilt,
          SUM(COALESCE(ranked_matches, 0)) AS total_ranked_matches,
          SUM(COALESCE(wins, 0)) AS total_wins,
          SUM(COALESCE(losses, 0)) AS total_losses,
          SUM(COALESCE(rr_change, 0)) AS rr_trend,
          (SELECT COUNT(*) FROM days WHERE late_entry = 1) AS late_entries_count,
          (SELECT COALESCE(SUM(penalty_points), 0) FROM days WHERE late_entry = 1) AS late_penalty_points_total,
          (SELECT COALESCE(SUM(CASE WHEN late_penalty_excused = 1 THEN 0 ELSE penalty_points END), 0) FROM days WHERE late_entry = 1) AS late_penalty_points
        FROM baseline_logs
    ')->fetch();

    return [
        'current_day' => $currentDay,
        'approved_days' => (int) ($stats['approved_days'] ?? 0),
        'completed_tasks_total' => (int) ($stats['completed_tasks_total'] ?? 0),
        'review_streak' => $reviewStreak,
        'sleep_average' => $stats['sleep_average'] === null ? null : round((float) $stats['sleep_average'], 1),
        'exercise_days' => (int) ($stats['exercise_days'] ?? 0),
        'average_focus' => $stats['average_focus'] === null ? null : round((float) $stats['average_focus'], 1),
        'average_tilt' => $stats['average_tilt'] === null ? null : round((float) $stats['average_tilt'], 1),
        'total_ranked_matches' => (int) ($stats['total_ranked_matches'] ?? 0),
        'total_wins' => (int) ($stats['total_wins'] ?? 0),
        'total_losses' => (int) ($stats['total_losses'] ?? 0),
        'rr_trend' => (int) ($stats['rr_trend'] ?? 0),
        'late_entries_count' => (int) ($stats['late_entries_count'] ?? 0),
        'late_penalty_points' => (int) ($stats['late_penalty_points'] ?? 0),
        'late_penalty_points_total' => (int) ($stats['late_penalty_points_total'] ?? 0),
    ];
}

function parent_day_row(PDO $pdo, int $day): array
{
    foreach (parent_day_rows($pdo) as $row) {
        if ($row['day'] === $day) {
            return $row;
        }
    }

    json_response(false, null, 'Day was not found', 404);
}

function day_sync_state(PDO $pdo, int $day): array
{
    $stmt = $pdo->prepare('SELECT sync_count, baseline_finalized, baseline_finalized_at FROM days WHERE day = :day');
    $stmt->execute([':day' => $day]);
    $row = $stmt->fetch() ?: [];
    $syncCount = max(0, min(3, (int) ($row['sync_count'] ?? 0)));

    return [
        'sync_count' => $syncCount,
        'sync_remaining' => max(0, 3 - $syncCount),
        'sync_cap' => 3,
        'baseline_finalized' => (int) ($row['baseline_finalized'] ?? 0),
        'baseline_finalized_at' => $row['baseline_finalized_at'] ?? null,
    ];
}

function increment_day_sync_count(PDO $pdo, int $day): array
{
    $state = day_sync_state($pdo, $day);
    if ($state['sync_count'] >= 3) {
        return $state;
    }

    $newCount = $state['sync_count'] + 1;
    $finalized = $newCount >= 3 ? 1 : 0;
    $finalizedAt = $finalized === 1 ? app_now() : null;

    $stmt = $pdo->prepare('
        UPDATE days
        SET sync_count = :sync_count,
            baseline_finalized = CASE WHEN :finalized = 1 THEN 1 ELSE baseline_finalized END,
            baseline_finalized_at = CASE WHEN :finalized = 1 THEN :finalized_at ELSE baseline_finalized_at END,
            updated_at = :updated_at
        WHERE day = :day
    ');
    $stmt->execute([
        ':sync_count' => $newCount,
        ':finalized' => $finalized,
        ':finalized_at' => $finalizedAt,
        ':updated_at' => app_now(),
        ':day' => $day,
    ]);

    return day_sync_state($pdo, $day);
}

function rank_name_to_tier(?string $rank): ?int
{
    if ($rank === null || trim($rank) === '') {
        return null;
    }

    $normalized = strtolower(trim($rank));
    $bases = [
        'iron' => 4,
        'bronze' => 7,
        'silver' => 10,
        'gold' => 13,
        'platinum' => 16,
        'diamond' => 19,
        'ascendant' => 22,
        'immortal' => 25,
        'radiant' => 27,
    ];

    foreach ($bases as $name => $defaultTier) {
        if (str_contains($normalized, $name)) {
            if (preg_match('/\b([123])\b/', $normalized, $matches)) {
                return match ($name) {
                    'iron' => 2 + (int) $matches[1],
                    'bronze' => 5 + (int) $matches[1],
                    'silver' => 8 + (int) $matches[1],
                    'gold' => 11 + (int) $matches[1],
                    'platinum' => 14 + (int) $matches[1],
                    'diamond' => 17 + (int) $matches[1],
                    'ascendant' => 20 + (int) $matches[1],
                    'immortal' => 23 + (int) $matches[1],
                    default => $defaultTier,
                };
            }

            return $defaultTier;
        }
    }

    return null;
}

function match_history_average(PDO $pdo, string $mode, string $whereSql, array $params = []): array
{
    $stmt = $pdo->prepare("
        SELECT
          COUNT(*) AS matches,
          SUM(kills) AS kills,
          SUM(deaths) AS deaths,
          AVG(hs_percent) AS hs_percent,
          AVG(adr) AS adr,
          AVG(kast_percent) AS kast_percent,
          AVG(lobby_avg_tier_id) AS lobby_avg_tier_id,
          MAX(lobby_highest_tier_id) AS lobby_highest_tier_id,
          AVG(kills_per_minute) AS kills_per_minute,
          SUM(won) AS wins
        FROM match_history
        WHERE game_mode = :mode {$whereSql}
    ");
    $stmt->execute([':mode' => $mode] + $params);
    $row = $stmt->fetch() ?: [];

    $kills = (int) ($row['kills'] ?? 0);
    $deaths = (int) ($row['deaths'] ?? 0);
    $adr = $row['adr'] === null ? null : round((float) $row['adr'], 1);
    $kast = $row['kast_percent'] === null ? null : round((float) $row['kast_percent'], 1);

    $matches = (int) ($row['matches'] ?? 0);
    $wins = (int) ($row['wins'] ?? 0);

    return [
        'matches' => $matches,
        'kills' => $kills,
        'deaths' => $deaths,
        'kd' => $deaths > 0 ? round($kills / $deaths, 2) : ($kills > 0 ? round($kills, 2) : null),
        'hs_percent' => $row['hs_percent'] === null ? null : round((float) $row['hs_percent'], 1),
        'adr' => $adr,
        'kast_percent' => $kast,
        'impact_factor' => $adr !== null && $kast !== null ? round($adr * ($kast / 100), 1) : null,
        'lobby_avg_tier_id' => $row['lobby_avg_tier_id'] === null ? null : round((float) $row['lobby_avg_tier_id'], 1),
        'lobby_highest_tier_id' => $row['lobby_highest_tier_id'] === null ? null : (int) $row['lobby_highest_tier_id'],
        'kills_per_minute' => $row['kills_per_minute'] === null ? null : round((float) $row['kills_per_minute'], 2),
        'wins' => $wins,
        'losses' => max(0, $matches - $wins),
    ];
}

function metric_delta(?float $today, ?float $baseline): ?array
{
    if ($today === null || $baseline === null) {
        return null;
    }

    $delta = round($today - $baseline, 1);
    return [
        'value' => $delta,
        'direction' => $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat'),
    ];
}

function fatigue_signal(PDO $pdo, int $day): array
{
    $stmt = $pdo->prepare('
        SELECT hs_percent, adr, kills_per_minute
        FROM match_history
        WHERE day = :day AND game_mode = \'competitive\'
        ORDER BY match_timestamp ASC
    ');
    $stmt->execute([':day' => $day]);
    $rows = $stmt->fetchAll();

    if (count($rows) <= 3) {
        return [
            'active' => false,
            'message' => 'Not enough stored competitive matches to detect a late-sequence drop-off.',
            'matches_checked' => count($rows),
            'hs_drop' => null,
            'adr_drop' => null,
        ];
    }

    $early = array_slice($rows, 0, 3);
    $late = array_slice($rows, 3);
    $avg = static function (array $items, string $key): ?float {
        $values = array_values(array_filter(array_map(static fn (array $row) => $row[$key], $items), static fn ($value) => $value !== null));
        return $values === [] ? null : round(array_sum($values) / count($values), 1);
    };

    $earlyHs = $avg($early, 'hs_percent');
    $lateHs = $avg($late, 'hs_percent');
    $earlyAdr = $avg($early, 'adr');
    $lateAdr = $avg($late, 'adr');
    $hsDrop = $earlyHs !== null && $lateHs !== null ? round($lateHs - $earlyHs, 1) : null;
    $adrDrop = $earlyAdr !== null && $lateAdr !== null ? round($lateAdr - $earlyAdr, 1) : null;
    $warning = ($hsDrop !== null && $hsDrop <= -5) || ($adrDrop !== null && $adrDrop <= -10);

    return [
        'active' => true,
        'warning' => $warning,
        'message' => $warning
            ? 'Performance dropped after match 3 in the stored sequence. Treat that as a stop-or-reset signal.'
            : 'No clear drop after match 3 in the stored sequence.',
        'matches_checked' => count($rows),
        'hs_drop' => $hsDrop,
        'adr_drop' => $adrDrop,
    ];
}

function performance_intelligence(PDO $pdo, int $day): array
{
    $todayComp = match_history_average($pdo, 'competitive', 'AND day = :day', [':day' => $day]);
    $rollingComp = match_history_average($pdo, 'competitive', 'AND day < :day AND day >= :start_day', [
        ':day' => $day,
        ':start_day' => max(1, $day - 7),
    ]);
    $historicalComp = match_history_average($pdo, 'competitive', 'AND day < :day', [':day' => $day]);

    $todayDm = match_history_average($pdo, 'deathmatch', 'AND day = :day', [':day' => $day]);
    $rollingDm = match_history_average($pdo, 'deathmatch', 'AND day < :day AND day >= :start_day', [
        ':day' => $day,
        ':start_day' => max(1, $day - 7),
    ]);
    $historicalDm = match_history_average($pdo, 'deathmatch', 'AND day < :day', [':day' => $day]);

    $rankTier = rank_name_to_tier(get_setting($pdo, 'current_rank', null));
    $lobbyTier = $todayComp['lobby_avg_tier_id'];
    $lobbyDiff = $rankTier !== null && $lobbyTier !== null ? round($lobbyTier - $rankTier, 1) : null;

    return [
        'competitive' => [
            'today' => $todayComp,
            'rolling_7' => $rollingComp,
            'historical' => $historicalComp,
            'deltas' => [
                'hs_percent' => metric_delta($todayComp['hs_percent'], $rollingComp['hs_percent'] ?? null),
                'adr' => metric_delta($todayComp['adr'], $rollingComp['adr'] ?? null),
                'kd' => metric_delta($todayComp['kd'], $rollingComp['kd'] ?? null),
                'kast_percent' => metric_delta($todayComp['kast_percent'], $rollingComp['kast_percent'] ?? null),
                'impact_factor' => metric_delta($todayComp['impact_factor'], $rollingComp['impact_factor'] ?? null),
            ],
            'lobby_rank_differential' => [
                'player_rank_tier' => $rankTier,
                'lobby_avg_tier' => $lobbyTier,
                'delta' => $lobbyDiff,
                'label' => $lobbyDiff === null ? 'Unknown lobby challenge' : ($lobbyDiff > 1 ? 'Tougher than current rank' : ($lobbyDiff < -1 ? 'Below current rank' : 'Near current rank')),
            ],
            'fatigue' => fatigue_signal($pdo, $day),
        ],
        'deathmatch' => [
            'today' => $todayDm,
            'rolling_7' => $rollingDm,
            'historical' => $historicalDm,
            'deltas' => [
                'hs_percent' => metric_delta($todayDm['hs_percent'], $rollingDm['hs_percent'] ?? null),
                'kd' => metric_delta($todayDm['kd'], $rollingDm['kd'] ?? null),
                'kills_per_minute' => metric_delta($todayDm['kills_per_minute'], $rollingDm['kills_per_minute'] ?? null),
            ],
        ],
    ];
}

function match_history_average_from_rows(array $rows): array
{
    $matches = count($rows);
    $kills = 0;
    $deaths = 0;
    $wins = 0;
    $hsValues = [];
    $adrValues = [];
    $kastValues = [];
    $lobbyAvgValues = [];
    $lobbyHighValues = [];
    $kpmValues = [];

    foreach ($rows as $row) {
        $kills += (int) ($row['kills'] ?? 0);
        $deaths += (int) ($row['deaths'] ?? 0);
        $wins += (int) ($row['won'] ?? 0);

        if (isset($row['hs_percent']) && $row['hs_percent'] !== null && $row['hs_percent'] !== '') {
            $hsValues[] = (float) $row['hs_percent'];
        }
        if (isset($row['adr']) && $row['adr'] !== null && $row['adr'] !== '') {
            $adrValues[] = (float) $row['adr'];
        }
        if (isset($row['kast_percent']) && $row['kast_percent'] !== null && $row['kast_percent'] !== '') {
            $kastValues[] = (float) $row['kast_percent'];
        }
        if (isset($row['lobby_avg_tier_id']) && $row['lobby_avg_tier_id'] !== null && $row['lobby_avg_tier_id'] !== '') {
            $lobbyAvgValues[] = (float) $row['lobby_avg_tier_id'];
        }
        if (isset($row['lobby_highest_tier_id']) && $row['lobby_highest_tier_id'] !== null && $row['lobby_highest_tier_id'] !== '') {
            $lobbyHighValues[] = (float) $row['lobby_highest_tier_id'];
        }
        if (isset($row['kills_per_minute']) && $row['kills_per_minute'] !== null && $row['kills_per_minute'] !== '') {
            $kpmValues[] = (float) $row['kills_per_minute'];
        }
    }

    $avg = static fn (array $values, int $precision = 1): ?float => $values === []
        ? null
        : round(array_sum($values) / count($values), $precision);

    $adr = $avg($adrValues);
    $kast = $avg($kastValues);

    return [
        'matches' => $matches,
        'kills' => $kills,
        'deaths' => $deaths,
        'kd' => $deaths > 0 ? round($kills / $deaths, 2) : ($kills > 0 ? round($kills, 2) : null),
        'hs_percent' => $avg($hsValues),
        'adr' => $adr,
        'kast_percent' => $kast,
        'impact_factor' => $adr !== null && $kast !== null ? round($adr * ($kast / 100), 1) : null,
        'lobby_avg_tier_id' => $avg($lobbyAvgValues),
        'lobby_highest_tier_id' => $lobbyHighValues === [] ? null : (int) max($lobbyHighValues),
        'kills_per_minute' => $avg($kpmValues, 2),
        'wins' => $wins,
        'losses' => max(0, $matches - $wins),
    ];
}

function match_history_window(PDO $pdo, string $mode, string $order, int $limit = 10): array
{
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
    $limit = max(1, min(50, $limit));
    $stmt = $pdo->prepare("
        SELECT *
        FROM match_history
        WHERE game_mode = :mode
        ORDER BY match_timestamp {$order}, match_id {$order}
        LIMIT {$limit}
    ");
    $stmt->execute([':mode' => $mode]);

    return $stmt->fetchAll();
}

function match_history_recent(PDO $pdo, string $mode, int $limit = 10): array
{
    $rows = match_history_window($pdo, $mode, 'DESC', $limit);

    return array_map(static function (array $row): array {
        $kills = (int) ($row['kills'] ?? 0);
        $deaths = (int) ($row['deaths'] ?? 0);

        return [
            'match_id' => $row['match_id'],
            'day' => (int) $row['day'],
            'match_timestamp' => $row['match_timestamp'],
            'agent' => $row['agent'],
            'map' => $row['map'],
            'kills' => $kills,
            'deaths' => $deaths,
            'kd' => $deaths > 0 ? round($kills / $deaths, 2) : ($kills > 0 ? round($kills, 2) : null),
            'hs_percent' => $row['hs_percent'] === null ? null : round((float) $row['hs_percent'], 1),
            'adr' => $row['adr'] === null ? null : round((float) $row['adr'], 1),
            'kast_percent' => $row['kast_percent'] === null ? null : round((float) $row['kast_percent'], 1),
            'kills_per_minute' => $row['kills_per_minute'] === null ? null : round((float) $row['kills_per_minute'], 2),
            'lobby_avg_tier_id' => $row['lobby_avg_tier_id'] === null ? null : round((float) $row['lobby_avg_tier_id'], 1),
            'lobby_highest_tier_id' => $row['lobby_highest_tier_id'] === null ? null : (int) $row['lobby_highest_tier_id'],
            'won' => (int) $row['won'],
        ];
    }, $rows);
}

function match_history_top_values(PDO $pdo, string $mode, string $column, int $limit = 3): array
{
    if (!in_array($column, ['agent', 'map'], true)) {
        return [];
    }

    $limit = max(1, min(10, $limit));
    $stmt = $pdo->prepare("
        SELECT {$column} AS value, COUNT(*) AS count
        FROM match_history
        WHERE game_mode = :mode AND {$column} IS NOT NULL AND {$column} != ''
        GROUP BY {$column}
        ORDER BY count DESC, value ASC
        LIMIT {$limit}
    ");
    $stmt->execute([':mode' => $mode]);

    return array_map(static fn (array $row): array => [
        'value' => $row['value'],
        'count' => (int) $row['count'],
    ], $stmt->fetchAll());
}

function match_history_daily_trend(PDO $pdo, string $mode, int $limit = 7): array
{
    $limit = max(1, min(14, $limit));
    $stmt = $pdo->prepare("
        SELECT day
        FROM match_history
        WHERE game_mode = :mode
        GROUP BY day
        ORDER BY day DESC
        LIMIT {$limit}
    ");
    $stmt->execute([':mode' => $mode]);
    $days = array_map(static fn (array $row): int => (int) $row['day'], $stmt->fetchAll());

    $trend = [];
    foreach (array_reverse($days) as $trendDay) {
        $trend[] = [
            'day' => $trendDay,
            'averages' => match_history_average($pdo, $mode, 'AND day = :day', [':day' => $trendDay]),
        ];
    }

    return $trend;
}

function match_history_mode_dashboard(PDO $pdo, string $mode): array
{
    $allTime = match_history_average($pdo, $mode, '');
    $baseline = match_history_average_from_rows(match_history_window($pdo, $mode, 'ASC', 10));
    $latest = match_history_average_from_rows(match_history_window($pdo, $mode, 'DESC', 10));

    $growthFields = $mode === 'competitive'
        ? ['hs_percent', 'adr', 'kd', 'kast_percent', 'impact_factor']
        : ['hs_percent', 'kd', 'kills_per_minute'];

    $growth = [];
    foreach ($growthFields as $field) {
        $growth[$field] = metric_delta(
            isset($latest[$field]) ? (float) $latest[$field] : null,
            isset($baseline[$field]) ? (float) $baseline[$field] : null
        );
    }

    return [
        'mode' => $mode,
        'all_time' => $allTime,
        'baseline_10' => $baseline,
        'latest_10' => $latest,
        'growth_deltas' => $growth,
        'top_agents' => match_history_top_values($pdo, $mode, 'agent'),
        'top_maps' => match_history_top_values($pdo, $mode, 'map'),
        'recent_matches' => match_history_recent($pdo, $mode, 10),
        'daily_trend' => match_history_daily_trend($pdo, $mode),
    ];
}

function match_history_dashboard(PDO $pdo, int $day): array
{
    $total = (int) $pdo->query('SELECT COUNT(*) FROM match_history')->fetchColumn();
    $first = $pdo->query('SELECT MIN(match_timestamp) FROM match_history')->fetchColumn();
    $latest = $pdo->query('SELECT MAX(match_timestamp) FROM match_history')->fetchColumn();

    return [
        'day' => $day,
        'total_matches' => $total,
        'first_match_at' => $first ?: null,
        'latest_match_at' => $latest ?: null,
        'competitive' => match_history_mode_dashboard($pdo, 'competitive'),
        'deathmatch' => match_history_mode_dashboard($pdo, 'deathmatch'),
    ];
}

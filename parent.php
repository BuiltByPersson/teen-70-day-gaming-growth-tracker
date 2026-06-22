<?php
declare(strict_types=1);

require_once __DIR__ . '/api/v1/db.php';

$pdo = db();
$parentLoggedIn = parent_is_logged_in();
$summary = $parentLoggedIn ? parent_summary($pdo) : [];
$dayRows = $parentLoggedIn ? parent_day_rows($pdo) : [];
$dayControl = $parentLoggedIn ? get_day_control_state($pdo) : [];

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function display_value(mixed $value, string $suffix = ''): string
{
    if ($value === null || $value === '') {
        return '<span class="muted-value">-</span>';
    }

    return h($value) . $suffix;
}

function display_signed_int(?int $value): string
{
    if ($value === null) {
        return '<span class="muted-value">-</span>';
    }

    return ($value > 0 ? '+' : '') . h($value);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Parent Dashboard // Teen 70-Day Gaming Growth Tracker</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="parent-page" data-api-base="api/v1">
  <main class="parent-shell">
    <?php if (!$parentLoggedIn): ?>
      <section class="panel parent-panel" aria-labelledby="parentLoginTitle">
        <p class="eyebrow">Parent Access</p>
        <h1 id="parentLoginTitle">Parent Login</h1>
        <p class="parent-copy">This area is protected server-side. Parent approval, notes, and exports will only be available after login.</p>

        <form id="parentLoginForm" class="parent-form" autocomplete="off">
          <label>
            <span>Parent password</span>
            <input name="password" type="password" autocomplete="current-password" required>
            <small class="field-help">Default first-install password is changeme. Change it after your first login.</small>
          </label>
          <button class="primary-action" type="submit">Login</button>
          <p id="parentMessage" class="parent-message" role="status" aria-live="polite"></p>
        </form>

        <p class="parent-link"><a href="index.php">Back to player dashboard</a></p>
      </section>
    <?php else: ?>
      <section class="panel parent-panel parent-dashboard" aria-labelledby="parentTitle">
        <div class="section-heading">
          <div>
            <p class="eyebrow">Parent</p>
            <h1 id="parentTitle">Parent Dashboard</h1>
          </div>
          <button id="parentLogoutButton" class="secondary-action" type="button">Logout</button>
        </div>

        <p class="parent-copy">This view is waiting for the player's daily data. Empty days stay visible so approval, notes, and trends have a clear place to land.</p>

        <section class="parent-export-actions" aria-label="Parent export actions">
          <a class="primary-action export-link" href="api/v1/export_json.php">Export JSON</a>
          <a class="primary-action export-link" href="api/v1/export_csv.php">Export CSV</a>
          <button id="printSummaryButton" class="secondary-action" type="button">Print Summary</button>
        </section>

        <section class="parent-summary" aria-labelledby="summaryTitle">
          <h2 id="summaryTitle">Summary</h2>
          <div class="parent-summary-grid">
            <div class="status-tile">
              <span>Current day</span>
              <strong data-summary="current_day"><?= h($summary['current_day']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Approved days</span>
              <strong data-summary="approved_days"><?= h($summary['approved_days']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Completed tasks</span>
              <strong data-summary="completed_tasks_total"><?= h($summary['completed_tasks_total']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Review streak</span>
              <strong data-summary="review_streak"><?= h($summary['review_streak']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Sleep average</span>
              <strong data-summary="sleep_average"><?= display_value($summary['sleep_average'], 'h') ?></strong>
            </div>
            <div class="status-tile">
              <span>Exercise days</span>
              <strong data-summary="exercise_days"><?= h($summary['exercise_days']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Average focus</span>
              <strong data-summary="average_focus"><?= display_value($summary['average_focus']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Average tilt</span>
              <strong data-summary="average_tilt"><?= display_value($summary['average_tilt']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Ranked matches</span>
              <strong data-summary="total_ranked_matches"><?= h($summary['total_ranked_matches']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Win / loss</span>
              <strong><span data-summary="total_wins"><?= h($summary['total_wins']) ?></span>/<span data-summary="total_losses"><?= h($summary['total_losses']) ?></span></strong>
            </div>
            <div class="status-tile">
              <span>RR trend</span>
              <strong data-summary="rr_trend"><?= display_signed_int($summary['rr_trend']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Late entries</span>
              <strong data-summary="late_entries_count"><?= h($summary['late_entries_count']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Late penalty points</span>
              <strong data-summary="late_penalty_points"><?= h($summary['late_penalty_points']) ?></strong>
            </div>
          </div>
        </section>

        <section class="parent-settings day-control-panel" aria-labelledby="dayControlTitle">
          <div class="section-heading">
            <div>
              <p class="eyebrow">Settings</p>
              <h2 id="dayControlTitle">Project Day Control</h2>
            </div>
            <span class="soft-rule">Next day starts at 00:00 Europe/Stockholm</span>
          </div>

          <p class="parent-copy">Changing current day does not delete previous data. It only changes which day the player is currently working on.</p>

          <div class="parent-status-grid day-control-status">
            <div class="status-tile">
              <span>Current active day</span>
              <strong><?= h($dayControl['current_day']) ?> / 70</strong>
            </div>
            <div class="status-tile">
              <span>Mode</span>
              <strong><?= h($dayControl['current_day_mode']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Project start date</span>
              <strong><?= h($dayControl['project_start_date']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Project timezone</span>
              <strong><?= h($dayControl['project_timezone']) ?></strong>
            </div>
            <div class="status-tile">
              <span>Today's calculated auto day</span>
              <strong><?= h($dayControl['auto_current_day']) ?> / 70</strong>
            </div>
            <div class="status-tile">
              <span>Next rollover</span>
              <strong><?= h($dayControl['day_timing']['next_rollover_local']) ?></strong>
            </div>
          </div>

          <form id="dayControlForm" class="parent-form day-control-form" autocomplete="off">
            <div class="form-grid">
              <label>
                <span>Day mode</span>
                <select name="current_day_mode" required>
                  <option value="manual" <?= $dayControl['current_day_mode'] === 'manual' ? 'selected' : '' ?>>manual</option>
                  <option value="auto" <?= $dayControl['current_day_mode'] === 'auto' ? 'selected' : '' ?>>auto</option>
                </select>
              </label>
              <label>
                <span>Manual current day</span>
                <input name="current_day" type="number" min="1" max="70" step="1" inputmode="numeric" value="<?= h($dayControl['manual_current_day']) ?>" required>
              </label>
              <label>
                <span>Project start date</span>
                <input name="project_start_date" type="date" value="<?= h($dayControl['project_start_date']) ?>" required>
              </label>
              <label>
                <span>Timezone</span>
                <input name="project_timezone_display" type="text" value="Europe/Stockholm" readonly>
                <input name="project_timezone" type="hidden" value="Europe/Stockholm">
              </label>
            </div>

            <input name="day_rollover_time" type="hidden" value="00:00">

            <div class="parent-export-actions day-control-actions">
              <button class="primary-action" type="submit">Save day settings</button>
              <button id="setManualDayTwoButton" class="secondary-action" type="button">Set manual Day 2 now</button>
              <button id="switchAutoModeButton" class="secondary-action" type="button">Switch to auto mode</button>
            </div>
          </form>
        </section>

        <section class="parent-days" aria-labelledby="daysTitle">
          <div class="section-heading">
            <div>
              <p class="eyebrow">Approval</p>
              <h2 id="daysTitle">All Days</h2>
            </div>
            <span class="soft-rule">Check all approval items before approving a day</span>
          </div>

          <div class="parent-table-wrap">
            <table class="parent-days-table">
              <thead>
                <tr>
                  <th>Day</th>
                  <th>Date</th>
                  <th>Tasks</th>
                  <th>Late recovery</th>
                  <th>Sleep</th>
                  <th>Exercise</th>
                  <th>Game time</th>
                  <th>Ranked W/L</th>
                  <th>RR</th>
                  <th>VOD</th>
                  <th>Focus</th>
                  <th>Tilt</th>
                  <th>Approved</th>
                  <th>Approval check</th>
                  <th>Parent note</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($dayRows as $row): ?>
                  <?php
                    $rankedKnown = $row['wins'] !== null || $row['losses'] !== null;
                    $rankedDisplay = $rankedKnown ? h($row['wins'] ?? 0) . '/' . h($row['losses'] ?? 0) : '<span class="muted-value">-</span>';
                    $isApproved = $row['approved'] === 1;
                    $isLate = $row['late_entry'] === 1;
                    $lateExcused = $row['late_penalty_excused'] === 1;
                    $tasksWarning = $row['completed_tasks'] < 4;
                    $pastIncomplete = $row['day'] < $dayControl['current_day'] && $row['completed_tasks'] < $row['total_tasks'];
                  ?>
                  <tr data-day-row="<?= h($row['day']) ?>" class="<?= trim(($isApproved ? 'is-approved ' : '') . ($isLate ? 'is-late' : '')) ?>">
                    <td><strong><?= h($row['day']) ?></strong></td>
                    <td><?= h($row['date']) ?></td>
                    <td>
                      <span data-day-field="tasks"><?= h($row['completed_tasks']) ?>/<?= h($row['total_tasks']) ?></span>
                      <?php if ($tasksWarning): ?>
                        <small class="table-warning">Fewer than 4 tasks</small>
                      <?php endif; ?>
                      <?php if ($pastIncomplete): ?>
                        <small class="table-warning">Incomplete / missed</small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($isLate): ?>
                        <div class="late-parent-cell" data-late-cell="<?= h($row['day']) ?>">
                          <strong>Late entry</strong>
                          <span><?= $lateExcused ? 'Penalty excused' : '-' . h($row['penalty_points']) . ' discipline signal' ?></span>
                          <small>Reason: <?= h($row['late_reason']) ?></small>
                          <?php if ($row['late_note'] !== ''): ?>
                            <small>Note: <?= h($row['late_note']) ?></small>
                          <?php endif; ?>
                          <small>Edits: <?= h($row['late_edit_count']) ?></small>
                          <?php if ($lateExcused): ?>
                            <small class="state-good">Excused: <?= h($row['late_excuse_note']) ?></small>
                          <?php else: ?>
                            <textarea class="late-excuse-input" data-excuse-note-day="<?= h($row['day']) ?>" rows="2" maxlength="500" placeholder="Required parent reason to excuse"></textarea>
                            <button class="secondary-action small-action" type="button" data-excuse-late="<?= h($row['day']) ?>">Excuse penalty</button>
                          <?php endif; ?>
                        </div>
                      <?php else: ?>
                        <span class="muted-value">No late recovery</span>
                      <?php endif; ?>
                    </td>
                    <td><?= display_value($row['sleep_hours'], 'h') ?></td>
                    <td><?= display_value($row['exercise_minutes'], 'm') ?></td>
                    <td><?= display_value($row['valorant_minutes'], 'm') ?></td>
                    <td><?= $rankedDisplay ?></td>
                    <td><?= display_signed_int($row['rr_change']) ?></td>
                    <td><?= $row['vod_reviewed'] === 1 ? '<span class="state-good">Yes</span>' : '<span class="muted-value">No</span>' ?></td>
                    <td><?= display_value($row['focus_level']) ?></td>
                    <td><?= display_value($row['tilt_level']) ?></td>
                    <td>
                      <span class="approval-state <?= $isApproved ? 'is-approved' : 'is-pending' ?>" data-day-field="approved"><?= $isApproved ? 'Approved' : 'Pending' ?></span>
                      <?php if ($row['approved_at']): ?>
                        <small class="approval-time" data-day-field="approved_at"><?= h(substr((string) $row['approved_at'], 0, 10)) ?></small>
                      <?php else: ?>
                        <small class="approval-time" data-day-field="approved_at"></small>
                      <?php endif; ?>
                      <div class="approval-actions">
                        <button class="secondary-action small-action" type="button" data-approve-day="<?= h($row['day']) ?>">Approve</button>
                        <button class="secondary-action small-action" type="button" data-unapprove-day="<?= h($row['day']) ?>">Unapprove</button>
                      </div>
                    </td>
                    <td>
                      <div class="approval-checks">
                        <label><input type="checkbox"> <span>Sleep and balance respected</span></label>
                        <label><input type="checkbox"> <span>Training chores done</span></label>
                        <label><input type="checkbox"> <span>Attitude acceptable</span></label>
                        <label><input type="checkbox"> <span>Screen cutoff respected</span></label>
                      </div>
                    </td>
                    <td>
                      <textarea class="parent-note-input" data-note-day="<?= h($row['day']) ?>" rows="3" maxlength="500" placeholder="Short parent note"><?= h($row['parent_note']) ?></textarea>
                      <button class="secondary-action small-action note-save" type="button" data-save-note="<?= h($row['day']) ?>">Save note</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="parent-settings" aria-labelledby="passwordTitle">
          <h2 id="passwordTitle">Change Password</h2>
          <form id="parentPasswordForm" class="parent-form" autocomplete="off">
            <label>
              <span>Current password</span>
              <input name="current_password" type="password" autocomplete="current-password" required>
            </label>
            <label>
              <span>New password</span>
              <input name="new_password" type="password" autocomplete="new-password" minlength="4" maxlength="128" required>
              <small class="field-help">Use at least 4 characters. The password is stored only as a server-side hash.</small>
            </label>
            <label>
              <span>Repeat new password</span>
              <input name="confirm_password" type="password" autocomplete="new-password" minlength="4" maxlength="128" required>
            </label>
            <button class="primary-action" type="submit">Update Password</button>
          </form>
        </section>

        <p id="parentMessage" class="parent-message" role="status" aria-live="polite"></p>
        <p class="parent-link"><a href="index.php">View player dashboard</a></p>
      </section>
    <?php endif; ?>
  </main>
  <script src="assets/parent.js" defer></script>
</body>
</html>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Teen 70-Day Gaming Growth Tracker</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body data-api-base="api/v1">
  <header class="topbar">
    <div class="identity">
      <p class="eyebrow">Quality &gt; volume</p>
      <h1>Teen 70-Day Gaming Growth Tracker</h1>
      <p class="subtitle">Sleep first. Review mistakes. Stop after tilt. Family time respected.</p>
    </div>

    <div class="status-grid" aria-label="Tracker status">
      <div class="status-tile">
        <span>Day</span>
        <strong id="currentDay">1 / 70</strong>
      </div>
      <div class="status-tile">
        <span>Phase</span>
        <strong id="currentPhase">Setup / Baseline</strong>
      </div>
      <div class="status-tile">
        <span>Save</span>
        <strong id="saveStatus" class="save-status is-idle">Loading</strong>
      </div>
      <div class="status-tile">
        <span>Parent</span>
        <strong id="approvalStatus">Pending</strong>
      </div>
      <div class="status-tile">
        <span>Time left today</span>
        <strong id="timeLeftToday">--:--</strong>
        <small id="dayLockStatus" class="status-note">Europe/Stockholm</small>
      </div>
    </div>
  </header>

  <main class="dashboard-shell">
    <section class="panel mission-panel" aria-labelledby="missionTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Today</p>
          <h2 id="missionTitle">Today's Mission</h2>
        </div>
        <div class="metric-pill"><span id="momentumXp">0</span> XP</div>
      </div>
      <p id="dayTimingCopy" class="day-timing-copy">Today locks at 00:00 Europe/Stockholm. Add your data before midnight.</p>
      <p id="dayTimingWarning" class="day-timing-warning" aria-live="polite"></p>
      <div id="taskList" class="task-list" aria-live="polite">
        <div class="loading-line">Loading mission...</div>
      </div>
    </section>

    <section class="panel baseline-panel" aria-labelledby="baselineTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Check-in</p>
          <h2 id="baselineTitle">Manual Daily Check-in</h2>
        </div>
        <div class="soft-rule">Max <span id="maxHours">4</span>h / cutoff <span id="screenCutoff">22:00</span></div>
      </div>

      <form id="baselineForm" class="baseline-form" autocomplete="off">
        <p class="form-note">Manual fields only: sleep, exercise, time played, RR change, focus, tilt, VOD review, mistake, and tomorrow's fix.</p>
        <input name="competitive_lobby_avg_rank_tier" type="hidden">
        <input name="competitive_lobby_avg_rank" type="hidden">
        <input name="competitive_lobby_players_count" type="hidden">
        <input name="dm_lobby_highest_rank_tier" type="hidden">
        <input name="dm_lobby_highest_rank" type="hidden">
        <input name="dm_lobby_players_count" type="hidden">
        <input name="ranked_matches" type="hidden">
        <input name="wins" type="hidden">
        <input name="losses" type="hidden">
        <input name="main_agent" type="hidden">
        <input name="main_map" type="hidden">
        <input name="hs_percent" type="hidden">
        <input name="adr" type="hidden">
        <input name="kd" type="hidden">
        <input name="kast_percent" type="hidden">
        <input name="dm_matches" type="hidden">
        <input name="dm_kills" type="hidden">
        <input name="dm_deaths" type="hidden">
        <input name="dm_kd" type="hidden">
        <input name="dm_hs_percent" type="hidden">
        <input name="dm_kills_per_minute" type="hidden">
        <div class="form-grid">
          <label>
            <span>Sleep hours</span>
            <input name="sleep_hours" type="number" min="0" max="14" step="0.5" inputmode="decimal" placeholder="9">
            <small class="field-help">How many hours you slept last night. Example: 9 or 8.5.</small>
          </label>
          <label>
            <span>Sleep quality</span>
            <input name="sleep_quality" type="number" min="1" max="10" step="1" inputmode="numeric" placeholder="8">
            <small class="field-help">1 means terrible, 10 means fully rested. Example: 8.</small>
          </label>
          <label>
            <span>Exercise minutes</span>
            <input name="exercise_minutes" type="number" min="0" max="600" step="5" inputmode="numeric" placeholder="30">
            <small class="field-help">Any movement, workout, walk, sport, or gym time. Example: 30.</small>
          </label>
          <label>
            <span>Game minutes</span>
            <input name="valorant_minutes" type="number" min="0" max="1440" step="5" inputmode="numeric" placeholder="210">
            <small class="field-help">Total game practice time today, including warmup, matches, and review. Example: 210.</small>
          </label>
        </div>

        <div class="form-grid manual-extra-grid">
          <label>
            <span>RR change (optional)</span>
            <input name="rr_change" type="number" min="-300" max="300" step="1" inputmode="numeric" placeholder="5">
            <small class="field-help">Manual only: Henrik match history does not include net ranked rating change.</small>
          </label>
        </div>

        <div class="form-grid">
          <label>
            <span>Focus level</span>
            <input name="focus_level" type="number" min="1" max="10" step="1" inputmode="numeric" placeholder="7">
            <small class="field-help">1 means distracted, 10 means locked in and calling clearly. Example: 7.</small>
          </label>
          <label>
            <span>Tilt level</span>
            <input name="tilt_level" type="number" min="1" max="10" step="1" inputmode="numeric" placeholder="4">
            <small class="field-help">1 means calm, 10 means angry or queueing badly. Example: 4.</small>
          </label>
          <label class="toggle-line">
            <input name="vod_reviewed" type="checkbox">
            <span class="toggle-copy">
              <span>VOD reviewed</span>
              <small class="field-help">Check this only if you watched at least one round or clip and found a lesson.</small>
            </span>
          </label>
        </div>

        <div class="text-grid">
          <label>
            <span>Biggest mistake</span>
            <textarea name="biggest_mistake" rows="3" maxlength="500" placeholder="Peeking alone before teammate could trade."></textarea>
            <small class="field-help">One specific mistake from today, not a general feeling. Example: Peeking alone before teammate could trade.</small>
          </label>
          <label>
            <span>One fix tomorrow</span>
            <textarea name="one_fix_tomorrow" rows="3" maxlength="500" placeholder="Wait for teammate before first contact."></textarea>
            <small class="field-help">One action to test tomorrow. Example: Wait for teammate before first contact.</small>
          </label>
        </div>
      </form>
    </section>

    <section class="panel match-sync-panel" aria-labelledby="matchSyncTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Match Data</p>
          <h2 id="matchSyncTitle">Synced Match Evidence</h2>
        </div>
        <div id="syncRoutineStatus" class="soft-rule">Syncs loading</div>
      </div>

      <div class="sync-callout">
        <div>
          <span>Optional Match Sync</span>
          <strong>Fetch latest match history</strong>
          <small>Pulls the latest 10 Competitive and Deathmatch matches, stores only new match IDs, and refreshes the evidence panels below.</small>
        </div>
        <div class="autofill-row">
          <button id="autoFillStatsButton" class="secondary-action auto-fill-button" type="button">Sync Latest Matches</button>
          <span id="autoFillStatsStatus" class="auto-fill-status" role="status" aria-live="polite"></span>
        </div>
      </div>

      <div class="baseline-tabs">
        <div class="baseline-tab-list" role="tablist" aria-label="Match stat mode">
          <button id="competitiveTab" class="baseline-tab is-active" type="button" role="tab" aria-selected="true" aria-controls="competitivePanel" data-baseline-tab="competitive">Competitive</button>
          <button id="deathmatchTab" class="baseline-tab" type="button" role="tab" aria-selected="false" aria-controls="deathmatchPanel" data-baseline-tab="deathmatch">Deathmatch</button>
        </div>

        <section id="competitivePanel" class="baseline-tab-panel is-active" role="tabpanel" aria-labelledby="competitiveTab" data-baseline-panel="competitive">
          <div class="lobby-context" id="competitiveLobbyContext">
            <span>Lobby Context</span>
            <strong>No competitive lobby data saved yet.</strong>
            <small>Sync after ranked matches to estimate average lobby rank.</small>
          </div>
          <div id="competitiveStatsDashboard" class="mode-history-dashboard">
            <div class="loading-line">Sync latest matches to build the competitive baseline.</div>
          </div>
          <div id="competitiveRecentMatches" class="match-history-list">
            <div class="loading-line">No competitive match history loaded yet.</div>
          </div>
        </section>

        <section id="deathmatchPanel" class="baseline-tab-panel" role="tabpanel" aria-labelledby="deathmatchTab" data-baseline-panel="deathmatch" hidden>
          <div class="lobby-context" id="deathmatchLobbyContext">
            <span>Lobby Context</span>
            <strong>No deathmatch lobby data saved yet.</strong>
            <small>Sync after deathmatch games to see the highest rank present.</small>
          </div>
          <div id="deathmatchStatsDashboard" class="mode-history-dashboard">
            <div class="loading-line">Sync latest matches to build the deathmatch baseline.</div>
          </div>
          <div id="deathmatchRecentMatches" class="match-history-list">
            <div class="loading-line">No deathmatch match history loaded yet.</div>
          </div>
        </section>
      </div>
    </section>

    <section class="panel intelligence-panel" aria-labelledby="intelligenceTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Instant Feedback</p>
          <h2 id="intelligenceTitle">Sourceful Intel</h2>
        </div>
        <div class="soft-rule">All stored match data</div>
      </div>
      <div id="instantIntelligence" class="intelligence-stack" aria-live="polite">
        <div class="loading-line">Sync latest matches to create the first 10-match baseline and start tracking patterns.</div>
      </div>
    </section>

    <section class="panel week-panel" aria-labelledby="weekTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">This Week</p>
          <h2 id="weekTitle">Focus Goals</h2>
        </div>
        <div class="metric-pill">Week <span id="currentWeek">1</span></div>
      </div>
      <div id="weeklyGoals" class="goal-list">
        <div class="loading-line">Loading goals...</div>
      </div>
    </section>

    <section class="panel journey-panel" aria-labelledby="journeyTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">70 Days</p>
          <h2 id="journeyTitle">Journey</h2>
        </div>
        <div class="soft-rule"><span id="approvedDays">0</span> approved days</div>
      </div>
      <div id="phaseLadder" class="phase-ladder"></div>
    </section>

    <section class="panel history-panel" aria-labelledby="historyTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Trajectory</p>
          <h2 id="historyTitle">70-Day History</h2>
        </div>
        <div class="soft-rule">Click any day to review records</div>
      </div>

      <div class="timeline-legend" aria-label="Timeline legend">
        <span><i class="legend-dot is-active"></i>Active</span>
        <span><i class="legend-dot is-complete"></i>Complete</span>
        <span><i class="legend-dot is-late"></i>Late</span>
        <span><i class="legend-dot is-partial"></i>Partial</span>
        <span><i class="legend-dot is-missed"></i>Missed</span>
        <span><i class="legend-dot is-future"></i>Future</span>
      </div>

      <div id="dayTimeline" class="day-timeline" aria-label="70-day clickable timeline">
        <div class="loading-line">Loading 70-day history...</div>
      </div>

      <div id="historyDetail" class="history-detail" aria-live="polite">
        <div class="loading-line">Select a day to view tasks, baseline, and comparison.</div>
      </div>
    </section>

    <section class="panel endgame-panel" aria-labelledby="endGameTitle">
      <div class="section-heading">
        <div>
          <p class="eyebrow">After Day 70</p>
          <h2 id="endGameTitle">End Game</h2>
        </div>
      </div>
      <ol class="endgame-list">
        <li>Is the player more disciplined?</li>
        <li>Is his gameplay improving?</li>
        <li>Does he review mistakes?</li>
        <li>Does he handle tilt better?</li>
        <li>Is the serious improvement path still motivating after structured work?</li>
        <li>What is the next realistic step?</li>
      </ol>
      <p class="principle">This tracker does not predict professional success. It measures whether a player is building the habits, evidence, and consistency needed to test the path seriously.</p>
    </section>
  </main>

  <noscript>
    <p class="noscript-warning">JavaScript is required for autosave.</p>
  </noscript>
  <script src="assets/app.js" defer></script>
</body>
</html>

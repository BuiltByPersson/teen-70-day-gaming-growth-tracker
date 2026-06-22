(() => {
  const apiBase = (document.body.dataset.apiBase || 'api/v1').replace(/\/$/, '');
  const fields = [
    'sleep_hours',
    'sleep_quality',
    'exercise_minutes',
    'valorant_minutes',
    'ranked_matches',
    'wins',
    'losses',
    'rr_change',
    'main_agent',
    'main_map',
    'hs_percent',
    'adr',
    'kd',
    'kast_percent',
    'competitive_lobby_avg_rank_tier',
    'competitive_lobby_avg_rank',
    'competitive_lobby_players_count',
    'dm_matches',
    'dm_kills',
    'dm_deaths',
    'dm_kd',
    'dm_hs_percent',
    'dm_kills_per_minute',
    'dm_lobby_highest_rank_tier',
    'dm_lobby_highest_rank',
    'dm_lobby_players_count',
    'focus_level',
    'tilt_level',
    'biggest_mistake',
    'one_fix_tomorrow'
  ];

  const autoFillFields = {
    competitive: [
      'ranked_matches',
      'wins',
      'losses',
      'main_agent',
      'main_map',
      'hs_percent',
      'adr',
      'kd',
      'kast_percent'
    ],
    deathmatch: [
      'dm_matches',
      'dm_kills',
      'dm_deaths',
      'dm_kd',
      'dm_hs_percent',
      'dm_kills_per_minute'
    ]
  };

  const baselineLabels = {
    sleep_hours: 'Sleep hours',
    sleep_quality: 'Sleep quality',
    exercise_minutes: 'Exercise minutes',
    valorant_minutes: 'Game minutes',
    ranked_matches: 'Ranked matches',
    wins: 'Wins',
    losses: 'Losses',
    rr_change: 'RR change',
    main_agent: 'Main agent',
    main_map: 'Main map',
    hs_percent: 'HS%',
    adr: 'ADR',
    kd: 'K/D',
    kast_percent: 'KAST%',
    competitive_lobby_avg_rank_tier: 'Competitive lobby tier',
    competitive_lobby_avg_rank: 'Competitive lobby rank',
    competitive_lobby_players_count: 'Competitive lobby players',
    dm_matches: 'DM matches',
    dm_kills: 'DM kills',
    dm_deaths: 'DM deaths',
    dm_kd: 'DM K/D',
    dm_hs_percent: 'DM HS%',
    dm_kills_per_minute: 'DM kills/min',
    dm_lobby_highest_rank_tier: 'DM highest lobby tier',
    dm_lobby_highest_rank: 'DM highest lobby rank',
    dm_lobby_players_count: 'DM lobby players',
    focus_level: 'Focus level',
    tilt_level: 'Tilt level',
    vod_reviewed: 'VOD reviewed',
    biggest_mistake: 'Biggest mistake',
    one_fix_tomorrow: 'One fix tomorrow'
  };

  const baselineDisplayFields = [
    'sleep_hours',
    'sleep_quality',
    'exercise_minutes',
    'valorant_minutes',
    'ranked_matches',
    'wins',
    'losses',
    'rr_change',
    'main_agent',
    'main_map',
    'hs_percent',
    'adr',
    'kd',
    'kast_percent',
    'competitive_lobby_avg_rank',
    'dm_matches',
    'dm_kills',
    'dm_deaths',
    'dm_kd',
    'dm_hs_percent',
    'dm_kills_per_minute',
    'dm_lobby_highest_rank',
    'focus_level',
    'tilt_level',
    'vod_reviewed'
  ];

  const comparisonFields = [
    'sleep_hours',
    'exercise_minutes',
    'valorant_minutes',
    'ranked_matches',
    'rr_change',
    'focus_level',
    'tilt_level'
  ];

  const lateBaselineFields = [
    { name: 'sleep_hours', type: 'number', attrs: 'min="0" max="14" step="0.5" inputmode="decimal"' },
    { name: 'sleep_quality', type: 'number', attrs: 'min="1" max="10" step="1" inputmode="numeric"' },
    { name: 'exercise_minutes', type: 'number', attrs: 'min="0" max="600" step="5" inputmode="numeric"' },
    { name: 'valorant_minutes', type: 'number', attrs: 'min="0" max="1440" step="5" inputmode="numeric"' },
    { name: 'ranked_matches', type: 'number', attrs: 'min="0" max="30" step="1" inputmode="numeric"' },
    { name: 'wins', type: 'number', attrs: 'min="0" max="30" step="1" inputmode="numeric"' },
    { name: 'losses', type: 'number', attrs: 'min="0" max="30" step="1" inputmode="numeric"' },
    { name: 'rr_change', type: 'number', attrs: 'min="-300" max="300" step="1" inputmode="numeric"' },
    { name: 'main_agent', type: 'text', attrs: 'maxlength="80"' },
    { name: 'main_map', type: 'text', attrs: 'maxlength="80"' },
    { name: 'hs_percent', type: 'number', attrs: 'min="0" max="100" step="0.1" inputmode="decimal"' },
    { name: 'adr', type: 'number', attrs: 'min="0" max="500" step="0.1" inputmode="decimal"' },
    { name: 'kd', type: 'number', attrs: 'min="0" max="10" step="0.01" inputmode="decimal"' },
    { name: 'kast_percent', type: 'number', attrs: 'min="0" max="100" step="0.1" inputmode="decimal"' },
    { name: 'focus_level', type: 'number', attrs: 'min="1" max="10" step="1" inputmode="numeric"' },
    { name: 'tilt_level', type: 'number', attrs: 'min="1" max="10" step="1" inputmode="numeric"' }
  ];

  const taskGuidance = {
    sleep_target: {
      mission: 'Mission: protect reaction time, mood, growth, and focus before thinking about ranked games.',
      example: 'Good entry: 9 hours slept and phone/screens stopped before the cutoff.'
    },
    movement_exercise: {
      mission: 'Mission: reset the body so gaming does not become only sitting, stress, and screen time.',
      example: 'Good entry: 30 minutes walk, gym, sport, mobility, or a real sweat session.'
    },
    warmup_mechanics: {
      mission: 'Mission: enter ranked with clean aim, movement, crosshair placement, and calm hands.',
      example: 'Good entry: 15-25 minutes range/deathmatch/mechanics before queueing ranked.'
    },
    focused_ranked: {
      mission: 'Mission: play fewer but better games with comms, discipline, and no autopilot queueing.',
      example: 'Good entry: 2-4 serious ranked games, then stop if focus or attitude drops.'
    },
    vod_review: {
      mission: 'Mission: turn mistakes into evidence. The goal is one clear lesson, not just more playtime.',
      example: 'Good entry: review one round and write one fix, such as waiting for trade contact.'
    },
    balance_rules: {
      mission: 'Mission: prove the grind can fit family rules, school, sleep, and healthy behavior.',
      example: 'Good entry: stayed under 4 hours, respected 22:00 cutoff, stopped after tilt.'
    }
  };

  const weeklyGoalGuidance = {
    minimap_awareness: {
      motive: 'Why it matters: entry players die less alone when they know where teammates, enemies, and gaps are before contact.',
      today: 'Today focus: glance at the minimap before first contact, after teammate calls, and when rotating.',
      example: 'Good sign: you can explain why you pushed, waited, or rotated based on map information.'
    },
    first_contact_discipline: {
      motive: 'Why it matters: taking first fight alone creates untradeable deaths and throws away space.',
      today: 'Today focus: take the first duel only when a teammate can trade, a flash/smoke helps, or you have a clear escape.',
      example: 'Good sign: you say "wait, trade me" or delay the peek instead of swinging from habit.'
    },
    vod_review_habit: {
      motive: 'Why it matters: review turns games into learning. Without review, the same mistakes stay invisible.',
      today: 'Today focus: watch one round or clip and write one mistake plus one fix for tomorrow.',
      example: 'Good sign: the fix is specific, like "hold crossfire with teammate" instead of "play better".'
    }
  };

  const els = {
    currentDay: document.getElementById('currentDay'),
    currentPhase: document.getElementById('currentPhase'),
    saveStatus: document.getElementById('saveStatus'),
    approvalStatus: document.getElementById('approvalStatus'),
    timeLeftToday: document.getElementById('timeLeftToday'),
    dayLockStatus: document.getElementById('dayLockStatus'),
    dayTimingCopy: document.getElementById('dayTimingCopy'),
    dayTimingWarning: document.getElementById('dayTimingWarning'),
    momentumXp: document.getElementById('momentumXp'),
    maxHours: document.getElementById('maxHours'),
    screenCutoff: document.getElementById('screenCutoff'),
    taskList: document.getElementById('taskList'),
    weeklyGoals: document.getElementById('weeklyGoals'),
    currentWeek: document.getElementById('currentWeek'),
    approvedDays: document.getElementById('approvedDays'),
    phaseLadder: document.getElementById('phaseLadder'),
    dayTimeline: document.getElementById('dayTimeline'),
    historyDetail: document.getElementById('historyDetail'),
    baselineForm: document.getElementById('baselineForm'),
    autoFillStatsButton: document.getElementById('autoFillStatsButton'),
    autoFillStatsStatus: document.getElementById('autoFillStatsStatus'),
    syncRoutineStatus: document.getElementById('syncRoutineStatus'),
    instantIntelligence: document.getElementById('instantIntelligence'),
    baselineTabs: Array.from(document.querySelectorAll('[data-baseline-tab]')),
    baselinePanels: Array.from(document.querySelectorAll('[data-baseline-panel]')),
    competitiveLobbyContext: document.getElementById('competitiveLobbyContext'),
    deathmatchLobbyContext: document.getElementById('deathmatchLobbyContext'),
    competitiveStatsDashboard: document.getElementById('competitiveStatsDashboard'),
    deathmatchStatsDashboard: document.getElementById('deathmatchStatsDashboard'),
    competitiveRecentMatches: document.getElementById('competitiveRecentMatches'),
    deathmatchRecentMatches: document.getElementById('deathmatchRecentMatches')
  };

  let state = null;
  let selectedHistoryDay = null;
  let baselineTimer = null;
  let dayTimer = null;
  let dayTimerTarget = 0;
  let hydrating = false;
  let activeStatsMode = 'competitive';

  function setSaveStatus(kind, text) {
    els.saveStatus.textContent = text;
    els.saveStatus.className = `save-status is-${kind}`;
  }

  function setAutoFillStatus(kind, text) {
    if (!els.autoFillStatsStatus) {
      return;
    }

    els.autoFillStatsStatus.textContent = text;
    els.autoFillStatsStatus.className = `auto-fill-status is-${kind}`;
  }

  function setBaselineTab(mode) {
    activeStatsMode = mode === 'deathmatch' ? 'deathmatch' : 'competitive';

    els.baselineTabs.forEach((tab) => {
      const active = tab.dataset.baselineTab === activeStatsMode;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    els.baselinePanels.forEach((panel) => {
      const active = panel.dataset.baselinePanel === activeStatsMode;
      panel.classList.toggle('is-active', active);
      panel.hidden = !active;
    });

    setAutoFillStatus('idle', '');
  }

  function formValue(name) {
    const input = els.baselineForm.elements[name];
    return input ? input.value : '';
  }

  function setFormValue(name, value) {
    const input = els.baselineForm.elements[name];
    if (!input) {
      return false;
    }

    input.value = value === null || value === undefined ? '' : String(value);
    return true;
  }

  function formatRankContext(rank, tier) {
    if (!rank && !tier) {
      return null;
    }

    if (rank && tier) {
      return `${rank} / tier ${tier}`;
    }

    return rank || `Tier ${tier}`;
  }

  function renderLobbyContexts() {
    if (els.competitiveLobbyContext) {
      const rank = formValue('competitive_lobby_avg_rank');
      const tier = formValue('competitive_lobby_avg_rank_tier');
      const players = formValue('competitive_lobby_players_count');
      const summary = formatRankContext(rank, tier);
      els.competitiveLobbyContext.innerHTML = summary
        ? `<span>Lobby Context</span><strong>Average lobby: ${escapeHtml(summary)}</strong><small>${escapeHtml(players || 0)} ranked players sampled from recent competitive matches.</small>`
        : '<span>Lobby Context</span><strong>No competitive lobby data saved yet.</strong><small>Auto-fill after ranked matches to estimate average lobby rank.</small>';
    }

    if (els.deathmatchLobbyContext) {
      const rank = formValue('dm_lobby_highest_rank');
      const tier = formValue('dm_lobby_highest_rank_tier');
      const players = formValue('dm_lobby_players_count');
      const summary = formatRankContext(rank, tier);
      els.deathmatchLobbyContext.innerHTML = summary
        ? `<span>Lobby Context</span><strong>Highest rank present: ${escapeHtml(summary)}</strong><small>${escapeHtml(players || 0)} ranked players sampled from recent deathmatch lobbies.</small>`
        : '<span>Lobby Context</span><strong>No deathmatch lobby data saved yet.</strong><small>Auto-fill after deathmatch games to see the highest rank present.</small>';
    }
  }

  async function apiGet(path) {
    const response = await fetch(`${apiBase}/${path}`, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    });
    return parseApiResponse(response);
  }

  async function apiPost(path, payload) {
    const response = await fetch(`${apiBase}/${path}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(payload)
    });
    return parseApiResponse(response);
  }

  async function parseApiResponse(response) {
    let body;
    try {
      body = await response.json();
    } catch (error) {
      throw new Error('Server returned an invalid response');
    }

    if (!response.ok || !body.ok) {
      const error = new Error(body.error || 'Request failed');
      error.data = body.data || null;
      throw error;
    }

    return body.data;
  }

  function wait(ms) {
    return new Promise((resolve) => window.setTimeout(resolve, ms));
  }

  async function withRetry(request) {
    try {
      return await request();
    } catch (firstError) {
      await wait(700);
      return request();
    }
  }

  async function loadState() {
    setSaveStatus('saving', 'Loading');
    try {
      state = await apiGet('get_state.php');
      if (!selectedHistoryDay) {
        selectedHistoryDay = state.current_day;
      }
      render();
      setSaveStatus('saved', 'Saved');
    } catch (error) {
      setSaveStatus('failed', 'Load failed');
    }
  }

  function render() {
    if (!state) {
      return;
    }

    els.currentDay.textContent = `${state.current_day} / 70`;
    els.currentPhase.textContent = state.phase.name;
    els.approvalStatus.textContent = state.today.approved ? 'Approved' : 'Pending';
    els.momentumXp.textContent = String(state.metrics.momentum_xp || 0);
    els.maxHours.textContent = String(state.settings_public.max_hours_per_day || 4);
    els.screenCutoff.textContent = state.settings_public.screen_cutoff || '22:00';
    els.currentWeek.textContent = String(state.current_week || 1);
    els.approvedDays.textContent = String(state.approved_days || 0);

    renderTasks();
    renderBaseline();
    renderWeeklyGoals();
    renderPhases();
    renderHistoryTimeline();
    renderSelectedHistoryDay();
    renderDayTiming();
    renderSyncControls();
    renderMatchHistoryDashboards();
    renderIntelligence();
  }

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    })[character]);
  }

  function formatRecordValue(value, field = '') {
    if (value === null || value === undefined || value === '') {
      return '-';
    }

    if (field === 'vod_reviewed') {
      return Number(value) === 1 ? 'Yes' : 'No';
    }

    if (field === 'rr_change') {
      const number = Number(value);
      return Number.isFinite(number) && number > 0 ? `+${number}` : String(value);
    }

    return String(value);
  }

  function formatTimeLeft(totalSeconds) {
    const safeSeconds = Math.max(0, Number(totalSeconds) || 0);
    const totalMinutes = Math.ceil(safeSeconds / 60);
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
  }

  function updateDayTimer() {
    const secondsLeft = Math.max(0, Math.ceil((dayTimerTarget - Date.now()) / 1000));
    els.timeLeftToday.textContent = formatTimeLeft(secondsLeft);

    if (secondsLeft > 0 && secondsLeft < 3600) {
      els.dayTimingWarning.textContent = 'Less than 1 hour left to finish today\'s check-in.';
    } else {
      els.dayTimingWarning.textContent = '';
    }

    if (secondsLeft <= 0) {
      window.clearInterval(dayTimer);
      dayTimer = null;
      loadState();
    }
  }

  function renderDayTiming() {
    const timing = state.day_timing || {};
    const timezone = timing.timezone || state.project_timezone || 'Europe/Stockholm';
    const rollover = timing.rollover_time || '00:00';

    els.dayTimingCopy.textContent = `Today locks at ${rollover} ${timezone}. Add your data before midnight.`;
    els.dayLockStatus.textContent = timing.next_rollover_local ? `Next: ${timing.next_rollover_local}` : timezone;

    window.clearInterval(dayTimer);
    dayTimer = null;

    if (typeof timing.seconds_until_rollover === 'number') {
      dayTimerTarget = Date.now() + (timing.seconds_until_rollover * 1000);
      updateDayTimer();
      dayTimer = window.setInterval(updateDayTimer, 1000);
    } else {
      els.timeLeftToday.textContent = '--:--';
      els.dayTimingWarning.textContent = '';
    }
  }

  function renderSyncControls() {
    const sync = state.today || {};
    const remaining = Number(sync.sync_remaining ?? 0);
    const cap = Number(sync.sync_cap || 3);
    const count = Number(sync.sync_count || 0);
    const capped = remaining <= 0;

    if (els.autoFillStatsButton) {
      els.autoFillStatsButton.textContent = capped
        ? 'Daily Sync Cap Reached'
        : `Sync Latest Matches (${remaining}/${cap} remaining today)`;
      els.autoFillStatsButton.disabled = capped;
    }

    if (els.syncRoutineStatus) {
      if (capped) {
        els.syncRoutineStatus.textContent = 'Finalized Baseline';
      } else {
        els.syncRoutineStatus.textContent = `${count}/${cap} syncs used`;
      }
    }

    if (capped) {
      setAutoFillStatus('failed', 'Daily Sync Cap Reached. Focus on gameplay.');
    }
  }

  function metricValue(value, suffix = '') {
    if (value === null || value === undefined || value === '') {
      return '-';
    }

    return `${value}${suffix}`;
  }

  function deltaTag(delta, suffix = '') {
    if (!delta || delta.value === null || delta.value === undefined) {
      return '<span class="delta-tag is-flat">No baseline</span>';
    }

    const value = Number(delta.value);
    const sign = value > 0 ? '+' : '';
    return `<span class="delta-tag is-${escapeHtml(delta.direction)}">${escapeHtml(sign + value + suffix)}</span>`;
  }

  function metricBar(value, max) {
    const number = Number(value);
    const width = Number.isFinite(number) && max > 0 ? Math.max(0, Math.min(100, (number / max) * 100)) : 0;
    const stateClass = width >= 85 ? 'is-good' : (width >= 60 ? 'is-warning' : 'is-danger');
    return `<span class="intel-bar ${stateClass}"><i style="width:${width}%"></i></span>`;
  }

  function intelMetric(label, value, suffix, delta, max) {
    return `
      <article class="intel-metric">
        <div>
          <span>${escapeHtml(label)}</span>
          <strong>${escapeHtml(metricValue(value, suffix))}</strong>
        </div>
        ${deltaTag(delta, suffix)}
        ${metricBar(value, max)}
      </article>
    `;
  }

  function renderFatigue(fatigue) {
    if (!fatigue || !fatigue.active) {
      return `
        <article class="intel-note">
          <span>Fatigue Threshold</span>
          <strong>No signal yet</strong>
          <p>${escapeHtml(fatigue ? fatigue.message : 'Store more than 3 competitive matches before this activates.')}</p>
        </article>
      `;
    }

    return `
      <article class="intel-note ${fatigue.warning ? 'is-warning' : 'is-good'}">
        <span>Fatigue Threshold</span>
        <strong>${fatigue.warning ? 'Drop-off detected' : 'Stable after match 3'}</strong>
        <p>${escapeHtml(fatigue.message)}</p>
        <small>HS ${escapeHtml(metricValue(fatigue.hs_drop, '%'))} / ADR ${escapeHtml(metricValue(fatigue.adr_drop, ''))}</small>
      </article>
    `;
  }

  function renderLobbyChallenge(lobby) {
    if (!lobby || lobby.delta === null || lobby.delta === undefined) {
      return `
        <article class="intel-note">
          <span>Lobby Challenge Factor</span>
          <strong>Unknown</strong>
          <p>Sync competitive matches with lobby rank data to compare opponent level.</p>
        </article>
      `;
    }

    const hard = Number(lobby.delta) > 1;
    return `
      <article class="intel-note ${hard ? 'is-warning' : 'is-good'}">
        <span>Lobby Challenge Factor</span>
        <strong>${escapeHtml(lobby.label)}</strong>
        <p>Average lobby tier is ${escapeHtml(lobby.delta > 0 ? '+' : '')}${escapeHtml(lobby.delta)} from the player's stored rank.</p>
      </article>
    `;
  }

  function modeHistory(mode) {
    const history = state.match_history || {};
    return history[mode] || {};
  }

  function formatMetric(value, suffix = '') {
    if (value === null || value === undefined || value === '') {
      return '-';
    }

    return `${value}${suffix}`;
  }

  function topList(items) {
    if (!Array.isArray(items) || items.length === 0) {
      return 'No pattern yet';
    }

    return items.map((item) => `${item.value} (${item.count})`).join(', ');
  }

  function shortMatchDate(timestamp) {
    if (!timestamp) {
      return '-';
    }

    const date = new Date(timestamp);
    if (Number.isNaN(date.getTime())) {
      return String(timestamp).slice(0, 10);
    }

    return date.toLocaleDateString('sv-SE', { month: '2-digit', day: '2-digit' });
  }

  function historyStat(label, value, suffix = '', delta = null, max = null) {
    return `
      <article class="history-stat">
        <span>${escapeHtml(label)}</span>
        <strong>${escapeHtml(formatMetric(value, suffix))}</strong>
        ${delta ? deltaTag(delta, suffix) : ''}
        ${max ? metricBar(value, max) : ''}
      </article>
    `;
  }

  function renderRecentMatches(mode, target) {
    if (!target) {
      return;
    }

    const history = modeHistory(mode);
    const matches = Array.isArray(history.recent_matches) ? history.recent_matches : [];
    const modeLabel = mode === 'competitive' ? 'competitive' : 'deathmatch';

    if (matches.length === 0) {
      target.innerHTML = `<div class="loading-line">No ${modeLabel} matches stored yet. Sync latest matches to create the first 10-match baseline.</div>`;
      return;
    }

    target.innerHTML = `
      <div class="match-history-head">
        <span>Recent Stored Matches</span>
        <strong>Latest ${escapeHtml(matches.length)} ${escapeHtml(modeLabel)}</strong>
      </div>
      <div class="match-row-list">
        ${matches.map((match) => {
          const secondary = mode === 'competitive'
            ? `ADR ${formatMetric(match.adr)} / KAST ${formatMetric(match.kast_percent, '%')}`
            : `KPM ${formatMetric(match.kills_per_minute)} / highest tier ${formatMetric(match.lobby_highest_tier_id)}`;
          return `
            <article class="match-row">
              <div>
                <span>${escapeHtml(shortMatchDate(match.match_timestamp))} / ${escapeHtml(match.map || 'Unknown map')}</span>
                <strong>${escapeHtml(match.agent || 'Unknown agent')}</strong>
              </div>
              <div>
                <span>K/D</span>
                <strong>${escapeHtml(formatMetric(match.kd))}</strong>
              </div>
              <div>
                <span>HS%</span>
                <strong>${escapeHtml(formatMetric(match.hs_percent, '%'))}</strong>
              </div>
              <small>${escapeHtml(match.kills)}-${escapeHtml(match.deaths)} / ${escapeHtml(secondary)}</small>
            </article>
          `;
        }).join('')}
      </div>
    `;
  }

  function renderTrendStrip(mode, trend) {
    if (!Array.isArray(trend) || trend.length === 0) {
      return '<div class="loading-line">Trend appears after stored matches exist across sync days.</div>';
    }

    return `
      <div class="trend-strip">
        ${trend.map((item) => {
          const averages = item.averages || {};
          const secondary = mode === 'competitive'
            ? `ADR ${formatMetric(averages.adr)} / HS ${formatMetric(averages.hs_percent, '%')}`
            : `KPM ${formatMetric(averages.kills_per_minute)} / HS ${formatMetric(averages.hs_percent, '%')}`;
          return `
            <article>
              <span>Day ${escapeHtml(item.day)}</span>
              <strong>K/D ${escapeHtml(formatMetric(averages.kd))}</strong>
              <small>${escapeHtml(averages.matches || 0)} matches / ${escapeHtml(secondary)}</small>
            </article>
          `;
        }).join('')}
      </div>
    `;
  }

  function renderModeDashboard(mode, target) {
    if (!target) {
      return;
    }

    const history = modeHistory(mode);
    const all = history.all_time || {};
    const baseline = history.baseline_10 || {};
    const latest = history.latest_10 || {};
    const deltas = history.growth_deltas || {};
    const label = mode === 'competitive' ? 'Competitive' : 'Deathmatch';

    if (!all.matches) {
      target.innerHTML = `<div class="loading-line">No ${label.toLowerCase()} evidence stored yet. The first sync creates the 10-match baseline.</div>`;
      return;
    }

    const mainMetrics = mode === 'competitive'
      ? `
        ${historyStat('All-Time Matches', all.matches)}
        ${historyStat('All-Time K/D', all.kd, '', null, 2)}
        ${historyStat('All-Time HS%', all.hs_percent, '%', null, 45)}
        ${historyStat('All-Time ADR', all.adr, '', null, 220)}
        ${historyStat('Latest 10 K/D', latest.kd, '', deltas.kd, 2)}
        ${historyStat('Latest 10 ADR', latest.adr, '', deltas.adr, 220)}
      `
      : `
        ${historyStat('All-Time Matches', all.matches)}
        ${historyStat('All-Time K/D', all.kd, '', null, 2.5)}
        ${historyStat('All-Time HS%', all.hs_percent, '%', null, 45)}
        ${historyStat('All-Time Kills/Min', all.kills_per_minute, '', null, 6)}
        ${historyStat('Latest 10 K/D', latest.kd, '', deltas.kd, 2.5)}
        ${historyStat('Latest 10 KPM', latest.kills_per_minute, '', deltas.kills_per_minute, 6)}
      `;

    target.innerHTML = `
      <div class="mode-history-head">
        <div>
          <span>${escapeHtml(label)} Evidence</span>
          <strong>${escapeHtml(all.matches)} stored matches</strong>
        </div>
        <small>Baseline = first 10 stored. Current form = latest 10 stored.</small>
      </div>
      <div class="history-stat-grid">
        ${mainMetrics}
      </div>
      <div class="history-baseline-grid">
        <article>
          <span>First 10 Baseline</span>
          <strong>K/D ${escapeHtml(formatMetric(baseline.kd))} / HS ${escapeHtml(formatMetric(baseline.hs_percent, '%'))}</strong>
          <small>${mode === 'competitive' ? `ADR ${formatMetric(baseline.adr)}` : `KPM ${formatMetric(baseline.kills_per_minute)}`}</small>
        </article>
        <article>
          <span>Latest 10 Form</span>
          <strong>K/D ${escapeHtml(formatMetric(latest.kd))} / HS ${escapeHtml(formatMetric(latest.hs_percent, '%'))}</strong>
          <small>${mode === 'competitive' ? `ADR ${formatMetric(latest.adr)}` : `KPM ${formatMetric(latest.kills_per_minute)}`}</small>
        </article>
        <article>
          <span>Main Agents</span>
          <strong>${escapeHtml(topList(history.top_agents))}</strong>
          <small>Most repeated picks in stored matches.</small>
        </article>
        <article>
          <span>Main Maps</span>
          <strong>${escapeHtml(topList(history.top_maps))}</strong>
          <small>Maps appearing most often in stored matches.</small>
        </article>
      </div>
      ${renderTrendStrip(mode, history.daily_trend)}
    `;
  }

  function renderMatchHistoryDashboards() {
    renderModeDashboard('competitive', els.competitiveStatsDashboard);
    renderModeDashboard('deathmatch', els.deathmatchStatsDashboard);
    renderRecentMatches('competitive', els.competitiveRecentMatches);
    renderRecentMatches('deathmatch', els.deathmatchRecentMatches);
  }

  function renderIntelligence() {
    if (!els.instantIntelligence) {
      return;
    }

    const intel = state.intelligence || {};
    const comp = intel.competitive || {};
    const history = state.match_history || {};
    const compHistory = history.competitive || {};
    const dmHistory = history.deathmatch || {};
    const compAll = compHistory.all_time || {};
    const compLatest = compHistory.latest_10 || {};
    const dmAll = dmHistory.all_time || {};
    const dmLatest = dmHistory.latest_10 || {};

    if (!history.total_matches) {
      els.instantIntelligence.innerHTML = '<div class="loading-line">Sync latest matches to create the first 10-match baseline. Future syncs will add only new match IDs.</div>';
      return;
    }

    els.instantIntelligence.innerHTML = `
      <div class="intel-group">
        <div class="intel-group-head">
          <span>Evidence Base</span>
          <strong>${escapeHtml(history.total_matches)} total stored matches</strong>
        </div>
        <div class="intel-note-grid">
          <article class="intel-note is-good">
            <span>Baseline Rule</span>
            <strong>First 10 vs latest 10</strong>
            <p>The first synced matches stay as the baseline. Each sync inserts only unseen match IDs, so the evidence set grows over time.</p>
          </article>
          ${renderLobbyChallenge(comp.lobby_rank_differential)}
        </div>
      </div>
      <div class="intel-group">
        <div class="intel-group-head">
          <span>Competitive Situation</span>
          <strong>${escapeHtml(compAll.matches || 0)} stored ranked matches</strong>
        </div>
        <div class="intel-grid">
          ${intelMetric('Latest 10 ADR', compLatest.adr, '', compHistory.growth_deltas ? compHistory.growth_deltas.adr : null, 220)}
          ${intelMetric('Latest 10 HS%', compLatest.hs_percent, '%', compHistory.growth_deltas ? compHistory.growth_deltas.hs_percent : null, 45)}
          ${intelMetric('Latest 10 K/D', compLatest.kd, '', compHistory.growth_deltas ? compHistory.growth_deltas.kd : null, 2)}
        </div>
        <div class="intel-note-grid">
          ${renderFatigue(comp.fatigue)}
          <article class="intel-note">
            <span>Impact Factor</span>
            <strong>${escapeHtml(formatMetric(compLatest.impact_factor))}</strong>
            <p>Latest 10 impact combines ADR and KAST, so damage and team-round value matter more than raw kills.</p>
          </article>
        </div>
      </div>
      <div class="intel-group">
        <div class="intel-group-head">
          <span>Deathmatch Mechanics</span>
          <strong>${escapeHtml(dmAll.matches || 0)} stored deathmatches</strong>
        </div>
        <div class="intel-grid">
          ${intelMetric('Latest 10 DM K/D', dmLatest.kd, '', dmHistory.growth_deltas ? dmHistory.growth_deltas.kd : null, 2.5)}
          ${intelMetric('Latest 10 DM HS%', dmLatest.hs_percent, '%', dmHistory.growth_deltas ? dmHistory.growth_deltas.hs_percent : null, 45)}
          ${intelMetric('Latest 10 Kills / Min', dmLatest.kills_per_minute, '', dmHistory.growth_deltas ? dmHistory.growth_deltas.kills_per_minute : null, 6)}
        </div>
      </div>
    `;
  }

  function renderTasks() {
    els.taskList.innerHTML = '';

    state.today.tasks.forEach((task) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = `task-card${task.completed ? ' is-complete' : ''}`;
      button.dataset.taskKey = task.task_key;
      button.setAttribute('aria-pressed', task.completed ? 'true' : 'false');

      const mark = document.createElement('span');
      mark.className = 'task-mark';
      mark.textContent = task.completed ? 'OK' : '';

      const body = document.createElement('span');
      const label = document.createElement('span');
      label.className = 'task-label';
      label.textContent = task.label;

      const meta = document.createElement('span');
      meta.className = 'task-meta';
      meta.textContent = task.description || 'Daily objective';

      const guidance = taskGuidance[task.task_key] || null;
      const mission = document.createElement('span');
      mission.className = 'task-mission';
      mission.textContent = guidance ? guidance.mission : 'Mission: complete this objective with focus and honesty.';

      const example = document.createElement('span');
      example.className = 'task-example';
      example.textContent = guidance ? guidance.example : 'Good entry: complete it only when it was actually done.';

      const reward = document.createElement('span');
      reward.className = 'task-reward';
      reward.textContent = task.completed ? 'Objective complete' : `+${task.xp} XP`;

      body.append(label, meta, mission, example, reward);
      button.append(mark, body);
      button.addEventListener('click', () => toggleTask(button, task));
      els.taskList.appendChild(button);
    });
  }

  function setTaskVisual(button, completed, xp) {
    button.classList.toggle('is-complete', completed);
    button.setAttribute('aria-pressed', completed ? 'true' : 'false');
    const mark = button.querySelector('.task-mark');
    const reward = button.querySelector('.task-reward');
    if (mark) {
      mark.textContent = completed ? 'OK' : '';
    }
    if (reward) {
      reward.textContent = completed ? 'Momentum gained' : `+${xp} XP`;
    }
  }

  async function toggleTask(button, task) {
    const completed = !button.classList.contains('is-complete');
    setTaskVisual(button, completed, task.xp);
    setSaveStatus('saving', 'Saving...');

    try {
      const data = await withRetry(() => apiPost('save_task.php', {
        day: state.current_day,
        task_key: task.task_key,
        completed
      }));

      const index = state.today.tasks.findIndex((item) => item.task_key === task.task_key);
      if (index !== -1) {
        state.today.tasks[index] = data.task;
      }
      const daySummary = state.days[String(state.current_day)] || state.days[state.current_day];
      if (daySummary) {
        daySummary.completed_tasks = state.today.tasks.filter((item) => Number(item.completed) === 1).length;
      }
      state.metrics.momentum_xp = data.momentum_xp;
      els.momentumXp.textContent = String(data.momentum_xp || 0);
      setTaskVisual(button, Boolean(data.task.completed), data.task.xp);
      renderHistoryTimeline();
      if (selectedHistoryDay === state.current_day) {
        renderHistoryDetail(buildActiveHistoryData());
      }
      setSaveStatus('saved', 'Saved');
    } catch (error) {
      setTaskVisual(button, !completed, task.xp);
      setSaveStatus('failed', 'Save failed - retry');
    }
  }

  function renderBaseline() {
    const baseline = state.today.baseline || {};
    hydrating = true;

    fields.forEach((field) => {
      const input = els.baselineForm.elements[field];
      if (!input) {
        return;
      }
      input.value = baseline[field] ?? '';
    });

    const reviewed = els.baselineForm.elements.vod_reviewed;
    reviewed.checked = Number(baseline.vod_reviewed || 0) === 1;
    hydrating = false;
    renderLobbyContexts();
  }

  function collectBaseline() {
    const payload = { day: state.current_day };

    fields.forEach((field) => {
      const input = els.baselineForm.elements[field];
      payload[field] = input && input.value !== '' ? input.value : null;
    });

    payload.vod_reviewed = Boolean(els.baselineForm.elements.vod_reviewed.checked);
    return payload;
  }

  function scheduleBaselineSave() {
    if (hydrating || !state) {
      return;
    }

    window.clearTimeout(baselineTimer);
    setSaveStatus('saving', 'Saving...');
    baselineTimer = window.setTimeout(saveBaseline, 650);
  }

  async function saveBaseline() {
    try {
      const data = await withRetry(() => apiPost('save_baseline.php', collectBaseline()));
      state.today.baseline = data.baseline;
      const daySummary = state.days[String(state.current_day)] || state.days[state.current_day];
      if (daySummary) {
        daySummary.has_baseline = 1;
      }
      renderHistoryTimeline();
      if (selectedHistoryDay === state.current_day) {
        renderHistoryDetail(buildActiveHistoryData());
      }
      setSaveStatus('saved', 'Saved');
    } catch (error) {
      setSaveStatus('failed', 'Save failed - retry');
    }
  }

  function applyLobbyContext(mode, context) {
    if (!context) {
      return;
    }

    if (mode === 'competitive') {
      setFormValue('competitive_lobby_avg_rank_tier', context.average_rank_tier ?? '');
      setFormValue('competitive_lobby_avg_rank', context.average_rank ?? '');
      setFormValue('competitive_lobby_players_count', context.players_count ?? '');
    } else {
      setFormValue('dm_lobby_highest_rank_tier', context.highest_rank_tier ?? '');
      setFormValue('dm_lobby_highest_rank', context.highest_rank ?? '');
      setFormValue('dm_lobby_players_count', context.players_count ?? '');
    }
  }

  function applyAutoFillStats(mode, stats) {
    let changed = false;

    (autoFillFields[mode] || []).forEach((field) => {
      const input = els.baselineForm.elements[field];
      if (!input || stats[field] === null || stats[field] === undefined || stats[field] === '') {
        return;
      }

      input.value = String(stats[field]);
      changed = true;
    });

    return changed;
  }

  async function autoFillStats() {
    if (!state || !els.autoFillStatsButton) {
      return;
    }

    if (Number(state.today.sync_remaining || 0) <= 0) {
      renderSyncControls();
      return;
    }

    els.autoFillStatsButton.disabled = true;
    setAutoFillStatus('saving', 'Fetching...');

    try {
      const payload = await apiGet('fetch_valorant_stats.php');
      const competitiveStats = payload.competitive || {};
      const deathmatchStats = payload.deathmatch || {};
      const activeStats = payload[activeStatsMode] || {};
      const competitiveCount = Number(competitiveStats.matches_considered || 0);
      const deathmatchCount = Number(deathmatchStats.matches_considered || 0);
      const activeMatchCount = Number(activeStats.matches_considered || 0);
      const inserted = payload.inserted_matches || {};

      if (payload.sync) {
        state.today.sync_count = payload.sync.sync_count;
        state.today.sync_remaining = payload.sync.sync_remaining;
        state.today.sync_cap = payload.sync.sync_cap;
        state.today.baseline_finalized = payload.sync.baseline_finalized;
        state.today.baseline_finalized_at = payload.sync.baseline_finalized_at;
      }
      if (payload.intelligence) {
        state.intelligence = payload.intelligence;
      }
      if (payload.match_history) {
        state.match_history = payload.match_history;
      }

      applyLobbyContext('competitive', payload.competitive ? payload.competitive.lobby_context : null);
      applyLobbyContext('deathmatch', payload.deathmatch ? payload.deathmatch.lobby_context : null);
      const changedCompetitive = applyAutoFillStats('competitive', competitiveStats);
      const changedDeathmatch = applyAutoFillStats('deathmatch', deathmatchStats);
      renderLobbyContexts();
      renderSyncControls();
      renderMatchHistoryDashboards();
      renderIntelligence();

      if (competitiveCount < 1 && deathmatchCount < 1) {
        setAutoFillStatus('failed', activeStats.message || 'No recent Competitive or Deathmatch matches found.');
        return;
      }

      if (!changedCompetitive && !changedDeathmatch) {
        setAutoFillStatus('failed', 'No usable match stats found.');
        return;
      }

      const insertedCount = Number(inserted.competitive || 0) + Number(inserted.deathmatch || 0);
      const status = insertedCount > 0
        ? `Stored ${insertedCount} new match${insertedCount === 1 ? '' : 'es'}; autosave queued.`
        : `No new match IDs; refreshed ${activeMatchCount} ${activeStatsMode} match${activeMatchCount === 1 ? '' : 'es'}.`;
      setAutoFillStatus('saved', status);
      scheduleBaselineSave();
    } catch (error) {
      if (error.data && error.data.sync) {
        state.today.sync_count = error.data.sync.sync_count;
        state.today.sync_remaining = error.data.sync.sync_remaining;
        state.today.sync_cap = error.data.sync.sync_cap;
        state.today.baseline_finalized = error.data.sync.baseline_finalized;
        state.today.baseline_finalized_at = error.data.sync.baseline_finalized_at;
      }
      if (error.data && error.data.intelligence) {
        state.intelligence = error.data.intelligence;
      }
      if (error.data && error.data.match_history) {
        state.match_history = error.data.match_history;
      }
      renderSyncControls();
      renderMatchHistoryDashboards();
      renderIntelligence();
      setAutoFillStatus('failed', error.message || 'Failed to fetch stats.');
    } finally {
      renderSyncControls();
    }
  }

  function renderWeeklyGoals() {
    els.weeklyGoals.innerHTML = '';

    state.weekly_goals.forEach((goal) => {
      const label = document.createElement('label');
      label.className = `goal-card${goal.completed ? ' is-complete' : ''}`;

      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.checked = Boolean(goal.completed);
      checkbox.dataset.goalKey = goal.goal_key;

      const body = document.createElement('span');
      const title = document.createElement('span');
      title.className = 'goal-label';
      title.textContent = goal.label;

      const description = document.createElement('span');
      description.className = 'goal-description';
      description.textContent = goal.description || 'Weekly focus';

      const guidance = weeklyGoalGuidance[goal.goal_key] || null;

      const motive = document.createElement('span');
      motive.className = 'goal-pointer';
      motive.textContent = guidance ? guidance.motive : 'Why it matters: this goal supports better habits and clearer evidence.';

      const today = document.createElement('span');
      today.className = 'goal-pointer is-today';
      today.textContent = guidance ? guidance.today : 'Today focus: choose one concrete action and complete it honestly.';

      const example = document.createElement('span');
      example.className = 'goal-example';
      example.textContent = guidance ? guidance.example : 'Good sign: you can describe exactly what changed in your play.';

      body.append(title, description, motive, today, example);
      label.append(checkbox, body);
      checkbox.addEventListener('change', () => saveWeeklyGoal(label, checkbox, goal));
      els.weeklyGoals.appendChild(label);
    });
  }

  async function saveWeeklyGoal(label, checkbox, goal) {
    const completed = checkbox.checked;
    label.classList.toggle('is-complete', completed);
    setSaveStatus('saving', 'Saving...');

    try {
      const data = await withRetry(() => apiPost('save_weekly_goal.php', {
        week: state.current_week,
        goal_key: goal.goal_key,
        completed
      }));

      const index = state.weekly_goals.findIndex((item) => item.goal_key === goal.goal_key);
      if (index !== -1) {
        state.weekly_goals[index] = data.goal;
      }
      checkbox.checked = Boolean(data.goal.completed);
      label.classList.toggle('is-complete', Boolean(data.goal.completed));
      setSaveStatus('saved', 'Saved');
    } catch (error) {
      checkbox.checked = !completed;
      label.classList.toggle('is-complete', !completed);
      setSaveStatus('failed', 'Save failed - retry');
    }
  }

  function renderPhases() {
    els.phaseLadder.innerHTML = '';

    state.phases.forEach((phase) => {
      const card = document.createElement('article');
      card.className = `phase-card is-${phase.status}`;

      const status = document.createElement('span');
      status.className = 'phase-state';
      status.textContent = phase.status;

      const name = document.createElement('h3');
      name.className = 'phase-name';
      name.textContent = phase.name;

      const range = document.createElement('span');
      range.className = 'phase-range';
      range.textContent = phase.range;

      const purpose = document.createElement('span');
      purpose.className = 'phase-purpose';
      purpose.textContent = phase.purpose;

      card.append(status, name, range, purpose);
      els.phaseLadder.appendChild(card);
    });
  }

  function historyStatus(day) {
    const completedTasks = Number(day.completed_tasks || 0);
    const totalTasks = Number(day.total_tasks || 0);
    const hasBaseline = Number(day.has_baseline || 0) === 1;

    if (day.day === state.current_day) {
      return 'active';
    }

    if (Number(day.late_entry || 0) === 1) {
      return 'late';
    }

    if (day.approved) {
      return 'approved';
    }

    if (totalTasks > 0 && completedTasks >= totalTasks) {
      return 'complete';
    }

    if (completedTasks > 0 || hasBaseline) {
      return 'partial';
    }

    if (day.day < state.current_day) {
      return 'missed';
    }

    return 'future';
  }

  function renderHistoryTimeline() {
    if (!els.dayTimeline || !state.days) {
      return;
    }

    els.dayTimeline.innerHTML = '';

    Object.values(state.days).forEach((day) => {
      const button = document.createElement('button');
      const status = historyStatus(day);
      button.type = 'button';
      button.className = `timeline-day is-${status}${day.day === selectedHistoryDay ? ' is-selected' : ''}`;
      button.dataset.historyDay = String(day.day);
      button.title = `Day ${day.day}: ${day.completed_tasks}/${day.total_tasks} tasks`;
      button.setAttribute('aria-label', `View Day ${day.day}`);
      button.setAttribute('aria-pressed', day.day === selectedHistoryDay ? 'true' : 'false');

      const number = document.createElement('span');
      number.className = 'timeline-number';
      number.textContent = String(day.day);

      const progress = document.createElement('span');
      progress.className = 'timeline-progress';
      progress.textContent = `${day.completed_tasks}/${day.total_tasks}`;

      button.append(number, progress);
      button.addEventListener('click', () => loadHistoryDay(day.day));
      els.dayTimeline.appendChild(button);
    });
  }

  function buildActiveHistoryData() {
    const summary = state.days[String(state.current_day)] || state.days[state.current_day] || {};

    return {
      current_day: state.current_day,
      selected_day: state.current_day,
      is_active_day: true,
      week: state.current_week,
      day: {
        day: state.today.day,
        date: state.today.date,
        phase: state.today.phase,
        approved: state.today.approved,
        approved_at: null,
        parent_note: state.today.parent_note,
        late_entry: Number(state.today.late_entry || 0),
        late_reason: state.today.late_reason || null,
        late_note: state.today.late_note || null,
        late_edit_count: Number(state.today.late_edit_count || 0),
        penalty_points: Number(state.today.penalty_points || 0),
        late_penalty_excused: Number(state.today.late_penalty_excused || 0),
        late_recovery_available: false,
        completed_tasks: summary.completed_tasks || 0,
        total_tasks: summary.total_tasks || state.today.tasks.length,
        has_baseline: Object.keys(state.today.baseline || {}).length > 0 ? 1 : 0
      },
      tasks: state.today.tasks,
      baseline: state.today.baseline || {}
    };
  }

  function renderSelectedHistoryDay() {
    if (!els.historyDetail || !state) {
      return;
    }

    if (!selectedHistoryDay || selectedHistoryDay === state.current_day) {
      selectedHistoryDay = state.current_day;
      renderHistoryDetail(buildActiveHistoryData());
      return;
    }

    loadHistoryDay(selectedHistoryDay);
  }

  async function loadHistoryDay(day) {
    selectedHistoryDay = Number(day);
    renderHistoryTimeline();

    if (selectedHistoryDay === state.current_day) {
      renderHistoryDetail(buildActiveHistoryData());
      return;
    }

    els.historyDetail.innerHTML = '<div class="loading-line">Loading day records...</div>';

    try {
      const data = await apiGet(`get_day.php?day=${encodeURIComponent(selectedHistoryDay)}`);
      renderHistoryDetail(data);
    } catch (error) {
      els.historyDetail.innerHTML = `<div class="loading-line">Could not load Day ${escapeHtml(selectedHistoryDay)}.</div>`;
    }
  }

  function renderTaskHistory(tasks) {
    if (!Array.isArray(tasks) || tasks.length === 0) {
      return '<p class="history-empty">No tasks found for this day.</p>';
    }

    return `
      <div class="history-task-list">
        ${tasks.map((task) => `
          <div class="history-task ${Number(task.completed) === 1 ? 'is-complete' : ''}">
            <span>${Number(task.completed) === 1 ? 'OK' : '-'}</span>
            <strong>${escapeHtml(task.label)}</strong>
          </div>
        `).join('')}
      </div>
    `;
  }

  function renderBaselineHistory(baseline) {
    const hasBaseline = baseline && Object.keys(baseline).length > 0;
    if (!hasBaseline) {
      return '<p class="history-empty">No baseline record saved for this day yet.</p>';
    }

    return `
      <div class="history-record-grid">
        ${baselineDisplayFields.map((field) => `
          <div class="history-record">
            <span>${escapeHtml(baselineLabels[field])}</span>
            <strong>${escapeHtml(formatRecordValue(baseline[field], field))}</strong>
          </div>
        `).join('')}
      </div>
    `;
  }

  function renderHistoryNotes(baseline) {
    if (!baseline || Object.keys(baseline).length === 0) {
      return '';
    }

    const mistake = baseline.biggest_mistake || '';
    const fix = baseline.one_fix_tomorrow || '';

    if (!mistake && !fix) {
      return '';
    }

    return `
      <div class="history-notes">
        <div>
          <span>Biggest mistake</span>
          <p>${escapeHtml(mistake || '-')}</p>
        </div>
        <div>
          <span>One fix tomorrow</span>
          <p>${escapeHtml(fix || '-')}</p>
        </div>
      </div>
    `;
  }

  function renderHistoryComparison(selectedBaseline) {
    const currentBaseline = state.today.baseline || {};

    if (selectedHistoryDay === state.current_day) {
      return '<p class="history-empty">This is the active day. Select an older day to compare records.</p>';
    }

    return `
      <div class="history-compare-grid">
        ${comparisonFields.map((field) => `
          <div class="history-compare-row">
            <span>${escapeHtml(baselineLabels[field])}</span>
            <strong>Day ${escapeHtml(selectedHistoryDay)}: ${escapeHtml(formatRecordValue(selectedBaseline ? selectedBaseline[field] : null, field))}</strong>
            <strong>Day ${escapeHtml(state.current_day)}: ${escapeHtml(formatRecordValue(currentBaseline[field], field))}</strong>
          </div>
        `).join('')}
      </div>
    `;
  }

  function renderLateStatus(day) {
    if (Number(day.late_entry || 0) !== 1) {
      return '';
    }

    const excused = Number(day.late_penalty_excused || 0) === 1;
    const penaltyCopy = excused ? 'Parent excused the late penalty.' : `-${Number(day.penalty_points || 10)} Discipline Signal`;

    return `
      <section class="late-status">
        <div>
          <p class="eyebrow">Late Recovery Mode</p>
          <h4>Data repaired, but on-time streak is not restored.</h4>
        </div>
        <div class="late-status-grid">
          <span>${escapeHtml(penaltyCopy)}</span>
          <span>Late edits: ${escapeHtml(day.late_edit_count || 0)}</span>
          <span>Reason: ${escapeHtml(day.late_reason || '-')}</span>
          <span>Note: ${escapeHtml(day.late_note || '-')}</span>
        </div>
      </section>
    `;
  }

  function renderLateRecoveryInput(field, baseline) {
    const value = baseline && baseline[field.name] !== null && baseline[field.name] !== undefined ? baseline[field.name] : '';

    return `
      <label>
        <span>${escapeHtml(baselineLabels[field.name])}</span>
        <input name="${escapeHtml(field.name)}" type="${escapeHtml(field.type)}" ${field.attrs} value="${escapeHtml(value)}">
      </label>
    `;
  }

  function renderLateRecoveryForm(data) {
    const day = data.day;
    if (!day.late_recovery_available) {
      return '';
    }

    const baseline = data.baseline || {};

    return `
      <form class="late-recovery-form" data-late-recovery-form>
        <div class="late-recovery-head">
          <div>
            <p class="eyebrow">Late Recovery Mode</p>
            <h4>Repair Day ${escapeHtml(day.day)} Data</h4>
          </div>
          <span class="metric-pill">-10 Discipline Signal</span>
        </div>
        <p class="form-note">Data repaired, but on-time streak is not restored.</p>

        <div class="late-task-grid">
          ${(data.tasks || []).map((task) => `
            <label class="late-task-toggle">
              <input type="checkbox" data-late-task-key="${escapeHtml(task.task_key)}" ${Number(task.completed) === 1 ? 'checked' : ''}>
              <span>${escapeHtml(task.label)}</span>
            </label>
          `).join('')}
        </div>

        <div class="late-baseline-grid">
          ${lateBaselineFields.map((field) => renderLateRecoveryInput(field, baseline)).join('')}
          <label class="toggle-line late-vod-toggle">
            <input name="vod_reviewed" type="checkbox" ${Number(baseline.vod_reviewed || 0) === 1 ? 'checked' : ''}>
            <span class="toggle-copy">
              <span>VOD reviewed</span>
              <small class="field-help">Late recovery can repair the data, but it still records the missed deadline.</small>
            </span>
          </label>
        </div>

        <div class="text-grid">
          <label>
            <span>Biggest mistake</span>
            <textarea name="biggest_mistake" rows="2" maxlength="500">${escapeHtml(baseline.biggest_mistake || '')}</textarea>
          </label>
          <label>
            <span>One fix tomorrow</span>
            <textarea name="one_fix_tomorrow" rows="2" maxlength="500">${escapeHtml(baseline.one_fix_tomorrow || '')}</textarea>
          </label>
          <label>
            <span>Late reason</span>
            <textarea name="late_reason" rows="2" maxlength="500" required>${escapeHtml(day.late_reason || '')}</textarea>
          </label>
          <label>
            <span>Optional late note</span>
            <textarea name="late_note" rows="2" maxlength="500">${escapeHtml(day.late_note || '')}</textarea>
          </label>
        </div>

        <label class="toggle-line late-acknowledgement">
          <input name="late_acknowledged" type="checkbox" required>
          <span class="toggle-copy">
            <span>I understand this is a late entry and counts as a missed deadline signal.</span>
          </span>
        </label>

        <button class="primary-action" type="submit">Save Late Entry (-10 Discipline Signal)</button>
        <p class="late-recovery-message" data-late-recovery-message role="status" aria-live="polite"></p>
      </form>
    `;
  }

  function collectLateRecoveryPayload(form, day) {
    const tasks = {};
    form.querySelectorAll('[data-late-task-key]').forEach((input) => {
      tasks[input.dataset.lateTaskKey] = input.checked;
    });

    const baseline = {};
    lateBaselineFields.forEach((field) => {
      const input = form.elements[field.name];
      baseline[field.name] = input && input.value !== '' ? input.value : null;
    });
    baseline.vod_reviewed = Boolean(form.elements.vod_reviewed.checked);
    baseline.biggest_mistake = form.elements.biggest_mistake.value || null;
    baseline.one_fix_tomorrow = form.elements.one_fix_tomorrow.value || null;

    return {
      day,
      tasks,
      baseline,
      late_reason: form.elements.late_reason.value,
      late_note: form.elements.late_note.value || null,
      late_acknowledged: Boolean(form.elements.late_acknowledged.checked)
    };
  }

  function updateDaySummaryFromDetail(data) {
    if (!state || !data || !data.day) {
      return;
    }

    const day = data.day;
    const key = String(day.day);
    const existing = state.days[key] || state.days[day.day] || {};
    state.days[key] = {
      ...existing,
      day: Number(day.day),
      date: day.date,
      phase: day.phase,
      approved: Number(day.approved || 0),
      late_entry: Number(day.late_entry || 0),
      penalty_points: Number(day.penalty_points || 0),
      late_penalty_excused: Number(day.late_penalty_excused || 0),
      late_edit_count: Number(day.late_edit_count || 0),
      completed_tasks: Number(day.completed_tasks || 0),
      total_tasks: Number(day.total_tasks || 0),
      has_baseline: Number(day.has_baseline || 0)
    };

    if (data.momentum_xp !== undefined) {
      state.metrics.momentum_xp = data.momentum_xp;
      els.momentumXp.textContent = String(data.momentum_xp || 0);
    }
  }

  function attachLateRecoveryHandler(data) {
    const form = els.historyDetail.querySelector('[data-late-recovery-form]');
    if (!form) {
      return;
    }

    const message = form.querySelector('[data-late-recovery-message]');
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      if (!form.elements.late_reason.value.trim()) {
        message.textContent = 'Late reason is required.';
        message.className = 'late-recovery-message is-failed';
        return;
      }

      if (!form.elements.late_acknowledged.checked) {
        message.textContent = 'Confirm the late-entry acknowledgement before saving.';
        message.className = 'late-recovery-message is-failed';
        return;
      }

      message.textContent = 'Saving late entry...';
      message.className = 'late-recovery-message is-saving';
      setSaveStatus('saving', 'Saving...');

      try {
        const saved = await withRetry(() => apiPost('save_late_day.php', collectLateRecoveryPayload(form, data.day.day)));
        updateDaySummaryFromDetail(saved);
        selectedHistoryDay = saved.selected_day;
        renderHistoryTimeline();
        renderHistoryDetail(saved);
        setSaveStatus('saved', 'Saved');
      } catch (error) {
        message.textContent = error.message || 'Late entry save failed.';
        message.className = 'late-recovery-message is-failed';
        setSaveStatus('failed', 'Save failed - retry');
      }
    });
  }

  function renderHistoryDetail(data) {
    const day = data.day;
    const baseline = data.baseline || {};
    const approved = Number(day.approved) === 1;

    els.historyDetail.innerHTML = `
      <article class="history-day-detail">
        <div class="history-detail-head">
          <div>
            <p class="eyebrow">Selected Day</p>
            <h3>Day ${escapeHtml(day.day)} / 70</h3>
          </div>
          <span class="approval-state ${approved ? 'is-approved' : 'is-pending'}">${approved ? 'Approved' : 'Pending'}</span>
        </div>

        <div class="history-summary-grid">
          <div><span>Date</span><strong>${escapeHtml(day.date || '-')}</strong></div>
          <div><span>Week</span><strong>${escapeHtml(data.week || Math.ceil(day.day / 7))}</strong></div>
          <div><span>Phase</span><strong>${escapeHtml(day.phase || '-')}</strong></div>
          <div><span>Tasks</span><strong>${escapeHtml(day.completed_tasks)}/${escapeHtml(day.total_tasks)}</strong></div>
        </div>

        ${renderLateStatus(day)}

        <div class="history-columns">
          <section>
            <h4>Mission Checklist</h4>
            ${renderTaskHistory(data.tasks)}
          </section>
          <section>
            <h4>Baseline Record</h4>
            ${renderBaselineHistory(baseline)}
          </section>
        </div>

        ${renderHistoryNotes(baseline)}

        <section class="history-comparison">
          <h4>Compare With Active Day</h4>
          ${renderHistoryComparison(baseline)}
        </section>

        ${renderLateRecoveryForm(data)}
      </article>
    `;

    attachLateRecoveryHandler(data);
  }

  els.baselineForm.addEventListener('input', scheduleBaselineSave);
  els.baselineForm.addEventListener('change', scheduleBaselineSave);
  els.baselineTabs.forEach((tab) => {
    tab.addEventListener('click', () => setBaselineTab(tab.dataset.baselineTab));
  });
  if (els.autoFillStatsButton) {
    els.autoFillStatsButton.addEventListener('click', autoFillStats);
  }

  loadState();
})();

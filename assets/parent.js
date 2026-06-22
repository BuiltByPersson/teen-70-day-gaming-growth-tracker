(() => {
  const apiBase = (document.body.dataset.apiBase || 'api/v1').replace(/\/$/, '');
  const loginForm = document.getElementById('parentLoginForm');
  const passwordForm = document.getElementById('parentPasswordForm');
  const dayControlForm = document.getElementById('dayControlForm');
  const setManualDayTwoButton = document.getElementById('setManualDayTwoButton');
  const switchAutoModeButton = document.getElementById('switchAutoModeButton');
  const logoutButton = document.getElementById('parentLogoutButton');
  const printSummaryButton = document.getElementById('printSummaryButton');
  const message = document.getElementById('parentMessage');

  function setMessage(text, kind = 'idle') {
    if (!message) {
      return;
    }

    message.textContent = text;
    message.className = `parent-message is-${kind}`;
  }

  async function apiPost(path, payload = {}) {
    const response = await fetch(`${apiBase}/${path}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(payload)
    });

    const body = await response.json();
    if (!response.ok || !body.ok) {
      throw new Error(body.error || 'Request failed');
    }

    return body.data;
  }

  function formatSummaryValue(key, value) {
    if (value === null || value === undefined || value === '') {
      return '-';
    }

    if (key === 'sleep_average') {
      return `${value}h`;
    }

    if (key === 'rr_trend') {
      const number = Number(value);
      return number > 0 ? `+${number}` : String(number);
    }

    return String(value);
  }

  function updateSummary(summary) {
    if (!summary) {
      return;
    }

    Object.keys(summary).forEach((key) => {
      const target = document.querySelector(`[data-summary="${key}"]`);
      if (target) {
        target.textContent = formatSummaryValue(key, summary[key]);
      }
    });
  }

  function updateDayApproval(day) {
    if (!day) {
      return;
    }

    const row = document.querySelector(`[data-day-row="${day.day}"]`);
    if (!row) {
      return;
    }

    const approved = Number(day.approved) === 1;
    row.classList.toggle('is-approved', approved);

    const state = row.querySelector('[data-day-field="approved"]');
    if (state) {
      state.textContent = approved ? 'Approved' : 'Pending';
      state.className = `approval-state ${approved ? 'is-approved' : 'is-pending'}`;
    }

    const approvedAt = row.querySelector('[data-day-field="approved_at"]');
    if (approvedAt) {
      approvedAt.textContent = approved && day.approved_at ? String(day.approved_at).slice(0, 10) : '';
    }
  }

  function rowForDay(day) {
    return document.querySelector(`[data-day-row="${day}"]`);
  }

  function noteForDay(day) {
    return document.querySelector(`[data-note-day="${day}"]`);
  }

  function lateExcuseForDay(day) {
    return document.querySelector(`[data-excuse-note-day="${day}"]`);
  }

  function rowApprovalChecksPass(row) {
    const checks = Array.from(row.querySelectorAll('.approval-checks input[type="checkbox"]'));
    return checks.length > 0 && checks.every((checkbox) => checkbox.checked);
  }

  function collectDaySettings() {
    const currentDay = Number(dayControlForm.elements.current_day.value);
    const mode = dayControlForm.elements.current_day_mode.value;
    const startDate = dayControlForm.elements.project_start_date.value;

    if (!Number.isInteger(currentDay) || currentDay < 1 || currentDay > 70) {
      throw new Error('Manual current day must be between 1 and 70.');
    }

    if (mode === 'auto' && !startDate) {
      throw new Error('Project start date is required before switching to auto.');
    }

    if (!startDate) {
      throw new Error('Project start date is required.');
    }

    return {
      current_day_mode: mode,
      current_day: currentDay,
      project_start_date: startDate,
      project_timezone: 'Europe/Stockholm',
      day_rollover_time: '00:00'
    };
  }

  async function saveDaySettings(successMessage) {
    if (!dayControlForm) {
      return;
    }

    let payload;
    try {
      payload = collectDaySettings();
    } catch (error) {
      setMessage(error.message || 'Invalid day settings', 'failed');
      return;
    }

    setMessage('Saving day settings...', 'saving');

    try {
      await apiPost('parent_update_settings.php', payload);
      setMessage(successMessage || 'Day settings saved.', 'saved');
      window.setTimeout(() => window.location.reload(), 700);
    } catch (error) {
      setMessage(error.message || 'Day settings save failed', 'failed');
    }
  }

  if (loginForm) {
    loginForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const password = loginForm.elements.password.value;

      setMessage('Checking password...', 'saving');

      try {
        await apiPost('parent_login.php', { password });
        setMessage('Login approved. Opening parent dashboard...', 'saved');
        window.location.reload();
      } catch (error) {
        setMessage(error.message || 'Login failed', 'failed');
      }
    });
  }

  if (logoutButton) {
    logoutButton.addEventListener('click', async () => {
      setMessage('Logging out...', 'saving');

      try {
        await apiPost('parent_logout.php');
        window.location.reload();
      } catch (error) {
        setMessage(error.message || 'Logout failed', 'failed');
      }
    });
  }

  if (passwordForm) {
    passwordForm.addEventListener('submit', async (event) => {
      event.preventDefault();

      const currentPassword = passwordForm.elements.current_password.value;
      const newPassword = passwordForm.elements.new_password.value;
      const confirmPassword = passwordForm.elements.confirm_password.value;

      if (newPassword !== confirmPassword) {
        setMessage('New passwords do not match', 'failed');
        return;
      }

      setMessage('Updating password...', 'saving');

      try {
        await apiPost('parent_change_password.php', {
          current_password: currentPassword,
          new_password: newPassword
        });
        passwordForm.reset();
        setMessage('Password updated. Use the new password next time.', 'saved');
      } catch (error) {
        setMessage(error.message || 'Password update failed', 'failed');
      }
    });
  }

  if (dayControlForm) {
    dayControlForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      await saveDaySettings('Day settings saved.');
    });
  }

  if (setManualDayTwoButton && dayControlForm) {
    setManualDayTwoButton.addEventListener('click', async () => {
      dayControlForm.elements.current_day_mode.value = 'manual';
      dayControlForm.elements.current_day.value = '2';
      await saveDaySettings('Manual Day 2 is now active.');
    });
  }

  if (switchAutoModeButton && dayControlForm) {
    switchAutoModeButton.addEventListener('click', async () => {
      dayControlForm.elements.current_day_mode.value = 'auto';
      await saveDaySettings('Auto mode is now active.');
    });
  }

  if (printSummaryButton) {
    printSummaryButton.addEventListener('click', () => {
      window.print();
    });
  }

  document.querySelectorAll('[data-approve-day]').forEach((button) => {
    button.addEventListener('click', async () => {
      const day = button.dataset.approveDay;
      const row = rowForDay(day);
      const note = noteForDay(day);

      if (!row || !rowApprovalChecksPass(row)) {
        setMessage('Check all four approval items before approving the day.', 'failed');
        return;
      }

      setMessage(`Approving day ${day}...`, 'saving');

      try {
        const data = await apiPost('parent_approve_day.php', {
          day: Number(day),
          parent_note: note ? note.value : ''
        });
        updateDayApproval(data.day);
        updateSummary(data.summary);
        setMessage(`Day ${day} approved.`, 'saved');
      } catch (error) {
        setMessage(error.message || 'Approval failed', 'failed');
      }
    });
  });

  document.querySelectorAll('[data-unapprove-day]').forEach((button) => {
    button.addEventListener('click', async () => {
      const day = button.dataset.unapproveDay;
      setMessage(`Removing approval for day ${day}...`, 'saving');

      try {
        const data = await apiPost('parent_unapprove_day.php', {
          day: Number(day)
        });
        updateDayApproval(data.day);
        updateSummary(data.summary);
        setMessage(`Day ${day} approval removed.`, 'saved');
      } catch (error) {
        setMessage(error.message || 'Unapprove failed', 'failed');
      }
    });
  });

  document.querySelectorAll('[data-save-note]').forEach((button) => {
    button.addEventListener('click', async () => {
      const day = button.dataset.saveNote;
      const note = noteForDay(day);

      setMessage(`Saving note for day ${day}...`, 'saving');

      try {
        await apiPost('parent_note.php', {
          day: Number(day),
          parent_note: note ? note.value : ''
        });
        setMessage(`Note saved for day ${day}.`, 'saved');
      } catch (error) {
        setMessage(error.message || 'Note save failed', 'failed');
      }
    });
  });

  document.querySelectorAll('[data-excuse-late]').forEach((button) => {
    button.addEventListener('click', async () => {
      const day = button.dataset.excuseLate;
      const excuseNote = lateExcuseForDay(day);
      const note = excuseNote ? excuseNote.value.trim() : '';

      if (!note) {
        setMessage('Add a parent reason before excusing a late penalty.', 'failed');
        return;
      }

      setMessage(`Excusing late penalty for day ${day}...`, 'saving');

      try {
        const data = await apiPost('parent_excuse_late.php', {
          day: Number(day),
          late_excuse_note: note
        });
        updateSummary(data.summary);
        setMessage(`Late penalty excused for day ${day}.`, 'saved');
        window.setTimeout(() => window.location.reload(), 700);
      } catch (error) {
        setMessage(error.message || 'Late excuse failed', 'failed');
      }
    });
  });
})();

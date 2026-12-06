(function () {
  'use strict';

  if (typeof ZAXMS_ADMIN === 'undefined') return;

  const escapeHtml = (value) => String(value == null ? '' : value).replace(/[&<>'"]/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
  }[char]));
  const formatDate = (value) => value ? new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(String(value).replace(' ', 'T') + (String(value).includes('Z') ? '' : 'Z'))) : '—';
  const initials = (name) => String(name || 'U').split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase();

  document.querySelectorAll('[data-zaxms-admin]').forEach((root) => {
    const form = root.querySelector('[data-settings-form]');
    const status = root.querySelector('[data-status]');
    const notice = root.querySelector('[data-notice]');
    const save = root.querySelector('[data-save]');
    const tokenNote = root.querySelector('[data-token-note]');
    const clearToken = root.querySelector('[data-clear-token]');

    const applyTheme = (theme, persist = false) => {
      const value = theme === 'dark' ? 'dark' : 'light';
      root.dataset.theme = value;
      document.documentElement.dataset.zaxmsTheme = value;
      root.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const target = value === 'dark' ? 'light' : 'dark';
        button.setAttribute('aria-label', `Switch to ${target} mode`);
        button.title = `${target.charAt(0).toUpperCase() + target.slice(1)} mode`;
        button.setAttribute('aria-pressed', String(value === 'dark'));
      });
      if (persist) {
        try { localStorage.setItem('zaxms-ui-theme', value); } catch {}
      }
    };

    let initialTheme = window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    try { initialTheme = localStorage.getItem('zaxms-ui-theme') || initialTheme; } catch {}
    applyTheme(initialTheme);
    root.querySelectorAll('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
      applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark', true);
    }));

    const request = async (path, options = {}) => {
      const response = await fetch(ZAXMS_ADMIN.apiBase.replace(/\/$/, '') + path, {
        method: options.method || 'GET',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': ZAXMS_ADMIN.nonce },
        body: options.body ? JSON.stringify(options.body) : undefined
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(data.message || 'Request failed.');
      return data;
    };

    const showNotice = (message, type) => {
      notice.textContent = message;
      notice.className = 'zaxms-admin-notice is-' + type;
      notice.hidden = false;
      clearTimeout(showNotice.timer);
      showNotice.timer = setTimeout(() => { notice.hidden = true; }, 7000);
    };

    const setPage = (page) => {
      const target = root.querySelector(`[data-admin-page="${page}"]`);
      if (!target) return;
      root.querySelectorAll('[data-admin-page]').forEach((section) => {
        const active = section === target;
        section.hidden = !active;
        section.classList.toggle('is-active', active);
      });
      root.querySelectorAll('[data-admin-nav]').forEach((button) => button.classList.toggle('is-active', button.dataset.adminNav === page));
      history.replaceState(null, '', '#' + page);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const renderRecent = (workspaces) => {
      const target = root.querySelector('[data-admin-recent]');
      if (!workspaces.length) {
        target.innerHTML = '<div class="zaxms-mini-empty">No devices have been created yet.</div>';
        return;
      }
      target.innerHTML = workspaces.slice(0, 5).map((workspace) => `
        <button class="zaxms-recent-row" data-admin-nav="workspaces">
          <span>${escapeHtml(String(workspace.platform || '').slice(0, 2).toUpperCase())}</span>
          <i><strong>${escapeHtml(workspace.workspace_name)}</strong><small>${escapeHtml(workspace.display_name || 'Unknown owner')}</small></i>
          <b>${workspace.profile_ready ? 'Ready' : 'New'}</b>
        </button>`).join('');
    };

    const renderUsers = (users) => {
      const target = root.querySelector('[data-admin-users]');
      target.innerHTML = users.length ? users.map((user) => `
        <tr><td><div class="zaxms-person"><span>${escapeHtml(initials(user.display_name))}</span><strong>${escapeHtml(user.display_name || 'Unnamed user')}</strong></div></td><td>${escapeHtml(user.user_email)}</td><td><b class="zaxms-count">${Number(user.workspace_count)}</b></td><td>${escapeHtml(formatDate(user.last_activity))}</td></tr>`).join('') : '<tr><td colspan="4" class="zaxms-table-empty">No device users yet.</td></tr>';
    };

    const renderWorkspaces = (workspaces) => {
      const target = root.querySelector('[data-admin-workspaces]');
      target.innerHTML = workspaces.length ? workspaces.map((workspace) => {
        const network = workspace.proxy_host ? `${workspace.proxy_scheme.toUpperCase()} · ${workspace.proxy_host}:${workspace.proxy_port}` : 'Standard connection';
        return `<tr><td><strong>${escapeHtml(workspace.workspace_name)}</strong><small>${escapeHtml(workspace.account_label || 'No label')}</small></td><td>${escapeHtml(workspace.display_name || 'Unknown')}</td><td><span class="zaxms-platform-tag">${escapeHtml(workspace.platform)}</span></td><td><code>${escapeHtml(network)}</code></td><td><span class="zaxms-state ${workspace.profile_ready ? 'is-ready' : ''}">${workspace.profile_ready ? 'Ready' : 'Not launched'}</span></td></tr>`;
      }).join('') : '<tr><td colspan="5" class="zaxms-table-empty">No devices yet.</td></tr>';
    };

    const renderSessions = (sessions) => {
      const target = root.querySelector('[data-admin-sessions]');
      if (!sessions.length) {
        target.innerHTML = '<div class="zaxms-feed-empty">No device sessions have been recorded.</div>';
        return;
      }
      target.innerHTML = sessions.map((session) => {
        const expired = session.expires_at && new Date(session.expires_at.replace(' ', 'T') + 'Z') < new Date();
        const state = expired && session.status === 'active' ? 'expired' : session.status;
        return `<article><span class="zaxms-feed-dot is-${escapeHtml(state)}"><i></i></span><div><strong>${escapeHtml(session.workspace_name || 'Deleted device')}</strong><small>${escapeHtml(session.display_name || 'Unknown user')} · ${escapeHtml(session.platform || 'Other')}</small></div><time>${escapeHtml(formatDate(session.created_at))}</time><b class="is-${escapeHtml(state)}">${escapeHtml(state)}</b></article>`;
      }).join('');
    };

    const applyData = (data) => {
      Object.entries(data.stats || {}).forEach(([key, value]) => {
        const target = root.querySelector(`[data-stat="${key}"]`);
        if (target) target.textContent = Number(value).toLocaleString();
      });

      const directory = data.directory || { users: [], workspaces: [], sessions: [] };
      renderRecent(directory.workspaces || []);
      renderUsers(directory.users || []);
      renderWorkspaces(directory.workspaces || []);
      renderSessions(directory.sessions || []);

      const settings = data.settings || {};
      ['backend_url', 'max_workspaces', 'session_ttl', 'request_timeout'].forEach((key) => {
        if (form.elements[key]) form.elements[key].value = settings[key] == null ? '' : settings[key];
      });
      form.elements.api_token.value = '';
      form.elements.allow_registration.checked = Boolean(settings.allow_registration);
      clearToken.hidden = !settings.api_token_set;
      tokenNote.textContent = settings.api_token_set ? 'A token is stored securely. Leave this blank to keep it.' : 'Enter the token supplied by your browser backend.';

      status.classList.toggle('is-online', Boolean(data.configured));
      status.querySelector('b').textContent = data.configured ? 'Backend configured' : 'Setup required';
      root.querySelector('[data-health-title]').textContent = data.configured ? 'Core systems are ready' : 'Browser setup required';
      root.querySelector('[data-health-backend]').textContent = data.configured ? 'Ready' : 'Not configured';
      root.querySelector('[data-security-ttl]').textContent = settings.session_ttl ? `${Math.round(settings.session_ttl / 60)} min` : '—';
      root.querySelectorAll('[data-user-panel-link]').forEach((link) => { if (data.userPageUrl) link.href = data.userPageUrl; });
    };

    const load = async () => {
      try {
        applyData(await request('/admin/overview'));
      } catch (error) {
        status.querySelector('b').textContent = 'Could not load status';
        showNotice(error.message, 'error');
      }
    };

    root.addEventListener('click', (event) => {
      const nav = event.target.closest('[data-admin-nav]');
      if (!nav) return;
      event.preventDefault();
      setPage(nav.dataset.adminNav);
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const payload = Object.fromEntries(new FormData(form).entries());
      payload.clear_api_token = form.elements.clear_api_token.checked;
      payload.allow_registration = form.elements.allow_registration.checked;
      save.disabled = true;
      save.textContent = 'Saving…';
      try {
        applyData(await request('/admin/settings', { method: 'PUT', body: payload }));
        form.elements.clear_api_token.checked = false;
        showNotice('ZaxMS configuration saved.', 'success');
      } catch (error) {
        showNotice(error.message, 'error');
      } finally {
        save.disabled = false;
        save.textContent = 'Save configuration';
      }
    });

    const initialPage = location.hash.replace('#', '');
    if (root.querySelector(`[data-admin-page="${initialPage}"]`)) setPage(initialPage);
    load();
  });
}());
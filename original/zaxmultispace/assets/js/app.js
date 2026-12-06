(function () {
  'use strict';

  if (typeof SWM_APP === 'undefined') return;

  const escapeHtml = (value) => String(value == null ? '' : value).replace(/[&<>'"]/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
  }[char]));

  const api = async (path, options = {}) => {
    const response = await fetch(SWM_APP.apiBase.replace(/\/$/, '') + path, {
      method: options.method || 'GET',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': SWM_APP.nonce },
      body: options.body ? JSON.stringify(options.body) : undefined
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || 'Request failed.');
    return data;
  };

  document.querySelectorAll('[data-swm-app]').forEach((root) => {
    const list = root.querySelector('[data-list]');
    const loading = root.querySelector('[data-loading]');
    const empty = root.querySelector('[data-empty]');
    const editor = root.querySelector('[data-editor]');
    const form = root.querySelector('[data-workspace-form]');
    const editorTitle = root.querySelector('[data-editor-title]');
    const secretNote = root.querySelector('[data-secret-note]');
    const proxyToggle = root.querySelector('[data-proxy-toggle]');
    const proxyFields = root.querySelector('[data-proxy-fields]');
    const notice = root.querySelector('[data-notice]');
    const saveButton = root.querySelector('[data-save]');
    const sessionList = root.querySelector('[data-session-list]');
    const sessionEmpty = root.querySelector('[data-session-empty]');
    const recentList = root.querySelector('[data-recent-workspaces]');
    let items = [];
    let sessions = [];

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

    const platformLabel = (key) => SWM_APP.platforms[key] || key;
    const titleCase = (value) => value ? value.charAt(0).toUpperCase() + value.slice(1) : '';
    const formatDate = (value) => value ? new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '—';
    const activeSessions = () => sessions.filter((session) => session.status === 'active');

    const syncProxyFields = (enabled) => {
      proxyToggle.checked = Boolean(enabled);
      proxyFields.hidden = !enabled;
      proxyFields.querySelectorAll('input, select').forEach((field) => { field.disabled = !enabled; });
      form.elements.proxy_host.required = Boolean(enabled);
      form.elements.proxy_port.required = Boolean(enabled);
    };

    const showNotice = (message, type = 'info') => {
      notice.textContent = message;
      notice.className = 'swm-notice swm-notice-' + type;
      notice.hidden = false;
      clearTimeout(showNotice.timer);
      showNotice.timer = setTimeout(() => { notice.hidden = true; }, 7000);
    };

    const setPage = (page) => {
      const target = root.querySelector(`[data-page="${page}"]`);
      if (!target) return;
      root.querySelectorAll('[data-page]').forEach((section) => {
        const active = section === target;
        section.hidden = !active;
        section.classList.toggle('is-active', active);
      });
      root.querySelectorAll('[data-nav]').forEach((button) => button.classList.toggle('is-active', button.dataset.nav === page));
      history.replaceState(null, '', '#' + page);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const renderStats = () => {
      const stats = {
        workspaces: items.length,
        sessions: activeSessions().length,
        proxies: items.filter((item) => item.proxy_host).length
      };
      Object.entries(stats).forEach(([key, value]) => {
        const target = root.querySelector(`[data-user-stat="${key}"]`);
        if (target) target.textContent = value.toLocaleString();
      });
    };

    const renderRecent = () => {
      if (!items.length) {
        recentList.innerHTML = '<div class="swm-mini-empty">No devices yet. Create your first ZaxMS device.</div>';
        return;
      }
      recentList.innerHTML = items.slice(0, 4).map((item) => `
        <button class="swm-recent-row" data-action="edit" data-id="${item.id}">
          <span class="swm-platform swm-platform-${escapeHtml(item.platform)}">${escapeHtml(platformLabel(item.platform).slice(0, 2).toUpperCase())}</span>
          <span><strong>${escapeHtml(item.workspace_name)}</strong><small>${escapeHtml(item.account_label || platformLabel(item.platform))}</small></span>
          <i class="${item.proxy_host ? 'is-ready' : ''}"></i>
        </button>`).join('');
    };

    const renderWorkspaces = () => {
      loading.hidden = true;
      empty.hidden = items.length !== 0;
      list.innerHTML = items.map((item) => {
        const proxy = item.proxy_host
          ? `${escapeHtml(item.proxy_scheme.toUpperCase())} · ${escapeHtml(item.proxy_host)}:${escapeHtml(item.proxy_port)}`
          : 'Standard connection · no separate proxy';
        const auth = item.proxy_username_set || item.proxy_password_set ? '<span class="swm-auth-badge">Login saved</span>' : '';
        const session = activeSessions().find((entry) => entry.workspace_id === item.id);
        const sessionActions = session ? `
          ${session.url ? `<a class="swm-session-link" href="${escapeHtml(session.url)}" target="_blank" rel="noopener noreferrer">Open</a>` : ''}
          <button type="button" class="swm-button swm-button-stop" data-action="stop" data-session-id="${session.id}">Stop</button>` : '';
        return `
          <article class="swm-card" data-workspace-id="${item.id}">
            <div class="swm-card-top">
              <span class="swm-platform swm-platform-${escapeHtml(item.platform)}">${escapeHtml(platformLabel(item.platform).slice(0, 2).toUpperCase())}</span>
              <div class="swm-card-menu"><button type="button" class="swm-text-button" data-action="edit" data-id="${item.id}">Edit</button><button type="button" class="swm-text-button swm-danger" data-action="delete" data-id="${item.id}">Delete</button></div>
            </div>
            <div class="swm-card-body">
              <p class="swm-card-kicker">${escapeHtml(platformLabel(item.platform))} · ${escapeHtml(titleCase(item.device_type))}</p>
              <h2>${escapeHtml(item.workspace_name)}</h2>
              <p class="swm-account">${escapeHtml(item.account_label || 'No public account label')}</p>
              <div class="swm-proxy-line"><span class="swm-proxy-dot"></span><span>${proxy}</span>${auth}</div>
            </div>
            <div class="swm-card-actions">
              <button type="button" class="swm-button swm-button-launch" data-action="launch" data-id="${item.id}" ${(item.device_type === 'android' ? SWM_APP.phoneAvailable : SWM_APP.configured) ? '' : 'disabled'}>${item.device_type === 'android' ? (session ? 'Resume phone' : 'Open Android phone') : (session ? 'Open another' : 'Open browser')}</button>
              ${item.device_type === 'android' ? `<button type="button" class="swm-button swm-button-stop" data-action="stop-phone" data-id="${item.id}">Stop phone</button>` : ''}
              ${sessionActions}
            </div>
          </article>`;
      }).join('');
    };

    const renderSessions = () => {
      const active = activeSessions();
      sessionEmpty.hidden = active.length !== 0;
      sessionList.innerHTML = active.map((session) => `
        <article class="swm-session-row">
          <span class="swm-session-pulse"><i></i></span>
          <div class="swm-session-main"><strong>${escapeHtml(session.workspace_name)}</strong><span>${escapeHtml(platformLabel(session.platform))} · ${escapeHtml(titleCase(session.device_type))}</span></div>
          <div class="swm-session-time"><span>Started</span><strong>${escapeHtml(formatDate(session.created_at))}</strong></div>
          <div class="swm-session-time"><span>Expires</span><strong>${escapeHtml(formatDate(session.expires_at))}</strong></div>
          ${session.url ? `<a class="swm-button swm-button-ghost" href="${escapeHtml(session.url)}" target="_blank" rel="noopener noreferrer">Open</a>` : ''}
          <button class="swm-button swm-button-stop" data-action="stop" data-session-id="${session.id}">Stop</button>
        </article>`).join('');
    };

    const renderAll = () => {
      renderStats();
      renderRecent();
      renderWorkspaces();
      renderSessions();
      document.dispatchEvent(new Event('zaxms:usage-refresh'));
    };

    const closeEditor = () => {
      editor.hidden = true;
      form.reset();
      form.elements.id.value = '';
      secretNote.hidden = true;
      syncProxyFields(false);
      syncPhoneFields();
    };

    const openEditor = (item = null) => {
      setPage('workspaces');
      form.reset();
      form.elements.id.value = item ? item.id : '';
      editorTitle.textContent = item ? 'Edit device' : 'Create device';
      secretNote.hidden = !(item && (item.proxy_username_set || item.proxy_password_set));
      if (item) {
        ['workspace_name', 'platform', 'account_label', 'device_type', 'proxy_scheme', 'proxy_host', 'proxy_port'].forEach((key) => {
          form.elements[key].value = item[key] == null ? '' : item[key];
        });
      }
      syncProxyFields(Boolean(item && item.proxy_host));
      syncPhoneFields();
      editor.hidden = false;
      editor.scrollIntoView({ behavior: 'smooth', block: 'start' });
      setTimeout(() => form.elements.workspace_name.focus(), 250);
    };

    const load = async () => {
      try {
        const [workspaceData, sessionData] = await Promise.all([api('/workspaces'), api('/sessions')]);
        items = workspaceData.items || [];
        sessions = sessionData.items || [];
        renderAll();
      } catch (error) {
        loading.hidden = true;
        showNotice(error.message || SWM_APP.i18n.loadError, 'error');
      }
    };

    root.addEventListener('click', async (event) => {
      const button = event.target.closest('[data-action], [data-nav]');
      if (!button) return;
      if (button.dataset.nav) {
        setPage(button.dataset.nav);
        return;
      }

      const action = button.dataset.action;
      const id = Number(button.dataset.id);
      const item = items.find((workspace) => workspace.id === id);

      if (action === 'new') openEditor();
      if (action === 'close-editor') closeEditor();
      if (action === 'edit' && item) openEditor(item);

      if (action === 'delete' && item && window.confirm(SWM_APP.i18n.deleteConfirm)) {
        button.disabled = true;
        try {
          const result = await api(`/workspaces/${id}`, { method: 'DELETE' });
          items = items.filter((workspace) => workspace.id !== id);
          sessions = sessions.filter((session) => session.workspace_id !== id);
          renderAll();
          showNotice(result.warning || 'Device deleted.', result.warning ? 'warning' : 'success');
        } catch (error) {
          button.disabled = false;
          showNotice(error.message, 'error');
        }
      }

      if (action === 'launch' && item) {
        const isPhone = item.device_type === 'android';
        const viewport = { width: document.documentElement.clientWidth, height: window.innerHeight };
        const sizeTip = viewport.height < 560 ? ' For the full phone display, use portrait orientation or a taller browser window.' : '';
        if (isPhone && !window.confirm(`Open this ZaxMS Android phone? Cloud-phone usage charges or plan minutes apply. Target duration: ${SWM_APP.phoneMinutes} minutes. Close the viewer and select Stop phone when finished; scheduled shutdown may be delayed.${sizeTip}`)) return;
        button.disabled = true;
        const browserWindow = window.open('about:blank', '_blank');
        if (browserWindow) {
          browserWindow.document.title = 'ZaxMS';
          browserWindow.document.body.textContent = SWM_APP.i18n.launching;
        }
        showNotice(SWM_APP.i18n.launching, 'info');
        try {
          const result = await api(`/workspaces/${id}/launch`, { method: 'POST', body: isPhone ? { confirm_charges: true, viewport } : undefined });
          if (isPhone) sessions = sessions.filter(entry => entry.workspace_id !== id);
          sessions.unshift({
            id: result.local_session_id, workspace_id: id, workspace_name: item.workspace_name,
            platform: item.platform, device_type: item.device_type, status: 'active',
            created_at: result.created_at || new Date().toISOString(), expires_at: result.expires_at, url: result.session_url
          });
          renderAll();
          if (browserWindow) browserWindow.location.replace(result.session_url);
          else showNotice(SWM_APP.i18n.popupBlocked, 'warning');
        } catch (error) {
          if (browserWindow) browserWindow.close();
          button.disabled = false;
          showNotice(error.message, 'error');
        }
      }

      if (action === 'stop-phone' && item) {
        button.disabled = true;
        try {
          await api(`/workspaces/${id}/phone-stop`, { method: 'POST', body: {} });
          sessions = sessions.filter(entry => entry.workspace_id !== id);
          renderAll();
          showNotice('Phone shutdown confirmed. Saved apps and data are retained.', 'success');
        } catch (error) { button.disabled = false; showNotice(error.message, 'error'); }
      }

      if (action === 'stop') {
        const sessionId = Number(button.dataset.sessionId);
        if (!sessionId) return;
        button.disabled = true;
        try {
          await api(`/sessions/${sessionId}/stop`, { method: 'POST' });
          sessions = sessions.filter((session) => session.id !== sessionId);
          renderAll();
          showNotice('Session stopped.', 'success');
        } catch (error) {
          button.disabled = false;
          showNotice(error.message, 'error');
        }
      }
    });

    proxyToggle.addEventListener('change', () => syncProxyFields(proxyToggle.checked));

    const syncPhoneFields = () => {
      const phone = form.elements.device_type.value === 'android';
      const note = root.querySelector('[data-phone-note]');
      if (note) note.hidden = !phone;
      const proxyNote = root.querySelector('[data-proxy-help]');
      if (proxyNote) proxyNote.textContent = phone ? 'Required for Android phones. This connection belongs to this device only.' : 'Optional for browsers. A saved proxy belongs to this device only.';
      proxyToggle.disabled = phone;
      if (phone) syncProxyFields(true);
    };
    form.elements.device_type.addEventListener('change', syncPhoneFields);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const payload = Object.fromEntries(new FormData(form).entries());
      payload.clear_proxy_credentials = form.elements.clear_proxy_credentials.checked;
      if (!proxyToggle.checked) {
        payload.proxy_host = '';
        payload.proxy_port = '';
        payload.proxy_username = '';
        payload.proxy_password = '';
        payload.clear_proxy_credentials = true;
      }
      const id = Number(payload.id);
      delete payload.id;
      saveButton.disabled = true;
      saveButton.textContent = 'Saving…';
      try {
        const saved = await api(id ? `/workspaces/${id}` : '/workspaces', { method: id ? 'PUT' : 'POST', body: payload });
        items = id ? items.map((item) => item.id === id ? saved : item) : [saved, ...items];
        closeEditor();
        renderAll();
        showNotice(id ? 'Device updated.' : 'Device saved. Open it when you are ready.', 'success');
      } catch (error) {
        showNotice(error.message || SWM_APP.i18n.saveError, 'error');
      } finally {
        saveButton.disabled = false;
        saveButton.textContent = 'Save device';
      }
    });

    const initialPage = location.hash.replace('#', '');
    if (root.querySelector(`[data-page="${initialPage}"]`)) setPage(initialPage);
    syncProxyFields(false);
    load();
  });
}());
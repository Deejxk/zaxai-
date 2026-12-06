/* ZaxMS user panel. Requires zx-core.js (window.ZX) and SWM_APP. */
(function () {
  'use strict';
  if (typeof SWM_APP === 'undefined' || !window.ZX) return;
  const root = document.querySelector('[data-zx-app]');
  if (!root) return;

  const { esc, icon, toast } = ZX;
  const api = ZX.api(SWM_APP.apiBase, SWM_APP.nonce);
  const $ = (s, el) => (el || root).querySelector(s);
  const $$ = (s, el) => Array.from((el || root).querySelectorAll(s));
  const colors = ZX.colors || {};
  const urlKey = 'zx-session-urls-' + SWM_APP.userId;

  let items = [];
  let sessions = [];
  let loaded = false;
  let filter = 'all';
  let query = '';
  let page = 'overview';

  /* ------------------------------------------------------------ helpers */
  const platformLabel = (k) => (SWM_APP.platforms && SWM_APP.platforms[k]) || k || 'Other';
  const platformShort = (k) => (ZX.short && ZX.short[k]) || platformLabel(k).slice(0, 2);
  const typeLabel = { desktop: 'Desktop browser', mobile: 'Mobile browser', tablet: 'Tablet browser', android: 'Android phone' };
  const typeIcon = { desktop: 'monitor', mobile: 'mobile', tablet: 'tablet', android: 'phone' };
  const isPhone = (it) => it && it.device_type === 'android';
  const canLaunch = (it) => isPhone(it) ? SWM_APP.phoneAvailable : SWM_APP.configured;
  const active = () => sessions.filter((s) => s.status === 'active');
  const sessionFor = (id) => active().find((s) => s.workspace_id === id);
  const badge = (it, size) => `<span class="zx-plat-badge" style="--c:${esc(colors[it.platform] || '#6366F1')}${size ? ';width:' + size + 'px;height:' + size + 'px' : ''}">${esc(platformShort(it.platform))}<span class="zx-plat-dev">${icon(typeIcon[it.device_type] || 'monitor')}</span></span>`;
  const fmtDate = (v) => v ? new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(v)) : '—';
  const pad = (n) => String(n).padStart(2, '0');
  const elapsed = (from) => {
    const s = Math.max(0, Math.floor((Date.now() - new Date(from).getTime()) / 1000));
    const h = Math.floor(s / 3600); const m = Math.floor((s % 3600) / 60);
    return h ? `${h}:${pad(m)}:${pad(s % 60)}` : `${m}:${pad(s % 60)}`;
  };
  const remaining = (to) => {
    if (!to) return '';
    const s = Math.floor((new Date(to).getTime() - Date.now()) / 1000);
    if (s <= 0) return 'ending…';
    const m = Math.floor(s / 60);
    return m >= 60 ? `${Math.floor(m / 60)}h ${m % 60}m left` : `${m}m ${pad(s % 60)}s left`;
  };
  const urls = () => { try { return JSON.parse(sessionStorage.getItem(urlKey) || '{}'); } catch (e) { return {}; } };
  const saveUrl = (id, url) => { try { const u = urls(); u[id] = url; sessionStorage.setItem(urlKey, JSON.stringify(u)); } catch (e) { /* ignore */ } };
  const busy = (btn, on, label) => {
    if (!btn) return;
    if (on) { btn.dataset.html = btn.innerHTML; btn.classList.add('is-busy'); btn.disabled = true; btn.innerHTML = `<i class="zx-spin"></i><span>${esc(label || 'Working…')}</span>`; }
    else { btn.classList.remove('is-busy'); btn.disabled = false; if (btn.dataset.html) btn.innerHTML = btn.dataset.html; }
  };

  /* ------------------------------------------------------------ navigation */
  const morePages = ['guide', 'security', 'profile'];
  const setPage = (name, opts = {}) => {
    const section = $(`[data-page="${name}"]`);
    if (!section) return;
    page = name;
    $$('.zx-page').forEach((s) => { const on = s === section; s.hidden = !on; s.classList.toggle('is-active', on); });
    $$('.zx-side-link[data-nav], .zx-tab[data-nav]').forEach((b) => {
      const on = b.dataset.nav === name;
      b.classList.toggle('is-active', on);
      if (on) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
    });
    const more = $('[data-more-tab]');
    if (more) more.classList.toggle('is-active', morePages.includes(name));
    const title = $('[data-top-title]');
    if (title) { title.textContent = section.dataset.title || ''; title.style.animation = 'none'; void title.offsetWidth; title.style.animation = ''; }
    document.title = `${section.dataset.title || 'Dashboard'} · ZaxMS`;
    if (!opts.silent) {
      history.replaceState(null, '', name === 'overview' ? location.pathname + location.search : '#' + name);
      window.scrollTo({ top: 0, behavior: ZX.reduceMotion ? 'auto' : 'smooth' });
    }
    ZX.reveal(section);
  };

  /* ------------------------------------------------------------ rendering */
  const renderStats = () => {
    ZX.countTo($('[data-user-stat="workspaces"]'), items.length);
    ZX.countTo($('[data-user-stat="sessions"]'), active().length);
    ZX.countTo($('[data-user-stat="proxies"]'), items.filter((i) => i.proxy_host).length);
    ZX.countTo($('[data-user-stat="phones"]'), items.filter(isPhone).length);
    const set = (k, v, live) => $$(`[data-count="${k}"]`).forEach((el) => { el.textContent = v; el.hidden = !v; el.classList.toggle('is-live', !!live); });
    set('devices', items.length);
    set('live', active().length, true);
    $$('[data-count="live-dot"]').forEach((el) => { el.hidden = !active().length; });
  };

  const renderRecent = () => {
    const el = $('[data-recent-workspaces]');
    if (el) {
      el.innerHTML = items.length ? items.slice(0, 4).map((it) => {
        const s = sessionFor(it.id);
        return `<div class="zx-list-item">${badge(it)}<div><strong>${esc(it.workspace_name)}</strong><small>${esc(typeLabel[it.device_type] || '')} · ${esc(platformLabel(it.platform))}</small></div>${s ? '<span class="zx-badge is-ok is-live">Live</span>' : `<button type="button" class="zx-btn zx-btn-soft zx-btn-sm" data-action="launch" data-id="${it.id}" ${canLaunch(it) ? '' : 'disabled'}>${icon('play')}<span>${isPhone(it) ? 'Start' : 'Launch'}</span></button>`}</div>`;
      }).join('') : `<div class="zx-list-empty">${icon('devices', 'zx-i-xl zx-i-loop')}<p>No devices yet. Create one to get started.</p><button type="button" class="zx-btn zx-btn-primary zx-btn-sm" data-action="new">${icon('plus')}<span>Create device</span></button></div>`;
    }
    const live = $('[data-live-mini]');
    if (live) {
      const list = active();
      live.innerHTML = list.length ? list.slice(0, 4).map((s) => `<div class="zx-list-item">${badge(s)}<div><strong>${esc(s.workspace_name)}</strong><small>Running for <b data-elapsed="${esc(s.created_at)}">${elapsed(s.created_at)}</b></small></div><button type="button" class="zx-btn zx-btn-ghost zx-btn-sm" data-action="stop" data-session-id="${s.id}" data-id="${s.workspace_id}">${icon('stop')}<span>Stop</span></button></div>`).join('')
        : `<div class="zx-list-empty">${icon('pulse', 'zx-i-xl zx-i-loop')}<p>Nothing is running. Launched devices show up here with a live timer.</p></div>`;
    }
  };

  const deviceCard = (it, n) => {
    const s = sessionFor(it.id);
    const phone = isPhone(it);
    const proxy = it.proxy_host ? `<span class="zx-badge is-info">${icon('network')}${esc(String(it.proxy_scheme || '').toUpperCase())} proxy</span>` : (phone ? '<span class="zx-badge is-warn">Proxy needed</span>' : '<span class="zx-badge">No proxy</span>');
    const secret = (it.proxy_username_set || it.proxy_password_set) ? `<span class="zx-badge is-ok">${icon('lock')}Encrypted login</span>` : '';
    const status = s
      ? `<div class="zx-device-status"><span><i class="zx-live-dot"></i> Running</span><b data-elapsed="${esc(s.created_at)}">${elapsed(s.created_at)}</b></div>`
      : `<div class="zx-device-status"><span>${phone ? 'Phone is off — no charges' : 'Ready to launch'}</span><span>${it.profile_ready ? 'Sign-ins saved' : 'New'}</span></div>`;
    let actions;
    const disabled = canLaunch(it) ? '' : 'disabled title="Not available yet — the administrator has not enabled this."';
    if (phone) {
      actions = s
        ? `<button type="button" class="zx-btn zx-btn-primary" data-action="open" data-id="${it.id}" data-session-id="${s.id}">${icon('external')}<span>Open phone</span></button><button type="button" class="zx-btn zx-btn-ghost" data-action="stop-phone" data-id="${it.id}">${icon('stop')}<span>Stop phone</span></button>`
        : `<button type="button" class="zx-btn zx-btn-primary" data-action="launch" data-id="${it.id}" ${disabled}>${icon('play')}<span>Start phone</span></button>`;
    } else {
      actions = s
        ? `<button type="button" class="zx-btn zx-btn-primary" data-action="open" data-id="${it.id}" data-session-id="${s.id}">${icon('external')}<span>Open</span></button><button type="button" class="zx-btn zx-btn-ghost" data-action="stop" data-session-id="${s.id}" data-id="${it.id}">${icon('stop')}<span>Stop</span></button>`
        : `<button type="button" class="zx-btn zx-btn-primary" data-action="launch" data-id="${it.id}" ${disabled}>${icon('play')}<span>Launch</span></button>`;
    }
    return `<article class="zx-device zx-anim-host${s ? ' is-running' : ''}" style="--n:${n}" data-device="${it.id}">
      <div class="zx-device-top">${badge(it)}<div class="zx-device-meta"><h3>${esc(it.workspace_name)}</h3><small>${esc(it.account_label || platformLabel(it.platform))}</small></div>
        <div class="zx-menu" data-menu><button type="button" class="zx-icon-btn zx-icon-btn-sm" data-menu-toggle aria-haspopup="true" aria-expanded="false" aria-label="Device options">${icon('more')}</button>
          <div class="zx-menu-panel" data-menu-panel hidden><button type="button" data-action="edit" data-id="${it.id}">${icon('edit')}Edit device</button><button type="button" class="is-danger" data-action="delete" data-id="${it.id}">${icon('trash')}Delete device</button></div></div></div>
      <div class="zx-device-tags"><span class="zx-badge is-brand">${icon(typeIcon[it.device_type] || 'monitor')}${esc(typeLabel[it.device_type] || it.device_type)}</span>${proxy}${secret}</div>
      ${status}
      <div class="zx-device-actions">${actions}</div>
    </article>`;
  };

  const renderDevices = () => {
    const list = $('[data-list]');
    if (!list) return;
    const q = query.trim().toLowerCase();
    const shown = items.filter((it) => {
      if (filter === 'browser' && isPhone(it)) return false;
      if (filter === 'android' && !isPhone(it)) return false;
      if (filter === 'running' && !sessionFor(it.id)) return false;
      if (!q) return true;
      return [it.workspace_name, it.account_label, platformLabel(it.platform), typeLabel[it.device_type], it.proxy_host].join(' ').toLowerCase().includes(q);
    });
    list.innerHTML = shown.map(deviceCard).join('');
    list.hidden = !shown.length;
    $('[data-empty]').hidden = !!items.length || !loaded;
    $('[data-no-match]').hidden = !(items.length && !shown.length);
  };

  const renderSessions = () => {
    const list = $('[data-session-list]');
    const live = active();
    if (list) {
      list.innerHTML = live.map((s, n) => {
        const phone = s.device_type === 'android';
        return `<article class="zx-session" style="--n:${n}">${badge(s)}<div><strong>${esc(s.workspace_name)}</strong><small>${esc(typeLabel[s.device_type] || '')} · started ${esc(fmtDate(s.created_at))}${s.expires_at ? ` · <span data-remaining="${esc(s.expires_at)}">${remaining(s.expires_at)}</span>` : ''}</small></div>
          <span class="zx-timer" data-elapsed="${esc(s.created_at)}">${elapsed(s.created_at)}</span>
          <div class="zx-session-actions"><button type="button" class="zx-btn zx-btn-soft zx-btn-sm" data-action="open" data-id="${s.workspace_id}" data-session-id="${s.id}">${icon('external')}<span>Open</span></button><button type="button" class="zx-btn zx-btn-ghost zx-btn-sm" data-action="${phone ? 'stop-phone' : 'stop'}" data-id="${s.workspace_id}" data-session-id="${s.id}">${icon('stop')}<span>${phone ? 'Stop phone' : 'Stop'}</span></button></div></article>`;
      }).join('');
      const empty = $('[data-session-empty]');
      if (empty) empty.hidden = !!live.length || !loaded;
    }
    const hist = $('[data-session-history]');
    if (hist) {
      const past = sessions.filter((s) => s.status !== 'active').slice(0, 12);
      hist.innerHTML = past.length ? past.map((s) => `<div class="zx-hrow">${badge(s)}<div><strong>${esc(s.workspace_name || 'Deleted device')}</strong><small>${esc(typeLabel[s.device_type] || '')}</small></div><small>${esc(fmtDate(s.created_at))}</small><span class="zx-badge">${esc(s.status === 'expired' ? 'Expired' : 'Stopped')}</span></div>`).join('')
        : '<div class="zx-list-empty">Past sessions will appear here.</div>';
    }
  };

  const renderProgress = () => {
    const done = {
      device: items.length > 0,
      proxy: items.some((i) => i.proxy_host),
      launch: items.some((i) => i.profile_ready) || sessions.length > 0,
      stop: sessions.some((s) => s.status !== 'active')
    };
    const onboard = $('[data-onboard]');
    if (onboard) {
      const steps = ['device', 'proxy', 'launch'];
      const n = steps.filter((k) => done[k]).length;
      steps.forEach((k) => { const li = $(`[data-onboard] [data-step="${k}"]`); if (li) li.classList.toggle('is-done', done[k]); });
      const pct = Math.round((n / steps.length) * 100);
      const ring = $('[data-onboard-ring]'); if (ring) ring.style.setProperty('--p', pct);
      const label = $('[data-onboard-pct]'); if (label) label.textContent = pct + '%';
      onboard.hidden = !loaded || n === steps.length;
    }
    const gsteps = ['device', 'proxy', 'launch', 'stop'];
    const gn = gsteps.filter((k) => done[k]).length;
    gsteps.forEach((k) => { const li = $(`[data-guide-step="${k}"]`); if (li) li.classList.toggle('is-done', done[k]); });
    const c = $('[data-guide-count]'); if (c) c.textContent = `${gn} / ${gsteps.length}`;
    const bar = $('[data-guide-bar]'); if (bar) bar.style.width = `${(gn / gsteps.length) * 100}%`;
    const gc = $('[data-count="guide"]'); if (gc) { const left = gsteps.length - gn; gc.textContent = left; gc.hidden = !left || !loaded; }
  };

  const renderAll = () => {
    renderStats(); renderRecent(); renderDevices(); renderSessions(); renderProgress();
    document.dispatchEvent(new Event('zaxms:usage-refresh'));
  };

  /* live timers */
  setInterval(() => {
    $$('[data-elapsed]').forEach((el) => { el.textContent = elapsed(el.dataset.elapsed); });
    $$('[data-remaining]').forEach((el) => { el.textContent = remaining(el.dataset.remaining); el.closest('.zx-session') && el.closest('.zx-session').querySelector('.zx-timer').classList.toggle('is-warn', (new Date(el.dataset.remaining) - Date.now()) < 120000); });
  }, 1000);

  /* ------------------------------------------------------------ data */
  const load = async (quiet) => {
    try {
      const [w, s] = await Promise.all([api('/workspaces'), api('/sessions')]);
      items = w.items || [];
      sessions = s.items || [];
      loaded = true;
      renderAll();
    } catch (err) {
      loaded = true;
      renderAll();
      if (!quiet) toast(err.message || SWM_APP.i18n.loadError, 'error');
    }
  };
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && loaded) load(true); });

  /* ------------------------------------------------------------ editor */
  const editor = $('[data-editor]');
  const form = $('[data-workspace-form]');
  const proxyToggle = $('[data-proxy-toggle]');
  const proxyFields = $('[data-proxy-fields]');
  const saveBtn = $('[data-save]');
  let editorEntry = null;

  /* ready-made proxy pool (server keeps the logins; we only send an opaque id) */
  const poolOn = !!SWM_APP.poolAvailable;
  const poolSource = $('[data-proxy-source]');
  const poolBox = $('[data-pool]');
  const poolList = $('[data-pool-list]');
  const poolSearch = $('[data-pool-search]');
  let source = poolOn ? 'pool' : 'own';
  let pool = null; let poolAt = 0; let poolPick = ''; let editingId = 0;
  const flag = (code) => esc(String(code || '').slice(0, 3) || '—');
  const renderPool = () => {
    if (!poolList) return;
    if (!pool) { poolList.innerHTML = '<div class="zx-skel"></div><div class="zx-skel"></div>'; return; }
    if (pool.error) { poolList.innerHTML = `<div class="zx-pool-empty">${icon('info')}<p>${esc(pool.error)}</p><button type="button" class="zx-btn zx-btn-soft zx-btn-sm" data-pool-retry>Try again</button></div>`; return; }
    const q = (poolSearch && poolSearch.value || '').trim().toLowerCase();
    const rows = (pool.items || []).filter((p) => !p.device_id || p.device_id === editingId).filter((p) => !q || [p.country, p.code, p.label, p.ip].join(' ').toLowerCase().includes(q));
    if (!rows.length) { poolList.innerHTML = `<div class="zx-pool-empty">${icon('network', 'zx-i-xl zx-i-loop')}<p>${q ? 'No proxy matches your search.' : 'No free ready-made proxies right now. Ask the administrator, or switch to “My own proxy”.'}</p></div>`; return; }
    poolList.innerHTML = rows.map((p, n) => `<label class="zx-pool-item" style="--n:${Math.min(n, 12)}"><input type="radio" name="pool_proxy" value="${esc(p.id)}"${p.id === poolPick ? ' checked' : ''} data-socks="${p.socks5 ? 1 : 0}" data-http="${p.http ? 1 : 0}">
      <span class="zx-pool-card"><span class="zx-pool-flag">${flag(p.code)}</span><span class="zx-pool-main"><strong>${esc(p.country || 'Proxy')}</strong><small>${esc(p.label)} · <span class="zx-mono">${esc(p.ip)}</span></small></span>
      <span class="zx-pool-meta">${p.device_id && p.device_id === editingId ? '<b class="zx-badge is-ok">This device</b>' : ''}${p.expires ? `<small>until ${esc(p.expires)}</small>` : ''}</span><i class="zx-type-tick">${icon('check')}</i></span></label>`).join('');
  };
  const syncScheme = () => {
    const r = poolList && poolList.querySelector('input[name="pool_proxy"]:checked');
    const sel = form.elements.pool_scheme; if (!sel || !r) return;
    sel.querySelector('option[value="socks5"]').disabled = r.dataset.socks !== '1';
    sel.querySelector('option[value="http"]').disabled = r.dataset.http !== '1';
    if (sel.selectedOptions[0] && sel.selectedOptions[0].disabled) sel.value = r.dataset.http === '1' ? 'http' : 'socks5';
  };
  const loadPool = async (force) => {
    if (!poolOn) return;
    if (!force && pool && !pool.error && Date.now() - poolAt < 60000) { renderPool(); return; }
    pool = null; renderPool();
    try {
      pool = await api('/proxy-pool'); poolAt = Date.now();
      const mine = (pool.items || []).find((p) => editingId && p.device_id === editingId);
      if (mine && !poolPick) { poolPick = mine.id; setSource('pool'); }
    } catch (err) { pool = { error: err.message || 'The proxy list could not be loaded.' }; }
    renderPool(); syncScheme();
  };
  const setSource = (s) => {
    source = poolOn ? s : 'own';
    if (poolSource) $$('[data-source]', poolSource).forEach((b) => { const on = b.dataset.source === source; b.classList.toggle('is-active', on); b.setAttribute('aria-selected', on); });
    syncProxy(proxyToggle.checked);
  };
  const syncProxy = (on) => {
    proxyToggle.checked = !!on;
    const own = !on ? false : source === 'own';
    if (poolSource) poolSource.hidden = !on;
    if (poolBox) { poolBox.hidden = !(on && source === 'pool'); $$('input, select', poolBox).forEach((f) => { f.disabled = poolBox.hidden; }); }
    proxyFields.hidden = !own;
    $$('input, select', proxyFields).forEach((f) => { f.disabled = !own; });
    form.elements.proxy_host.required = own;
    form.elements.proxy_port.required = own;
    if (on && source === 'pool') loadPool();
  };
  if (poolSource) poolSource.addEventListener('click', (e) => { const b = e.target.closest('[data-source]'); if (b) setSource(b.dataset.source); });
  if (poolSearch) poolSearch.addEventListener('input', renderPool);
  if (poolList) {
    poolList.addEventListener('change', (e) => { if (e.target.name === 'pool_proxy') { poolPick = e.target.value; syncScheme(); } });
    poolList.addEventListener('click', (e) => { if (e.target.closest('[data-pool-retry]')) loadPool(true); });
  }
  const syncPhone = () => {
    const phone = form.elements.device_type.value === 'android';
    $('[data-phone-note]').hidden = !phone;
    const help = $('[data-proxy-help]');
    if (help) help.textContent = phone ? 'Required for Android phones. The proxy belongs to this device only.' : 'Optional for browsers. The proxy belongs to this device only.';
    proxyToggle.disabled = phone;
    if (phone) syncProxy(true);
  };
  const openEditor = (it) => {
    form.reset();
    $$('.zx-field.is-invalid', form).forEach((f) => f.classList.remove('is-invalid'));
    form.elements.id.value = it ? it.id : '';
    $('[data-editor-title]').textContent = it ? 'Edit device' : 'Create device';
    $('[data-editor-kicker]').textContent = it ? 'Device settings' : 'New device';
    $('[data-secret-note]').hidden = !(it && (it.proxy_username_set || it.proxy_password_set));
    editingId = it ? it.id : 0; poolPick = '';
    if (poolSearch) poolSearch.value = '';
    if (form.elements.pool_scheme && it && it.proxy_scheme === 'socks5') form.elements.pool_scheme.value = 'socks5';
    source = poolOn && !(it && it.proxy_host) ? 'pool' : 'own';
    if (poolSource) $$('[data-source]', poolSource).forEach((b) => b.classList.toggle('is-active', b.dataset.source === source));
    if (it) {
      ['workspace_name', 'account_label', 'proxy_scheme', 'proxy_host', 'proxy_port'].forEach((k) => { form.elements[k].value = it[k] == null || it[k] === 0 ? '' : it[k]; });
      const p = form.querySelector(`input[name="platform"][value="${it.platform}"]`); if (p) p.checked = true;
      const t = form.querySelector(`input[name="device_type"][value="${it.device_type}"]`); if (t) { t.disabled = false; t.checked = true; }
    }
    // A device's type cannot change after creation (browser ↔ phone).
    $$('input[name="device_type"]', form).forEach((r) => {
      const locked = r.closest('.zx-type-opt').classList.contains('is-locked');
      r.disabled = it ? r.value !== it.device_type : locked;
    });
    syncProxy(!!(it && it.proxy_host));
    syncPhone();
    // Editing a device that already uses a ready-made proxy: detect it and reopen on that tab.
    if (poolOn && it && it.proxy_host && source === 'own') loadPool(true);
    editor.hidden = false;
    editor.classList.remove('is-closing');
    ZX.lock();
    editorEntry = { close: closeEditor };
    ZX.stack.push(editorEntry);
    setTimeout(() => form.elements.workspace_name.focus(), 120);
  };
  function closeEditor() {
    if (editor.hidden) return;
    editor.classList.add('is-closing');
    const i = ZX.stack.indexOf(editorEntry); if (i > -1) ZX.stack.splice(i, 1);
    setTimeout(() => { editor.hidden = true; editor.classList.remove('is-closing'); ZX.unlock(); }, ZX.reduceMotion ? 0 : 260);
  }
  proxyToggle.addEventListener('change', () => syncProxy(proxyToggle.checked));
  form.addEventListener('change', (e) => { if (e.target.name === 'device_type') syncPhone(); });
  form.addEventListener('input', (e) => { const f = e.target.closest('.zx-field'); if (f) f.classList.remove('is-invalid'); });

  const save = async () => {
    const invalid = $$('input:not([disabled]), select:not([disabled])', form).filter((f) => !f.checkValidity());
    if (invalid.length) {
      invalid.forEach((f) => { const fl = f.closest('.zx-field'); if (fl) fl.classList.add('is-invalid'); });
      invalid[0].focus();
      toast(invalid[0].name === 'workspace_name' ? 'Give your device a name.' : 'Please check the highlighted fields.', 'warning');
      return;
    }
    const usePool = proxyToggle.checked && poolOn && source === 'pool';
    if (usePool && !poolPick) {
      toast('Pick a ready-made proxy from the list, or switch to “My own proxy”.', 'warning');
      if (poolList) poolList.scrollIntoView({ behavior: ZX.reduceMotion ? 'auto' : 'smooth', block: 'center' });
      return;
    }
    const payload = Object.fromEntries(new FormData(form).entries());
    delete payload.pool_proxy; delete payload.pool_scheme;
    if (usePool) { payload.pool_proxy = poolPick; payload.proxy_scheme = form.elements.pool_scheme.value; }
    payload.clear_proxy_credentials = !!(form.elements.clear_proxy_credentials && form.elements.clear_proxy_credentials.checked && !form.elements.clear_proxy_credentials.disabled);
    if (!proxyToggle.checked) {
      Object.assign(payload, { proxy_host: '', proxy_port: '', proxy_username: '', proxy_password: '', clear_proxy_credentials: true });
    }
    const id = Number(payload.id); delete payload.id;
    if (id) { const cur = items.find((i) => i.id === id); if (cur) payload.device_type = cur.device_type; }
    busy(saveBtn, true, 'Saving…');
    try {
      const saved = await api(id ? `/workspaces/${id}` : '/workspaces', { method: id ? 'PUT' : 'POST', body: payload });
      items = id ? items.map((i) => (i.id === id ? saved : i)) : [saved, ...items];
      if (usePool) poolAt = 0;
      closeEditor();
      if (page !== 'workspaces' && !id) setPage('workspaces');
      renderAll();
      toast(id ? 'Device updated.' : 'Device created! Select Launch when you are ready to use it.', 'success');
    } catch (err) {
      toast(err.message || SWM_APP.i18n.saveError, 'error');
      if (usePool && err.status === 409) loadPool(true);
    } finally { busy(saveBtn, false); }
  };
  saveBtn.addEventListener('click', save);
  form.addEventListener('submit', (e) => { e.preventDefault(); save(); });

  /* ------------------------------------------------------------ launch / stop */
  const launch = async (it, btn) => {
    const phone = isPhone(it);
    if (phone) {
      const vh = window.innerHeight;
      const ok = await ZX.confirm({
        title: 'Start this Android phone?', tone: 'warn', icon: 'phone', confirmText: 'Start phone',
        message: 'Cloud phone usage is charged while the phone is running.',
        list: [`It stops automatically after about ${SWM_APP.phoneMinutes} minutes.`, 'Select Stop phone as soon as you are finished.', 'Your apps and sign-ins stay saved for next time.'].concat(vh < 560 ? ['Tip: turn your phone upright or use a taller window for the full screen.'] : [])
      });
      if (!ok) return;
    }
    const tab = window.open('about:blank', '_blank');
    if (tab) { try { tab.document.title = 'ZaxMS'; tab.document.body.style.cssText = 'margin:0;display:grid;place-items:center;height:100vh;background:#0A0E1C;color:#C7CBE6;font:15px system-ui,sans-serif'; tab.document.body.textContent = SWM_APP.i18n.launching; } catch (e) { /* cross-origin */ } }
    busy(btn, true, phone ? 'Starting…' : 'Launching…');
    try {
      const viewport = { width: document.documentElement.clientWidth, height: window.innerHeight };
      const res = await api(`/workspaces/${it.id}/launch`, { method: 'POST', body: phone ? { confirm_charges: true, viewport } : {} });
      if (phone) sessions = sessions.filter((s) => !(s.workspace_id === it.id && s.status === 'active'));
      sessions.unshift({ id: res.local_session_id, workspace_id: it.id, workspace_name: it.workspace_name, platform: it.platform, device_type: it.device_type, status: 'active', created_at: res.created_at || new Date().toISOString(), expires_at: res.expires_at || '' });
      if (res.session_url) saveUrl(res.local_session_id, res.session_url);
      it.profile_ready = true;
      renderAll();
      if (tab && res.session_url) { tab.location.replace(res.session_url); toast(phone ? 'Your phone is starting in a new tab.' : 'Your device opened in a new tab.', 'success'); }
      else toast(SWM_APP.i18n.popupBlocked, 'warning', 9000);
    } catch (err) {
      if (tab) tab.close();
      toast(err.message, 'error');
    } finally { busy(btn, false); }
  };

  const openSession = async (it, sessionId, btn) => {
    const url = urls()[sessionId];
    if (url) { window.open(url, '_blank', 'noopener'); return; }
    if (it && isPhone(it)) { launch(it, btn); return; }
    toast('This viewer link was opened in another browser tab or has expired. Stop the session and launch the device again.', 'info', 8000);
  };

  const stopSession = async (sessionId, btn) => {
    busy(btn, true, 'Stopping…');
    try {
      await api(`/sessions/${sessionId}/stop`, { method: 'POST' });
      sessions = sessions.map((s) => (s.id === sessionId ? Object.assign({}, s, { status: 'stopped' }) : s));
      renderAll();
      toast('Stopped. Your sign-ins stay saved for next time.', 'success');
    } catch (err) { toast(err.message, 'error'); busy(btn, false); }
  };

  const stopPhone = async (it, btn) => {
    busy(btn, true, 'Stopping…');
    try {
      await api(`/workspaces/${it.id}/phone-stop`, { method: 'POST', body: {} });
      sessions = sessions.map((s) => (s.workspace_id === it.id && s.status === 'active' ? Object.assign({}, s, { status: 'stopped' }) : s));
      renderAll();
      toast('Phone stopped — charges have ended. Your apps and data are saved.', 'success');
    } catch (err) { toast(err.message, 'error'); busy(btn, false); }
  };

  const remove = async (it, btn) => {
    const ok = await ZX.confirm({
      title: `Delete “${it.workspace_name}”?`, tone: 'danger', confirmText: 'Delete forever',
      message: 'This permanently removes the device, its saved sign-ins, storage and apps. It cannot be undone.'
    });
    if (!ok) return;
    busy(btn, true, 'Deleting…');
    try {
      const res = await api(`/workspaces/${it.id}`, { method: 'DELETE' });
      items = items.filter((i) => i.id !== it.id);
      sessions = sessions.filter((s) => s.workspace_id !== it.id);
      renderAll();
      toast(res.warning || 'Device deleted.', res.warning ? 'warning' : 'success');
    } catch (err) { toast(err.message, 'error'); busy(btn, false); }
  };

  /* ------------------------------------------------------------ account */
  const profileForm = $('[data-profile-form]');
  if (profileForm) profileForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = profileForm.querySelector('[type="submit"]');
    busy(btn, true, 'Saving…');
    try {
      const res = await api('/account/profile', { method: 'PUT', body: Object.fromEntries(new FormData(profileForm).entries()) });
      $$('[data-user-name]', document).forEach((el) => { el.textContent = res.display_name; });
      toast(res.message || 'Profile updated.', 'success');
    } catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });
  const passForm = $('[data-password-form]');
  if (passForm) passForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = passForm.querySelector('[type="submit"]');
    busy(btn, true, 'Updating…');
    try {
      const res = await api('/account/password', { method: 'POST', body: Object.fromEntries(new FormData(passForm).entries()) });
      passForm.reset();
      toast(res.message || 'Password changed.', 'success');
      if (res.reload) setTimeout(() => location.reload(), 1600);
    } catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });

  /* ------------------------------------------------------------ events */
  root.addEventListener('click', async (e) => {
    const nav = e.target.closest('[data-nav]');
    if (nav && !e.target.closest('[data-action]')) { e.preventDefault(); setPage(nav.dataset.nav); return; }
    const btn = e.target.closest('[data-action]');
    if (!btn || btn.disabled) return;
    const action = btn.dataset.action;
    const id = Number(btn.dataset.id);
    const it = items.find((i) => i.id === id);
    const sid = Number(btn.dataset.sessionId);
    switch (action) {
      case 'new':
        if (SWM_APP.maxReached) { toast('You have reached your device limit.', 'warning'); return; }
        openEditor(null); break;
      case 'close-editor': closeEditor(); break;
      case 'edit': if (it) openEditor(it); break;
      case 'delete': if (it) remove(it, btn); break;
      case 'launch': if (it) launch(it, btn); break;
      case 'open': openSession(it, sid, btn); break;
      case 'stop': if (sid) stopSession(sid, btn); break;
      case 'stop-phone': if (it) stopPhone(it, btn); break;
      case 'logout-others': {
        busy(btn, true, 'Signing out…');
        try { const res = await api('/account/logout-others', { method: 'POST', body: {} }); toast(res.message, 'success'); } catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
        break;
      }
      default:
    }
  });
  // nav buttons living in sheets (outside root)
  document.addEventListener('click', (e) => {
    const nav = e.target.closest('.zx-sheet [data-nav]');
    if (nav && !root.contains(nav)) setPage(nav.dataset.nav);
  });

  const search = $('[data-device-search]');
  if (search) search.addEventListener('input', () => { query = search.value; renderDevices(); });
  $$('[data-device-filter]').forEach((b) => b.addEventListener('click', () => {
    filter = b.dataset.deviceFilter;
    $$('[data-device-filter]').forEach((x) => x.classList.toggle('is-active', x === b));
    renderDevices();
  }));

  // greeting by time of day
  const g = $('[data-greeting]');
  if (g) { const h = new Date().getHours(); g.textContent = h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening'; }

  window.addEventListener('hashchange', () => { const p = location.hash.slice(1); if (p && p !== page) setPage(p, { silent: true }); });
  const initial = location.hash.slice(1);
  setPage($(`[data-page="${initial}"]`) ? initial : 'overview', { silent: true });
  syncProxy(false);
  load();
})();

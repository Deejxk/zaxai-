/* ZaxMS admin control center. Requires zx-core.js (window.ZX) and ZAXMS_ADMIN. */
(function () {
  'use strict';
  if (typeof ZAXMS_ADMIN === 'undefined' || !window.ZX) return;
  const root = document.querySelector('[data-zaxms-admin]');
  if (!root) return;

  const { esc, icon, toast } = ZX;
  const api = ZX.api(ZAXMS_ADMIN.apiBase, ZAXMS_ADMIN.nonce);
  const $ = (s, el) => (el || root).querySelector(s);
  const $$ = (s, el) => Array.from((el || root).querySelectorAll(s));
  const colors = ZX.colors || {};

  let data = null;
  let phones = null;
  let sessionFilter = 'all';
  let page = 'overview';

  const typeLabel = { desktop: 'Desktop browser', mobile: 'Mobile browser', tablet: 'Tablet browser', android: 'Android phone' };
  const typeIcon = { desktop: 'monitor', mobile: 'mobile', tablet: 'tablet', android: 'phone' };
  const short = (p) => (ZX.short && ZX.short[p]) || String(p || 'Ot').charAt(0).toUpperCase() + String(p || 'ot').slice(1, 2);
  const fmt = (v) => { if (!v) return '—'; const d = new Date(String(v).replace(' ', 'T') + (/[zZ]|[+-]\d\d:?\d\d$/.test(v) ? '' : 'Z')); return isNaN(d) ? v : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(d); };
  const ago = (v) => {
    if (!v) return '—';
    const d = new Date(String(v).replace(' ', 'T') + (/[zZ]|[+-]\d\d:?\d\d$/.test(v) ? '' : 'Z'));
    const s = Math.round((Date.now() - d) / 1000);
    if (isNaN(s)) return v;
    if (s < 60) return 'just now';
    if (s < 3600) return `${Math.floor(s / 60)} min ago`;
    if (s < 86400) return `${Math.floor(s / 3600)} h ago`;
    return `${Math.floor(s / 86400)} d ago`;
  };
  const initials = (n) => String(n || '?').trim().split(/\s+/).slice(0, 2).map((x) => x.charAt(0).toUpperCase()).join('') || '?';
  const hue = (n) => { let h = 0; String(n || '').split('').forEach((c) => { h = (h * 31 + c.charCodeAt(0)) % 360; }); return `hsl(${h} 62% 52%)`; };
  const badge = (w) => `<span class="zx-plat-badge" style="--c:${esc(colors[w.platform] || '#6366F1')}">${esc(short(w.platform))}<span class="zx-plat-dev">${icon(typeIcon[w.device_type] || 'monitor')}</span></span>`;
  const busy = (btn, on, label) => {
    if (!btn) return;
    if (on) { btn.dataset.html = btn.innerHTML; btn.disabled = true; btn.classList.add('is-busy'); btn.innerHTML = `<i class="zx-spin"></i><span>${esc(label || 'Working…')}</span>`; }
    else { btn.disabled = false; btn.classList.remove('is-busy'); if (btn.dataset.html) btn.innerHTML = btn.dataset.html; }
  };
  const setBadge = (el, text, tone) => { if (!el) return; el.textContent = text; el.className = 'zx-badge' + (tone ? ' is-' + tone : ''); };

  /* ------------------------------------------------------------ navigation */
  const morePages = ['proxies', 'sessions', 'connection', 'security', 'setup'];
  const setPage = (name, opts = {}) => {
    const section = $(`[data-admin-page="${name}"]`);
    if (!section) return;
    page = name;
    $$('[data-admin-page]').forEach((s) => { const on = s === section; s.hidden = !on; s.classList.toggle('is-active', on); });
    $$('.zx-side-link[data-admin-nav], .zx-tab[data-admin-nav]').forEach((b) => b.classList.toggle('is-active', b.dataset.adminNav === name));
    const more = $('[data-more-tab]'); if (more) more.classList.toggle('is-active', morePages.includes(name));
    const t = $('[data-top-title]'); if (t) { t.textContent = section.dataset.title || ''; t.style.animation = 'none'; void t.offsetWidth; t.style.animation = ''; }
    document.title = `${section.dataset.title || 'Admin'} · ZaxMS Admin`;
    if (!opts.silent) {
      history.replaceState(null, '', location.pathname + location.search + (name === 'overview' ? '' : '#' + name));
      window.scrollTo({ top: 0, behavior: ZX.reduceMotion ? 'auto' : 'smooth' });
    }
    if (name === 'phones' && !phones) loadFleet();
    if (name === 'phones' && !glAccount) loadAccount();
    if (name === 'proxies' && !psList) loadProxies();
    ZX.reveal(section);
  };

  /* ------------------------------------------------------------ render */
  const render = () => {
    if (!data) return;
    const st = data.stats || {};
    const ph = data.phones || {};
    const dir = data.directory || { workspaces: [], users: [], sessions: [] };
    ZX.countTo($('[data-stat="members"]'), data.members || 0);
    ZX.countTo($('[data-stat="workspaces"]'), st.workspaces || 0);
    ZX.countTo($('[data-stat="active_sessions"]'), st.active_sessions || 0);
    ZX.countTo($('[data-stat="phones_running"]'), ph.running || 0);
    const live = $('[data-admin-count="live"]'); if (live) { live.textContent = st.active_sessions || 0; live.hidden = !st.active_sessions; live.classList.add('is-live'); }

    // status pill
    const status = $('[data-status]');
    const ready = data.configured || (ph.enabled && ph.token_set);
    if (status) { status.className = 'zx-status ' + (ready ? 'is-ok' : 'is-warn'); status.querySelector('b').textContent = ready ? 'Online' : 'Setup needed'; }

    // health
    setBadge($('[data-health-backend]'), data.configured ? 'Connected' : 'Not set', data.configured ? 'ok' : 'warn');
    setBadge($('[data-health-phones]'), ph.enabled && ph.token_set ? 'Enabled' : ph.token_set ? 'Connected · off' : 'Not connected', ph.enabled && ph.token_set ? 'ok' : 'warn');
    setBadge($('[data-health-members]'), ph.members_enabled ? 'All members' : 'Admins only', ph.members_enabled ? 'ok' : 'info');
    setBadge($('[data-health-registration]'), data.settings.allow_registration ? 'Open' : 'Closed', data.settings.allow_registration ? 'ok' : 'info');
    const issues = [!data.configured && !(ph.enabled && ph.token_set)].filter(Boolean).length;
    setBadge($('[data-health-title]'), issues ? 'Action needed' : 'All systems go', issues ? 'warn' : 'ok');

    // recent devices
    const recent = $('[data-admin-recent]');
    if (recent) recent.innerHTML = dir.workspaces.length ? dir.workspaces.slice(0, 5).map((w) => `<div class="zx-list-item">${badge(w)}<div><strong>${esc(w.workspace_name)}</strong><small>${esc(w.display_name || 'Unknown member')} · ${esc(typeLabel[w.device_type] || '')}</small></div><small>${esc(ago(w.created_at))}</small></div>`).join('') : `<div class="zx-list-empty">${icon('devices', 'zx-i-xl zx-i-loop')}<p>No member devices yet.</p></div>`;

    renderUsers(); renderWorkspaces(); renderSessions(); renderPhones(); renderProxies(); renderSettings(); renderSetup();
  };

  const filterRows = (key, rows, fields) => {
    const input = $(`[data-table-search="${key}"]`);
    const q = input ? input.value.trim().toLowerCase() : '';
    return q ? rows.filter((r) => fields(r).join(' ').toLowerCase().includes(q)) : rows;
  };
  const empty = (cols, text) => `<tr><td colspan="${cols}" class="zx-table-empty">${esc(text)}</td></tr>`;

  const renderUsers = () => {
    const rows = filterRows('users', data.directory.users || [], (u) => [u.display_name, u.user_email]);
    $('[data-admin-users]').innerHTML = rows.length ? rows.map((u) => `<tr>
      <td data-label="Member"><div class="zx-cell-user"><span class="zx-initials" style="--c:${hue(u.display_name)}">${esc(initials(u.display_name))}</span><div><strong>${esc(u.display_name || 'Deleted user')}</strong><small>ID ${u.user_id}</small></div></div></td>
      <td data-label="Email">${esc(u.user_email || '—')}</td>
      <td data-label="Devices"><span class="zx-badge is-brand">${u.workspace_count}</span></td>
      <td data-label="Last activity">${esc(ago(u.last_activity))}</td></tr>`).join('') : empty(4, 'No members match.');
  };

  const renderWorkspaces = () => {
    const rows = filterRows('workspaces', data.directory.workspaces || [], (w) => [w.workspace_name, w.display_name, w.platform, w.proxy_host, w.account_label, typeLabel[w.device_type]]);
    $('[data-admin-workspaces]').innerHTML = rows.length ? rows.map((w) => `<tr>
      <td data-label="Device"><div class="zx-cell-user">${badge(w)}<div><strong>${esc(w.workspace_name)}</strong><small>${esc(w.account_label || '—')}</small></div></div></td>
      <td data-label="Owner">${esc(w.display_name || '—')}</td>
      <td data-label="Type"><span class="zx-badge">${esc(typeLabel[w.device_type] || w.device_type)}</span></td>
      <td data-label="Proxy">${w.proxy_host ? `<code>${esc(String(w.proxy_scheme || '').toUpperCase())} ${esc(w.proxy_host)}:${esc(w.proxy_port)}</code>` : '<span class="zx-muted">None</span>'}</td>
      <td data-label="Status">${w.profile_ready ? '<span class="zx-badge is-ok">Profile ready</span>' : '<span class="zx-badge">New</span>'}</td></tr>`).join('') : empty(5, 'No devices match.');
  };

  const renderSessions = () => {
    const all = data.directory.sessions || [];
    const rows = all.filter((s) => sessionFilter === 'all' || (sessionFilter === 'active' ? s.status === 'active' : s.status !== 'active'));
    $('[data-admin-sessions]').innerHTML = rows.length ? rows.map((s, n) => `<div class="zx-feed-row" style="--n:${Math.min(n, 20)}">${badge(s)}<div><strong>${esc(s.workspace_name || 'Deleted device')}</strong><small>${esc(s.display_name || 'Unknown member')} · ${esc(typeLabel[s.device_type] || '')} · ${esc(fmt(s.created_at))}</small></div><span class="zx-badge ${s.status === 'active' ? 'is-ok is-live' : ''}">${esc(s.status === 'active' ? 'Active' : s.status.charAt(0).toUpperCase() + s.status.slice(1))}</span></div>`).join('') : `<div class="zx-list-empty">No ${sessionFilter === 'all' ? '' : sessionFilter + ' '}sessions yet.</div>`;
  };

  /* ------------------------------------------------------------ proxies (Proxy-Seller) */
  let psList = null;
  const psForm = $('[data-ps-form]');
  const money = (v) => (v == null || v === '' ? '—' : '$' + Number(v).toFixed(2));
  const renderProxies = () => {
    const ps = data.proxies || {};
    const on = ps.enabled && ps.key_set;
    const hero = $('[data-ps-hero]'); if (hero) hero.classList.toggle('is-on', !!on);
    $('[data-ps-headline]').textContent = on ? 'Ready-made proxies are live' : ps.key_set ? 'Connected — the proxy list is switched off' : 'Connect your Proxy-Seller account';
    $('[data-ps-status]').textContent = on
      ? `${ps.members_enabled ? 'Every member' : 'Administrators only'} can pick proxies · ${(ps.types || []).length} type(s)${ps.verified_at ? ' · verified ' + ago(ps.verified_at) : ''}`
      : ps.key_set ? 'Switch on “Let people pick ready-made proxies” and save.' : 'Paste your Proxy-Seller API key below, then select Save & verify.';
    $('[data-ps-balance]').textContent = money(ps.balance);
    if (!psForm.dataset.dirty) {
      const f = psForm.elements;
      f.key.value = '';
      f.key.placeholder = ps.key_set ? 'Saved and encrypted — paste a new key only to replace it' : 'Paste your API key here';
      f.enabled.checked = !!ps.enabled;
      f.members_enabled.checked = !!ps.members_enabled;
      f.clear_key.checked = false;
      $$('input[name="types"]', psForm).forEach((c) => { c.checked = (ps.types || []).includes(c.value); });
    }
    const clear = $('[data-ps-clear]'); if (clear) clear.hidden = !ps.key_set;
    const note = $('[data-ps-key-note]');
    if (note) note.textContent = ps.key_set ? 'A key is saved (encrypted). Leave this empty to keep it.' : 'Proxy-Seller → API → Generate key. It is checked by reading your balance — nothing is bought.';
  };
  psForm.addEventListener('input', () => { psForm.dataset.dirty = '1'; });
  psForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = $('[data-ps-save]');
    busy(btn, true, 'Verifying…');
    try {
      const f = psForm.elements;
      const res = await api('/admin/proxyseller', { method: 'PUT', body: { key: f.key.value.trim(), clear_key: f.clear_key.checked, enabled: f.enabled.checked, members_enabled: f.members_enabled.checked, types: $$('input[name="types"]:checked', psForm).map((c) => c.value) } });
      data.proxies = res;
      psForm.dataset.dirty = '';
      render();
      toast(res.enabled ? 'Saved and verified. Members can now pick ready-made proxies.' : res.key_set ? 'Saved. Switch on the proxy list when you are ready.' : 'Saved.', 'success');
      psList = null; loadProxies();
    } catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });
  $('[data-ps-test]').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    busy(btn, true, 'Testing…');
    try { const res = await api('/admin/proxyseller/test', { method: 'POST', body: {} }); if (data.proxies) data.proxies.balance = res.balance; renderProxies(); toast(res.message, 'success'); loadProxies(); }
    catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });
  const loadProxies = async () => {
    const body = $('[data-ps-list]');
    const ps = (data && data.proxies) || {};
    if (data && !ps.key_set) { body.innerHTML = empty(4, 'Connect Proxy-Seller to see your proxies.'); return; }
    body.innerHTML = `<tr><td colspan="4"><div class="zx-skel"></div><div class="zx-skel"></div></td></tr>`;
    try {
      psList = await api('/admin/proxyseller/proxies');
      const items = psList.items || [];
      const active = items.filter((p) => p.active);
      $('[data-ps-total]').textContent = active.length;
      $('[data-ps-used]').textContent = items.filter((p) => p.member).length;
      body.innerHTML = items.length ? items.map((p) => `<tr>
        <td data-label="Proxy"><strong class="zx-mono">${esc(p.ip)}</strong><small class="zx-cell-sub">${esc(p.label)} · ${esc(p.ports)}</small></td>
        <td data-label="Country">${esc(p.country || '—')}</td>
        <td data-label="Expires"><span class="zx-badge ${p.active ? 'is-ok' : 'is-warn'}">${esc(p.active ? p.expires || 'Active' : 'Expired')}</span></td>
        <td data-label="Assigned to">${p.member ? `${esc(p.member)} <small class="zx-cell-sub">Device #${p.device}</small>` : '<span class="zx-muted">Free</span>'}</td></tr>`).join('') : empty(4, 'No proxies in your Proxy-Seller account yet. Buy some at proxy-seller.com, then select Refresh.');
      const note = $('[data-ps-list-note]'); if (note) note.textContent = `${active.length} active of ${items.length} proxies. Free proxies can be picked by members; this list is read-only.`;
    } catch (err) { body.innerHTML = empty(4, err.message); psList = null; }
  };
  $('[data-ps-refresh]').addEventListener('click', () => { psList = null; loadProxies(); });

  /* ------------------------------------------------------------ cloud phones */
  const glForm = $('[data-geelark-form]');
  const renderPhones = () => {
    const ph = data.phones || {};
    const on = ph.enabled && ph.token_set;
    const hero = $('[data-geelark-hero]');
    if (hero) hero.classList.toggle('is-on', !!on);
    $('[data-geelark-headline]').textContent = on ? 'Android phones are live' : ph.token_set ? 'Connected — phones are switched off' : 'Connect your GeeLark account';
    $('[data-geelark-status]').textContent = on
      ? `${ph.members_enabled ? 'Every member' : 'Administrators only'} can start phones · ${ph.region.toUpperCase()} · ${ph.android}${ph.verified_at ? ' · verified ' + ago(ph.verified_at) : ''}`
      : ph.token_set ? 'Switch on “Enable Android phones” and save to let people start phones.' : 'Paste your GeeLark API token below, then select Save & verify. It takes about a minute.';
    $('[data-gl-running]').textContent = ph.running || 0;
    $('[data-gl-managed]').textContent = ph.managed || 0;
    $('[data-gl-slots]').textContent = `${ph.running || 0}/${ph.max_sessions || 1}`;
    if (!glForm.dataset.dirty) {
      glForm.elements.region.value = ph.region || 'sgp';
      glForm.elements.android.value = ph.android || 'Android 13';
      glForm.elements.max_sessions.value = ph.max_sessions || 1;
      glForm.elements.session_minutes.value = ph.session_minutes || 15;
      glForm.elements.enabled.checked = !!ph.enabled;
      glForm.elements.members_enabled.checked = !!ph.members_enabled;
      glForm.elements.token.value = '';
      glForm.elements.token.placeholder = ph.token_set ? 'Saved and encrypted — paste a new token only to replace it' : 'Paste your Bearer token here';
    }
    const note = $('[data-geelark-token-note]');
    if (note) note.textContent = ph.token_set ? 'A token is saved (encrypted). Leave this empty to keep it.' : 'GeeLark → API (GeeHub) → copy your token. It is verified without starting a phone.';
  };
  glForm.addEventListener('input', () => { glForm.dataset.dirty = '1'; });
  glForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = $('[data-geelark-save]');
    busy(btn, true, 'Verifying…');
    try {
      const f = glForm.elements;
      const res = await api('/admin/geelark', { method: 'PUT', body: { token: f.token.value.trim(), region: f.region.value, android: f.android.value, max_sessions: Number(f.max_sessions.value), session_minutes: Number(f.session_minutes.value), enabled: f.enabled.checked, members_enabled: f.members_enabled.checked } });
      data.phones = res;
      delete glForm.dataset.dirty;
      render();
      toast(res.enabled ? 'Saved and verified. Android phones are ready.' : 'Saved. Switch on “Enable Android phones” when you are ready.', 'success');
      loadFleet(); loadAccount(true);
    } catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });
  $('[data-geelark-test]').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    busy(btn, true, 'Testing…');
    try { const res = await api('/admin/geelark/test', { method: 'POST', body: {} }); toast(res.message + (res.profiles != null ? ` ${res.profiles} phone profile(s) found.` : ''), 'success'); }
    catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });
  $('[data-geelark-brand]').addEventListener('click', async (e) => {
    const ok = await ZX.confirm({ title: 'Apply ZaxMS branding?', icon: 'sparkle', confirmText: 'Apply branding', message: 'This asks GeeLark to show the ZaxMS name and logo in the phone viewer. It only works on accounts with OEM access and never purchases anything.' });
    if (!ok) return;
    const btn = e.currentTarget; const out = $('[data-geelark-brand-status]');
    busy(btn, true, 'Applying…');
    try { const res = await api('/admin/geelark/branding', { method: 'POST', body: {} }); out.textContent = res.message; toast(res.message, 'success'); }
    catch (err) { out.textContent = err.message; toast(err.message, 'error'); } finally { busy(btn, false); }
  });
  const loadFleet = async () => {
    const body = $('[data-geelark-fleet]');
    const ph = (data && data.phones) || {};
    if (!ph.token_set) { body.innerHTML = empty(4, 'Connect GeeLark to see your phones.'); return; }
    body.innerHTML = `<tr><td colspan="4" class="zx-table-empty"><i class="zx-spin" style="display:inline-block;width:18px;height:18px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%"></i> Loading phones…</td></tr>`;
    try {
      phones = await api('/admin/geelark/phones');
      const tone = { running: 'ok', starting: 'info', off: '', expired: 'err' };
      body.innerHTML = phones.phones.length ? phones.phones.map((p) => `<tr>
        <td data-label="Phone"><div class="zx-cell-user"><span class="zx-kpi-icon is-teal" style="width:36px;height:36px;border-radius:10px">${icon('phone')}</span><div><strong>${esc(p.name || p.id)}</strong><small>${esc(p.serial || p.remark || p.id)}</small></div></div></td>
        <td data-label="Status"><span class="zx-badge ${tone[p.status] ? 'is-' + tone[p.status] : ''} ${p.status === 'running' ? 'is-live' : ''}">${esc(p.status.charAt(0).toUpperCase() + p.status.slice(1))}</span></td>
        <td data-label="Managed by ZaxMS">${p.managed ? '<span class="zx-badge is-brand">Yes</span>' : '<span class="zx-muted">No</span>'}</td>
        <td data-label="Member">${esc(p.owner || '—')}</td></tr>`).join('') : empty(4, 'Your GeeLark account has no phones yet. Members create them from their dashboard.');
      const note = $('[data-geelark-fleet-note]'); if (note) note.textContent = `${phones.total} phone(s) in your GeeLark account. Refreshing never starts or changes a phone.`;
    } catch (err) { body.innerHTML = empty(4, err.message); }
  };
  $('[data-geelark-refresh]').addEventListener('click', loadFleet);

  /* GeeLark plan limits + balance (read-only) */
  let glAccount = null;
  const planCard = $('[data-gl-plan]');
  const pset = (k, v) => { const el = $(`[data-plan="${k}"]`, planCard); if (el) el.textContent = v; };
  const usd = (v) => '$' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const renderAccount = () => {
    const ph = (data && data.phones) || {};
    const a = glAccount || {};
    const note = $('[data-gl-plan-note]', planCard);
    const match = $('[data-gl-plan-match]', planCard);
    planCard.classList.remove('is-loading');
    match.hidden = true; note.hidden = true; note.className = 'zx-note';
    if (!a.connected) {
      ['name', 'balance', 'available', 'parallels'].forEach((k) => pset(k, '—'));
      ['expires', 'gift', 'profiles', 'site-limit'].forEach((k) => pset(k, ''));
      note.hidden = false; note.innerHTML = `${icon('info')}<span>Save your GeeLark token above to see your plan, balance and limits here.</span>`;
      return;
    }
    const p = a.plan; const w = a.wallet;
    pset('name', p ? p.name : '—');
    pset('expires', p && p.expires ? 'Renews ' + new Date(p.expires).toLocaleDateString(undefined, { dateStyle: 'medium' }) : '');
    pset('balance', w ? usd(w.balance) : '—');
    pset('gift', w && (w.gift || w.time_add) ? [w.gift ? usd(w.gift) + ' bonus' : '', w.time_add ? w.time_add + ' time add-on' : ''].filter(Boolean).join(' · ') : '');
    pset('available', p ? String(p.available_profiles) : '—');
    pset('profiles', p ? `of ${p.profiles} on your plan` : '');
    const bar = $('[data-plan="bar"]', planCard); if (bar) bar.style.width = p && p.profiles ? Math.max(3, Math.min(100, Math.round(((p.profiles - p.available_profiles) / p.profiles) * 100))) + '%' : '0%';
    pset('parallels', p ? String(p.parallels) : '—');
    pset('site-limit', `Your site allows ${ph.max_sessions || 1} at once`);
    const errs = [a.plan_error, a.wallet_error].filter(Boolean);
    if (errs.length) {
      note.hidden = false; note.classList.add('is-warn');
      note.innerHTML = `${icon('info')}<span>${esc(errs[0])}</span>`;
    } else if (p && p.parallels && p.parallels !== (ph.max_sessions || 1)) {
      const more = (ph.max_sessions || 1) > p.parallels;
      note.hidden = false; note.classList.add(more ? 'is-warn' : 'is-info');
      note.innerHTML = `${icon('info')}<span>${more
        ? `Your site lets ${ph.max_sessions} phones run at once, but your plan includes ${p.parallels}. Phones above ${p.parallels} are charged to your balance.`
        : `Your plan lets ${p.parallels} phones run at once, but your site only allows ${ph.max_sessions || 1}. Raise it so more users can use phones at the same time.`}</span>`;
      match.hidden = false;
      $('[data-gl-plan-apply-label]', planCard).textContent = `Set “Phones running at once” to ${Math.min(20, p.parallels)}`;
    } else if (w && w.balance <= 0) {
      note.hidden = false; note.classList.add('is-warn');
      note.innerHTML = `${icon('info')}<span>Your GeeLark balance is empty. Phones may not start until you add funds in GeeLark.</span>`;
    }
  };
  const loadAccount = async (fresh) => {
    planCard.classList.add('is-loading');
    try { glAccount = await api('/admin/geelark/account' + (fresh ? '?fresh=1' : '')); }
    catch (err) { glAccount = { connected: true, plan_error: err.message }; }
    renderAccount();
  };
  $('[data-gl-plan-refresh]').addEventListener('click', () => loadAccount(true));
  $('[data-gl-plan-apply]').addEventListener('click', () => {
    const p = glAccount && glAccount.plan; if (!p) return;
    glForm.elements.max_sessions.value = Math.min(20, Math.max(1, p.parallels));
    glForm.dataset.dirty = '1';
    glForm.elements.max_sessions.closest('.zx-field').classList.add('is-flash');
    glForm.scrollIntoView({ behavior: ZX.reduceMotion ? 'auto' : 'smooth', block: 'center' });
    toast('Updated — select Save & verify to apply it.', 'info');
  });

  /* ------------------------------------------------------------ settings */
  const setForm = $('[data-settings-form]');
  const siteForm = $('[data-site-form]');
  const renderSettings = () => {
    const s = data.settings;
    if (!setForm.dataset.dirty) {
      setForm.elements.backend_url.value = s.backend_url || '';
      setForm.elements.api_token.value = '';
      setForm.elements.api_token.placeholder = s.api_token_set ? 'Saved and encrypted' : '';
      setForm.elements.max_workspaces.value = s.max_workspaces;
      setForm.elements.session_ttl.value = s.session_ttl;
      setForm.elements.request_timeout.value = s.request_timeout;
      setForm.elements.allow_registration.checked = !!s.allow_registration;
      setForm.elements.clear_api_token.checked = false;
    }
    $('[data-clear-token]').hidden = !s.api_token_set;
    $('[data-token-note]').textContent = s.api_token_set ? 'A token is saved (encrypted). Leave empty to keep it.' : 'Enter the token supplied by your browser backend.';
    const ttl = $('[data-security-ttl]'); if (ttl) ttl.textContent = `${Math.round(s.session_ttl / 60)} min`;

    const site = data.site || {};
    if (!siteForm.dataset.dirty) {
      siteForm.elements.support_email.value = site.support_email || '';
      siteForm.elements.landing_home.checked = !!site.landing_home;
    }
    const picker = $('[data-logo-picker]');
    if (picker && !picker.children.length) {
      picker.innerHTML = Object.entries(ZAXMS_ADMIN.logos || {}).map(([id, name]) => `<label class="zx-logo-opt"><input type="radio" name="logo" value="${esc(id)}"><img src="${esc(ZAXMS_ADMIN.logoBase)}mark-${esc(id)}.svg" alt="" loading="lazy" width="44" height="44"><small>${esc(id)} · ${esc(name)}</small></label>`).join('');
    }
    if (!siteForm.dataset.dirty) { const r = picker && picker.querySelector(`input[value="${site.logo}"]`); if (r) r.checked = true; }
  };
  setForm.addEventListener('input', () => { setForm.dataset.dirty = '1'; });
  siteForm.addEventListener('input', () => { siteForm.dataset.dirty = '1'; });
  siteForm.addEventListener('change', () => { siteForm.dataset.dirty = '1'; });
  setForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = setForm.querySelector('[type="submit"]');
    busy(btn, true, 'Saving…');
    try {
      const f = setForm.elements;
      data = await api('/admin/settings', { method: 'POST', body: { backend_url: f.backend_url.value.trim(), api_token: f.api_token.value.trim(), clear_api_token: f.clear_api_token.checked, max_workspaces: Number(f.max_workspaces.value), session_ttl: Number(f.session_ttl.value), request_timeout: Number(f.request_timeout.value), allow_registration: f.allow_registration.checked } });
      delete setForm.dataset.dirty;
      render();
      toast('Settings saved.', 'success');
    } catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });
  siteForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = siteForm.querySelector('[type="submit"]');
    busy(btn, true, 'Saving…');
    try {
      const f = siteForm.elements;
      const logo = siteForm.querySelector('input[name="logo"]:checked');
      const prevLogo = data.site && data.site.logo;
      data.site = await api('/admin/site', { method: 'POST', body: { support_email: f.support_email.value.trim(), landing_home: f.landing_home.checked, logo: logo ? logo.value : '05' } });
      delete siteForm.dataset.dirty;
      render();
      toast(prevLogo !== data.site.logo ? 'Saved. Reloading to show your new logo…' : 'Website & brand saved.', 'success');
      if (prevLogo !== data.site.logo) setTimeout(() => location.reload(), 1400);
    } catch (err) { toast(err.message, 'error'); } finally { busy(btn, false); }
  });

  /* setup guide ticks */
  const renderSetup = () => {
    const ph = data.phones || {};
    const done = {
      phones: !!(ph.token_set && ph.enabled),
      proxies: !!(data.proxies && data.proxies.key_set && data.proxies.enabled),
      members: !!ph.members_enabled,
      backend: !!data.configured,
      brand: !!(data.site && data.site.support_email),
      invite: !!data.settings.allow_registration && (data.directory.users || []).length > 0
    };
    Object.entries(done).forEach(([k, v]) => { const li = $(`[data-setup-step="${k}"]`); if (li) li.classList.toggle('is-done', v); });
  };

  /* ------------------------------------------------------------ data + events */
  const load = async (quiet) => {
    try { data = await api('/admin/overview'); render(); if (page === 'phones' && !phones) loadFleet(); if (page === 'phones' && !glAccount) loadAccount(); if (page === 'proxies' && !psList) loadProxies(); }
    catch (err) { if (!quiet) toast(err.message || 'Could not load the admin overview.', 'error'); }
  };

  document.addEventListener('click', (e) => {
    const nav = e.target.closest('[data-admin-nav]');
    if (nav && (root.contains(nav))) { e.preventDefault(); setPage(nav.dataset.adminNav); }
  });
  $$('[data-table-search]').forEach((input) => input.addEventListener('input', () => { if (!data) return; input.dataset.tableSearch === 'users' ? renderUsers() : renderWorkspaces(); }));
  $$('[data-session-filter]').forEach((b) => b.addEventListener('click', () => {
    sessionFilter = b.dataset.sessionFilter;
    $$('[data-session-filter]').forEach((x) => x.classList.toggle('is-active', x === b));
    if (data) renderSessions();
  }));
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && data) load(true); });
  setInterval(() => { if (document.visibilityState === 'visible') load(true); }, 60000);

  window.addEventListener('hashchange', () => { const p = location.hash.slice(1); if (p && p !== page) setPage(p, { silent: true }); });
  const initial = location.hash.slice(1);
  setPage($(`[data-admin-page="${initial}"]`) ? initial : 'overview', { silent: true });
  load();
})();

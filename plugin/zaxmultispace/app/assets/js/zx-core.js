/* ZaxMultiSpace core UI: theme, sheets, menus, toasts, confirm dialogs, reveal, PWA install. */
(function () {
  'use strict';

  const doc = document;
  const root = doc.documentElement;
  const CORE = window.ZX_CORE || { icons: {}, colors: {} };
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[c]));

  const icon = (name, cls) => {
    const body = (CORE.icons[name] || '').replace(/<(path|circle|rect|ellipse) /g, '<$1 pathLength="100" ');
    return `<svg class="zx-i ${cls || ''}" data-i="${esc(name)}" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${body}</svg>`;
  };

  /* ------------------------------------------------------------ API */
  const request = async (url, opts = {}) => {
    const headers = Object.assign({ 'Content-Type': 'application/json' }, opts.headers || {});
    let response;
    try {
      response = await fetch(url, {
        method: opts.method || 'GET',
        credentials: 'same-origin',
        headers,
        body: opts.body !== undefined ? JSON.stringify(opts.body) : undefined
      });
    } catch (e) {
      throw new Error(navigator.onLine === false ? 'You appear to be offline. Check your connection and try again.' : 'The server could not be reached. Please try again.');
    }
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      const err = new Error((data && data.message) || 'Something went wrong. Please try again.');
      err.status = response.status;
      err.code = data && data.code;
      throw err;
    }
    return data;
  };
  const api = (base, nonce, nonceHeader) => (path, opts = {}) => request(base.replace(/\/$/, '') + path, Object.assign({}, opts, {
    headers: Object.assign({ [nonceHeader || 'X-WP-Nonce']: nonce }, opts.headers || {})
  }));

  /* ------------------------------------------------------------ toasts */
  const toastIcons = { success: 'check', error: 'alert', warning: 'alert', info: 'info' };
  const toast = (message, type = 'info', timeout) => {
    let host = doc.querySelector('[data-toasts]');
    if (!host) { host = doc.createElement('div'); host.className = 'zx-toasts'; host.setAttribute('data-toasts', ''); host.setAttribute('aria-live', 'polite'); doc.body.appendChild(host); }
    const t = typeof timeout === 'number' ? timeout : (type === 'error' ? 8000 : 5000);
    const el = doc.createElement('div');
    el.className = `zx-toast is-${type}`;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.style.setProperty('--t', `${t}ms`);
    el.innerHTML = `${icon(toastIcons[type] || 'info')}<span>${esc(message)}</span><button type="button" aria-label="Dismiss">${icon('x')}</button>`;
    const close = () => { if (!el.isConnected) return; el.classList.add('is-out'); setTimeout(() => el.remove(), 300); };
    el.querySelector('button').addEventListener('click', close);
    host.appendChild(el);
    while (host.children.length > 4) host.firstElementChild.remove();
    if (t > 0) setTimeout(close, t);
    return close;
  };

  /* ------------------------------------------------------------ scroll lock & focus */
  let locks = 0;
  const lock = () => { locks++; root.classList.add('zx-lock'); };
  const unlock = () => { locks = Math.max(0, locks - 1); if (!locks) root.classList.remove('zx-lock'); };
  const focusFirst = (el) => {
    const f = el.querySelector('[autofocus], input:not([type=hidden]):not([disabled]), select, textarea, button:not([disabled]), a[href]');
    if (f) setTimeout(() => f.focus({ preventScroll: true }), 60);
  };
  const stack = [];

  /* ------------------------------------------------------------ confirm dialog */
  const confirmDialog = (o = {}) => new Promise((resolve) => {
    const tone = o.tone || 'brand';
    const el = doc.createElement('div');
    el.className = 'zx-dialog';
    el.innerHTML = `<div class="zx-modal-backdrop" data-x></div>
      <div class="zx-dialog-panel" role="alertdialog" aria-modal="true" aria-labelledby="zx-dlg-t" aria-describedby="zx-dlg-m">
        <div class="zx-dialog-icon ${tone === 'danger' ? 'is-danger' : tone === 'warn' ? 'is-warn' : ''}">${icon(o.icon || (tone === 'danger' ? 'trash' : tone === 'warn' ? 'alert' : 'info'), 'zx-i-loop')}</div>
        <h3 id="zx-dlg-t">${esc(o.title || 'Are you sure?')}</h3>
        ${o.message ? `<p id="zx-dlg-m">${esc(o.message)}</p>` : ''}
        ${o.list && o.list.length ? `<ul>${o.list.map((li) => `<li>${esc(li)}</li>`).join('')}</ul>` : ''}
        <div class="zx-dialog-actions">
          <button type="button" class="zx-btn zx-btn-ghost" data-x>${esc(o.cancelText || 'Cancel')}</button>
          <button type="button" class="zx-btn ${tone === 'danger' ? 'zx-btn-danger' : 'zx-btn-primary'}" data-ok>${esc(o.confirmText || 'Continue')}</button>
        </div>
      </div>`;
    const prev = doc.activeElement;
    const done = (value) => {
      el.classList.add('is-closing');
      stack.splice(stack.indexOf(entry), 1);
      setTimeout(() => { el.remove(); unlock(); if (prev && prev.focus) prev.focus({ preventScroll: true }); }, 200);
      resolve(value);
    };
    const entry = { close: () => done(false) };
    el.addEventListener('click', (e) => {
      if (e.target.closest('[data-ok]')) done(true);
      else if (e.target.closest('[data-x]')) done(false);
    });
    doc.body.appendChild(el);
    stack.push(entry);
    lock();
    setTimeout(() => el.querySelector('[data-ok]').focus(), 60);
  });

  /* ------------------------------------------------------------ bottom sheets */
  const openSheet = (name) => {
    const sheet = doc.querySelector(`[data-sheet="${name}"]`);
    if (!sheet || !sheet.hidden) return;
    if (name === 'install') prepareInstallSheet(sheet);
    sheet.hidden = false;
    sheet.classList.remove('is-closing');
    lock();
    const entry = { el: sheet, close: () => closeSheet(sheet) };
    sheet._zxEntry = entry;
    stack.push(entry);
    focusFirst(sheet.querySelector('.zx-sheet-panel'));
  };
  const closeSheet = (sheet) => {
    if (!sheet || sheet.hidden || sheet.classList.contains('is-closing')) return;
    sheet.classList.add('is-closing');
    const i = stack.indexOf(sheet._zxEntry);
    if (i > -1) stack.splice(i, 1);
    setTimeout(() => { sheet.hidden = true; sheet.classList.remove('is-closing'); unlock(); }, reduceMotion ? 0 : 260);
  };

  /* drag the grip down to close */
  doc.addEventListener('touchstart', (e) => {
    const panel = e.target.closest('.zx-sheet-panel');
    if (!panel || panel.scrollTop > 0) return;
    const y0 = e.touches[0].clientY; let dy = 0;
    const move = (ev) => { dy = Math.max(0, ev.touches[0].clientY - y0); if (dy > 0) panel.style.transform = `translateY(${dy}px)`; };
    const end = () => {
      panel.removeEventListener('touchmove', move); panel.removeEventListener('touchend', end);
      panel.style.transform = '';
      if (dy > 110) closeSheet(panel.closest('.zx-sheet'));
    };
    panel.addEventListener('touchmove', move, { passive: true });
    panel.addEventListener('touchend', end);
  }, { passive: true });

  /* ------------------------------------------------------------ menus */
  const closeMenus = (except) => {
    doc.querySelectorAll('[data-menu-panel]:not([hidden])').forEach((p) => {
      if (except && except.contains(p)) return;
      p.hidden = true;
      const t = p.closest('[data-menu]') && p.closest('[data-menu]').querySelector('[data-menu-toggle]');
      if (t) t.setAttribute('aria-expanded', 'false');
    });
  };

  /* ------------------------------------------------------------ theme */
  const setTheme = (theme, animate) => {
    if (animate && !reduceMotion) { root.classList.add('zx-theme-anim'); setTimeout(() => root.classList.remove('zx-theme-anim'), 520); }
    root.setAttribute('data-zaxms-theme', theme);
    try { localStorage.setItem('zaxms-ui-theme', theme); } catch (e) { /* private mode */ }
    doc.querySelectorAll('meta[name="theme-color"]').forEach((m) => { m.setAttribute('content', theme === 'dark' ? '#0A0E1C' : '#F5F6FB'); m.removeAttribute('media'); });
    doc.querySelectorAll('[data-theme-toggle]').forEach((b) => b.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false'));
    doc.dispatchEvent(new CustomEvent('zx:theme', { detail: theme }));
  };

  /* ------------------------------------------------------------ password helpers */
  const strength = (pw) => {
    if (!pw) return 0;
    let s = 0;
    if (pw.length >= 10) s++;
    if (pw.length >= 14) s++;
    if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) s++;
    if (/\d/.test(pw)) s++;
    if (/[^A-Za-z0-9]/.test(pw)) s++;
    if (pw.length < 10) return Math.min(s, 1) || 1;
    return Math.max(1, Math.min(4, s));
  };
  const strengthLabels = ['', 'Too weak — add more characters', 'Fair — add numbers or symbols', 'Good password', 'Strong password'];

  /* ------------------------------------------------------------ delegated events */
  doc.addEventListener('click', (e) => {
    const t = e.target;
    const tg = t.closest('[data-theme-toggle]');
    if (tg) { setTheme(root.getAttribute('data-zaxms-theme') === 'dark' ? 'light' : 'dark', true); return; }

    const so = t.closest('[data-sheet-open]');
    if (so) { e.preventDefault(); openSheet(so.getAttribute('data-sheet-open')); return; }
    const sc = t.closest('[data-sheet-close]');
    if (sc) { closeSheet(sc.closest('.zx-sheet')); }

    const mt = t.closest('[data-menu-toggle]');
    if (mt) {
      const menu = mt.closest('[data-menu]');
      const panel = menu && menu.querySelector('[data-menu-panel]');
      if (panel) {
        const open = panel.hidden;
        closeMenus();
        panel.hidden = !open;
        mt.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      e.stopPropagation();
      return;
    }
    if (!t.closest('[data-menu-panel]') || t.closest('[data-menu-panel] button, [data-menu-panel] a')) closeMenus();

    const pw = t.closest('[data-toggle-password]');
    if (pw) {
      const input = pw.parentElement.querySelector('input');
      if (input) {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        pw.classList.toggle('is-on', show);
        pw.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        input.focus();
      }
    }

    const a = t.closest('a[href^="#"]');
    if (a && a.getAttribute('href').length > 1) {
      const target = doc.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)));
      if (target) { e.preventDefault(); target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' }); history.replaceState(null, '', a.getAttribute('href')); }
    }
  });

  doc.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (doc.querySelector('[data-menu-panel]:not([hidden])')) { closeMenus(); return; }
      const top = stack[stack.length - 1];
      if (top) { e.preventDefault(); top.close(); }
    }
    if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('[role="button"][tabindex]')) { e.preventDefault(); e.target.click(); }
  });

  doc.addEventListener('input', (e) => {
    if (!e.target.matches('[data-strength-input]')) return;
    const field = e.target.closest('.zx-field');
    if (!field) return;
    const meter = field.querySelector('[data-strength]');
    const label = field.querySelector('[data-strength-label]');
    const score = e.target.value ? strength(e.target.value) : 0;
    if (meter) meter.setAttribute('data-score', String(score));
    if (label) {
      if (!label.dataset.base) label.dataset.base = label.textContent;
      label.textContent = score ? strengthLabels[score] : label.dataset.base;
    }
  });

  /* ------------------------------------------------------------ reveal & counters */
  let io = null;
  const reveal = (scope) => {
    const els = (scope || doc).querySelectorAll('[data-reveal]:not(.is-in)');
    if (!('IntersectionObserver' in window) || reduceMotion) { els.forEach((el) => el.classList.add('is-in')); return; }
    if (!io) io = new IntersectionObserver((entries) => entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } }), { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    els.forEach((el) => io.observe(el));
  };
  const countTo = (el, value) => {
    if (!el) return;
    const to = Number(value) || 0;
    const from = Number(el.dataset.v || el.textContent.replace(/[^\d.-]/g, '')) || 0;
    el.dataset.v = String(to);
    if (reduceMotion || from === to) { el.textContent = to.toLocaleString(); return; }
    const t0 = performance.now(); const d = 700;
    const step = (now) => {
      const p = Math.min(1, (now - t0) / d); const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(from + (to - from) * eased).toLocaleString();
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };

  /* sticky header shadow */
  const headers = () => doc.querySelectorAll('[data-sticky-header]');
  let ticking = false;
  const onScroll = () => {
    if (ticking) return; ticking = true;
    requestAnimationFrame(() => { const s = window.scrollY > 6; headers().forEach((h) => h.classList.toggle('is-scrolled', s)); ticking = false; });
  };
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ------------------------------------------------------------ PWA: service worker + install */
  const ua = navigator.userAgent || '';
  const isIOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isAndroid = /android/i.test(ua);
  const standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  let deferred = null;

  if (standalone) root.classList.add('zx-standalone');
  if (window.ZX_PWA && 'serviceWorker' in navigator && location.protocol === 'https:') {
    window.addEventListener('load', () => { navigator.serviceWorker.register(window.ZX_PWA.sw, { scope: window.ZX_PWA.scope || '/' }).catch(() => {}); });
  }

  const showInstall = () => {
    if (standalone) return;
    doc.querySelectorAll('[data-install]').forEach((b) => { b.hidden = false; });
    maybeBanner();
  };
  function prepareInstallSheet(sheet) {
    const os = isIOS ? 'ios' : isAndroid ? 'android' : 'desktop';
    sheet.querySelectorAll('[data-install-os]').forEach((s) => { s.hidden = s.getAttribute('data-install-os') !== os; });
  }
  const install = async () => {
    if (deferred) {
      deferred.prompt();
      const choice = await deferred.userChoice.catch(() => null);
      deferred = null;
      if (choice && choice.outcome === 'accepted') { toast('ZaxMS is installing on your device.', 'success'); hideInstall(); }
      return;
    }
    openSheet('install');
  };
  const hideInstall = () => {
    doc.querySelectorAll('[data-install]').forEach((b) => { b.hidden = true; });
    const banner = doc.querySelector('[data-install-banner]'); if (banner) banner.hidden = true;
  };
  function maybeBanner() {
    const banner = doc.querySelector('[data-install-banner]');
    if (!banner || standalone || window.innerWidth >= 1024) return;
    let last = 0; try { last = Number(localStorage.getItem('zx-install-dismissed')) || 0; } catch (e) { /* ignore */ }
    if (Date.now() - last < 14 * 864e5) return;
    const show = () => setTimeout(() => { if (!deferred && !isIOS) return; banner.hidden = false; }, 4000);
    if (doc.getElementById('zx-splash')) doc.addEventListener('zx:splash-done', show, { once: true }); else show();
  }
  window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; showInstall(); });
  window.addEventListener('appinstalled', hideInstall);
  doc.addEventListener('click', (e) => {
    if (e.target.closest('[data-install], [data-install-go]')) { e.preventDefault(); install(); }
    if (e.target.closest('[data-install-dismiss]')) {
      const banner = doc.querySelector('[data-install-banner]'); if (banner) banner.hidden = true;
      try { localStorage.setItem('zx-install-dismissed', String(Date.now())); } catch (er) { /* ignore */ }
    }
  });

  /* ------------------------------------------------------------ boot */
  const boot = () => {
    setTheme(root.getAttribute('data-zaxms-theme') || 'light', false);
    reveal();
    onScroll();
    if (isIOS && !standalone) showInstall();
    // Mark active link in the public site's desktop nav.
    doc.querySelectorAll('.zx-site-nav a').forEach((a) => { if (a.href.split('#')[0] === location.href.split('#')[0] && !a.hash) a.classList.add('is-active'); });
  };
  if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', boot); else boot();

  window.ZX = { esc, icon, api, request, toast, confirm: confirmDialog, openSheet, closeSheet: (n) => closeSheet(typeof n === 'string' ? doc.querySelector(`[data-sheet="${n}"]`) : n), closeMenus, reveal, countTo, lock, unlock, stack, setTheme, colors: CORE.colors || {}, short: CORE.short || {}, reduceMotion };
})();

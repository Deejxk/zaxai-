/* GPU24 Cloud console — v1.1 (vanilla JS, no build step) */
(function () {
  'use strict';

  var C = window.GPU24 || {};
  var root = document.getElementById('g24');
  var view = document.getElementById('g24-view');
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var state = { mode: 'user', me: null, gpus: null, models: null, token: 0, uid: 0 };

  /* ---------- Formatting ---------- */

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function naira(kobo, dec) {
    var v = Number(kobo || 0) / 100;
    var d = dec === 0 ? 0 : 2;
    return '₦' + v.toLocaleString('en-NG', { minimumFractionDigits: d, maximumFractionDigits: d });
  }
  function hourly(kobo) { return naira(kobo) + '/hr'; }
  function dateStr(s, short) {
    if (!s) return '—';
    var iso = String(s).replace(' ', 'T') + (String(s).indexOf('Z') > -1 ? '' : 'Z');
    var d = new Date(iso);
    if (isNaN(d)) return s;
    return short
      ? d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' })
      : d.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
  }
  function ymd(d) { return d.toISOString().slice(0, 10); }
  function pct(a, b) { return b ? Math.round((a / b) * 100) : 0; }

  /* ---------- Icons & illustrations ---------- */

  var ICONS = {
    download: '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 20h16"/>',
    grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    zap: '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
    layers: '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
    store: '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v0a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 12v8h14v-8"/><path d="M10 20v-5h4v5"/>',
    cpu: '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',
    rocket: '<path d="M4.5 16.5c-1.5 1.3-2 5-2 5s3.7-.5 5-2c.7-.8.7-2.1-.1-2.9a2.2 2.2 0 0 0-2.9-.1z"/><path d="m12 15-3-3a22 22 0 0 1 2-4A13 13 0 0 1 22 2c0 3-.8 7.5-6 11a22 22 0 0 1-4 2z"/>',
    server: '<rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/><path d="M6 7h.01M6 17h.01"/>',
    wallet: '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><rect x="3" y="7" width="18" height="13" rx="2"/><circle cx="16.5" cy="13.5" r="1"/>',
    chart: '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    key: '<circle cx="8" cy="15" r="4"/><path d="m10.9 12.1 8.6-8.6M18 5l3 3M15 8l3 3"/>',
    book: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
    life: '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="m4.9 4.9 4.2 4.2M14.8 14.8l4.2 4.2M14.8 9.2l4.2-4.2M4.9 19.1l4.2-4.2"/>',
    gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
    tag: '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
    inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>',
    list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    menu: '<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    play: '<polygon points="6 4 20 12 6 20 6 4"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
    eyeoff: '<path d="M3 3l18 18"/><path d="M10.6 5.1A10.9 10.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.3 6.3C3.6 8.1 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
    pause: '<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>',
    stop: '<rect x="6" y="6" width="12" height="12" rx="1.5"/>',
    trash: '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
    alert: '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
    minimize: '<path d="M5 12h14"/>',
    move: '<path d="M4 7h13l-3-3"/><path d="M20 17H7l3 3"/>',
    bell: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    bin: '<path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-.9 13.1A2 2 0 0 1 16.1 21H7.9a2 2 0 0 1-2-1.9L5 6"/><path d="M10 11v6M14 11v6"/>',
    logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
    external: '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
    copy: '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
    check: '<path d="M20 6 9 17l-5-5"/>',
    shieldcheck: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    mic: '<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0M12 17v5"/>',
    video: '<rect x="2" y="6" width="14" height="12" rx="2"/><path d="m22 8-6 4 6 4z"/>',
    image: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
    waves: '<path d="M2 12c2-3 4-3 6 0s4 3 6 0 4-3 6 0"/><path d="M2 18c2-3 4-3 6 0s4 3 6 0 4-3 6 0"/>',
    brain: '<path d="M9 3a3 3 0 0 0-3 3v1a3 3 0 0 0-2 5 3 3 0 0 0 2 5v1a3 3 0 0 0 6 0V3z"/><path d="M15 3a3 3 0 0 1 3 3v1a3 3 0 0 1 2 5 3 3 0 0 1-2 5v1a3 3 0 0 1-6 0"/>',
    code: '<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>',
    bank: '<path d="M3 21h18M5 21V10M19 21V10M9 21V10M15 21V10M2 10l10-7 10 7z"/>',
    spark: '<path d="M12 2v4M12 18v4M2 12h4M18 12h4M5 5l3 3M16 16l3 3M5 19l3-3M16 8l3-3"/>',
    chevron: '<path d="M9 18l6-6-6-6"/>',
    send: '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
  };
  var CAT_ICON = { voice: 'mic', live: 'users', video: 'video', image: 'image', speech: 'waves', llm: 'brain', train: 'spark', threed: 'grid', dev: 'code' };

  function ico(name, cls) {
    return '<svg class="ico' + (cls ? ' ' + cls : '') + '" viewBox="0 0 24 24" aria-hidden="true">' + (ICONS[name] || '') + '</svg>';
  }

  function heroArt() {
    return '<svg class="g24-hero-art" viewBox="0 0 320 190" aria-hidden="true">' +
      '<defs><linearGradient id="g24hg" x1="0" x2="1"><stop offset="0" stop-color="#fff" stop-opacity=".95"/><stop offset="1" stop-color="#fff" stop-opacity=".55"/></linearGradient></defs>' +
      '<path class="flow" d="M28 140 C 70 140 70 98 104 98" fill="none" stroke="rgba(255,255,255,.75)" stroke-width="2.4" stroke-linecap="round"/>' +
      '<path class="flow" d="M216 98 C 250 98 250 60 292 60" fill="none" stroke="rgba(255,255,255,.75)" stroke-width="2.4" stroke-linecap="round"/>' +
      '<g class="float">' +
        '<rect x="104" y="40" width="112" height="112" rx="16" fill="rgba(255,255,255,.14)" stroke="rgba(255,255,255,.55)" stroke-width="1.5"/>' +
        '<rect x="116" y="56" width="88" height="18" rx="5" fill="rgba(255,255,255,.22)"/>' +
        '<rect x="116" y="80" width="88" height="18" rx="5" fill="rgba(255,255,255,.22)"/>' +
        '<rect x="116" y="104" width="88" height="18" rx="5" fill="rgba(255,255,255,.22)"/>' +
        '<circle class="led" cx="190" cy="65" r="4" fill="#6ee7b7"/><circle class="led l2" cx="190" cy="89" r="4" fill="#6ee7b7"/><circle class="led l3" cx="190" cy="113" r="4" fill="#fde68a"/>' +
        '<rect x="122" y="62" width="40" height="6" rx="3" fill="rgba(255,255,255,.7)"/><rect x="122" y="86" width="56" height="6" rx="3" fill="rgba(255,255,255,.7)"/><rect x="122" y="110" width="28" height="6" rx="3" fill="rgba(255,255,255,.7)"/>' +
      '</g>' +
      '<g class="float" style="animation-delay:.6s"><rect x="18" y="104" width="54" height="50" rx="12" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.5)"/><circle cx="45" cy="129" r="10" fill="url(#g24hg)"/></g>' +
      '<g class="float" style="animation-delay:1.1s"><rect x="250" y="30" width="54" height="50" rx="12" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.5)"/><path d="M262 58h30M262 46h18" stroke="#fff" stroke-width="3" stroke-linecap="round"/></g>' +
      '<circle class="coin" cx="290" cy="150" r="13" fill="#fbbf24"/><text class="coin c2" x="290" y="155" text-anchor="middle" font-size="15" font-weight="800" fill="#7c2d12">₦</text>' +
      '<circle class="spark" cx="70" cy="40" r="3" fill="#fff"/><circle class="spark" style="animation-delay:1s" cx="262" cy="170" r="2.5" fill="#fff"/>' +
      '</svg>';
  }

  function emptyArt() {
    return '<svg class="g24-empty-art" viewBox="0 0 140 110" aria-hidden="true">' +
      '<ellipse cx="70" cy="100" rx="46" ry="6" fill="var(--border)"/>' +
      '<g class="bob"><rect x="34" y="26" width="72" height="56" rx="12" fill="var(--accent-soft)" stroke="var(--accent)" stroke-width="2"/>' +
      '<path d="M48 54h44M48 66h26" stroke="var(--accent)" stroke-width="3" stroke-linecap="round"/></g>' +
      '<path class="dash" d="M106 22 C 122 4 128 18 116 30" fill="none" stroke="var(--accent)" stroke-width="2"/>' +
      '</svg>';
  }

  /* ---------- Charts (SVG, animated) ---------- */

  var chartSeq = 0;
  function chartBox(series) {
    var vals = series.map(function (s) { return s.value; });
    var max = Math.max.apply(null, vals.concat([1]));
    return { max: max, n: series.length };
  }
  function axisLabels(series, W, H, P) {
    if (!series.length) return '';
    var first = dateStr(series[0].date + ' 00:00:00', true);
    var last = dateStr(series[series.length - 1].date + ' 00:00:00', true);
    return '<text class="axis" x="' + P + '" y="' + (H - 4) + '">' + esc(first) + '</text>' +
      '<text class="axis" x="' + (W - P) + '" y="' + (H - 4) + '" text-anchor="end">' + esc(last) + '</text>';
  }

  function areaChart(series, opts) {
    opts = opts || {};
    var W = 600, H = 220, P = 26, id = 'g24a' + (++chartSeq);
    var b = chartBox(series);
    var pts = series.map(function (s, i) {
      return [P + (W - 2 * P) * (b.n > 1 ? i / (b.n - 1) : 0), H - 22 - (H - 40) * (s.value / b.max)];
    });
    var d = 'M' + pts.map(function (p) { return p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' L');
    var area = d + ' L' + (W - P) + ' ' + (H - 22) + ' L' + P + ' ' + (H - 22) + ' Z';
    var grid = '';
    for (var g = 0; g <= 3; g++) {
      var y = 20 + (H - 42) * (g / 3);
      grid += '<line class="grid-line" x1="' + P + '" x2="' + (W - P) + '" y1="' + y + '" y2="' + y + '"/>';
    }
    var last = pts[pts.length - 1] || [W - P, H - 22];
    return '<svg class="g24-chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(opts.label || 'Chart') + '">' +
      '<defs><linearGradient id="' + id + '" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="' + (opts.color || 'var(--accent)') + '" stop-opacity=".32"/><stop offset="1" stop-color="' + (opts.color || 'var(--accent)') + '" stop-opacity="0"/></linearGradient></defs>' +
      grid +
      '<path class="g24-area" d="' + area + '" fill="url(#' + id + ')"/>' +
      '<path class="g24-line" pathLength="1" d="' + d + '" style="stroke:' + (opts.color || 'var(--accent)') + '"/>' +
      '<circle class="g24-dot" cx="' + last[0] + '" cy="' + last[1] + '" r="5"/>' +
      axisLabels(series, W, H, P) + '</svg>';
  }

  function barChart(series, opts) {
    opts = opts || {};
    var W = 600, H = 220, P = 26;
    var b = chartBox(series);
    var slot = (W - 2 * P) / Math.max(1, b.n);
    var bw = Math.max(3, slot * 0.66);
    var bars = series.map(function (s, i) {
      var h = (H - 42) * (s.value / b.max);
      var x = P + slot * i + (slot - bw) / 2;
      return '<rect class="g24-bar' + (opts.alt ? ' alt' : '') + '" x="' + x.toFixed(1) + '" y="' + (H - 22 - h).toFixed(1) +
        '" width="' + bw.toFixed(1) + '" height="' + Math.max(0, h).toFixed(1) + '" rx="3" style="animation-delay:' + (i * 22) + 'ms"><title>' +
        esc(dateStr(s.date + ' 00:00:00', true)) + ': ' + esc(opts.fmt ? opts.fmt(s.value) : s.value) + '</title></rect>';
    }).join('');
    return '<svg class="g24-chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(opts.label || 'Bar chart') + '">' +
      '<line class="grid-line" x1="' + P + '" x2="' + (W - P) + '" y1="' + (H - 22) + '" y2="' + (H - 22) + '"/>' +
      bars + axisLabels(series, W, H, P) + '</svg>';
  }

  var PALETTE = ['#4f46e5', '#10b981', '#f59e0b', '#ec4899', '#06b6d4', '#8b5cf6'];
  function donut(items) {
    var total = items.reduce(function (s, i) { return s + i.pods; }, 0);
    if (!total) return '<div class="g24-muted" style="padding:30px 0;text-align:center">No pods yet</div>';
    var r = 42, circ = 2 * Math.PI * r;
    var off = 0;
    var segs = items.map(function (it, i) {
      var frac = it.pods / total;
      var seg = '<circle class="g24-donut-seg" data-pct="' + (frac * 100).toFixed(2) + '" data-off="' + (off * 100).toFixed(2) +
        '" cx="60" cy="60" r="' + r + '" fill="none" stroke="' + PALETTE[i % PALETTE.length] + '" stroke-width="16" transform="rotate(-90 60 60)" pathLength="100" stroke-dasharray="0 100" stroke-dashoffset="' + (-off * 100).toFixed(2) + '"/>';
      off += frac;
      return seg;
    }).join('');
    var legend = items.map(function (it, i) {
      return '<div><i style="background:' + PALETTE[i % PALETTE.length] + '"></i><span class="grow">' + esc(it.name) + '</span><b>' + it.pods + '</b></div>';
    }).join('');
    return '<div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap"><svg viewBox="0 0 120 120" width="132" height="132" role="img" aria-label="Pods by GPU">' + segs +
      '<text x="60" y="58" text-anchor="middle" font-size="18" font-weight="800" fill="var(--text)">' + total + '</text>' +
      '<text x="60" y="74" text-anchor="middle" font-size="9" fill="var(--muted)">pods</text></svg>' +
      '<div class="g24-legend grow" style="min-width:160px">' + legend + '</div></div>';
  }
  function animateDonut(scope) {
    scope.querySelectorAll('.g24-donut-seg').forEach(function (el) {
      requestAnimationFrame(function () {
        el.setAttribute('stroke-dasharray', el.dataset.pct + ' 100');
      });
    });
  }

  function animateCounts(scope) {
    scope.querySelectorAll('[data-count]').forEach(function (el) {
      var to = Number(el.dataset.count) || 0;
      var kind = el.dataset.fmt || 'int';
      var fmt = function (v) { return kind === 'naira' ? naira(v) : Math.round(v).toLocaleString('en-NG'); };
      if (reduceMotion) { el.textContent = fmt(to); return; }
      var t0 = null;
      function step(ts) {
        if (!t0) t0 = ts;
        var p = Math.min(1, (ts - t0) / 900);
        el.textContent = fmt(to * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    });
  }

  /* ---------- API ---------- */

  function api(path, opts) {
    opts = opts || {};
    var url = C.restUrl.replace(/\/$/, '') + '/' + path.replace(/^\//, '');
    return fetch(url, {
      method: opts.method || 'GET',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
      body: opts.body ? JSON.stringify(opts.body) : undefined,
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) {
        if (!res.ok) {
          var err = new Error(data.message || 'Request failed (' + res.status + ')');
          err.status = res.status;
          err.code = data.code || '';
          throw err;
        }
        return data;
      });
    });
  }

  /* ---------- Feedback & modal ---------- */

  function toast(msg, type) {
    var box = document.getElementById('g24-toasts');
    var el = document.createElement('div');
    el.className = 'g24-toast' + (type === 'err' ? ' err' : '');
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(function () { el.remove(); }, 4200);
  }

  function openModal(opts) {
    var wrap = document.getElementById('g24-modal');
    wrap.innerHTML =
      '<div class="g24-modal-box' + (opts.wide ? ' wide' : '') + '" role="dialog" aria-modal="true" aria-labelledby="g24-modal-title">' +
      '<header><h3 id="g24-modal-title">' + esc(opts.title) + '</h3>' +
      '<button class="g24-icon-btn" type="button" data-action="close-modal" aria-label="Close">✕</button></header>' +
      (opts.noForm ? '<div class="g24-modal-body">' + opts.body + '</div>' +
        '<div class="g24-modal-actions">' + (opts.actions || '<button class="g24-btn" type="button" data-action="close-modal">Done</button>') + '</div>' :
      '<form id="g24-modal-form" novalidate><div class="g24-modal-body">' + opts.body + '</div><div class="g24-modal-err" role="alert"></div>' +
      '<div class="g24-modal-actions"><button class="g24-btn ghost" type="button" data-action="close-modal">Cancel</button>' +
      '<button class="g24-btn" type="submit" id="g24-modal-submit">' + esc(opts.submit || 'Save') + '</button></div></form>') +
      '</div>';
    wrap.hidden = false;
    if (opts.noForm) { if (opts.after) opts.after(wrap); return; }
    var form = document.getElementById('g24-modal-form');
    var errEl = form.querySelector('.g24-modal-err');
    var btn = document.getElementById('g24-modal-submit');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      errEl.textContent = '';
      btn.disabled = true;
      Promise.resolve(opts.onSubmit(new FormData(form), form))
        .then(function (keepOpen) { if (keepOpen !== true) closeModal(); })
        .catch(function (err) { errEl.textContent = err.message; })
        .then(function () { btn.disabled = false; });
    });
    if (opts.after) opts.after(form);
    var first = form.querySelector('input,select,textarea');
    if (first) first.focus();
  }
  function closeModal() {
    var wrap = document.getElementById('g24-modal');
    wrap.hidden = true;
    wrap.innerHTML = '';
  }

  /* ---------- Navigation ---------- */

  var USER_NAV = [
    { id: 'dashboard', label: 'Dashboard', icon: 'grid', group: 'Workspace' },
    { id: 'market', label: 'Models Lab', icon: 'store' },
    { id: 'assistant', label: 'AI Assistant', icon: 'spark' },
    { id: 'catalog', label: 'Rent GPU', icon: 'cpu' },
    { id: 'deploy', label: 'Deploy GPU', icon: 'rocket' },
    { id: 'pods', label: 'My Pods', icon: 'server' },
    { id: 'endpoints', label: 'Serverless', icon: 'waves' },
    { id: 'history', label: 'History', icon: 'clock', group: 'Account' },
    { id: 'transactions', label: 'Transactions', icon: 'list' },
    { id: 'analytics', label: 'Analytics', icon: 'chart' },
    { id: 'billing', label: 'Wallet & Deposits', icon: 'wallet' },
    { id: 'api-keys', label: 'API Keys', icon: 'key' },
    { id: 'docs', label: 'API Docs', icon: 'book' },
    { id: 'support', label: 'Support', icon: 'life' },
    { id: 'settings', label: 'Settings', icon: 'gear' },
  ];
  var USER_TABS = [
    { id: 'dashboard', label: 'Home', icon: 'grid' },
    { id: 'market', label: 'Lab', icon: 'store' },
    { id: 'assistant', label: 'Assistant', icon: 'spark' },
    { id: 'pods', label: 'Pods', icon: 'server' },
    { id: 'more', label: 'More', icon: 'menu' },
  ];
  var ADMIN_NAV = [
    { id: 'admin', label: 'Overview', icon: 'shield', group: 'Platform' },
    { id: 'admin/analytics', label: 'Analytics', icon: 'chart' },
    { id: 'admin/deposits', label: 'Deposits', icon: 'inbox', badge: true },
    { id: 'admin/users', label: 'Users', icon: 'users' },
    { id: 'admin/pods', label: 'All pods', icon: 'server' },
    { id: 'admin/transactions', label: 'Transactions', icon: 'list' },
    { id: 'admin/provider', label: 'RunPod account', icon: 'bank' },
    { id: 'admin/models', label: 'Models Lab', icon: 'store', group: 'Configure' },
    { id: 'admin/pricing', label: 'Pricing', icon: 'tag' },
    { id: 'admin/settings', label: 'Settings', icon: 'gear' },
  ];
  var ADMIN_TABS = [
    { id: 'admin', label: 'Overview', icon: 'shield' },
    { id: 'admin/deposits', label: 'Deposits', icon: 'inbox', badge: true },
    { id: 'admin/users', label: 'Users', icon: 'users' },
    { id: 'admin/models', label: 'Models', icon: 'store' },
    { id: 'more', label: 'More', icon: 'menu' },
  ];
  var MORE_USER = [
    ['deploy', 'Deploy GPU', 'rocket'], ['catalog', 'Rent GPU', 'cpu'], ['billing', 'Wallet', 'wallet'], ['endpoints', 'Serverless', 'waves'],
    ['history', 'History', 'clock'], ['transactions', 'Transactions', 'list'], ['analytics', 'Analytics', 'chart'], ['api-keys', 'API Keys', 'key'], ['docs', 'API Docs', 'book'],
    ['support', 'Support', 'life'], ['settings', 'Settings', 'gear'],
  ];
  var MORE_ADMIN = [
    ['admin/analytics', 'Analytics', 'chart'], ['admin/pods', 'All pods', 'server'], ['admin/transactions', 'Transactions', 'list'],
    ['admin/provider', 'RunPod account', 'bank'], ['admin/pricing', 'Pricing', 'tag'], ['admin/settings', 'Settings', 'gear'],
  ];

  var TITLES = {
    dashboard: ['Dashboard', 'Your GPU usage and spending at a glance'],
    market: ['Models Lab', 'Free, open-source AI models ready to deploy'],
    assistant: ['AI Assistant', 'Describe what you need, by text or voice'],
    catalog: ['Rent GPU', 'Every GPU you can rent, with live availability and naira pricing'],
    deploy: ['Deploy GPU', 'Launch a pod in under a minute'],
    pods: ['My Pods', 'Pause, resume and connect to your pods'],
    endpoints: ['Serverless', 'Endpoints that scale to zero and bill only while working'],
    analytics: ['Analytics', 'Spending, deposits and usage over time'],
    billing: ['Wallet & Deposits', 'Fund your account by card, transfer or bank'],
    'api-keys': ['API Keys', 'Control GPUs from your own code'],
    docs: ['API Docs', 'Endpoints, authentication and examples'],
    support: ['Support', 'Help centre and contact'],
    settings: ['Settings', 'Your account'],
    more: ['More', 'Everything else in your console'],
    history: ['History', 'Everything you have generated and deployed'],
    transactions: ['Transactions', 'Every naira added to and spent from your wallet'],
    admin: ['Admin overview', 'Platform health, revenue and pending deposits'],
    'admin/analytics': ['Platform analytics', 'Revenue, deposits and signups'],
    'admin/deposits': ['Deposits', 'Approve manual bank transfers and review payments'],
    'admin/users': ['Users', 'Accounts and wallet balances'],
    'admin/pods': ['All pods', 'Every pod on the platform'],
    'admin/transactions': ['Transactions', 'Ledger of every credit and charge'],
    'admin/provider': ['RunPod account', 'Balance, spending and every pod on the GPU account'],
    'admin/models': ['Models Lab', 'Manage the free models customers can deploy'],
    'admin/pricing': ['Pricing', 'RunPod cost versus the naira price customers pay'],
    'admin/settings': ['Platform settings', 'Payments, RunPod, bank accounts and limits'],
  };

  function defaultRoute(mode) {
    if (mode === 'admin') return 'admin';
    return C.loggedIn ? 'dashboard' : 'market';
  }
  function isAdminRoute(r) { return r === 'admin' || r.indexOf('admin/') === 0; }
  function currentRoute() {
    return (location.hash || '').replace(/^#\/?/, '').split('?')[0].replace(/\/$/, '');
  }
  function currentQuery(name) {
    var q = (location.hash || '').split('?')[1] || '';
    var m = new RegExp('(?:^|&)' + name + '=([^&]*)').exec(q);
    return m ? decodeURIComponent(m[1]) : '';
  }
  function go(route) { location.hash = '#/' + route; }

  function setTheme(theme) {
    theme = theme === 'light' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    try { localStorage.setItem('g24_theme', theme); } catch (e) {}
    syncBarColor();
    var fav = document.getElementById('g24-favicon');
    if (fav) fav.setAttribute('href', fav.getAttribute('data-base') + theme + '.svg?v=' + fav.getAttribute('data-v'));
    var btn = document.getElementById('g24-theme');
    var next = theme === 'dark' ? 'light' : 'dark';
    btn.setAttribute('aria-label', 'Switch to ' + next + ' mode');
    btn.title = 'Switch to ' + next + ' mode';
  }
  /* Phone status bar follows the page: it takes the colour of the top of the app.
     The meta tag is replaced, not just edited, because some mobile browsers only notice a new tag. */
  function syncBarColor() {
    var theme = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    var color = '';
    try { color = getComputedStyle(document.documentElement).getPropertyValue('--bar').trim(); } catch (e) {}
    if (!color) color = theme === 'light' ? '#f5f6fa' : '#000000';
    var meta = document.getElementById('g24-theme-color');
    if (!meta || meta.getAttribute('content') !== color) {
      var fresh = document.createElement('meta');
      fresh.name = 'theme-color'; fresh.id = 'g24-theme-color'; fresh.content = color;
      if (meta) meta.parentNode.replaceChild(fresh, meta); else document.head.appendChild(fresh);
    }
    var cs = document.getElementById('g24-color-scheme');
    if (cs && cs.getAttribute('content') !== theme) cs.setAttribute('content', theme);
    document.documentElement.style.colorScheme = theme;
    document.documentElement.style.backgroundColor = color;
    if (document.body) document.body.style.backgroundColor = color;
  }

  /* The app is not zoomable: no pinch, no double-tap zoom. */
  ['gesturestart', 'gesturechange', 'gestureend'].forEach(function (ev) {
    document.addEventListener(ev, function (e) { e.preventDefault(); }, { passive: false });
  });
  document.addEventListener('touchmove', function (e) { if (e.touches && e.touches.length > 1) e.preventDefault(); }, { passive: false });

  /* Assistant on phones: the chat fills exactly the visible screen, so the message box
     sits on top of the keyboard and never scrolls away with the page. */
  var vvProbe = null, floatingBars = false, chatFocusAt = 0;
  function syncViewport() {
    var vv = window.visualViewport;
    if (!vvProbe) {
      vvProbe = document.createElement('div');
      vvProbe.style.cssText = 'position:fixed;top:0;bottom:0;left:0;width:0;visibility:hidden;pointer-events:none';
      document.body.appendChild(vvProbe);
    }
    // Height the browser really gives to fixed content (it already stops above the browser's own bars),
    // minus what is still visible once the keyboard is up.
    var full = vvProbe.getBoundingClientRect().height || window.innerHeight;
    var ae = document.activeElement;
    var typing = !!(ae && (ae.tagName === 'TEXTAREA' || ae.tagName === 'INPUT'));
    var kb = vv ? Math.round(full - vv.height) : 0; // how much of the screen the keyboard covers
    if (kb < 120 || !typing) kb = 0; // only a keyboard is this tall
    var ios = isIos(), app = isStandalone();
    var portrait = window.innerHeight > window.innerWidth;
    var sh = (window.screen && screen.height) || 0;
    var ios26 = false;
    if (ios) {
      var mv = /Version\/(\d+)/.exec(navigator.userAgent) || /OS (\d+)_/.exec(navigator.userAgent);
      ios26 = !!(mv && Number(mv[1]) >= 26);
    }
    // Safari with a floating address bar: the page reaches the very bottom of the screen and the bar sits on top of it.
    var under = (ios && !app && portrait && sh) ? Math.round(full - (sh - 152)) : 0; // 152 = status bar area + address bar area
    if (under > 0) floatingBars = true;
    var onChat = !!(ae && ae.id === 'g24-chat-input');
    var lift = 0;
    if (kb > 0) {
      // Keyboard reported by the browser; newer iPhones also float a typing toolbar and a site-name pill above it.
      lift = kb + (ios ? 4 : 0); // the reported size already includes the iPhone's typing toolbar
    } else if (ios && onChat && portrait && sh && Date.now() - chatFocusAt > 650) {
      // The keyboard is open but the browser did not report its size.
      if (full < sh * 0.7) lift = 0; // page already shrank to the keyboard
      else lift = Math.round(sh * 0.48);
    } else if (under > 0) {
      lift = Math.min(96, under);
    }
    document.documentElement.style.setProperty('--kb', lift + 'px');
    if (/g24debug/.test(location.search)) {
      var dbg = document.getElementById('g24-dbg');
      if (!dbg) { dbg = document.createElement('div'); dbg.id = 'g24-dbg'; dbg.style.cssText = 'position:fixed;top:70px;left:8px;z-index:999;background:#000c;color:#0f0;font:11px/1.4 monospace;padding:6px 8px;border-radius:8px;pointer-events:none;white-space:pre'; document.body.appendChild(dbg); }
      dbg.textContent = 'v' + (C.version || '') + ' full ' + Math.round(full) + ' vv ' + (vv ? Math.round(vv.height) + '+' + Math.round(vv.offsetTop) : '-') + '\ninner ' + window.innerHeight + ' screen ' + (window.screen ? screen.height : '-') + '\nkb ' + kb + ' lift ' + lift + ' ios26 ' + ios26 + ' app ' + isStandalone();
    }
    document.documentElement.classList.toggle('g24-kb', kb > 0 || (onChat && lift > 100));
    if (document.documentElement.classList.contains('g24-lock')) {
      if (window.scrollY || (vv && vv.offsetTop)) window.scrollTo(0, 0);
      var sc = document.getElementById('g24-chat-scroll');
      if (sc && document.activeElement && document.activeElement.id === 'g24-chat-input') sc.scrollTop = sc.scrollHeight;
    }
  }
  document.addEventListener('focusin', function (e) {
    if (e.target && e.target.id === 'g24-chat-input') { chatFocusAt = Date.now(); [30, 120, 250, 400, 700, 900, 1300, 2000].forEach(function (ms) { setTimeout(syncViewport, ms); }); }
  });
  document.addEventListener('focusout', function () { setTimeout(syncViewport, 80); });
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', syncViewport);
    window.visualViewport.addEventListener('scroll', syncViewport);
  }
  window.addEventListener('resize', syncViewport);
  window.addEventListener('orientationchange', syncViewport);

  /* ---------- "More" bottom sheet (phones) ---------- */
  function closeSheet(instant) {
    var sh = document.getElementById('g24-sheet');
    if (!sh) return;
    document.documentElement.classList.remove('g24-sheet-open');
    if (instant) { sh.remove(); return; }
    sh.classList.remove('open');
    setTimeout(function () { if (sh.parentNode) sh.remove(); }, 260);
  }
  function openSheet() {
    if (document.getElementById('g24-sheet')) return closeSheet();
    var admin = state.mode === 'admin';
    var items = admin ? MORE_ADMIN : MORE_USER;
    var route = currentRoute();
    var extra = '';
    if (C.isAdmin) extra += '<button class="g24-sheet-row" type="button" data-action="toggle-mode">' + ico('shield') + '<span>' + (admin ? 'Switch to user panel' : 'Switch to admin panel') + '</span>' + ico('chevron') + '</button>';
    if (!isStandalone() && canInstall()) extra += '<button class="g24-sheet-row" type="button" data-action="install-app">' + ico('download') + '<span>Install the GPU24 app</span>' + ico('chevron') + '</button>';
    if (C.logoutUrl) extra += '<a class="g24-sheet-row danger" href="' + esc(C.logoutUrl) + '">' + ico('logout') + '<span>Sign out</span></a>';
    var sh = document.createElement('div');
    sh.id = 'g24-sheet'; sh.className = 'g24-sheet';
    sh.innerHTML = '<div class="g24-sheet-back" data-action="close-sheet"></div>' +
      '<div class="g24-sheet-panel" role="dialog" aria-modal="true" aria-label="More pages">' +
        '<div class="g24-sheet-grab" aria-hidden="true"><i></i></div>' +
        '<div class="g24-sheet-head"><b>' + (admin ? 'Admin' : 'More') + '</b><button class="g24-sheet-x" type="button" data-action="close-sheet" aria-label="Close">✕</button></div>' +
        '<div class="g24-sheet-grid">' + items.map(function (it, n) {
          return '<a class="g24-sheet-item" style="--n:' + n + '" href="#/' + it[0] + '"' + (route === it[0] ? ' aria-current="page"' : '') + '><span class="tile">' + ico(it[2]) + '</span><span>' + esc(it[1]) + '</span></a>';
        }).join('') + '</div>' +
        (extra ? '<div class="g24-sheet-rows">' + extra + '</div>' : '') +
        '<p class="g24-sheet-legal"><a href="' + esc(C.siteUrl + 'privacy/') + '" target="_blank" rel="noopener">Privacy Policy</a> · <a href="' + esc(C.siteUrl + 'terms/') + '" target="_blank" rel="noopener">Terms</a></p>' +
      '</div>';
    root.appendChild(sh);
    var panel = sh.querySelector('.g24-sheet-panel');
    void panel.offsetHeight;
    sh.classList.add('open');

    // Slide down to close. Only the sheet moves: the page behind is held still.
    document.documentElement.classList.add('g24-sheet-open');
    var startY = 0, dy = 0, t0 = 0, dragging = false;
    var back = sh.querySelector('.g24-sheet-back');
    back.addEventListener('touchmove', function (e) { e.preventDefault(); }, { passive: false });
    panel.addEventListener('touchstart', function (e) {
      dragging = panel.scrollTop <= 0;
      startY = e.touches[0].clientY; dy = 0; t0 = Date.now();
      if (dragging) panel.style.transition = 'none';
    }, { passive: true });
    panel.addEventListener('touchmove', function (e) {
      var move = e.touches[0].clientY - startY;
      var canScroll = panel.scrollHeight > panel.clientHeight + 1;
      if (!dragging) { if (!canScroll) e.preventDefault(); return; }
      if (move <= 0) {
        // Finger moving up: scroll the sheet's own content if it is long, otherwise do nothing.
        if (canScroll) { dragging = false; panel.style.transition = ''; panel.style.transform = ''; back.style.opacity = ''; return; }
        e.preventDefault(); dy = 0; panel.style.transform = ''; return;
      }
      e.preventDefault();
      dy = move;
      panel.style.transform = 'translateY(' + dy + 'px)';
      back.style.opacity = String(Math.max(0, 1 - dy / 320));
    }, { passive: false });
    function end() {
      if (!dragging) return;
      dragging = false;
      panel.style.transition = '';
      var fast = dy > 30 && dy / Math.max(1, Date.now() - t0) > 0.5;
      if (dy > 90 || fast) { panel.style.transform = 'translateY(100%)'; closeSheet(); }
      else { panel.style.transform = ''; back.style.opacity = ''; }
    }
    panel.addEventListener('touchend', end);
    panel.addEventListener('touchcancel', end);
  }

  /* ---------- Install as an app ---------- */
  var installEvt = null;
  function isStandalone() {
    return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  }
  function isIos() {
    var ua = navigator.userAgent || '';
    return /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  }
  function canInstall() { return !isStandalone() && (!!installEvt || isIos()); }
  function installRow() {
    return canInstall() ? '<a href="#" data-action="install-app">' + ico('download') + 'Install app</a>' : '';
  }
  function installApp() {
    if (installEvt) {
      installEvt.prompt();
      installEvt.userChoice.then(function (r) { if (r && r.outcome === 'accepted') toast('GPU24 is being installed.'); installEvt = null; });
      return;
    }
    openModal({ title: 'Install GPU24', noForm: true,
      body: isIos()
        ? '<ol class="g24-steps-list"><li>Open this page in <b>Safari</b>.</li><li>Tap the <b>Share</b> button at the bottom of the screen.</li><li>Choose <b>Add to Home Screen</b>, then tap <b>Add</b>.</li></ol><p class="g24-muted">GPU24 then opens from your home screen like any other app.</p>'
        : '<ol class="g24-steps-list"><li><b>Android:</b> open the browser menu and choose <b>Install app</b> or <b>Add to Home screen</b>.</li><li><b>Windows or Mac:</b> in Chrome or Edge, click the install icon at the right of the address bar, or open the menu and choose <b>Install GPU24</b>.</li></ol>',
      actions: '<button class="g24-btn" type="button" data-action="close-modal">Done</button>' });
  }
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); installEvt = e; var c = document.getElementById('g24-install-card'); if (c) c.hidden = false; });
  window.addEventListener('appinstalled', function () { installEvt = null; var c = document.getElementById('g24-install-card'); if (c) c.hidden = true; });
  if ('serviceWorker' in navigator && C.userUrl) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(C.userUrl + '?g24_pwa=sw', { scope: new URL(C.userUrl).pathname }).catch(function () { /* the app works without it */ });
    });
  }

  function toggleTheme() {
    setTheme(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  }
  function toggleMode() {
    state.mode = state.mode === 'admin' ? 'user' : 'admin';
    go(defaultRoute(state.mode));
  }

  function pendingBadge() {
    if (!state.pending) return '';
    return '<span class="g24-badge" aria-label="' + state.pending + ' pending">' + state.pending + '</span>';
  }

  function renderChrome(route) {
    root.setAttribute('data-mode', state.mode);
    if (!root.hasAttribute('data-booted')) setTimeout(function () { root.setAttribute('data-booted', '1'); }, 900);

    var nav = document.getElementById('g24-nav');
    var items = state.mode === 'admin' ? ADMIN_NAV : (C.loggedIn ? USER_NAV : [{ id: 'market', label: 'Models Lab', icon: 'store' }, { id: 'catalog', label: 'Rent GPU', icon: 'cpu' }]);
    var prevCur = nav.querySelector('a[aria-current="page"]');
    var prevTop = prevCur ? prevCur.offsetTop : null;
    nav.innerHTML = '<i class="g24-nav-glide" aria-hidden="true"></i>' + items.map(function (it) {
      var active = route === it.id || (it.id === 'pods' && route.indexOf('pods/') === 0) || (it.id === 'endpoints' && route.indexOf('endpoints/') === 0);
      var badge = it.badge && state.pending ? pendingBadge() : '';
      return (it.group ? '<div class="g24-nav-label">' + esc(it.group) + '</div>' : '') +
        '<a href="#/' + it.id + '"' + (active ? ' aria-current="page"' : '') + '><span class="g24-nav-ic">' + ico(it.icon) + '</span><span class="grow">' + esc(it.label) + '</span>' + badge + '</a>';
    }).join('');
    var cur = nav.querySelector('a[aria-current="page"]');
    var glide = nav.querySelector('.g24-nav-glide');
    if (cur && glide) {
      var to = cur.offsetTop;
      glide.style.height = cur.offsetHeight + 'px';
      glide.style.opacity = '1';
      if (prevTop !== null && prevTop !== to) {
        glide.style.transition = 'none';
        glide.style.transform = 'translateY(' + prevTop + 'px)';
        void glide.offsetWidth;
        glide.style.transition = '';
      }
      glide.style.transform = 'translateY(' + to + 'px)';
    }
    if (cur && nav.scrollHeight > nav.clientHeight) {
      var nr = nav.getBoundingClientRect(), cr = cur.getBoundingClientRect();
      if (cr.top < nr.top || cr.bottom > nr.bottom) nav.scrollTop += cr.top - nr.top - nr.height / 2;
    }

    var tabs = state.mode === 'admin' ? ADMIN_TABS : (C.loggedIn ? USER_TABS : [{ id: 'market', label: 'Lab', icon: 'store' }, { id: 'catalog', label: 'GPUs', icon: 'cpu' }]);
    var inTabs = tabs.some(function (t) { return t.id !== 'more' && (route === t.id || (t.id === 'pods' && route.indexOf('pods/') === 0) || (t.id === 'market' && route.indexOf('market/') === 0)); });
    document.getElementById('g24-tabbar').innerHTML = tabs.map(function (t) {
      var badge = t.badge && state.pending ? '<span class="g24-badge">' + state.pending + '</span>' : '';
      var inner = '<span class="pill-ico">' + ico(t.icon) + badge + '</span><span class="lbl">' + esc(t.label) + '</span>';
      if (t.id === 'more') {
        return '<button class="g24-tab" type="button" data-action="open-more" aria-haspopup="dialog"' + (!inTabs ? ' aria-current="page"' : '') + '>' + inner + '</button>';
      }
      var active = route === t.id || (t.id === 'pods' && route.indexOf('pods/') === 0) || (t.id === 'market' && route.indexOf('market/') === 0);
      return '<a class="g24-tab" href="#/' + t.id + '"' + (active ? ' aria-current="page"' : '') + '>' + inner + '</a>';
    }).join('');
    closeSheet(true);
    syncBarColor();

    var title = TITLES[route] || (route.indexOf('pods/') === 0 ? ['Pod details', 'Connection, status and billing'] : ['Console', '']);
    document.getElementById('g24-title').textContent = title[0];
    document.getElementById('g24-sub').textContent = title[1];
    document.title = title[0] + ' · ' + (C.company || 'GPU24') + ' Cloud';

    var sw = document.getElementById('g24-switch');
    if (C.isAdmin) {
      sw.hidden = false;
      var label = state.mode === 'admin' ? 'User panel' : 'Admin panel';
      document.getElementById('g24-switch-label').textContent = label;
      sw.setAttribute('aria-label', 'Switch to ' + label.toLowerCase());
      sw.title = 'Switch to ' + label.toLowerCase();
    } else {
      sw.hidden = true;
    }

    var userBox = document.getElementById('g24-user');
    if (C.loggedIn && C.user) {
      userBox.innerHTML = topBalance() + '<button class="g24-avatar" type="button" data-action="user-menu" aria-haspopup="true" aria-label="Account menu">' +
        esc((C.user.name || '?').charAt(0).toUpperCase()) + '</button>';
    } else {
      userBox.innerHTML = '<a class="g24-btn sm ghost" href="' + esc(C.loginUrl) + '">Sign in</a> <a class="g24-btn sm" href="' + esc(C.registerUrl) + '">Create account</a>';
    }

    var foot = document.getElementById('g24-side-foot');
    if (C.loggedIn && state.me) {
      foot.className = 'g24-side-foot g24-side-wallet' + (state.me.balance_kobo < 50000 ? ' low' : '');
      foot.innerHTML = sideWallet();
    } else {
      foot.className = 'g24-side-foot';
      foot.innerHTML = 'Pay as you go in naira. Hourly billing, no commitments.';
    }
  }

  /* ---------- Shared view helpers ---------- */

  function pageHead(title, sub, actions) {
    return '<div class="g24-page-head"><div><h2>' + esc(title) + '</h2>' + (sub ? '<p>' + esc(sub) + '</p>' : '') +
      '</div><div class="g24-actions">' + (actions || '') + '</div></div>';
  }
  function emptyState(title, text, action) {
    return '<div class="g24-empty">' + emptyArt() + '<b>' + esc(title) + '</b><div>' + esc(text) + '</div>' +
      (action ? '<div style="margin-top:14px">' + action + '</div>' : '') + '</div>';
  }
  function skeleton(n) {
    var s = '';
    for (var i = 0; i < (n || 4); i++) s += '<div class="g24-skel" style="height:' + (70 + (i % 3) * 18) + 'px"></div>';
    return '<div class="g24-enter"><div class="g24-skel-grid" style="margin-bottom:14px">' + s.slice(0, 0) +
      '<div class="g24-skel" style="height:110px"></div><div class="g24-skel" style="height:110px"></div><div class="g24-skel" style="height:110px"></div></div>' +
      '<div class="g24-skel" style="height:260px"></div></div>';
  }

  function statusPill(status) {
    var s = String(status || '').toUpperCase();
    if (s === 'RUNNING') return '<span class="g24-pill ok">Running</span>';
    if (s === 'PENDING') return '<span class="g24-pill warn">Starting</span>';
    if (s === 'STOPPED_LOW_BALANCE') return '<span class="g24-pill danger">Paused · low balance</span>';
    if (s === 'TERMINATED') return '<span class="g24-pill danger">Deleted</span>';
    if (s === 'EXITED') return '<span class="g24-pill">Paused · saved</span>';
    return '<span class="g24-pill">' + esc(s || 'Unknown') + '</span>';
  }
  function depositPill(status) {
    var map = { paid: 'Credited', pending: 'Awaiting confirmation', rejected: 'Rejected', failed: 'Failed' };
    return '<span class="g24-pill ' + esc(status) + '">' + esc(map[status] || status) + '</span>';
  }
  function txLabel(type) {
    return { usage: 'GPU usage', credit: 'Admin credit', deposit: 'Deposit', refund: 'Refund' }[type] || type;
  }

  function txRows(list) {
    if (!list.length) return emptyState('No transactions yet', 'Deposits and usage will appear here.');
    return '<div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>Date</th><th>Type</th><th>Note</th><th style="text-align:right">Amount</th></tr></thead><tbody>' +
      list.map(function (t) {
        var pos = t.amount_kobo >= 0;
        return '<tr><td>' + esc(dateStr(t.created_at)) + '</td><td>' + esc(txLabel(t.type)) + '</td><td class="g24-muted">' + esc(t.note) +
          '</td><td style="text-align:right;font-weight:700;color:' + (pos ? 'var(--ok)' : 'var(--text)') + '">' + (pos ? '+' : '−') + naira(Math.abs(t.amount_kobo)) + '</td></tr>';
      }).join('') + '</tbody></table></div>';
  }

  function sideWallet() {
    var low = state.me.balance_kobo < 50000;
    return '<div class="sw-head"><small>Wallet balance</small>' +
        '<button type="button" data-action="bal-eye" aria-label="' + (balHidden ? 'Show balance' : 'Hide balance') + '" aria-pressed="' + balHidden + '">' + ico(balHidden ? 'eyeoff' : 'eye') + '</button></div>' +
      '<b class="sw-amt">' + (balHidden ? '₦ ••••••' : naira(state.me.balance_kobo).replace(/^₦/, '<i>₦</i>')) + '</b>' +
      '<span class="sw-note"><i class="dot"></i>' + (low ? 'Low balance' : 'Ready to deploy') + '</span>' +
      (state.mode === 'admin' ? '' : '<div class="sw-actions"><a class="sw-btn" href="#/billing">' + ico('plus') + 'Add funds</a>' +
        '<a class="sw-btn ghost" href="#/analytics" title="Spending" aria-label="Spending">' + ico('chart') + '</a></div>');
  }
  function lowBalanceBanner() {
    if (!state.me || state.me.balance_kobo >= 50000) return '';
    return '<div class="g24-banner"><span style="color:var(--text)">Your wallet is running low. Top up so your pods keep running.</span>' +
      '<a class="g24-btn sm" style="margin-left:auto" href="#/billing">Add funds</a></div>';
  }

  function podRow(p) {
    return '<div class="g24-row"><div class="grow"><a href="#/pods/' + esc(p.id) + '" class="g24-link"><strong>' + esc(p.name) + '</strong></a>' +
      '<div class="g24-muted">' + p.gpu_count + '× ' + esc(p.gpu_name || p.gpu_id) + ' · ' + esc(p.cloud_type === 'COMMUNITY' ? 'Community' : 'Secure') + ' · ' + hourly(p.rate_kobo) + '</div></div>' +
      statusPill(p.status) + '</div>';
  }

  function podButtons(p) {
    var st = String(p.status).toUpperCase();
    var out = '';
    if (st === 'RUNNING' || st === 'PENDING') {
      out += '<button class="g24-btn ghost sm" type="button" data-action="pod-stop" data-id="' + esc(p.id) + '" data-vol="' + (p.volume_gb || 0) + '" data-fee="' + (p.storage_hour_kobo || 0) + '" data-paid="' + esc(p.storage_paid_until || '') + '" aria-label="Pause pod">' + ico('pause') + 'Pause</button>';
    } else if (st !== 'TERMINATED') {
      out += '<button class="g24-btn sm" type="button" data-action="pod-start" data-id="' + esc(p.id) + '" aria-label="Resume pod">' + ico('play') + 'Resume</button>';
    }
    if ((st === 'RUNNING' || st === 'PENDING') && p.name && (!state.models || ((state.models.models) || []).some(function (m) { return m.id === p.name; }))) {
      out += '<button class="g24-btn ghost sm" type="button" data-action="pod-move" data-id="' + esc(p.id) + '" aria-label="Move to another GPU" title="Move to another GPU">' + ico('move') + 'Move</button>';
    }
    if (st !== 'TERMINATED') {
      out += '<button class="g24-btn ghost sm" type="button" data-action="pod-terminate" data-id="' + esc(p.id) + '" aria-label="Delete pod" title="Delete pod">' + ico('trash') + '</button>';
    }
    return out;
  }

  /* ---------- Views: customer ---------- */

  /* Balance in the header, with a hide/show eye */
  var balHidden = false;
  try { balHidden = localStorage.getItem('g24_hidebal') === '1'; } catch (e) {}
  function topBalance() {
    if (state.mode === 'admin' || !state.me) return '';
    return '<div class="g24-topbal"><a href="#/billing" title="Wallet"><small>Balance</small><b id="g24-topbal-v">' + (balHidden ? '₦ ••••••' : naira(state.me.balance_kobo)) + '</b></a>' +
      '<button type="button" data-action="bal-eye" aria-label="' + (balHidden ? 'Show balance' : 'Hide balance') + '" aria-pressed="' + balHidden + '">' + ico(balHidden ? 'eyeoff' : 'eye') + '</button></div>';
  }

  /* Dashboard banners: featured models, swipeable, auto-advance every 5 seconds */
  var ADS = [
    { id: 'edenlive-5b-live', cam: true },
    { id: 'edenlive-5b', eden: true },
    { id: 'comfyui-flux', tag: 'Images', title: 'Flux image studio', line: 'Photorealistic pictures, clean hands and readable text from a prompt.', pts: ['Text to image', 'Posters and graphics', 'Ready workflows'], icon: 'image', bg: 'linear-gradient(135deg,#1e1b4b 0%,#6d28d9 55%,#c084fc 100%)' },
    { id: 'gpt-oss-120b', tag: 'AI chat API', title: 'GPT-OSS 120B', line: 'Run OpenAI\'s open model on your own GPU with a private API key.', pts: ['OpenAI-compatible API', 'No per-token fees', 'Your data stays yours'], icon: 'brain', bg: 'linear-gradient(135deg,#022c22 0%,#047857 55%,#34d399 100%)' },
    { id: 'xtts', tag: 'Voice', title: 'XTTS voice cloning', line: 'Clone a voice from a short sample and speak in many languages.', pts: ['Voice cloning', 'Many languages', 'Narration and podcasts'], icon: 'mic', bg: 'linear-gradient(135deg,#0c1a3b 0%,#1d4ed8 55%,#38bdf8 100%)' },
    { id: 'wan-video', tag: 'Video', title: 'Wan 2.2 video generator', line: 'Create cinematic clips from text or from a single image.', pts: ['Text to video', 'Image to video', 'Cinematic quality'], icon: 'video', bg: 'linear-gradient(135deg,#3b0764 0%,#be185d 55%,#fb7185 100%)' },
  ];
  /* Illustrations of what each model produces, drawn in SVG */
  var AD_ART = {
    'comfyui-flux': '<svg viewBox="0 0 520 300" preserveAspectRatio="xMidYMid slice"><defs>' +
      '<linearGradient id="fa" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset=".45" stop-color="#fb7185"/><stop offset="1" stop-color="#4c1d95"/></linearGradient>' +
      '<linearGradient id="fb" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#67e8f9"/><stop offset="1" stop-color="#1e3a8a"/></linearGradient>' +
      '<linearGradient id="fc" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fef3c7"/><stop offset="1" stop-color="#f59e0b"/></linearGradient></defs>' +
      '<g transform="rotate(-6 200 150)"><rect x="60" y="40" width="210" height="230" rx="16" fill="url(#fa)"/><circle cx="200" cy="120" r="34" fill="#fff7ed" opacity=".95"/>' +
      '<path d="M60 220l60-70 50 50 40-36 60 60v30a16 16 0 0 1-16 16H76a16 16 0 0 1-16-16z" fill="#1e1b4b" opacity=".85"/><path d="M60 246l70-50 60 40 80-30v48a16 16 0 0 1-16 16H76a16 16 0 0 1-16-16z" fill="#0f0a2e"/></g>' +
      '<g transform="rotate(7 400 110)"><rect x="300" y="24" width="170" height="150" rx="14" fill="url(#fb)"/><circle cx="385" cy="84" r="30" fill="#f8fafc" opacity=".9"/><path d="M335 174c4-40 30-56 50-56s46 16 50 56z" fill="#0b1e4a"/></g>' +
      '<g transform="rotate(-3 410 230)"><rect x="318" y="176" width="180" height="110" rx="14" fill="url(#fc)"/><text x="408" y="226" text-anchor="middle" font-size="30" font-weight="800" fill="#7c2d12" font-family="inherit">SALE</text><text x="408" y="254" text-anchor="middle" font-size="13" font-weight="700" fill="#9a3412" font-family="inherit">POSTER · TEXT</text></g></svg>',
    'gpt-oss-120b': '<svg viewBox="0 0 520 300" preserveAspectRatio="xMidYMid slice"><g font-family="inherit">' +
      '<rect x="210" y="26" width="260" height="46" rx="16" fill="#fff" opacity=".95"/><text x="228" y="55" font-size="15" font-weight="600" fill="#064e3b">Summarise this contract for me</text>' +
      '<rect x="80" y="88" width="330" height="96" rx="16" fill="#022c22" opacity=".82" stroke="#6ee7b7" stroke-opacity=".5"/>' +
      '<rect x="100" y="108" width="250" height="9" rx="4.5" fill="#a7f3d0"/><rect x="100" y="128" width="290" height="9" rx="4.5" fill="#6ee7b7" opacity=".8"/><rect x="100" y="148" width="190" height="9" rx="4.5" fill="#6ee7b7" opacity=".6"/>' +
      '<rect x="150" y="200" width="330" height="80" rx="14" fill="#0b1210" opacity=".9" stroke="#34d399" stroke-opacity=".45"/>' +
      '<text x="168" y="228" font-size="13" fill="#6ee7b7" font-family="ui-monospace,monospace">POST /v1/chat/completions</text>' +
      '<text x="168" y="250" font-size="13" fill="#d1fae5" font-family="ui-monospace,monospace">{ "model": "gpt-oss-120b" }</text><circle cx="455" cy="262" r="6" fill="#34d399"/></g></svg>',
    'xtts': '<svg viewBox="0 0 520 300" preserveAspectRatio="xMidYMid slice"><g fill="#e0f2fe">' +
      [38,70,118,160,96,190,140,220,170,110,200,150,84,176,128,210,150,92,60,130,180,100,56,36].map(function (h, i) { return '<rect x="' + (60 + i * 18) + '" y="' + (150 - h / 2) + '" width="9" height="' + h + '" rx="4.5" opacity="' + (0.45 + (i % 5) * 0.12) + '"/>'; }).join('') + '</g>' +
      '<g font-family="inherit" font-size="14" font-weight="700"><rect x="300" y="24" width="96" height="34" rx="17" fill="#fff" opacity=".95"/><text x="348" y="46" text-anchor="middle" fill="#1e3a8a">English</text>' +
      '<rect x="404" y="52" width="88" height="34" rx="17" fill="#0b1b3f" opacity=".8" stroke="#7dd3fc"/><text x="448" y="74" text-anchor="middle" fill="#e0f2fe">Yorùbá</text>' +
      '<rect x="322" y="236" width="94" height="34" rx="17" fill="#0b1b3f" opacity=".8" stroke="#7dd3fc"/><text x="369" y="258" text-anchor="middle" fill="#e0f2fe">Français</text>' +
      '<rect x="424" y="212" width="74" height="34" rx="17" fill="#fff" opacity=".95"/><text x="461" y="234" text-anchor="middle" fill="#1e3a8a">Hausa</text></g></svg>',
    'wan-video': '<svg viewBox="0 0 520 300" preserveAspectRatio="xMidYMid slice"><defs>' +
      '<linearGradient id="wa" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fecdd3"/><stop offset=".5" stop-color="#f472b6"/><stop offset="1" stop-color="#581c87"/></linearGradient>' +
      '<linearGradient id="wb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#bae6fd"/><stop offset="1" stop-color="#312e81"/></linearGradient></defs>' +
      '<g transform="rotate(-5 300 150)"><rect x="90" y="52" width="420" height="196" rx="14" fill="#12061f" opacity=".9"/>' +
      [0,1,2,3,4,5,6,7,8,9].map(function (i) { return '<rect x="' + (104 + i * 41) + '" y="62" width="22" height="13" rx="3" fill="#fff" opacity=".7"/><rect x="' + (104 + i * 41) + '" y="225" width="22" height="13" rx="3" fill="#fff" opacity=".7"/>'; }).join('') +
      '<rect x="104" y="86" width="190" height="128" rx="8" fill="url(#wa)"/><circle cx="240" cy="126" r="22" fill="#fff1f2"/><path d="M104 196l50-44 40 30 50-38 50 46v16a8 8 0 0 1-8 8H112a8 8 0 0 1-8-8z" fill="#2e1065"/>' +
      '<rect x="306" y="86" width="190" height="128" rx="8" fill="url(#wb)"/><path d="M306 190c40-30 70-30 100-8s60 14 90-6v30a8 8 0 0 1-8 8H314a8 8 0 0 1-8-8z" fill="#1e1b4b"/>' +
      '<circle cx="300" cy="150" r="30" fill="#fff" opacity=".95"/><path d="M291 135l24 15-24 15z" fill="#be185d"/></g></svg>',
  };
  var adTimer = null;
  function adMeta(id) {
    var m = ((state.models && state.models.models) || []).find(function (x) { return x.id === id; });
    if (!m) return '';
    var from = state.gpus ? modelFrom(m) : 0;
    return '<span class="g24-ad-meta">' + (isOpenSource(m) ? 'Open source' : 'Open weights') + (from ? ' · from ' + hourly(from) : '') + '</span>';
  }
  function adSlider(market) {
    var have = {};
    ((state.models && state.models.models) || []).forEach(function (m) { have[m.id] = 1; });
    var list = ADS.filter(function (a) { return have[a.id]; });
    if (!list.length) return '';
    return '<section class="g24-ads" aria-label="Featured models"><div class="g24-ads-track" id="g24-ads-track">' + list.map(function (a, i) {
      if (a.cam) {
        return '<div class="g24-ad g24-ad-eden g24-ad-cam" style="background-image:url(' + esc((C.assetsUrl || '') + 'img/ad-edenlive-live.jpg') + ')">' +
          '<div class="g24-ad-txt"><span class="g24-ad-tag g24-ad-live"><i></i>New · Live camera</span> <span class="g24-ad-tag">EdenLive 5B &amp; 14B</span>' +
          '<h2>Go live as anyone, in real time</h2><p>Your webcam drives a realistic AI person that copies every move, blink and word. Stream it to Zoom, Google Meet, TikTok or YouTube Live as a virtual camera with OBS.</p>' +
          '<ul><li>' + ico('check') + 'Wear the face from any photo</li><li>' + ico('check') + 'Follows your expressions live</li><li>' + ico('check') + 'Works as a virtual webcam</li></ul>' +
          '<div class="g24-ad-btns"><a class="g24-ad-cta" href="#/market/edenlive-5b-live">' + ico('play') + 'Go live with 5B</a>' +
          (have['edenlive-14b-live'] ? '<a class="g24-ad-cta alt" href="#/market/edenlive-14b-live">14B Live ' + ico('chevron') + '</a>' : '') + '</div></div>' +
          '<div class="g24-cam-hud" aria-hidden="true"><span class="g24-cam-rec"><i></i>LIVE</span><span>1280 × 704 · real time</span></div>' +
          '<div class="g24-cam-apps" aria-hidden="true"><b>Virtual cam</b><span>Zoom</span><span>Meet</span><span>OBS</span><span>TikTok Live</span></div></div>';
      }
      if (a.eden) {
        return '<div class="g24-ad g24-ad-eden" style="background-image:url(' + esc((C.assetsUrl || '') + 'img/edenlive-banner.jpg') + ')">' +
          '<div class="g24-ad-txt"><span class="g24-ad-tag g24-ad-live"><i></i>New · EdenLive by VAST</span> <span class="g24-ad-tag">Open source</span>' +
          '<h2>EdenLive 5B &amp; 14B</h2><p>The real-time video model. Give it a rough game or 3D recording and it renders a realistic, cinematic video that follows every move.</p>' +
          '<ul><li>' + ico('check') + '720p with 5B</li><li>' + ico('check') + 'Highest detail with 14B</li><li>' + ico('check') + 'Installs itself in minutes</li></ul>' +
          '<div class="g24-ad-btns"><a class="g24-ad-cta" href="#/market/edenlive-5b">' + ico('play') + 'Deploy 5B</a>' +
          (have['edenlive-14b'] ? '<a class="g24-ad-cta alt" href="#/market/edenlive-14b">Deploy 14B ' + ico('chevron') + '</a>' : '') + '</div></div>' +
          '<span class="g24-ad-shot">Rendered on GPU24</span></div>';
      }
      return '<a class="g24-ad g24-ad-photo" href="#/market/' + a.id + '" style="background-image:url(' + esc((C.assetsUrl || '') + 'img/ad-' + a.id + '.jpg') + ')" aria-label="' + esc(a.title) + '">' +
        '<div class="g24-ad-txt"><span class="g24-ad-tag">' + esc(a.tag) + '</span><h2>' + esc(a.title) + '</h2><p>' + esc(a.line) + '</p>' +
        '<ul>' + a.pts.map(function (x) { return '<li>' + ico('check') + esc(x) + '</li>'; }).join('') + '</ul>' +
        '<div class="g24-ad-btns"><span class="g24-ad-cta">Deploy now ' + ico('chevron') + '</span>' + adMeta(a.id) + '</div></div>' +
        (a.id === 'comfyui-flux' ? '<span class="g24-ad-shot">Made with Flux on GPU24</span>' : '') + '</a>';
    }).join('') + '</div><div class="g24-ads-dots" id="g24-ads-dots">' + list.map(function (a, i) {
      return '<button type="button" data-action="ad-go" data-i="' + i + '" aria-label="Banner ' + (i + 1) + '"' + (i === 0 ? ' class="on"' : '') + '></button>';
    }).join('') + '</div></section>';
  }
  function adGo(i) {
    var t = document.getElementById('g24-ads-track');
    if (!t || !t.children.length) return;
    var n = t.children.length;
    i = ((i % n) + n) % n;
    t.scrollTo({ left: t.children[i].offsetLeft - t.offsetLeft, behavior: 'smooth' });
  }
  function adIndex(t) { return Math.round(t.scrollLeft / Math.max(1, t.clientWidth)); }
  function startAds() {
    if (adTimer) { clearInterval(adTimer); adTimer = null; }
    var t = document.getElementById('g24-ads-track');
    if (!t) return;
    var hold = false;
    ['pointerdown', 'touchstart', 'mouseenter'].forEach(function (ev) { t.addEventListener(ev, function () { hold = true; }, { passive: true }); });
    ['pointerup', 'touchend', 'mouseleave'].forEach(function (ev) { t.addEventListener(ev, function () { setTimeout(function () { hold = false; }, 2500); }, { passive: true }); });
    t.addEventListener('scroll', function () {
      var i = adIndex(t), d = document.getElementById('g24-ads-dots');
      if (d) Array.prototype.forEach.call(d.children, function (b, k) { b.classList.toggle('on', k === i); });
    }, { passive: true });
    adTimer = setInterval(function () {
      var el = document.getElementById('g24-ads-track');
      if (!el) { clearInterval(adTimer); adTimer = null; return; }
      if (!hold && !document.hidden) adGo(adIndex(el) + 1);
    }, 5000);
  }

  async function viewDashboard() {
    await ensureModels();
    var results = await Promise.all([api('pods'), api('analytics?range=30'), api('deposits')]);
    var pods = results[0].pods || [];
    var an = results[1];
    var running = pods.filter(function (p) { return p.status === 'RUNNING'; });
    var burn = running.reduce(function (s, p) { return s + p.rate_kobo; }, 0);
    var hoursLeft = burn > 0 ? Math.floor(state.me.balance_kobo / burn) : null;
    var spent30 = an.totals.spent_kobo;

    return '<div class="g24-enter">' +
      adSlider() +
      '<div class="g24-dashline"><div><b>Welcome back, ' + esc(C.user ? C.user.name : '') + '</b><span>' + (hoursLeft !== null ? 'About ' + hoursLeft + ' hours left at your current usage.' : 'No pods running. Deploy a model or a GPU to start.') + '</span></div>' +
        '<div class="g24-actions"><a class="g24-btn sm" href="#/billing">' + ico('wallet') + 'Add funds</a><a class="g24-btn ghost sm" href="#/market">' + ico('store') + 'Browse models</a></div></div>' +
      lowBalanceBanner() +
      '<div class="g24-grid stats" style="margin-bottom:14px">' +
        statCard('Running pods', running.length, 'int', 'of ' + pods.length + ' total', 'server') +
        statCard('Spent (30 days)', spent30, 'naira', 'GPU usage', 'chart') +
        statCard('Deposited (30 days)', an.totals.deposited_kobo, 'naira', 'Credited to wallet', 'wallet') +
        statCard('Est. monthly cost', burn * 730, 'naira', 'At current usage', 'rocket') +
      '</div>' +
      '<div class="g24-grid two">' +
        '<div class="g24-card"><h3>Spending · last 30 days</h3>' + areaChart(an.spend, { label: 'Daily spend in naira' }) + '</div>' +
        '<div class="g24-card"><h3>Pods by GPU</h3>' + donut(an.by_gpu) + '</div>' +
      '</div>' +
      '<div class="g24-grid two" style="margin-top:14px">' +
        '<div class="g24-card"><h3>Recent pods <a href="#/pods" class="g24-muted" style="font-weight:500">View all</a></h3>' +
          (pods.length ? '<div class="g24-list">' + pods.slice(0, 5).map(podRow).join('') + '</div>' :
            emptyState('No pods yet', 'Deploy a model from the Models Lab in one click.', '<a class="g24-btn" href="#/market">Open Models Lab</a>')) + '</div>' +
        '<div class="g24-card lift"><h3>Free models, ready to run</h3>' +
          '<p class="g24-muted" style="margin-bottom:14px">Voice changers, live face swap, image generation, speech-to-text and more. No licence fees: you only pay for GPU time.</p>' +
          '<div class="g24-chips">' + ['Voice changer', 'Live face swap', 'ComfyUI', 'Whisper', 'Ollama'].map(function (c) { return '<span class="g24-chip">' + esc(c) + '</span>'; }).join('') + '</div>' +
          '<a class="g24-btn" style="margin-top:16px" href="#/market">Explore the Models Lab</a></div>' +
      '</div></div>';
  }

  function statCard(label, value, fmt, sub, icon) {
    return '<div class="g24-card g24-stat lift"><div class="g24-stat-ico">' + ico(icon) + '</div><span>' + esc(label) + '</span>' +
      '<b data-count="' + value + '" data-fmt="' + fmt + '">' + (fmt === 'naira' ? naira(value) : value) + '</b><small>' + esc(sub) + '</small></div>';
  }

  /* Saved copies of the GPU and model lists: pages open at once from the copy kept on this device,
     and a fresh copy is fetched in the background. Copies are dropped when the app version changes. */
  function cacheGet(key, maxAge) {
    try {
      var c = JSON.parse(localStorage.getItem('g24c_' + key) || 'null');
      if (c && c.v === C.version && Date.now() - c.t < maxAge) return c.d;
    } catch (e) {}
    return null;
  }
  function cachePut(key, data) {
    try { localStorage.setItem('g24c_' + key, JSON.stringify({ v: C.version, t: Date.now(), d: data })); } catch (e) {}
  }
  function prepGpus(data) {
    // GPUs reported as out of stock are labelled and moved to the end.
    return (data.gpus || []).map(function (g) {
      if (g.availability === 'NONE') { g.unavailable = true; g.name = g.name + ' (no capacity now)'; }
      return g;
    }).sort(function (a, b) { return (a.unavailable ? 1 : 0) - (b.unavailable ? 1 : 0); });
  }
  var fresh = {};
  function dropCache() {
    fresh = {};
    try { ['gpus', 'models'].forEach(function (k) { localStorage.removeItem('g24c_' + k); }); } catch (e) {}
  }
  function refreshInBackground(key, apply) {
    if (fresh[key]) return;
    fresh[key] = true;
    api(key).then(function (data) { cachePut(key, data); apply(data); }).catch(function () { fresh[key] = false; });
  }
  async function ensureGpus() {
    if (!state.gpus) {
      var saved = cacheGet('gpus', 10 * 60000);
      if (saved) {
        state.gpus = prepGpus(saved);
        refreshInBackground('gpus', function (data) { state.gpus = prepGpus(data); });
      } else {
        var data = await api('gpus');
        cachePut('gpus', data); fresh.gpus = true;
        state.gpus = prepGpus(data);
      }
    }
    return state.gpus;
  }
  async function ensureModels() {
    if (!state.models) {
      var saved = cacheGet('models', 12 * 3600000);
      if (saved) {
        state.models = saved;
        refreshInBackground('models', function (data) { state.models = data; });
      } else {
        var data = await api('models');
        cachePut('models', data); fresh.models = true;
        state.models = data;
      }
    }
    return state.models;
  }

  /* Models Lab */
  var modelFilter = { cat: 'all', q: '', vram: '0', consent: 'all', sort: 'featured' };
  var mfOpen = false; // the filter panel starts collapsed so the models get the space
  function mfActive() { return (modelFilter.cat !== 'all' ? 1 : 0) + (modelFilter.vram !== '0' ? 1 : 0) + (modelFilter.consent !== 'all' ? 1 : 0); }
  function setMf(open) {
    mfOpen = !!open;
    var l = document.getElementById('g24-mlayout'); if (l) l.classList.toggle('mf-open', mfOpen);
    var b = document.getElementById('mf-toggle'); if (b) b.setAttribute('aria-expanded', String(mfOpen));
  }
  function mfBadge() {
    var n = mfActive(), el = document.getElementById('mf-badge');
    if (el) { el.textContent = n; el.hidden = !n; }
  }
  var MF_VRAM = [['0', 'Any GPU size'], ['8', 'Runs on 8 GB'], ['12', 'Runs on 12 GB'], ['16', 'Runs on 16 GB'], ['24', 'Runs on 24 GB']];
  var MF_CONSENT = [['all', 'All models'], ['no', 'No consent needed'], ['yes', 'Consent required']];
  var MF_SORT = [['featured', 'Sort: Popular first'], ['price', 'Sort: Lowest GPU price'], ['vram', 'Sort: Smallest GPU first'], ['name', 'Sort: Name A to Z']];
  var gpuFilter = { q: '', mem: '0', cloud: 'all', stock: 'all', sort: 'price', ids: [] };
  var GF_MEM = [['0', 'Any memory'], ['12', '12 GB or more'], ['16', '16 GB or more'], ['24', '24 GB or more'], ['48', '48 GB or more'], ['80', '80 GB or more']];
  var GF_CLOUD = [['all', 'Secure and Community'], ['secure', 'Secure cloud'], ['community', 'Community cloud']];
  var GF_STOCK = [['all', 'All GPUs'], ['yes', 'Available now']];
  var GF_SORT = [['price', 'Sort: Lowest price'], ['price-desc', 'Sort: Highest price'], ['mem', 'Sort: Most memory'], ['name', 'Sort: Name A to Z']];
  function marketFiltered() { return modelFilter.cat !== 'all' || modelFilter.q || modelFilter.vram !== '0' || modelFilter.consent !== 'all' || modelFilter.sort !== 'featured'; }

  function modelFrom(m) {
    var g = state.gpus ? cheapestFit(state.gpus, m) : null;
    if (!g && state.gpus) {
      var fits = state.gpus.filter(function (x) { return gpuFits(x, m) && (x.secure_kobo || x.community_kobo); })
        .sort(function (x, y) { return (x.secure_kobo || x.community_kobo) - (y.secure_kobo || y.community_kobo); });
      g = fits[0] || null;
    }
    return g ? (g.secure_kobo || g.community_kobo) : null;
  }

  function isOpenSource(m) { return /apache|mit\b|bsd|gpl|mpl/i.test(m.license || ''); }
  function openBadge(m) {
    return '<span class="g24-osbadge' + (isOpenSource(m) ? '' : ' w') + '" title="Licence: ' + esc(m.license || '') + '">' + ico('code') + (isOpenSource(m) ? 'Open source' : 'Open weights') + '</span>';
  }
  function modelCard(m, cats) {
    var ready = !!m.image;
    var icon = CAT_ICON[m.category] || 'code';
    var from = modelFrom(m);
    return '<article class="g24-card g24-model g24-mcard g24-mcard-photo lift" data-model="' + esc(m.id) + '" data-bg="' + esc(C.assetsUrl + 'img/models/card/' + (m.photo || m.id) + '.webp?v=1') + '"' + photoHue(m) + '>' +
      '<span class="g24-mcard-bg" aria-hidden="true"></span>' +
      '<div class="g24-mcard-top"><div class="g24-model-ico">' + ico(icon) + '</div>' +
        '<div class="g24-mcard-title"><h3><a class="g24-model-link" href="#/market/' + esc(m.id) + '">' + esc(m.name) + '</a></h3>' +
        '<span class="g24-mcard-cat">' + esc(cats[m.category] || m.category) + '</span></div>' +
        (m.featured ? '<span class="g24-mcard-star" title="Popular">' + ico('spark') + '</span>' : '') + '</div>' +
      '<p class="g24-summary">' + esc(m.summary) + '</p>' +
      '<div class="g24-chips">' + openBadge(m) + m.tags.slice(0, 2).map(function (t) { return '<span class="g24-chip">' + esc(t) + '</span>'; }).join('') +
        (m.consent_required ? '<span class="g24-chip g24-chip-warn">Consent required</span>' : '') + '</div>' +
      '<div class="g24-mcard-meta"><div><span>GPU memory</span><b>' + m.min_vram_gb + ' GB+</b></div>' +
        '<div><span>GPU from</span><b>' + (from ? hourly(from) : '—') + '</b></div>' +
        '<div><span>Install</span><b class="ok-text">Free</b></div></div>' +
      '<div class="g24-mcard-foot">' +
        '<a class="g24-btn ghost sm" href="#/market/' + esc(m.id) + '">' + ico('book') + 'Read more</a>' +
        '<button class="g24-btn sm" type="button" data-action="deploy-model" data-id="' + esc(m.id) + '"' + (ready ? '' : ' disabled title="Admin has not added the Docker image yet"') + '>' + ico('rocket') + 'Deploy</button>' +
      '</div>' +
    '</article>';
  }

  /* Models that share a photo get a small, steady colour shift so neighbouring cards look different. */
  function photoHue(m) {
    if (!m.photo) return '';
    var h = 0; for (var i = 0; i < m.id.length; i++) h = (h * 31 + m.id.charCodeAt(i)) % 360;
    return ' style="--hue:' + (h - 180) + 'deg"';
  }
  var marketPage = 1;
  function marketPer() { return 20; }
  function marketPager(pages, total, per) {
    if (pages <= 1) return '';
    var nums = [];
    for (var i = 1; i <= pages; i++) {
      if (i === 1 || i === pages || Math.abs(i - marketPage) <= 1) nums.push(i);
      else if (nums[nums.length - 1] !== 0) nums.push(0);
    }
    var from = (marketPage - 1) * per + 1, to = Math.min(total, marketPage * per);
    return '<nav class="g24-pager" aria-label="Model pages"><button type="button" data-action="mk-page" data-p="' + (marketPage - 1) + '"' + (marketPage === 1 ? ' disabled' : '') + ' aria-label="Previous page">' + ico('chevron', 'flip') + '</button>' +
      nums.map(function (n) { return n ? '<button type="button" data-action="mk-page" data-p="' + n + '"' + (n === marketPage ? ' class="on" aria-current="page"' : '') + '>' + n + '</button>' : '<span>…</span>'; }).join('') +
      '<button type="button" data-action="mk-page" data-p="' + (marketPage + 1) + '"' + (marketPage === pages ? ' disabled' : '') + ' aria-label="Next page">' + ico('chevron') + '</button>' +
      '<small>' + from + '–' + to + ' of ' + total + '</small></nav>';
  }
  function marketGrid(models, cats) {
    if (!models.length) return emptyState('No models match', 'Try another search, or clear the filters to see every model.', '<button class="g24-btn ghost" type="button" data-action="mf-clear">Clear filters</button>');
    var per = marketPer(), pages = Math.max(1, Math.ceil(models.length / per));
    if (marketPage > pages) marketPage = pages;
    var slice = models.slice((marketPage - 1) * per, marketPage * per);
    return '<div class="g24-mgrid g24-models" id="g24-model-grid">' + slice.map(function (m) { return modelCard(m, cats); }).join('') + '</div>' + marketPager(pages, models.length, per);
  }

  function mfGroup(key, opts) {
    return '<div class="g24-seg" role="group">' + opts.map(function (o) {
      return '<button type="button" class="g24-seg-btn" data-action="mf-set" data-key="' + key + '" data-val="' + o[0] + '" aria-pressed="' + (String(modelFilter[key]) === o[0]) + '">' + o[1] + '</button>';
    }).join('') + '</div>';
  }
  function marketChips(cats) {
    var chips = [];
    if (modelFilter.cat !== 'all') chips.push(['cat', 'all', cats[modelFilter.cat] || modelFilter.cat]);
    if (modelFilter.vram !== '0') chips.push(['vram', '0', 'Runs on ' + modelFilter.vram + ' GB']);
    if (modelFilter.consent !== 'all') chips.push(['consent', 'all', modelFilter.consent === 'no' ? 'No consent needed' : 'Consent required']);
    if (modelFilter.q) chips.push(['q', '', '"' + modelFilter.q + '"']);
    return chips.map(function (c) {
      return '<button type="button" class="g24-fchip" data-action="mf-set" data-key="' + c[0] + '" data-val="' + c[1] + '" aria-label="Remove filter ' + esc(c[2]) + '">' + esc(c[2]) + ' <span aria-hidden="true">✕</span></button>';
    }).join('');
  }

  async function viewMarket() {
    if (marketKind === 'serverless' && C.loggedIn) return viewMarketServerless();
    var data = await ensureModels();
    try { await ensureGpus(); } catch (e) { /* prices are optional on this page */ }
    var models = data.models || [];
    var cats = data.categories || {};
    // EdenLive 5B Live Camera always leads the popular models
    var FIRST = ['edenlive-5b-live'];
    var featured = models.filter(function (m) { return m.featured || FIRST.indexOf(m.id) >= 0; }).sort(function (a, b) {
      var ia = FIRST.indexOf(a.id), ib = FIRST.indexOf(b.id);
      return (ia < 0 ? 99 : ia) - (ib < 0 ? 99 : ib);
    });
    var counts = {};
    models.forEach(function (m) { counts[m.category] = (counts[m.category] || 0) + 1; });
    var catList = [['all', 'All models', 'grid', models.length]].concat(Object.keys(cats).filter(function (k) { return counts[k]; }).map(function (k) { return [k, cats[k], CAT_ICON[k] || 'code', counts[k]]; }));

    return '<div class="g24-enter g24-market">' +
      adSlider(true) +
      '<section class="g24-mhero g24-mhero-slim">' +
        '<div class="g24-mhero-row"><div><span class="g24-eyebrow">' + ico('spark') + ' Models Lab · Open source</span>' +
        '<h2>Deploy open-source AI models in one click</h2></div></div>' + (C.loggedIn ? marketKindSeg() : '') +
        '<div class="g24-msearch">' + ico('search') + '<input type="search" id="g24-model-search" placeholder="Search ' + models.length + ' models, for example video, voice clone or Flux" aria-label="Search models" value="' + esc(modelFilter.q) + '"></div>' +
        '<div class="g24-mstats"><span><b data-count="' + models.length + '" data-fmt="int">' + models.length + '</b> models</span><span><b>' + catList.length + '</b> categories</span><span><b>₦0</b> licence fees</span><span><b>1-click</b> deploy</span></div>' +
      '</section>' +
      '<div class="g24-mlayout' + (mfOpen ? ' mf-open' : '') + '" id="g24-mlayout">' +
        '<aside class="g24-mside" id="g24-mside">' +
          '<div class="g24-mside-head"><h3>Filters</h3><button type="button" class="g24-link-btn" data-action="mf-clear">Clear all</button>' +
            '<button type="button" class="g24-mside-x" data-action="mf-toggle" aria-label="Hide filters" title="Hide filters">' + ico('chevron') + '</button></div>' +
          '<div class="g24-mside-block"><h4>Category</h4><div class="g24-mcats">' + catList.map(function (c) {
            return '<button type="button" class="g24-mcat g24-cat-btn" data-action="cat" data-cat="' + esc(c[0]) + '" aria-pressed="' + (modelFilter.cat === c[0]) + '">' + ico(c[2]) + '<span>' + esc(c[1]) + '</span><em>' + c[3] + '</em></button>';
          }).join('') + '</div></div>' +
          '<div class="g24-mside-block"><h4>Runs on a GPU with</h4>' + mfGroup('vram', [['0', 'Any'], ['8', '8 GB'], ['12', '12 GB'], ['16', '16 GB'], ['24', '24 GB']]) + '</div>' +
          '<div class="g24-mside-block"><h4>Consent</h4>' + mfGroup('consent', [['all', 'All'], ['no', 'Not needed'], ['yes', 'Required']]) + '</div>' +
        '</aside>' +
        '<div class="g24-mmain">' +
          '<div class="g24-mbar"><button type="button" class="g24-btn ghost sm g24-mfilter-toggle" id="mf-toggle" data-action="mf-toggle" aria-controls="g24-mside" aria-expanded="' + mfOpen + '">' + ico('list') + '<span>Filters</span><em class="g24-mf-badge" id="mf-badge"' + (mfActive() ? '' : ' hidden') + '>' + mfActive() + '</em>' + ico('chevron', 'g24-mf-chev') + '</button>' +
            '<span class="g24-mcount" id="mf-count"></span><div class="g24-fchips" id="mf-chips"></div>' +
            '<select class="g24-select g24-filter" id="mf-sort" aria-label="Sort models">' + MF_SORT.map(function (o) { return '<option value="' + o[0] + '"' + (modelFilter.sort === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></div>' +
          (featured.length ? '<div id="g24-featured"' + (marketFiltered() ? ' hidden' : '') + '><h3 class="g24-section">' + ico('spark') + ' Popular right now</h3><div class="g24-mgrid">' + featured.slice(0, 6).map(function (m) { return modelCard(m, cats); }).join('') + '</div><h3 class="g24-section">All models</h3></div>' : '') +
          '<div id="g24-model-list">' + marketGrid(filterModels(models), cats) + '</div>' +
        '</div>' +
      '</div>' +
      '<div class="g24-policy">' + ico('shieldcheck') + '<div><b>Responsible use.</b> Models marked "Consent required" (face swap, voice cloning, lip sync) may only be used with the consent of everyone whose face or voice is involved. Label synthetic media and follow local law. Misuse leads to suspension.</div></div>' +
    '</div>';
  }

  function filterModels(models) {
    var q = modelFilter.q.toLowerCase().trim();
    var words = q ? q.split(/\s+/) : [];
    return models.filter(function (m) {
      if (modelFilter.cat !== 'all' && m.category !== modelFilter.cat) return false;
      if (modelFilter.vram !== '0' && m.min_vram_gb > Number(modelFilter.vram)) return false;
      if (modelFilter.consent === 'no' && m.consent_required) return false;
      if (modelFilter.consent === 'yes' && !m.consent_required) return false;
      if (!words.length) return true;
      var hay = (m.name + ' ' + m.summary + ' ' + m.tags.join(' ') + ' ' + (m.about || '') + ' ' + (m.uses || []).join(' ')).toLowerCase();
      return words.every(function (w) { return hay.indexOf(w) > -1; });
    }).sort(function (a, b) {
      if (modelFilter.sort === 'name') return a.name.localeCompare(b.name);
      if (modelFilter.sort === 'vram') return a.min_vram_gb - b.min_vram_gb || a.name.localeCompare(b.name);
      if (modelFilter.sort === 'price') return (modelFrom(a) || 1e12) - (modelFrom(b) || 1e12);
      return (b.id === 'edenlive-5b-live' ? 1 : 0) - (a.id === 'edenlive-5b-live' ? 1 : 0) || (b.featured ? 1 : 0) - (a.featured ? 1 : 0);
    });
  }

  /* Each model card shows its own photo; photos load as the cards come into view. */
  var cardObs = null;
  function cardPhotos() {
    var cards = document.querySelectorAll('.g24-mcard-photo[data-bg]:not(.bg-on)');
    function show(el) {
      var url = el.getAttribute('data-bg');
      var img = new Image();
      img.onload = function () { el.querySelector('.g24-mcard-bg').style.backgroundImage = 'url("' + url + '")'; el.classList.add('bg-ready'); };
      img.src = url;
      el.classList.add('bg-on');
    }
    if (!('IntersectionObserver' in window)) { Array.prototype.forEach.call(cards, show); return; }
    if (!cardObs) cardObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) { cardObs.unobserve(e.target); show(e.target); } });
    }, { rootMargin: '400px 0px' });
    Array.prototype.forEach.call(cards, function (el) { cardObs.observe(el); });
  }

  function refreshMarket(keepPage) {
    if (!state.models) return;
    if (keepPage !== true) marketPage = 1;
    var cats = state.models.categories || {};
    var list = document.getElementById('g24-model-list');
    var found = filterModels(state.models.models);
    if (list) {
      list.innerHTML = marketGrid(found, cats);
    }
    cardPhotos();
    var feat = document.getElementById('g24-featured');
    if (feat) feat.hidden = !!marketFiltered();
    mfBadge();
    var cnt = document.getElementById('mf-count');
    if (cnt) cnt.textContent = found.length + (found.length === 1 ? ' model' : ' models');
    var chips = document.getElementById('mf-chips');
    if (chips) chips.innerHTML = marketChips(cats);
    document.querySelectorAll('.g24-cat-btn').forEach(function (b) {
      b.setAttribute('aria-pressed', String(b.dataset.cat === modelFilter.cat));
    });
    document.querySelectorAll('.g24-seg-btn[data-action="mf-set"]').forEach(function (b) {
      b.setAttribute('aria-pressed', String(String(modelFilter[b.dataset.key]) === b.dataset.val));
    });
  }

  function openDeployModel(id) {
    var m = (state.models && state.models.models || []).find(function (x) { return x.id === id; });
    if (!m) return toast('Model not found', 'err');
    ensureGpus().then(function (gpus) {
      var opts = gpus.map(function (g) {
        var fits = g.memory_gb >= m.min_vram_gb;
        return '<option value="' + esc(g.id) + '" data-secure="' + (g.secure_kobo || 0) + '" data-community="' + (g.community_kobo || 0) + '">' +
          esc(g.name) + ' · ' + g.memory_gb + ' GB' + (fits ? '' : ' (below recommended)') + '</option>';
      }).join('');
      openModal({
        title: 'Deploy ' + m.name,
        wide: true,
        submit: 'Deploy model',
        body:
          '<div class="g24-deploy-head">' + ico(CAT_ICON[m.category] || 'code') + '<div><b>' + esc(m.name) + '</b><div class="g24-muted">' + esc(m.summary) + '</div></div></div>' +
          '<div class="g24-form-grid">' +
            '<div class="g24-field"><label for="dm-gpu">GPU</label><select class="g24-select" id="dm-gpu" name="gpu_id">' + opts + '</select></div>' +
            '<div class="g24-field"><label for="dm-count">GPUs</label><input class="g24-input" id="dm-count" name="gpu_count" type="number" min="1" max="8" value="1"></div>' +
          '</div>' +
          '<div class="g24-form-grid">' +
            '<div class="g24-field"><label for="dm-name">Pod name</label><input class="g24-input" id="dm-name" name="name" maxlength="64" value="' + esc(m.id) + '"></div>' +
            '<div class="g24-field"><span class="g24-label">Cloud</span><div class="g24-seg-row">' +
              '<label><input type="radio" name="cloud_type" value="SECURE" checked> Secure</label>' +
              '<label><input type="radio" name="cloud_type" value="COMMUNITY"> Community</label></div></div>' +
          '</div>' +
          '<div class="g24-estimate-inline"><span>Hourly rate</span><b id="dm-rate">—</b><span>Covered for</span><b id="dm-hours">—</b></div>' +
          (m.consent_required ? '<label class="g24-consent"><input type="checkbox" name="consent" required> <span>I have consent from everyone whose face, voice or likeness this model uses, I will label synthetic media, and I accept the acceptable-use policy.</span></label>' : '') +
          '<p class="g24-hint">Ports opened: ' + esc(m.ports.join(', ')) + '. Billing starts when the pod is running.</p>',
        after: function (form) {
          var update = function () {
            var sel = form.gpu_id;
            var opt = sel.options[sel.selectedIndex];
            var cloud = form.querySelector('input[name="cloud_type"]:checked').value;
            var unit = Number(cloud === 'COMMUNITY' ? opt.dataset.community : opt.dataset.secure);
            var count = Math.max(1, Math.min(8, parseInt(form.gpu_count.value, 10) || 1));
            var rate = unit * count;
            document.getElementById('dm-rate').textContent = rate ? hourly(rate) : 'Unavailable for this cloud';
            document.getElementById('dm-hours').textContent = rate ? (Math.floor(state.me.balance_kobo / rate) + ' h') : '—';
            var btn = document.getElementById('g24-modal-submit');
            if (btn) btn.disabled = !rate || state.me.balance_kobo < rate;
          };
          form.addEventListener('change', update);
          form.addEventListener('input', update);
          update();
        },
        onSubmit: function (fd) {
          if (m.consent_required && !fd.get('consent')) throw new Error('Please confirm the consent and acceptable-use terms.');
          var body = {
            gpu_id: fd.get('gpu_id'),
            gpu_count: parseInt(fd.get('gpu_count'), 10) || 1,
            cloud_type: fd.get('cloud_type'),
            image: m.image,
            name: (fd.get('name') || m.id).trim(),
            ports: m.ports,
            consent: !!fd.get('consent'),
          };
          return api('pods', { method: 'POST', body: body }).then(function (pod) {
            toast(m.name + ' is launching');
            state.me = null;
            go('pods/' + pod.id);
          });
        },
      });
    });
  }

  /* Catalogue, deploy, pods */

  function gpuPrice(g) {
    var c = gpuFilter.cloud;
    var list = [c !== 'community' ? g.secure_kobo : null, c !== 'secure' ? g.community_kobo : null].filter(Boolean);
    return list.length ? Math.min.apply(null, list) : null;
  }
  function filterGpus(gpus) {
    var q = gpuFilter.q.toLowerCase().trim();
    return gpus.filter(function (g) {
      if (q && (g.name + ' ' + g.id + ' ' + g.memory_gb + 'gb').toLowerCase().indexOf(q) < 0) return false;
      if (gpuFilter.ids.length && gpuFilter.ids.indexOf(g.id) < 0) return false;
      if (g.memory_gb < Number(gpuFilter.mem)) return false;
      if (gpuFilter.stock === 'yes' && g.unavailable) return false;
      return gpuPrice(g) !== null;
    }).sort(function (a, b) {
      if (gpuFilter.sort === 'name') return a.name.localeCompare(b.name);
      if (gpuFilter.sort === 'mem') return b.memory_gb - a.memory_gb || gpuPrice(a) - gpuPrice(b);
      return gpuFilter.sort === 'price-desc' ? gpuPrice(b) - gpuPrice(a) : gpuPrice(a) - gpuPrice(b);
    });
  }
  var gpuPage = 1;
  function pagerHtml(action, page, pages, total, per, label) {
    if (pages <= 1) return '';
    var nums = [];
    for (var i = 1; i <= pages; i++) {
      if (i === 1 || i === pages || Math.abs(i - page) <= 1) nums.push(i);
      else if (nums[nums.length - 1] !== 0) nums.push(0);
    }
    return '<nav class="g24-pager" aria-label="' + label + '"><button type="button" data-action="' + action + '" data-p="' + (page - 1) + '"' + (page === 1 ? ' disabled' : '') + ' aria-label="Previous page">' + ico('chevron', 'flip') + '</button>' +
      nums.map(function (n) { return n ? '<button type="button" data-action="' + action + '" data-p="' + n + '"' + (n === page ? ' class="on" aria-current="page"' : '') + '>' + n + '</button>' : '<span>…</span>'; }).join('') +
      '<button type="button" data-action="' + action + '" data-p="' + (page + 1) + '"' + (page === pages ? ' disabled' : '') + ' aria-label="Next page">' + ico('chevron') + '</button>' +
      '<small>' + ((page - 1) * per + 1) + '–' + Math.min(total, page * per) + ' of ' + total + '</small></nav>';
  }
  /* Product-style render of each GPU, drawn by form factor, used as the card background on Rent GPU. */
  var gpN = 0;
  function gpuKind(n) {
    if (/MI3\d\d/i.test(n)) return 'oam';
    if (/SXM|^B200|^B300$/i.test(n)) return 'sxm';
    if (/RTX (20|30|40|50)\d\d/i.test(n) && !/Ada/i.test(n)) return 'consumer';
    if (/PCIe|NVL|^A40\b|L40|^L4\b|B300 PC|MIG|SE\b|Server/i.test(n)) return n === 'L4' || /^L4\b/.test(n) ? 'lp' : 'passive';
    return 'blower';
  }
  function gpuPic(g) {
    var n = String(g.name || '').replace(' (no capacity now)', '').replace(/^(NVIDIA|AMD)\s+/i, '');
    var k = gpuKind(n), u = 'gp' + (++gpN), mem = (g.memory_gb || '') + 'GB', s = '';
    var amd = /MI3/i.test(n), lbl = esc(n.toUpperCase());
    var defs = '<defs>' +
      '<linearGradient id="' + u + 'm" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f4f5f8"/><stop offset=".45" stop-color="#a9adb8"/><stop offset=".55" stop-color="#7d828e"/><stop offset="1" stop-color="#d9dce3"/></linearGradient>' +
      '<linearGradient id="' + u + 'd" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3a3d46"/><stop offset=".5" stop-color="#16171c"/><stop offset="1" stop-color="#26282f"/></linearGradient>' +
      '<linearGradient id="' + u + 'g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f3dc97"/><stop offset=".5" stop-color="#b8903f"/><stop offset="1" stop-color="#e9c878"/></linearGradient>' +
      '<radialGradient id="' + u + 'f" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#30333c"/><stop offset=".8" stop-color="#0c0d10"/><stop offset="1" stop-color="#000"/></radialGradient>' +
      '<linearGradient id="' + u + 'c" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5b6070"/><stop offset=".35" stop-color="#14161c"/><stop offset=".6" stop-color="#2c3040"/><stop offset="1" stop-color="#0a0b0e"/></linearGradient>' +
      '<linearGradient id="' + u + 'p" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' + (amd ? '#3a1d1f' : '#163a24') + '"/><stop offset="1" stop-color="' + (amd ? '#170b0c' : '#0a1d12') + '"/></linearGradient>' +
      '</defs>';
    function fan(cx, cy, r, blades) {
      var b = '';
      for (var i = 0; i < blades; i++) b += '<path d="M0 ' + (-r * .22) + ' C ' + (r * .35) + ' ' + (-r * .45) + ' ' + (r * .55) + ' ' + (-r * .7) + ' ' + (r * .2) + ' ' + (-r * .92) + ' L ' + (-r * .05) + ' ' + (-r * .9) + ' C ' + (r * .2) + ' ' + (-r * .6) + ' ' + (r * .05) + ' ' + (-r * .4) + ' 0 ' + (-r * .22) + 'Z" transform="rotate(' + (i * 360 / blades) + ')" fill="#2a2d35" stroke="#454955" stroke-width=".6"/>';
      return '<g transform="translate(' + cx + ' ' + cy + ')"><circle r="' + (r + 4) + '" fill="#08090b" stroke="#50545f" stroke-width="1.5"/><circle r="' + r + '" fill="url(#' + u + 'f)"/><g class="gp-fan">' + b + '</g><circle r="' + (r * .24) + '" fill="#1b1d23" stroke="#5c606b"/></g>';
    }
    function bracket(x, y, h) {
      var v = ''; for (var i = 0; i < 6; i++) v += '<rect x="' + (x + 4) + '" y="' + (y + 14 + i * (h - 28) / 6) + '" width="6" height="' + ((h - 28) / 6 - 4) + '" rx="2" fill="#2a2d33"/>';
      return '<rect x="' + x + '" y="' + (y - 6) + '" width="14" height="' + (h + 12) + '" rx="2" fill="url(#' + u + 'm)"/>' + v;
    }
    function fingers(x, y, w) { var f = '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="9" fill="#1d4a2c"/>'; for (var i = 0; i < w / 4.5 - 1; i++) f += '<rect x="' + (x + 2 + i * 4.5) + '" y="' + (y + 1) + '" width="2.6" height="8" fill="url(#' + u + 'g)"/>'; return f; }
    if (k === 'consumer') {
      var gen = (n.match(/RTX (\d\d)/) || [])[1] || '40';
      var frame = gen === '30' ? '#2b2d33' : 'url(#' + u + 'm)', body = 'url(#' + u + 'd)';
      s = bracket(14, 40, 120) + fingers(80, 162, 120) +
        '<rect x="26" y="30" width="360" height="136" rx="14" fill="' + frame + '"/>' +
        '<rect x="32" y="36" width="348" height="124" rx="10" fill="' + body + '"/>' +
        (gen === '30' ? '<path d="M32 36 L206 98 L380 36 M32 160 L206 98 L380 160" stroke="#8d929e" stroke-width="5" fill="none" opacity=".85"/>' : '') +
        (gen === '50' ? '<rect x="160" y="36" width="92" height="124" fill="#0d0e12"/><path d="M168 46h76M168 58h76M168 70h76M168 82h76M168 94h76M168 106h76M168 118h76M168 130h76M168 142h76" stroke="#2f323b" stroke-width="3"/>' : '') +
        fan(gen === '50' ? 96 : 112, 98, 50, 9) + fan(gen === '50' ? 316 : 300, 98, 50, 9) +
        '<text x="206" y="182" text-anchor="middle" font-family="Inter,Arial" font-weight="800" font-size="11" letter-spacing="3" fill="#cfd3db">GEFORCE RTX</text>';
    } else if (k === 'blower') {
      var acc = /PRO/i.test(n) ? '#9fb4ff' : /Ada/i.test(n) ? '#7d7f88' : '#d4b05e';
      s = bracket(14, 46, 108) + fingers(70, 160, 120) +
        '<rect x="26" y="38" width="362" height="122" rx="10" fill="url(#' + u + 'd)" stroke="#43464f"/>' +
        '<path d="M40 52 H270 L250 146 H40 Z" fill="#1a1b20" stroke="#383b44"/>' +
        '<path d="M40 99 H258" stroke="' + acc + '" stroke-width="3"/><path d="M40 99 H258" stroke="' + acc + '" stroke-width="10" opacity=".15"/>' +
        fan(322, 99, 42, 30) +
        '<text x="52" y="84" font-family="Inter,Arial" font-weight="800" font-size="15" letter-spacing="1.5" fill="#e6e8ee">' + lbl + '</text>' +
        '<text x="52" y="128" font-family="Inter,Arial" font-weight="600" font-size="11" letter-spacing="2" fill="' + acc + '">' + mem + ' · WORKSTATION</text>';
    } else if (k === 'passive' || k === 'lp') {
      var lp = k === 'lp', w = lp ? 220 : 362, gold = /A100|H100|H200|B300/.test(n), dark = /L40|A40|MIG|PRO|SE\b/.test(n);
      var skin = gold ? 'url(#' + u + 'g)' : dark ? 'url(#' + u + 'd)' : 'url(#' + u + 'm)', fins = '';
      for (var i = 0; i < (w - 70) / 7; i++) fins += '<rect x="' + (60 + i * 7) + '" y="' + (lp ? 66 : 48) + '" width="3" height="' + (lp ? 72 : 102) + '" rx="1" fill="' + (gold ? '#7a5d22' : dark ? '#30333c' : '#686d78') + '" opacity=".75"/>';
      s = bracket(14, lp ? 60 : 44, lp ? 84 : 112) + fingers(70, lp ? 150 : 162, lp ? 100 : 120) +
        '<rect x="26" y="' + (lp ? 56 : 36) + '" width="' + w + '" height="' + (lp ? 94 : 126) + '" rx="8" fill="' + skin + '" stroke="rgba(255,255,255,.25)"/>' + fins +
        '<rect x="' + (w - 150) + '" y="' + (lp ? 100 : 86) + '" width="' + (lp ? 120 : 160) + '" height="26" rx="4" fill="rgba(0,0,0,.72)"/>' +
        '<text x="' + (w - 140) + '" y="' + (lp ? 118 : 104) + '" font-family="Inter,Arial" font-weight="800" font-size="' + (lp ? 11 : 13) + '" letter-spacing="1.5" fill="' + (gold ? '#f3dc97' : '#e6e8ee') + '">' + lbl + '</text>' +
        '<text x="' + (w - 140) + '" y="' + (lp ? 140 : 140) + '" font-family="Inter,Arial" font-weight="700" font-size="10" letter-spacing="2" fill="' + (gold ? '#3a2a08' : '#b8bcc6') + '">' + mem + ' · DATA CENTER</text>';
    } else {
      var oam = k === 'oam', two = /B200|B300/.test(n), dies = '', hbm = '', caps = '';
      var bx = 60, by = 12, bw = 300, bh = 176;
      for (var c = 0; c < 70; c++) caps += '<rect x="' + (bx + 10 + (c * 37) % (bw - 20)) + '" y="' + (by + 8 + ((c * 53) % 6) * 2 + (c % 2 ? bh - 26 : 0)) + '" width="4" height="2.4" fill="#b98a3c" opacity=".8"/>';
      if (oam) {
        dies = '<rect x="140" y="52" width="140" height="96" rx="6" fill="#0b0b0e" stroke="#6b6f7a"/>';
        for (var r = 0; r < 2; r++) for (var q = 0; q < 4; q++) dies += '<rect x="' + (148 + q * 33) + '" y="' + (60 + r * 44) + '" width="28" height="38" rx="2" fill="url(#' + u + 'c)"/>';
        for (var h = 0; h < 4; h++) hbm += '<rect x="112" y="' + (56 + h * 23) + '" width="22" height="19" rx="2" fill="#1a1c22" stroke="#555a66"/><rect x="286" y="' + (56 + h * 23) + '" width="22" height="19" rx="2" fill="#1a1c22" stroke="#555a66"/>';
      } else if (two) {
        dies = '<rect x="118" y="54" width="184" height="92" rx="6" fill="#0b0b0e" stroke="#6b6f7a"/><rect x="128" y="64" width="78" height="72" rx="3" fill="url(#' + u + 'c)"/><rect x="214" y="64" width="78" height="72" rx="3" fill="url(#' + u + 'c)"/>';
        for (var h2 = 0; h2 < 4; h2++) hbm += '<rect x="' + (126 + h2 * 42) + '" y="34" width="36" height="16" rx="2" fill="#1a1c22" stroke="#555a66"/><rect x="' + (126 + h2 * 42) + '" y="150" width="36" height="16" rx="2" fill="#1a1c22" stroke="#555a66"/>';
      } else {
        var stacks = /V100/.test(n) ? 2 : 3;
        dies = '<rect x="150" y="50" width="120" height="100" rx="6" fill="#0b0b0e" stroke="#6b6f7a"/><rect x="166" y="58" width="88" height="84" rx="3" fill="url(#' + u + 'c)"/>';
        for (var h3 = 0; h3 < stacks; h3++) { var yy = 58 + h3 * (84 / stacks); hbm += '<rect x="124" y="' + yy + '" width="22" height="' + (84 / stacks - 5) + '" rx="2" fill="#1a1c22" stroke="#555a66"/><rect x="274" y="' + yy + '" width="22" height="' + (84 / stacks - 5) + '" rx="2" fill="#1a1c22" stroke="#555a66"/>'; }
      }
      s = '<rect x="' + bx + '" y="' + by + '" width="' + bw + '" height="' + bh + '" rx="8" fill="url(#' + u + 'p)" stroke="' + (amd ? '#7a2a2e' : '#2f6b45') + '"/>' +
        '<path d="M' + (bx + 14) + ' ' + (by + 30) + ' H' + (bx + 46) + ' V' + (by + 150) + ' M' + (bx + bw - 14) + ' ' + (by + 40) + ' H' + (bx + bw - 46) + ' V' + (by + 140) + '" stroke="' + (amd ? '#5a2226' : '#24553a') + '" stroke-width="2" fill="none"/>' +
        caps + '<rect x="' + (bx + 6) + '" y="' + (by + 6) + '" width="8" height="8" rx="4" fill="#d8dbe2"/><rect x="' + (bx + bw - 14) + '" y="' + (by + 6) + '" width="8" height="8" rx="4" fill="#d8dbe2"/>' +
        '<rect x="' + (bx + 6) + '" y="' + (by + bh - 14) + '" width="8" height="8" rx="4" fill="#d8dbe2"/><rect x="' + (bx + bw - 14) + '" y="' + (by + bh - 14) + '" width="8" height="8" rx="4" fill="#d8dbe2"/>' +
        hbm + dies +
        '<text x="210" y="' + (two ? 26 : 30) + '" text-anchor="middle" font-family="Inter,Arial" font-weight="800" font-size="11" letter-spacing="2.5" fill="' + (amd ? '#ff9a9a' : '#bfe6a0') + '">' + lbl + '</text>' +
        '<text x="210" y="' + (two ? 182 : 176) + '" text-anchor="middle" font-family="Inter,Arial" font-weight="700" font-size="9.5" letter-spacing="2" fill="#c8ccd4" opacity=".8">' + mem + ' HBM · ' + (oam ? 'OAM MODULE' : 'SXM MODULE') + '</text>';
    }
    return '<svg class="g24-gpic-svg k-' + k + '" viewBox="0 0 420 200" aria-hidden="true">' + defs + s + '</svg>';
  }
  function catalogGrid(gpus) {
    if (!gpus.length) return emptyState('No GPUs match', 'Try a different search or clear the filters.', '<button class="g24-btn ghost" type="button" data-action="gf-clear">Clear filters</button>');
    var per = 20, pages = Math.max(1, Math.ceil(gpus.length / per)), total = gpus.length;
    if (gpuPage > pages) gpuPage = pages;
    gpus = gpus.slice((gpuPage - 1) * per, gpuPage * per);
    return '<div class="g24-grid cards g24-gpu-grid">' + gpus.map(function (g, i) {
      var cta = C.loggedIn ? '<a class="g24-btn" href="#/deploy?gpu=' + encodeURIComponent(g.id) + '">' + ico('rocket') + 'Deploy</a>' : '<a class="g24-btn" href="' + esc(C.loginUrl) + '">Sign in to deploy</a>';
      var name = g.name.replace(' (no capacity now)', ''), tier = g.memory_gb >= 80 ? 'Flagship' : g.memory_gb >= 40 ? 'Pro' : g.memory_gb >= 24 ? 'Performance' : 'Starter';
      var best = Math.min(g.secure_kobo || Infinity, g.community_kobo || Infinity);
      return '<div class="g24-card lift g24-gpu-card g24-fcard g24-gpic" style="--i:' + (i % 20) + '"><div class="g24-gpic-bg">' + gpuPic(g) + '</div><div class="g24-fcard-top"><span class="g24-fcard-ico">' + ico('cpu') + '</span>' +
        '<div class="grow"><h3>' + esc(name) + '</h3><div class="g24-muted">' + g.memory_gb + ' GB VRAM · ' + tier + '</div></div>' +
        '</div><div class="g24-fcard-price"><small>From</small><b>' + (isFinite(best) ? naira(best) : '—') + '</b><span>per hour</span>' +
        (g.unavailable ? '<span class="g24-pill warn">No capacity</span>' : '<span class="g24-pill ok">Available</span>') + '</div>' +
        '<div class="g24-price-grid"><div><span class="g24-muted">Secure cloud</span><b>' + (g.secure_kobo ? hourly(g.secure_kobo) : '—') + '</b></div>' +
        '<div><span class="g24-muted">Community</span><b>' + (g.community_kobo ? hourly(g.community_kobo) : '—') + '</b></div></div>' + cta + '</div>';
    }).join('') + '</div>' + pagerHtml('gpu-page', gpuPage, pages, total, per, 'GPU pages');
  }
  function refreshCatalog(keepPage) {
    var list = document.getElementById('g24-gpu-list');
    if (!list || !state.gpus) return;
    if (keepPage !== true) gpuPage = 1;
    var found = filterGpus(state.gpus);
    list.innerHTML = catalogGrid(found);
    var cnt = document.getElementById('gf-count');
    if (cnt) cnt.textContent = found.length + (found.length === 1 ? ' GPU' : ' GPUs');
  }
  /* The GPU list inside the filter bar: every GPU, grouped by whether it can be rented now. */
  function pickLabel() {
    var el = document.getElementById('gf-pick-label'), n = gpuFilter.ids.length;
    if (!el) return;
    var one = n === 1 && (state.gpus || []).filter(function (g) { return g.id === gpuFilter.ids[0]; })[0];
    el.textContent = !n ? 'All GPUs' : one ? one.name.replace(' (no capacity now)', '') : n + ' GPUs selected';
    var box = document.getElementById('gf-pick');
    if (box) box.classList.toggle('on', n > 0);
  }
  function gpuPicker(gpus) {
    var row = function (g) {
      var best = Math.min(g.secure_kobo || Infinity, g.community_kobo || Infinity);
      return '<label class="g24-gpick-row' + (g.unavailable ? ' off' : '') + '"><input type="checkbox" value="' + esc(g.id) + '"' + (gpuFilter.ids.indexOf(g.id) >= 0 ? ' checked' : '') + '>' +
        '<span class="grow"><b>' + esc(g.name.replace(' (no capacity now)', '')) + '</b><small>' + g.memory_gb + ' GB' + (isFinite(best) ? ' · from ' + hourly(best) : '') + '</small></span>' +
        '<i class="g24-gpick-dot" aria-hidden="true"></i></label>';
    };
    var by = function (a, b) { return a.name.localeCompare(b.name, undefined, { numeric: true }); };
    var yes = gpus.filter(function (g) { return !g.unavailable; }).sort(by), no = gpus.filter(function (g) { return g.unavailable; }).sort(by);
    return '<details class="g24-gpick" id="gf-pick"><summary class="g24-select g24-filter">' + ico('cpu') + '<span id="gf-pick-label">All GPUs</span></summary>' +
      '<div class="g24-gpick-pop"><div class="g24-gpick-head"><b>Choose GPUs</b><button type="button" class="g24-link" data-action="gf-pick-none">Show all</button></div>' +
      '<div class="g24-gpick-list">' +
      (yes.length ? '<div class="g24-gpick-group ok">Available now (' + yes.length + ')</div>' + yes.map(row).join('') : '') +
      (no.length ? '<div class="g24-gpick-group">Not available now (' + no.length + ')</div>' + no.map(row).join('') : '') +
      '</div></div></details>';
  }
  async function viewCatalog() {
    var gpus = await ensureGpus();
    var body = gpus.length
      ? '<div class="g24-toolbar"><div class="g24-search">' + ico('search') + '<input class="g24-input" type="search" id="gf-q" placeholder="Search GPUs, for example 4090 or A100" aria-label="Search GPUs" value="' + esc(gpuFilter.q) + '"></div>' +
        '<div class="g24-filters">' + gpuPicker(gpus) + '<select class="g24-select g24-filter" id="gf-mem" aria-label="GPU memory">' + GF_MEM.map(function (o) { return '<option value="' + o[0] + '"' + (String(gpuFilter.mem) === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>' + '<select class="g24-select g24-filter" id="gf-cloud" aria-label="Cloud">' + GF_CLOUD.map(function (o) { return '<option value="' + o[0] + '"' + (String(gpuFilter.cloud) === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>' + '<select class="g24-select g24-filter" id="gf-stock" aria-label="Availability">' + GF_STOCK.map(function (o) { return '<option value="' + o[0] + '"' + (String(gpuFilter.stock) === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>' + '<select class="g24-select g24-filter" id="gf-sort" aria-label="Sort">' + GF_SORT.map(function (o) { return '<option value="' + o[0] + '"' + (String(gpuFilter.sort) === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>' +
          '<button type="button" class="g24-btn ghost sm" data-action="gf-clear">Clear filters</button><span class="g24-muted g24-count" id="gf-count"></span></div></div>' +
        '<div id="g24-gpu-list">' + catalogGrid(filterGpus(gpus)) + '</div>'
      : emptyState('Catalogue unavailable', 'GPU pricing could not be loaded. Please try again shortly.');
    var priced = gpus.map(function (g) { return Math.min(g.secure_kobo || Infinity, g.community_kobo || Infinity); }).filter(isFinite);
    var hero = '<section class="g24-fleet-hero"><div class="g24-fleet-copy"><span class="g24-fleet-tag">' + ico('zap') + 'Rent GPU</span>' +
      '<h2>High-performance GPUs, ready in minutes</h2><p>Rent the exact GPU you need and pay by the hour in naira. Pause any time to stop GPU billing.</p>' +
      '<div class="g24-fleet-stats"><div><b>' + gpus.length + '</b><span>GPU types</span></div><div><b>' + (priced.length ? naira(Math.min.apply(null, priced)) : '—') + '</b><span>lowest price per hour</span></div>' +
      '<div><b>' + (gpus.length ? Math.max.apply(null, gpus.map(function (g) { return g.memory_gb || 0; })) + ' GB' : '—') + '</b><span>largest GPU memory</span></div></div>' +
      '<div class="g24-actions">' + (C.loggedIn ? '<a class="g24-btn" href="#/deploy">' + ico('rocket') + 'Deploy a GPU</a>' : '<a class="g24-btn" href="' + esc(C.loginUrl) + '">Sign in to deploy</a>') + '<a class="g24-btn ghost" href="#/market">' + ico('store') + 'Ready-made models</a></div></div>' +
      '<div class="g24-fleet-art">' + gpuArt('spin') + '</div></section>';
    return '<div class="g24-enter g24-fleet">' + hero + '<div class="g24-fleet-head"><h3>Choose a GPU to rent</h3><p class="g24-muted">Hourly prices in naira, platform fees included.</p></div>' + body + '</div>';
  }

  var dp = { mode: 'template', cloud: 'SECURE', gpu: '', image: '', all: false, vram: 0 };
  var DP_MODES = [['model', 'GPU24 model', 'spark', 'Ready-made models. One click, nothing to set up.'], ['template', 'Template', 'grid', 'A clean machine with PyTorch, Jupyter and SSH. Install what you like.'], ['custom', 'Custom image', 'code', 'Run your own Docker image with your own ports and variables.']];
  function dpGpuName(g) { return g.name.replace(' (no capacity now)', ''); }
  function dpPrice(g) { return dp.cloud === 'COMMUNITY' ? g.community_kobo : g.secure_kobo; }
  function dpGpus() {
    var list = (state.gpus || []).filter(function (g) { return dpPrice(g) && (!dp.vram || g.memory_gb >= dp.vram); }).sort(function (a, b) { return dpPrice(a) - dpPrice(b); });
    if (!list.some(function (g) { return g.id === dp.gpu; })) dp.gpu = (list.filter(function (g) { return !g.unavailable; })[0] || list[0] || {}).id || '';
    var shown = dp.all ? list : list.slice(0, 12);
    if (!dp.all && dp.gpu && !shown.some(function (g) { return g.id === dp.gpu; })) shown = shown.concat(list.filter(function (g) { return g.id === dp.gpu; }));
    return (shown.length ? '<div class="g24-pool-grid">' + shown.map(function (g) {
      return '<button type="button" class="g24-pool' + (g.unavailable ? ' dim' : '') + '" data-action="dp-gpu" data-id="' + esc(g.id) + '" aria-pressed="' + (g.id === dp.gpu) + '">' +
        '<i class="g24-pool-n">' + (g.id === dp.gpu ? '✓' : '') + '</i><strong>' + esc(dpGpuName(g).replace(/^NVIDIA\s+(GeForce\s+)?/i, '')) + '</strong><small>' + g.memory_gb + ' GB VRAM</small>' +
        '<b>' + hourly(dpPrice(g)) + '</b>' + (g.unavailable ? '<em>No capacity right now</em>' : '') + '</button>';
    }).join('') + '</div>' : emptyState('No GPU in this cloud', 'Switch cloud type or lower the memory filter.')) +
      (list.length > 12 ? '<button class="g24-btn ghost sm" type="button" data-action="dp-all" style="margin-top:12px">' + (dp.all ? 'Show fewer' : 'Show all ' + list.length + ' GPUs') + '</button>' : '');
  }
  function dpTemplates() {
    var imgs = (state.me.images || []);
    if (!dp.image || imgs.indexOf(dp.image) < 0) dp.image = imgs[0] || '';
    return '<div class="g24-pool-grid g24-tpl-grid">' + imgs.map(function (i) {
      var label = imageLabel(i), tag = label.indexOf(':') > -1 ? label.split(':').pop() : '';
      return '<button type="button" class="g24-pool" data-action="dp-image" data-image="' + esc(i) + '" aria-pressed="' + (i === dp.image) + '"><i class="g24-pool-n">' + (i === dp.image ? '✓' : '') + '</i>' +
        '<strong>' + esc(label.split(':')[0].split('/').pop()) + '</strong><small>' + esc(tag || 'latest') + '</small></button>';
    }).join('') + '</div>';
  }
  function dpModels() {
    var models = ((state.models && state.models.models) || []).filter(function (m) { return m.image; });
    var top = models.filter(function (m) { return m.featured; }).concat(models.filter(function (m) { return !m.featured; })).slice(0, 8);
    return '<div class="g24-hub-grid">' + top.map(function (m, i) {
      return '<a class="g24-hub-card" style="--i:' + i + '" href="#/market/' + encodeURIComponent(m.id) + '"><div class="g24-hub-top"><span class="g24-hub-ico">' + ico(CAT_ICON[m.category] || 'code') + '</span>' +
        '<div class="grow"><strong>' + esc(m.name) + '</strong><small>' + esc(((state.models.categories || {})[m.category]) || m.category || '') + '</small></div></div>' +
        '<p>' + esc(m.summary || '') + '</p><div class="g24-hub-foot"><span>' + (m.min_vram_gb ? 'From ' + m.min_vram_gb + ' GB GPU' : 'One-click') + '</span><b>Deploy ' + ico('chevron') + '</b></div></a>';
    }).join('') + '</div><a class="g24-btn ghost" href="#/market">' + ico('store') + 'Browse all ' + models.length + ' models</a>';
  }

  async function viewDeploy() {
    if (!C.loggedIn) return emptyState('Sign in to deploy', 'Create an account or sign in to launch a GPU pod.', '<a class="g24-btn" href="' + esc(C.loginUrl) + '">Sign in</a>');
    await Promise.all([ensureGpus(), ensureModels().catch(function () {})]);
    var preset = currentQuery('gpu');
    if (preset) { dp.gpu = preset; dp.all = true; if (dp.mode === 'model') dp.mode = 'template'; }
    var modes = '<div class="g24-dp-modes">' + DP_MODES.map(function (m) {
      return '<button type="button" class="g24-dp-mode" data-action="dp-mode" data-mode="' + m[0] + '" aria-pressed="' + (dp.mode === m[0]) + '"><span class="g24-ep-ico">' + ico(m[2]) + '</span><strong>' + m[1] + '</strong><small>' + m[3] + '</small></button>';
    }).join('') + '</div>';
    var manual =
      '<section class="g24-card g24-sv-sec" id="dp-src"><h3><i>1</i><span id="dp-src-title"></span></h3>' +
        '<div id="dp-tpl">' + dpTemplates() + '</div>' +
        '<div id="dp-custom"><div class="g24-field"><label for="dp-image">Docker image</label><input class="g24-input" id="dp-image" name="custom_image" maxlength="255" spellcheck="false" autocapitalize="off" placeholder="yourname/your-image:tag">' +
        '<div class="g24-hint">Any public image from Docker Hub or another registry.</div></div>' +
        svField('dp-cmd', 'Start command', '<input class="g24-input" id="dp-cmd" name="start_command" maxlength="2000" spellcheck="false" placeholder="Optional. Leave empty to use the image\'s own command.">') + '</div></section>' +
      '<section class="g24-card g24-sv-sec"><h3><i>2</i>GPU</h3><div class="g24-sv-bar"><div class="g24-seg">' +
        [['SECURE', 'Secure cloud'], ['COMMUNITY', 'Community']].map(function (c) { return '<button type="button" data-action="dp-cloud" data-cloud="' + c[0] + '" aria-pressed="' + (dp.cloud === c[0]) + '">' + c[1] + '</button>'; }).join('') + '</div>' +
        '<div class="g24-seg">' + [[0, 'Any'], [16, '16 GB+'], [24, '24 GB+'], [48, '48 GB+'], [80, '80 GB+']].map(function (v) { return '<button type="button" data-action="dp-vram" data-v="' + v[0] + '" aria-pressed="' + (dp.vram === v[0]) + '">' + v[1] + '</button>'; }).join('') + '</div></div>' +
        '<div id="dp-gpus">' + dpGpus() + '</div></section>' +
      '<section class="g24-card g24-sv-sec"><h3><i>3</i>Pod settings</h3><div class="g24-form-grid">' +
        svField('dp-name', 'Pod name', '<input class="g24-input" id="dp-name" name="name" maxlength="64" value="my-gpu-pod">') +
        svField('dp-count', 'GPU count', svNum('dp-count', 'gpu_count', 1, 1, 8)) +
        svField('dp-disk', 'Container disk (GB)', svNum('dp-disk', 'container_disk', 50, 10, 1000), 'Temporary space. Cleared when the pod is paused.') +
        svField('dp-vol', 'Volume disk (GB)', svNum('dp-vol', 'volume', 20, 0, 4000), 'Saved space for models and files. Kept while paused. 0 for none.') +
        svField('dp-path', 'Volume mount path', '<input class="g24-input" id="dp-path" name="volume_path" value="/workspace" maxlength="100" spellcheck="false">') +
        svField('dp-http', 'HTTP ports', '<input class="g24-input" id="dp-http" name="http_ports" placeholder="e.g. 7860, 8188" inputmode="text" spellcheck="false">', 'Web ports to open, separated by commas. Each gets its own link.') +
        svField('dp-tcp', 'TCP ports', '<input class="g24-input" id="dp-tcp" name="tcp_ports" placeholder="e.g. 5000" spellcheck="false">') +
      '</div>' +
        '<div class="g24-field"><label class="g24-tgl"><input type="checkbox" name="jupyter" id="dp-jup" checked><span></span><em><b>Jupyter notebook</b> · opens in your browser on port 8888 with a password we create</em></label></div>' +
        '<div class="g24-field"><label class="g24-tgl"><input type="checkbox" name="ssh" id="dp-ssh"><span></span><em><b>SSH terminal access</b> · connect from your own computer</em></label>' +
        '<div id="dp-sshbox" hidden><textarea class="g24-textarea code" name="ssh_key" id="dp-key" rows="3" spellcheck="false" placeholder="ssh-ed25519 AAAA... you@computer" aria-label="SSH public key"></textarea>' +
        '<div class="g24-hint">Paste your public key (the single line in your .pub file). Create one with: <code>ssh-keygen -t ed25519</code></div></div></div></section>' +
      '<details class="g24-card g24-sv-sec g24-sv-adv"><summary><h3><i>4</i>Environment variables</h3><span class="g24-muted">Optional settings passed to your pod</span>' + ico('chevron') + '</summary>' +
        '<div id="sv-env"></div><button class="g24-btn ghost sm" type="button" data-action="sv-env-add">' + ico('plus') + 'Add variable</button></details>';
    var side = '<aside class="g24-card g24-sv-sum"><h3>Your pod</h3><div class="g24-sv-price"><span>Total while running</span><b id="dp-total">—</b></div>' +
      '<div class="g24-sv-lines" id="dp-lines"></div><div class="g24-modal-err" id="d-err" role="alert"></div>' +
      '<button class="g24-btn" type="submit" id="d-submit" style="width:100%">' + ico('rocket') + 'Deploy pod</button>' +
      '<p class="g24-hint">Charged every 5 minutes while the pod runs. Pause any time to stop GPU billing.</p></aside>';
    return '<div class="g24-enter">' + pageHead('Deploy a pod', 'Your own GPU machine. Use one of our models or set it up yourself.') + modes +
      '<div id="dp-model">' + dpModels() + '</div>' +
      '<form id="g24-deploy" class="g24-sv-form" novalidate><div class="g24-sv-main">' + manual + '</div>' + side + '</form></div>';
  }

  function updateEstimate() {
    var form = document.getElementById('g24-deploy');
    if (!form) return;
    var isModel = dp.mode === 'model';
    document.getElementById('dp-model').hidden = !isModel;
    form.hidden = isModel;
    document.querySelectorAll('.g24-dp-mode').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.mode === dp.mode)); });
    document.getElementById('dp-tpl').hidden = dp.mode !== 'template';
    document.getElementById('dp-custom').hidden = dp.mode !== 'custom';
    document.getElementById('dp-src-title').textContent = dp.mode === 'custom' ? 'Your Docker image' : 'Template';
    document.getElementById('dp-sshbox').hidden = !form.ssh.checked;
    var gpu = (state.gpus || []).find(function (g) { return g.id === dp.gpu; });
    var count = Math.max(1, Math.min(8, parseInt(form.gpu_count.value, 10) || 1));
    var unit = gpu ? dpPrice(gpu) : 0;
    var gpuRate = unit ? unit * count : 0;
    var vol = Math.max(0, parseInt(form.volume.value, 10) || 0);
    var volRate = vol > 0 ? Math.ceil(Math.max(10, vol) * (state.me.volume_kobo_gb_hour || 0)) : 0;
    var rate = gpuRate ? gpuRate + volRate : 0;
    document.getElementById('dp-total').textContent = rate ? hourly(rate) : 'Choose a GPU';
    var src = dp.mode === 'custom' ? (form.custom_image.value.trim() || 'Not set yet') : imageLabel(dp.image);
    var lines = [
      ['Runs', esc(src)],
      ['GPU', gpu ? count + '× ' + esc(dpGpuName(gpu).replace(/^NVIDIA\s+(GeForce\s+)?/i, '')) + ' · ' + gpu.memory_gb + ' GB' : '—'],
      ['GPU cost', gpuRate ? hourly(gpuRate) : '—'],
      ['Storage', vol ? Math.max(10, vol) + ' GB · ' + hourly(volRate) : 'None'],
      ['Wallet', naira(state.me.balance_kobo)],
      ['Covers', rate ? Math.floor(state.me.balance_kobo / rate) + ' hours' : '—'],
    ];
    document.getElementById('dp-lines').innerHTML = lines.map(function (l) { return '<div><span>' + l[0] + '</span><b>' + l[1] + '</b></div>'; }).join('');
    var btn = document.getElementById('d-submit'), err = document.getElementById('d-err');
    var short = rate && state.me.balance_kobo < rate;
    btn.disabled = !rate || short;
    if (short) err.innerHTML = 'Add at least ' + naira(rate - state.me.balance_kobo) + ' to deploy this pod. <a href="#/billing">Add funds</a>'; else if (/Add at least/.test(err.textContent)) err.textContent = '';
  }



  /* ---------- GPU illustration, launch screen and set-up timer ---------- */
  function gpuFan(cx, cy, r, rev) {
    var blades = '';
    for (var i = 0; i < 9; i++) blades += '<path transform="rotate(' + (i * 40) + ')" d="M0 0C' + (-r * 0.24) + ' ' + (-r * 0.3) + ' ' + (-r * 0.2) + ' ' + (-r * 0.74) + ' ' + (r * 0.1) + ' ' + (-r * 0.9) + ' ' + (r * 0.34) + ' ' + (-r * 0.62) + ' ' + (r * 0.28) + ' ' + (-r * 0.28) + ' 0 0Z"/>';
    return '<g transform="translate(' + cx + ' ' + cy + ')"><circle r="' + (r + 5) + '" class="ga-ring"/><circle r="' + r + '" class="ga-well"/>' +
      '<g class="ga-fan' + (rev ? ' rev' : '') + '">' + blades + '</g><circle r="' + (r * 0.2) + '" class="ga-hub"/><circle r="' + (r * 0.08) + '" class="ga-cap"/></g>';
  }
  var gpuArtSeq = 0;
  function gpuArt(cls) {
    var u = 'ga' + (++gpuArtSeq), fins = '', pins = '';
    for (var i = 0; i < 7; i++) fins += '<rect x="' + (147 + i * 4.2) + '" y="50" width="1.8" height="80" rx=".9"/>';
    for (var j = 0; j < 16; j++) pins += '<rect x="' + (62 + j * 7.4) + '" y="153" width="4.4" height="11" rx="1"/>';
    return '<svg class="g24-gpuart ' + (cls || '') + '" viewBox="0 0 320 190" role="img" aria-label="Graphics card">' +
      '<defs><linearGradient id="' + u + 'b" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2c2946"/><stop offset="1" stop-color="#121119"/></linearGradient>' +
      '<linearGradient id="' + u + 'l" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#8b7cf6"/><stop offset=".5" stop-color="#5eead4"/><stop offset="1" stop-color="#8b7cf6"/></linearGradient>' +
      '<clipPath id="' + u + 'c"><rect x="26" y="34" width="278" height="112" rx="16"/></clipPath></defs>' +
      '<ellipse cx="165" cy="174" rx="120" ry="8" class="ga-shadow"/>' +
      '<rect x="12" y="26" width="12" height="134" rx="3" class="ga-bracket"/><rect x="15" y="40" width="6" height="22" rx="2" class="ga-slot"/><rect x="15" y="70" width="6" height="22" rx="2" class="ga-slot"/><rect x="15" y="100" width="6" height="22" rx="2" class="ga-slot"/>' +
      '<g class="ga-pins">' + pins + '</g><rect x="48" y="144" width="150" height="10" rx="2" class="ga-pcb"/>' +
      '<rect x="26" y="34" width="278" height="112" rx="16" fill="url(#' + u + 'b)" class="ga-card"/>' +
      '<g clip-path="url(#' + u + 'c)"><rect x="26" y="34" width="278" height="112" class="ga-fill"/><rect x="-40" y="34" width="70" height="112" class="ga-sweep"/></g>' +
      '<g class="ga-fins">' + fins + '</g>' + gpuFan(92, 90, 40) + gpuFan(232, 90, 40, true) +
      '<rect x="40" y="40" width="250" height="3.4" rx="1.7" fill="url(#' + u + 'l)" class="ga-led"/>' +
      '<rect x="262" y="26" width="30" height="9" rx="2.5" class="ga-power"/></svg>';
  }
  function brandMark() {
    var m = document.querySelector('.g24-brand .g24-mark');
    return m ? m.outerHTML : '';
  }
  var LAUNCH_STEPS = ['Reserving your GPU', 'Allocating GPU memory', 'Loading drivers and image', 'Connecting storage', 'Starting your workspace'];
  /* Full-screen GPU set-up screen. It runs for `ms`, then waits for `work` (the real request) if that is still going. */
  function gpuLaunch(title, work, ms) {
    ms = ms || 7000;
    var old = document.getElementById('g24-boot');
    if (old) old.remove();
    var el = document.createElement('div');
    el.id = 'g24-boot';
    el.className = 'g24-boot';
    el.setAttribute('role', 'alertdialog');
    el.setAttribute('aria-label', 'Setting up your GPU');
    el.innerHTML = '<div class="g24-boot-box"><div class="g24-boot-brand">' + brandMark() + '<span>GPU24</span></div>' + gpuArt('load') +
      '<h3>' + esc(title) + '</h3><p id="g24-boot-step" aria-live="polite">' + LAUNCH_STEPS[0] + '</p>' +
      '<div class="g24-boot-bar"><i id="g24-boot-fill"></i></div>' +
      '<div class="g24-boot-foot"><b id="g24-boot-pct">0%</b><span id="g24-boot-left">' + Math.ceil(ms / 1000) + ' seconds left</span></div></div>';
    document.body.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('on'); });
    var began = performance.now(), done = false, failed = null, result;
    work.then(function (r) { result = r; done = true; }, function (e) { failed = e || new Error('Something went wrong'); });
    function close() { el.classList.remove('on'); setTimeout(function () { el.remove(); }, 260); }
    return new Promise(function (resolve, reject) {
      (function tick() {
        if (failed) { close(); return reject(failed); }
        var t = Math.min(1, (performance.now() - began) / ms);
        var pct = Math.round((1 - Math.pow(1 - t, 1.6)) * 100);
        if (t >= 1 && !done) pct = 99;
        el.style.setProperty('--p', pct / 100);
        document.getElementById('g24-boot-fill').style.width = pct + '%';
        document.getElementById('g24-boot-pct').textContent = pct + '%';
        var left = Math.ceil((ms - (performance.now() - began)) / 1000);
        document.getElementById('g24-boot-left').textContent = left > 0 ? left + (left === 1 ? ' second left' : ' seconds left') : (done ? 'Ready' : 'Finishing');
        document.getElementById('g24-boot-step').textContent = t >= 1 ? (done ? 'Your GPU is ready' : 'Finishing set-up') : LAUNCH_STEPS[Math.min(LAUNCH_STEPS.length - 1, Math.floor(t * LAUNCH_STEPS.length))];
        if (t >= 1 && done) { el.classList.add('done'); setTimeout(function () { close(); resolve(result); }, 600); return; }
        requestAnimationFrame(tick);
      })();
    });
  }
  /* Set-up timer on the pod page: counts down the usual set-up time from when the pod was created. */
  function fmtClock(sec) { sec = Math.max(0, Math.round(sec)); return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2); }
  function etaTick() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-g24-eta]'), function (el) {
      var since = Number(el.getAttribute('data-since')) || Date.now(), eta = Number(el.getAttribute('data-g24-eta')) || 360;
      var gone = Math.max(0, (Date.now() - since) / 1000), left = eta - gone;
      var num = el.querySelector('b'), lab = el.querySelector('small'), bar = el.parentNode.querySelector('.g24-setup-bar i');
      if (num) num.textContent = left > 0 ? fmtClock(left) : fmtClock(gone);
      if (lab) lab.textContent = left > 0 ? 'estimated time left' : 'elapsed, almost ready';
      if (bar) bar.style.width = Math.min(96, Math.max(4, gone / eta * 100)) + '%';
    });
  }
  setInterval(etaTick, 1000);

  var podsView = { tab: 'active', q: '' };
  function podUptime(p) {
    var t = tsOf(p.created_at);
    if (!t) return '';
    var h = Math.floor((Date.now() - t) / 3600000);
    return h < 1 ? 'Less than 1 hour old' : h < 48 ? h + ' hours old' : Math.floor(h / 24) + ' days old';
  }
  function podIsOff(p) { return String(p.status).toUpperCase() === 'TERMINATED'; }
  function podIsLive(p) { var s = String(p.status).toUpperCase(); return s === 'RUNNING' || s === 'PENDING'; }
  function podsShown(pods) {
    var out = pods.filter(function (p) {
      if (podsView.tab === 'all') return true;
      if (podIsOff(p)) return false;
      return podsView.tab === 'running' ? podIsLive(p) : podsView.tab === 'paused' ? !podIsLive(p) : true;
    });
    var q = podsView.q.trim().toLowerCase();
    return q ? out.filter(function (p) { return (p.name + ' ' + p.id + ' ' + (p.gpu_name || p.gpu_id)).toLowerCase().indexOf(q) > -1; }) : out;
  }
  function podsTable(pods) {
    if (!pods.length) return '<div class="g24-card">' + emptyState('Nothing here', 'No pod matches this view.') + '</div>';
    return '<div class="g24-card g24-pods-card"><div class="g24-table-wrap"><table class="g24-table g24-pods-table"><thead><tr><th>Pod</th><th>GPU</th><th>Status</th><th>Price</th><th>Created</th><th aria-label="Actions"></th></tr></thead><tbody>' +
      pods.map(function (p) {
        var st = String(p.status).toUpperCase(), live = st === 'RUNNING';
        return '<tr class="' + (live ? 'is-live' : st === 'TERMINATED' ? 'is-off' : '') + '">' +
          '<td><a class="g24-pod-name" href="#/pods/' + esc(p.id) + '"><span class="g24-pod-ico">' + ico('cpu') + '</span><span><strong>' + esc(p.name) + '</strong><small>' + esc(p.id) + '</small></span></a></td>' +
          '<td><div class="g24-pod-cell"><b>' + p.gpu_count + '× ' + esc(p.gpu_name || p.gpu_id) + '</b><small>' + (p.cloud_type === 'COMMUNITY' ? 'Community cloud' : 'Secure cloud') + (p.volume_gb ? ' · ' + p.volume_gb + ' GB storage' : '') + '</small></div></td>' +
          '<td>' + statusPill(p.status) + '</td>' +
          '<td><div class="g24-pod-cell"><b>' + hourly(p.rate_kobo) + '</b><small>' + (live ? 'billing now' : st === 'TERMINATED' ? 'not billed' : p.storage_hour_kobo ? 'storage ' + hourly(p.storage_hour_kobo) : 'paused') + '</small></div></td>' +
          '<td><div class="g24-pod-cell"><b>' + esc(dateStr(p.created_at, true)) + '</b><small>' + esc(podUptime(p)) + '</small></div></td>' +
          '<td><div class="g24-actions g24-pod-actions"><a class="g24-btn sm' + (live ? '' : ' ghost') + '" href="#/pods/' + esc(p.id) + '">' + ico('external') + 'Open</a>' + podButtons(p) + '</div></td></tr>';
      }).join('') + '</tbody></table></div></div>';
  }
  function refreshPods() {
    var box = document.getElementById('g24-pods-list');
    if (box && state.podsCache) box.innerHTML = podsTable(podsShown(state.podsCache));
  }

  async function viewPods() {
    var data = await api('pods');
    var pods = data.pods || [];
    var active = pods.filter(function (p) { return !podIsOff(p); }), running = pods.filter(podIsLive), paused = active.filter(function (p) { return !podIsLive(p); });
    var burn = running.reduce(function (n, p) { return n + (p.rate_kobo || 0); }, 0) + paused.reduce(function (n, p) { return n + (p.storage_hour_kobo || 0); }, 0);
    var stored = active.reduce(function (n, p) { return n + (p.volume_gb || 0); }, 0);
    var tabs = [['active', 'Active', active.length], ['running', 'Running', running.length], ['paused', 'Paused', paused.length], ['all', 'All', pods.length]];
    var stat = function (icon, label, value, sub, tone) {
      return '<div class="g24-pstat' + (tone ? ' ' + tone : '') + '"><span class="g24-pstat-ico">' + ico(icon) + '</span><div><small>' + label + '</small><b>' + value + '</b><em>' + sub + '</em></div></div>';
    };
    state.podsCache = pods;
    var body = pods.length
      ? '<div class="g24-pstats">' +
          stat('play', 'Running', running.length, running.length ? 'billing by the hour' : 'nothing running', running.length ? 'ok' : '') +
          stat('pause', 'Paused', paused.length, paused.length ? 'models kept saved' : 'none paused') +
          stat('wallet', 'Current cost', hourly(burn), 'GPU and saved storage') +
          stat('layers', 'Saved storage', stored + ' GB', 'across ' + active.length + (active.length === 1 ? ' pod' : ' pods')) + '</div>' +
        '<div class="g24-pods-bar"><div class="g24-pseg" role="tablist" aria-label="Filter pods">' + tabs.map(function (t) {
          return '<button type="button" role="tab" data-action="pods-tab" data-tab="' + t[0] + '" aria-selected="' + (podsView.tab === t[0]) + '">' + t[1] + '<i>' + t[2] + '</i></button>';
        }).join('') + '</div><div class="g24-search">' + ico('search') + '<input class="g24-input" type="search" id="pods-q" placeholder="Search by name, ID or GPU" aria-label="Search pods" value="' + esc(podsView.q) + '"></div></div>' +
        '<div id="g24-pods-list">' + podsTable(podsShown(pods)) + '</div>'
      : '<div class="g24-card g24-pods-empty">' + gpuArt('idle') + '<h3>No pods yet</h3><p class="g24-muted">Launch a ready-made model or rent a GPU. It shows up here with its status, price and controls.</p>' +
        '<div class="g24-actions" style="justify-content:center;margin-top:14px"><a class="g24-btn" href="#/market">' + ico('store') + 'Open Models Lab</a><a class="g24-btn ghost" href="#/deploy">' + ico('rocket') + 'Deploy a GPU</a></div></div>';
    return '<div class="g24-enter g24-pods">' + pageHead('My Pods', 'Your GPUs and models in one place. Pause to stop GPU billing, resume when you need them.', '<a class="g24-btn ghost" href="#/market">' + ico('store') + 'Models Lab</a><a class="g24-btn" href="#/deploy">' + ico('plus') + 'New pod</a>') + lowBalanceBanner() + body + '</div>';
  }

  async function viewPod(id) {
    var p = await api('pods/' + encodeURIComponent(id));
    var connect = (p.connect || []).map(function (c) {
      if (c.url) return '<div class="g24-row"><div class="grow"><strong>Port ' + c.port + ' · web</strong><div class="g24-muted">' + esc(c.url) + '</div></div><a class="g24-btn ghost sm" href="' + esc(c.url) + '" target="_blank" rel="noopener">' + ico('external') + 'Open</a></div>';
      return '<div class="g24-row"><div class="grow"><strong>Port ' + c.port + ' · TCP</strong><div class="g24-muted">Contact support for connection details</div></div></div>';
    }).join('') || '<div class="g24-muted">No ports exposed.</div>';
    return '<div class="g24-enter">' + pageHead(p.name, p.gpu_count + '× ' + (p.gpu_name || p.gpu_id) + ' · ' + (p.cloud_type === 'COMMUNITY' ? 'Community' : 'Secure'), '<div class="g24-actions">' + podButtons(p) + '</div>') +
      '<div class="g24-grid two"><div class="g24-card"><h3>Connect</h3>' + connect + '</div>' +
      '<div class="g24-card"><h3>Details</h3><div class="g24-list">' +
        '<div class="g24-row"><div class="grow g24-muted">Status</div>' + statusPill(p.status) + '</div>' +
        '<div class="g24-row"><div class="grow g24-muted">Rate</div><b>' + hourly(p.rate_kobo) + '</b></div>' +
        '<div class="g24-row"><div class="grow g24-muted">Image</div><span style="text-align:right;word-break:break-all" class="g24-muted">' + esc(imageLabel(p.image)) + '</span></div>' +
        '<div class="g24-row"><div class="grow g24-muted">Public IP</div><b>' + esc(p.public_ip || (p.ssh_direct && p.ssh_direct.host) || '—') + '</b></div>' +
        '<div class="g24-row"><div class="grow g24-muted">Created</div><span>' + esc(dateStr(p.created_at)) + '</span></div>' +
      '</div></div></div></div>';
  }

  /* Analytics (customer) */
  var userRange = 30;
  async function viewAnalytics() {
    var an = await api('analytics?range=' + userRange);
    return '<div class="g24-enter">' + pageHead('Analytics', 'Your spending, deposits and GPU usage.',
        rangeSeg(userRange, 'user')) +
      '<div class="g24-grid stats" style="margin-bottom:14px">' +
        statCard('Total spent', an.totals.spent_kobo, 'naira', 'Last ' + userRange + ' days', 'chart') +
        statCard('Total deposited', an.totals.deposited_kobo, 'naira', 'Last ' + userRange + ' days', 'wallet') +
        statCard('Running pods', an.totals.running_pods, 'int', 'Right now', 'server') +
      '</div>' +
      '<div class="g24-grid two">' +
        '<div class="g24-card"><h3>Daily spend</h3>' + areaChart(an.spend, { label: 'Daily spend in naira' }) + '</div>' +
        '<div class="g24-card"><h3>Pods by GPU</h3>' + donut(an.by_gpu) + '</div>' +
      '</div>' +
      '<div class="g24-card" style="margin-top:14px"><h3>Daily deposits</h3>' + barChart(an.deposits, { label: 'Daily deposits', alt: true, fmt: naira }) + '</div></div>';
  }

  function rangeSeg(current, scope) {
    return '<div class="g24-seg" role="group" aria-label="Date range">' + [7, 30, 90].map(function (r) {
      return '<button type="button" data-action="range" data-range="' + r + '" data-scope="' + scope + '" aria-pressed="' + (current === r) + '">' + r + 'd</button>';
    }).join('') + '</div>';
  }

  /* Wallet & deposits */
  var WAL_PER = 20, walTab = 'all', walPage = 1, walTx = [], walDeps = [];
  function walRow(kind, title, sub, when, right) {
    return '<li class="g24-hx"><span class="g24-hx-ic ' + kind + '">' + ico(kind === 'wait' ? 'clock' : kind === 'bad' ? 'stop' : 'download') + '</span>' +
      '<div class="g24-hx-main"><b>' + title + '</b><span>' + sub + '</span></div>' +
      '<time>' + esc(when) + '</time><div class="g24-hx-amt">' + right + '</div></li>';
  }
  function walHistory() {
    var list = walTab === 'deposits' ? walDeps : walTx;
    var pages = Math.max(1, Math.ceil(list.length / WAL_PER));
    walPage = Math.min(Math.max(1, walPage), pages);
    var rows = list.slice((walPage - 1) * WAL_PER, walPage * WAL_PER);
    var tabs = [['all', 'All activity', walTx.length], ['deposits', 'Deposits', walDeps.length]].map(function (t) {
      return '<button type="button" data-action="wal-tab" data-t="' + t[0] + '" aria-pressed="' + (walTab === t[0]) + '">' + t[1] + '<i>' + t[2] + '</i></button>';
    }).join('');
    var body;
    if (!rows.length) {
      body = walTab === 'deposits' ? emptyState('No deposits yet', 'Your top-ups will show here.') : emptyState('No activity yet', 'Deposits and GPU usage will appear here.');
    } else if (walTab === 'deposits') {
      body = '<ul class="g24-hx-list">' + rows.map(function (d) {
        var kind = d.status === 'paid' ? 'in' : d.status === 'pending' ? 'wait' : 'bad';
        return walRow(kind, d.method === 'manual' ? 'Bank transfer' : 'Card or transfer (Flutterwave)',
          d.reference ? 'Ref ' + esc(d.reference) : (d.tx_ref ? 'Ref ' + esc(d.tx_ref) : 'Top-up'),
          dateStr(d.created_at), '<b>' + naira(d.amount_kobo) + '</b>' + depositPill(d.status));
      }).join('') + '</ul>';
    } else {
      body = '<ul class="g24-hx-list">' + rows.map(function (t) {
        var pos = t.amount_kobo >= 0;
        return walRow(pos ? 'in' : 'out', esc(t.type === 'credit' && !pos ? 'Admin adjustment' : txLabel(t.type)), esc(t.note || (pos ? 'Added to wallet' : 'Charged to wallet')),
          dateStr(t.created_at), '<b class="' + (pos ? 'pos' : '') + '">' + (pos ? '+' : '−') + naira(Math.abs(t.amount_kobo)) + '</b>');
      }).join('') + '</ul>';
    }
    return '<div class="g24-wal-hhead"><div><h3>History <a class="g24-link-sm" href="#/transactions">See all transactions</a></h3><p class="g24-muted">' + (list.length ? list.length + (walTab === 'deposits' ? ' deposit' : ' record') + (list.length === 1 ? '' : 's') + ', ' + WAL_PER + ' per page' : 'Nothing to show yet') + '</p></div>' +
      '<div class="g24-wal-tabs" role="group" aria-label="History type">' + tabs + '</div></div>' + body +
      pagerHtml('wal-page', walPage, pages, list.length, WAL_PER, 'History pages');
  }
  function walRefresh(scroll) {
    var box = document.getElementById('g24-wal-hist');
    if (!box) return;
    box.innerHTML = walHistory();
    if (scroll) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  async function viewBilling() {
    var data = await Promise.all([api('transactions'), api('deposits'), api('analytics?range=30').catch(function () { return null; })]);
    walTx = data[0].transactions || [];
    walDeps = data[1].deposits || [];
    walPage = 1;
    var tot = (data[2] && data[2].totals) || {};
    var pend = walDeps.filter(function (d) { return d.status === 'pending'; });
    var pendSum = pend.reduce(function (n, d) { return n + d.amount_kobo; }, 0);
    var banks = state.me.bank_accounts || [];
    var hasFlw = state.me.flutterwave;
    var min = naira(state.me.deposit_min_kobo || 0);

    function mini(icon, label, value, sub, cls) {
      return '<div class="g24-wal-mini ' + (cls || '') + '"><span class="ic">' + ico(icon) + '</span><div><small>' + label + '</small><b>' + value + '</b><em>' + sub + '</em></div></div>';
    }

    return '<div class="g24-enter g24-wal">' + pageHead('Wallet & Deposits', 'Fund your account in naira. Credits appear as soon as your payment is confirmed.') +
      lowBalanceBanner() +
      '<section class="g24-wal-top">' +
        '<div class="g24-wal-bal"><div class="g24-wal-bal-head"><span>' + ico('wallet') + 'Available balance</span><i>NGN</i></div>' +
          '<div class="g24-wal-amt" data-count="' + state.me.balance_kobo + '" data-fmt="naira">' + naira(state.me.balance_kobo) + '</div>' +
          '<p>Usage is deducted every 5 minutes while pods run. Pods stop by themselves when the balance reaches zero.</p>' +
          '<div class="g24-wal-cta">' +
            (hasFlw ? '<button class="g24-btn" type="button" data-action="flw-open">' + ico('plus') + 'Add funds</button>' : '') +
            '<button class="g24-btn ghost" type="button" data-action="bank-open">' + ico('bank') + 'Pay by bank transfer</button></div></div>' +
        '<div class="g24-wal-minis">' +
          mini('download', 'Deposited', naira(tot.deposited_kobo || 0), 'Last 30 days', 'in') +
          mini('chart', 'Spent on GPUs', naira(tot.spent_kobo || 0), 'Last 30 days') +
          mini('clock', 'Awaiting confirmation', naira(pendSum), pend.length ? pend.length + ' deposit' + (pend.length === 1 ? '' : 's') + ' being checked' : 'Nothing pending', pend.length ? 'wait' : '') +
        '</div></section>' +
      '<h3 class="g24-wal-h">Add funds</h3>' +
      '<div class="g24-wal-methods">' +
        '<div class="g24-card g24-wal-method"><div class="g24-wal-mhead"><span class="ic">' + ico('shieldcheck') + '</span><div><h4>Card, transfer or USSD</h4><small>Secure checkout by Flutterwave</small></div><span class="g24-tag">Instant</span></div>' +
          '<ul class="g24-wal-points"><li>' + ico('check') + 'Your wallet is credited automatically after payment</li><li>' + ico('check') + 'Minimum deposit ' + min + '</li><li>' + ico('check') + 'You come straight back to your wallet</li></ul>' +
          (hasFlw ? '<button class="g24-btn" type="button" data-action="flw-open">Pay with Flutterwave</button>' : '<button class="g24-btn ghost" type="button" disabled>Not available yet</button>') +
        '</div>' +
        '<div class="g24-card g24-wal-method"><div class="g24-wal-mhead"><span class="ic alt">' + ico('bank') + '</span><div><h4>Bank transfer</h4><small>Send to our account, then tell us</small></div><span class="g24-tag alt">Manual</span></div>' +
          '<ul class="g24-wal-points"><li>' + ico('check') + 'See our account number and account name</li><li>' + ico('check') + 'Transfer from your bank app, minimum ' + min + '</li><li>' + ico('check') + 'Send your receipt and we credit your wallet</li></ul>' +
          '<button class="g24-btn ghost" type="button" data-action="bank-open">' + ico('bank') + 'Show account details</button>' +
        '</div>' +
      '</div>' +
      '<div class="g24-card g24-wal-hist" id="g24-wal-hist">' + walHistory() + '</div></div>';
  }

  function openFlutterwave() {
    var min = state.me.deposit_min_kobo / 100;
    openModal({
      title: 'Pay with Flutterwave',
      submit: 'Continue to payment',
      body: '<p class="g24-muted" style="margin-bottom:12px">Pay by card, bank transfer or USSD. You will be redirected to a secure checkout and back to your wallet.</p>' +
        '<div class="g24-chips" style="margin-bottom:12px">' + [5000, 10000, 25000, 50000].map(function (a) {
          return '<button type="button" class="g24-chip-btn" data-action="amount" data-target="flw-amt" data-value="' + a + '">' + naira(a * 100, 0) + '</button>';
        }).join('') + '</div>' +
        '<div class="g24-field"><label for="flw-amt">Amount (₦)</label><input class="g24-input" id="flw-amt" name="amount" type="number" min="' + min + '" step="100" required placeholder="' + min + '"><span class="g24-hint">Minimum ' + naira(state.me.deposit_min_kobo, 0) + '</span></div>',
      onSubmit: function (fd) {
        var naira_amt = parseFloat(fd.get('amount'));
        if (!naira_amt || naira_amt < min) throw new Error('Enter at least ₦' + min.toLocaleString('en-NG') + '.');
        return api('deposits/flutterwave', { method: 'POST', body: { amount_naira: naira_amt } }).then(function (res) {
          if (!res.link) throw new Error('Checkout could not be started. Please try again.');
          window.location.href = res.link;
          return true;
        });
      },
    });
  }

  function openBank() {
    var banks = state.me.bank_accounts || [];
    var tg = tgLink(state.me.telegram);
    var min = naira(state.me.deposit_min_kobo || 0);
    if (!banks.length) {
      openModal({
        title: 'Bank transfer', noForm: true,
        body: '<p class="g24-muted">Our bank account details are not shown here yet. Message the admin to get the account number, then come back to this page to record your transfer.</p>',
        actions: (tg ? '<a class="g24-btn" target="_blank" rel="noopener" href="' + esc(tg) + '">Ask on Telegram</a>' : '<a class="g24-btn" href="#/support" data-action="close-modal">Contact support</a>') +
          '<button class="g24-btn ghost" type="button" data-action="close-modal">Close</button>',
      });
      return;
    }
    openModal({
      title: 'Pay by bank transfer', noForm: true,
      body: '<ol class="g24-bank-steps"><li><b>Transfer to ' + (banks.length > 1 ? 'one of these accounts' : 'this account') + '</b><span>Minimum deposit ' + min + '. Use your bank app or USSD.</span>' +
          '<div class="g24-wal-banks">' + banks.map(function (b) {
            return '<div class="g24-wal-bank"><div class="grow"><small>' + esc(b.bank) + '</small><code>' + esc(b.number) + '</code><span>' + esc(b.name) + '</span></div>' +
              '<button class="g24-copy" type="button" data-action="copy" data-copy="' + esc(b.number) + '" aria-label="Copy account number">' + ico('copy') + ' Copy</button></div>';
          }).join('') + '</div></li>' +
        '<li><b>Tell us about it</b><span>After you pay, press the button below and enter the amount and the name on your account.</span></li>' +
        '<li><b>Send your receipt</b><span>' + (tg ? 'You get a Telegram button to send your payment screenshot to the admin.' : 'Send your payment receipt to support.') + ' We confirm and credit your wallet.</span></li></ol>',
      actions: '<button class="g24-btn" type="button" data-action="manual-open">I have made the transfer</button><button class="g24-btn ghost" type="button" data-action="close-modal">Not yet</button>',
    });
  }

  function openManual() {
    var banks = state.me.bank_accounts || [];
    var min = state.me.deposit_min_kobo / 100;
    openModal({
      title: 'Record your bank transfer',
      submit: 'Submit for confirmation',
      body: '<p class="g24-muted" style="margin-bottom:12px">Enter the details of the transfer you made. Next you get a button to send your receipt on Telegram, and we credit your wallet once it is confirmed.</p>' +
        '<div class="g24-form-grid">' +
          '<div class="g24-field"><label for="m-amt">Amount sent (₦)</label><input class="g24-input" id="m-amt" name="amount" type="number" min="' + min + '" step="100" required></div>' +
          '<div class="g24-field"><label for="m-bank">Your bank</label><input class="g24-input" id="m-bank" name="bank" maxlength="120" placeholder="e.g. GTBank" required></div>' +
          '<div class="g24-field"><label for="m-sender">Account name you paid from</label><input class="g24-input" id="m-sender" name="sender_name" maxlength="120" required></div>' +
          '<div class="g24-field"><label for="m-ref">Transfer reference (optional)</label><input class="g24-input" id="m-ref" name="reference" maxlength="120"></div>' +
        '</div>' +
        '<p class="g24-hint">Sending to: ' + banks.map(function (b) { return esc(b.bank) + ' ' + esc(b.number); }).join(' · ') + '</p>',
      onSubmit: function (fd) {
        var amt = parseFloat(fd.get('amount'));
        if (!amt || amt < min) throw new Error('Minimum deposit is ₦' + min.toLocaleString('en-NG') + '.');
        return api('deposits/manual', { method: 'POST', body: {
          amount_naira: amt, bank: fd.get('bank'), sender_name: fd.get('sender_name'), reference: fd.get('reference') || '',
        } }).then(function (res) {
          openSubmitted(res);
          state.me = null;
          render();
        });
      },
    });
  }

  function tgLink(v) {
    v = String(v || '').trim();
    if (!v) return '';
    if (/^https?:\/\//i.test(v)) return /^https?:\/\/(t\.me|telegram\.me)\//i.test(v) ? v : '';
    if (/^\+?\d[\d\s]{6,}$/.test(v)) return 'https://t.me/+' + v.replace(/\D/g, '');
    v = v.replace(/^@/, '').replace(/^t\.me\//i, '');
    return /^[A-Za-z0-9_]{4,32}$/.test(v) ? 'https://t.me/' + v : '';
  }

  function openSubmitted(res) {
    var d = res.deposit;
    var wa = res.whatsapp ? '<a class="g24-btn" target="_blank" rel="noopener" href="https://wa.me/' + String(res.whatsapp).replace(/\D/g, '') +
      '?text=' + encodeURIComponent('Hi, I just sent a bank transfer of ' + naira(d.amount_kobo) + '. Reference: ' + d.tx_ref + '. Please confirm and top up my GPU24 wallet.') + '">Send proof on WhatsApp</a>' : '';
    var tg = tgLink(res.telegram || (state.me && state.me.telegram));
    var tgText = 'Hi, I just sent a bank transfer of ' + naira(d.amount_kobo) + '. Reference: ' + d.tx_ref + '. Here is my payment screenshot.';
    var tgBtn = tg ? '<a class="g24-btn' + (wa ? ' ghost' : '') + '" target="_blank" rel="noopener" href="' + esc(tg) + '" data-action="tg-proof" data-text="' + esc(tgText) + '">Send screenshot on Telegram</a>' : '';
    openModal({
      title: 'Deposit submitted',
      noForm: true,
      body: '<div style="text-align:center"><div class="g24-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></div>' +
        '<h3 style="margin-bottom:6px">We have your ' + naira(d.amount_kobo) + ' transfer details</h3>' +
        '<p class="g24-muted">Reference <b>' + esc(d.tx_ref) + '</b>. Send your transfer receipt to speed up confirmation.</p>' + (tg ? '<p class="g24-hint">On Telegram, attach the screenshot of your payment. Your message with the reference is copied for you to paste.</p>' : '') + '</div>',
      actions: wa + tgBtn + '<button class="g24-btn ghost" type="button" data-action="close-modal">Done</button>',
    });
  }

  /* ---------- Serverless endpoints ---------- */

  var SV_PER = 20;
  var SV_CATS = [['all', 'All'], ['language', 'Language'], ['image', 'Image'], ['video', 'Video'], ['audio', 'Audio'], ['embedding', 'Embedding']];
  var SV_TABS = [['overview', 'Overview'], ['requests', 'Requests'], ['workers', 'Workers'], ['metrics', 'Metrics'], ['code', 'Quick start'], ['settings', 'Settings']];
  var sv = { hub: null, opts: null, q: '', cat: 'all', page: 1, tab: 'overview', ep: null, epId: '', sel: [], form: null, lang: 'curl', hours: 24, metrics: null, about: {}, job: null, timer: null };

  async function svOptions() {
    if (!sv.opts) sv.opts = await api('serverless/options');
    return sv.opts;
  }
  async function svHub() {
    if (!sv.hub) sv.hub = (await api('serverless/hub')).items || [];
    return sv.hub;
  }
  function svPool(id) {
    var pools = (sv.opts && sv.opts.pools) || [];
    for (var i = 0; i < pools.length; i++) if (pools[i].id === id) return pools[i];
    return null;
  }
  function svPoolName(id) {
    var p = svPool(id);
    if (!p) return id;
    return p.gpus.slice(0, 2).map(function (n) { return n.replace(/^NVIDIA\s+(GeForce\s+)?/i, '').replace(' (no capacity now)', ''); }).join(' / ') + ' · ' + p.memory_gb + ' GB';
  }
  function svCount(n) { return n >= 1000 ? (n / 1000).toFixed(n >= 10000 ? 0 : 1) + 'k' : String(n || 0); }
  function svDur(s) {
    s = Math.max(0, Math.round(Number(s) || 0));
    if (s < 60) return s + 's';
    if (s < 3600) return Math.floor(s / 60) + 'm ' + (s % 60) + 's';
    return Math.floor(s / 3600) + 'h ' + Math.floor((s % 3600) / 60) + 'm';
  }
  function svMs(ms) { ms = Number(ms) || 0; return ms >= 1000 ? (ms / 1000).toFixed(ms >= 10000 ? 0 : 1) + ' s' : Math.round(ms) + ' ms'; }
  function svSlug(name) { return String(name || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40) || 'my-endpoint'; }

  function svStatus(e) {
    var w = e.workers || {};
    if (w.max === 0) return '<span class="g24-pill warn">Paused</span>';
    var hw = (e.health && e.health.workers) || {};
    if (hw.running > 0) return '<span class="g24-pill ok"><i class="g24-live-dot"></i>Running</span>';
    if (hw.initializing > 0) return '<span class="g24-pill warn">Starting a worker</span>';
    if (hw.throttled > 0 && !hw.idle && !hw.ready) return '<span class="g24-pill warn">Waiting for a GPU</span>';
    return '<span class="g24-pill ok">Ready</span>';
  }

  /* List */

  async function viewEndpoints() {
    var res = await Promise.all([api('endpoints'), svOptions()]);
    var list = Array.isArray(res[0]) ? res[0] : [];
    var cards = list.length ? '<div class="g24-ep-grid">' + list.map(function (e, i) {
      var w = e.workers || {};
      var pools = (e.gpu && e.gpu.pools) || [];
      return '<a class="g24-ep-card" style="--i:' + i + '" href="#/endpoints/' + encodeURIComponent(e.id) + '">' +
        '<div class="g24-ep-top"><span class="g24-ep-ico">' + ico('waves') + '</span><div class="grow"><strong>' + esc(e.name) + '</strong>' +
        '<small>' + esc(e.hub || imageLabel(e.image)) + '</small></div>' + svStatus(e) + '</div>' +
        '<div class="g24-ep-meta"><div><span>GPU</span><b>' + esc(pools.length ? svPoolName(pools[0]) + (pools.length > 1 ? ' +' + (pools.length - 1) : '') : '—') + '</b></div>' +
        '<div><span>Workers</span><b>' + (w.min || 0) + ' active · ' + (w.max != null ? w.max : '?') + ' max</b></div>' +
        '<div><span>While running</span><b>' + hourly(e.hour_kobo) + '</b></div></div>' +
        '<div class="g24-ep-foot"><code>' + esc(e.id) + '</code><span>Open ' + ico('chevron') + '</span></div></a>';
    }).join('') + '</div>' : '<div class="g24-card">' + emptyState('No endpoints yet', 'Pick a ready-made worker or bring your own Docker image. An endpoint starts a GPU when a request arrives and stops when it is idle, so you only pay while it works.',
      '<a class="g24-btn" href="#/endpoints/new">' + ico('plus') + 'New endpoint</a>') + '</div>';
    var how = '<div class="g24-sv-how">' + [
      ['1', 'Choose a worker', 'Pick from ready-made workers for chat, images, video and speech, or use your own Docker image.'],
      ['2', 'Deploy', 'The form is filled in for you. Press Deploy and your endpoint gets its own address.'],
      ['3', 'Send requests', 'Call it from your code with your API key. Workers start on demand and stop when idle.'],
    ].map(function (x) { return '<div><i>' + x[0] + '</i><b>' + x[1] + '</b><p>' + x[2] + '</p></div>'; }).join('') + '</div>';
    return '<div class="g24-enter">' + pageHead('Serverless', 'Endpoints that start a GPU when a request arrives and stop when idle.', '<a class="g24-btn" href="#/endpoints/new">' + ico('plus') + 'New endpoint</a>') +
      cards + how + '</div>';
  }

  /* New endpoint: choose a worker */

  function svHubCard(h, i) {
    return '<a class="g24-hub-card" style="--i:' + i + '" href="#/endpoints/new/' + encodeURIComponent(h.id) + '">' +
      '<div class="g24-hub-top"><span class="g24-hub-ico ' + esc(h.category) + '">' + ico({ language: 'brain', image: 'image', video: 'video', audio: 'mic', embedding: 'code' }[h.category] || 'cpu') + '</span>' +
      '<div class="grow"><strong>' + esc(h.name) + '</strong><small>' + esc(h.category || 'worker') + (h.version ? ' · ' + esc(h.version.slice(0, 18)) : '') + '</small></div>' +
      (h.official ? '<span class="g24-pill accent">Official</span>' : '') + '</div>' +
      '<p>' + esc(h.description || 'Ready-to-deploy worker.') + '</p>' +
      '<div class="g24-hub-foot"><span>' + ico('rocket') + svCount(h.deploys) + ' deploys</span><b>Deploy ' + ico('chevron') + '</b></div></a>';
  }
  function svHubList() {
    var q = sv.q.trim().toLowerCase();
    var items = (sv.hub || []).filter(function (h) {
      if (sv.cat !== 'all' && h.category !== sv.cat) return false;
      return !q || (h.name + ' ' + h.description + ' ' + (h.tags || []).join(' ')).toLowerCase().indexOf(q) > -1;
    });
    var pages = Math.max(1, Math.ceil(items.length / SV_PER));
    sv.page = Math.min(Math.max(1, sv.page), pages);
    var slice = items.slice((sv.page - 1) * SV_PER, sv.page * SV_PER);
    return (slice.length ? '<div class="g24-hub-grid">' + slice.map(svHubCard).join('') + '</div>' : emptyState('No worker matches', 'Try another word, or deploy your own Docker image.')) +
      pagerHtml('sv-page', sv.page, pages, items.length, SV_PER, 'Worker pages');
  }
  function svHubRefresh(scroll) {
    var box = document.getElementById('sv-hub');
    if (!box) return;
    box.innerHTML = svHubList();
    document.querySelectorAll('[data-action="sv-cat"]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.cat === sv.cat)); });
    if (scroll) box.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
  }
  async function viewEndpointNew() {
    await Promise.all([svHub(), svOptions()]);
    var tabs = svCatTabs();
    return '<div class="g24-enter">' + pageHead('New endpoint', 'Choose what your endpoint will run.', '<a class="g24-btn ghost" href="#/endpoints">Back</a>') +
      svChooser(tabs) + '</div>';
  }
  function svChooser(tabs) {
    return '<div class="g24-sv-starts"><a class="g24-sv-custom" href="#/endpoints/new/hf"><span class="g24-ep-ico hf">' + ico('brain') + '</span><div class="grow"><strong>Hugging Face model</strong>' +
      '<small>Search Hugging Face and run any chat or embedding model as an endpoint.</small></div><b>Browse ' + ico('chevron') + '</b></a>' +
      '<a class="g24-sv-custom" href="#/endpoints/new/custom"><span class="g24-ep-ico">' + ico('code') + '</span><div class="grow"><strong>Custom Docker image</strong>' +
      '<small>Deploy your own worker image from Docker Hub or any public registry.</small></div><b>Configure ' + ico('chevron') + '</b></a></div>' +
      '<div class="g24-sv-bar"><h3>Ready-to-deploy workers</h3><label class="g24-sv-search">' + ico('search') + '<input id="sv-q" type="search" placeholder="Search workers, e.g. whisper, flux, llama" value="' + esc(sv.q) + '" aria-label="Search workers"></label></div>' +
      '<div class="g24-htabs" role="group" aria-label="Worker category">' + tabs + '</div>' +
      '<div id="sv-hub">' + svHubList() + '</div>';
  }
  function svCatTabs() {
    var counts = {};
    sv.hub.forEach(function (h) { counts[h.category] = (counts[h.category] || 0) + 1; });
    return SV_CATS.map(function (c) {
      var n = c[0] === 'all' ? sv.hub.length : (counts[c[0]] || 0);
      return '<button type="button" data-action="sv-cat" data-cat="' + c[0] + '" aria-pressed="' + (sv.cat === c[0]) + '">' + c[1] + '<i>' + n + '</i></button>';
    }).join('');
  }

  /* Hugging Face models */

  var hf = { task: 'text', q: '', items: null, page: 1, seq: 0, timer: null };
  function svHfList() {
    if (hf.error) return emptyState('Hugging Face did not answer', hf.error);
    if (!hf.items) return '<div class="g24-skel" style="height:220px"></div>';
    if (!hf.items.length) return emptyState('No model found', 'Try another name, for example qwen, llama, mistral or bge.');
    var pages = Math.max(1, Math.ceil(hf.items.length / SV_PER));
    hf.page = Math.min(Math.max(1, hf.page), pages);
    return '<div class="g24-hub-grid">' + hf.items.slice((hf.page - 1) * SV_PER, hf.page * SV_PER).map(function (m, i) {
      var parts = m.id.split('/');
      return '<a class="g24-hub-card" style="--i:' + i + '" href="#/endpoints/new/hf/' + hf.task + '/' + m.id.split('/').map(encodeURIComponent).join('/') + '">' +
        '<div class="g24-hub-top"><span class="g24-hub-ico ' + (hf.task === 'embed' ? 'embedding' : 'language') + '">' + ico(hf.task === 'embed' ? 'code' : 'brain') + '</span>' +
        '<div class="grow"><strong>' + esc(parts[parts.length - 1]) + '</strong><small>' + esc(parts.length > 1 ? parts[0] : 'Hugging Face') + '</small></div>' +
        (m.gated ? '<span class="g24-pill warn">Needs token</span>' : '') + '</div>' +
        '<p>' + esc(m.id) + '</p>' +
        '<div class="g24-hub-foot"><span>' + ico('download') + svCount(m.downloads) + ' downloads · ' + svCount(m.likes) + ' likes</span><b>Deploy ' + ico('chevron') + '</b></div></a>';
    }).join('') + '</div>' + pagerHtml('hf-page', hf.page, pages, hf.items.length, SV_PER, 'Model pages');
  }
  function svHfLoad() {
    var n = ++hf.seq;
    hf.items = null; hf.error = '';
    var box = document.getElementById('sv-hf');
    if (box) box.innerHTML = svHfList();
    api('serverless/hf?task=' + hf.task + '&search=' + encodeURIComponent(hf.q.trim())).then(function (r) { if (n === hf.seq) { hf.items = r.items || []; hf.page = 1; } }, function (e) { if (n === hf.seq) hf.error = e.message; }).then(function () {
      var b = document.getElementById('sv-hf');
      if (n === hf.seq && b) b.innerHTML = svHfList();
    });
  }
  async function viewEndpointHf() {
    await svOptions();
    setTimeout(svHfLoad, 0);
    return '<div class="g24-enter">' + pageHead('Hugging Face models', 'Pick a model and it runs as your own endpoint. No Docker image to build.', '<a class="g24-btn ghost" href="#/endpoints/new">Back</a>') +
      '<div class="g24-sv-bar"><div class="g24-seg">' + [['text', 'Chat and text'], ['embed', 'Embeddings']].map(function (t) {
        return '<button type="button" data-action="hf-task" data-task="' + t[0] + '" aria-pressed="' + (hf.task === t[0]) + '">' + t[1] + '</button>';
      }).join('') + '</div><label class="g24-sv-search">' + ico('search') + '<input id="hf-q" type="search" placeholder="Search Hugging Face, e.g. qwen, llama, mistral" value="' + esc(hf.q) + '" aria-label="Search Hugging Face models"></label></div>' +
      '<div id="sv-hf">' + svHfList() + '</div></div>';
  }

  /* Serverless inside the Models Lab */
  async function viewMarketServerless() {
    await svHub();
    return '<div class="g24-enter g24-market">' +
      '<section class="g24-mhero g24-mhero-slim"><div class="g24-mhero-row"><div><span class="g24-eyebrow">' + ico('waves') + ' Models Lab · Serverless</span>' +
      '<h2>Run models as an endpoint and pay only while they work</h2></div></div>' + marketKindSeg() +
      '<div class="g24-mstats"><span><b data-count="' + sv.hub.length + '" data-fmt="int">' + sv.hub.length + '</b> ready workers</span><span><b>Any</b> Hugging Face model</span><span><b>₦0</b> when idle</span><span><b>1-click</b> deploy</span></div></section>' +
      svChooser(svCatTabs()) + '</div>';
  }
  function marketKindSeg() {
    return '<div class="g24-seg g24-mkind">' + [['gpu', 'Run on your own GPU'], ['serverless', 'Serverless endpoints']].map(function (k) {
      return '<button type="button" data-action="mk-kind" data-kind="' + k[0] + '" aria-pressed="' + (marketKind === k[0]) + '">' + k[1] + '</button>';
    }).join('') + '</div>';
  }
  var marketKind = 'gpu';

  /* Configure form, shared by new endpoints and the settings tab */

  function svField(id, label, input, hint) {
    return '<div class="g24-field"><label for="' + id + '">' + label + '</label>' + input + (hint ? '<div class="g24-hint">' + hint + '</div>' : '') + '</div>';
  }
  function svNum(id, name, val, min, max, step) {
    return '<input class="g24-input" id="' + id + '" name="' + name + '" type="number" inputmode="decimal" min="' + min + '" max="' + max + '" step="' + (step || 1) + '" value="' + esc(val) + '" required>';
  }
  function svEnvRow(k, v, meta) {
    meta = meta || {};
    return '<div class="g24-env-row"><input class="g24-input" name="env_k" placeholder="NAME" value="' + esc(k || '') + '" spellcheck="false" autocapitalize="off" aria-label="Variable name"' + (meta.fixed ? ' readonly' : '') + '>' +
      '<input class="g24-input" name="env_v" placeholder="' + (meta.required ? 'Required' : 'value') + '" value="' + esc(v == null ? '' : v) + '" spellcheck="false" autocapitalize="off" aria-label="Value"' + (meta.required ? ' data-required="1"' : '') + '>' +
      '<button class="g24-icon-btn" type="button" data-action="sv-env-del" aria-label="Remove variable">' + ico('trash') + '</button>' +
      (meta.description || meta.required ? '<small>' + (meta.required ? '<b>Required.</b> ' : '') + esc(meta.description || '') + '</small>' : '') + '</div>';
  }
  function svPoolsHtml(minVram) {
    return '<div class="g24-pool-grid" id="sv-pools">' + sv.opts.pools.map(function (p) {
      var small = minVram && p.memory_gb < minVram;
      return '<button type="button" class="g24-pool' + (small ? ' dim' : '') + '" data-action="sv-pool" data-id="' + esc(p.id) + '" aria-pressed="false">' +
        '<i class="g24-pool-n"></i><strong>' + p.memory_gb + ' GB</strong><small>' + esc(p.gpus.slice(0, 3).map(function (n) { return n.replace(/^NVIDIA\s+(GeForce\s+)?/i, '').replace(' (no capacity now)', ''); }).join(', ')) + '</small>' +
        '<b>' + hourly(p.kobo) + '</b>' + (small ? '<em>Too small for this worker</em>' : '') + '</button>';
    }).join('') + '</div>';
  }

  /** cfg: { mode: 'new'|'edit', hub, ep } */
  function svForm(cfg) {
    var hub = cfg.hub, ep = cfg.ep, edit = cfg.mode === 'edit';
    var w = (ep && ep.workers) || {};
    var sc = (ep && ep.scaling) || {};
    var lb = ep ? ep.type === 'LOAD_BALANCER' : (hub && hub.endpoint_type === 'LOAD_BALANCER');
    var d = {
      name: ep ? ep.name : (hub ? svSlug(hub.name) : ''),
      image: ep ? ep.image : (hub ? hub.image : ''),
      max: ep ? (w.max || ep.saved_max || 1) : 3,
      min: ep ? (w.min || 0) : 0,
      count: ep ? ((ep.gpu && ep.gpu.count) || 1) : (hub ? hub.gpu_count : 1),
      idle: w.idleTimeout != null ? w.idleTimeout : 5,
      exec: ep && ep.timeout_s ? ep.timeout_s : 600,
      flash: ep ? ep.flashboot : true,
      stype: sc.type === 'REQUEST_COUNT' || lb ? 'REQUEST_COUNT' : 'QUEUE_DELAY',
      sval: sc.type === 'REQUEST_COUNT' ? (sc.requestCount || 4) : (sc.queueDelay || 4),
      disk: ep && ep.disk ? ep.disk : (hub && hub.disk ? hub.disk : 20),
      args: ep ? ep.args : '',
    };
    sv.form = { mode: cfg.mode, hub: hub || null, ep: ep || null };
    sv.sel = ep ? ((ep.gpu && ep.gpu.pools) || []).slice() : (hub && hub.pools.length && !cfg.preset ? hub.pools.slice() : []);
    if (!sv.sel.length) {
      var first = sv.opts.pools.filter(function (p) { return p.memory_gb >= Math.max(24, (hub && hub.min_vram_gb) || 0); })[0] || sv.opts.pools[0];
      if (first) sv.sel = [first.id];
    }
    sv.sel = sv.sel.filter(function (id) { return svPool(id); });

    var envRows = '', envMore = '', nMore = 0;
    var seen = {}, preset = cfg.preset || {};
    if (hub && !edit) hub.env.forEach(function (e) {
      seen[e.key] = 1;
      var has = preset[e.key] != null;
      var row = svEnvRow(e.key, has ? preset[e.key] : e.value, { description: e.description, required: e.required, fixed: true });
      if (e.required || has || hub.env.length <= 8) envRows += row; else { envMore += row; nMore++; }
    });
    Object.keys(preset).forEach(function (k) { if (!seen[k]) { seen[k] = 1; envRows += svEnvRow(k, preset[k], { description: (cfg.presetHelp || {})[k] || '', fixed: true }); } });
    if (ep && ep.env) Object.keys(ep.env).forEach(function (k) { if (!seen[k]) envRows += svEnvRow(k, ep.env[k]); });
    if (cfg.name) d.name = cfg.name;

    var image = hub && !edit
      ? svField('sv-image', 'Docker image', '<div class="g24-sv-image">' + ico('shieldcheck') + '<code>GPU24 ready image' + (hub.version && hub.version !== 'Hugging Face' ? ' · ' + esc(hub.version.slice(0, 24)) : '') + '</code><span class="g24-pill ok">Ready to deploy</span></div>', 'This worker is already built. There is nothing to set up.')
      : (edit && ep.hub
        ? svField('sv-image', 'Docker image', '<div class="g24-sv-image">' + ico('shieldcheck') + '<code>' + esc(imageLabel(ep.image)) + '</code></div>')
        : svField('sv-image', 'Docker image', '<input class="g24-input" id="sv-image" name="image" required maxlength="255" spellcheck="false" autocapitalize="off" placeholder="yourname/your-worker:latest" value="' + esc(d.image) + '">',
          'A public serverless worker image, written as name/image:tag. It must contain a request handler.'));

    var type = !edit && !hub ? '<div class="g24-field"><label>Endpoint type</label><div class="g24-type-grid">' +
      '<label class="g24-type"><input type="radio" name="type" value="QUEUE" checked><div><strong>Queue</strong><small>Requests wait in a queue and each worker takes one job. Best for most models.</small></div></label>' +
      '<label class="g24-type"><input type="radio" name="type" value="LOAD_BALANCER"><div><strong>Load balancer</strong><small>Requests go straight to your own HTTP server inside the image. For custom APIs.</small></div></label></div></div>' : '';

    var main =
      '<section class="g24-card g24-sv-sec"><h3><i>1</i>Endpoint</h3>' +
        svField('sv-name', 'Endpoint name', '<input class="g24-input" id="sv-name" name="name" required maxlength="64" placeholder="e.g. image-generator" value="' + esc(d.name) + '">') +
        image + type + '</section>' +
      '<section class="g24-card g24-sv-sec"><h3><i>2</i>GPU</h3><p class="g24-muted">Choose one or more. If the first is busy, the next one is used. You pay the price of the GPU that runs your request.</p>' +
        svPoolsHtml(hub ? hub.min_vram_gb : 0) + '</section>' +
      '<section class="g24-card g24-sv-sec"><h3><i>3</i>Workers</h3><div class="g24-form-grid">' +
        svField('sv-max', 'Max workers', svNum('sv-max', 'max_workers', d.max, 1, sv.opts.max_workers), 'The most GPUs that can run at once.') +
        svField('sv-min', 'Active workers', svNum('sv-min', 'min_workers', d.min, 0, sv.opts.max_active), 'Always on, even with no requests. Leave at 0 to pay only while working.') +
        svField('sv-count', 'GPUs per worker', svNum('sv-count', 'gpu_count', d.count, 1, 4)) +
        svField('sv-idle', 'Idle timeout (seconds)', svNum('sv-idle', 'idle_timeout', d.idle, 1, 3600), 'How long a worker stays on after its last request.') +
        svField('sv-exec', 'Execution timeout (seconds)', svNum('sv-exec', 'exec_timeout', d.exec, 5, 86400), 'A request that runs longer than this is stopped.') +
        '<div class="g24-field"><label for="sv-flash">Fast start</label><label class="g24-tgl"><input type="checkbox" id="sv-flash" name="flashboot"' + (d.flash ? ' checked' : '') + '><span></span><em>Start workers faster after the first run</em></label></div>' +
      '</div></section>' +
      '<details class="g24-card g24-sv-sec g24-sv-adv"' + (envRows ? ' open' : '') + '><summary><h3><i>4</i>Advanced</h3><span class="g24-muted">Environment variables, scaling, disk</span>' + ico('chevron') + '</summary>' +
        '<div class="g24-field"><label>Environment variables</label><div id="sv-env">' + envRows + '</div>' +
        '<button class="g24-btn ghost sm" type="button" data-action="sv-env-add">' + ico('plus') + 'Add variable</button>' +
        (nMore ? '<details class="g24-env-more"><summary>More options for this worker (' + nMore + ')</summary>' + envMore + '</details>' : '') + '</div>' +
        '<div class="g24-form-grid">' +
        svField('sv-stype', 'Scale up when', '<select class="g24-select" id="sv-stype" name="scaling_type"' + (lb ? ' disabled' : '') + '><option value="QUEUE_DELAY"' + (d.stype === 'QUEUE_DELAY' ? ' selected' : '') + '>A request waits this many seconds</option><option value="REQUEST_COUNT"' + (d.stype === 'REQUEST_COUNT' ? ' selected' : '') + '>This many requests are waiting</option></select>') +
        svField('sv-sval', 'Value', svNum('sv-sval', 'scaling_value', d.sval, 1, 1000)) +
        svField('sv-disk', 'Container disk (GB)', svNum('sv-disk', 'disk', d.disk, 5, 200)) +
        (hub && !edit ? '' : svField('sv-args', 'Start command', '<input class="g24-input" id="sv-args" name="args" maxlength="2000" spellcheck="false" placeholder="Optional. Overrides the image command." value="' + esc(d.args) + '">')) +
        '</div></details>';

    var side = '<aside class="g24-card g24-sv-sum"><h3>' + (edit ? 'Summary' : 'Your endpoint') + '</h3>' +
      '<div class="g24-sv-price"><span>While a worker is running</span><b id="sv-price">—</b></div>' +
      '<div class="g24-sv-lines" id="sv-lines"></div>' +
      '<div class="g24-modal-err" id="sv-err" role="alert"></div>' +
      '<button class="g24-btn" type="submit" id="sv-submit" style="width:100%">' + ico(edit ? 'check' : 'rocket') + (edit ? 'Save changes' : 'Deploy endpoint') + '</button>' +
      '<p class="g24-hint">' + (edit ? 'New workers start with the new settings.' : 'Billed by the second from your wallet, only while workers are on.') + '</p></aside>';

    return '<form id="g24-ep-form" class="g24-sv-form" novalidate><div class="g24-sv-main">' + main + '</div>' + side + '</form>';
  }

  function svSync() {
    var form = document.getElementById('g24-ep-form');
    if (!form) return;
    form.querySelectorAll('.g24-pool').forEach(function (b) {
      var i = sv.sel.indexOf(b.dataset.id);
      b.setAttribute('aria-pressed', String(i > -1));
      b.querySelector('.g24-pool-n').textContent = i > -1 ? String(i + 1) : '';
    });
    var count = Math.max(1, parseInt(form.gpu_count.value, 10) || 1);
    var min = Math.max(0, parseInt(form.min_workers.value, 10) || 0);
    var max = Math.max(1, parseInt(form.max_workers.value, 10) || 1);
    var prices = sv.sel.map(function (id) { var p = svPool(id); return p ? p.kobo * count : 0; });
    var lo = prices.length ? Math.min.apply(null, prices) : 0, hi = prices.length ? Math.max.apply(null, prices) : 0;
    document.getElementById('sv-price').textContent = prices.length ? (lo === hi ? hourly(hi) : naira(lo) + ' – ' + hourly(hi)) : 'Choose a GPU';
    var lines = [
      ['GPU', sv.sel.length ? sv.sel.map(svPoolName).join('<br>') : '—'],
      ['Workers', 'Up to ' + max + (min ? ' · ' + min + ' always on' : '')],
      ['Idle cost', min ? hourly(hi * min) + ' for always-on workers' : '₦0 · stops when idle'],
      ['Per minute', prices.length ? naira(Math.max(1, Math.round(hi / 60))) : '—'],
    ];
    document.getElementById('sv-lines').innerHTML = lines.map(function (l) { return '<div><span>' + l[0] + '</span><b>' + l[1] + '</b></div>'; }).join('');
  }

  function svCollect(form) {
    var body = {
      name: form.name.value.trim(),
      pools: sv.sel.slice(),
      max_workers: Number(form.max_workers.value), min_workers: Number(form.min_workers.value), gpu_count: Number(form.gpu_count.value),
      idle_timeout: Number(form.idle_timeout.value), exec_timeout: Number(form.exec_timeout.value),
      flashboot: form.flashboot.checked,
      scaling_type: form.scaling_type.value, scaling_value: Number(form.scaling_value.value),
      disk: Number(form.disk.value),
    };
    if (form.image && form.image.value != null && form.image.tagName === 'INPUT') body.image = form.image.value.trim();
    if (form.args) body.args = form.args.value;
    var t = form.querySelector('input[name="type"]:checked');
    if (t) body.type = t.value;
    var env = {}, missing = '';
    form.querySelectorAll('.g24-env-row').forEach(function (r) {
      var k = r.querySelector('[name="env_k"]').value.trim(), vEl = r.querySelector('[name="env_v"]');
      if (!k) return;
      if (vEl.dataset.required && !vEl.value.trim() && !missing) missing = k;
      if (vEl.value !== '') env[k] = vEl.value;
    });
    body.env = env;
    if (!body.name) throw new Error('Give the endpoint a name.');
    if (!body.pools.length) throw new Error('Choose at least one GPU.');
    if (missing) throw new Error('This worker needs a value for ' + missing + '.');
    return body;
  }

  function svSubmit(form) {
    var err = document.getElementById('sv-err'), btn = document.getElementById('sv-submit');
    err.textContent = '';
    var body, f = sv.form || {};
    try { body = svCollect(form); } catch (e) { err.textContent = e.message; var adv = form.querySelector('.g24-sv-adv'); if (adv && /needs a value/.test(e.message)) adv.open = true; return; }
    var edit = f.mode === 'edit';
    if (!edit && f.hub) body.hub_id = f.hub.id;
    btn.disabled = true;
    var label = btn.innerHTML;
    btn.textContent = edit ? 'Saving…' : 'Deploying…';
    api(edit ? 'endpoints/' + encodeURIComponent(f.ep.id) : 'endpoints', { method: edit ? 'PATCH' : 'POST', body: body }).then(function (e) {
      toast(edit ? 'Settings saved' : 'Endpoint deployed');
      state.me = null;
      if (edit) { sv.ep = null; render(); } else { sv.tab = 'overview'; go('endpoints/' + encodeURIComponent(e.id)); }
    }).catch(function (e) {
      err.textContent = e.message;
      btn.disabled = false;
      btn.innerHTML = label;
    });
  }

  async function viewEndpointConfig(hubId, hf) {
    await svOptions();
    var hub = null, cfg = { mode: 'new' };
    if (hf) {
      hubId = (sv.opts.runners || {})[hf.task];
      if (!hubId) throw new Error('Hugging Face models cannot be deployed right now. Please try again shortly.');
    }
    if (hubId !== 'custom') hub = await api('serverless/hub/' + encodeURIComponent(hubId));
    if (hf) {
      cfg.preset = {}; cfg.presetHelp = { HF_TOKEN: 'Only for gated or private models. Paste a read token from your Hugging Face account settings.' };
      cfg.preset[hf.task === 'embed' ? 'MODEL_NAMES' : 'MODEL_NAME'] = hf.model;
      cfg.preset.HF_TOKEN = '';
      cfg.name = svSlug(hf.model.split('/').pop());
      hub = Object.assign({}, hub, { name: hf.model, description: (hf.task === 'embed' ? 'Embedding model' : 'Chat and text model') + ' from Hugging Face, served through an OpenAI-compatible endpoint. The model downloads the first time a worker starts.', official: false, deploys: 0, version: 'Hugging Face', category: hf.task === 'embed' ? 'embedding' : 'language', license: '', readme: '' });
    }
    cfg.hub = hub;
    var head = hub
      ? '<div class="g24-card g24-sv-hero"><span class="g24-hub-ico ' + esc(hub.category) + '">' + ico({ language: 'brain', image: 'image', video: 'video', audio: 'mic', embedding: 'code' }[hub.category] || 'cpu') + '</span>' +
        '<div class="grow"><strong>' + esc(hub.name) + (hub.official ? ' <span class="g24-pill accent">Official</span>' : '') + '</strong><p>' + esc(hub.description) + '</p>' +
        '<div class="g24-chips">' + (hub.version ? '<span class="g24-chip">' + esc(hub.version.slice(0, 24)) + '</span>' : '') + (hub.deploys ? '<span class="g24-chip">' + svCount(hub.deploys) + ' deploys</span>' : '') +
        (hub.min_vram_gb ? '<span class="g24-chip">Needs ' + hub.min_vram_gb + ' GB GPU</span>' : '') + (hub.license ? '<span class="g24-chip">' + esc(hub.license) + '</span>' : '') + '</div></div></div>'
      : '';
    var about = hub && hub.readme ? '<details class="g24-card g24-sv-sec g24-sv-adv g24-sv-readme"><summary><h3>About this worker</h3><span class="g24-muted">How to call it and what it returns</span>' + ico('chevron') + '</summary><div class="g24-md">' + svMd(hub.readme) + '</div></details>' : '';
    return '<div class="g24-enter">' + pageHead(hub ? 'Deploy ' + hub.name : 'Custom Docker image', hub ? 'Everything is filled in. Check the GPU and press Deploy.' : 'Run your own worker image as an endpoint.', '<a class="g24-btn ghost" href="#/endpoints/new' + (hf ? '/hf' : '') + '">Back</a>') +
      head + (hf ? '<div class="g24-card g24-sv-note">' + ico('spark') + '<div class="grow"><strong>Pick a GPU with enough memory for this model</strong><p class="g24-muted">As a guide: models up to 7B fit on 24 GB, 13B to 34B need 48 GB, and 70B needs 80 GB or more than one GPU.</p></div></div>' : '') + svForm(cfg) + about + '</div>';
  }

  /* A small, safe Markdown reader for worker guides. Everything is escaped first. */
  function svMd(md) {
    var out = [], inCode = false, code = [], list = null, para = [];
    function inline(t) {
      return esc(t)
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>')
        .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer nofollow">$1</a>');
    }
    function flush() {
      if (para.length) { out.push('<p>' + inline(para.join(' ')) + '</p>'); para = []; }
      if (list) { out.push('<' + list.tag + '>' + list.items.map(function (i) { return '<li>' + inline(i) + '</li>'; }).join('') + '</' + list.tag + '>'); list = null; }
    }
    String(md || '').split(/\r?\n/).forEach(function (line) {
      if (/^\s*```/.test(line)) {
        if (inCode) { out.push('<pre class="g24-code">' + esc(code.join('\n')) + '</pre>'); code = []; inCode = false; } else { flush(); inCode = true; }
        return;
      }
      if (inCode) { code.push(line); return; }
      var m;
      if ((m = /^(#{1,6})\s+(.*)$/.exec(line))) { flush(); out.push('<h' + Math.min(6, m[1].length + 2) + '>' + inline(m[2].replace(/#+\s*$/, '')) + '</h' + Math.min(6, m[1].length + 2) + '>'); return; }
      if ((m = /^\s*([-*+]|\d+\.)\s+(.*)$/.exec(line))) {
        var tag = /\d/.test(m[1]) ? 'ol' : 'ul';
        if (para.length) { out.push('<p>' + inline(para.join(' ')) + '</p>'); para = []; }
        if (!list || list.tag !== tag) { flush(); list = { tag: tag, items: [] }; }
        list.items.push(m[2]);
        return;
      }
      if (/^\s*\|/.test(line)) {
        flush();
        if (/^\s*\|[\s:|-]+\|\s*$/.test(line)) return;
        out.push('<div class="g24-md-row">' + line.replace(/^\s*\||\|\s*$/g, '').split('|').map(function (c) { return '<span>' + inline(c.trim()) + '</span>'; }).join('') + '</div>');
        return;
      }
      if (!line.trim() || /^\s*([-*_]\s*){3,}$/.test(line)) { flush(); return; }
      para.push(line.trim());
    });
    if (inCode && code.length) out.push('<pre class="g24-code">' + esc(code.join('\n')) + '</pre>');
    flush();
    return out.join('');
  }

  /* Endpoint page */

  function svKv(label, value) { return '<div class="g24-sv-kv"><span>' + label + '</span><b>' + value + '</b></div>'; }
  function svUrlRow(method, label, url) {
    return '<div class="g24-sv-url"><span class="g24-chip">' + method + '</span><div class="grow"><small>' + label + '</small><code>' + esc(url) + '</code></div>' + copyBtn(url, 'Address copied') + '</div>';
  }

  function svOverview(e) {
    var h = e.health || {}, hw = h.workers || {}, hj = h.jobs || {}, w = e.workers || {};
    var pools = (e.gpu && e.gpu.pools) || [];
    var stats = '<div class="g24-grid stats" style="margin-bottom:14px">' +
      statCard('Workers running', hw.running || 0, 'int', (hw.idle || 0) + ' idle · ' + (hw.initializing || 0) + ' starting', 'server') +
      statCard('In queue', hj.inQueue || 0, 'int', (hj.inProgress || 0) + ' in progress', 'inbox') +
      statCard('Completed', hj.completed || 0, 'int', (hj.failed || 0) + ' failed', 'check') +
      statCard('Spent so far', e.usage_kobo || 0, 'naira', hourly(e.hour_kobo) + ' while running', 'wallet') + '</div>';
    var u = e.urls || {};
    var urls = e.type === 'LOAD_BALANCER'
      ? svUrlRow('GET', 'Health', u.health)
      : svUrlRow('POST', 'Run and get a job id', u.run) + svUrlRow('POST', 'Run and wait for the result', u.runsync) + svUrlRow('GET', 'Job status and result', u.status) + svUrlRow('POST', 'Cancel a job', u.cancel) + svUrlRow('GET', 'Health', u.health);
    var envN = e.env ? Object.keys(e.env).length : 0;
    return stats + '<div class="g24-grid two"><div class="g24-card"><h3>Endpoint address</h3><p class="g24-muted" style="margin-bottom:10px">Send requests here with your <a href="#/api-keys">API key</a> in the Authorization header.</p>' + urls + '</div>' +
      '<div class="g24-card"><h3>Configuration</h3>' +
        svKv('Endpoint ID', '<code>' + esc(e.id) + '</code>') +
        svKv('Runs', esc(e.hub || imageLabel(e.image))) +
        svKv('Type', e.type === 'LOAD_BALANCER' ? 'Load balancer' : 'Queue') +
        svKv('GPU', pools.map(svPoolName).join('<br>') || '—') +
        svKv('GPUs per worker', (e.gpu && e.gpu.count) || 1) +
        svKv('Workers', w.max === 0 ? 'Paused · ' + (e.saved_max || 1) + ' max when resumed' : (w.min || 0) + ' active · ' + (w.max != null ? w.max : '?') + ' max') +
        svKv('Idle timeout', (w.idleTimeout != null ? w.idleTimeout : '?') + ' s') +
        svKv('Execution timeout', e.timeout_s ? svDur(e.timeout_s) : '—') +
        svKv('Fast start', e.flashboot ? 'On' : 'Off') +
        svKv('Environment variables', envN) +
        '<button class="g24-btn ghost sm" type="button" data-action="sv-tab" data-tab="settings" style="margin-top:12px">' + ico('gear') + 'Edit settings</button></div></div>';
  }

  function svRequests(e) {
    if (e.type === 'LOAD_BALANCER') return '<div class="g24-card">' + emptyState('Load balancer endpoint', 'This endpoint sends requests straight to the HTTP server inside your image, so there is no job queue to test here.') + '</div>';
    var saved = '';
    try { saved = sessionStorage.getItem('g24_sv_in_' + e.id) || ''; } catch (x) {}
    return '<div class="g24-grid g24-sv-req"><div class="g24-card"><h3>Request</h3>' +
      '<div class="g24-field"><label for="sv-input">Input (JSON)</label><textarea class="g24-textarea code" id="sv-input" rows="12" spellcheck="false">' + esc(saved || '{\n  "input": {\n    "prompt": "Hello"\n  }\n}') + '</textarea>' +
      '<div class="g24-hint">The first request can take a minute or more while a worker starts and loads the model.</div></div>' +
      '<div class="g24-actions"><button class="g24-btn" type="button" data-action="sv-run" data-mode="run">' + ico('play') + 'Run</button>' +
      '<button class="g24-btn ghost" type="button" data-action="sv-run" data-mode="runsync">Run and wait</button>' +
      '<button class="g24-btn ghost" type="button" data-action="sv-cancel" id="sv-cancel" hidden>' + ico('stop') + 'Cancel</button>' +
      '<button class="g24-btn ghost" type="button" data-action="sv-purge" style="margin-left:auto">Clear queue</button></div></div>' +
      '<div class="g24-card"><h3>Response <span id="sv-job-st"></span></h3><div class="g24-sv-jobline" id="sv-job-line">Nothing sent yet.</div>' +
      '<pre class="g24-code g24-sv-out" id="sv-out">{}</pre></div></div>';
  }

  function svWorkers(e) {
    var list = e.worker_list || [];
    var hw = (e.health && e.health.workers) || {};
    var chips = ['running', 'idle', 'ready', 'initializing', 'throttled', 'unhealthy'].filter(function (k) { return hw[k] != null; }).map(function (k) {
      return '<span class="g24-chip">' + ({ running: 'Running', idle: 'Idle', ready: 'Ready', initializing: 'Starting', throttled: 'Waiting for GPU', unhealthy: 'Unhealthy' }[k]) + ' ' + hw[k] + '</span>';
    }).join('');
    var rows = list.length ? '<div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>Worker</th><th>Status</th><th>GPU</th><th>Uptime</th></tr></thead><tbody>' + list.map(function (x) {
      var s = String(x.status || '').toUpperCase();
      var pill = s === 'RUNNING' ? '<span class="g24-pill ok">Running</span>' : (s === 'IDLE' || s === 'READY' ? '<span class="g24-pill">Idle</span>' : '<span class="g24-pill warn">' + esc(s ? s.charAt(0) + s.slice(1).toLowerCase() : 'Unknown') + '</span>');
      return '<tr><td><code>' + esc(x.id) + '</code></td><td>' + pill + (x.stale ? ' <span class="g24-pill warn">Old settings</span>' : '') + '</td><td>' + esc(String(x.gpu || '—').replace(/^NVIDIA\s+(GeForce\s+)?/i, '')) + '</td><td>' + (x.uptime != null ? svDur(x.uptime) : '—') + '</td></tr>';
    }).join('') + '</tbody></table></div>' : emptyState('No workers on right now', (e.workers || {}).max === 0 ? 'This endpoint is paused. Resume it to accept requests.' : 'Workers start when a request arrives and stop after the idle timeout.');
    return '<div class="g24-card">' + (chips ? '<div class="g24-chips" style="margin-bottom:12px">' + chips + '</div>' : '') + rows + '</div>';
  }

  function svBars(records, key, fmt, cls) {
    var max = Math.max.apply(null, records.map(function (r) { return r[key] || 0; }).concat([1]));
    return '<div class="g24-mbars">' + records.map(function (r, i) {
      var v = r[key] || 0;
      return '<i class="' + (cls || '') + (v ? '' : ' zero') + '" style="--h:' + Math.max(2, Math.round(v / max * 100)) + '%;--i:' + i + '" title="' + esc(dateStr(r.time)) + ': ' + esc(fmt ? fmt(v) : v) + '"></i>';
    }).join('') + '</div><div class="g24-mbars-x"><span>' + esc(dateStr(records[0].time)) + '</span><span>' + esc(dateStr(records[records.length - 1].time)) + '</span></div>';
  }
  function svMetricsHtml() {
    var m = sv.metrics;
    var seg = '<div class="g24-seg">' + [[6, '6 hours'], [24, '24 hours'], [168, '7 days']].map(function (x) {
      return '<button type="button" data-action="sv-hours" data-h="' + x[0] + '" aria-pressed="' + (sv.hours === x[0]) + '">' + x[1] + '</button>';
    }).join('') + '</div>';
    if (!m) return '<div class="g24-card"><div class="g24-sv-mhead"><h3>Requests</h3>' + seg + '</div><div class="g24-skel" style="height:180px"></div></div>';
    if (m.error) return '<div class="g24-card"><div class="g24-sv-mhead"><h3>Requests</h3>' + seg + '</div>' + emptyState('Metrics are not available yet', m.error) + '</div>';
    var r = m.records || [];
    var tot = r.reduce(function (a, x) { a.req += x.requests; a.ok += x.completed; a.bad += x.failed; a.ex += x.exec_ms * x.requests; a.dl += x.delay_ms * x.requests; return a; }, { req: 0, ok: 0, bad: 0, ex: 0, dl: 0 });
    if (!r.length || !tot.req) return '<div class="g24-card"><div class="g24-sv-mhead"><h3>Requests</h3>' + seg + '</div>' + emptyState('No requests in this period', 'Send a request from the Requests tab or from your code and it will show up here.') + '</div>';
    return '<div class="g24-grid stats" style="margin-bottom:14px">' +
      statCard('Requests', tot.req, 'int', 'In this period', 'inbox') + statCard('Completed', tot.ok, 'int', tot.req ? Math.round(tot.ok / tot.req * 100) + '% success' : '', 'check') +
      statCard('Failed', tot.bad, 'int', 'Errors and timeouts', 'shield') +
      '<div class="g24-card g24-stat lift"><div class="g24-stat-ico">' + ico('clock') + '</div><span>Average run time</span><b>' + svMs(tot.ex / tot.req) + '</b><small>' + svMs(tot.dl / tot.req) + ' average wait</small></div></div>' +
      '<div class="g24-card" style="margin-bottom:14px"><div class="g24-sv-mhead"><h3>Requests</h3>' + seg + '</div>' + svBars(r, 'requests') + '</div>' +
      '<div class="g24-grid g24-sv-req"><div class="g24-card"><h3>Run time</h3>' + svBars(r, 'exec_ms', svMs, 'alt') + '</div><div class="g24-card"><h3>Wait before start</h3>' + svBars(r, 'delay_ms', svMs, 'warn') + '</div></div>';
  }
  function svLoadMetrics() {
    var id = sv.epId;
    sv.metrics = null;
    api('endpoints/' + encodeURIComponent(id) + '/metrics?hours=' + sv.hours).then(function (m) { sv.metrics = m; }, function (e) { sv.metrics = { error: e.message }; }).then(function () {
      if (sv.epId === id && sv.tab === 'metrics') svPaint();
    });
  }

  function svSnippets(e) {
    var u = e.urls || {}, key = freshKey ? freshKey.key : 'YOUR_API_KEY';
    if (e.type === 'LOAD_BALANCER') return { curl: [['Check health', 'curl ' + u.health + ' \\\n  -H "Authorization: Bearer ' + key + '"']], python: [], node: [] };
    var st = String(u.status || '').replace('{job_id}', '');
    return {
      curl: [
        ['Run and wait for the result', 'curl -X POST ' + u.runsync + ' \\\n  -H "Authorization: Bearer ' + key + '" \\\n  -H "Content-Type: application/json" \\\n  -d \'{"input": {"prompt": "Hello"}}\''],
        ['Run in the background', 'curl -X POST ' + u.run + ' \\\n  -H "Authorization: Bearer ' + key + '" \\\n  -H "Content-Type: application/json" \\\n  -d \'{"input": {"prompt": "Hello"}}\''],
        ['Check a job', 'curl ' + st + 'JOB_ID \\\n  -H "Authorization: Bearer ' + key + '"'],
      ],
      python: [
        ['Run a job and wait for it (pip install requests)', 'import time, requests\n\nBASE = "' + String(u.run || '').replace(/\/run$/, '') + '"\nHEADERS = {"Authorization": "Bearer ' + key + '"}\n\njob = requests.post(f"{BASE}/run", headers=HEADERS,\n                    json={"input": {"prompt": "Hello"}}).json()\n\nwhile True:\n    r = requests.get(f"{BASE}/status/{job[\'id\']}", headers=HEADERS).json()\n    if r["status"] in ("COMPLETED", "FAILED", "CANCELLED", "TIMED_OUT"):\n        break\n    time.sleep(2)\n\nprint(r["status"], r.get("output"))'],
      ],
      node: [
        ['Run a job and wait for it (Node 18 or newer)', 'const BASE = "' + String(u.run || '').replace(/\/run$/, '') + '";\nconst headers = {\n  Authorization: "Bearer ' + key + '",\n  "Content-Type": "application/json",\n};\n\nconst job = await fetch(`${BASE}/run`, {\n  method: "POST",\n  headers,\n  body: JSON.stringify({ input: { prompt: "Hello" } }),\n}).then((r) => r.json());\n\nlet r;\ndo {\n  await new Promise((s) => setTimeout(s, 2000));\n  r = await fetch(`${BASE}/status/${job.id}`, { headers }).then((x) => x.json());\n} while (!["COMPLETED", "FAILED", "CANCELLED", "TIMED_OUT"].includes(r.status));\n\nconsole.log(r.status, r.output);'],
      ],
    };
  }
  function svCode(e) {
    var sn = svSnippets(e);
    var langs = [['curl', 'cURL'], ['python', 'Python'], ['node', 'JavaScript']].filter(function (l) { return sn[l[0]].length; });
    if (!sn[sv.lang] || !sn[sv.lang].length) sv.lang = 'curl';
    var about = e.hub_id ? '<details class="g24-card g24-sv-sec g24-sv-adv g24-sv-readme" id="sv-about"' + (sv.about[e.hub_id] ? ' open' : '') + '><summary data-hub="' + esc(e.hub_id) + '"><h3>Guide for ' + esc(e.hub) + '</h3><span class="g24-muted">Inputs this worker accepts</span>' + ico('chevron') + '</summary><div class="g24-md" id="sv-about-body">' + (sv.about[e.hub_id] ? svMd(sv.about[e.hub_id]) : '<div class="g24-skel" style="height:120px"></div>') + '</div></details>' : '';
    return '<div class="g24-card" style="margin-bottom:14px"><div class="g24-sv-mhead"><h3>Call this endpoint from your code</h3><div class="g24-seg">' + langs.map(function (l) {
      return '<button type="button" data-action="sv-lang" data-lang="' + l[0] + '" aria-pressed="' + (sv.lang === l[0]) + '">' + l[1] + '</button>';
    }).join('') + '</div></div><p class="g24-muted" style="margin-bottom:12px">' + (freshKey ? 'Your new API key is already in these examples.' : 'Replace YOUR_API_KEY with a key from the <a href="#/api-keys">API keys</a> page.') + '</p>' +
      sn[sv.lang].map(function (x) { return '<div class="g24-snippet"><div class="g24-snippet-head"><span>' + esc(x[0]) + '</span>' + copyBtn(x[1], 'Code copied') + '</div><pre class="g24-pre"><code>' + esc(x[1]) + '</code></pre></div>'; }).join('') + '</div>' + about;
  }

  function svSettings(e) {
    var paused = (e.workers || {}).max === 0;
    return (paused ? '<div class="g24-card g24-sv-note">' + ico('pause') + '<div class="grow"><strong>This endpoint is paused</strong><p class="g24-muted">Resume it before changing worker settings.</p></div><button class="g24-btn sm" type="button" data-action="ep-scale" data-do="resume" data-id="' + esc(e.id) + '">' + ico('play') + 'Resume</button></div>' : svForm({ mode: 'edit', ep: e })) +
      '<div class="g24-card g24-sv-danger"><div class="grow"><strong>Delete this endpoint</strong><p class="g24-muted">Its address stops working straight away. This cannot be undone.</p></div>' +
      '<button class="g24-btn danger" type="button" data-action="ep-delete" data-id="' + esc(e.id) + '">' + ico('trash') + 'Delete endpoint</button></div>';
  }

  function svTabHtml() {
    var e = sv.ep;
    if (sv.tab === 'requests') return svRequests(e);
    if (sv.tab === 'workers') return svWorkers(e);
    if (sv.tab === 'metrics') return svMetricsHtml();
    if (sv.tab === 'code') return svCode(e);
    if (sv.tab === 'settings') return svSettings(e);
    return svOverview(e);
  }
  function svPaint() {
    var box = document.getElementById('sv-tab');
    if (!box || !sv.ep) return;
    box.innerHTML = svTabHtml();
    document.querySelectorAll('[data-action="sv-tab"][role="tab"]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.tab === sv.tab)); });
    var st = document.getElementById('sv-status');
    if (st) st.innerHTML = svStatus(sv.ep);
    animateCounts(box);
    if (sv.tab === 'settings') svSync();
    if (sv.tab === 'requests' && sv.job && sv.job.ep === sv.ep.id) svJobPaint();
  }
  function svTick() {
    if (!sv.epId || currentRoute() !== 'endpoints/' + sv.epId) { clearInterval(sv.timer); sv.timer = null; return; }
    if (document.hidden || (sv.tab !== 'overview' && sv.tab !== 'workers')) return;
    var id = sv.epId;
    api('endpoints/' + encodeURIComponent(id)).then(function (e) {
      if (sv.epId !== id || !sv.ep || (sv.tab !== 'overview' && sv.tab !== 'workers')) return;
      sv.ep = e;
      var box = document.getElementById('sv-tab');
      if (!box) return;
      box.classList.add('g24-quiet');
      svPaint();
    }).catch(function () {});
  }

  async function viewEndpoint(id) {
    if (sv.epId !== id) { sv.tab = 'overview'; sv.metrics = null; sv.job = null; }
    sv.epId = id;
    var res = await Promise.all([api('endpoints/' + encodeURIComponent(id)), svOptions()]);
    var e = sv.ep = res[0];
    var paused = (e.workers || {}).max === 0;
    var acts = (paused
      ? '<button class="g24-btn" type="button" data-action="ep-scale" data-do="resume" data-id="' + esc(e.id) + '">' + ico('play') + 'Resume</button>'
      : '<button class="g24-btn ghost" type="button" data-action="ep-scale" data-do="pause" data-id="' + esc(e.id) + '">' + ico('pause') + 'Pause</button>') +
      '<a class="g24-btn ghost" href="#/endpoints">All endpoints</a>';
    var tabs = SV_TABS.map(function (t) {
      return '<button type="button" role="tab" data-action="sv-tab" data-tab="' + t[0] + '" aria-pressed="' + (sv.tab === t[0]) + '">' + t[1] + '</button>';
    }).join('');
    if (sv.timer) clearInterval(sv.timer);
    sv.timer = setInterval(svTick, 12000);
    if (sv.tab === 'metrics') setTimeout(svLoadMetrics, 0);
    return '<div class="g24-enter"><div class="g24-page-head g24-sv-head"><div><h2>' + esc(e.name) + ' <span id="sv-status">' + svStatus(e) + '</span></h2><p>' + esc(e.hub || imageLabel(e.image)) + ' · <code>' + esc(e.id) + '</code></p></div>' +
      '<div class="g24-actions">' + acts + '</div></div>' +
      '<div class="g24-htabs g24-sv-tabs" role="tablist" aria-label="Endpoint sections">' + tabs + '</div>' +
      '<div id="sv-tab">' + svTabHtml() + '</div></div>';
  }

  /* Requests tab: send a job and follow it */

  var SV_DONE = { COMPLETED: 1, FAILED: 1, CANCELLED: 1, TIMED_OUT: 1 };
  function svJobPaint() {
    var j = sv.job, out = document.getElementById('sv-out'), line = document.getElementById('sv-job-line'), st = document.getElementById('sv-job-st'), cancel = document.getElementById('sv-cancel');
    if (!j || !out) return;
    var s = String(j.status || 'IN_QUEUE').toUpperCase();
    st.innerHTML = s === 'COMPLETED' ? '<span class="g24-pill ok">Completed</span>' : (SV_DONE[s] || s === 'ERROR' ? '<span class="g24-pill danger">' + esc(s === 'ERROR' ? 'Error' : s.charAt(0) + s.slice(1).toLowerCase().replace('_', ' ')) + '</span>' : '<span class="g24-pill warn"><i class="g24-live-dot"></i>' + (s === 'IN_PROGRESS' ? 'Running' : 'In queue') + '</span>');
    var secs = Math.round(((j.ended || Date.now()) - j.started) / 1000);
    line.textContent = (j.id ? 'Job ' + j.id + ' · ' : '') + svDur(secs) + (j.res && j.res.executionTime != null ? ' · ran for ' + svMs(j.res.executionTime) : '') + (j.res && j.res.delayTime != null ? ' · waited ' + svMs(j.res.delayTime) : '');
    out.textContent = j.res ? JSON.stringify(j.res, null, 2) : (j.error || 'Waiting for a worker…');
    if (cancel) cancel.hidden = !j.id || !!SV_DONE[s] || s === 'ERROR';
  }
  function svJobPoll() {
    var j = sv.job;
    if (!j || !j.id || SV_DONE[String(j.status).toUpperCase()]) return;
    setTimeout(function () {
      if (sv.job !== j) return;
      api('endpoints/' + encodeURIComponent(j.ep) + '/status/' + encodeURIComponent(j.id)).then(function (r) {
        if (sv.job !== j) return;
        j.res = r; j.status = r.status || j.status;
        if (SV_DONE[String(j.status).toUpperCase()]) { j.ended = Date.now(); state.me = null; }
      }).catch(function () {}).then(function () { if (sv.job === j) { svJobPaint(); svJobPoll(); } });
    }, Date.now() - j.started > 120000 ? 5000 : 2500);
  }
  function svRun(mode) {
    var ta = document.getElementById('sv-input');
    var body;
    try { body = JSON.parse(ta.value || '{}'); } catch (e) { toast('The input is not valid JSON.', 'err'); return; }
    if (!body || typeof body !== 'object' || Array.isArray(body)) { toast('The input must be a JSON object.', 'err'); return; }
    if (!('input' in body)) body = { input: body };
    try { sessionStorage.setItem('g24_sv_in_' + sv.ep.id, ta.value); } catch (e) {}
    var j = sv.job = { ep: sv.ep.id, started: Date.now(), status: 'IN_QUEUE', id: '', res: null };
    svJobPaint();
    api('endpoints/' + encodeURIComponent(j.ep) + '/' + mode + (mode === 'runsync' ? '?wait=25000' : ''), { method: 'POST', body: body }).then(function (r) {
      if (sv.job !== j) return;
      j.id = r.id || ''; j.status = r.status || (r.id ? 'IN_QUEUE' : 'ERROR'); j.res = r;
      if (!j.id || SV_DONE[String(j.status).toUpperCase()]) { j.ended = Date.now(); state.me = null; }
      svJobPaint(); svJobPoll();
    }).catch(function (e) {
      if (sv.job !== j) return;
      j.status = 'ERROR'; j.error = e.message; j.ended = Date.now();
      svJobPaint();
    });
  }

  /* Admin deposits & analytics */

  var depFilter = 'pending';
  async function viewAdminDeposits() {
    var d = await api('admin/deposits?status=' + (depFilter === 'all' ? '' : depFilter));
    var list = d.deposits || [];
    var seg = ['pending', 'paid', 'rejected', 'all'].map(function (s) {
      var label = { pending: 'Awaiting', paid: 'Credited', rejected: 'Rejected', all: 'All' }[s];
      return '<button type="button" data-action="dep-filter" data-filter="' + s + '" aria-pressed="' + (depFilter === s) + '">' + label + '</button>';
    }).join('');
    var rows = list.length ? '<div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>When</th><th>Customer</th><th>Method</th><th>Amount</th><th>Details</th><th>Status</th><th></th></tr></thead><tbody>' +
      list.map(function (x) {
        var actions = x.status === 'pending'
          ? '<button class="g24-btn sm" type="button" data-action="dep-approve" data-id="' + x.id + '">' + ico('check') + 'Approve</button> <button class="g24-btn ghost sm" type="button" data-action="dep-reject" data-id="' + x.id + '">Reject</button>'
          : '';
        return '<tr><td>' + esc(dateStr(x.created_at, true)) + '</td><td><strong>' + esc(x.user_name || '—') + '</strong><div class="g24-muted">' + esc(x.user_email || '') + '</div></td>' +
          '<td>' + (x.method === 'manual' ? 'Bank transfer' : 'Flutterwave') + '</td><td><b>' + naira(x.amount_kobo) + '</b></td>' +
          '<td class="g24-muted">' + esc([x.bank, x.sender_name, x.reference, x.tx_ref].filter(Boolean).join(' · ')) + '</td>' +
          '<td>' + depositPill(x.status) + '</td><td style="text-align:right"><div class="g24-actions" style="justify-content:flex-end">' + actions + '</div></td></tr>';
      }).join('') + '</tbody></table></div>' : emptyState('Nothing here', depFilter === 'pending' ? 'No deposits are waiting for confirmation.' : 'No deposits in this view.');
    return '<div class="g24-enter">' + pageHead('Deposits', 'Confirm manual bank transfers and review Flutterwave payments.', '<div class="g24-seg">' + seg + '</div>') +
      '<div class="g24-card">' + rows + '</div></div>';
  }

  async function viewAdminOverview() {
    var d = await Promise.all([api('admin/analytics?range=30'), api('admin/overview'), api('admin/provider').catch(function () { return null; })]);
    var an = d[0];
    var pv = d[2];
    var pending = d[1].pending_deposits || [];
    var t = an.totals;
    var pvLine = pv ? '<div class="g24-card" style="margin-bottom:14px"><h3>RunPod account <a class="g24-muted" href="#/admin/provider" style="font-weight:500">Open</a></h3><div class="g24-muted">' +
      (pv.account ? 'Balance <b style="color:var(--text)">' + esc(usd(pv.account.balance_usd)) + '</b> · ' : 'Balance not available (<a href="#/admin/settings">add a read-only key</a>) · ') +
      'Spending ' + esc(usd(Math.max((pv.account || {}).spend_per_hr_usd || 0, pv.running_cost_hr_usd || 0))) + '/hr · Spent ' + esc(usd(((pv.spend_30d_usd || {}).pods || 0) + ((pv.spend_30d_usd || {}).endpoints || 0) + ((pv.spend_30d_usd || {}).networkvolumes || 0))) + ' in 30 days</div></div>' : '';
    return '<div class="g24-enter">' + pageHead('Admin overview', 'Platform health, revenue and deposits waiting for you.') + providerAlert(pv) + pvLine +
      '<div class="g24-grid stats" style="margin-bottom:14px">' +
        statCard('Users', t.users, 'int', 'Registered', 'users') +
        statCard('Running pods', t.running_pods, 'int', 'Right now', 'server') +
        statCard('Revenue (30 days)', t.revenue_kobo, 'naira', 'GPU usage', 'chart') +
        statCard('Awaiting deposits', t.pending_deposits, 'int', 'Need your approval', 'inbox') +
      '</div>' +
      '<div class="g24-grid two">' +
        '<div class="g24-card"><h3>Revenue · 30 days</h3>' + areaChart(an.revenue, { label: 'Daily revenue', color: '#10b981' }) + '</div>' +
        '<div class="g24-card"><h3>Running pods by GPU</h3>' + donut(an.by_gpu) + '</div>' +
      '</div>' +
      '<div class="g24-card" style="margin-top:14px"><h3>Deposits waiting for confirmation <a class="g24-muted" href="#/admin/deposits" style="font-weight:500">Open queue</a></h3>' +
        (pending.length ? '<div class="g24-list">' + pending.slice(0, 6).map(function (x) {
          return '<div class="g24-row"><div class="grow"><strong>' + esc(x.user_name || 'Customer') + '</strong><div class="g24-muted">' + naira(x.amount_kobo) + ' · ' + esc(x.sender_name || x.method) + ' · ' + esc(dateStr(x.created_at, true)) + '</div></div>' +
            '<button class="g24-btn sm" type="button" data-action="dep-approve" data-id="' + x.id + '">' + ico('check') + 'Approve</button></div>';
        }).join('') + '</div>' : emptyState('All caught up', 'No deposits are waiting.')) + '</div></div>';
  }

  function usd(v) { return '$' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function providerAlert(pv) {
    var a = pv && pv.account;
    if (!a) return '';
    var burn = Math.max(a.spend_per_hr_usd || 0, pv.running_cost_hr_usd || 0);
    var hours = burn > 0 ? a.balance_usd / burn : Infinity;
    if (a.balance_usd > 25 && hours > 24) return '';
    return '<div class="g24-banner" style="margin-bottom:14px"><span style="color:var(--text)"><b>RunPod balance is low: ' + usd(a.balance_usd) + '</b>' +
      (isFinite(hours) ? ' · about ' + (hours < 1 ? Math.round(hours * 60) + ' minutes' : Math.round(hours) + ' hours') + ' left at the current spend.' : '.') +
      ' RunPod stops every pod, including customers\' pods, when it reaches zero.</span>' +
      '<a class="g24-btn sm" href="https://www.runpod.io/console/user/billing" target="_blank" rel="noopener">Top up RunPod</a></div>';
  }

  async function viewAdminProvider() {
    var pv = await api('admin/provider');
    var a = pv.account;
    var rate = pv.usd_ngn_rate || 0;
    var burn = a ? Math.max(a.spend_per_hr_usd || 0, pv.running_cost_hr_usd || 0) : (pv.running_cost_hr_usd || 0);
    var hours = a && burn > 0 ? a.balance_usd / burn : null;
    var sp = pv.spend_30d_usd || {};
    var total30 = (sp.pods || 0) + (sp.endpoints || 0) + (sp.networkvolumes || 0);
    function card(label, big, sub, icon) {
      return '<div class="g24-card g24-stat lift"><div class="g24-stat-ico">' + ico(icon) + '</div><span>' + esc(label) + '</span><b>' + big + '</b><small>' + sub + '</small></div>';
    }
    var balCard = a
      ? card('RunPod balance', esc(usd(a.balance_usd)), rate ? '≈ ' + esc(naira(a.balance_usd * rate * 100, 0)) : 'Prepaid credit', 'bank')
      : card('RunPod balance', '—', pv.account_key_set ? esc((pv.account_error || {}).message || 'Could not read the balance.') : '<a href="#/admin/settings">Add a read-only key</a> to show it', 'bank');
    var timeLeft = hours === null ? '—' : (!isFinite(hours) || burn <= 0 ? 'No spend' : hours < 1 ? Math.round(hours * 60) + ' min' : hours < 72 ? Math.round(hours) + ' hours' : Math.round(hours / 24) + ' days');
    var running = (pv.pods || []).filter(function (p) { return p.status === 'RUNNING'; });
    var pods = pv.pods || [];
    var podRows = pods.length ? '<div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>Pod</th><th>GPU</th><th>Status</th><th>Cost</th><th>Belongs to</th></tr></thead><tbody>' +
      pods.map(function (p) {
        var owner = p.known ? (p.owner ? 'GPU24 · user #' + p.owner.user_id : 'GPU24') : '<span class="g24-pill warn">Not a GPU24 pod</span>';
        return '<tr><td><strong>' + esc(p.name || p.id) + '</strong><div class="g24-muted">' + esc(p.id) + (p.created_at ? ' · ' + esc(dateStr(p.created_at, true)) : '') + '</div></td>' +
          '<td>' + (p.gpu_count > 1 ? p.gpu_count + '× ' : '') + esc(p.gpu || '—') + '</td><td>' + statusPill(p.status) + '</td>' +
          '<td>' + (p.status === 'RUNNING' ? esc(usd(p.cost_hr_usd)) + '/hr' : '<span class="g24-muted">—</span>') + '</td><td>' + owner + '</td></tr>';
      }).join('') + '</tbody></table></div>' : emptyState('No pods', 'There are no pods on the RunPod account.');
    return '<div class="g24-enter">' + pageHead('RunPod account', 'Balance, spending and every pod on the GPU account. Only admins see this page.',
        '<button class="g24-btn ghost sm" type="button" data-action="provider-refresh">Refresh</button>' +
        '<a class="g24-btn sm" href="https://www.runpod.io/console/user/billing" target="_blank" rel="noopener">Open RunPod billing</a>') +
      providerAlert(pv) +
      '<div class="g24-grid stats" style="margin-bottom:14px">' +
        balCard +
        card('Spending now', esc(usd(burn)) + '<small style="font-size:.5em">/hr</small>', running.length + ' pod' + (running.length === 1 ? '' : 's') + ' running' + (rate ? ' · ≈ ' + esc(naira(burn * rate * 100, 0)) + '/hr' : ''), 'chart') +
        card('Time left', esc(timeLeft), a ? 'At the current spend' : 'Needs the balance', 'clock') +
        card('Spent · 30 days', esc(usd(total30)), 'Pods ' + esc(usd(sp.pods)) + ' · Serverless ' + esc(usd(sp.endpoints)) + ' · Storage ' + esc(usd(sp.networkvolumes)), 'wallet') +
      '</div>' +
      '<div class="g24-card"><h3>Daily RunPod spend · 30 days <span class="g24-muted" style="font-weight:500">Today ' + esc(usd(pv.spend_today_usd)) + '</span></h3>' +
        barChart(pv.spend_daily_usd || [], { label: 'Daily RunPod spend', fmt: usd }) + '</div>' +
      '<div class="g24-card" style="margin-top:14px"><h3>Pods on the RunPod account <span class="g24-muted" style="font-weight:500">' + pods.length + ' total · ' + running.length + ' running</span></h3>' +
        (pv.pods_error ? '<p class="g24-muted">' + esc(pv.pods_error) + '</p>' : podRows) + '</div>' +
      (a && a.spend_limit ? '<p class="g24-muted" style="margin-top:10px">RunPod spend limit: ' + esc(usd(a.spend_limit)) + '/hr.</p>' : '') +
      '<p class="g24-muted" style="margin-top:10px">Updated ' + esc(dateStr(String(pv.checked_at || '').slice(0, 19).replace('T', ' '))) + '. Figures are in US dollars as RunPod bills them' + (rate ? '; naira at ₦' + rate.toLocaleString('en-NG') + ' per dollar' : '') + '.</p></div>';
  }

  var adminRange = 30;
  async function viewAdminAnalytics() {
    var an = await api('admin/analytics?range=' + adminRange);
    var t = an.totals;
    return '<div class="g24-enter">' + pageHead('Platform analytics', 'Revenue, deposits and new signups.', rangeSeg(adminRange, 'admin')) +
      '<div class="g24-grid stats" style="margin-bottom:14px">' +
        statCard('Revenue', t.revenue_kobo, 'naira', 'Last ' + adminRange + ' days', 'chart') +
        statCard('Deposits credited', t.deposits_kobo, 'naira', 'Last ' + adminRange + ' days', 'wallet') +
        statCard('Customer liability', t.liability_kobo, 'naira', 'Unspent wallet balances', 'bank') +
      '</div>' +
      '<div class="g24-grid two">' +
        '<div class="g24-card"><h3>Revenue</h3>' + areaChart(an.revenue, { label: 'Revenue', color: '#10b981' }) + '</div>' +
        '<div class="g24-card"><h3>New signups</h3>' + barChart(an.signups, { label: 'New signups' }) + '</div>' +
      '</div>' +
      '<div class="g24-card" style="margin-top:14px"><h3>Deposits credited</h3>' + barChart(an.deposits, { label: 'Deposits', alt: true, fmt: naira }) + '</div></div>';
  }

  async function viewAdminUsers() {
    var d = await api('admin/users');
    var users = d.users || [];
    var rows = users.length ? '<div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>User</th><th>Email</th><th>Running</th><th>Wallet</th><th></th></tr></thead><tbody>' +
      users.map(function (u) {
        return '<tr><td><strong>' + esc(u.name) + '</strong></td><td class="g24-muted">' + esc(u.email) + '</td><td>' + u.running_pods + '</td><td><b>' + naira(u.balance_kobo) + '</b></td>' +
          '<td style="text-align:right"><button class="g24-btn ghost sm" type="button" data-action="credit" data-id="' + u.id + '" data-name="' + esc(u.name) + '">Adjust wallet</button></td></tr>';
      }).join('') + '</tbody></table></div>' : emptyState('No users yet', 'Customers will appear here after they sign up.');
    return '<div class="g24-enter">' + pageHead('Users', 'Accounts and wallet balances.') + '<div class="g24-card">' + rows + '</div></div>';
  }

  async function viewAdminPods() {
    var d = await api('pods?scope=all');
    var pods = d.pods || [];
    var rows = pods.length ? '<div class="g24-list">' + pods.map(function (p) {
      return '<div class="g24-row"><div class="grow"><strong>' + esc(p.name) + '</strong><div class="g24-muted">User #' + p.user_id + ' · ' + p.gpu_count + '× ' + esc(p.gpu_name || p.gpu_id) + ' · ' + hourly(p.rate_kobo) + '</div></div>' +
        statusPill(p.status) + '<div class="g24-actions">' + podButtons(p) + '</div></div>';
    }).join('') + '</div>' : emptyState('No pods', 'Pods launched by customers will appear here.');
    return '<div class="g24-enter">' + pageHead('All pods', 'Every pod on the platform.') + '<div class="g24-card">' + rows + '</div></div>';
  }

  async function viewAdminTransactions() {
    var d = await api('admin/transactions');
    return '<div class="g24-enter">' + pageHead('Transactions', 'Every deposit, usage charge and adjustment.') + '<div class="g24-card">' + txRows(d.transactions || []) + '</div></div>';
  }

  async function viewAdminModels() {
    var d = await api('admin/models');
    var models = d.models || [];
    var cats = d.categories || {};
    var ready = models.filter(function (m) { return m.image; }).length;
    var rows = models.map(function (m) {
      return '<tr><td><strong>' + esc(m.name) + '</strong><div class="g24-muted">' + esc(m.id) + '</div></td><td>' + esc(cats[m.category] || m.category) + '</td>' +
        '<td class="g24-muted">' + (m.image ? '<code>' + esc(m.image) + '</code>' : '<span class="g24-pill warn">Image missing</span>') + '</td>' +
        '<td>' + (m.consent_required ? 'Yes' : 'No') + '</td></tr>';
    }).join('');
    return '<div class="g24-enter">' + pageHead('Models Lab', 'Set the Docker image and settings for each free model. Models without an image show "Setup needed".') +
      '<div class="g24-grid stats" style="margin-bottom:14px">' + statCard('Models', models.length, 'int', 'In the Models Lab', 'store') + statCard('Ready to deploy', ready, 'int', 'Have an image', 'check') + statCard('Setup needed', models.length - ready, 'int', 'Missing an image', 'spark') + '</div>' +
      '<div class="g24-card" style="margin-bottom:14px"><div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>Model</th><th>Category</th><th>Docker image</th><th>Consent</th></tr></thead><tbody>' + rows + '</tbody></table></div></div>' +
      '<div class="g24-card" style="margin-bottom:14px"><h3>Find a Docker image on RunPod</h3><p class="g24-muted" style="margin-bottom:10px">Search RunPod\'s template catalogue, copy an image, then paste it into the "image" field of a model below. Community images are published by third parties.</p>' +
        '<div class="g24-form-grid"><div class="g24-field"><label for="tpl-q">Search</label><input class="g24-input" id="tpl-q" placeholder="e.g. comfyui, whisper, face"></div>' +
        '<div class="g24-field"><label for="tpl-src">List</label><select class="g24-select" id="tpl-src"><option value="official">RunPod official</option><option value="community" selected>Community</option><option value="verified">Verified</option></select></div>' +
        '<div class="g24-field"><label for="tpl-kind">Type</label><select class="g24-select" id="tpl-kind"><option value="pod">Pod images (Models Lab)</option><option value="serverless">Serverless worker images</option></select></div></div>' +
        '<button class="g24-btn ghost" type="button" data-action="tpl-search">' + ico('search') + 'Search templates</button><div id="tpl-results" style="margin-top:12px"></div></div>' +
      '<div class="g24-card"><h3>Catalogue editor (JSON)</h3><p class="g24-muted" style="margin-bottom:10px">Fields: id, name, category (voice, live, image, speech, llm, dev), summary, license, source, image, ports (e.g. "7860/http"), min_vram_gb, consent_required, tags, featured.</p>' +
        '<form id="g24-models-form" novalidate><textarea class="g24-textarea code" id="mk-json" name="json" rows="18" spellcheck="false">' + esc(d.json) + '</textarea>' +
        '<div class="g24-actions" style="margin-top:12px"><button class="g24-btn" type="submit">Save Models Lab</button><button class="g24-btn ghost" type="button" data-action="models-reset">Reset to defaults</button></div>' +
        '<div class="g24-modal-err" id="mk-err" role="alert"></div></form></div></div>';
  }

  async function viewAdminPricing() {
    var gpus = await api('gpus');
    var s = await api('admin/settings');
    var rows = (gpus.gpus || []).map(function (g) {
      return '<tr><td><strong>' + esc(g.name) + '</strong></td><td class="g24-muted">' + (g.raw_secure_usd ? '$' + Number(g.raw_secure_usd).toFixed(3) : '—') + '</td>' +
        '<td><b>' + (g.secure_kobo ? hourly(g.secure_kobo) : '—') + '</b></td><td class="g24-muted">' + (g.raw_community_usd ? '$' + Number(g.raw_community_usd).toFixed(3) : '—') + '</td>' +
        '<td><b>' + (g.community_kobo ? hourly(g.community_kobo) : '—') + '</b></td></tr>';
    }).join('');
    return '<div class="g24-enter">' + pageHead('Pricing', 'Customer price = RunPod cost (USD) × exchange rate × (1 + markup).') +
      '<div class="g24-card" style="margin-bottom:14px"><div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>GPU</th><th>RunPod secure (USD/hr)</th><th>Customer secure (₦/hr)</th><th>RunPod community (USD/hr)</th><th>Customer community (₦/hr)</th></tr></thead><tbody>' + rows + '</tbody></table></div></div>' +
      '<div class="g24-card"><h3>Rate and markup</h3><form id="g24-pricing" novalidate>' +
        '<div class="g24-form-grid"><div class="g24-field"><label for="p-rate">USD → NGN rate</label><input class="g24-input" id="p-rate" name="usd_ngn_rate" type="number" min="1" step="1" value="' + esc(s.usd_ngn_rate) + '"></div>' +
        '<div class="g24-field"><label for="p-markup">Markup (%)</label><input class="g24-input" id="p-markup" name="markup_percent" type="number" min="0" max="500" value="' + esc(s.markup_percent) + '"></div></div>' +
        '<div class="g24-form-grid"><div class="g24-field"><label for="p-volrun">Volume storage, pod running (USD per GB per month)</label><input class="g24-input" id="p-volrun" name="volume_run_usd_gb_month" type="number" min="0" max="10" step="0.01" value="' + esc(s.volume_run_usd_gb_month) + '"></div>' +
        '<div class="g24-field"><label for="p-volstop">Volume storage, pod stopped (USD per GB per month)</label><input class="g24-input" id="p-volstop" name="volume_usd_gb_month" type="number" min="0" max="10" step="0.01" value="' + esc(s.volume_usd_gb_month) + '"></div></div>' +
        '<p class="g24-hint" style="margin-bottom:12px">Update the rate when the naira moves. Prices refresh within a few minutes.</p>' +
        '<button class="g24-btn" type="submit">Save pricing</button></form></div></div>';
  }

  async function viewAdminSettings() {
    var s = await api('admin/settings');
    var hook = C.restUrl.replace(/\/$/, '') + '/flutterwave/webhook';
    return '<div class="g24-enter">' + pageHead('Platform settings', 'Payments, RunPod, bank accounts and limits.') +
      '<form id="g24-settings" novalidate><div class="g24-grid two">' +
        '<div class="g24-card"><h3>Bank transfer</h3>' +
          '<div class="g24-field"><label for="s-banks">Bank accounts</label><textarea class="g24-textarea" id="s-banks" name="bank_accounts" rows="4" placeholder="Bank | Account name | Account number">' + esc(s.bank_accounts) + '</textarea><span class="g24-hint">One per line: Bank | Account name | Account number</span></div>' +
          '<div class="g24-form-grid"><div class="g24-field"><label for="s-min">Minimum deposit (₦)</label><input class="g24-input" id="s-min" name="deposit_min_naira" type="number" value="' + esc(s.deposit_min_naira) + '"></div>' +
          '<div class="g24-field"><label for="s-wa">WhatsApp number</label><input class="g24-input" id="s-wa" name="whatsapp" placeholder="2348012345678" value="' + esc(s.whatsapp) + '"></div></div>' +
          '<div class="g24-field"><label for="s-tg">Telegram username</label><input class="g24-input" id="s-tg" name="telegram" placeholder="@yourusername" value="' + esc(s.telegram || '') + '"><span class="g24-hint">Users get a button to send their payment screenshot to this Telegram account after a bank transfer.</span></div>' +
        '</div>' +
        '<div class="g24-card"><h3>Flutterwave</h3>' +
          '<div class="g24-field"><label for="s-fpk">Public key</label><input class="g24-input" id="s-fpk" name="flw_public_key" value="' + esc(s.flw_public_key) + '"></div>' +
          '<div class="g24-field"><label for="s-fsk">Secret key</label><input class="g24-input" id="s-fsk" name="flw_secret_key" type="password" autocomplete="off" placeholder="' + esc(s.flw_secret_masked || 'FLWSECK-…') + '"><span class="g24-hint">Leave blank to keep the saved key.</span></div>' +
          '<div class="g24-field"><label for="s-fwh">Webhook secret hash</label><input class="g24-input" id="s-fwh" name="flw_webhook_hash" type="password" autocomplete="off" placeholder="' + (s.flw_webhook_set ? 'Saved · enter to replace' : 'Set in Flutterwave dashboard') + '"></div>' +
          '<div class="g24-field"><span class="g24-label">Webhook URL</span><div class="g24-secret" style="font-size:12px">' + esc(hook) + '</div><span class="g24-hint">Add this URL in your Flutterwave dashboard, with the same secret hash.</span></div>' +
        '</div>' +
        '<div class="g24-card"><h3>RunPod</h3>' +
          '<div class="g24-field"><label for="s-key">RunPod API key</label><input class="g24-input" id="s-key" name="api_key" type="password" autocomplete="off" placeholder="' + esc(s.api_key_masked || 'Paste API key') + '"></div>' +
          '<div class="g24-form-grid"><div class="g24-field"><label for="s-disk">Max disk (GB)</label><input class="g24-input" id="s-disk" name="container_disk_max" type="number" value="' + esc(s.container_disk_max) + '"></div>' +
          '<div class="g24-field"><label for="s-vol">Max volume (GB)</label><input class="g24-input" id="s-vol" name="volume_max" type="number" value="' + esc(s.volume_max) + '"></div></div>' +
          '<div class="g24-field"><label for="s-images">Template images</label><textarea class="g24-textarea" id="s-images" name="images" rows="4">' + esc(s.images) + '</textarea></div>' +
          '<div class="g24-field"><label for="s-acckey">RunPod read-only key (for the balance)</label><input class="g24-input" id="s-acckey" name="account_key" type="password" autocomplete="off" placeholder="' + esc(s.account_key_masked || 'Optional: paste a Read Only key') + '"><span class="g24-hint">Lets the admin dashboard show the RunPod balance. Create it in RunPod under Settings, API Keys, with Read Only permission. The main key above is not changed.</span></div>' +
          '<button class="g24-btn ghost" type="button" data-action="test-runpod">Test RunPod connection</button>' +
        '</div>' +
        '<div class="g24-card"><h3>AI assistant</h3>' +
          '<div class="g24-field"><label for="s-ai">Anthropic API key</label><input class="g24-input" id="s-ai" name="anthropic_key" type="password" autocomplete="off" placeholder="' + esc(s.ai_key_masked || 'sk-ant-…') + '"><span class="g24-hint">Used only on the server. Leave blank to keep the saved key.</span></div>' +
        '</div>' +
        '<div class="g24-card"><h3>Branding</h3>' +
          '<div class="g24-field"><label for="s-company">Company name</label><input class="g24-input" id="s-company" name="company" value="' + esc(s.company) + '"></div>' +
          '<div class="g24-field"><label for="s-support">Support email</label><input class="g24-input" id="s-support" name="support_email" type="email" value="' + esc(s.support_email) + '"></div>' +
        '</div>' +
      '</div><div class="g24-actions" style="margin-top:14px"><button class="g24-btn" type="submit">Save settings</button></div></form></div>';
  }

  /* Customer: API keys, docs, support, settings, more */

  // Image names as customers see them: the market model's name when there is one, never a provider prefix.
  function imageLabel(image) {
    var m = ((state.models && state.models.models) || []).find(function (x) { return x.image === image; });
    if (m) return m.name;
    return String(image || '').replace(/^(docker\.io\/)?runpod\//i, '');
  }
  function copyFallback(text) {
    var ta = document.createElement('textarea');
    ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); } catch (e) { /* nothing more to try */ }
    document.body.removeChild(ta);
  }
  function tsStr(ts) {
    if (!ts) return 'Never';
    return new Date(Number(ts) * 1000).toLocaleString(undefined, { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  }
  function copyBtn(text, msg, label) {
    return '<button class="g24-copy" type="button" data-action="copy" data-copy="' + esc(text) + '" data-msg="' + esc(msg || 'Copied') + '" data-label="' + esc(label || 'Copy') + '">' + ico('copy') + ' ' + esc(label || 'Copy') + '</button>';
  }

  // The key just created in this visit. It is kept in memory only, so it is gone after a reload.
  var freshKey = null;
  var keyLang = 'curl';
  var KEY_LANGS = [['curl', 'cURL'], ['python', 'Python'], ['node', 'JavaScript'], ['env', '.env file']];

  function keySnippets(key) {
    var base = C.restUrl.replace(/\/$/, '');
    return {
      curl: [
        ['Check your wallet balance', 'curl ' + base + '/me \\\n  -H "Authorization: Bearer ' + key + '"'],
        ['List GPUs and prices', 'curl ' + base + '/gpus \\\n  -H "Authorization: Bearer ' + key + '"'],
        ['Deploy a GPU with a model', 'curl -X POST ' + base + '/pods \\\n  -H "Authorization: Bearer ' + key + '" \\\n  -H "Content-Type: application/json" \\\n  -d \'{"model_id": "comfyui", "gpu_id": "NVIDIA GeForce RTX 4090", "gpu_count": 1, "cloud_type": "SECURE"}\''],
        ['Pause a GPU (keeps your model)', 'curl -X POST ' + base + '/pods/POD_ID/pause \\\n  -H "Authorization: Bearer ' + key + '"'],
      ],
      python: [
        ['Set up (pip install requests)', 'import requests\n\nAPI = "' + base + '"\nHEADERS = {"Authorization": "Bearer ' + key + '"}'],
        ['Check your wallet balance', 'me = requests.get(f"{API}/me", headers=HEADERS).json()\nprint(me["balance_kobo"] / 100, "naira")'],
        ['Deploy a GPU with a model', 'pod = requests.post(f"{API}/pods", headers=HEADERS, json={\n    "model_id": "comfyui",\n    "gpu_id": "NVIDIA GeForce RTX 4090",\n    "gpu_count": 1,\n    "cloud_type": "SECURE",\n}).json()\nprint(pod["id"], pod["status"])'],
        ['Pause a GPU (keeps your model)', 'requests.post(f"{API}/pods/{pod[\'id\']}/pause", headers=HEADERS)'],
      ],
      node: [
        ['Set up (Node 18 or newer)', 'const API = "' + base + '";\nconst headers = {\n  Authorization: "Bearer ' + key + '",\n  "Content-Type": "application/json",\n};'],
        ['Check your wallet balance', 'const me = await fetch(`${API}/me`, { headers }).then((r) => r.json());\nconsole.log(me.balance_kobo / 100, "naira");'],
        ['Deploy a GPU with a model', 'const pod = await fetch(`${API}/pods`, {\n  method: "POST",\n  headers,\n  body: JSON.stringify({\n    model_id: "comfyui",\n    gpu_id: "NVIDIA GeForce RTX 4090",\n    gpu_count: 1,\n    cloud_type: "SECURE",\n  }),\n}).then((r) => r.json());\nconsole.log(pod.id, pod.status);'],
        ['Pause a GPU (keeps your model)', 'await fetch(`${API}/pods/${pod.id}/pause`, { method: "POST", headers });'],
      ],
      env: [
        ['Add these two lines to your project\'s .env file', 'GPU24_API_URL=' + base + '\nGPU24_API_KEY=' + key],
        ['Then read them in your code instead of pasting the key', '# Python\nimport os\nHEADERS = {"Authorization": "Bearer " + os.environ["GPU24_API_KEY"]}\n\n// JavaScript\nconst headers = { Authorization: "Bearer " + process.env.GPU24_API_KEY };'],
      ],
    };
  }
  function keyCodeHtml() {
    var key = freshKey ? freshKey.key : 'YOUR_API_KEY';
    return keySnippets(key)[keyLang].map(function (x) {
      return '<div class="g24-snippet"><div class="g24-snippet-head"><span>' + esc(x[0]) + '</span>' + copyBtn(x[1], 'Code copied') + '</div><pre class="g24-pre"><code>' + esc(x[1]) + '</code></pre></div>';
    }).join('');
  }

  async function viewKeys() {
    var data = await api('keys');
    var keys = data.keys || [];
    var base = C.restUrl.replace(/\/$/, '');
    if (freshKey && !keys.some(function (k) { return k.id === freshKey.id; })) freshKey = null;

    var fresh = freshKey ? '<section class="g24-card g24-newkey" id="g24-newkey">' +
        '<div class="g24-newkey-head">' + ico('shieldcheck') + '<div><h3>Your new API key is ready</h3>' +
        '<p>Copy it now and keep it somewhere safe. For your security it will not be shown again after you leave this page.</p></div></div>' +
        '<div class="g24-keybox"><code id="g24-newkey-val">' + esc(freshKey.key) + '</code>' + copyBtn(freshKey.key, 'API key copied', 'Copy key') + '</div>' +
        '<p class="g24-hint">The code examples below already include this key, so you can copy and paste them straight into your project.</p>' +
      '</section>' : '';

    var steps = '<div class="g24-key-steps">' + [
      ['1', 'Create a key', 'Give it a name you will recognise, such as the project that will use it.'],
      ['2', 'Copy it', 'The full key is shown once. Copy it and store it safely.'],
      ['3', 'Paste it in your project', 'Send it with every request to control your GPUs from your own code.'],
    ].map(function (x) {
      return '<div class="g24-key-step"><span class="g24-key-num">' + x[0] + '</span><div><b>' + x[1] + '</b><p>' + x[2] + '</p></div></div>';
    }).join('') + '</div>';

    var table = keys.length
      ? '<div class="g24-table-wrap"><table class="g24-table g24-keys-table"><thead><tr><th>Name</th><th>Key</th><th>Created</th><th>Last used</th><th></th></tr></thead><tbody>' +
        keys.map(function (k) {
          var isNew = freshKey && freshKey.id === k.id;
          return '<tr><td><strong>' + esc(k.label) + '</strong>' + (isNew ? ' <span class="g24-pill ok">New</span>' : '') + '</td>' +
            '<td><code class="g24-keymask">' + esc(k.prefix) + '••••••••••••</code></td>' +
            '<td class="g24-muted">' + esc(tsStr(k.created)) + '</td>' +
            '<td class="g24-muted">' + esc(tsStr(k.last_used)) + '</td>' +
            '<td style="text-align:right"><button class="g24-btn ghost sm" type="button" data-action="key-delete" data-id="' + esc(k.id) + '" data-name="' + esc(k.label) + '">' + ico('trash') + 'Revoke</button></td></tr>';
        }).join('') + '</tbody></table></div>'
      : emptyState('No API keys yet', 'Create your first key to control your GPUs from your own project.', '<button class="g24-btn" type="button" data-action="key-create">' + ico('plus') + 'Create API key</button>');

    return '<div class="g24-enter">' +
      pageHead('API Keys', 'Control your GPUs from your own code, apps and scripts.', '<button class="g24-btn" type="button" data-action="key-create">' + ico('plus') + 'Create API key</button>') +
      fresh +
      '<div class="g24-card g24-key-intro"><h3>How it works</h3>' + steps + '</div>' +
      '<div class="g24-card" style="margin-top:14px"><div class="g24-card-head"><h3>Your keys</h3><span class="g24-muted">' + keys.length + ' of 10</span></div>' + table + '</div>' +
      '<div class="g24-card" style="margin-top:14px"><div class="g24-card-head"><h3>Use it in your project</h3><a class="g24-btn ghost sm" href="#/docs">' + ico('book') + 'Full API reference</a></div>' +
        '<div class="g24-kv"><span class="g24-muted">API address</span><code>' + esc(base) + '</code>' + copyBtn(base, 'API address copied') + '</div>' +
        '<div class="g24-kv"><span class="g24-muted">Send this header</span><code>Authorization: Bearer ' + esc(freshKey ? freshKey.key : 'YOUR_API_KEY') + '</code>' + copyBtn('Authorization: Bearer ' + (freshKey ? freshKey.key : 'YOUR_API_KEY'), 'Header copied') + '</div>' +
        (freshKey ? '' : '<p class="g24-hint" style="margin:10px 0 0">Replace <code>YOUR_API_KEY</code> with your key. Create a new key and the examples fill it in for you.</p>') +
        '<div class="g24-tabs" role="tablist" aria-label="Code language">' + KEY_LANGS.map(function (l) {
          return '<button type="button" role="tab" class="g24-tab" data-action="key-lang" data-lang="' + l[0] + '" aria-selected="' + (keyLang === l[0]) + '">' + l[1] + '</button>';
        }).join('') + '</div>' +
        '<div id="g24-key-code">' + keyCodeHtml() + '</div>' +
      '</div>' +
      '<div class="g24-card g24-key-safe" style="margin-top:14px"><h3>Keep your key safe</h3><ul class="g24-uses">' + [
        'Treat a key like a password. Anyone who has it can start GPUs that are billed to your wallet.',
        'Keep it on your server or in a .env file. Never put it in website or mobile app code that other people can open.',
        'Do not commit it to GitHub or share it in chats and screenshots.',
        'Use a separate key for each project, so you can revoke one without breaking the others.',
        'If a key is exposed, revoke it here straight away and create a new one.',
      ].map(function (t) { return '<li>' + ico('check') + '<span>' + t + '</span></li>'; }).join('') + '</ul></div>' +
    '</div>';
  }

  async function viewDocs() {
    var base = C.restUrl.replace(/\/$/, '');
    var podUrl = base + '/pods/POD_ID/proxy/11434/v1';
    function code(lang, text, label) {
      return '<div class="g24-doc-code"><div class="g24-doc-code-head"><span>' + esc(label || lang) + '</span>' + copyBtn(text, 'Code copied', 'Copy') + '</div><pre class="g24-pre"><code>' + esc(text) + '</code></pre></div>';
    }
    function tabs(id, items) {
      return '<div class="g24-doc-tabs" role="tablist">' + items.map(function (t, k) {
          return '<button type="button" role="tab" aria-selected="' + (k === 0) + '" data-action="doc-tab" data-group="' + id + '" data-tab="' + k + '">' + esc(t[0]) + '</button>';
        }).join('') + '</div>' +
        items.map(function (t, k) { return '<div class="g24-doc-panel" data-group="' + id + '" data-panel="' + k + '"' + (k ? ' hidden' : '') + '>' + code(t[0], t[1], t[2]) + '</div>'; }).join('');
    }
    function step(n, title, body) {
      return '<section class="g24-doc-step" id="doc-step-' + n + '"><div class="g24-doc-num">' + n + '</div><div class="g24-doc-stepbody"><h3>' + esc(title) + '</h3>' + body + '</div></section>';
    }
    var deployJs = [
      'const GPU24 = "' + base + '";',
      'const H = { Authorization: "Bearer " + process.env.GPU24_KEY, "Content-Type": "application/json" };',
      '',
      '// Deploy a model. GPU24 picks the cheapest GPU that fits it.',
      'const pod = await (await fetch(GPU24 + "/pods", {',
      '  method: "POST", headers: H,',
      '  body: JSON.stringify({ model_id: "chat-llama3-2-3b", name: "my-website-bot" })',
      '})).json();',
      '',
      'console.log(pod.id, pod.api.url, pod.api.model);  // save these'
    ].join('\n');
    var deployPy = [
      'import os, requests',
      'GPU24 = "' + base + '"',
      'H = {"Authorization": "Bearer " + os.environ["GPU24_KEY"]}',
      '',
      '# Deploy a model. GPU24 picks the cheapest GPU that fits it.',
      'pod = requests.post(GPU24 + "/pods", headers=H,',
      '                    json={"model_id": "chat-llama3-2-3b", "name": "my-website-bot"}).json()',
      'print(pod["id"], pod["api"]["url"], pod["api"]["model"])  # save these'
    ].join('\n');
    var deployCurl = [
      'curl -X POST ' + base + '/pods \\',
      '  -H "Authorization: Bearer $GPU24_KEY" \\',
      '  -H "Content-Type: application/json" \\',
      '  -d \'{"model_id": "chat-llama3-2-3b", "name": "my-website-bot"}\''
    ].join('\n');
    var waitJs = [
      '// Wait until the model has downloaded and is answering (usually 2 to 10 minutes).',
      'let r;',
      'do {',
      '  await new Promise(ok => setTimeout(ok, 15000));',
      '  r = await (await fetch(GPU24 + "/pods/" + pod.id + "/ready", { headers: H })).json();',
      '} while (!r.ready);'
    ].join('\n');
    var waitPy = [
      'import time',
      'while not requests.get(f"{GPU24}/pods/{pod[\'id\']}/ready", headers=H).json()["ready"]:',
      '    time.sleep(15)   # usually 2 to 10 minutes on the first start'
    ].join('\n');
    var waitCurl = 'curl ' + base + '/pods/POD_ID/ready -H "Authorization: Bearer $GPU24_KEY"\n# {"id":"POD_ID","status":"RUNNING","ready":true,"message":"Ready."}';
    var chatJs = [
      'import OpenAI from "openai";',
      '',
      'const ai = new OpenAI({',
      '  baseURL: pod.api.url,              // ' + podUrl,
      '  apiKey: process.env.GPU24_KEY,     // your GPU24 API key',
      '});',
      '',
      'const res = await ai.chat.completions.create({',
      '  model: pod.api.model,              // e.g. "llama3.2:3b"',
      '  messages: [{ role: "user", content: "Hello!" }],',
      '});',
      'console.log(res.choices[0].message.content);'
    ].join('\n');
    var chatPy = [
      'from openai import OpenAI',
      '',
      'ai = OpenAI(base_url=pod["api"]["url"],          # ' + podUrl,
      '            api_key=os.environ["GPU24_KEY"])     # your GPU24 API key',
      '',
      'res = ai.chat.completions.create(',
      '    model=pod["api"]["model"],                    # e.g. "llama3.2:3b"',
      '    messages=[{"role": "user", "content": "Hello!"}])',
      'print(res.choices[0].message.content)'
    ].join('\n');
    var chatCurl = [
      'curl ' + podUrl + '/chat/completions \\',
      '  -H "Authorization: Bearer $GPU24_KEY" \\',
      '  -H "Content-Type: application/json" \\',
      '  -d \'{"model": "llama3.2:3b", "messages": [{"role": "user", "content": "Hello!"}]}\''
    ].join('\n');
    var streamJs = [
      'const stream = await ai.chat.completions.create({',
      '  model: pod.api.model, stream: true,',
      '  messages: [{ role: "user", content: "Write a short poem" }],',
      '});',
      'for await (const part of stream) process.stdout.write(part.choices[0]?.delta?.content || "");'
    ].join('\n');
    var streamPy = [
      'for part in ai.chat.completions.create(model=pod["api"]["model"], stream=True,',
      '                                      messages=[{"role": "user", "content": "Write a short poem"}]):',
      '    print(part.choices[0].delta.content or "", end="", flush=True)'
    ].join('\n');
    var serverJs = [
      '// server.js (Node 18+, Express). Your API key stays on your server.',
      'import express from "express";',
      'import OpenAI from "openai";',
      '',
      'const ai = new OpenAI({ baseURL: process.env.GPU24_MODEL_URL, apiKey: process.env.GPU24_KEY });',
      'const app = express();',
      'app.use(express.json());',
      '',
      'app.post("/api/chat", async (req, res) => {',
      '  const out = await ai.chat.completions.create({',
      '    model: process.env.GPU24_MODEL, messages: req.body.messages,',
      '  });',
      '  res.json({ reply: out.choices[0].message.content });',
      '});',
      'app.listen(3000);'
    ].join('\n');
    var phpWp = [
      '<?php // In your theme or plugin. Your API key stays on your server.',
      '$res = wp_remote_post(GPU24_MODEL_URL . "/chat/completions", [',
      '    "timeout" => 120,',
      '    "headers" => ["Authorization" => "Bearer " . GPU24_KEY, "Content-Type" => "application/json"],',
      '    "body"    => wp_json_encode(["model" => GPU24_MODEL,',
      '                 "messages" => [["role" => "user", "content" => $question]]]),',
      ']);',
      '$reply = json_decode(wp_remote_retrieve_body($res), true)["choices"][0]["message"]["content"];'
    ].join('\n');
    var browserJs = [
      '<!-- Straight from a web page, no server. Use the pod key, not your API key. -->',
      '<script>',
      'const MODEL_URL = "' + podUrl + '";',
      'const POD_KEY  = "pk_...";   // pod.api_key: it only works for this one pod',
      '',
      'async function ask(text) {',
      '  const r = await fetch(MODEL_URL + "/chat/completions", {',
      '    method: "POST",',
      '    headers: { Authorization: "Bearer " + POD_KEY, "Content-Type": "application/json" },',
      '    body: JSON.stringify({ model: "llama3.2:3b", messages: [{ role: "user", content: text }] }),',
      '  });',
      '  return (await r.json()).choices[0].message.content;',
      '}',
      '</script>'
    ].join('\n');
    var stopCurl = [
      '# Pause: GPU billing stops, the model stays downloaded. Resume in about a minute.',
      'curl -X POST ' + base + '/pods/POD_ID/pause  -H "Authorization: Bearer $GPU24_KEY"',
      'curl -X POST ' + base + '/pods/POD_ID/resume -H "Authorization: Bearer $GPU24_KEY"',
      '',
      '# Delete: removes the pod and its files forever.',
      'curl -X DELETE ' + base + '/pods/POD_ID -H "Authorization: Bearer $GPU24_KEY"'
    ].join('\n');
    var kinds = [
      ['openai', 'Chat and text models', 'OpenAI-compatible. Use any OpenAI SDK: POST /chat/completions, /completions, GET /models. Streaming works.'],
      ['embeddings', 'Embedding models', 'OpenAI-compatible: POST /embeddings with {"input": ["text"]}.'],
      ['comfyui', 'Image and video (ComfyUI)', 'POST /prompt with a workflow in API format, then GET /history/{prompt_id} and /view?filename=… for the file.'],
      ['gradio', 'Apps (Gradio)', 'GET /gradio_api/info lists the functions; POST /gradio_api/call/{name} with {"data": [...]}. Older apps use /info and /call/{name}. Easiest: the official gradio_client library with api.url as the address.'],
    ];
    var rows = [
      ['GET', '/me', 'Your profile and wallet balance'],
      ['GET', '/models', 'Models Lab catalogue. A model with an "api" field can be called from code'],
      ['GET', '/gpus', 'GPU types with hourly prices (₦)'],
      ['POST', '/pods', 'Deploy. Send model_id; gpu_id, gpu_count, cloud_type, max_price_kobo and name are optional'],
      ['GET', '/pods', 'List your pods'],
      ['GET', '/pods/{id}', 'Status, GPU, cost, and api (url, model, kind) plus api_key'],
      ['GET', '/pods/{id}/ready', 'Is the model answering yet? Returns {"ready": true} when it is'],
      ['ANY', '/pods/{id}/proxy/{port}/…', 'Your model\'s own API, over HTTPS, with streaming and CORS'],
      ['POST', '/pods/{id}/pause', 'Pause. GPU billing stops; files and model stay saved'],
      ['POST', '/pods/{id}/resume', 'Resume a paused pod'],
      ['DELETE', '/pods/{id}', 'Delete a pod and its files forever'],
      ['GET', '/endpoints', 'Your serverless endpoints'],
      ['POST', '/endpoints/{id}/run', 'Queue a job: send {"input": {...}}, returns a job id'],
      ['GET', '/endpoints/{id}/jobs/{job}', 'Job status and output'],
      ['GET', '/analytics?range=30', 'Spend and usage series'],
      ['GET', '/transactions', 'Wallet ledger, newest first'],
    ];
    var errors = [
      ['401', 'Missing or wrong key. Send Authorization: Bearer g24_live_…'],
      ['402', 'Wallet balance too low to start a GPU. Add funds and retry'],
      ['404', 'No pod with that id on your account'],
      ['409', 'No GPU free right now. Retry, or leave out gpu_id so GPU24 tries others'],
      ['502', 'The pod did not answer. It is still starting, paused or stopped: check /ready'],
    ];
    return '<div class="g24-enter g24-docs">' +
      '<div class="g24-doc-hero"><div><span class="g24-pill accent">Developers</span><h2>Put an AI model on your website in minutes</h2>' +
        '<p>Deploy any model from the Models Lab on a GPU24 GPU, then call it from your own code with the OpenAI SDK you already know. You get a private HTTPS address with streaming and CORS. No servers, no Docker, no setup.</p>' +
        '<div class="g24-doc-hero-cta"><a class="g24-btn" href="#/api-keys">' + ico('key') + 'Get an API key</a><a class="g24-btn ghost" href="#/market">' + ico('grid') + 'Browse models</a></div></div>' +
        '<div class="g24-doc-facts"><div><b>Base URL</b>' + code('url', base, 'REST') + '</div><div><b>Auth header</b>' + code('auth', 'Authorization: Bearer g24_live_…', 'Header') + '</div></div></div>' +
      '<div class="g24-doc-layout"><nav class="g24-doc-toc" aria-label="On this page"><b>Quick start</b>' +
        ['API key', 'Pick a model', 'Deploy', 'Wait until ready', 'Call your model', 'Use it on your website', 'Pause or delete'].map(function (t, k) { return '<a href="#doc-step-' + (k + 1) + '" data-action="set-jump" data-target="doc-step-' + (k + 1) + '"><span>' + (k + 1) + '</span>' + t + '</a>'; }).join('') +
        '<b>Reference</b><a href="#doc-ref" data-action="set-jump" data-target="doc-ref">Endpoints</a><a href="#doc-errors" data-action="set-jump" data-target="doc-errors">Errors</a><a href="#doc-live" data-action="set-jump" data-target="doc-live">Live camera API</a></nav>' +
      '<div class="g24-doc-main">' +
        step(1, 'Create an API key', '<p>Open <a href="#/api-keys">API Keys</a> and create a key. It starts with <code>g24_live_</code> and acts for your account, so keep it on your server, never in a web page. Every request sends it as a Bearer token. GPU time is paid from your naira wallet.</p>' +
          code('bash', 'export GPU24_KEY="g24_live_..."', 'Terminal')) +
        step(2, 'Pick a model', '<p>Every model in the Models Lab has an id, such as <code>chat-llama3-2-3b</code>. Models you can call from code carry an <code>api</code> field that says how to talk to them.</p>' +
          code('bash', 'curl ' + base + '/models -H "Authorization: Bearer $GPU24_KEY"\n# [{"id":"chat-llama3-2-3b","name":"Llama 3.2 3B", ...,\n#   "api":{"kind":"openai","model":"llama3.2:3b","base_path":"/v1"}}, ...]', 'curl') +
          '<div class="g24-doc-kinds">' + kinds.map(function (k) { return '<div><code>' + k[0] + '</code><b>' + esc(k[1]) + '</b><span>' + esc(k[2]) + '</span></div>'; }).join('') + '</div>') +
        step(3, 'Deploy it', '<p>Send the model id. You do not need to choose a GPU: GPU24 picks the cheapest one with enough memory and tries others if one is busy. To choose yourself, add <code>gpu_id</code> (from <code>/gpus</code>), <code>cloud_type</code> (<code>SECURE</code> or <code>COMMUNITY</code>) or a price cap in kobo per hour, <code>max_price_kobo</code>.</p>' +
          tabs('deploy', [['JavaScript', deployJs, 'Node.js'], ['Python', deployPy, 'Python'], ['curl', deployCurl, 'curl']]) +
          '<p class="g24-hint">The answer includes <code>api.url</code> (your model\'s address), <code>api.model</code> (the model name to send) and <code>api_key</code> (a pod key for web pages, see step 6).</p>') +
        step(4, 'Wait until it is ready', '<p>The first start downloads the model, which takes 2 to 10 minutes depending on its size. Poll <code>/ready</code> until it says <code>true</code>. After a pause, a resume takes about a minute.</p>' +
          tabs('wait', [['JavaScript', waitJs, 'Node.js'], ['Python', waitPy, 'Python'], ['curl', waitCurl, 'curl']])) +
        step(5, 'Call your model', '<p>Chat models speak the OpenAI API. Point any OpenAI SDK at <code>api.url</code> and use your GPU24 key. Nothing else changes.</p>' +
          tabs('chat', [['JavaScript', chatJs, 'Node.js: npm install openai'], ['Python', chatPy, 'Python: pip install openai'], ['curl', chatCurl, 'curl']]) +
          '<h4>Streaming</h4><p>Add <code>stream: true</code> to show the answer word by word, like ChatGPT.</p>' +
          tabs('stream', [['JavaScript', streamJs, 'Node.js'], ['Python', streamPy, 'Python']])) +
        step(6, 'Use it on your website', '<p><b>Recommended:</b> call the model from your own server, so your API key stays secret. Your web page talks to your server; your server talks to GPU24.</p>' +
          tabs('site', [['Node.js', serverJs, 'server.js'], ['WordPress / PHP', phpWp, 'PHP']]) +
          '<p><b>No server?</b> Every pod also has its own <code>api_key</code> (it starts with <code>pk_</code>). It only opens that one pod and cannot touch your wallet or deploy anything, so it is safe for a web page. Cross-origin requests are allowed.</p>' +
          code('html', browserJs, 'HTML') +
          '<p class="g24-hint">Anyone who reads your page can use a pod key while the pod runs. Use the server route for public sites with a lot of traffic.</p>') +
        step(7, 'Pause or delete', '<p>A running pod is billed by the hour, whether it is answering questions or not. Pause it when you do not need it: the model stays downloaded and GPU billing stops. Delete it when you are done.</p>' +
          code('bash', stopCurl, 'curl')) +
        '<section class="g24-doc-ref" id="doc-ref"><h3>Endpoints</h3><p class="g24-muted">All paths are relative to <code>' + esc(base) + '</code> and take <code>Authorization: Bearer g24_live_…</code> (or <code>X-API-Key</code>). Prices are in naira.</p>' +
          '<div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>Method</th><th>Path</th><th>What it does</th></tr></thead><tbody>' +
          rows.map(function (r) { return '<tr><td><span class="g24-doc-verb ' + r[0].toLowerCase() + '">' + r[0] + '</span></td><td><code>' + esc(r[1]) + '</code></td><td class="g24-muted">' + esc(r[2]) + '</td></tr>'; }).join('') +
          '</tbody></table></div></section>' +
        '<section class="g24-doc-ref" id="doc-errors"><h3>Errors</h3><p class="g24-muted">Errors come back as JSON: <code>{"code": "…", "message": "…"}</code>. The message is written to show to a person.</p>' +
          '<div class="g24-table-wrap"><table class="g24-table"><tbody>' + errors.map(function (r) { return '<tr><td><span class="g24-chip">' + r[0] + '</span></td><td class="g24-muted">' + esc(r[1]) + '</td></tr>'; }).join('') + '</tbody></table></div></section>' +
        '<div id="doc-live">' + liveDocs(base) + '</div>' +
      '</div></div></div>';
  }

  /* Live camera API: lets developers run EdenLive on a GPU24 pod from their own app. */
  function liveDocs(base) {
    var js = [
      '// 1. Deploy a live camera pod (once). Use edenlive-5b-live or edenlive-14b-live.',
      'const H = { Authorization: "Bearer " + GPU24_KEY, "Content-Type": "application/json" };',
      'const pod = await (await fetch("' + base + '/pods", { method: "POST", headers: H,',
      '  body: JSON.stringify({ model_id: "edenlive-5b-live", gpu_id: "NVIDIA A100 80GB PCIe", cloud_type: "SECURE" }) })).json();',
      '',
      '// 2. Wait until the model is ready (first start about 10 minutes, after a resume about 2).',
      'let live;',
      'do { await new Promise(r => setTimeout(r, 10000));',
      '     live = await (await fetch("' + base + '/pods/" + pod.id + "/live", { headers: H })).json(); } while (!live.ready);',
      '',
      '// 3. Connect, send the reference picture, then stream camera frames as JPEG.',
      'const ws = new WebSocket(live.stream_url); ws.binaryType = "blob";',
      'ws.onopen = () => ws.send(JSON.stringify({ type: "start", image: pictureBase64,',
      '  fit: "person", background: "camera", quality: "mid" }));',
      'setInterval(() => canvas.toBlob(b => ws.readyState === 1 && ws.send(b), "image/jpeg", 0.8), 66);',
      '',
      '// 4. Messages are JSON (status, started, chunk, note, error); binary messages are output JPEG frames.',
      'ws.onmessage = e => { if (typeof e.data !== "string") outputImg.src = URL.createObjectURL(e.data); };'
    ].join('\n');
    var py = [
      'import asyncio, base64, json, aiohttp',
      'async def main(stream_url, picture_path, frames):',
      '    async with aiohttp.ClientSession() as s, s.ws_connect(stream_url, max_msg_size=0) as ws:',
      '        img = base64.b64encode(open(picture_path, "rb").read()).decode()',
      '        await ws.send_str(json.dumps({"type": "start", "image": img, "fit": "person", "background": "camera"}))',
      '        for jpg in frames:            # your camera frames as JPEG bytes, about 15 per second',
      '            await ws.send_bytes(jpg)',
      '            msg = await ws.receive()  # binary = an output frame, text = a status message'
    ].join('\n');
    var opts = [
      ['image', 'The reference picture: base64 JPEG or PNG, up to 25 MB'],
      ['fit', '"person": the whole person from the picture. "face": only the face, on the camera person'],
      ['background', 'With fit "person": "camera" keeps the camera\'s room, "picture" uses the picture\'s background'],
      ['prompt', 'Optional description of the look. Send {"type":"prompt","prompt":"..."} to change it while live'],
      ['quality', '"low" (640 wide), "mid" (960) or "high" (1280) output frames'],
      ['seed', 'Optional number for repeatable results'],
    ];
    return '<div class="g24-card" style="margin-top:14px"><h3>Live camera API</h3>' +
      '<p class="g24-muted">Build your own app on EdenLive: deploy a live camera pod with your API key, connect to its stream and send camera frames. You get back the person from your picture, following the camera, at about 13 frames per second on an A100. GPU time is billed to your wallet as usual.</p>' +
      '<div class="g24-table-wrap" style="margin-top:12px"><table class="g24-table"><thead><tr><th>Start option</th><th>What it does</th></tr></thead><tbody>' +
        opts.map(function (r) { return '<tr><td><code>' + esc(r[0]) + '</code></td><td class="g24-muted">' + esc(r[1]) + '</td></tr>'; }).join('') +
      '</tbody></table></div>' +
      '<h3 style="margin-top:18px">JavaScript (browser)</h3><div class="g24-code">' + esc(js) + '</div>' +
      '<h3 style="margin-top:18px">Python</h3><div class="g24-code">' + esc(py) + '</div>' +
      '<p class="g24-hint" style="margin-top:12px">Keep the pod key private: anyone with the stream address can use your pod. One connection at a time: a new connection takes over the stream. Pause the pod when you are done so GPU billing stops.</p></div>';
  }

  async function viewSupport() {
    var faqs = [
      ['How do I add funds?', 'Pay instantly by card or transfer with Flutterwave, or transfer to one of our bank accounts and submit the details. Manual deposits are credited once confirmed.'],
      ['How is GPU usage billed?', 'Usage is deducted from your naira wallet every 5 minutes while a pod runs. Stopped pods are not billed.'],
      ['What if my wallet runs out?', 'Running pods stop automatically so you never owe more than your balance. Add funds and start them again.'],
      ['Are the models really free?', 'The models are free and open source, so there are no licence fees from us. You only pay for the GPU time you use.'],
      ['Where is my data stored?', 'Keep your files in /workspace. They stay saved when you pause a pod, for a small hourly storage fee, and are removed only when you delete the pod.'],
    ];
    return '<div class="g24-enter">' + pageHead('Support', 'Answers to common questions, or get in touch.') +
      '<div class="g24-grid two"><div class="g24-card g24-faq">' + faqs.map(function (f) {
        return '<details><summary>' + esc(f[0]) + '</summary><p>' + esc(f[1]) + '</p></details>';
      }).join('') + '</div>' +
      '<div class="g24-card"><h3>Contact us</h3><p class="g24-muted" style="margin-bottom:14px">We usually reply within one business day.</p>' +
        '<a class="g24-btn" href="mailto:' + esc(C.supportEmail) + '">Email ' + esc(C.supportEmail) + '</a></div></div></div>';
  }

  async function viewSettings() {
    var u = state.me || await api('me');
    state.me = u;
    var parts = String(u.name || '').trim().split(/\s+/);
    var initials = ((parts[0] || '?')[0] + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase();
    var since = u.member_since ? new Date(String(u.member_since).replace(' ', 'T') + 'Z').toLocaleDateString(undefined, { month: 'long', year: 'numeric' }) : '';
    var theme = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    var sections = [['profile', 'Profile', 'users'], ['security', 'Security', 'shield'], ['notifications', 'Notifications', 'bell'], ['appearance', 'Appearance', 'eye'], ['developer', 'Developer', 'code'], ['billing', 'Billing', 'wallet']];
    function sec(id, title, sub, body) {
      return '<section class="g24-set-sec" id="set-' + id + '"><header><h3>' + esc(title) + '</h3><p>' + esc(sub) + '</p></header><div class="g24-set-body">' + body + '</div></section>';
    }
    function row(label, value, aside) {
      return '<div class="g24-set-row"><span>' + esc(label) + '</span><div>' + value + '</div>' + (aside ? '<div class="g24-set-aside">' + aside + '</div>' : '') + '</div>';
    }
    var profile = '<form id="g24-profile" class="g24-set-form" autocomplete="on">' +
      '<div class="g24-set-grid"><div class="g24-field"><label for="pf-first">First name</label><input class="g24-input" id="pf-first" name="first_name" autocomplete="given-name" value="' + esc(u.first_name || parts[0] || '') + '"></div>' +
      '<div class="g24-field"><label for="pf-last">Last name</label><input class="g24-input" id="pf-last" name="last_name" autocomplete="family-name" value="' + esc(u.last_name || (parts.length > 1 ? parts.slice(1).join(' ') : '')) + '"></div></div>' +
      '<div class="g24-field"><label for="pf-name">Display name</label><input class="g24-input" id="pf-name" name="name" required maxlength="120" value="' + esc(u.name || '') + '"><span class="g24-hint">Shown across your console and on receipts.</span></div>' +
      '<div class="g24-field"><label for="pf-email">Email address</label><input class="g24-input" id="pf-email" type="email" value="' + esc(u.email || '') + '" readonly><span class="g24-hint">To change your sign-in email, contact <a href="mailto:' + esc(C.supportEmail) + '">support</a>.</span></div>' +
      '<div class="g24-set-actions"><button class="g24-btn" type="submit">Save changes</button></div></form>';
    var security = '<form id="g24-password" class="g24-set-form" autocomplete="off">' +
      '<div class="g24-field"><label for="pw-cur">Current password</label><input class="g24-input" id="pw-cur" name="current_password" type="password" autocomplete="current-password" required></div>' +
      '<div class="g24-set-grid"><div class="g24-field"><label for="pw-new">New password</label><input class="g24-input" id="pw-new" name="new_password" type="password" autocomplete="new-password" minlength="8" required><span class="g24-hint">At least 8 characters, with letters and numbers.</span></div>' +
      '<div class="g24-field"><label for="pw-rep">Confirm new password</label><input class="g24-input" id="pw-rep" name="repeat" type="password" autocomplete="new-password" minlength="8" required></div></div>' +
      '<div class="g24-set-actions"><button class="g24-btn" type="submit">Update password</button><a class="g24-btn ghost" href="' + esc(C.resetUrl) + '">Forgot password?</a></div></form>' +
      '<div class="g24-set-divider"></div>' +
      row('Sessions', '<b>Signed in on this device</b><small>Sign out here when you use a shared computer.</small>', C.logoutUrl ? '<a class="g24-btn ghost sm" href="' + esc(C.logoutUrl) + '">' + ico('logout') + 'Sign out</a>' : '');
    var appearance = '<div class="g24-set-themes" role="radiogroup" aria-label="Theme">' +
      [['dark', 'Dark', 'Easy on the eyes at night'], ['light', 'Light', 'Bright and crisp in daylight']].map(function (t) {
        return '<button type="button" class="g24-set-theme ' + t[0] + '" role="radio" aria-checked="' + (theme === t[0]) + '" data-action="set-theme" data-theme="' + t[0] + '"><i></i><b>' + t[1] + '</b><small>' + t[2] + '</small></button>';
      }).join('') + '</div>';
    var developer = row('Account ID', '<code>' + esc(u.id) + '</code>', copyBtn(String(u.id), 'Account ID copied')) +
      row('API keys', '<b>' + (u.api_key_count || 0) + ' active key' + ((u.api_key_count || 0) === 1 ? '' : 's') + '</b><small>Use a key to deploy models and call them from your own code.</small>', '<a class="g24-btn ghost sm" href="#/api-keys">' + ico('key') + 'Manage keys</a>') +
      row('API reference', '<b>REST API and quick start</b><small>Deploy a model and connect it to your website in a few lines.</small>', '<a class="g24-btn ghost sm" href="#/docs">' + ico('book') + 'Open docs</a>');
    var billing = row('Wallet balance', '<b class="g24-set-money">' + naira(u.balance_kobo) + '</b><small>Prepaid in naira. GPU time is charged every 5 minutes while a pod runs.</small>', '<a class="g24-btn sm" href="#/billing">' + ico('plus') + 'Add funds</a>') +
      row('Statements', '<b>Transactions</b><small>Every deposit, charge and refund, with a CSV download.</small>', '<a class="g24-btn ghost sm" href="#/transactions">' + ico('list') + 'View</a>');
    return '<div class="g24-enter g24-settings">' +
      '<div class="g24-set-hero"><div class="g24-set-avatar" aria-hidden="true">' + esc(initials) + '</div>' +
        '<div class="g24-set-who"><h2>' + esc(u.name || 'Your account') + '</h2><p>' + esc(u.email || '') + '</p>' +
        '<div class="g24-set-tags"><span class="g24-pill accent">' + (u.is_admin ? 'Administrator' : 'Customer') + '</span>' + (since ? '<span class="g24-pill">Member since ' + esc(since) + '</span>' : '') + '<span class="g24-pill">ID ' + esc(u.id) + '</span></div></div>' +
        '<div class="g24-set-bal"><span>Wallet</span><b>' + naira(u.balance_kobo) + '</b></div></div>' +
      '<div class="g24-set-layout"><nav class="g24-set-nav" aria-label="Settings sections">' + sections.map(function (x, k) {
          return '<a href="#set-' + x[0] + '" data-action="set-jump" data-target="set-' + x[0] + '"' + (k === 0 ? ' aria-current="true"' : '') + '>' + ico(x[2]) + '<span>' + x[1] + '</span></a>';
        }).join('') + '</nav>' +
        '<div class="g24-set-main">' +
          sec('profile', 'Profile', 'Your name and the email you sign in with.', profile) +
          sec('security', 'Security', 'Keep your account and wallet safe.', security) +
          '<section class="g24-set-sec" id="set-notifications"><header><h3>Notifications</h3><p>Alerts on this device when your models are ready.</p></header><div class="g24-set-body">' + notifSettingsCard().replace('class="g24-card"', 'class="g24-set-plain"') + '</div></section>' +
          sec('appearance', 'Appearance', 'Choose how GPU24 looks on this device.', appearance) +
          sec('developer', 'Developer', 'Build on GPU24 with your own code.', developer) +
          sec('billing', 'Billing', 'Your wallet and statements.', billing) +
        '</div></div></div>';
  }

  /* History: generations and deployments */
  var histFilter = 'all';
  var histItems = [];
  function histStatus(it) {
    var s = String(it.status || '').toUpperCase();
    if (it.kind === 'pod') return statusPill(s);
    if (s === 'COMPLETED') return '<span class="g24-pill ok">Done</span>';
    if (s === 'FAILED' || s === 'TIMED_OUT') return '<span class="g24-pill danger">Failed</span>';
    if (s === 'CANCELLED') return '<span class="g24-pill">Cancelled</span>';
    return '<span class="g24-pill warn">Running</span>';
  }
  function histThumb(it) {
    if (it.kind === 'pod') return '<div class="g24-hthumb ic">' + ico(CAT_ICON[it.category] || 'server') + '</div>';
    if (it.media_type === 'image' && it.media_url) return '<div class="g24-hthumb"><img src="' + esc(it.media_url) + '" alt="" loading="lazy"></div>';
    if (it.media_type === 'video' && it.media_url) return '<div class="g24-hthumb"><video src="' + esc(it.media_url) + '#t=0.1" preload="metadata" muted playsinline></video><span class="g24-hbadge">' + ico('play') + '</span></div>';
    if (it.media_type === 'audio') return '<div class="g24-hthumb ic">' + ico('waves') + '</div>';
    if (it.preview) return '<div class="g24-hthumb txt"><p>' + esc(it.preview) + '</p></div>';
    return '<div class="g24-hthumb ic">' + ico('spark') + '</div>';
  }
  function histCard(it) {
    var open = it.kind === 'pod' ? ' href="#/pods/' + esc(it.pod_id) + '"' : ' href="#" data-action="hist-open" data-id="' + esc(it.id) + '"';
    return '<a class="g24-hcard"' + open + '>' + histThumb(it) +
      '<div class="g24-hbody"><span class="g24-hkind">' + (it.kind === 'pod' ? 'Deployment' : 'Generation') + '</span>' +
      '<strong>' + esc(it.title) + '</strong>' +
      '<small>' + esc(it.kind === 'pod' ? it.gpu : dateStr(it.created_at)) + '</small>' +
      '<div class="g24-hfoot">' + histStatus(it) + (it.kind === 'pod' ? '<small>' + esc(dateStr(it.created_at, true)) + '</small>' : '') + '</div></div></a>';
  }
  function histGrid() {
    var list = histItems.filter(function (it) { return histFilter === 'all' || it.kind === histFilter; });
    if (!list.length) {
      return emptyState(histFilter === 'job' ? 'No generations yet' : histFilter === 'pod' ? 'No deployments yet' : 'Nothing here yet',
        histFilter === 'pod' ? 'Models and GPUs you deploy appear here.' : 'Results from jobs you run are saved here automatically.',
        '<a class="g24-btn" href="#/market">Open Models Lab</a>');
    }
    return '<div class="g24-hgrid">' + list.map(histCard).join('') + '</div>';
  }
  /* Transactions: the full wallet ledger with filters, balance after each entry and a CSV download. */
  var txAll = [], txPods = {}, txBalance = 0, txF = { kind: 'all', days: '30', q: '' };
  var TX_KINDS = [['all', 'All'], ['in', 'Money in'], ['gpu', 'GPU time'], ['storage', 'Storage'], ['serverless', 'Serverless']];
  function txInfo(t) {
    var note = String(t.note || ''), m;
    var podName = function (id) { return txPods[id] ? txPods[id] + ' (' + id + ')' : 'Pod ' + id; };
    if (t.type === 'deposit') {
      return { kind: 'in', cat: 'Deposit', icon: 'wallet', text: /^Flutterwave/i.test(note) ? 'Card or bank payment' : /^Bank transfer/i.test(note) ? 'Bank transfer' : 'Deposit',
        ref: note.replace(/^(Flutterwave|Bank transfer)\s*/i, '') };
    }
    if (t.type === 'credit' || t.type === 'refund') {
      var pos = t.amount_kobo >= 0;
      return { kind: pos ? 'in' : 'other', cat: pos ? (t.type === 'refund' ? 'Refund' : 'Credit') : 'Adjustment', icon: pos ? 'plus' : 'tag', text: note || (pos ? 'Added by GPU24' : 'Adjusted by GPU24'), ref: '' };
    }
    if ((m = note.match(/^Pod (\S+) saved storage, ([\d.]+) GB/))) return { kind: 'storage', cat: 'Storage', icon: 'inbox', text: 'Saved storage, ' + m[2] + ' GB · ' + podName(m[1]), ref: '' };
    if ((m = note.match(/^Pod (\S+) runtime/))) return { kind: 'gpu', cat: 'GPU time', icon: 'cpu', text: 'GPU time · ' + podName(m[1]), ref: '' };
    if ((m = note.match(/^Endpoint (\S+) usage/))) return { kind: 'serverless', cat: 'Serverless', icon: 'waves', text: 'Serverless endpoint ' + m[1], ref: '' };
    return { kind: t.amount_kobo >= 0 ? 'in' : 'other', cat: txLabel(t.type), icon: 'list', text: note || txLabel(t.type), ref: '' };
  }
  function txShown() {
    var since = txF.days === 'all' ? 0 : Date.now() - Number(txF.days) * 864e5, q = txF.q.toLowerCase().trim();
    return txAll.filter(function (t) {
      if (since && t.ms < since) return false;
      if (txF.kind !== 'all' && t.info.kind !== txF.kind) return false;
      return !q || (t.info.text + ' ' + t.info.cat + ' ' + t.info.ref + ' ' + t.id).toLowerCase().indexOf(q) > -1;
    });
  }
  function txTable() {
    var list = txShown();
    var inSum = 0, outSum = 0;
    list.forEach(function (t) { if (t.amount_kobo >= 0) inSum += t.amount_kobo; else outSum -= t.amount_kobo; });
    var sum = document.getElementById('tx-sum');
    if (sum) sum.innerHTML = '<span><i class="pos"></i>In <b>' + naira(inSum) + '</b></span><span><i></i>Out <b>' + naira(outSum) + '</b></span><span>' + list.length + (list.length === 1 ? ' record' : ' records') + '</span>';
    if (!list.length) return emptyState(txAll.length ? 'No transactions match' : 'No transactions yet', txAll.length ? 'Try another filter or a longer date range.' : 'Deposits, GPU time and storage charges will appear here.');
    return '<div class="g24-table-wrap"><table class="g24-table g24-tx-table"><thead><tr><th>Date</th><th>Description</th><th>Type</th><th style="text-align:right">Amount</th><th style="text-align:right">Balance after</th></tr></thead><tbody>' +
      list.map(function (t) {
        var pos = t.amount_kobo >= 0;
        return '<tr><td><span class="g24-tx-date">' + esc(dateStr(t.created_at)) + '</span><small class="g24-muted">#' + t.id + '</small></td>' +
          '<td><div class="g24-tx-desc"><span class="g24-tx-ico ' + (pos ? 'in' : 'out') + '">' + ico(t.info.icon) + '</span><span>' + esc(t.info.text) + (t.info.ref ? '<small class="g24-muted">Ref ' + esc(t.info.ref) + '</small>' : '') + '</span></div></td>' +
          '<td><span class="g24-chip">' + esc(t.info.cat) + '</span></td>' +
          '<td style="text-align:right"><b class="g24-tx-amt' + (pos ? ' pos' : '') + '">' + (pos ? '+' : '−') + naira(Math.abs(t.amount_kobo)) + '</b></td>' +
          '<td style="text-align:right" class="g24-muted">' + (t.after === null ? '—' : naira(t.after)) + '</td></tr>';
      }).join('') + '</tbody></table></div>';
  }
  function txRefresh() { var box = document.getElementById('tx-list'); if (box) box.innerHTML = txTable(); }
  async function viewTransactions() {
    var data = await Promise.all([api('transactions'), api('pods').catch(function () { return []; }), state.me ? Promise.resolve(state.me) : api('me').catch(function () { return null; })]);
    var pods = Array.isArray(data[1]) ? data[1] : (data[1] && (data[1].pods || data[1].items)) || [];
    txPods = {};
    pods.forEach(function (p) { txPods[p.id] = p.name; });
    if (data[2]) state.me = data[2];
    txBalance = state.me ? state.me.balance_kobo : 0;
    var raw = data[0].transactions || [];
    // Newest first: the balance after each entry is worked back from today's balance.
    var bal = raw.length < 1000 ? txBalance : null;
    txAll = raw.map(function (t) {
      var row = Object.assign({}, t, { info: null, after: bal, ms: new Date(String(t.created_at).replace(' ', 'T') + 'Z').getTime() });
      if (bal !== null) bal -= t.amount_kobo;
      return row;
    });
    txAll.forEach(function (t) { t.info = txInfo(t); });
    var month = Date.now() - 30 * 864e5, inM = 0, outM = 0, gpuM = 0;
    txAll.forEach(function (t) {
      if (t.ms < month) return;
      if (t.amount_kobo >= 0) inM += t.amount_kobo; else outM -= t.amount_kobo;
      if (t.info.kind === 'gpu') gpuM -= t.amount_kobo;
    });
    var tabs = TX_KINDS.map(function (k) {
      var n = k[0] === 'all' ? txAll.length : txAll.filter(function (t) { return t.info.kind === k[0]; }).length;
      return '<button type="button" data-action="tx-kind" data-k="' + k[0] + '" aria-pressed="' + (txF.kind === k[0]) + '">' + k[1] + '<i>' + n + '</i></button>';
    }).join('');
    var days = [['7', 'Last 7 days'], ['30', 'Last 30 days'], ['90', 'Last 90 days'], ['all', 'All time']];
    return '<div class="g24-enter">' + pageHead('Transactions', 'Every deposit, charge and credit on your account, newest first.',
        '<button type="button" class="g24-btn ghost sm" data-action="tx-csv">' + ico('download') + 'Download CSV</button><a class="g24-btn sm" href="#/billing">' + ico('plus') + 'Add funds</a>') +
      '<div class="g24-grid stats">' +
        statCard('Wallet balance', txBalance, 'naira', 'Available now', 'wallet') +
        statCard('Money in', inM, 'naira', 'Last 30 days', 'plus') +
        statCard('Money out', outM, 'naira', 'Last 30 days', 'chart') +
        statCard('GPU time', gpuM, 'naira', 'Last 30 days', 'cpu') +
      '</div>' +
      '<div class="g24-card g24-tx-card"><div class="g24-tx-bar"><div class="g24-wal-tabs" role="group" aria-label="Transaction type">' + tabs + '</div>' +
        '<div class="g24-tx-tools"><div class="g24-search">' + ico('search') + '<input class="g24-input" type="search" id="tx-q" placeholder="Search description, pod or reference" aria-label="Search transactions" value="' + esc(txF.q) + '"></div>' +
        '<select class="g24-select g24-filter" id="tx-days" aria-label="Date range">' + days.map(function (d) { return '<option value="' + d[0] + '"' + (txF.days === d[0] ? ' selected' : '') + '>' + d[1] + '</option>'; }).join('') + '</select></div></div>' +
        '<div class="g24-tx-sum" id="tx-sum"></div><div id="tx-list">' + txTable() + '</div></div></div>';
  }

  async function viewHistory() {
    histItems = (await api('history')).items || [];
    var n = { all: histItems.length, job: 0, pod: 0 };
    histItems.forEach(function (it) { n[it.kind]++; });
    var tabs = [['all', 'All'], ['job', 'Generations'], ['pod', 'Deployments']].map(function (t) {
      return '<button type="button" data-action="hist-filter" data-f="' + t[0] + '" aria-pressed="' + (histFilter === t[0]) + '">' + t[1] + '<i>' + n[t[0]] + '</i></button>';
    }).join('');
    return '<div class="g24-enter">' + pageHead('History', 'Everything you generate is saved here, with the models and GPUs you have deployed.') +
      '<div class="g24-htabs" role="group" aria-label="Filter history">' + tabs + '</div>' +
      '<div id="g24-hist">' + histGrid() + '</div></div>';
  }
  function openHistory(id) {
    var num = String(id).replace('job-', '');
    api('history/' + num).then(function (it) {
      var media = it.media_type === 'image' ? '<img class="g24-hmedia" src="' + esc(it.media_url) + '" alt="Result">'
        : it.media_type === 'video' ? '<video class="g24-hmedia" src="' + esc(it.media_url) + '" controls playsinline></video>'
        : it.media_type === 'audio' ? '<audio style="width:100%" src="' + esc(it.media_url) + '" controls></audio>' : '';
      var pretty = function (t) { try { return JSON.stringify(JSON.parse(t), null, 2); } catch (e) { return t || ''; } };
      openModal({ title: it.title, noForm: true, wide: true,
        body: '<div class="g24-hmeta">' + histStatus(it) + '<span class="g24-muted">' + esc(dateStr(it.created_at)) + '</span></div>' + media +
          (it.output ? '<div class="g24-field"><label>Result</label><pre class="g24-code g24-hpre">' + esc(pretty(it.output)) + '</pre></div>' : '<p class="g24-muted">The result is saved here when the job finishes.</p>') +
          '<div class="g24-field"><label>What you sent</label><pre class="g24-code g24-hpre">' + esc(pretty(it.input)) + '</pre></div>',
        actions: '<button class="g24-btn ghost" type="button" data-action="hist-delete" data-id="' + esc(num) + '">' + ico('trash') + 'Delete</button>' +
          (it.media_url ? '<a class="g24-btn ghost" href="' + esc(it.media_url) + '" download target="_blank" rel="noopener">Download</a>' : '') +
          '<button class="g24-btn" type="button" data-action="close-modal">Done</button>' });
    }).catch(function (e) { toast(e.message, 'err'); });
  }

  async function viewMore() {
    var items = [['history', 'History', 'clock'], ['catalog', 'Rent GPU', 'cpu'], ['endpoints', 'Serverless', 'waves'], ['analytics', 'Analytics', 'chart'], ['billing', 'Wallet & Deposits', 'wallet'], ['api-keys', 'API Keys', 'key'], ['docs', 'API Docs', 'book'], ['support', 'Support', 'life'], ['settings', 'Settings', 'gear']];
    return '<div class="g24-enter">' + pageHead('More', 'Everything else in your console.') +
      '<div class="g24-card"><div class="g24-list">' + items.map(function (i) {
        return '<a class="g24-row g24-link-row" href="#/' + i[0] + '">' + ico(i[2]) + '<div class="grow"><strong>' + i[1] + '</strong></div>' + ico('chevron') + '</a>';
      }).join('') + '</div></div>' +
      (isStandalone() ? '' : '<div class="g24-card" id="g24-install-card"' + (canInstall() ? '' : ' hidden') + ' style="margin-top:14px"><h3>Install the GPU24 app</h3><p class="g24-muted" style="margin:4px 0 12px">Add GPU24 to your phone or computer. It opens full screen from your home screen, like any other app.</p><button class="g24-btn" type="button" data-action="install-app">' + ico('download') + 'Install app</button></div>') +
      '</div>';
  }

  /* ---------- v1.2: model workspace, install progress, assistant ---------- */

  function gpuFits(g, m) { return g.memory_gb >= (m.min_vram_gb || 0); }
  function cheapestFit(gpus, m) {
    var fits = gpus.filter(function (g) { return gpuFits(g, m) && g.secure_kobo && !g.unavailable; });
    fits.sort(function (a, b) { return a.secure_kobo - b.secure_kobo; });
    return fits[0] || null;
  }
  function modelById(id) {
    return ((state.models && state.models.models) || []).find(function (x) { return x.id === id; }) || null;
  }

  var DEFAULT_STEPS = [
    'Pick a GPU with enough memory for this model. We recommend the one shown below.',
    'Launch. The model installs automatically. Installation is free.',
    'When the status turns to Ready, open the workspace and start experimenting.',
    'Pause the pod when you are done. GPU billing stops and your model stays saved.',
  ];

  async function viewModel(id) {
    await ensureModels();
    var gpus = await ensureGpus();
    var m = modelById(id);
    if (!m) return emptyState('Model not found', 'It may have been removed from the Models Lab.', '<a class="g24-btn" href="#/market">Back to Models Lab</a>');
    var cats = state.models.categories || {};
    var rec = cheapestFit(gpus, m);
    var steps = m.steps && m.steps.length ? m.steps : DEFAULT_STEPS;
    var ready = !!m.image;
    var gpuRows = gpus.map(function (g) {
      var fits = gpuFits(g, m);
      return '<tr' + (fits ? '' : ' class="g24-dim"') + '><td><strong>' + esc(g.name) + '</strong>' + (rec && rec.id === g.id ? ' <span class="g24-pill ok">Recommended</span>' : '') +
        '</td><td>' + g.memory_gb + ' GB</td><td>' + (g.secure_kobo ? hourly(g.secure_kobo) : '—') + '</td><td>' + (g.community_kobo ? hourly(g.community_kobo) : '—') + '</td>' +
        '<td>' + (fits ? '<span class="g24-pill ok">Fits</span>' : '<span class="g24-pill warn">Too small</span>') + '</td></tr>';
    }).join('');
    var gpuOpts = gpus.filter(function (g) { return g.secure_kobo; }).map(function (g) {
      return '<option value="' + esc(g.id) + '" data-secure="' + (g.secure_kobo || 0) + '" data-community="' + (g.community_kobo || 0) + '"' + (rec && rec.id === g.id ? ' selected' : '') + '>' +
        esc(g.name) + ' · ' + g.memory_gb + ' GB' + (gpuFits(g, m) ? '' : ' (too small)') + '</option>';
    }).join('');

    return '<div class="g24-enter">' +
      '<a class="g24-back" href="#/market">' + ico('chevron', 'flip') + 'Models Lab</a>' +
      '<figure class="g24-model-banner"><img src="' + esc(C.assetsUrl + 'img/models/' + (m.photo || m.id) + '.jpg?v=3') + '"' + photoHue(m) + ' alt="Example of what you can create with ' + esc(m.name) + '" width="1280" height="534" decoding="async" onerror="this.parentNode.remove()">' +
        '<figcaption><b>What you can create with ' + esc(m.name) + '</b><span>AI-generated example</span></figcaption></figure>' +
      '<section class="g24-model-hero"><div class="g24-model-hero-ico">' + ico(CAT_ICON[m.category] || 'code') + '</div>' +
        '<div class="grow"><div class="g24-model-badges"><span class="g24-free">Free to install</span>' + openBadge(m) + (m.consent_required ? '<span class="g24-tag warn-tag">Consent required</span>' : '') + '</div>' +
        '<h2>' + esc(m.name) + '</h2><p>' + esc(m.summary) + '</p>' +
        '<div class="g24-chips">' + m.tags.map(function (t) { return '<span class="g24-chip">' + esc(t) + '</span>'; }).join('') + '</div></div></section>' +
      '<div class="g24-workspace-grid">' +
        '<div class="g24-stack">' +
          (m.about ? '<div class="g24-card"><h3>About ' + esc(m.name) + '</h3><p class="g24-about">' + esc(m.about) + '</p>' +
            (m.source ? '<a class="g24-btn ghost sm" style="margin-top:12px" href="' + esc(m.source) + '" target="_blank" rel="noopener">' + ico('external') + 'Project page</a>' : '') + '</div>' : '') +
          (m.uses && m.uses.length ? '<div class="g24-card"><h3>What you can do with it</h3><ul class="g24-uses">' + m.uses.map(function (u) { return '<li>' + ico('check') + '<span>' + esc(u) + '</span></li>'; }).join('') + '</ul></div>' : '') +
          '<div class="g24-card"><h3>How to deploy it on a GPU</h3><ol class="g24-steps-list">' + [
            C.loggedIn ? 'Make sure your wallet has funds. One hour of the GPU you choose must be covered before launch.' : 'Create a free account or sign in, then add funds to your wallet.',
            'In the "Install & launch" panel, choose a GPU with at least ' + m.min_vram_gb + ' GB of memory.' + (rec ? ' We recommend the ' + rec.name + ', the lowest-priced GPU that fits.' : ''),
            'Choose Secure or Community cloud. Community is usually cheaper; Secure runs in certified data centres.',
            (m.consent_required ? 'Tick the consent box, then press' : 'Press') + ' "Install & launch". GPU24 installs ' + m.name + ' on the GPU automatically. There is nothing to set up yourself.',
            'You are taken to the pod page, which shows the progress. When the status turns to Ready, the workspace opens on that page.',
            'Press Pause when you are finished so GPU billing stops' + (m.volume > 0 ? '; your model stays saved and resumes without downloading again.' : '.'),
          ].map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('') + '</ol>' +
            '<p class="g24-hint" style="margin-top:12px">Prefer code? Deploy it automatically from your own project with an API key: send <code>{"model_id": "' + esc(m.id) + '", "gpu_id": "' + esc(rec ? rec.id : 'GPU_ID') + '"}</code> to <code>POST /pods</code>. ' + (C.loggedIn ? '<a href="#/api-keys">Get an API key</a>.' : '') + '</p></div>' +
          '<div class="g24-card"><h3>How to use it</h3><ol class="g24-steps-list">' + steps.map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ol></div>' +
          (m.tips && m.tips.length ? '<div class="g24-card"><h3>Good to know</h3><ul class="g24-tips">' + m.tips.map(function (u) { return '<li>' + esc(u) + '</li>'; }).join('') + '</ul></div>' : '') +
          '<div class="g24-card"><h3>What you need</h3>' +
            '<div class="g24-req"><div>' + ico('cpu') + '<span class="g24-muted">Minimum GPU memory</span><b>' + m.min_vram_gb + ' GB VRAM</b></div>' +
            '<div>' + ico('server') + '<span class="g24-muted">Opens port</span><b>' + esc((m.ports || []).join(', ') || '—') + '</b></div>' +
            '<div>' + ico('book') + '<span class="g24-muted">Licence</span><b>' + esc(m.license || 'Open source') + '</b></div>' +
            (m.volume > 0 ? '<div>' + ico('inbox') + '<span class="g24-muted">Saved storage</span><b>' + Math.max(10, m.volume) + ' GB</b></div>' : '') + '</div>' +
            (m.has_password ? '<p class="g24-muted" style="margin-top:12px">A private password is created for this workspace. You will find it on the pod page.</p>' : '') +
            (m.gpu_note ? '<p class="g24-muted" style="margin-top:12px">' + esc(m.gpu_note) + '</p>' : '') +
            (rec ? '<p class="g24-rec">' + ico('spark') + ' Recommended: <b>' + esc(rec.name) + '</b> from ' + hourly(rec.secure_kobo) + '</p>' : '') +
          '</div>' +
          '<div class="g24-card"><h3>GPUs for this model</h3><div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>GPU</th><th>Memory</th><th>Secure</th><th>Community</th><th>Fit</th></tr></thead><tbody>' + gpuRows + '</tbody></table></div></div>' +
        '</div>' +
        '<aside class="g24-stack"><div class="g24-card g24-launch">' +
          '<h3>Install &amp; launch</h3>' +
          (ready ? '' : '<div class="g24-banner"><span style="color:var(--text)">This model is being prepared. You can launch it once the admin adds its image.</span></div>') +
          '<div class="g24-field"><label for="ml-gpu">GPU</label><select class="g24-select" id="ml-gpu">' + gpuOpts + '</select></div>' +
          '<div class="g24-form-grid"><div class="g24-field"><label for="ml-count">GPUs</label><input class="g24-input" id="ml-count" type="number" min="1" max="8" value="1"></div>' +
          '<div class="g24-field"><label for="ml-cloud">Cloud</label><select class="g24-select" id="ml-cloud"><option value="SECURE">Secure</option><option value="COMMUNITY">Community</option></select></div></div>' +
          '<div class="g24-charges" id="ml-charges">' +
            '<div><span>Model installation</span><b class="ok-text">Free</b></div>' +
            '<div><span>GPU rental</span><b id="ml-rate">—</b></div>' +
            (m.volume > 0 ? '<div><span>Storage (' + Math.max(10, m.volume) + ' GB)</span><b id="ml-store">—</b></div>' : '') +
            '<div><span>Covered by your wallet</span><b id="ml-hours">—</b></div>' +
            '<p>You pay for GPU time while the pod runs.' + (m.volume > 0 ? ' Pause any time: your model stays saved for a small hourly storage fee and resumes without downloading again.' : ' Stopped pods are not billed.') + ' No platform fee on top of the rental.</p>' +
          '</div>' +
          (m.consent_required ? '<label class="g24-consent"><input type="checkbox" id="ml-consent"> <span>I have consent from everyone whose face, voice or likeness this model uses, I will label synthetic media, and I accept the acceptable-use policy.</span></label>' : '') +
          (C.loggedIn ? '<button class="g24-btn g24-btn-xl" type="button" id="ml-launch" data-action="model-launch" data-id="' + esc(m.id) + '"' + (ready ? '' : ' disabled') + '>' + ico('rocket') + 'Install &amp; launch</button>'
            : '<a class="g24-btn g24-btn-xl" id="ml-launch" data-id="' + esc(m.id) + '" href="' + esc(C.loginUrl) + '">Sign in to deploy</a>') +
          '<p class="g24-hint" style="text-align:center;margin-top:10px">Launches in about a minute. We set everything up for you.</p>' +
        '</div></aside>' +
      '</div></div>';
  }

  function updateModelCharges() {
    var sel = document.getElementById('ml-gpu');
    if (!sel) return;
    var opt = sel.options[sel.selectedIndex];
    var cloud = document.getElementById('ml-cloud').value;
    var count = Math.max(1, Math.min(8, parseInt(document.getElementById('ml-count').value, 10) || 1));
    var unit = Number(cloud === 'COMMUNITY' ? opt.dataset.community : opt.dataset.secure);
    var rate = unit * count;
    var mm = modelById(document.getElementById('ml-launch').dataset.id);
    var me = state.me || { balance_kobo: 0, volume_kobo_gb_hour: (state.models && state.models.volume_kobo_gb_hour) || 0 };
    var store = mm && mm.volume > 0 ? Math.ceil(Math.max(10, mm.volume) * (me.volume_kobo_gb_hour || 0)) : 0;
    var st = document.getElementById('ml-store');
    if (st) st.textContent = hourly(store);
    document.getElementById('ml-rate').textContent = rate ? hourly(rate) : 'Not available for this cloud';
    if (rate) rate += store;
    document.getElementById('ml-hours').textContent = rate && state.me ? (Math.floor(me.balance_kobo / rate) + ' h') : '—';
    var btn = document.getElementById('ml-launch');
    if (btn && modelById(btn.dataset.id) && modelById(btn.dataset.id).image) {
      if (C.loggedIn) btn.disabled = !rate || me.balance_kobo < rate;
    }
  }

  function launchModel(id) {
    var m = modelById(id);
    if (!m) return;
    var consent = document.getElementById('ml-consent');
    if (m.consent_required && !(consent && consent.checked)) {
      return toast('Please confirm the consent and acceptable-use terms first.', 'err');
    }
    var btn = document.getElementById('ml-launch');
    btn.disabled = true;
    btn.innerHTML = 'Launching…';
    var req = api('pods', { method: 'POST', body: {
      gpu_id: document.getElementById('ml-gpu').value,
      gpu_count: parseInt(document.getElementById('ml-count').value, 10) || 1,
      cloud_type: document.getElementById('ml-cloud').value,
      model_id: m.id, image: m.image, name: m.id, ports: m.ports, consent: !!(consent && consent.checked),
    } });
    gpuLaunch('Setting up ' + m.name, req).then(function (pod) {
      state.me = null;
      go('pods/' + pod.id);
    }).catch(function (e) {
      toast(e.message, 'err');
      btn.disabled = false;
      btn.innerHTML = ico('rocket') + 'Install &amp; launch';
    });
  }

  /* Pod: install progress, workspace, charges */

  var POD_STAGES = [
    { key: 'reserve', label: 'Reserving GPU', hint: 'Finding a machine with your GPU' },
    { key: 'install', label: 'Installing model', hint: 'Downloading and setting up the model (free)' },
    { key: 'start', label: 'Starting service', hint: 'Starting the workspace' },
    { key: 'ready', label: 'Ready', hint: 'Open the workspace below' },
  ];

  function podStage(p) {
    var st = String(p.status).toUpperCase();
    var web = (p.connect || []).find(function (c) { return c.url; });
    if (st === 'RUNNING') return web ? 3 : 2;
    if (st === 'PENDING') return 1;
    return -1;
  }

  function stepper(stage) {
    return '<ol class="g24-stepper" aria-label="Setup progress">' + POD_STAGES.map(function (s, i) {
      var cls = stage > i ? 'done' : stage === i ? 'active' : '';
      return '<li class="' + cls + '"><span class="dot">' + (stage > i ? ico('check') : (i + 1)) + '</span><div><b>' + esc(s.label) + '</b><small>' + esc(s.hint) + '</small></div></li>';
    }).join('') + '</ol>';
  }

  function podCharges(p) {
    var bal = state.me ? state.me.balance_kobo : 0;
    return '<div class="g24-charges">' +
      '<div><span>Model installation</span><b class="ok-text">Free</b></div>' +
      '<div><span>GPU rental</span><b>' + hourly(p.rate_kobo) + '</b></div>' +
      '<div><span>Spent on this pod</span><b>' + naira(p.spent_kobo || 0) + '</b></div>' +
      '<div><span>Wallet balance</span><b>' + naira(bal) + '</b></div>' +
      '<p>Only GPU rental is charged, every 5 minutes while the pod runs. Installation and platform features are free.</p></div>';
  }

  function workspaceCard(p) {
    var web = (p.connect || []).find(function (c) { return c.url && c.port === 8888 && p.password; }) || (p.connect || []).find(function (c) { return c.url; });
    if (!web) return '<div class="g24-card"><h3>Workspace</h3><div class="g24-muted">No web workspace is exposed by this pod. Choose a model with a web port to experiment in the browser.</div></div>';
    if (String(p.status).toUpperCase() !== 'RUNNING') return '<div class="g24-card g24-workspace-wait"><h3>Workspace</h3><p class="g24-muted">Opens here as soon as the pod is ready.</p></div>';
    return '<div class="g24-card g24-workspace"><div class="g24-workspace-head"><h3>Workspace</h3><div class="g24-actions">' +
      '<a class="g24-btn ghost sm" href="' + esc(web.url) + '" target="_blank" rel="noopener">' + ico('external') + 'Open in new tab</a></div></div>' +
      '<div class="g24-frame-wrap"><iframe class="g24-frame" src="' + esc(web.url) + '" title="Model workspace" loading="lazy" allow="microphone; camera; clipboard-read; clipboard-write" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>' +
      '<p class="g24-hint">If the workspace does not load here, some models block embedding. Use "Open in new tab".</p></div>';
  }

  function connectCard(p) {
    var st = String(p.status).toUpperCase();
    if (st === 'TERMINATED') return '';
    var list = p.connect || [], running = st === 'RUNNING';
    var maps = {};
    (p.runtime_ports || []).forEach(function (x) { if (x && x.private) maps[x.private] = x; });
    if (p.port_mappings && typeof p.port_mappings === 'object') Object.keys(p.port_mappings).forEach(function (k) { if (!maps[k]) maps[k] = { public: p.port_mappings[k], ip: p.public_ip }; });
    var http = list.filter(function (c) { return c.url; }).map(function (c) {
      var name = { 8888: 'Jupyter notebook', 7860: 'Web app', 8188: 'ComfyUI', 3000: 'Web app', 8080: 'Web app' }[c.port] || 'HTTP service';
      return '<div class="g24-sv-url"><span class="g24-chip">' + c.port + '</span><div class="grow"><small>' + name + '</small><code>' + esc(c.url) + '</code></div>' +
        (running ? '<a class="g24-btn sm" href="' + esc(c.url) + '" target="_blank" rel="noopener">' + ico('external') + 'Open</a>' : '') + copyBtn(c.url, 'Link copied') + '</div>';
    }).join('');
    var tcp = list.filter(function (c) { return !c.url; }).map(function (c) {
      var m = maps[c.port], ip = m && (m.ip || p.public_ip), pub = m && m.public;
      var ready = running && ip && pub;
      var cmd = c.port === 22 ? (ready ? 'ssh root@' + ip + ' -p ' + pub : '') : (ready ? ip + ':' + pub : '');
      if (c.port === 22 && p.ssh_direct && p.ssh_direct.command) cmd = p.ssh_direct.command;
      return '<div class="g24-sv-url"><span class="g24-chip">' + c.port + '</span><div class="grow"><small>' + (c.port === 22 ? 'SSH terminal' : 'TCP port') + '</small><code>' + esc(cmd || (running ? 'Getting the address…' : 'Shown when the pod is running')) + '</code></div>' +
        (cmd ? copyBtn(cmd, c.port === 22 ? 'SSH command copied' : 'Address copied') : '') + '</div>';
    }).join('');
    if (!http && !tcp) return '';
    return '<div class="g24-card"><h3>Connect</h3>' + (running ? '' : '<p class="g24-muted" style="margin-bottom:8px">These open as soon as the pod is running.</p>') + http + tcp +
      (p.password && list.some(function (c) { return c.port === 8888; }) ? '<div class="g24-sv-url"><span class="g24-chip">' + ico('key') + '</span><div class="grow"><small>Jupyter password</small><code>' + esc(p.password) + '</code></div>' + copyBtn(p.password, 'Password copied') + '</div>' : '') + '</div>';
  }
  function logsCard(p) {
    if (String(p.status).toUpperCase() === 'TERMINATED') return '';
    return '<div class="g24-card"><div class="g24-sv-mhead"><h3>Logs</h3><button class="g24-btn ghost sm" type="button" data-action="pod-logs" data-id="' + esc(p.id) + '">' + ico('list') + 'Load latest</button></div>' +
      '<pre class="g24-code g24-sv-out" id="g24-logs" style="min-height:90px;max-height:360px">Press "Load latest" to see what your pod has printed.</pre></div>';
  }

  var podPoll = null;
  async function viewPodV2(id) {
    var p = await api('pods/' + encodeURIComponent(id));
    var stage = podStage(p);
    if (podPoll) clearTimeout(podPoll);
    if (stage >= 0 && stage < 3 && String(p.status).toUpperCase() !== 'EXITED') {
      podPoll = setTimeout(function () { if (currentRoute() === 'pods/' + id) render(); }, 6000);
    }
    var header = pageHead(p.name, p.gpu_count + '× ' + (p.gpu_name || p.gpu_id) + ' · ' + (p.cloud_type === 'COMMUNITY' ? 'Community' : 'Secure'),
      '<div class="g24-actions">' + podButtons(p) + '</div>');
    var progress = stage >= 0 && stage < 3
      ? '<div class="g24-card g24-progress g24-setup"><div class="g24-setup-top"><div class="g24-setup-art">' + gpuArt('spin') + '</div>' +
          '<div class="g24-setup-info"><span class="g24-pill accent">' + esc(POD_STAGES[stage].label) + '</span><h3>Setting up your GPU</h3>' +
          '<p class="g24-muted">' + esc(POD_STAGES[stage].hint) + '. This page updates by itself and opens your workspace when it is ready.</p>' +
          '<div class="g24-setup-time" data-g24-eta="' + (p.volume_gb >= 100 ? 600 : 360) + '" data-since="' + (tsOf(p.created_at) || Date.now()) + '"><b>--:--</b><small>estimated time left</small></div>' +
          '<div class="g24-setup-bar"><i></i></div></div></div>' + stepper(stage) + '</div>'
      : '';
    return '<div class="g24-enter">' + header + progress +
      '<div class="g24-workspace-grid">' +
        '<div class="g24-stack">' + connectCard(p) + apiCard(p) + workspaceCard(p) + '</div>' +
        '<aside class="g24-stack">' +
          '<div class="g24-card"><h3>Status</h3><div class="g24-list">' +
            '<div class="g24-row"><div class="grow g24-muted">Status</div>' + statusPill(p.status) + '</div>' +
            '<div class="g24-row"><div class="grow g24-muted">Public IP</div><b>' + esc(p.public_ip || (p.ssh_direct && p.ssh_direct.host) || '—') + '</b></div>' +
            '<div class="g24-row"><div class="grow g24-muted">Created</div><span>' + esc(dateStr(p.created_at)) + '</span></div>' +
            '<div class="g24-row"><div class="grow g24-muted">Ports</div><span>' + esc((p.connect || []).map(function (c) { return c.port + '/' + c.proto; }).join(', ') || '—') + '</span></div>' +
            (p.password ? '<div class="g24-row"><div class="grow g24-muted">Workspace password</div><code>' + esc(p.password) + '</code></div>' : '') +
          '</div></div>' +
          ((p.connect || []).filter(function (c) { return c.url; }).length > 1 ? '<div class="g24-card"><h3>More tools on this pod</h3><div class="g24-list">' +
            (p.connect || []).filter(function (c) { return c.url; }).slice(1).map(function (c) {
              return '<div class="g24-row"><div class="grow">Port ' + c.port + '</div><a class="g24-btn ghost sm" href="' + esc(c.url) + '" target="_blank" rel="noopener">' + ico('external') + 'Open</a></div>';
            }).join('') + '</div></div>' : '') +
          usageCard(p) + storageCard(p) +
          '<div class="g24-card"><h3>Charges</h3>' + podCharges(p) + '</div>' +
        '</aside>' +
      '</div></div>';
  }

  /* "Use from your code": the model's HTTPS address, model name and pod key, ready to paste. */
  function apiCard(p) {
    var a = p.api;
    if (!a || !a.url) return '';
    var ex;
    if (a.kind === 'openai') {
      ex = 'curl ' + a.url + '/chat/completions \\\n  -H "Authorization: Bearer ' + (p.api_key || 'YOUR_KEY') + '" \\\n  -H "Content-Type: application/json" \\\n  -d \'{"model": "' + (a.model || 'MODEL') + '", "messages": [{"role": "user", "content": "Hello!"}]}\'';
    } else if (a.kind === 'embeddings') {
      ex = 'curl ' + a.url + '/embeddings \\\n  -H "Authorization: Bearer ' + (p.api_key || 'YOUR_KEY') + '" \\\n  -H "Content-Type: application/json" \\\n  -d \'{"input": ["Hello world"]}\'';
    } else {
      ex = a.docs || '';
    }
    var py = a.kind === 'openai' ? 'from openai import OpenAI\nai = OpenAI(base_url="' + a.url + '", api_key="' + (p.api_key || 'YOUR_KEY') + '")\nprint(ai.chat.completions.create(model="' + (a.model || 'MODEL') + '",\n      messages=[{"role": "user", "content": "Hello!"}]).choices[0].message.content)' : '';
    function line(label, val, msg) {
      return '<div class="g24-row"><div class="g24-muted" style="width:120px;flex:none">' + label + '</div><code class="grow" style="overflow-wrap:anywhere">' + esc(val) + '</code>' + copyBtn(val, msg) + '</div>';
    }
    return '<div class="g24-card g24-apicard"><div class="g24-row" style="margin-bottom:6px"><h3 class="grow" style="margin:0">Use from your code</h3><a class="g24-btn ghost sm" href="#/docs">' + ico('book') + 'API docs</a></div>' +
      '<p class="g24-muted" style="margin:0 0 12px">' + (a.kind === 'openai' ? 'This model speaks the OpenAI API. Use any OpenAI SDK with the address and key below, from your server or your website.' : esc(a.docs || '')) + '</p>' +
      '<div class="g24-list">' + line('API address', a.url, 'Address copied') + (a.model ? line('Model name', a.model, 'Model name copied') : '') +
        (p.api_key ? line('Pod key', p.api_key, 'Pod key copied') : '') + '</div>' +
      '<p class="g24-hint" style="margin:10px 0 12px">The pod key only opens this pod, so it is safe in a web page. Your GPU24 API key works here too; keep that one on your server.</p>' +
      (ex ? '<div class="g24-doc-code"><div class="g24-doc-code-head"><span>curl</span>' + copyBtn(ex, 'Code copied') + '</div><pre class="g24-pre"><code>' + esc(ex) + '</code></pre></div>' : '') +
      (py ? '<div class="g24-doc-code"><div class="g24-doc-code-head"><span>Python</span>' + copyBtn(py, 'Code copied') + '</div><pre class="g24-pre"><code>' + esc(py) + '</code></pre></div>' : '') +
      '</div>';
  }

  function tsOf(d) { return d ? new Date(String(d).replace(' ', 'T') + 'Z').getTime() : 0; }

  function storageCard(p) {
    if (!p.volume_gb || String(p.status).toUpperCase() === 'TERMINATED') return '';
    var paused = /EXITED|STOPPED/.test(String(p.status).toUpperCase());
    var paid = p.storage_paid_until && tsOf(p.storage_paid_until) > Date.now();
    var line = p.storage_due ? '<span class="g24-pill danger">Add funds</span>'
      : paid ? '<span class="g24-pill ok">Paid until ' + esc(dateStr(p.storage_paid_until, true)) + '</span>'
      : paused ? '<span class="g24-pill ok">Billed hourly</span>' : '<span class="g24-pill">Included while running</span>';
    return '<div class="g24-card"><h3>Saved storage</h3><div class="g24-list">' +
      '<div class="g24-row"><div class="grow g24-muted">Space for your model and files</div><b>' + p.volume_gb + ' GB</b></div>' +
      '<div class="g24-row"><div class="grow g24-muted">Price while paused</div><b>' + hourly(p.storage_hour_kobo) + '</b></div>' +
      '<div class="g24-row"><div class="grow g24-muted">Status</div>' + line + '</div></div>' +
      '<p class="g24-hint" style="margin-top:10px">' + (p.storage_due ? 'Your wallet is empty. Your files are still saved and storage keeps adding up by the hour. Add funds before you resume.'
        : paused ? 'Your model is saved. Storage is charged by the hour from your wallet until you resume or delete the pod.'
        : 'Pause the pod to stop GPU billing. Your model stays saved and resumes without downloading again.') + '</p></div>';
  }

  function meter(label, pct, sub) {
    var v = pct === null || pct === undefined ? null : Math.max(0, Math.min(100, pct));
    return '<div class="g24-meter"><div class="g24-meter-top"><span>' + label + '</span><b>' + (v === null ? '—' : v + '%') + '</b></div>' +
      '<div class="g24-meter-bar"><i style="width:' + (v || 0) + '%"' + (v !== null && v >= 90 ? ' class="hot"' : '') + '></i></div>' + (sub ? '<small>' + sub + '</small>' : '') + '</div>';
  }
  function usageHtml(m) {
    if (!m || !m.running) return '<p class="g24-muted">Live usage appears here while the pod is running.</p>';
    var up = m.uptime_s ? Math.floor(m.uptime_s / 3600) + 'h ' + Math.floor(m.uptime_s % 3600 / 60) + 'm' : '';
    return meter('GPU load', m.gpu_percent) + meter('GPU memory', m.vram_percent) +
      meter('CPU', m.cpu_percent, m.vcpus ? m.vcpus + ' vCPU' : '') + meter('Memory (RAM)', m.mem_percent, m.memory_gb ? m.memory_gb + ' GB' : '') +
      '<div class="g24-usage-foot"><span>System disk <b>' + (m.disk_gb || '—') + ' GB</b></span><span>Saved storage <b>' + (m.volume_gb || 0) + ' GB</b></span>' + (up ? '<span>Running <b>' + up + '</b></span>' : '') + '</div>';
  }
  var usagePoll = null;
  function usageCard(p) {
    if (String(p.status).toUpperCase() !== 'RUNNING') return '';
    return '<div class="g24-card"><h3>Live usage</h3><div id="g24-usage" data-id="' + esc(p.id) + '"><div class="g24-skel" style="height:150px"></div></div></div>';
  }
  function loadUsage() {
    if (usagePoll) { clearTimeout(usagePoll); usagePoll = null; }
    var box = document.getElementById('g24-usage');
    if (!box) return;
    var id = box.dataset.id;
    api('pods/' + encodeURIComponent(id) + '/metrics').then(function (m) {
      var b = document.getElementById('g24-usage');
      if (!b || b.dataset.id !== id) return;
      b.innerHTML = usageHtml(m);
      usagePoll = setTimeout(loadUsage, 10000);
    }).catch(function () { var b = document.getElementById('g24-usage'); if (b) b.innerHTML = usageHtml(null); });
  }

  /* AI assistant */

  var chat = { msgs: [], busy: false, listening: false };
  try { chat.msgs = JSON.parse(sessionStorage.getItem('g24_chat') || '[]'); } catch (e) { chat.msgs = []; }
  function saveChat() { try { sessionStorage.setItem('g24_chat', JSON.stringify(chat.msgs.slice(-40))); } catch (e) {} }

  var SUGGESTIONS = [
    'Give me an image generator I can use today',
    'I want to clone my voice for a podcast',
    'Test my server and tell me if it is ready',
    'How much is in my wallet and what am I paying for?',
    'Open my pods and pause anything that is idle',
  ];

  async function viewAssistant() {
    await ensureModels();
    await ensureGpus();
    if (!state.me.assistant) {
      return '<div class="g24-edge-pad g24-enter">' + pageHead('AI Assistant', 'Tell it what you need. It finds the models and sets them up.') +
        '<div class="g24-card g24-login">' + emptyArt() + '<h3>Assistant not connected yet</h3><p class="g24-muted" style="margin:8px 0 16px">An administrator needs to add the AI key in Settings. You can still browse and launch models from the Models Lab.</p>' +
        '<a class="g24-btn" href="#/market">Open Models Lab</a></div></div>';
    }
    return assistantHtml();
  }

  function assistantHtml() {
    var bubbles = chat.msgs.length ? chat.msgs.map(bubbleHtml).join('') : welcomeHtml();
    return '<div class="g24-chat" id="g24-chat">' +
      '<div class="g24-chat-scroll" id="g24-chat-scroll">' + bubbles + (chat.busy ? typingHtml() : '') + '</div>' +
      '<form class="g24-composer" id="g24-chat-form" autocomplete="off">' +
        '<button class="g24-mic' + (chat.listening ? ' on' : '') + '" type="button" data-action="mic" id="g24-mic" aria-label="' + (chat.listening ? 'Stop listening' : 'Speak your request') + '" aria-pressed="' + chat.listening + '">' + ico('mic') + '</button>' +
        '<textarea class="g24-composer-input" id="g24-chat-input" rows="1" maxlength="2000" placeholder="' + (chat.listening ? 'Listening…' : 'Tell me what you need…') + '" aria-label="Message the assistant"></textarea>' +
        '<button class="g24-send" type="submit" aria-label="Send" ' + (chat.busy ? 'disabled' : '') + '>' + ico('send') + '</button>' +
      '</form></div>';
  }

  function welcomeHtml() {
    return '<div class="g24-welcome"><div class="g24-welcome-ico">' + aiGpu() + '</div><h2>How can I help?</h2>' +
      '<p class="g24-muted">Type or speak. I can open any page, set up and test servers, manage your wallet, API keys and serverless endpoints' + (C.isAdmin ? ', run the admin panel' : '') + ' and answer anything about GPU24. Anything that costs money or deletes something waits for your confirm.</p>' +
      '<div class="g24-suggest">' + SUGGESTIONS.map(function (s) {
        return '<button type="button" class="g24-suggest-btn" data-action="suggest" data-text="' + esc(s) + '">' + esc(s) + '</button>';
      }).join('') + '</div></div>';
  }

  function typingHtml() {
    return '<div class="g24-bubble bot typing"><span class="avatar">' + aiGpu('av') + '</span><span class="dots"><i></i><i></i><i></i></span></div>';
  }

  function chatText(t) {
    return esc(t).replace(/\*\*([^*\n]+)\*\*/g, '<b>$1</b>').replace(/`([^`\n]+)`/g, '<code>$1</code>').replace(/\n/g, '<br>');
  }

  function msgActions(m) {
    if (m.actions && m.actions.length) return m.actions;
    return m.action ? [Object.assign({ kind: 'deploy' }, m.action)] : [];
  }

  function bubbleHtml(m, i) {
    if (m.error) return '<div class="g24-bubble bot"><span class="avatar">' + aiGpu('av') + '</span><div class="g24-bubble-body">' + errorCard(m.error) + '</div></div>';
    if (m.launch) return '<div class="g24-bubble bot"><span class="avatar">' + aiGpu('av') + '</span><div class="g24-bubble-body">' + launchCard(m.launch) + '</div></div>';
    var who = m.role === 'user' ? 'me' : 'bot';
    var body = '<p>' + chatText(m.content) + '</p>';
    if (who === 'me') return '<div class="g24-bubble me"><div>' + body + '</div></div>';
    var cards = msgActions(m).map(function (a, j) { return actionCard(a, i, j); }).join('') +
      (m.opened ? '<a class="g24-ai-opened" href="#/' + esc(m.opened) + '" data-action="ai-close">' + ico('check') + 'Opened ' + esc(pageName(m.opened)) + '</a>' : '');
    return '<div class="g24-bubble bot"><span class="avatar">' + aiGpu('av') + '</span><div class="g24-bubble-body">' + body + cards + '</div></div>';
  }

  var SETTING_LABEL = {
    company: 'Company name', support_email: 'Support email', whatsapp: 'WhatsApp', telegram: 'Telegram', markup_percent: 'Markup (%)',
    usd_ngn_rate: 'Dollar to naira rate', deposit_min_naira: 'Minimum deposit (₦)', bank_accounts: 'Bank accounts',
    container_disk_max: 'Max container disk (GB)', volume_max: 'Max saved storage (GB)',
    volume_run_usd_gb_month: 'Storage price, running ($/GB/month)', volume_usd_gb_month: 'Storage price, paused ($/GB/month)',
  };

  function simpleCard(i, j, a, icon, title, sub, rows, btnLabel, hint, danger) {
    var foot = a.done
      ? '<div class="g24-action-done">' + ico('check') + '<span>' + esc(a.done) + '</span></div>'
      : '<div class="g24-action-foot"><button class="g24-btn g24-btn-xl' + (danger ? ' danger' : '') + '" type="button" data-action="assistant-do" data-index="' + i + '" data-j="' + j + '">' + btnLabel + '</button>' +
        '<span class="g24-hint">' + esc(hint || 'Nothing changes until you confirm.') + '</span></div>';
    return '<div class="g24-action-card" data-index="' + i + '" data-j="' + j + '">' +
      '<div class="g24-action-head">' + ico(icon) + '<div><b>' + esc(title) + '</b>' + (sub ? '<div class="g24-muted">' + esc(sub) + '</div>' : '') + '</div></div>' +
      (rows && rows.length ? '<div class="g24-charges compact">' + rows.map(function (r) { return '<div><span>' + esc(r[0]) + '</span><b>' + esc(r[1]) + '</b></div>'; }).join('') + '</div>' : '') +
      foot + '</div>';
  }

  function deployRate(g, a) { return ((a.cloud_type === 'COMMUNITY' ? g.community_kobo : g.secure_kobo) || g.secure_kobo || 0) * (a.gpu_count || 1); }

  function actionCard(a, i, j) {
    j = j || 0;
    if (a.kind === 'open_page') {
      return '<a class="g24-btn ghost g24-action-link" href="#/' + esc(a.route) + '">' + esc(a.label || 'Open') + ico('chevron') + '</a>';
    }
    if (a.kind === 'navigate' || a.kind === 'theme') return '';
    if (a.kind === 'api') {
      return simpleCard(i, j, a, a.danger ? 'trash' : 'check', a.title, a.method === 'DELETE' ? 'This removes it' : '',
        (a.details || []).map(function (d) { return [d, '']; }), ico(a.danger ? 'trash' : 'check') + 'Confirm', a.danger ? 'This cannot be undone.' : 'Nothing changes until you confirm.', a.danger);
    }
    if (a.kind === 'resume_pod') {
      return simpleCard(i, j, a, 'play', 'Resume ' + a.name, a.gpu_name, [['GPU rental', hourly(a.rate_kobo)]], ico('play') + 'Confirm &amp; resume', 'GPU billing starts again when you confirm.');
    }
    if (a.kind === 'delete_pod') {
      return simpleCard(i, j, a, 'trash', 'Delete ' + a.name, a.gpu_name, a.volume_gb ? [['Saved storage removed', a.volume_gb + ' GB']] : [], ico('trash') + 'Confirm &amp; delete', 'This cannot be undone.', true);
    }
    if (a.kind === 'deploy_blank') {
      return simpleCard(i, j, a, 'server', a.name || 'GPU server', a.gpu_name + ' × ' + a.gpu_count + ' · ' + (a.cloud_type === 'COMMUNITY' ? 'Community' : 'Secure') + ' cloud',
        [['Image', String(a.image).split('/').pop()], ['GPU rental', hourly(a.rate_kobo)]], ico('rocket') + 'Confirm &amp; launch', 'Nothing is launched until you confirm.');
    }
    if (a.kind === 'settings') {
      var rows = Object.keys(a.changes || {}).map(function (k) {
        var before = (a.before || {})[k];
        return [SETTING_LABEL[k] || k, (before !== undefined && before !== '' ? String(before).slice(0, 40) + ' → ' : '') + String(a.changes[k]).slice(0, 60)];
      });
      return simpleCard(i, j, a, 'gear', 'Change site settings', 'Applies to the whole site', rows, ico('check') + 'Confirm &amp; save');
    }
    if (a.kind === 'deposit') {
      return simpleCard(i, j, a, 'wallet', (a.decision === 'reject' ? 'Reject' : 'Approve') + ' deposit #' + a.id, a.user, [['Amount', naira(a.amount_kobo)]],
        ico('check') + (a.decision === 'reject' ? 'Confirm &amp; reject' : 'Confirm &amp; approve'), a.decision === 'reject' ? 'The customer is not credited.' : 'The customer\'s wallet is credited when you confirm.', a.decision === 'reject');
    }
    if (a.kind === 'credit') {
      return simpleCard(i, j, a, 'wallet', (a.amount_naira < 0 ? 'Take from' : 'Add to') + ' wallet', a.user, [['Amount', '₦' + Math.abs(a.amount_naira).toLocaleString()], ['Note', a.note || '—']], ico('check') + 'Confirm');
    }
    var m = modelById(a.model_id);
    if (!m) return '';
    var gpus = state.gpus || [];
    var gpu = gpus.find(function (g) { return g.id === a.gpu_id; }) || cheapestFit(gpus, m);
    if (!gpu) return '';
    var rate = deployRate(gpu, a);
    var fits = gpus.filter(function (g) { return gpuFits(g, m) && !g.unavailable && (a.cloud_type === 'COMMUNITY' ? g.community_kobo : g.secure_kobo); })
      .sort(function (x, y) { return deployRate(x, a) - deployRate(y, a); });
    if (!fits.some(function (g) { return g.id === gpu.id; })) fits.unshift(gpu);
    var bal = state.me ? state.me.balance_kobo : 0;
    var gpuPick = a.done ? '' : '<label class="g24-ac-gpu"><span>GPU</span><select class="g24-select" id="ac-gpu-' + i + '-' + j + '" data-action-change="ac-gpu" data-index="' + i + '" data-j="' + j + '">' +
      fits.slice(0, 12).map(function (g) { return '<option value="' + esc(g.id) + '"' + (g.id === gpu.id ? ' selected' : '') + '>' + esc(g.name.replace(/ \(no capacity now\)$/, '')) + ' · ' + g.memory_gb + ' GB · ' + hourly(deployRate(g, a)) + '</option>'; }).join('') +
      '</select></label>';
    var hours = rate ? bal / rate : 0;
    return '<div class="g24-action-card" data-index="' + i + '" data-j="' + j + '">' +
      '<div class="g24-action-head">' + ico(CAT_ICON[m.category] || 'code') + '<div><b>' + esc(m.name) + '</b><div class="g24-muted">' + esc(gpu.name) + ' × ' + a.gpu_count + ' · ' + esc(a.cloud_type === 'COMMUNITY' ? 'Community' : 'Secure') + ' cloud · needs ' + m.min_vram_gb + ' GB</div></div></div>' +
      gpuPick +
      '<div class="g24-charges compact"><div><span>Installation</span><b class="ok-text">Free</b></div><div><span>GPU rental</span><b>' + hourly(rate) + '</b></div>' +
        (state.me && !a.done ? '<div><span>Your wallet</span><b>' + naira(bal) + '</b></div><div><span>Covers about</span><b class="' + (hours < 1 ? 'bad-text' : '') + '">' + (hours >= 100 ? '100+ hours' : hours.toFixed(1) + ' hours') + '</b></div>' : '') + '</div>' +
      (state.me && !a.done && rate && bal < rate ? '<p class="g24-ac-low">Your wallet needs at least ' + naira(rate) + ' (one hour) to start. <a href="#/billing" data-action="ai-close">Add funds</a></p>' : '') +
      (m.consent_required ? '<label class="g24-consent"><input type="checkbox" id="ac-consent-' + i + '-' + j + '"> <span>I have consent from everyone involved and accept the acceptable-use policy.</span></label>' : '') +
      (a.done ? '<div class="g24-action-done">' + ico('check') + '<span>' + esc(a.done) + '</span></div></div>' :
      '<div class="g24-action-foot"><button class="g24-btn g24-btn-xl" type="button" data-action="assistant-do" data-index="' + i + '" data-j="' + j + '"' + (m.image ? '' : ' disabled') + '>' + ico('rocket') + (m.image ? 'Confirm &amp; start' : 'Setting up soon') + '</button>' +
      '<span class="g24-hint">Nothing is started or charged until you confirm. Then it is charged from your wallet every 5 minutes while it runs.</span></div></div>');
  }

  function paintChat(scrollToEnd) {
    var box = document.getElementById('g24-chat');
    if (!box) return;
    var host = document.getElementById('g24-ai-body');
    if (!host) return;
    var prevInput = document.getElementById('g24-chat-input');
    var draft = prevInput ? prevInput.value : '';
    var focused = document.activeElement === prevInput;
    host.innerHTML = assistantHtml();
    var input = document.getElementById('g24-chat-input');
    input.value = draft;
    fitInput(input);
    if (focused) input.focus({ preventScroll: true });
    var sc = document.getElementById('g24-chat-scroll');
    if (scrollToEnd && sc) sc.scrollTop = sc.scrollHeight;
    aiFab();
  }

  function fitInput(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 140) + 'px';
  }

  function sendChat(text) {
    text = (text || '').trim();
    if (!text || chat.busy) return;
    chat.msgs.push({ role: 'user', content: text });
    chat.busy = true;
    saveChat();
    paintChat(true);
    var nav = null, reply = '';
    var page = { route: currentRoute(), text: (view.innerText || '').replace(/\s+\n/g, '\n').slice(0, 4000) };
    api('assistant', { method: 'POST', body: { page: page, messages: chat.msgs.map(function (m) { return { role: m.role, content: m.content }; }) } })
      .then(function (res) {
        var acts = (res.actions || []).filter(function (a) {
          if (a.kind === 'theme') { setTheme(a.theme); return false; }
          if (a.kind === 'navigate') { nav = a.route; return false; }
          return true;
        });
        reply = res.reply || 'Done.';
        chat.msgs.push({ role: 'assistant', content: reply, action: res.action || null, actions: acts.length ? acts : null, opened: nav || undefined });
      })
      .catch(function (e) {
        chat.msgs.push({ role: 'assistant', content: 'The assistant could not answer. Error: ' + (e.message || 'Something went wrong.'), error: { title: 'The assistant could not answer', msg: e.message || 'Something went wrong.', hint: errHelp(e.message, e.status).hint.replace('Tap the button to try again.', 'Send your message again.'), t: Date.now() } });
      })
      .then(function () {
        chat.busy = false;
        saveChat();
        paintChat(true);
        aiFab();
        if (!aiIsOpen() && reply) aiPeek(reply);
        if (nav) {
          openRoute(nav);
          var last = chat.msgs[chat.msgs.length - 1];
          if (!(last.actions && last.actions.length)) setTimeout(function () { closeAI(); aiPeek(reply); }, 900);
        }
      });
  }

  /* Errors in the assistant: shown as a message in the chat (not only a passing toast), with the
     exact error, what it means in plain words and what to do next. The assistant sees it on the next turn. */
  function errHelp(msg, status) {
    var t = String(msg || '');
    if (/busy or unavailable|cuda error|cuda-capable|ecc error|gpu (?:is )?faulty|hardware fault/i.test(t)) return { hint: 'The GPU machine itself is faulty, not your settings. Open the pod and tap Move to move your model to a healthy GPU, or ask me to do it.' };
    if (/no longer any instances|not available|no capacity|sold out|out of stock|no gpu that fits/i.test(t)) return { hint: 'That GPU was just taken by someone else. Pick another GPU in the list on the card and tap the button again, or ask me to choose one that is in stock now.' };
    if (/wallet|balance|insufficient|add funds|not enough/i.test(t)) return { hint: 'Your wallet does not have enough for one hour on this GPU. Add funds, then tap the button again, or ask me for a cheaper GPU.', fund: true };
    if (/consent|acceptable-use/i.test(t)) return { hint: 'Tick the consent box on the card to confirm you have permission from the people in the photos, voices or videos, then tap the button again.' };
    if (status === 401 || status === 403 || /cookie|nonce|log in|sign in/i.test(t)) return { hint: 'Your sign-in has expired. Refresh the page, sign in again and try once more.' };
    if (status === 429 || /limit/i.test(t)) return { hint: 'Too many requests in a short time. Wait a minute and try again.' };
    if (/failed to fetch|network|load failed|timeout/i.test(t)) return { hint: 'The connection dropped. Check your internet and tap the button again.' };
    return { hint: 'Tap the button to try again. If it keeps failing, ask me "why did it fail?" or contact support with this message.' };
  }
  function chatError(title, e, extra) {
    var msg = (e && e.message) || String(e || 'Something went wrong.');
    var h = errHelp(msg, e && e.status);
    var E = { title: title, msg: msg, hint: (extra && extra.hint) || h.hint, fund: (extra && extra.fund) || h.fund, t: Date.now() };
    chat.msgs.push({ role: 'assistant', content: title + '. Error: ' + msg + ' What to do: ' + E.hint, error: E });
    saveChat();
    paintChat(true);
    if (!aiIsOpen()) aiPeek(title + '. Tap to see the error.');
  }
  function errorCard(E) {
    return '<div class="g24-chat-err" role="alert"><div class="g24-chat-err-head">' + ico('alert') + '<b>' + esc(E.title) + '</b></div>' +
      '<div class="g24-chat-err-msg"><span>Error</span>' + esc(E.msg) + '</div>' +
      '<p class="g24-chat-err-hint"><b>What to do:</b> ' + esc(E.hint) + '</p>' +
      '<div class="g24-chat-err-btns">' + (E.fund ? '<a class="g24-btn sm" href="#/billing" data-action="ai-close">' + ico('wallet') + 'Add funds</a>' : '') +
      '<button class="g24-btn ghost sm" type="button" data-action="suggest" data-text="' + esc('Why did this fail and what should I do? ' + E.title + ': ' + E.msg) + '">' + ico('spark') + 'Ask why it failed</button>' +
      copyBtn(E.title + ': ' + E.msg, 'Error copied') + '</div></div>';
  }

  function confirmAssistantAction(i, j) {
    var msg = chat.msgs[i];
    var a = msg && msgActions(msg)[j || 0];
    if (!a || a.done) return;
    var box = document.querySelector('.g24-action-card[data-index="' + i + '"][data-j="' + (j || 0) + '"]');
    var btn = box && box.querySelector('button');
    var label = btn ? btn.innerHTML : '';
    function busy(t) { if (btn) { btn.disabled = true; btn.innerHTML = t; } }
    var what = { api: a.title || 'The action', resume_pod: 'Resuming ' + (a.name || 'the server'), delete_pod: 'Deleting ' + (a.name || 'the server'), settings: 'Saving settings',
      deposit: 'Updating the deposit', credit: 'Updating the wallet', deploy_blank: 'Starting the GPU server' }[a.kind] || 'Starting the model';
    function fail(e) {
      toast(e.message, 'err');
      if (btn) { btn.disabled = false; btn.innerHTML = label; }
      chatError(what + ' failed', e);
    }
    function done(text) {
      a.done = text;
      if (!msg.actions) msg.actions = [a];
      state.me = null;
      saveChat();
      paintChat(false);
    }

    if (a.kind === 'api') {
      busy('Working…');
      return api(a.path, { method: a.method, body: a.method === 'DELETE' ? undefined : a.body }).then(function (res) {
        if (res && typeof res.link === 'string' && /^https:\/\//.test(res.link)) { done('Opening checkout…'); window.location.href = res.link; return; }
        done(res && res.key ? 'Done. Copy your new key now, it is shown only once: ' + res.key : 'Done.');
        toast('Done');
        state.gpus = null; dropCache();
        if (a.after_route) openRoute(a.after_route); else render();
      }).catch(fail);
    }
    // Ask for device notifications as part of this tap, so the customer hears when it is live.
    function askNotify() { if (notifState() === 'default') enableNotifications().then(refreshNotifUi); }
    if (a.kind === 'resume_pod') {
      askNotify();
      busy('Resuming…');
      return api('pods/' + a.pod_id + '/resume', { method: 'POST' }).then(function () {
        done('Resumed.'); toast(a.name + ' is resuming');
        startLaunch(a.pod_id, a.name, 'Resuming ' + a.name);
      }).catch(fail);
    }
    if (a.kind === 'delete_pod') {
      busy('Deleting…');
      return api('pods/' + a.pod_id, { method: 'DELETE' }).then(function () { done('Deleted. All charges for it have stopped.'); toast(a.name + ' deleted'); }).catch(fail);
    }
    if (a.kind === 'settings') {
      busy('Saving…');
      return api('admin/settings', { method: 'POST', body: a.changes }).then(function () { state.gpus = null; dropCache(); done('Saved.'); toast('Settings saved'); }).catch(fail);
    }
    if (a.kind === 'deposit') {
      busy('Working…');
      return api('admin/deposits/' + a.id + '/' + a.decision, { method: 'POST' }).then(function () { done(a.decision === 'reject' ? 'Deposit rejected.' : 'Deposit approved and wallet credited.'); }).catch(fail);
    }
    if (a.kind === 'credit') {
      busy('Working…');
      return api('admin/users/' + a.user_id + '/credit', { method: 'POST', body: { amount_naira: a.amount_naira, note: a.note } }).then(function () { done('Wallet updated.'); }).catch(fail);
    }
    if (a.kind === 'deploy_blank') {
      askNotify();
      busy('Launching…');
      return api('pods', { method: 'POST', body: { gpu_id: a.gpu_id, gpu_count: a.gpu_count, cloud_type: a.cloud_type, image: a.image, name: a.name } }).then(function (pod) {
        a.done = 'Launched.'; if (!msg.actions) msg.actions = [a];
        state.me = null;
        startLaunch(pod.id, a.name || 'Your GPU server', 'Starting ' + (a.name || 'your GPU server') + ' on ' + a.gpu_name);
      }).catch(fail);
    }

    var m = modelById(a.model_id);
    if (!m) return;
    var consent = document.getElementById('ac-consent-' + i + '-' + (j || 0));
    if (m.consent_required && !(consent && consent.checked)) {
      return chatError('The model was not started', new Error('Please confirm the consent and acceptable-use terms first.'));
    }
    var gpus = state.gpus || [];
    var picked = document.getElementById('ac-gpu-' + i + '-' + (j || 0));
    if (picked && picked.value) a.gpu_id = picked.value;
    var gpu = gpus.find(function (g) { return g.id === a.gpu_id; }) || cheapestFit(gpus, m);
    if (!gpu) return chatError('The model was not started', new Error('No GPU that fits this model is available right now.'));
    var bal = state.me ? state.me.balance_kobo : 0, rate = deployRate(gpu, a);
    if (state.me && rate && bal < rate) return chatError('The model was not started', new Error('Your wallet needs at least ' + naira(rate) + ' (one hour of ' + gpu.name + ') to start, and it has ' + naira(bal) + '.'), { fund: true });
    askNotify();
    busy('Starting…');
    api('pods', { method: 'POST', body: {
      gpu_id: gpu.id, gpu_count: a.gpu_count, cloud_type: a.cloud_type,
      model_id: m.id, image: m.image, name: m.id, ports: m.ports, consent: !!(consent && consent.checked),
    } }).then(function (pod) {
      refreshMe();
      a.done = 'Confirmed. ' + gpu.name + ' at ' + hourly(rate) + ', charged from your wallet while it runs.';
      if (!msg.actions) msg.actions = [a];
      startLaunch(pod.id, m.name, 'Starting ' + m.name + ' on ' + gpu.name);
    }).catch(fail);
  }

  /* Start-up tracker: after a confirm, the chat follows the server until the model answers, then posts its link. */
  var LAUNCH_STEPS = ['Reserving the GPU', 'Installing the model', 'Starting the app', 'Ready'];
  function launchText(L) {
    if (L.state === 'ready') return L.name + ' is ready. Open it here: ' + L.url + ' (GPU24 link). It is charged from the wallet while it runs; pause or delete it when done.';
    if (L.state === 'failed') return L.name + ' stopped before it was ready (' + (L.note || 'the server is no longer running') + ').';
    return L.title + '. Started at ' + new Date(L.t0).toLocaleTimeString() + '; the chat posts the link when it is ready.';
  }
  function launchCard(L) {
    var mins = Math.max(0, Math.floor(((L.state === 'ready' ? L.t1 : Date.now()) - L.t0) / 1000));
    var clock = Math.floor(mins / 60) + ':' + ('0' + (mins % 60)).slice(-2);
    var head = L.state === 'ready'
      ? '<div class="g24-launch-head ok">' + ico('check') + '<div><b>' + esc(L.name) + ' is ready</b><span>Started in ' + clock + '. Open it and start creating.</span></div></div>'
      : L.state === 'failed'
        ? '<div class="g24-launch-head bad">' + ico('stop') + '<div><b>' + esc(L.name) + ' did not start</b><span>' + esc(L.note || 'The server is no longer running.') + '</span></div></div>'
        : '<div class="g24-launch-head"><span class="g24-launch-spin">' + aiGpu() + '</span><div><b>' + esc(L.title) + '</b><span>' + esc(LAUNCH_STEPS[L.step || 0]) + ' · ' + clock + ' · big models take 10 to 30 minutes the first time</span></div></div>';
    var steps = '<ol class="g24-launch-steps">' + LAUNCH_STEPS.map(function (s, k) {
      var st = L.state === 'ready' || k < (L.step || 0) ? 'done' : (k === (L.step || 0) && L.state !== 'failed' ? 'on' : '');
      return '<li class="' + st + '"><i>' + (st === 'done' ? ico('check') : '') + '</i>' + esc(s) + '</li>';
    }).join('') + '</ol>';
    var foot = L.state === 'ready'
      ? '<div class="g24-launch-btns"><a class="g24-btn g24-btn-xl" href="' + esc(L.url) + '" target="_blank" rel="noopener">' + ico('external') + 'Open ' + esc(L.name) + '</a>' +
        '<div class="g24-launch-link"><code>' + esc(L.url) + '</code>' + copyBtn(L.url, 'Link copied') + '</div>' +
        '<a class="g24-btn ghost sm" href="#/pods/' + esc(L.pod) + '" data-action="ai-close">' + ico('server') + 'Manage server, pause or delete</a></div>'
      : (L.state === 'failed' ? '' : notifLine()) + '<div class="g24-launch-btns">' + (L.state === 'failed' ? '' : '<button class="g24-btn sm" type="button" data-action="ai-min">' + ico('minimize') + 'Minimize and keep working</button>') +
        '<a class="g24-btn ghost sm" href="#/pods/' + esc(L.pod) + '" data-action="ai-close">' + ico('server') + 'View the server page</a></div>';
    return '<div class="g24-launch' + (L.state ? ' ' + L.state : '') + '" data-pod="' + esc(L.pod) + '">' + head + (L.state === 'failed' ? '' : steps) + foot + '</div>';
  }
  function startLaunch(podId, name, title) {
    var L = { pod: podId, name: name, title: title, t0: Date.now(), step: 0, state: '' };
    chat.msgs.push({ role: 'assistant', content: launchText(L), launch: L });
    api('push/watch', { method: 'POST', body: { pod_id: podId, name: name } }).catch(function () {});
    saveChat();
    paintChat(true);
    watchLaunches(true);
  }
  function refreshMe() { api('me').then(function (me) { state.me = me; }).catch(function () {}); }
  var launchTimer = null;
  function watchLaunches(now) {
    if (launchTimer) { clearTimeout(launchTimer); launchTimer = null; }
    var open = chat.msgs.filter(function (m) { return m.launch && !m.launch.state; });
    if (!open.length) return;
    launchTimer = setTimeout(function () {
      Promise.all(open.map(function (m) { return checkLaunch(m); })).then(function () { saveChat(); watchLaunches(); });
    }, now ? 2500 : 8000);
  }
  function checkLaunch(m) {
    var L = m.launch;
    if (Date.now() - L.t0 > 90 * 60 * 1000) { L.state = 'failed'; L.note = 'It took longer than 90 minutes. Check the server page or ask me to test it.'; return Promise.resolve(updateLaunch(m)); }
    return api('pods/' + encodeURIComponent(L.pod)).then(function (p) {
      var st = String(p.status).toUpperCase();
      if (st === 'TERMINATED' || st === 'EXITED') { L.state = 'failed'; L.note = st === 'EXITED' ? 'The server stopped by itself before the model was ready (status: exited). The app inside it may have crashed or run out of memory.' : 'The server was shut down before the model was ready (status: terminated).'; return updateLaunch(m); }
      if (st !== 'RUNNING') { L.step = 0; return updateLaunch(m); }
      var web = (p.connect || []).filter(function (c) { return c.url; });
      var main = web.find(function (c) { return c.port !== 8888; }) || web[0];
      if (!main) { L.state = 'ready'; L.t1 = Date.now(); L.url = C.userUrl || location.href.split('#')[0] + '#/pods/' + L.pod; return updateLaunch(m, true); }
      L.step = Math.max(L.step, 1);
      return api('open/' + encodeURIComponent(L.pod) + '/' + main.port).then(function (r) {
        if (r && r.ready) { L.state = 'ready'; L.t1 = Date.now(); L.url = main.url; updateLaunch(m, true); }
        else { if (Date.now() - L.t0 > 4 * 60 * 1000) L.step = 2; updateLaunch(m); }
      });
    }).catch(function (e) {
      if (e && e.status === 404) { L.state = 'failed'; L.note = 'The server no longer exists. It may have been deleted.'; }
      updateLaunch(m);
    });
  }
  function updateLaunch(m, justReady) {
    var wasFailed = m.launch.reported;
    m.content = launchText(m.launch);
    if (m.launch.state === 'failed' && !wasFailed) {
      m.launch.reported = true;
      var L = m.launch;
      setTimeout(function () {
        chatError(L.name + ' did not start', new Error(L.note || 'The server stopped before the model was ready.'), {
          hint: 'Open the server page to see what happened, and delete the server there so it stops charging. Then try again on a different GPU, or ask me to test it and suggest a fix.' });
      }, 0);
    }
    var el = document.querySelector('.g24-launch[data-pod="' + m.launch.pod + '"]');
    if (el) el.outerHTML = launchCard(m.launch);
    if (m.launch.state && !m.launch.notified) {
      m.launch.notified = true;
      var LL = m.launch, ok = LL.state === 'ready';
      if (document.visibilityState === 'visible' && aiIsOpen()) { LL.seen = true; api('push/unwatch', { method: 'POST', body: { pod_id: LL.pod } }).catch(function () {}); }
      else localNotify(ok ? LL.name + ' is live' : LL.name + ' did not start', ok ? 'Your model is ready. Tap to open the chat and get the link.' : 'The server stopped before the model was ready. Open the chat to see what to do.', 'g24-launch-' + LL.pod);
      saveChat();
    }
    launchPill();
    if (justReady) {
      refreshMe();
      toast(m.launch.name + ' is ready');
      if (!aiIsOpen()) aiPeek(m.launch.name + ' is ready. Tap to get the link.');
      var sc = document.getElementById('g24-chat-scroll'); if (sc) sc.scrollTop = sc.scrollHeight;
    }
  }
  setInterval(function () {
    // keep the elapsed time on open trackers moving
    chat.msgs.forEach(function (m) { if (m.launch && !m.launch.state) { var el = document.querySelector('.g24-launch[data-pod="' + m.launch.pod + '"]'); if (el) el.outerHTML = launchCard(m.launch); } });
    launchPill();
  }, 1000);
  if (C.loggedIn) setTimeout(function () { watchLaunches(true); }, 1500);

  /* Voice input (Web Speech API where the browser supports it) */
  var recognizer = null;
  function toggleMic() {
    var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) return toast('Voice input is not supported in this browser. Please type your request.', 'err');
    if (chat.listening && recognizer) { recognizer.stop(); return; }
    recognizer = new SR();
    recognizer.lang = 'en-US';
    recognizer.interimResults = true;
    recognizer.continuous = false;
    var base = (document.getElementById('g24-chat-input') || {}).value || '';
    recognizer.onresult = function (ev) {
      var text = '';
      for (var i = 0; i < ev.results.length; i++) text += ev.results[i][0].transcript;
      var input = document.getElementById('g24-chat-input');
      if (input) { input.value = (base ? base + ' ' : '') + text; fitInput(input); }
    };
    recognizer.onend = function () { chat.listening = false; var b = document.getElementById('g24-mic'); if (b) b.classList.remove('on'); toggleLabel(); };
    recognizer.onerror = function () { chat.listening = false; toast('Could not hear you. Check microphone permission and try again.', 'err'); toggleLabel(); };
    chat.listening = true;
    recognizer.start();
    toggleLabel();
  }
  function toggleLabel() {
    var b = document.getElementById('g24-mic');
    if (!b) return;
    b.classList.toggle('on', chat.listening);
    b.setAttribute('aria-pressed', String(chat.listening));
    var input = document.getElementById('g24-chat-input');
    if (input) input.placeholder = chat.listening ? 'Listening… tap the mic to stop' : 'Tell me what you need…';
  }

  /* ---------- Assistant widget: animated GPU button, full-screen panel ---------- */

  var aiGpuSeq = 0;
  function aiGpu(cls) {
    var fan = function (cx, b) {
      var bl = '';
      for (var r = 0; r < 360; r += 45) bl += '<path transform="rotate(' + r + ' ' + cx + ' 31)" d="M' + cx + ' 31c-1-3.6.4-6.9 3.9-8.3-.4 3.3-1.6 6-3.9 8.3z"/>';
      return '<g class="g24-gpu-fan' + (b ? ' b' : '') + '"><circle class="rim" cx="' + cx + '" cy="31" r="9.2"/>' + bl + '<circle class="hub" cx="' + cx + '" cy="31" r="2.1"/></g>';
    };
    var pins = '';
    for (var x = 17; x < 41; x += 3) pins += '<rect x="' + x + '" y="45" width="2" height="4.5" rx=".5"/>';
    var u = 'g24g' + (++aiGpuSeq);
    return '<svg class="g24-gpu' + (cls ? ' ' + cls : '') + '" viewBox="0 0 64 64" aria-hidden="true">' +
      '<defs><linearGradient id="' + u + 'e" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#22d3ee"/><stop offset=".5" stop-color="#8b5cf6"/><stop offset="1" stop-color="#ec4899"/></linearGradient>' +
      '<linearGradient id="' + u + 'b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#312e81" stop-opacity=".55"/><stop offset="1" stop-color="#0f172a" stop-opacity=".7"/></linearGradient></defs>' +
      '<g class="g24-gpu-heat"><path d="M22 14c-1.5-2 1.5-3 0-5"/><path d="M32 13c-1.5-2 1.5-3 0-5"/><path d="M42 14c-1.5-2 1.5-3 0-5"/></g>' +
      '<rect class="g24-gpu-bracket" x="3" y="17" width="3.5" height="31" rx="1.3"/>' +
      '<rect class="g24-gpu-body" x="6.5" y="18" width="52" height="27" rx="6" fill="url(#' + u + 'b)" stroke="url(#' + u + 'e)"/>' +
      '<line class="g24-gpu-led" x1="12" y1="21.6" x2="53" y2="21.6" stroke="url(#' + u + 'e)"/>' +
      fan(22, false) + fan(42.5, true) +
      '<g class="g24-gpu-pins">' + pins + '</g>' +
      '</svg>';
  }

  var PAGE_NAMES = { dashboard: 'Dashboard', market: 'Models Lab', catalog: 'Rent GPU', deploy: 'Deploy GPU', pods: 'My Pods', endpoints: 'Serverless',
    history: 'History', transactions: 'Transactions', analytics: 'Analytics', billing: 'Wallet', 'api-keys': 'API Keys', docs: 'API Docs',
    support: 'Support', settings: 'Settings', more: 'More', admin: 'Admin overview' };
  function pageName(r) {
    r = String(r || '');
    if (PAGE_NAMES[r]) return PAGE_NAMES[r];
    if (TITLES[r]) return TITLES[r][0];
    if (r.indexOf('pods/') === 0) return 'pod ' + r.slice(5);
    if (r.indexOf('market/') === 0) { var m = modelById(r.slice(7)); return m ? m.name : 'model'; }
    return r.replace(/[-/]/g, ' ');
  }
  function openRoute(r) { if (currentRoute() === r) render(); else go(r); }
  function aiIsOpen() { return !!document.getElementById('g24-ai'); }

  /* ---------- Device notifications (Android, Windows, Mac, and iPhone once GPU24 is on the Home Screen) ---------- */
  function pushSupported() { return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window; }
  // granted | denied | default | ios-install (iPhone/iPad: only from the Home Screen app) | unsupported
  function notifState() {
    if (!pushSupported()) return isIos() && !isStandalone() ? 'ios-install' : 'unsupported';
    return Notification.permission;
  }
  function b64uBytes(b) {
    var s = (b + '===='.slice((b.length % 4) || 4)).replace(/-/g, '+').replace(/_/g, '/');
    var raw = atob(s), out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }
  function swReady() {
    return navigator.serviceWorker.getRegistration(new URL(C.userUrl).pathname).then(function (reg) {
      if (reg) return reg;
      return navigator.serviceWorker.register(C.userUrl + '?g24_pwa=sw', { scope: new URL(C.userUrl).pathname }).then(function () { return navigator.serviceWorker.ready; });
    });
  }
  // Must be called straight from a tap: the permission prompt is asked first, before anything waits.
  function enableNotifications() {
    if (!pushSupported()) return Promise.resolve(notifState());
    var ask = Notification.permission === 'default' ? Notification.requestPermission() : Promise.resolve(Notification.permission);
    return Promise.resolve(ask).then(function (perm) {
      if (perm !== 'granted') return perm;
      return swReady().then(function (reg) {
        return reg.pushManager.getSubscription().then(function (sub) {
          if (sub) return sub;
          return api('push/key').then(function (k) { return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64uBytes(k.key) }); });
        });
      }).then(function (sub) {
        return api('push/subscribe', { method: 'POST', body: { subscription: sub.toJSON() } });
      }).then(function () { return 'granted'; });
    }).catch(function () { return Notification.permission === 'granted' ? 'error' : Notification.permission; });
  }
  function disableNotifications() {
    if (!pushSupported()) return Promise.resolve();
    return swReady().then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
      if (!sub) return;
      return api('push/unsubscribe', { method: 'POST', body: { endpoint: sub.endpoint } }).catch(function () {}).then(function () { return sub.unsubscribe(); });
    }).catch(function () {});
  }
  // A notification shown by this page itself (when it is open in the background); the server's push uses the same tag, so only one shows.
  function localNotify(title, body, tag) {
    if (!pushSupported() || Notification.permission !== 'granted' || document.visibilityState === 'visible') return;
    swReady().then(function (reg) {
      var icon = C.assetsUrl + 'img/icon-192.png';
      reg.showNotification(title, { body: body, icon: icon, badge: icon, tag: tag, renotify: true, requireInteraction: true, data: { url: C.userUrl + '#/assistant' } });
    }).catch(function () {});
  }
  function notifLine() {
    var st = notifState();
    if (st === 'granted') return '<div class="g24-notif on">' + ico('bell') + '<span>This device gets a notification when it is live, even if you close GPU24. Minimize and keep working.</span></div>';
    if (st === 'default' || st === 'error') return '<div class="g24-notif">' + ico('bell') + '<span>Get a device notification when it is live.</span><button class="g24-btn sm" type="button" data-action="notif-on">Turn on</button></div>';
    if (st === 'denied') return '<div class="g24-notif off">' + ico('bell') + '<span>Notifications are blocked for GPU24 in this browser. Allow them in the site settings to get an alert when it is live.</span></div>';
    if (st === 'ios-install') return '<div class="g24-notif">' + ico('bell') + '<span>On iPhone, add GPU24 to your Home Screen to get notifications.</span><button class="g24-btn sm ghost" type="button" data-action="install-app">How</button></div>';
    return '<div class="g24-notif">' + ico('bell') + '<span>Minimize and keep working: the chat shows the link when it is live.</span></div>';
  }
  function notifSettingsCard() {
    var st = notifState();
    var label = { granted: '<span class="g24-pill ok">On</span>', denied: '<span class="g24-pill danger">Blocked</span>', 'default': '<span class="g24-pill">Off</span>', error: '<span class="g24-pill warn">Error</span>', 'ios-install': '<span class="g24-pill">Needs Home Screen app</span>', unsupported: '<span class="g24-pill">Not supported</span>' }[st] || '';
    var btns = st === 'granted'
      ? '<button class="g24-btn ghost" type="button" data-action="notif-test">' + ico('bell') + 'Send a test notification</button><button class="g24-btn ghost" type="button" data-action="notif-off">Turn off on this device</button>'
      : st === 'ios-install' ? '<button class="g24-btn" type="button" data-action="install-app">Add to Home Screen</button>'
      : st === 'denied' ? '<p class="g24-muted">Allow notifications for this site in your browser settings, then come back here.</p>'
      : st === 'unsupported' ? '<p class="g24-muted">This browser cannot show notifications. Try Chrome, Edge, Firefox or Safari.</p>'
      : '<button class="g24-btn" type="button" data-action="notif-on">' + ico('bell') + 'Turn on notifications</button>';
    return '<div class="g24-card" id="g24-notif-card"><h3>Device notifications ' + label + '</h3>' +
      '<p class="g24-muted" style="margin-bottom:14px">Get an alert on this phone or computer when a model you started is live, even when GPU24 is closed. Works on Android, Windows, Mac and iPhone (after adding GPU24 to the Home Screen).</p>' +
      '<div class="g24-row" style="gap:10px;flex-wrap:wrap">' + btns + '</div></div>';
  }
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && e.data.g24 === 'open-chat') openAI(); });
  }

  /* While a model starts, a small pill above the assistant button shows its progress; tap it to open the chat. */
  function refreshNotifUi() {
    var card = document.getElementById('g24-notif-card'); if (card) card.outerHTML = notifSettingsCard();
    document.querySelectorAll('.g24-launch .g24-notif').forEach(function (el) { el.outerHTML = notifLine(); });
  }
  function launchPill() {
    var pill = document.getElementById('g24-ai-run');
    var running = chat.msgs.filter(function (m) { return m.launch && !m.launch.state; });
    var fresh = chat.msgs.filter(function (m) { return m.launch && m.launch.state && !m.launch.seen; });
    var show = C.loggedIn && !aiIsOpen() && (running.length || fresh.length);
    if (!show) { if (pill) pill.remove(); return; }
    if (!pill) {
      pill = document.createElement('button');
      pill.id = 'g24-ai-run'; pill.type = 'button'; pill.className = 'g24-ai-run';
      pill.setAttribute('data-action', 'ai-open');
      document.body.appendChild(pill);
    }
    var L = (fresh[fresh.length - 1] || running[running.length - 1]).launch;
    var secs = Math.max(0, Math.floor((Date.now() - L.t0) / 1000));
    var clock = Math.floor(secs / 60) + ':' + ('0' + (secs % 60)).slice(-2);
    pill.className = 'g24-ai-run' + (L.state === 'ready' ? ' ok' : L.state === 'failed' ? ' bad' : '');
    pill.innerHTML = L.state === 'ready' ? ico('check') + '<span><b>' + esc(L.name) + ' is live</b><small>Tap to get the link</small></span>'
      : L.state === 'failed' ? ico('alert') + '<span><b>' + esc(L.name) + ' did not start</b><small>Tap to see why</small></span>'
      : '<i class="g24-ai-run-spin"></i><span><b>Starting ' + esc(L.name) + '</b><small>' + esc(LAUNCH_STEPS[L.step || 0]) + ' · ' + clock + (running.length > 1 ? ' · ' + running.length + ' starting' : '') + '</small></span>';
  }

  function aiFab() {
    var fab = document.getElementById('g24-ai-fab');
    if (!C.loggedIn) { if (fab) fab.remove(); return; }
    if (!fab) {
      fab = document.createElement('button');
      fab.id = 'g24-ai-fab'; fab.type = 'button'; fab.className = 'g24-ai-fab';
      fab.setAttribute('data-action', 'ai-open');
      fab.setAttribute('aria-label', 'Open the GPU24 AI assistant');
      fab.innerHTML = aiGpu();
      document.body.appendChild(fab);
    }
    fab.classList.toggle('busy', chat.busy);
    fab.hidden = aiIsOpen();
  }

  function aiPeek(text) {
    var old = document.getElementById('g24-ai-peek');
    if (old) old.remove();
    if (!text) return;
    var p = document.createElement('button');
    p.id = 'g24-ai-peek'; p.type = 'button'; p.className = 'g24-ai-peek';
    p.setAttribute('data-action', 'ai-open');
    p.innerHTML = '<span>' + esc(text.length > 160 ? text.slice(0, 157) + '…' : text) + '</span><b>Tap to reply</b>';
    document.body.appendChild(p);
    setTimeout(function () { if (p.parentNode) { p.classList.add('out'); setTimeout(function () { p.remove(); }, 300); } }, 9000);
  }

  async function openAI() {
    if (!C.loggedIn) return;
    var peek = document.getElementById('g24-ai-peek'); if (peek) peek.remove();
    closeSheet(true);
    var box = document.getElementById('g24-ai');
    if (!box) {
      box = document.createElement('div');
      box.id = 'g24-ai'; box.className = 'g24-ai';
      box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true'); box.setAttribute('aria-label', 'GPU24 AI assistant');
      box.innerHTML = '<header class="g24-ai-head">' +
          '<span class="g24-ai-logo">' + aiGpu('sm') + '</span>' +
          '<div class="g24-ai-title"><b>GPU24 Assistant</b><span id="g24-ai-where">' + esc('On ' + pageName(currentRoute() || defaultRoute(state.mode))) + '</span></div>' +
          '<button class="g24-ai-btn" type="button" data-action="ai-min" aria-label="Minimize assistant" title="Minimize">' + ico('minimize') + '</button>' +
          '<button class="g24-ai-btn" type="button" data-action="ai-new" aria-label="Clear chat" title="Clear chat">' + ico('bin') + '</button>' +
          '<button class="g24-ai-btn" type="button" data-action="ai-close" aria-label="Close assistant" title="Close">✕</button>' +
        '</header><div class="g24-ai-body" id="g24-ai-body"><div class="g24-chat" id="g24-chat"><div class="g24-chat-scroll">' + typingHtml() + '</div></div></div>';
      document.body.appendChild(box);
      requestAnimationFrame(function () { box.classList.add('open'); });
    }
    document.documentElement.classList.add('g24-lock', 'g24-ai-on');
    aiFab();
    launchPill();
    try { await loadMe(); await ensureModels(); await ensureGpus(); } catch (e) {}
    if (!document.getElementById('g24-ai')) return;
    if (state.me && !state.me.assistant) {
      document.getElementById('g24-ai-body').innerHTML = '<div class="g24-ai-off">' + aiGpu() + '<h3>Assistant not connected yet</h3><p class="g24-muted">An administrator needs to add the AI key in Settings. You can still browse and launch models from the Models Lab.</p><a class="g24-btn" href="#/market" data-action="ai-close">Open Models Lab</a></div>';
      return;
    }
    chat.msgs.forEach(function (m) { if (m.launch && m.launch.state) m.launch.seen = true; });
    saveChat();
    launchPill();
    paintChat(true);
    syncViewport();
    var ta = document.getElementById('g24-chat-input');
    if (ta && window.matchMedia('(min-width: 961px)').matches) ta.focus({ preventScroll: true });
  }

  function closeAI() {
    var box = document.getElementById('g24-ai');
    if (!box) return;
    if (recognizer && chat.listening) recognizer.stop();
    box.classList.remove('open');
    document.documentElement.classList.remove('g24-lock', 'g24-ai-on', 'g24-kb');
    setTimeout(function () { if (box.parentNode) box.remove(); aiFab(); launchPill(); }, 220);
    aiFab();
    var fab = document.getElementById('g24-ai-fab'); if (fab) fab.hidden = false;
  }

  document.addEventListener('submit', function (e) {
    if (e.target.id !== 'g24-chat-form') return;
    e.preventDefault();
    var ta = document.getElementById('g24-chat-input');
    var v = ta ? ta.value : '';
    if (ta) ta.value = '';
    sendChat(v);
  });
  document.addEventListener('keydown', function (e) {
    if (e.target.id === 'g24-chat-input' && e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
      e.preventDefault();
      var f = document.getElementById('g24-chat-form');
      if (f) { f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit', { cancelable: true })); }
    }
    if (e.key === 'Escape' && aiIsOpen() && document.getElementById('g24-modal').hidden) closeAI();
  });
  document.addEventListener('input', function (e) { if (e.target.id === 'g24-chat-input') fitInput(e.target); });
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (!el.matches || !el.matches('select[data-action-change="ac-gpu"]')) return;
    var i = Number(el.dataset.index), j = Number(el.dataset.j || 0), msg = chat.msgs[i];
    var a = msg && msgActions(msg)[j];
    if (!a) return;
    a.gpu_id = el.value;
    if (!msg.actions) msg.actions = [a];
    saveChat();
    var card = el.closest('.g24-action-card');
    if (card) card.outerHTML = actionCard(a, i, j);
  });
  window.addEventListener('hashchange', function () {
    var w = document.getElementById('g24-ai-where');
    if (w) w.textContent = 'On ' + pageName(currentRoute());
  });

  /* ---------- Router ---------- */

  var ROUTES = {
    dashboard: viewDashboard, market: viewMarket, assistant: viewAssistant, catalog: viewCatalog, deploy: viewDeploy, pods: viewPods,
    endpoints: viewEndpoints, analytics: viewAnalytics, billing: viewBilling, 'api-keys': viewKeys, docs: viewDocs, support: viewSupport,
    settings: viewSettings, more: viewMore, history: viewHistory, transactions: viewTransactions,
    admin: viewAdminOverview, 'admin/analytics': viewAdminAnalytics, 'admin/deposits': viewAdminDeposits,
    'admin/users': viewAdminUsers, 'admin/pods': viewAdminPods, 'admin/transactions': viewAdminTransactions, 'admin/provider': viewAdminProvider,
    'admin/models': viewAdminModels, 'admin/pricing': viewAdminPricing, 'admin/settings': viewAdminSettings,
  };

  function resolve(route) {
    if (route.indexOf('pods/') === 0) return function () { return viewPodV2(route.slice(5)); };
    if (route.indexOf('market/') === 0) return function () { return viewModel(route.slice(7)); };
    if (route === 'endpoints/new') return viewEndpointNew;
    if (route === 'endpoints/new/hf') return viewEndpointHf;
    if (route.indexOf('endpoints/new/hf/') === 0) {
      return function () {
        var rest = route.slice(17).split('/');
        var task = rest.shift() === 'embed' ? 'embed' : 'text';
        return viewEndpointConfig('', { task: task, model: rest.map(decodeURIComponent).join('/') });
      };
    }
    if (route.indexOf('endpoints/new/') === 0) return function () { return viewEndpointConfig(decodeURIComponent(route.slice(14))); };
    if (route.indexOf('endpoints/') === 0) return function () { return viewEndpoint(decodeURIComponent(route.slice(10))); };
    return ROUTES[route] || null;
  }

  async function loadMe() {
    if (C.loggedIn && !state.me) {
      state.me = await api('me');
    }
    // If a newer version of the console was published, load it straight away.
    if (state.me && state.me.app_version && C.version && state.me.app_version !== C.version && !sessionStorage.getItem('g24_upd_' + state.me.app_version)) {
      try { sessionStorage.setItem('g24_upd_' + state.me.app_version, '1'); } catch (e) {}
      window.location.reload();
    }
    if (C.isAdmin) {
      try {
        var d = await api('admin/deposits?status=pending');
        state.pending = (d.deposits || []).length;
      } catch (e) { state.pending = 0; }
    }
  }

  async function render() {
    var token = ++state.token;
    var route = currentRoute();
    if (route === 'assistant') {
      openAI();
      location.replace('#/' + (state.prevRoute || state.route || defaultRoute(state.mode)));
      return;
    }
    if (route && route !== state.route) { if (state.route && state.route !== 'assistant') state.prevRoute = state.route; state.route = route; }

    if (C.start === 'admin' && !C.isAdmin) {
      view.innerHTML = emptyState(
        C.loggedIn ? 'Admin access only' : 'Sign in to open the admin panel',
        C.loggedIn ? 'This account does not have admin access. Open the user panel instead.' : 'The admin panel needs an administrator account.',
        '<a class="g24-btn" href="' + esc(C.loggedIn ? C.userUrl : C.loginUrl) + '">' + (C.loggedIn ? 'Go to user panel' : 'Sign in') + '</a>');
      return;
    }
    if (!route) return go(defaultRoute(C.start === 'admin' ? 'admin' : state.mode));
    if (isAdminRoute(route) && !C.isAdmin) return go(defaultRoute('user'));
    state.mode = isAdminRoute(route) ? 'admin' : 'user';
    if (!C.loggedIn && route !== 'market' && route !== 'catalog' && route.indexOf('market/') !== 0) return renderGuestGate();

    renderChrome(route);
    view.innerHTML = skeleton(4);

    var fn = resolve(route);
    if (!fn) {
      view.innerHTML = emptyState('Page not found', 'This section does not exist.', '<a class="g24-btn" href="#/' + defaultRoute(state.mode) + '">Go home</a>');
      return;
    }
    try {
      await loadMe();
      var html = await fn();
      if (token !== state.token) return;
      view.innerHTML = html;
      renderChrome(route);
      afterRender(route);
      view.focus({ preventScroll: true });
    } catch (err) {
      if (token !== state.token) return;
      view.innerHTML = emptyState('Something went wrong', err.message || 'Please try again.', '<button class="g24-btn ghost" type="button" data-action="reload">Retry</button>');
    }
  }

  function afterRender(route) {
    animateCounts(view);
    animateDonut(view);
    if (route === 'deploy') updateEstimate();
    if (route === 'dashboard' || route === 'market') startAds(); else if (adTimer) { clearInterval(adTimer); adTimer = null; }
    if (route.indexOf('pods/') === 0) loadUsage();
    if (route.indexOf('endpoints/') === 0) svSync();
    document.documentElement.classList.toggle('g24-lock', aiIsOpen());
    aiFab();
    syncViewport();
    if (route.indexOf('market/') === 0) {
      var ids = ['ml-gpu', 'ml-count', 'ml-cloud'];
      ids.forEach(function (x) { var el = document.getElementById(x); if (el) { el.addEventListener('change', updateModelCharges); el.addEventListener('input', updateModelCharges); } });
      updateModelCharges();
    }
    if (route === 'market') {
      var s = document.getElementById('g24-model-search');
      if (s) s.addEventListener('input', function () { modelFilter.q = s.value; refreshMarket(); });
      [['mf-sort', 'sort']].forEach(function (x) {
        var el = document.getElementById(x[0]);
        if (el) el.addEventListener('change', function () { modelFilter[x[1]] = el.value; refreshMarket(); });
      });
      refreshMarket();
    }
    if (route === 'transactions') {
      var tq = document.getElementById('tx-q');
      if (tq) tq.addEventListener('input', function () { txF.q = tq.value; txRefresh(); });
      var td = document.getElementById('tx-days');
      if (td) td.addEventListener('change', function () { txF.days = td.value; txRefresh(); });
      txRefresh();
    }
    if (route === 'catalog') {
      var pq = document.getElementById('pods-q');
      if (pq) pq.addEventListener('input', function () { podsView.q = pq.value; refreshPods(); });
      etaTick();
      var gs = document.getElementById('gf-q');
      if (gs) gs.addEventListener('input', function () { gpuFilter.q = gs.value; refreshCatalog(); });
      var gp = document.getElementById('gf-pick');
      if (gp) {
        gp.addEventListener('change', function () {
          gpuFilter.ids = Array.prototype.map.call(gp.querySelectorAll('input:checked'), function (i) { return i.value; });
          pickLabel(); refreshCatalog();
        });
        pickLabel();
      }
      [['gf-mem', 'mem'], ['gf-cloud', 'cloud'], ['gf-stock', 'stock'], ['gf-sort', 'sort']].forEach(function (x) {
        var el = document.getElementById(x[0]);
        if (el) el.addEventListener('change', function () { gpuFilter[x[1]] = el.value; refreshCatalog(); });
      });
      refreshCatalog();
    }
    if (route === 'admin/models') {
      var f = document.getElementById('g24-models-form');
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var err = document.getElementById('mk-err');
        err.textContent = '';
        var parsed;
        try { parsed = JSON.parse(f.json.value); } catch (ex) { err.textContent = 'Invalid JSON: ' + ex.message; return; }
        if (!Array.isArray(parsed)) { err.textContent = 'The catalogue must be a JSON array.'; return; }
        api('admin/models', { method: 'POST', body: { models: parsed } })
          .then(function () { state.models = null; dropCache(); toast('Models Lab saved'); render(); })
          .catch(function (ex) { err.textContent = ex.message; });
      });
    }
  }

  function renderGuestGate() {
    renderChrome('catalog');
    view.innerHTML = '<div class="g24-card g24-login g24-enter">' + emptyArt() +
      '<h2 style="margin-bottom:8px">Sign in to continue</h2>' +
      '<p class="g24-muted" style="margin-bottom:18px">Create a free account to deploy GPUs and models.</p>' +
      '<div class="g24-actions" style="justify-content:center"><a class="g24-btn" href="' + esc(C.loginUrl) + '">Sign in</a>' +
      '<a class="g24-btn ghost" href="' + esc(C.registerUrl) + '">Create account</a></div></div>';
  }

  /* ---------- Events ---------- */

  var actions = {
    'toggle-theme': function () { toggleTheme(); },
    'set-theme': function (el) {
      setTheme(el.dataset.theme);
      document.querySelectorAll('.g24-set-theme').forEach(function (b) { b.setAttribute('aria-checked', String(b.dataset.theme === el.dataset.theme)); });
    },
    'doc-tab': function (el) {
      var g = el.dataset.group;
      document.querySelectorAll('[data-action="doc-tab"][data-group="' + g + '"]').forEach(function (b) { b.setAttribute('aria-selected', String(b === el)); });
      document.querySelectorAll('.g24-doc-panel[data-group="' + g + '"]').forEach(function (p) { p.hidden = p.dataset.panel !== el.dataset.tab; });
    },
    'set-jump': function (el, e) {
      if (e) e.preventDefault();
      var t = document.getElementById(el.dataset.target);
      if (t) t.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
      document.querySelectorAll('.g24-set-nav a').forEach(function (a) { a.toggleAttribute('aria-current', a === el); });
    },
    'open-more': function () { openSheet(); },
    'close-sheet': function () { closeSheet(); },
    'toggle-mode': function () { toggleMode(); },
    'close-modal': function () { closeModal(); },
    'tg-proof': function (el) {
      try { if (navigator.clipboard) navigator.clipboard.writeText(el.dataset.text || ''); } catch (err) { /* copy is optional */ }
      toast('Message copied. Paste it on Telegram and attach your screenshot.');
      window.open(el.getAttribute('href'), '_blank', 'noopener');
    },
    'nav-back': function () { go(state.prevRoute || defaultRoute(state.mode)); },
    'nav-home': function () { go(defaultRoute(state.mode)); },
    'install-app': function () { var m = document.querySelector('.g24-user-menu'); if (m) m.remove(); closeSheet(); installApp(); },
    'reload': function () { state.me = null; state.gpus = null; state.models = null; dropCache(); render(); },
    'user-menu': function (el) {
      var existing = document.querySelector('.g24-user-menu');
      if (existing) { existing.remove(); return; }
      var menu = document.createElement('div');
      menu.className = 'g24-user-menu';
      menu.innerHTML = '<div class="who"><b>' + esc(C.user.name) + '</b><span class="g24-muted">' + esc(C.user.email) + '</span></div>' +
        '<a href="#/settings">' + ico('gear') + 'Settings</a><a href="#/api-keys">' + ico('key') + 'API keys</a>' + installRow() +
        (C.logoutUrl ? '<a href="' + esc(C.logoutUrl) + '">' + ico('logout') + 'Sign out</a>' : '');
      el.parentNode.appendChild(menu);
    },
    'cat': function (el) { modelFilter.cat = el.dataset.cat; refreshMarket(); if (window.innerWidth <= 1100) setMf(false); },
    'mf-set': function (el) {
      modelFilter[el.dataset.key] = el.dataset.val;
      if (el.dataset.key === 'q') { var si = document.getElementById('g24-model-search'); if (si) si.value = ''; }
      refreshMarket();
      if (window.innerWidth <= 1100 && el.closest('#g24-mside')) setMf(false);
    },
    'mf-toggle': function () { setMf(!mfOpen); },
    'mf-clear': function () { modelFilter = { cat: 'all', q: '', vram: '0', consent: 'all', sort: 'featured' }; render(); },
    'gf-clear': function () { gpuFilter = { q: '', mem: '0', cloud: 'all', stock: 'all', sort: 'price', ids: [] }; render(); },
    'gf-pick-none': function () {
      gpuFilter.ids = [];
      document.querySelectorAll('#gf-pick input').forEach(function (i) { i.checked = false; });
      pickLabel(); refreshCatalog();
    },
    'deploy-model': function (el) { go('market/' + el.dataset.id); },
    'model-launch': function (el) { launchModel(el.dataset.id); },
    'pods-tab': function (el) { podsView.tab = el.dataset.tab; render(); },
    'assistant-confirm': function (el) { confirmAssistantAction(Number(el.dataset.index), 0); },
    'assistant-do': function (el) { confirmAssistantAction(Number(el.dataset.index), Number(el.dataset.j || 0)); },
    'mic': function () { toggleMic(); },
    'ai-open': function () { openAI(); },
    'ai-min': function () {
      closeAI();
      if (chat.msgs.some(function (m) { return m.launch && !m.launch.state; })) {
        toast(notifState() === 'granted' ? 'Keep working. Your model keeps starting and this device will be notified when it is live.' : 'Keep working. Your model keeps starting; the button at the bottom shows its progress.');
      }
    },
    'notif-on': function () {
      enableNotifications().then(function (st) {
        if (st === 'granted') { toast('Notifications are on for this device'); api('push/test', { method: 'POST' }).catch(function () {}); }
        else if (st === 'denied') toast('Notifications are blocked. Allow them for this site in your browser settings.', 'err');
        else if (st === 'ios-install') installApp();
        else if (st !== 'default') toast('Could not turn on notifications on this device. Please try again.', 'err');
        refreshNotifUi();
      });
    },
    'notif-off': function () { disableNotifications().then(function () { toast('Notifications are off for this device'); refreshNotifUi(); }); },
    'notif-test': function () {
      api('push/test', { method: 'POST' }).then(function (r) { toast(r.sent ? 'Test notification sent. It should arrive in a few seconds.' : 'No device is registered yet. Turn notifications on first.', r.sent ? '' : 'err'); })
        .catch(function (e) { toast(e.message, 'err'); });
    },
    'ai-close': function (el) { closeAI(); if (el.getAttribute('href')) openRoute(el.getAttribute('href').replace(/^#\/?/, '')); },
    'ai-new': function () {
      if (chat.busy) return;
      if (chat.msgs.length && !window.confirm('Clear this chat? The messages will be deleted.')) return;
      chat.msgs = []; saveChat(); paintChat(true);
    },
    'suggest': function (el) { sendChat(el.dataset.text); },
    'range': function (el) {
      if (el.dataset.scope === 'admin') adminRange = Number(el.dataset.range); else userRange = Number(el.dataset.range);
      render();
    },
    'dep-filter': function (el) { depFilter = el.dataset.filter; render(); },
    'dep-approve': function (el) { decideDeposit(el.dataset.id, 'approve'); },
    'dep-reject': function (el) { decideDeposit(el.dataset.id, 'reject'); },
    'flw-open': function () { openFlutterwave(); },
    'manual-open': function () { openManual(); },
    'bank-open': function () { openBank(); },
    'amount': function (el) {
      var input = document.getElementById(el.dataset.target);
      if (input) input.value = el.dataset.value;
    },
    'copy': function (el) {
      var text = el.dataset.copy;
      var msg = el.dataset.msg || 'Account number copied';
      var label = el.dataset.label || 'Copy';
      var done = function () { toast(msg); };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { copyFallback(text); done(); });
      } else { copyFallback(text); done(); }
      el.innerHTML = ico('check') + ' Copied';
      setTimeout(function () { el.innerHTML = ico('copy') + ' ' + esc(label); }, 1600);
    },
    'tx-kind': function (el) {
      txF.kind = el.dataset.k;
      document.querySelectorAll('[data-action="tx-kind"]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.k === txF.kind)); });
      txRefresh();
    },
    'tx-csv': function () {
      var q = function (v) { v = String(v == null ? '' : v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
      var lines = [['Date (UTC)', 'Reference', 'Type', 'Description', 'Amount (NGN)', 'Balance after (NGN)'].join(',')].concat(txShown().map(function (t) {
        return [t.created_at, t.id, t.info.cat, t.info.text + (t.info.ref ? ' (' + t.info.ref + ')' : ''), (t.amount_kobo / 100).toFixed(2), t.after === null ? '' : (t.after / 100).toFixed(2)].map(q).join(',');
      }));
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([lines.join('\n')], { type: 'text/csv' }));
      a.download = 'gpu24-transactions-' + new Date().toISOString().slice(0, 10) + '.csv';
      document.body.appendChild(a); a.click(); a.remove();
      toast('Transactions downloaded');
    },
    'hist-filter': function (el) {
      histFilter = el.dataset.f;
      document.querySelectorAll('.g24-htabs button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.f === histFilter)); });
      var box = document.getElementById('g24-hist'); if (box) box.innerHTML = histGrid();
    },
    'hist-open': function (el) { openHistory(el.dataset.id); },
    'hist-delete': function (el) {
      if (!confirm('Delete this item from your history?')) return;
      api('history/' + el.dataset.id, { method: 'DELETE' }).then(function () { closeModal(); toast('Removed from history'); render(); }).catch(function (e) { toast(e.message, 'err'); });
    },
    'bal-eye': function () {
      balHidden = !balHidden;
      try { localStorage.setItem('g24_hidebal', balHidden ? '1' : '0'); } catch (e) {}
      var box = document.querySelector('.g24-topbal');
      if (box) box.outerHTML = topBalance();
      var sw = document.querySelector('.g24-side-wallet');
      if (sw) sw.innerHTML = sideWallet();
    },
    'ad-go': function (el) { adGo(Number(el.dataset.i)); },
    'wal-tab': function (el) { walTab = el.dataset.t === 'deposits' ? 'deposits' : 'all'; walPage = 1; walRefresh(false); },
    'wal-page': function (el) { walPage = Math.max(1, Number(el.dataset.p) || 1); walRefresh(true); },
    'gpu-page': function (el) {
      gpuPage = Math.max(1, Number(el.dataset.p) || 1);
      refreshCatalog(true);
      var top = document.getElementById('g24-gpu-list');
      if (top) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },
    'mk-page': function (el) {
      marketPage = Math.max(1, Number(el.dataset.p) || 1);
      refreshMarket(true);
      var top = document.getElementById('g24-model-list');
      if (top) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },
    'pod-start': function (el) { podAction(el.dataset.id, 'start'); },
    'pod-stop': function (el) {
      var vol = Number(el.dataset.vol || 0), fee = Number(el.dataset.fee || 0);
      var paid = el.dataset.paid && tsOf(el.dataset.paid) > Date.now();
      var body = vol > 0
        ? '<p>Your model and files (' + vol + ' GB) stay saved. GPU billing stops now.</p>' +
          '<div class="g24-note"><b>Saved storage: ' + hourly(fee) + '</b><br>' +
          (paid ? 'Already paid until ' + esc(dateStr(el.dataset.paid, true)) + '. Nothing is charged now.' : 'Charged by the hour from your wallet while the pod is paused. It stops when you resume or delete the pod.') + '</div>' +
          '<p class="g24-muted">Press Resume any time. Nothing is downloaded again.</p>'
        : '<p>GPU billing stops now. This pod has no saved storage, so files inside it may not be kept.</p>';
      openModal({ title: 'Pause this pod?', body: body, submit: 'Pause pod',
        onSubmit: function () { return api('pods/' + encodeURIComponent(el.dataset.id) + '/pause', { method: 'POST' }).then(function () { toast('Pod paused. Your files are saved.'); state.me = null; render(); }); } });
    },
    'pod-move': function (el) {
      openModal({
        title: 'Move to another GPU?',
        body: '<p>Use this if the model shows a GPU error or will not start. GPU24 starts the same model on a fresh machine with the same GPU, then deletes this pod.</p><p class="g24-muted">Files saved inside this pod are not copied. Setup on the new machine is free; you only pay GPU time.</p>',
        submit: 'Move my model',
        onSubmit: function () {
          return api('pods/' + encodeURIComponent(el.dataset.id) + '/move', { method: 'POST', body: {} }).then(function (np) {
            toast('Moved. Your model is starting on a new GPU.'); state.me = null; dropCache();
            if (np.open_url && /[?&]open=/.test(np.open_url)) location.href = np.open_url; else go('pods/' + np.id);
          });
        },
      });
    },
    'pod-terminate': function (el) {
      openModal({
        title: 'Delete this pod?',
        body: '<p>This permanently deletes the pod, the model and every file saved in it. It cannot be undone.</p><p class="g24-muted">To keep your model and only stop GPU billing, close this and press Pause instead.</p>',
        submit: 'Delete forever',
        onSubmit: function () {
          return api('pods/' + encodeURIComponent(el.dataset.id), { method: 'DELETE' }).then(function () {
            toast('Pod deleted'); state.me = null; render();
          });
        },
      });
    },
    'key-create': function () {
      openModal({
        title: 'Create API key',
        body: '<div class="g24-field"><label for="k-label">Key name</label><input class="g24-input" id="k-label" name="label" maxlength="60" required placeholder="e.g. my-website or training-script"><div class="g24-hint">A name only you see, to tell your keys apart.</div></div>',
        submit: 'Create key',
        onSubmit: function (fd) {
          var label = String(fd.get('label') || '').trim();
          if (!label) return Promise.reject(new Error('Give the key a name.'));
          return api('keys', { method: 'POST', body: { label: label } }).then(function (res) {
            freshKey = { id: res.id, key: res.key };
            toast('API key created');
            return render();
          }).then(function () {
            var box = document.getElementById('g24-newkey');
            if (box) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
          });
        },
      });
    },
    'key-lang': function (el) {
      keyLang = el.dataset.lang;
      document.querySelectorAll('.g24-tab[data-action="key-lang"]').forEach(function (t) { t.setAttribute('aria-selected', String(t.dataset.lang === keyLang)); });
      var box = document.getElementById('g24-key-code');
      if (box) box.innerHTML = keyCodeHtml();
    },
    'ep-scale': function (el) {
      el.disabled = true;
      api('endpoints/' + encodeURIComponent(el.dataset.id) + '/' + el.dataset.do, { method: 'POST' })
        .then(function () { toast(el.dataset.do === 'pause' ? 'Endpoint paused' : 'Endpoint resumed'); render(); })
        .catch(function (e) { el.disabled = false; toast(e.message, 'err'); });
    },
    'ep-delete': function (el) {
      if (!confirm('Delete this endpoint? Requests sent to it will fail.')) return;
      api('endpoints/' + encodeURIComponent(el.dataset.id), { method: 'DELETE' })
        .then(function () { toast('Endpoint deleted'); sv.ep = null; sv.epId = ''; if (currentRoute() === 'endpoints') render(); else go('endpoints'); })
        .catch(function (e) { toast(e.message, 'err'); });
    },
    'dp-mode': function (el) {
      dp.mode = el.dataset.mode;
      var j = document.getElementById('dp-jup');
      if (j) j.checked = dp.mode === 'template';
      updateEstimate();
    },
    'dp-cloud': function (el) {
      dp.cloud = el.dataset.cloud;
      document.querySelectorAll('[data-action="dp-cloud"]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.cloud === dp.cloud)); });
      document.getElementById('dp-gpus').innerHTML = dpGpus(); updateEstimate();
    },
    'dp-vram': function (el) {
      dp.vram = Number(el.dataset.v) || 0;
      document.querySelectorAll('[data-action="dp-vram"]').forEach(function (b) { b.setAttribute('aria-pressed', String(Number(b.dataset.v) === dp.vram)); });
      document.getElementById('dp-gpus').innerHTML = dpGpus(); updateEstimate();
    },
    'dp-all': function () { dp.all = !dp.all; document.getElementById('dp-gpus').innerHTML = dpGpus(); },
    'dp-gpu': function (el) { dp.gpu = el.dataset.id; document.getElementById('dp-gpus').innerHTML = dpGpus(); updateEstimate(); },
    'dp-image': function (el) { dp.image = el.dataset.image; document.getElementById('dp-tpl').innerHTML = dpTemplates(); updateEstimate(); },
    'pod-logs': function (el) {
      var box = document.getElementById('g24-logs');
      el.disabled = true;
      box.textContent = 'Loading…';
      api('pods/' + encodeURIComponent(el.dataset.id) + '/logs').then(function (r) {
        var l = r.lines || [];
        box.textContent = l.length ? l.map(function (x) { return x.line; }).join('\n') : 'Nothing printed yet. Logs appear once the pod has started.';
        box.scrollTop = box.scrollHeight;
      }).catch(function (e) { box.textContent = e.message; }).then(function () { el.disabled = false; });
    },
    'sv-cat': function (el) { sv.cat = el.dataset.cat; sv.page = 1; svHubRefresh(); },
    'sv-page': function (el) { sv.page = Number(el.dataset.p) || 1; svHubRefresh(true); },
    'hf-page': function (el) { hf.page = Number(el.dataset.p) || 1; var b = document.getElementById('sv-hf'); if (b) { b.innerHTML = svHfList(); b.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' }); } },
    'hf-task': function (el) {
      hf.task = el.dataset.task;
      document.querySelectorAll('[data-action="hf-task"]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.task === hf.task)); });
      svHfLoad();
    },
    'mk-kind': function (el) { marketKind = el.dataset.kind; sv.page = 1; render(); },
    'sv-pool': function (el) {
      var id = el.dataset.id, i = sv.sel.indexOf(id);
      if (i > -1) sv.sel.splice(i, 1); else if (sv.sel.length < 6) sv.sel.push(id); else toast('Choose up to 6 GPUs.', 'err');
      svSync();
    },
    'sv-env-add': function () {
      var box = document.getElementById('sv-env');
      box.insertAdjacentHTML('beforeend', svEnvRow('', ''));
      box.lastElementChild.querySelector('input').focus();
    },
    'sv-env-del': function (el) { el.closest('.g24-env-row').remove(); },
    'sv-tab': function (el) {
      sv.tab = el.dataset.tab;
      var box = document.getElementById('sv-tab');
      if (box) box.classList.remove('g24-quiet');
      svPaint();
      if (sv.tab === 'metrics') svLoadMetrics();
      var tabs = document.querySelector('.g24-sv-tabs');
      if (tabs && el.getAttribute('role') !== 'tab') tabs.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
    },
    'sv-hours': function (el) { sv.hours = Number(el.dataset.h) || 24; sv.metrics = null; svPaint(); svLoadMetrics(); },
    'sv-lang': function (el) { sv.lang = el.dataset.lang; svPaint(); },
    'sv-run': function (el) { svRun(el.dataset.mode); },
    'sv-cancel': function () {
      var j = sv.job;
      if (!j || !j.id) return;
      api('endpoints/' + encodeURIComponent(j.ep) + '/cancel/' + encodeURIComponent(j.id), { method: 'POST' })
        .then(function () { toast('Cancel sent'); }).catch(function (e) { toast(e.message, 'err'); });
    },
    'sv-purge': function () {
      if (!confirm('Remove every request that is still waiting in the queue?')) return;
      api('endpoints/' + encodeURIComponent(sv.ep.id) + '/purge-queue', { method: 'POST' })
        .then(function () { toast('Queue cleared'); }).catch(function (e) { toast(e.message, 'err'); });
    },
    'tpl-search': function () {
      var q = document.getElementById('tpl-q').value.trim();
      var src = document.getElementById('tpl-src').value;
      var box = document.getElementById('tpl-results');
      box.innerHTML = '<p class="g24-muted">Searching…</p>';
      api('admin/templates?source=' + encodeURIComponent(src) + '&kind=' + encodeURIComponent(document.getElementById('tpl-kind').value) + '&search=' + encodeURIComponent(q)).then(function (r) {
        var t = r.templates || [];
        box.innerHTML = t.length ? '<div class="g24-table-wrap"><table class="g24-table"><thead><tr><th>Template</th><th>Docker image</th><th>Ports</th><th>Users</th><th></th></tr></thead><tbody>' + t.map(function (x) {
          return '<tr><td><strong>' + esc(x.name) + '</strong></td><td><code>' + esc(x.image) + '</code></td><td class="g24-muted">' + esc((x.ports || []).join(', ')) + '</td><td>' + (x.deployers != null ? x.deployers : '—') + '</td>' +
            '<td style="text-align:right"><button class="g24-copy" type="button" data-action="copy" data-copy="' + esc(x.image) + '">' + ico('copy') + ' Copy image</button></td></tr>';
        }).join('') + '</tbody></table></div>' : '<p class="g24-muted">No pod templates match. Try another word or the community list.</p>';
      }).catch(function (e) { box.innerHTML = '<p class="g24-muted">' + esc(e.message) + '</p>'; });
    },
    'key-delete': function (el) {
      if (!confirm('Revoke the key "' + (el.dataset.name || '') + '"? Any project using it will stop working immediately.')) return;
      api('keys/' + encodeURIComponent(el.dataset.id), { method: 'DELETE' })
        .then(function () { toast('API key revoked'); render(); })
        .catch(function (e) { toast(e.message, 'err'); });
    },
    'credit': function (el) {
      openModal({
        title: 'Adjust wallet · ' + el.dataset.name,
        body: '<div class="g24-field"><label for="c-amt">Amount in ₦ (negative to deduct)</label><input class="g24-input" id="c-amt" name="amount" type="number" step="100" required placeholder="5000"></div>' +
          '<div class="g24-field"><label for="c-note">Note</label><input class="g24-input" id="c-note" name="note" maxlength="200" placeholder="Reason"></div>',
        submit: 'Apply',
        onSubmit: function (fd) {
          var amt = parseFloat(fd.get('amount'));
          if (!amt) throw new Error('Enter a non-zero amount.');
          return api('admin/users/' + el.dataset.id + '/credit', { method: 'POST', body: { amount_naira: amt, note: fd.get('note') || 'Admin adjustment' } })
            .then(function () { toast('Wallet updated'); state.me = null; render(); });
        },
      });
    },
    'models-reset': function () {
      if (!confirm('Reset the Models Lab to the default catalogue?')) return;
      api('admin/models', { method: 'POST', body: { models: [] } }).then(function () { state.models = null; dropCache(); toast('Reset'); render(); }).catch(function (e) { toast(e.message, 'err'); });
    },
    'provider-refresh': function () {
      api('admin/provider?fresh=1').then(function () { render(); toast('RunPod account refreshed'); }).catch(function (e) { toast(e.message, 'err'); });
    },
    'test-runpod': function () {
      api('admin/settings/test', { method: 'POST' })
        .then(function (r) { toast('RunPod connected · ' + r.gpu_types + ' GPU types'); })
        .catch(function (e) { toast(e.message, 'err'); });
    },
  };

  function decideDeposit(id, decision) {
    var verb = decision === 'approve' ? 'approve and credit this deposit' : 'reject this deposit';
    if (!confirm('Are you sure you want to ' + verb + '?')) return;
    api('admin/deposits/' + id + '/' + decision, { method: 'POST' })
      .then(function () { toast(decision === 'approve' ? 'Deposit credited' : 'Deposit rejected'); state.me = null; render(); })
      .catch(function (e) { toast(e.message, 'err'); });
  }

  function podAction(id, action) {
    api('pods/' + encodeURIComponent(id) + '/' + action, { method: 'POST' })
      .then(function () { toast(action === 'start' ? 'Pod resuming' : 'Pod paused'); state.me = null; render(); })
      .catch(function (e) { toast(e.message, 'err'); });
  }

  document.addEventListener('click', function (e) {
    var gpk = document.getElementById('gf-pick');
    if (gpk && gpk.open && !gpk.contains(e.target)) gpk.open = false;
  });
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-action]');
    if (el && actions[el.dataset.action] && !el.disabled) {
      e.preventDefault();
      actions[el.dataset.action](el);
      return;
    }
    if (!e.target.closest('.g24-user')) {
      var menu = document.querySelector('.g24-user-menu');
      if (menu) menu.remove();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeModal();
      var menu = document.querySelector('.g24-user-menu');
      if (menu) menu.remove();
    }
  });
  document.getElementById('g24-modal').addEventListener('click', function (e) {
    if (e.target.id === 'g24-modal') closeModal();
  });

  view.addEventListener('submit', function (e) {
    if (e.target.id === 'g24-deploy') { e.preventDefault(); deploy(e.target); }
    if (e.target.id === 'g24-ep-form') { e.preventDefault(); svSubmit(e.target); }
    if (e.target.id === 'g24-pricing') {
      e.preventDefault();
      saveSettings({ usd_ngn_rate: e.target.usd_ngn_rate.value, markup_percent: e.target.markup_percent.value, volume_run_usd_gb_month: e.target.volume_run_usd_gb_month.value, volume_usd_gb_month: e.target.volume_usd_gb_month.value }, 'Pricing saved');
    }
    if (e.target.id === 'g24-profile') {
      e.preventDefault();
      var pf = e.target, pb = pf.querySelector('button[type=submit]');
      pb.disabled = true;
      api('me', { method: 'POST', body: { first_name: pf.first_name.value, last_name: pf.last_name.value, name: pf.name.value } })
        .then(function (me) { state.me = me; toast('Profile saved'); render(); })
        .catch(function (err) { toast(err.message, 'err'); })
        .then(function () { pb.disabled = false; });
    }
    if (e.target.id === 'g24-password') {
      e.preventDefault();
      var pw = e.target, wb = pw.querySelector('button[type=submit]');
      if (pw.new_password.value !== pw.repeat.value) { toast('The new passwords do not match', 'err'); return; }
      wb.disabled = true;
      api('me/password', { method: 'POST', body: { current_password: pw.current_password.value, new_password: pw.new_password.value } })
        .then(function () { toast('Password updated'); setTimeout(function () { location.reload(); }, 900); })
        .catch(function (err) { toast(err.message, 'err'); wb.disabled = false; });
    }
    if (e.target.id === 'g24-settings') {
      e.preventDefault();
      var body = {};
      new FormData(e.target).forEach(function (v, k) { if (v !== '') body[k] = v; });
      saveSettings(body, 'Settings saved');
    }
  });

  view.addEventListener('change', function (e) {
    if (e.target.closest && e.target.closest('#g24-deploy')) updateEstimate();
    if (e.target.closest && e.target.closest('#g24-ep-form')) svSync();
  });
  view.addEventListener('input', function (e) {
    var t = e.target;
    if (t.id === 'sv-q') { sv.q = t.value; sv.page = 1; svHubRefresh(); }
    if (t.id === 'hf-q') { hf.q = t.value; clearTimeout(hf.timer); hf.timer = setTimeout(svHfLoad, 450); }
    if (t.closest && t.closest('#g24-ep-form')) svSync();
    if (t.closest && t.closest('#g24-deploy')) updateEstimate();
  });
  view.addEventListener('toggle', function (e) {
    var d = e.target;
    if (d.id !== 'sv-about' || !d.open || !sv.ep || sv.about[sv.ep.hub_id]) return;
    var hid = sv.ep.hub_id;
    api('serverless/hub/' + encodeURIComponent(hid)).then(function (h) {
      sv.about[hid] = h.readme || 'No guide is available for this worker.';
      var b = document.getElementById('sv-about-body');
      if (b) b.innerHTML = svMd(sv.about[hid]);
    }).catch(function (x) { var b = document.getElementById('sv-about-body'); if (b) b.textContent = x.message; });
  }, true);

  function dpPorts(text, proto) {
    return String(text || '').split(/[\s,]+/).map(function (x) { return x.replace(/\/.*$/, ''); }).filter(function (x) { return /^\d{2,5}$/.test(x); }).map(function (x) { return x + '/' + proto; });
  }
  function deploy(form) {
    var btn = document.getElementById('d-submit');
    var err = document.getElementById('d-err');
    err.textContent = '';
    var image = dp.mode === 'custom' ? form.custom_image.value.trim() : dp.image;
    if (!image) { err.textContent = 'Enter the Docker image to run.'; return; }
    if (form.ssh.checked && !form.ssh_key.value.trim()) { err.textContent = 'Paste your SSH public key, or switch SSH off.'; return; }
    var env = {};
    form.querySelectorAll('.g24-env-row').forEach(function (r) {
      var k = r.querySelector('[name="env_k"]').value.trim();
      if (k) env[k] = r.querySelector('[name="env_v"]').value;
    });
    var label = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Deploying…';
    var req = api('pods', { method: 'POST', body: {
      gpu_id: dp.gpu,
      gpu_count: parseInt(form.gpu_count.value, 10) || 1,
      cloud_type: dp.cloud,
      image: image,
      name: form.name.value.trim() || 'gpu24-pod',
      container_disk: parseInt(form.container_disk.value, 10) || 50,
      volume: parseInt(form.volume.value, 10) || 0,
      volume_path: form.volume_path.value.trim(),
      ports: dpPorts(form.http_ports.value, 'http').concat(dpPorts(form.tcp_ports.value, 'tcp')),
      jupyter: form.jupyter.checked,
      ssh_key: form.ssh.checked ? form.ssh_key.value.trim() : '',
      start_command: dp.mode === 'custom' ? form.start_command.value : '',
      env: env,
    } });
    gpuLaunch('Setting up your GPU', req).then(function (pod) {
      state.me = null;
      go('pods/' + pod.id);
    }).catch(function (e) {
      err.textContent = e.message;
      btn.disabled = false;
      btn.innerHTML = label;
    });
  }

  function saveSettings(body, okMsg) {
    api('admin/settings', { method: 'POST', body: body })
      .then(function () { state.gpus = null; state.models = null; dropCache(); state.me = null; toast(okMsg); render(); })
      .catch(function (e) { toast(e.message, 'err'); });
  }

  /* ---------- Boot ---------- */

  /* Every table and row list shows 20 rows per page. Applied to whatever is rendered, so new tables get it too. */
  var TBL_PER = 20, tblPages = {}, tblSeq = 0, tblQueued = false;
  function tblRows(el) {
    return Array.prototype.filter.call(el.children, function (r) { return r.nodeType === 1; });
  }
  /* Gives each cell its column name (used for the stacked phone layout) and each row its place in the entrance animation. */
  function tblDress(el) {
    var heads = [];
    if (el.tagName === 'TBODY') {
      var table = el.closest('table');
      heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
      if (el.closest('.g24-table-wrap')) el.closest('.g24-table-wrap').classList.add('g24-tw');
    }
    tblRows(el).forEach(function (r, i) {
      r.style.setProperty('--i', i % TBL_PER);
      if (!heads.length) return;
      Array.prototype.forEach.call(r.children, function (td, j) {
        td.setAttribute('data-label', heads[j] || '');
        if (!td.textContent.trim() && !td.children.length) td.setAttribute('data-empty', '1');
      });
    });
  }
  function tblApply(el, scroll) {
    var rows = tblRows(el), key = el.getAttribute('data-pg');
    var pages = Math.max(1, Math.ceil(rows.length / TBL_PER));
    var page = Math.min(Math.max(1, tblPages[key] || 1), pages);
    tblPages[key] = page;
    rows.forEach(function (r, i) { r.hidden = i < (page - 1) * TBL_PER || i >= page * TBL_PER; });
    var host = el.tagName === 'TBODY' ? (el.closest('.g24-table-wrap') || el.parentNode) : el;
    var old = host.nextElementSibling;
    if (old && old.classList.contains('g24-tblpager')) old.remove();
    var box = document.createElement('div');
    box.className = 'g24-tblpager';
    box.setAttribute('data-for', key);
    box.innerHTML = pagerHtml('tbl-page', page, pages, rows.length, TBL_PER, 'Table pages');
    host.parentNode.insertBefore(box, host.nextSibling);
    if (scroll) (host.closest('.g24-card') || host).scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function tblScan() {
    tblQueued = false;
    var all = document.querySelectorAll('.g24-table tbody, .g24-list, .g24-hgrid');
    Array.prototype.forEach.call(all, function (el, i) {
      if (el.hasAttribute('data-pg')) return;
      var inModal = !!el.closest('#g24-modal');
      el.setAttribute('data-pg', (inModal ? 'modal' : location.hash.split('?')[0]) + ':' + i + ':' + (inModal ? ++tblSeq : 0));
      tblDress(el);
      if (tblRows(el).length > TBL_PER) tblApply(el, false);
    });
  }
  if (window.MutationObserver) {
    new MutationObserver(function () {
      if (tblQueued) return;
      tblQueued = true;
      Promise.resolve().then(tblScan);
    }).observe(document.body, { childList: true, subtree: true });
  }
  actions['tbl-page'] = function (el) {
    var box = el.closest('.g24-tblpager');
    if (!box) return;
    var key = box.getAttribute('data-for');
    var target = null;
    Array.prototype.forEach.call(document.querySelectorAll('[data-pg]'), function (x) { if (x.getAttribute('data-pg') === key) target = x; });
    if (!target) return;
    tblPages[key] = Math.max(1, Number(el.dataset.p) || 1);
    tblApply(target, true);
  };

  window.addEventListener('hashchange', render);

  function handleFlutterwaveReturn() {
    var q = new URLSearchParams(window.location.search);
    var txRef = q.get('tx_ref');
    if (!txRef) return false;
    history.replaceState(null, '', window.location.pathname + '#/billing');
    api('deposits/flutterwave/verify', { method: 'POST', body: { tx_ref: txRef } })
      .then(function () { toast('Payment confirmed. Your wallet has been credited.'); state.me = null; render(); })
      .catch(function (e) { toast(e.message, 'err'); render(); });
    return true;
  }

  setTheme(document.documentElement.getAttribute('data-theme') || 'light');
  if (!handleFlutterwaveReturn()) render();
})();

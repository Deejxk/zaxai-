(function () {
  'use strict';
  if (typeof ZAXMS_USAGE === 'undefined') return;
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const seconds = value => Math.max(0, Number(value) || 0);
  const duration = value => {
    const total = Math.floor(seconds(value));
    if (total < 60) return `${total}s`;
    const minutes = Math.floor(total / 60);
    return minutes < 60 ? `${minutes}m` : `${Math.floor(minutes / 60)}h ${String(minutes % 60).padStart(2,'0')}m`;
  };
  const dayLabel = value => new Intl.DateTimeFormat(undefined, {month:'short',day:'numeric',timeZone:'UTC'}).format(new Date(value + 'T12:00:00Z'));
  const icon = kind => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">${kind === 'phone' ? '<rect x="6" y="2.5" width="12" height="19" rx="3"/><path d="M10 5h4m-3 13h2"/>' : '<rect x="2.5" y="4" width="19" height="13" rx="2"/><path d="M8 21h8m-4-4v4M3 8h18"/>'}</svg>`;

  document.querySelectorAll('[data-zaxms-usage]').forEach(root => {
    const status = root.querySelector('[data-usage-status]');
    const content = root.querySelector('[data-usage-content]');
    const refresh = root.querySelector('[data-usage-refresh]');
    let days = 7, serial = 0, loading = false, lastLoad = 0, latest = null;
    const visible = () => !document.hidden && !root.closest('[hidden]');
    const text = (selector, value) => { root.querySelector(selector).textContent = value; };
    const selectDay = index => {
      const day = latest?.daily[index];
      if (!day) return;
      text('[data-usage-selection]', `${dayLabel(day.date)} · Browsers ${duration(day.browser_seconds)} · Android ${duration(day.phone_seconds)} · Total ${duration(seconds(day.browser_seconds) + seconds(day.phone_seconds))}`);
      root.querySelectorAll('[data-usage-day]').forEach(b => b.setAttribute('aria-pressed', String(Number(b.dataset.usageDay) === index)));
    };
    const render = data => {
      latest = data;
      const total = data.totals;
      text('[data-usage-total]', duration(total.seconds));
      text('[data-usage-browser]', duration(total.browser_seconds));
      text('[data-usage-phone]', duration(total.phone_seconds));
      text('[data-usage-count]', `${total.sessions} session${total.sessions === 1 ? '' : 's'} counted${data.partial ? ' · partial' : ''}`);
      text('[data-usage-range]', `${dayLabel(data.from)} – ${dayLabel(data.to)} · UTC`);
      const maxValue = Math.max(60, ...data.daily.map(d => seconds(d.browser_seconds) + seconds(d.phone_seconds)));
      const unit = maxValue >= 3600 ? 3600 : 60;
      const maxUnits = Math.ceil(maxValue / unit / 4) * 4;
      const maxSeconds = maxUnits * unit;
      root.querySelector('[data-usage-axis]').innerHTML = [4,3,2,1,0].map(t => `<span>${maxUnits * t / 4}${unit === 3600 ? 'h' : 'm'}</span>`).join('');
      const bars = root.querySelector('[data-usage-bars]');
      bars.style.setProperty('--days', data.daily.length);
      root.querySelector('.zaxms-usage-chart').classList.toggle('is-month', data.daily.length > 7);
      bars.innerHTML = data.daily.map((day,index) => {
        const browserTime = seconds(day.browser_seconds), phoneTime = seconds(day.phone_seconds), sum = browserTime + phoneTime;
        const label = `${dayLabel(day.date)}: browsers ${duration(browserTime)}, Android ${duration(phoneTime)}`;
        return `<button type="button" class="zaxms-usage-day" data-usage-day="${index}" aria-label="${esc(label)}" aria-pressed="false" title="${esc(label)}"><span class="zaxms-usage-column"><span class="zaxms-usage-stack" style="height:${sum / maxSeconds * 100}%"><i class="is-phone" style="height:${sum ? phoneTime / sum * 100 : 0}%"></i><i class="is-browser" style="height:${sum ? browserTime / sum * 100 : 0}%"></i></span></span><small>${esc(data.daily.length > 7 ? String(Number(day.date.slice(-2))) : dayLabel(day.date))}</small></button>`;
      }).join('');
      const notes = [];
      if (data.partial) notes.push(`Partial report: the most recent ${Number(data.row_limit).toLocaleString()} local session records are included. Use a shorter period.`);
      if (total.estimated_sessions) notes.push(`${total.estimated_sessions} running or expiry-based session${total.estimated_sessions === 1 ? ' is' : 's are'} estimated.`);
      if (total.unknown_sessions) notes.push(`${total.unknown_sessions} older stopped session${total.unknown_sessions === 1 ? ' has' : 's have'} no recorded end time and ${total.unknown_sessions === 1 ? 'is' : 'are'} excluded.`);
      if (!notes.length) notes.push(total.sessions ? 'Totals use recorded session starts and confirmed stop observations.' : 'No measurable session time in this period. Usage appears after a device is opened.');
      text('[data-usage-quality]', notes.join(' '));
      text('[data-usage-device-count]', data.device_count > 10 ? `Top 10 of ${data.device_count} devices` : `${data.device_count} device${data.device_count === 1 ? '' : 's'}`);
      root.querySelector('[data-usage-devices]').innerHTML = data.devices.length ? data.devices.map(device => `<article class="zaxms-usage-device"><span class="zaxms-usage-device-icon ${device.kind === 'phone' ? 'is-android' : ''}">${icon(device.kind)}</span><div><strong>${esc(device.name || 'Deleted device')}</strong><small>${device.kind === 'phone' ? 'Android phone' : 'Browser'} · ${Number(device.sessions)} session${device.sessions === 1 ? '' : 's'}${device.owner ? ` · ${esc(device.owner)}` : ''}</small></div><b>${duration(device.seconds)}</b></article>`).join('') : '<p class="zaxms-usage-empty">Your device breakdown will appear here once time is recorded.</p>';
      root.querySelector('[data-usage-table]').innerHTML = data.daily.map(day => `<tr><th scope="row">${esc(day.date)}</th><td>${duration(day.browser_seconds)}</td><td>${duration(day.phone_seconds)}</td><td>${duration(seconds(day.browser_seconds) + seconds(day.phone_seconds))}</td></tr>`).join('');
      text('[data-usage-updated]', `Updated ${new Intl.DateTimeFormat(undefined, {hour:'2-digit',minute:'2-digit'}).format(new Date(data.as_of))} · refreshes every minute while visible.`);
      selectDay(data.daily.length - 1);
      content.hidden = false;
    };
    const load = async (force = false) => {
      if (!visible() || (!force && (loading || Date.now() - lastLoad < 1000))) return;
      const requestId = ++serial;
      loading = true;
      refresh.disabled = true;
      status.classList.remove('is-error');
      status.textContent = 'Updating session time…';
      try {
        const path = root.dataset.scope === 'admin' ? '/admin/usage' : '/usage';
        const response = await fetch(ZAXMS_USAGE.apiBase.replace(/\/$/, '') + path + '?days=' + days, {credentials:'same-origin',headers:{'X-WP-Nonce':ZAXMS_USAGE.nonce},cache:'no-store'});
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Usage could not be loaded.');
        if (requestId !== serial) return;
        if (!Array.isArray(data.daily) || !Array.isArray(data.devices) || !data.totals) throw new Error('Usage returned an incomplete response.');
        render(data);
        status.textContent = '';
        lastLoad = Date.now();
      } catch (error) {
        if (requestId !== serial) return;
        status.textContent = error.message || 'Usage could not be loaded. Select Refresh to retry.';
        status.classList.add('is-error');
      } finally {
        if (requestId === serial) { loading = false; refresh.disabled = false; }
      }
    };
    root.addEventListener('click', event => {
      const period = event.target.closest('[data-usage-days]');
      if (period) {
        days = Number(period.dataset.usageDays) === 30 ? 30 : 7;
        root.querySelectorAll('[data-usage-days]').forEach(b => b.setAttribute('aria-pressed', String(Number(b.dataset.usageDays) === days)));
        load(true);
      }
      const day = event.target.closest('[data-usage-day]');
      if (day) selectDay(Number(day.dataset.usageDay));
    });
    refresh.addEventListener('click', () => load(true));
    document.addEventListener('zaxms:usage-refresh', () => load(true));
    document.addEventListener('visibilitychange', () => load());
    document.addEventListener('click', event => {
      if (event.target.closest('[data-nav="overview"], [data-admin-nav="overview"]')) setTimeout(() => load(true), 0);
    });
    setInterval(() => load(), 60000);
    load();
  });
}());
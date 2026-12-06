/* ZaxMS public website: help search, contact form, legal table-of-contents. Requires zx-core.js. */
(function () {
  'use strict';
  if (!window.ZX) return;
  const doc = document;
  const { toast } = ZX;

  /* help center search + topic filter */
  const search = doc.querySelector('[data-help-search]');
  const groups = Array.from(doc.querySelectorAll('[data-help-group]'));
  let topic = 'all';
  const strip = (el) => { el.querySelectorAll('mark.zx-hl').forEach((m) => m.replaceWith(doc.createTextNode(m.textContent))); el.normalize(); };
  const highlight = (el, q) => {
    if (!q) return;
    const walker = doc.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const nodes = []; while (walker.nextNode()) nodes.push(walker.currentNode);
    const re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
    nodes.forEach((n) => {
      if (!re.test(n.nodeValue)) return;
      const span = doc.createElement('span');
      span.innerHTML = n.nodeValue.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c])).replace(re, '<mark class="zx-hl">$1</mark>');
      n.replaceWith(...span.childNodes);
    });
  };
  const filterHelp = () => {
    const q = search ? search.value.trim().toLowerCase() : '';
    let any = false;
    groups.forEach((g) => {
      let visible = 0;
      g.querySelectorAll('[data-help-item]').forEach((item) => {
        strip(item);
        const match = (topic === 'all' || g.dataset.helpGroup === topic) && (!q || item.textContent.toLowerCase().includes(q));
        item.hidden = !match;
        if (match) { visible++; if (q) { highlight(item, q); item.open = true; } }
      });
      g.hidden = !visible;
      if (visible) { any = true; g.classList.add('is-in'); }
    });
    const empty = doc.querySelector('[data-help-empty]');
    if (empty) empty.hidden = any;
  };
  if (search) {
    let t; search.addEventListener('input', () => { clearTimeout(t); t = setTimeout(filterHelp, 120); });
    doc.querySelectorAll('[data-help-filter]').forEach((chip) => chip.addEventListener('click', () => {
      topic = chip.dataset.helpFilter;
      doc.querySelectorAll('[data-help-filter]').forEach((c) => c.classList.toggle('is-active', c === chip));
      filterHelp();
    }));
  }

  /* contact form */
  const form = doc.querySelector('[data-contact-form]');
  if (form && window.ZX_SITE) {
    const notice = form.querySelector('[data-contact-notice]');
    form.addEventListener('input', (e) => { const f = e.target.closest('.zx-field'); if (f) f.classList.remove('is-invalid'); });
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const bad = Array.from(form.querySelectorAll('input:not([name="website"]), textarea, select')).filter((i) => !i.checkValidity());
      if (bad.length) {
        bad.forEach((i) => { const f = i.closest('.zx-field'); if (f) f.classList.add('is-invalid'); });
        bad[0].focus();
        toast(bad[0].name === 'message' ? 'Please write a message of at least 10 characters.' : 'Please check the highlighted fields.', 'warning');
        return;
      }
      const btn = form.querySelector('[type="submit"]');
      const html = btn.innerHTML;
      btn.disabled = true; btn.innerHTML = '<i class="zx-spin"></i><span>Sending…</span>';
      try {
        const res = await ZX.request(ZX_SITE.apiBase.replace(/\/$/, '') + '/contact', { method: 'POST', headers: { 'X-ZaxMS-Nonce': ZX_SITE.nonce }, body: Object.fromEntries(new FormData(form).entries()) });
        notice.className = 'zx-alert is-success'; notice.textContent = res.message; notice.hidden = false;
        form.elements.message.value = '';
        toast(res.message, 'success');
      } catch (err) {
        notice.className = 'zx-alert is-error'; notice.textContent = err.message; notice.hidden = false;
      } finally { btn.disabled = false; btn.innerHTML = html; }
    });
  }

  /* legal pages: highlight the section in view */
  const toc = doc.querySelector('[data-toc]');
  if (toc && 'IntersectionObserver' in window) {
    const links = Array.from(toc.querySelectorAll('a'));
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        links.forEach((a) => a.classList.toggle('is-active', a.getAttribute('href') === '#' + en.target.id));
      });
    }, { rootMargin: '-30% 0px -60% 0px' });
    doc.querySelectorAll('.zx-legal-section[id]').forEach((s) => io.observe(s));
  }
})();

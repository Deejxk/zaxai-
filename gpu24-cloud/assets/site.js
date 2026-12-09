(function () {
  'use strict';
  var C = window.G24S || {};
  var d = document.documentElement;

  /* Light / dark, shared with the console. The phone status bar follows at once. */
  function applyTheme(t) {
    t = t === 'light' ? 'light' : 'dark';
    var color = t === 'light' ? '#f5f6fa' : '#000000';
    d.setAttribute('data-theme', t);
    d.style.backgroundColor = color;
    try { localStorage.setItem('g24_theme', t); } catch (e) {}
    var old = document.getElementById('g24-theme-color');
    var meta = document.createElement('meta');
    meta.name = 'theme-color'; meta.id = 'g24-theme-color'; meta.content = color;
    if (old) old.parentNode.replaceChild(meta, old); else document.head.appendChild(meta);
    var cs = document.getElementById('g24-color-scheme');
    if (cs) cs.setAttribute('content', t);
    var f = document.getElementById('g24-favicon');
    if (f) f.setAttribute('href', f.getAttribute('data-base') + t + '.svg?v=' + f.getAttribute('data-v'));
  }
  var themeBtn = document.getElementById('s-theme');
  if (themeBtn) themeBtn.addEventListener('click', function () { applyTheme(d.getAttribute('data-theme') === 'light' ? 'dark' : 'light'); });

  /* Nav */
  var nav = document.getElementById('s-nav');
  function onScroll() { if (nav) nav.classList.toggle('scrolled', window.scrollY > 8); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  var burger = document.getElementById('s-burger'), links = document.getElementById('s-links');
  var scrim = document.getElementById('s-scrim');
  function setMenu(open) {
    links.classList.toggle('open', open);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
    if (scrim) {
      if (open) { scrim.hidden = false; void scrim.offsetWidth; scrim.classList.add('open'); }
      else { scrim.classList.remove('open'); setTimeout(function () { if (!links.classList.contains('open')) scrim.hidden = true; }, 230); }
    }
  }
  if (burger && links) {
    burger.addEventListener('click', function () { setMenu(!links.classList.contains('open')); });
    links.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
    if (scrim) scrim.addEventListener('click', function () { setMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
    window.addEventListener('resize', function () { if (window.innerWidth > 980) setMenu(false); });
  }

  /* Reveal on scroll */
  var rise = document.querySelectorAll('.s-head, .s-shot, .s-cat, .s-steps li, .s-feats article, .s-about > *, .s-faq details, .s-contact a, .s-stats');
  if ('IntersectionObserver' in window && rise.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px' });
    rise.forEach(function (el, i) { el.classList.add('s-rise'); el.style.transitionDelay = (i % 4) * 60 + 'ms'; io.observe(el); });
  }

  /* Sign-in, registration and password forms */
  var form = document.getElementById('s-form');
  if (!form) return;
  var err = form.querySelector('.s-err'), ok = form.querySelector('.s-ok'), btn = form.querySelector('button[type="submit"]');
  var label = btn.textContent;
  Array.prototype.forEach.call(form.querySelectorAll('.s-eye'), function (b) {
    b.addEventListener('click', function () {
      var inp = b.parentNode.querySelector('input');
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      b.textContent = show ? 'Hide' : 'Show';
    });
  });
  function fail(msg) { if (ok) ok.hidden = true; err.textContent = msg; err.hidden = false; btn.disabled = false; btn.textContent = label; }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var kind = form.getAttribute('data-kind');
    var data = { redirect: C.redirect || '' };
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name) return;
      data[el.name] = el.type === 'checkbox' ? el.checked : el.value;
    });
    if (kind === 'reset') { data.key = C.key; data.login = C.login; }
    if (kind === 'login' && (!data.login || !data.password)) return fail('Enter your email and password.');
    if (kind === 'register' && !data.agree) return fail('Please accept the Terms and the Privacy Policy to continue.');
    err.hidden = true;
    btn.disabled = true; btn.textContent = 'Please wait…';
    fetch(C.rest + kind, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(data) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (!res.ok) return fail((res.j && res.j.message) || 'Something went wrong. Please try again.');
        if (res.j.redirect) { btn.textContent = 'Opening your console…'; window.location.href = res.j.redirect; return; }
        if (ok) { ok.textContent = res.j.message || 'Done.'; ok.hidden = false; }
        btn.disabled = false; btn.textContent = label;
      })
      .catch(function () { fail('Could not reach the server. Check your connection and try again.'); });
  });
})();

/* ZaxMS sign-in, registration and password recovery. Requires zx-core.js. */
(function () {
  'use strict';
  if (typeof ZAXMS_AUTH === 'undefined') return;
  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[c]));

  document.querySelectorAll('[data-zaxms-auth]').forEach((root) => {
    const notice = root.querySelector('[data-auth-notice]');
    const show = (message, type) => {
      notice.textContent = message;
      notice.className = 'zx-alert is-' + type;
      notice.hidden = false;
      notice.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    };

    root.querySelectorAll('[data-auth-form]').forEach((form) => {
      form.addEventListener('input', (e) => { const f = e.target.closest('.zx-field'); if (f) f.classList.remove('is-invalid'); });
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const bad = Array.from(form.querySelectorAll('input')).filter((i) => !i.checkValidity());
        if (bad.length) {
          bad.forEach((i) => { const f = i.closest('.zx-field'); if (f) f.classList.add('is-invalid'); });
          bad[0].focus();
          show(bad[0].name === 'terms' ? 'Please accept the Terms of Service and Privacy Policy to continue.' : (bad[0].validationMessage || 'Please check the highlighted field.'), 'error');
          return;
        }
        const payload = Object.fromEntries(new FormData(form).entries());
        if ('password_confirm' in payload && payload.password !== payload.password_confirm) {
          const f = form.elements.password_confirm.closest('.zx-field'); if (f) f.classList.add('is-invalid');
          show('The two passwords do not match.', 'error');
          form.elements.password_confirm.focus();
          return;
        }
        delete payload.password_confirm;
        delete payload.terms;
        payload.remember = Boolean(form.elements.remember && form.elements.remember.checked);

        const submit = form.querySelector('[type="submit"]');
        const original = submit.innerHTML;
        submit.disabled = true;
        submit.innerHTML = '<i class="zx-spin"></i><span>Working securely…</span>';
        notice.hidden = true;
        try {
          const response = await fetch(ZAXMS_AUTH.apiBase.replace(/\/$/, '') + '/' + form.dataset.action, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-ZaxMS-Nonce': ZAXMS_AUTH.nonce },
            body: JSON.stringify(payload)
          });
          const data = await response.json().catch(() => ({}));
          if (!response.ok) throw new Error(data.message || 'The request could not be completed.');
          show(data.message || 'Done.', 'success');
          if (data.redirect) {
            submit.innerHTML = '<i class="zx-spin"></i><span>' + esc(form.dataset.action === 'reset' ? 'Opening sign in…' : 'Opening your dashboard…') + '</span>';
            setTimeout(() => window.location.replace(data.redirect), 650);
          } else if (form.dataset.action === 'forgot') {
            form.querySelectorAll('input, button').forEach((c) => { c.disabled = true; });
            submit.innerHTML = '<span>Check your inbox</span>';
          }
        } catch (error) {
          show(error.message, 'error');
          submit.disabled = false;
          submit.innerHTML = original;
        }
      });
    });
  });
}());

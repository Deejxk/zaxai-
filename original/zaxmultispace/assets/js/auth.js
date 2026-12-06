(function () {
  'use strict';
  if (typeof ZAXMS_AUTH === 'undefined') return;

  document.querySelectorAll('[data-zaxms-auth]').forEach((root) => {
    const notice = root.querySelector('[data-auth-notice]');
    const showNotice = (message, type) => {
      notice.textContent = message;
      notice.className = 'zaxms-auth-notice is-' + type;
      notice.hidden = false;
      notice.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    };

    root.addEventListener('click', (event) => {
      const toggle = event.target.closest('[data-toggle-password]');
      if (!toggle) return;
      const input = toggle.parentElement.querySelector('input');
      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      toggle.textContent = showing ? 'Show' : 'Hide';
      toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });

    root.querySelectorAll('[data-auth-form]').forEach((form) => {
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const payload = Object.fromEntries(new FormData(form).entries());
        if ('password_confirm' in payload && payload.password !== payload.password_confirm) {
          showNotice('The passwords do not match.', 'error');
          form.elements.password_confirm.focus();
          return;
        }
        delete payload.password_confirm;
        delete payload.terms;
        payload.remember = Boolean(form.elements.remember && form.elements.remember.checked);

        const submit = form.querySelector('[type="submit"]');
        const original = submit.innerHTML;
        submit.disabled = true;
        submit.classList.add('is-loading');
        submit.innerHTML = '<span>Working securely…</span><b>•••</b>';
        notice.hidden = true;
        try {
          const response = await fetch(ZAXMS_AUTH.apiBase.replace(/\/$/, '') + '/' + form.dataset.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-ZaxMS-Nonce': ZAXMS_AUTH.nonce },
            body: JSON.stringify(payload)
          });
          const data = await response.json().catch(() => ({}));
          if (!response.ok) throw new Error(data.message || 'The request could not be completed.');
          showNotice(data.message || 'Done.', 'success');
          if (data.redirect) {
            setTimeout(() => window.location.replace(data.redirect), 650);
          } else if (form.dataset.action === 'forgot') {
            form.querySelectorAll('input, button').forEach((control) => { control.disabled = true; });
          }
        } catch (error) {
          showNotice(error.message, 'error');
          submit.disabled = false;
          submit.classList.remove('is-loading');
          submit.innerHTML = original;
        }
      });
    });
  });
}());
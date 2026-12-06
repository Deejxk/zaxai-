(function () {
  'use strict';
  const root = document.querySelector('[data-geelark-settings]');
  if (!root || typeof ZAXMS_ADMIN === 'undefined') return;
  const form = root.querySelector('form');
  const status = root.querySelector('[data-geelark-status]');
  const save = root.querySelector('[data-geelark-save]');
  const test = root.querySelector('[data-geelark-test]');
  const request = async (path = '', method = 'GET', body) => {
    const response = await fetch(ZAXMS_ADMIN.apiBase.replace(/\/$/, '') + '/admin/geelark' + path, {
      method, credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': ZAXMS_ADMIN.nonce },
      body: body ? JSON.stringify(body) : undefined
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Phone connection request failed.');
    return data;
  };
  const apply = (data) => {
    ['region', 'android', 'max_sessions', 'session_minutes'].forEach(key => { form.elements[key].value = data[key]; });
    form.elements.enabled.checked = Boolean(data.enabled);
    form.elements.token.value = '';
    root.querySelector('[data-geelark-token-note]').textContent = data.token_set
      ? 'Token stored securely. Leave blank to keep it. No API credential is returned to this page.'
      : 'Generate a Bearer token in GeeLark → GeeHub. The token will be verified without starting a phone.';
    status.textContent = data.token_set ? (data.enabled ? 'GeeLark connected · administrator pilot enabled' : 'GeeLark connected · phone launches disabled') : 'GeeLark not connected yet';
    test.disabled = !data.token_set;
  };
  form.addEventListener('submit', async event => {
    event.preventDefault();
    save.disabled = test.disabled = true;
    status.textContent = 'Verifying and saving the phone connection…';
    const body = Object.fromEntries(new FormData(form).entries());
    body.enabled = form.elements.enabled.checked;
    try { apply(await request('', 'PUT', body)); }
    catch (error) { status.textContent = error.message; }
    finally { form.elements.token.value = ''; save.disabled = false; test.disabled = false; }
  });
  test.addEventListener('click', async () => {
    test.disabled = true;
    status.textContent = 'Checking the GeeLark API without starting a phone…';
    try { status.textContent = (await request('/test', 'POST', {})).message; }
    catch (error) { status.textContent = error.message; }
    finally { test.disabled = false; }
  });
  request().then(apply).catch(error => { status.textContent = error.message; });
  const brand = root.querySelector('[data-geelark-brand]');
  const brandStatus = root.querySelector('[data-geelark-brand-status]');
  brand.addEventListener('click', async () => {
    brand.disabled = true;
    brandStatus.textContent = 'Applying official ZaxMS branding. No subscription changes will be made…';
    try { brandStatus.textContent = (await request('/branding', 'POST', {})).message; }
    catch (error) { brandStatus.textContent = error.message; }
    finally { brand.disabled = false; }
  });
}());
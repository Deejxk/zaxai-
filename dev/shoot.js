// Usage: node shoot.js <outdir> <prefix> [pages...]  — logs in as admin and screenshots pages at desktop + mobile.
const { chromium } = require('playwright');
const [outdir, prefix, ...pages] = process.argv.slice(2);
const BASE = process.env.BASE || 'http://localhost:8890';
(async () => {
  const browser = await chromium.launch();
  for (const [name, vp] of [['desk', { width: 1440, height: 900 }], ['mob', { width: 390, height: 844 }]]) {
    const ctx = await browser.newContext({ viewport: vp, colorScheme: process.env.SCHEME || 'light' });
    if (process.env.SPLASH !== '1') await ctx.addInitScript(() => { try { sessionStorage.setItem('zx-splash-seen', '1'); } catch (e) {} });
    const page = await ctx.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push('pageerror: ' + e.message));
    page.on('console', m => { if (m.type() === 'error') errors.push('console: ' + m.text()); });
    if (process.env.LOGIN !== '0') {
      await page.goto(BASE + '/?devlogin=' + (process.env.WPUSER || 'admin'));
    }
    for (const p of pages) {
      await page.goto(BASE + p, { waitUntil: 'networkidle' });
      await page.waitForTimeout(900);
      const safe = p.replace(/[^a-z0-9]+/gi, '_');
      await page.screenshot({ path: `${outdir}/${prefix}-${name}${safe}.png`, fullPage: process.env.FULL === '1' });
    }
    if (errors.length) console.log(name, errors.join('\n'));
    await ctx.close();
  }
  await browser.close();
})();

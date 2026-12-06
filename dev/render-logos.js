// Renders the logo concept sheet and PNG app icons for every mark.
const { chromium } = require('playwright');
const fs = require('fs');
const dir = '/home/user/zaxai-/plugin/zaxmultispace/app/assets/logos';
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
  await p.goto('file:///home/user/zaxai-/logos/logo-concepts.html');
  await p.screenshot({ path: '/home/user/zaxai-/logos/logo-concepts.png', fullPage: true });
  const icon = await b.newPage({ deviceScaleFactor: 1 });
  for (const k of Object.keys(JSON.parse(fs.readFileSync(dir + '/logos.json')))) {
    const svg = fs.readFileSync(`${dir}/mark-${k}.svg`, 'utf8');
    for (const [size, pad, bg, name] of [[192, 0, null, '192'], [512, 0, null, '512'], [180, 0, '#0B0F1E', 'apple'], [512, 80, '#0B0F1E', 'maskable']]) {
      await icon.setViewportSize({ width: size, height: size });
      await icon.setContent(`<html><body style="margin:0;background:${bg || 'transparent'};display:grid;place-items:center;width:${size}px;height:${size}px">${svg.replace('<svg ', `<svg width="${size - pad * 2}" height="${size - pad * 2}" `)}</body></html>`);
      await icon.screenshot({ path: `${dir}/icon-${k}-${name}.png`, omitBackground: !bg });
    }
  }
  await b.close();
})();

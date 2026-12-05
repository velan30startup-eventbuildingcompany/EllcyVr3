const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const base = process.argv[2] || 'http://127.0.0.1:8775';

(async () => {
  const sitemap = await (await fetch(base + '/sitemap.xml')).text();
  const services = [...sitemap.matchAll(/<loc>([^<]+)<\/loc>/g)]
    .map((match) => new URL(match[1]).pathname)
    .filter(path => path === '/services' || path.startsWith('/services/'));
  assert.ok(services.length >= 25, 'Expected the service and category sitemap routes');
  const additional = ['/services?type=dj', '/services?type=musical-band', '/category?type=wedding'];
  await Promise.all([...services, ...additional].map(async path => {
    const response = await fetch(base + path);
    assert.equal(response.status, 200, path);
    const html = await response.text();
    assert.doesNotMatch(html, /class="category-seo"|Plan your Chennai celebration|"@type"\s*:\s*"FAQPage"/i, path);
    assert.match(html, /<title>[^<]+<\/title>/i, path);
    assert.match(html, /rel="canonical"/i, path);
    assert.match(html, /<meta\s+name="description"/i, path);
  }));

  const browser = await chromium.launch({
    ...(process.env.ELLCY_CHROMIUM ? { executablePath: process.env.ELLCY_CHROMIUM } : {}),
  });
  try {
    const paths = ['/', '/services', '/services/category/dj/', '/category?type=wedding',
      '/services/category/musical-band/', '/services/dj/', '/services/stage-decoration/', '/cart'];
    for (const width of [320, 390, 768, 1440]) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      for (const path of paths) {
        const response = await page.goto(base + path, { waitUntil: 'domcontentloaded' });
        assert.equal(response.status(), 200, path);
        const measurements = await page.evaluate(() => {
          const header = [...document.querySelectorAll('header[role="banner"], header')].find(el =>
            el.getClientRects().length && !el.closest('main'));
          return {
            viewport: document.documentElement.clientWidth,
            scroll: document.documentElement.scrollWidth,
            header: header?.getBoundingClientRect().toJSON(),
          };
        });
        const label = `${path} at ${width}px`;
        assert.ok(measurements.scroll <= measurements.viewport, label + ' overflows horizontally');
        assert.ok(measurements.header && measurements.header.width > 0 &&
          measurements.header.left >= -1 && measurements.header.right <= width + 1, label + ' header is out of bounds');
      }
      await page.close();
    }
    console.log(`PASS: ${services.length + additional.length} service/category URLs without panel or FAQ schema; ${paths.length * 4} responsive header checks.`);
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });

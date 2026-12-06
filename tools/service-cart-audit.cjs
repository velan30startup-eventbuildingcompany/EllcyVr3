const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const base = process.argv[2] || 'http://127.0.0.1:8775';
const row = ':is(.bnc-cta-row,.sd-dsk-ctas,.sd-cta-row,.snk-cta-row,.cm-cta-row,.cm-desktop-ctas,.desc-cta-row)';
const breakfast = '/services/catering-boys/boys/breakfast/banana/';
const lunch = '/services/catering-boys/boys/lunch/banana/';
const representative = [breakfast, lunch, '/services/dj/', '/services/bouncers/',
  '/services/real-flowers/reception/', '/services/photography/pre-wedding/raj-photography/',
  '/services/flower-rangoli/3x3-feet/', '/services/make-over/bridal/gold/',
  '/services/music-performers/chenda-melam/', '/services/entertainment-activities/',
  '/services/stage-decoration/', '/services/light-decoration/'];

function templates(folder) {
  return fs.readdirSync(folder, { withFileTypes: true }).flatMap(entry => {
    const name = path.posix.join(folder, entry.name);
    if (entry.isDirectory()) return templates(name);
    if (!entry.name.endsWith('.html')) return [];
    const html = fs.readFileSync(name, 'utf8');
    return /\b(?:bnc-cta-row|sd-dsk-ctas|sd-cta-row|snk-cta-row|cm-cta-row|cm-desktop-ctas|desc-cta-row)\b/.test(html)
      ? ['/' + name.replace(/index\.html$/, '')] : [];
  });
}

async function layout(page) {
  return page.locator(row).evaluateAll(rows => rows.flatMap(container => {
    const buttons = [...container.querySelectorAll(':scope > button, :scope > a')].filter(el => el.getClientRects().length);
    const outer = container.getBoundingClientRect();
    return buttons.flatMap((el, i) => {
      const rect = el.getBoundingClientRect();
      const range = document.createRange();
      range.selectNodeContents(el);
      const text = range.getBoundingClientRect();
      const label = el.textContent.trim();
      const issues = [];
      if (rect.left < Math.max(-2, outer.left - 2) || rect.right > Math.min(innerWidth + 2, outer.right + 2)) issues.push('outside row');
      if (text.left < rect.left - 3 || text.right > rect.right + 3) issues.push('label outside button');
      if (buttons.slice(i + 1).some(next => {
        const b = next.getBoundingClientRect();
        return Math.min(rect.right, b.right) - Math.max(rect.left, b.left) > 3 &&
          Math.min(rect.bottom, b.bottom) - Math.max(rect.top, b.top) > 3;
      })) issues.push('overlapping button');
      return issues.map(issue => `${label}: ${issue}`);
    });
  }));
}

async function catering(page, route, prefix, expected) {
  await page.goto(base + route, { waitUntil: 'domcontentloaded' });
  const add = page.locator('#' + prefix + 'Book');
  await add.click();
  await page.locator('#' + prefix + 'CateringStatus').waitFor();
  await page.locator('#' + prefix + 'GuestCount').selectOption('250');
  await page.locator('#' + prefix + 'DishCount').selectOption('0-10');
  await page.waitForFunction(prefix => document.getElementById(prefix + 'StaffReadout')?.dataset.workers === '13', prefix);
  const amount = 13 * Number(await page.locator('body').getAttribute('data-rate'));
  assert.ok((await page.locator('#' + prefix + 'Total').innerText()).includes(amount.toLocaleString('en-IN')));
  await add.click();
  assert.equal(await layout(page).then(issues => issues.join('; ')), '', route);
  const items = await page.evaluate(() => window.EllcyCart.getItems());
  assert.equal(items.length, expected);
  assert.equal(items.at(-1).price, amount);
  assert.match(items.at(-1).package, /250 guests.*13 staff/);
  await add.click();
  assert.equal(await page.evaluate(() => window.EllcyCart.count()), expected, 'Duplicate click changed cart');
  return amount;
}

(async () => {
  const browser = await chromium.launch({
    ...(process.env.ELLCY_CHROMIUM ? { executablePath: process.env.ELLCY_CHROMIUM } : {}),
  });
  try {
    const page = await browser.newPage({ viewport: { width: 1345, height: 850 } });
    const breakfastTotal = await catering(page, breakfast, 'd', 1);
    let releaseCalculation;
    const holdCalculation = new Promise(resolve => { releaseCalculation = resolve; });
    await page.route('**/api/catering-staff?*guest_count=300*', async route => {
      await holdCalculation;
      await route.continue();
    });
    await page.locator('#dGuestCount').selectOption('300');
    try {
      await page.locator('#dBook').click();
      assert.equal(await page.evaluate(() => window.EllcyCart.count()), 1, 'A pending quote was added to the cart');
    } finally {
      releaseCalculation();
    }
    await page.setViewportSize({ width: 390, height: 844 });
    const lunchTotal = await catering(page, lunch, 'm', 2);
    await page.goto(base + '/cart');
    assert.equal(await page.locator('.cart-item').count(), 2);
    assert.ok((await page.locator('#cartTotal').innerText()).includes((breakfastTotal + lunchTotal).toLocaleString('en-IN')));
    await page.locator('.cart-item-remove').first().click();
    assert.equal(await page.locator('.cart-item').count(), 1);
    await page.close();

    const routes = [...new Set(process.argv.includes('--all')
      ? [...representative, ...templates('services')] : representative)];
    const problems = [];
    const observed = new Set();
    let checked = 0, addRuns = 0;
    const workers = Array.from({ length: 4 }, async () => {
      const page = await browser.newPage();
      await page.route('**/*', route => {
        const url = new URL(route.request().url());
        // The broad layout sweep runs on the bundled catalogue. The
        // dedicated catering flow above uses the real calculator endpoint.
        if (url.pathname === '/api/services') return route.fulfill({ json: { services: [] } });
        if (url.pathname.startsWith('/api/services/')) return route.fulfill({ json: { service: null } });
        return ['image', 'media'].includes(route.request().resourceType()) ? route.abort() : route.continue();
      });
      for (let route; (route = routes.shift());) {
        try {
          await page.setViewportSize({ width: 850, height: 900 });
          const response = await page.goto(base + route, { waitUntil: 'domcontentloaded', timeout: 20000 });
          if (response.status() !== 200) { problems.push(`${route}: HTTP ${response.status()}`); continue; }
          await page.evaluate(() => localStorage.removeItem('ellcy_cart'));
          const add = page.getByRole('button', { name: /add to cart/i }).first();
          if (await add.isVisible() && !route.includes('/catering-boys/')) {
            await add.click({ timeout: 2500 });
            if (await page.evaluate(() => window.EllcyCart?.count() > 0)) addRuns++;
          }
          for (const width of [390, 850, 1345]) {
            await page.setViewportSize({ width, height: 900 });
            for (const issue of await layout(page)) problems.push(`${route} @ ${width}: ${issue}`);
            checked++;
          }
          observed.add(new URL(page.url()).pathname);
        } catch (error) { problems.push(`${route}: ${error.message.split('\n')[0]}`); }
      }
      await page.close();
    });
    await Promise.all(workers);
    console.log(`Catering cart flow passed. ${observed.size} unique routes, ${checked} layout checks, ${addRuns} other successful local-cart actions.`);
    if (problems.length) { console.error(problems.join('\n')); process.exitCode = 1; }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });

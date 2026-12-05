const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const base = process.argv[2] || 'http://127.0.0.1:8775';

(async () => {
  const browser = await chromium.launch({
    ...(process.env.ELLCY_CHROMIUM ? { executablePath: process.env.ELLCY_CHROMIUM } : {}),
  });
  try {
    const context = await browser.newContext({ timezoneId: 'America/Los_Angeles' });
    const page = await context.newPage();
    for (const width of [320, 390, 768, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      const response = await page.goto(base + '/');
      assert.equal(response.status(), 200);
      assert.match(await page.title(), /Wedding & Event Services in Chennai/i);
      assert.equal(await page.locator('main h1').count(), 1);
      assert.equal(await page.locator('head link[rel="canonical"]').getAttribute('href'), base + '/');
      assert.equal(await page.locator('.ellcy-seo-visual img').count(), 0);
      const panel = page.locator('.ellcy-seo-visual :is(video, iframe)');
      assert.equal(await panel.count(), 1);
      if (await panel.evaluate(el => el.tagName === 'IFRAME')) {
        assert.match(await panel.getAttribute('src'), /^https:\/\/www\.youtube-nocookie\.com\/embed\/[\w-]{11}\?playsinline=1$/);
        assert.ok(await panel.getAttribute('title'));
        assert.equal(await page.locator('.ellcy-intro-credit a').last().isVisible(), true);
      }
      const bounds = await panel.boundingBox();
      assert.ok(bounds.x >= 0 && bounds.x + bounds.width <= width + 1, `Intro panel at ${width}px`);
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      if (base.startsWith('https:')) {
        const headers = response.headers();
        for (const key of ['strict-transport-security', 'content-security-policy', 'x-content-type-options', 'referrer-policy']) {
          assert.ok(headers[key], key);
        }
        assert.equal(headers['x-frame-options'], 'DENY');
        assert.match(headers['content-security-policy'], /frame-ancestors 'none'/);
      }
    }
    for (const type of ['stage-decoration', 'light-decoration']) {
      await page.goto(`${base}/services/${type}/`);
      const date = page.locator('input[name="event_date"]');
      const result = await date.evaluate(el => {
        const beforeMidnight = window.EllcyBookingDate.minimumDate(new Date('2026-12-04T18:29:00Z'));
        const afterMidnight = window.EllcyBookingDate.minimumDate(new Date('2026-12-04T18:31:00Z'));
        const minimum = el.min;
        const previous = new Date(minimum + 'T00:00:00Z');
        previous.setUTCDate(previous.getUTCDate() - 1);
        el.value = previous.toISOString().slice(0, 10);
        el.dispatchEvent(new Event('change'));
        const earlyRejected = !el.validity.valid;
        el.value = minimum;
        el.dispatchEvent(new Event('change'));
        return { beforeMidnight, afterMidnight, earlyRejected, minimumAccepted: el.validity.valid };
      });
      assert.deepEqual(result, { beforeMidnight: '2026-12-11', afterMidnight: '2026-12-12', earlyRejected: true, minimumAccepted: true }, type);
    }
    if (process.argv.includes('--local-checkout-fixture')) {
      assert.equal(new URL(base).hostname, '127.0.0.1');
      await page.goto(base + '/booking');
      const minimum = await page.locator('#bkDate').getAttribute('min');
      assert.equal(minimum, await page.evaluate(() => window.EllcyBookingDate.minimumDate()));
      const dateLabel = new Date(minimum + 'T00:00:00').toLocaleDateString('en-IN', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
      });
      assert.ok(await page.getByRole('button', { name: dateLabel, exact: true }).isEnabled());
      console.log('PASS: signed-in local fixture shows the earliest bookable day in the custom calendar.');
    }
    console.log('PASS: responsive homepage, no old hero photo, homepage SEO, and seven-day India-time date boundary on both decoration forms.');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });

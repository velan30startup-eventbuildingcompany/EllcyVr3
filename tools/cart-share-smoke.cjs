const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const base = process.argv[2] || 'http://127.0.0.1:8775';

(async () => {
  const browser = await chromium.launch({
    ...(process.env.ELLCY_CHROMIUM ? { executablePath: process.env.ELLCY_CHROMIUM } : {}),
  });
  try {
    const sender = await browser.newPage({ viewport: { width: 320, height: 720 } });
    await sender.addInitScript(() => {
      Object.defineProperty(navigator, 'share', { value: undefined });
      Object.defineProperty(navigator, 'clipboard', { value: { writeText: () => Promise.reject(new Error('Clipboard unavailable')) } });
    });
    await sender.goto(base);
    await sender.locator('#servicesContainer .service-card h3').first().waitFor();
    const share = sender.getByRole('button', { name: 'Share cart', exact: true });
    assert.equal(await share.count(), 0, 'Sharing must not appear on the homepage');
    await sender.goto(base + '/cart');
    await share.click();
    assert.match(await sender.getByRole('dialog').innerText(), /Add a service/);
    await sender.getByRole('button', { name: 'Close', exact: true }).click();
    await sender.evaluate(() => localStorage.setItem('ellcy_cart', JSON.stringify([
      { title: 'Wedding DJ', package: 'Silver', slot: 'Evening', price: 9999, phone: 'private-example' },
    ])));
    await share.click();
    const url = await sender.getByRole('textbox', { name: 'Cart link or summary' }).inputValue();
    assert.ok(url.startsWith(base + '/cart#shared-cart='));
    assert.doesNotMatch(url, /9999|private-example/);
    const receiver = await browser.newPage({ viewport: { width: 390, height: 844 } });
    await receiver.goto(url);
    assert.match(await receiver.getByRole('dialog', { name: 'Shared ELLCY cart' }).innerText(), /Wedding DJ · Silver · Evening/);
    assert.equal(await receiver.evaluate(() => localStorage.getItem('ellcy_cart')), null);

    for (const width of [320, 768, 1440]) {
      await receiver.setViewportSize({ width, height: 900 });
      await receiver.goto(base + '/services');
      const categoryTitle = receiver.locator('.all-services-grid .card-title', { hasText: 'Decoration' }).first();
      await categoryTitle.waitFor();
      assert.equal(await categoryTitle.evaluate(el => getComputedStyle(el).textAlign), 'center');
      assert.equal(await categoryTitle.evaluate(el => getComputedStyle(el.parentElement).justifyContent), 'center');
      for (const path of ['/blog', '/blog/complete-wedding-event-planning-chennai']) {
        await receiver.goto(base + path);
        const link = receiver.getByRole('banner').getByRole('link', { name: 'Explore Services' });
        assert.ok(await link.isVisible());
        const box = await link.boundingBox();
        assert.ok(box.x + box.width / 2 > width / 2 && box.x + box.width <= width, `${path} at ${width}px: ${JSON.stringify(box)}`);
        assert.equal(await receiver.locator('.blog-hero img').count(), 0);
        assert.equal(await receiver.getByRole('button', { name: 'Share cart', exact: true }).count(), 0);
        assert.equal(await receiver.evaluate(() => document.documentElement.scrollWidth), width);
      }
    }
    await receiver.goto(base + '/services/dj/');
    assert.equal(await receiver.getByRole('button', { name: 'Share cart', exact: true }).count(), 0);

    let protectedForm = false;
    await receiver.route('**/request-for-call', async route => {
      if (route.request().method() !== 'POST') return route.continue();
      protectedForm = /name="csrf_token"\r?\n\r?\n[^\r\n]+/.test(route.request().postData() || '');
      await route.fulfill({ json: { success: true } });
    });
    await receiver.goto(base + '/request-for-call');
    await receiver.locator('#rfcPhone').fill('9876543210');
    await receiver.locator('#rfcService').selectOption({ index: 1 });
    await receiver.locator('#rfcSubmitBtn').click();
    await receiver.locator('#rfcSuccess.show').waitFor();
    assert.ok(protectedForm, 'The callback must carry a server-issued CSRF token');
    console.log('PASS: cart-only sharing across sessions; centered cards; text-only blog hero and aligned header at 320, 768 and 1440 px; callback token (mocked POST).');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });

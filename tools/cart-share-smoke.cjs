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
    const share = sender.getByRole('button', { name: 'Share cart', exact: true });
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
    console.log('PASS: empty cart, copy fallback, read-only share across sessions, and callback token/success UI (mocked POST).');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });

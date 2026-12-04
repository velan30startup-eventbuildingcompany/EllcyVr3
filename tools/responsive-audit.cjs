const { chromium } = require('playwright');

const base = process.argv[2] || 'https://ellcy-vr2.vercel.app';
const paths = [
  '/',
  '/services',
  '/services/category/dj/',
  '/services/category/decoration/',
  '/services/category/photography/',
  '/services/photography/',
  '/services/dj/',
  '/services/stage-decoration/',
  '/services/real-flowers/',
  '/blog',
  '/blog/complete-wedding-event-planning-chennai',
  '/booking',
  '/cart',
  '/request-for-call',
];
const allViewports = [
  { name: 'small-mobile', width: 320, height: 720 },
  { name: 'mobile', width: 390, height: 844 },
  { name: 'tablet', width: 768, height: 1024 },
  { name: 'desktop', width: 1440, height: 1000 },
];
const viewports = process.argv.includes('--mobile-only') ? [allViewports[1]] : allViewports;

(async () => {
  const browser = await chromium.launch({
    headless: true,
    ...(process.env.ELLCY_CHROMIUM ? { executablePath: process.env.ELLCY_CHROMIUM } : {}),
  });
  const findings = [];
  for (const viewport of viewports) {
    const context = await browser.newContext({ viewport });
    for (const path of paths) {
      const page = await context.newPage();
      const consoleErrors = [];
      const failedRequests = [];
      const badResponses = [];
      page.on('console', message => {
        if (message.type() === 'error') consoleErrors.push(message.text());
      });
      page.on('requestfailed', request => {
        failedRequests.push(`${request.method()} ${request.url()} ${request.failure()?.errorText || ''}`);
      });
      page.on('response', response => {
        if (response.status() >= 400) badResponses.push(`${response.status()} ${response.request().method()} ${new URL(response.url()).pathname}`);
      });
      let status = 0;
      let error = '';
      try {
        const response = await page.goto(base + path, { waitUntil: 'domcontentloaded', timeout: 30000 });
        status = response?.status() || 0;
        await page.waitForTimeout(1200);
      } catch (exception) {
        error = exception.message;
      }
      const metrics = await page.evaluate(() => ({
        innerWidth: window.innerWidth,
        scrollWidth: document.documentElement.scrollWidth,
        h1Count: document.querySelectorAll('h1').length,
        visibleH1Count: [...document.querySelectorAll('h1')].filter(el => {
          const style = getComputedStyle(el);
          return style.display !== 'none' && style.visibility !== 'hidden' && el.getClientRects().length > 0;
        }).length,
        brokenImages: [...document.images].filter(img => img.complete && img.naturalWidth === 0).map(img => img.currentSrc || img.src),
        title: document.title,
      })).catch(() => ({ innerWidth: 0, scrollWidth: 0, h1Count: 0, visibleH1Count: 0, brokenImages: [], title: '' }));
      const relevantConsoleErrors = consoleErrors.filter(value => !/favicon|third-party cookie/i.test(value));
      findings.push({ viewport: viewport.name, path, status, error, ...metrics, consoleErrors: relevantConsoleErrors, failedRequests, badResponses });
      await page.close();
    }
    await context.close();
  }
  await browser.close();
  process.stdout.write(JSON.stringify(findings, null, 2));
})().catch(error => {
  process.stderr.write(error.stack || String(error));
  process.exit(1);
});

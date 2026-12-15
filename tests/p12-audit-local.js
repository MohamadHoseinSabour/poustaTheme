/* Read-only local storefront audit. Outputs only public views and aggregate timings. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const base = 'http://localhost/wp5';
const out = 'C:/Users/mmhhs/.codex/pousta-p12-audit';
fs.mkdirSync(out, { recursive: true });
const views = [
  ['home', '/'], ['shop', '/?page_id=8'], ['product', '/?p=56'], ['variable-product', '/?p=34'],
  ['cart-empty', '/?page_id=9'], ['checkout-guest', '/?page_id=10'], ['account-guest', '/?page_id=11'],
  ['magazine', '/?pousta_journal=1'], ['article', '/?p=62'], ['about-contact', '/?page_id=773'],
  ['category', '/?product_cat=moisturizers'], ['brand', '/?product_brand=pousta-demo-brand-1'],
  ['search-empty', '/?s=pousta-no-such-item-1234'], ['not-found', '/pousta-audit-not-a-real-page/'],
];

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const report = { pages: [], screenshots: [], boundary: [], offline: null };
  try {
    for (const width of [390, 1280]) {
      for (const [name, route] of views.filter(([view]) => !process.env.POUSTA_AUDIT_VIEW || view === process.env.POUSTA_AUDIT_VIEW)) {
        const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
        const page = await context.newPage();
        const cdp = await context.newCDPSession(page);
        await cdp.send('Network.enable');
        await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
        let encoded = 0;
        cdp.on('Network.loadingFinished', (event) => { encoded += event.encodedDataLength || 0; });
        await page.addInitScript(() => {
          window.__poustaAudit = { lcp: null, cls: 0 };
          try { new PerformanceObserver((list) => { const entries = list.getEntries(); if (entries.length) window.__poustaAudit.lcp = entries[entries.length - 1].startTime; }).observe({ type: 'largest-contentful-paint', buffered: true }); } catch (_) {}
          try { new PerformanceObserver((list) => { for (const entry of list.getEntries()) if (!entry.hadRecentInput) window.__poustaAudit.cls += entry.value; }).observe({ type: 'layout-shift', buffered: true }); } catch (_) {}
        });
        const requests = []; const failures = []; const errors = [];
        page.on('request', (request) => { const url = new URL(request.url()); if (url.protocol.startsWith('http')) requests.push({ type: request.resourceType(), host: url.host, path: url.pathname }); });
        page.on('requestfailed', (request) => { const url = new URL(request.url()); failures.push({ host: url.host, path: url.pathname, error: request.failure()?.errorText }); });
        page.on('pageerror', (error) => errors.push(error.message));
        try {
          const response = await page.goto(base + route, { waitUntil: 'domcontentloaded', timeout: 30000 });
          await page.waitForLoadState('networkidle', { timeout: 12000 }).catch(() => {});
          await page.evaluate(async () => { await document.fonts.ready; await Promise.all([...document.images].filter((image) => image.loading !== 'lazy').map((image) => image.decode().catch(() => {}))); });
          await page.waitForTimeout(300);
          const metrics = await page.evaluate(() => ({ title: document.title, direction: document.documentElement.dir, overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth, documentWidth: document.documentElement.scrollWidth, height: document.documentElement.scrollHeight, lcpMs: window.__poustaAudit.lcp, cls: window.__poustaAudit.cls, fonts: [...document.fonts].filter((font) => font.status === 'loaded').map((font) => font.family), heading: document.querySelector('h1')?.innerText || '' }));
          const timing = response?.request().timing();
          const main = `${width}-${name}.png`;
          await page.screenshot({ path: path.join(out, main) });
          report.screenshots.push(main);
          if (name === 'home') {
            for (const id of ['categories', 'best-sellers', 'seasonal-collection', 'magazine', 'skin-quiz', 'routine-builder', 'faq']) {
              const section = page.locator(`#${id}`);
              if (await section.count() && await section.isVisible()) {
                await section.scrollIntoViewIfNeeded();
                const file = `${width}-home-${id}.png`;
                await page.screenshot({ path: path.join(out, file) }); report.screenshots.push(file);
              }
            }
            const opener = width === 390 ? page.locator('.bottom-routine') : page.locator('#routine-builder [data-drawer="pousta-routine"]');
            if (await opener.count() && await opener.isVisible()) {
              await opener.click();
              const drawer = page.locator('#pousta-routine');
              await drawer.locator('button[type="submit"]').click();
              await drawer.getByText('روتین صبح', { exact: true }).waitFor({ timeout: 15000 });
              const file = `${width}-routine.png`; await page.screenshot({ path: path.join(out, file) }); report.screenshots.push(file);
              await page.keyboard.press('Escape');
              metrics.routineFocusRestored = await opener.evaluate((element) => document.activeElement === element);
            }
            for (const [drawerName, selector] of [['wishlist', '[data-drawer="pousta-wishlist"]'], ['minicart', '[data-drawer="pousta-cart"]']]) {
              const candidate = page.locator(selector).filter({ visible: true }).first();
              if (await candidate.count()) {
                await candidate.click(); const file = `${width}-${drawerName}.png`; await page.screenshot({ path: path.join(out, file) }); report.screenshots.push(file); await page.keyboard.press('Escape');
              }
            }
          }
          const hosts = [...new Set(requests.map((request) => request.host).filter((host) => host !== 'localhost'))];
          report.pages.push({ name, width, status: response?.status(), navigationTtfbMs: timing ? Math.round(timing.responseStart - timing.requestStart) : null, encodedBytes: encoded, requests: requests.length, fontRequests: requests.filter((r) => r.type === 'font').length, images: requests.filter((r) => r.type === 'image').length, css: requests.filter((r) => r.type === 'stylesheet').length, scripts: requests.filter((r) => r.type === 'script').length, hosts, failures, errors, ...metrics });
          console.log(`${width} ${name}: HTTP ${response?.status()}, ${requests.length} requests, ${encoded} bytes, LCP ${metrics.lcpMs}, CLS ${metrics.cls.toFixed(4)}, overflow ${metrics.overflow}`);
        } catch (error) { report.pages.push({ name, width, error: error.message }); console.log(`${width} ${name}: audit error ${error.message}`); }
        finally { await context.close(); }
      }
    }
    const context = await browser.newContext({ viewport: { width: 390, height: 900 } });
    const page = await context.newPage();
    for (const route of ['/wp-content/themes/poustaTheme/.git/HEAD', '/wp-content/themes/poustaTheme/docs/handoff.md', '/wp-content/themes/poustaTheme/tests/p11-quiz-contrast.js', '/wp-json/wp/v2/pousta_consultation']) {
      const response = await context.request.get(base + route); report.boundary.push({ route, status: response.status() });
    }
    await page.route('**/*', (route) => /^https?:/.test(route.request().url()) && new URL(route.request().url()).hostname !== 'localhost' ? route.abort() : route.continue());
    const offline = await page.goto(base + '/', { waitUntil: 'domcontentloaded' });
    await page.evaluate(() => document.fonts.ready);
    report.offline = { status: offline.status(), title: await page.title(), quizVisible: await page.locator('[data-quiz]').isVisible(), loadedFonts: await page.evaluate(() => [...document.fonts].filter((font) => font.status === 'loaded').map((font) => font.family)) };
    await context.close();
    fs.writeFileSync(path.join(out, process.env.POUSTA_AUDIT_VIEW ? `measurements-${process.env.POUSTA_AUDIT_VIEW}.json` : 'measurements.json'), JSON.stringify(report, null, 2));
    console.log('Public audit complete; aggregate results and screenshots remain private.');
  } finally { await browser.close(); }
})().catch((error) => { console.error(error.message); process.exitCode = 1; });

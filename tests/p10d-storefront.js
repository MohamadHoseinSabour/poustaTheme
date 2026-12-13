'use strict';
// Read-only local regression; no cart, payment, order or account mutation.
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    for (const route of ['/', '/?pousta_journal=1', '/pousta-about/', '/shop/', '/cart/', '/my-account/', '/checkout/']) {
      const response = await page.goto('http://localhost/wp5' + route, { waitUntil: 'domcontentloaded' });
      if (!response || response.status() >= 400) throw new Error('Route failed: ' + route);
      if (await page.evaluate(() => document.documentElement.scrollWidth > innerWidth)) throw new Error('Overflow: ' + route);
    }
    await page.goto('http://localhost/wp5/shop/', { waitUntil: 'domcontentloaded' });
    const product = await page.locator('a[href*="/product/"]').first().getAttribute('href');
    if (!product) throw new Error('No public product route found.');
    const response = await page.goto(product, { waitUntil: 'domcontentloaded' });
    if (!response || response.status() >= 400 || errors.length) throw new Error('Product route or browser error.');
    console.log('Read-only home, magazine, about, shop, product, cart, account and checkout routes passed.');
  } finally { await browser.close(); }
})().catch(error => { console.error(String(error.message).split('\n')[0]); process.exitCode = 1; });

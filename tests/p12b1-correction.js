/* Focused responsive checks; screenshots are private and contain public storefront content. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b1-correction';
const sections = ['new-arrivals', 'categories', 'shop-by-concern', 'shop-by-skin', 'shop-by-budget', 'seasonal-collection', 'magazine'];
fs.mkdirSync(out, { recursive: true });
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [360, 390, 430, 768, 1024, 1280, 1440]) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const errors = []; const external = [];
      page.on('pageerror', e => errors.push(e.message));
      page.on('request', request => { const url = new URL(request.url()); if (/^https?:/.test(url.protocol) && url.hostname !== 'localhost') external.push(url.origin); });
      await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
      if (overflow || errors.length || external.length) throw new Error(JSON.stringify({ width, overflow, errors, external }));
      const collisions = await page.locator('.pousta-card').evaluateAll(cards => cards.filter(card => {
        const price = card.querySelector('.card-price'); const action = card.querySelector('.card-add, .card-options');
        if (!price || !action) return false;
        const a = price.getBoundingClientRect(), b = action.getBoundingClientRect();
        return a.width && a.height && b.width && b.height && a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
      }).length);
      if (collisions) throw new Error(`${width}: ${collisions} card collisions`);
      if ([390, 1280].includes(width)) {
        await page.screenshot({ path: `${out}/${width}-first-fold.png` });
        for (const id of sections) {
          const section = page.locator(`#${id}`);
          if (await section.isVisible()) {
            await section.scrollIntoViewIfNeeded();
            await section.locator('img').evaluateAll(images => Promise.all(images.map(image => image.decode().catch(() => {}))));
            await section.screenshot({ path: `${out}/${width}-${id}.png` });
          }
        }
        for (const id of ['shop-by-concern', 'shop-by-skin', 'shop-by-budget']) {
          const links = page.locator(`#${id} .home-terms a`);
          if (await links.count() > 1) {
            const label = (await links.nth(1).textContent()).trim();
            await links.nth(1).click();
            const selected = page.locator(`#${id} .home-terms a[aria-current="true"]`);
            if ((await selected.textContent()).trim() !== label) throw new Error(`${id}: selection did not persist`);
          }
        }
      }
      console.log(JSON.stringify({ width, overflow, collisions, errors, external }));
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

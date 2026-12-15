/* Read-only public navigation and keyboard samples, no authenticated actions. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12-audit';

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const report = [];
  try {
    for (const width of [360, 390, 430, 768, 1024, 1280, 1440]) {
      const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const page = await context.newPage();
      await page.goto('http://localhost/wp5/?page_id=8', { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      const info = await page.evaluate(() => ({ overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth, heading: document.querySelector('h1')?.innerText, links: [...document.querySelectorAll('main a[href]')].slice(0, 8).map((a) => ({ text: a.innerText.trim().slice(0, 60), href: a.href })) }));
      if (width === 390 || width === 1280) {
        const filters = page.locator('[data-drawer="pousta-filters"]').first();
        if (await filters.isVisible()) {
          await filters.click();
          const drawer = page.locator('#pousta-filters');
          info.filterOpen = await drawer.evaluate((element) => element.open);
          await page.screenshot({ path: `${out}/${width}-catalog-filters.png` });
          await page.keyboard.press('Escape');
          info.focusRestored = await filters.evaluate((element) => document.activeElement === element);
        }
      }
      report.push({ width, ...info });
      await context.close();
    }
    fs.writeFileSync(`${out}/navigation.json`, JSON.stringify(report, null, 2));
    console.log(JSON.stringify(report));
  } finally { await browser.close(); }
})().catch((error) => { console.error(error.message); process.exitCode = 1; });

/* Private reference components; external asset requests stay blocked. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b2-reference-components';
fs.mkdirSync(out, { recursive: true });
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      for (const [reference, selectors] of [['_7', ['#shop-cat-filters', '.product-grid']], ['_6', ['.pdp-gallery']], ['_5', ['.cart-item-card']], ['_8', ['#routine-builder']]]) {
        const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
        await page.route(/^https?:/, route => route.abort());
        await page.goto(`file:///C:/Users/mmhhs/Downloads/New%20folder%20(3)/${reference}/code.html`, { waitUntil: 'domcontentloaded' });
        for (let i = 0; i < selectors.length; i++) {
          const component = page.locator(selectors[i]).first();
          if (await component.isVisible()) await component.screenshot({ path: `${out}/${width}-${reference}-${i}.png` });
        }
        if (reference === '_8') for (const id of ['wishlist-drawer', 'cart-drawer', 'quiz-modal']) {
          await page.locator(`[data-open-overlay="${id}"]`).first().click();
          await page.locator(`#${id}`).screenshot({ path: `${out}/${width}-${id}.png` });
          if (id === 'quiz-modal') {
            await page.locator('#quiz-step-1 button').last().click();
            await page.locator('#quiz-modal').screenshot({ path: `${out}/${width}-quiz-stage-2.png` });
            await page.locator('#quiz-step-2 button').last().click();
            await page.locator('#quiz-modal').screenshot({ path: `${out}/${width}-quiz-stage-3.png` });
          }
          await page.locator(`#${id} [data-close-overlay]`).first().click();
        }
        await page.close();
      }
      console.log(`${width}: reference components captured with external media blocked`);
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

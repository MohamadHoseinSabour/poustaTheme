/* Private screenshots from the local storefront; no accounts, cart mutations or remote assets. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

(async () => {
  const directory = 'C:/Users/mmhhs/.codex/pousta-p11c-review';
  fs.mkdirSync(directory, { recursive: true });
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 } });
      const page = await context.newPage();
      const external = [];
      const errors = [];
      page.on('request', (request) => { if (/^https?:/.test(request.url()) && new URL(request.url()).host !== 'localhost') external.push(new URL(request.url()).origin); });
      page.on('pageerror', (error) => errors.push(error.message));
      await page.goto('http://localhost/wp5/', { waitUntil: 'domcontentloaded' });
      const quiz = page.locator('[data-quiz]');
      const shot = (name) => page.screenshot({ path: path.join(directory, `${width}-${name}.png`) });
      const opener = width === 390 ? page.locator('.bottom-routine') : page.locator('#routine-builder [data-drawer="pousta-routine"]');
      await opener.click();
      await shot('routine-direct');
      await page.keyboard.press('Escape');
      if (!(await opener.evaluate((element) => document.activeElement === element))) throw new Error('Direct entry focus restoration failed');
      await quiz.scrollIntoViewIfNeeded();
      await shot('quiz-stage-1');
      await quiz.locator('input[value="dry"]').check();
      await quiz.locator('[data-quiz-next]').click();
      await shot('quiz-stage-2');
      await quiz.locator('input[value="brightness"]').check();
      await quiz.locator('button[type="submit"]').click();
      await quiz.locator('[data-quiz-catalog]:visible').waitFor();
      await shot('quiz-stage-3-empty');
      await quiz.locator('[data-routine-from-quiz]').click();
      const dialog = page.locator('#pousta-routine');
      await shot('routine-transfer');
      await dialog.locator('select[name="concern"]').selectOption('hydration');
      await dialog.locator('select[name="time"]').selectOption('both');
      await dialog.locator('button[type="submit"]').click();
      await dialog.getByText('روتین صبح', { exact: true }).waitFor();
      await shot('routine-am-pm');
      await dialog.getByText('روتین شب', { exact: true }).scrollIntoViewIfNeeded();
      await shot('routine-pm');
      const metrics = await page.evaluate(() => ({ dir: document.documentElement.dir, overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth, drawerOverflow: document.querySelector('#pousta-routine').scrollWidth > document.querySelector('#pousta-routine').clientWidth }));
      if (metrics.dir !== 'rtl' || metrics.overflow || metrics.drawerOverflow || external.length || errors.length) throw new Error(JSON.stringify({ width, metrics, external, errors }));
      await page.keyboard.press('Escape');
      await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
      await dialog.locator('input[name="budget"]').fill('1');
      await dialog.locator('button[type="submit"]').click();
      await dialog.getByText('روتین صبح', { exact: true }).waitFor();
      await shot('routine-incomplete');
      await context.close();
      console.log(`${width}: private quiz and routine screenshots captured; RTL, overflow and network checked.`);
    }
  } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });

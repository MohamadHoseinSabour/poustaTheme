/* Read-only local quiz and drawer audit; no credentials or persistent fixtures. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const folder = 'C:/Users/mmhhs/.codex/pousta-p12-audit';

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const results = [];
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const page = await context.newPage();
      await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      const quiz = page.locator('[data-quiz]');
      await quiz.scrollIntoViewIfNeeded();
      await quiz.locator('[data-quiz-stage="1"] input[value="oily"]').check();
      await page.screenshot({ path: `${folder}/${width}-quiz-1.png` });
      await quiz.locator('[data-quiz-next]').click();
      await quiz.locator('[data-quiz-stage="2"] input[value="hydration"]').check();
      await quiz.locator('#pousta-quiz-budget').focus();
      const colours = await quiz.evaluate((form) => {
        const props = (node) => { const css = getComputedStyle(node); return { color: css.color, background: css.backgroundColor, outline: css.outlineColor }; };
        return { progress: props(form.querySelector('[data-quiz-progress]')), option: props(form.querySelector('[data-quiz-stage="2"] label')), budget: props(form.querySelector('#pousta-quiz-budget')), section: props(form.closest('section')) };
      });
      await page.screenshot({ path: `${folder}/${width}-quiz-2.png` });
      await quiz.locator('[data-quiz-stage="2"] button[type="submit"]').click();
      await quiz.locator('[data-quiz-stage="3"]:visible').waitFor();
      await page.screenshot({ path: `${folder}/${width}-quiz-3.png` });
      results.push({ width, colours, stage3: true });
      await context.close();
    }
    fs.writeFileSync(`${folder}/interactions.json`, JSON.stringify(results, null, 2));
    console.log(JSON.stringify(results));
  } finally { await browser.close(); }
})().catch((error) => { console.error(error.message); process.exitCode = 1; });

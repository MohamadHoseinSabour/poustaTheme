/* Private Edge evidence of actual local shopping surfaces. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b2-review';
const base = 'http://localhost/wp5/';
fs.mkdirSync(out, { recursive: true });
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [360, 390, 430, 768, 1024, 1280, 1440]) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const errors = [], external = [];
      page.on('pageerror', error => errors.push(error.message));
      page.on('request', request => { const url = new URL(request.url()); if (/^https?:/.test(url.protocol) && url.hostname !== 'localhost') external.push(url.origin); });
      await page.goto(base + 'shop/', { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      if (!await page.locator('.pousta-card').count()) throw new Error('Shop has no product cards');
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
      if (overflow || errors.length || external.length) throw new Error(JSON.stringify({ width, overflow, errors, external }));
      const collisions = await page.locator('.pousta-card').evaluateAll(cards => cards.filter(card => {
        const price = card.querySelector('.card-price'), action = card.querySelector('.card-add, .card-options');
        if (!price || !action) return false;
        const a = price.getBoundingClientRect(), b = action.getBoundingClientRect();
        return a.width && a.height && b.width && b.height && a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
      }).length);
      if (collisions) throw new Error(`Price/action collision at ${width}`);
      if ([390, 1280].includes(width)) {
        await page.screenshot({ path: `${out}/${width}-shop.png` });
        await page.locator('[data-drawer="pousta-filters"]').first().click();
        const filters = page.locator('#pousta-filters');
        await filters.screenshot({ path: `${out}/${width}-filters.png` });
        const selected = filters.locator('select[name="pousta_concern"]');
        const option = await selected.locator('option').nth(1).getAttribute('value');
        if (option) { await selected.selectOption(option); await filters.locator('button[type="submit"]').click(); await page.waitForLoadState('networkidle'); if (!page.url().includes('pousta_concern=')) throw new Error('Filter did not apply'); await page.screenshot({ path: `${out}/${width}-filtered.png` }); }
        await page.goto(base + 'shop/?s=pousta-unmatched-93ab&post_type=product', { waitUntil: 'networkidle' });
        await page.screenshot({ path: `${out}/${width}-empty-search.png` });
        await page.goto(base, { waitUntil: 'networkidle' });
        await page.locator('#skin-quiz [data-drawer="pousta-quiz"]').click();
        const quiz = page.locator('#pousta-quiz');
        await quiz.screenshot({ path: `${out}/${width}-quiz-1.png` });
        await quiz.locator('input[value="normal"]').check(); await quiz.locator('[data-quiz-next]').click();
        await quiz.screenshot({ path: `${out}/${width}-quiz-2.png` });
        await quiz.locator('input[value="oil"]').check(); await quiz.locator('button[type="submit"]').click();
        await quiz.locator('[data-quiz-catalog]:visible').waitFor(); await quiz.screenshot({ path: `${out}/${width}-quiz-3-result.png` });
        await quiz.locator('[data-quiz-restart]').click();
        await quiz.locator('input[value="normal"]').check(); await quiz.locator('[data-quiz-next]').click();
        await quiz.locator('input[value="oil"]').check(); await quiz.locator('input[name="budget"]').fill('0.01');
        await quiz.locator('button[type="submit"]').click(); await quiz.locator('[data-quiz-catalog]:visible').waitFor();
        if (await quiz.locator('[data-quiz-result] .pousta-card').count()) throw new Error('Tiny budget did not produce an empty quiz result');
        await quiz.screenshot({ path: `${out}/${width}-quiz-empty.png` });
        await quiz.locator('[data-routine-from-quiz]').click();
        const routine = page.locator('#pousta-routine');
        if (await routine.locator('select[name="skin"]').inputValue() !== 'normal') throw new Error('Quiz transfer failed');
        await routine.screenshot({ path: `${out}/${width}-routine-entry.png` });
        await routine.locator('select[name="skin"]').selectOption('dry');
        await routine.locator('select[name="concern"]').selectOption('hydration');
        await routine.locator('input[name="budget"]').fill('');
        await routine.locator('button[type="submit"]').click();
        await routine.getByText('روتین صبح', { exact: true }).waitFor();
        await routine.screenshot({ path: `${out}/${width}-routine-populated.png` });
        const geometry = await routine.evaluate(node => ({ overflow: node.scrollWidth > node.clientWidth, width: node.getBoundingClientRect().width }));
        if (geometry.overflow) throw new Error(`Routine overflow ${width}`);
        await page.keyboard.press('Escape');
        await page.goto(base + 'cart/', { waitUntil: 'networkidle' });
        await page.screenshot({ path: `${out}/${width}-empty-cart.png` });
        await page.goto(base + 'checkout/', { waitUntil: 'networkidle' });
        await page.screenshot({ path: `${out}/${width}-guest-checkout.png` });
      }
      if (errors.length || external.length) throw new Error(JSON.stringify({ width, errors, external }));
      console.log(JSON.stringify({ width, overflow, errors, external }));
      await page.close();
    }
    for (const width of [390, 1280]) for (const ref of ['_7', '_6', '_5', '_8', '_4']) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      await page.route(/^https?:/, route => route.abort());
      await page.goto(`file:///C:/Users/mmhhs/Downloads/New%20folder%20(3)/${ref}/code.html`, { waitUntil: 'domcontentloaded' });
      await page.screenshot({ path: `${out}/${width}-reference-${ref}.png` });
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

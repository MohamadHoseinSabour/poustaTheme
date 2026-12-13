const { chromium } = require('@playwright/test');
const { execFileSync } = require('child_process');
const termId = (taxonomy, slug) => execFileSync('cmd.exe', ['/d', '/s', '/c', `wp --path=X:/apps/wamp/www/wp5 term get ${taxonomy} ${slug} --by=slug --field=term_id`], { encoding: 'utf8' }).trim();

(async () => {
  const skinId = termId('pa_skin-type', 'combination');
  const concernId = termId('pa_skin-concern', 'oil-control');
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      const external = [];
      page.on('request', (request) => { if (/^https?:/.test(request.url()) && new URL(request.url()).host !== 'localhost') external.push(new URL(request.url()).origin); });
      await page.goto('http://localhost/wp5/', { waitUntil: 'domcontentloaded' });
      const quiz = page.locator('[data-quiz]');
      if (!(await quiz.isVisible())) throw new Error('Quiz not visible');
      await quiz.locator('input[value="normal"]').focus();
      if (!(await page.evaluate(() => document.activeElement.matches(':focus-visible')))) throw new Error('Keyboard focus is not visible');
      await quiz.locator('input[value="combination"]').check();
      await quiz.locator('[data-quiz-next]').click();
      await quiz.locator('input[value="oil"]').check();
      await quiz.locator('button[type="submit"]').click();
      await quiz.locator('[data-quiz-catalog]:visible').waitFor();
      if (!(await quiz.locator('[data-quiz-summary]').innerText()).includes('پیشانی')) throw new Error('Summary missing');
      const wish = quiz.locator('[data-wishlist-toggle]').first();
      if (await wish.count()) {
        await wish.waitFor({ state: 'visible' });
        if (await wish.isDisabled()) throw new Error('New card wishlist is disabled');
        await wish.click();
        await page.waitForFunction((id) => document.querySelector(`[data-wishlist-toggle="${id}"]`).getAttribute('aria-pressed') === 'true', await wish.getAttribute('data-wishlist-toggle'));
        await wish.click();
      }
      const link = await quiz.locator('[data-quiz-catalog]').getAttribute('href');
      const catalogParams = new URL(link).searchParams;
      if (catalogParams.get('pousta_skin') !== skinId || catalogParams.get('pousta_concern') !== concernId) throw new Error('Incorrect catalog filters');
      const productLink = await quiz.locator('.home-products a[href]').first().getAttribute('href');
      const catalogResponse = await page.request.get(link);
      if (!catalogResponse.ok() || !(await catalogResponse.text()).includes(productLink)) throw new Error('Selected recommendation missing from filtered catalog');
      await quiz.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11-result-${width}.png` });
      await quiz.locator('[data-quiz-back]').last().click();
      await quiz.locator('input[value="brightness"]').check();
      await quiz.locator('button[type="submit"]').click();
      await quiz.locator('[data-quiz-catalog]:visible').waitFor();
      if (!(await quiz.locator('[data-quiz-result]').innerText()).includes('پیدا نشد')) throw new Error('Missing empty state');
      await quiz.locator('[data-quiz-restart]').click();
      if (!(await quiz.locator('input[value="unknown"]').isChecked())) throw new Error('Restart failed');
      await quiz.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11-quiz-${width}.png` });
      for (const skin of ['dry', 'oily', 'normal', 'combination', 'unknown']) {
        for (const preference of ['hydration', 'oil', 'brightness']) {
          const response = await page.request.post('http://localhost/wp5/wp-json/pousta/v1/quiz', { data: { skin, preference } });
          if (response.status() !== 200) throw new Error(`Rejected valid choice ${skin}/${preference}`);
        }
      }
      const invalid = await page.request.post('http://localhost/wp5/wp-json/pousta/v1/quiz', { data: { skin: ['dry'], preference: 'oil' } });
      if (invalid.status() !== 400) throw new Error('Malformed input accepted');
      const invalidBudget = await page.request.post('http://localhost/wp5/wp-json/pousta/v1/quiz', { data: { skin: 'dry', preference: 'hydration', budget: '-1' } });
      if (invalidBudget.status() !== 400) throw new Error('Invalid budget accepted');
      const zeroBudget = await page.request.post('http://localhost/wp5/wp-json/pousta/v1/quiz', { data: { skin: 'dry', preference: 'hydration', budget: '0' } });
      const zeroData = await zeroBudget.json();
      if (zeroBudget.status() !== 200 || !zeroData.url.includes('max_price=0')) throw new Error('Budget filter missing');
      const metrics = await page.evaluate(() => ({ dir: document.documentElement.dir, overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth, storage: Object.keys(localStorage).filter((key) => /quiz/i.test(key)) }));
      if (metrics.dir !== 'rtl' || metrics.overflow || metrics.storage.length || external.length) throw new Error(JSON.stringify({ metrics, external }));
      console.log(`${width}: quiz flow, filters, empty state, restart, RTL, overflow and external requests passed`);
      await page.close();
    }
  } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });

/* Real product, variation, search and guest wishlist interactions. */
const { chromium } = require('@playwright/test');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b2-review';
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [360, 390, 430, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      const data = await (await page.request.post('http://localhost/wp5/wp-json/pousta/v1/routine', { data: { skin: 'dry', concern: 'hydration', time: 'both', budget: null } })).json();
      const products = data.slots.flatMap(slot => slot.items).filter(item => !item.url.includes('disposable'));
      const simple = products.find(item => item.choices.every(choice => !choice.id));
      const variable = products.find(item => item.choices.some(choice => choice.id));
      if (!simple || !variable) throw new Error('Missing persistent demo products');
      await page.goto(simple.url, { waitUntil: 'networkidle' });
      const checkPrices = async scope => {
        const problems = await scope.locator('.amount').evaluateAll(nodes => nodes.filter(node => {
          if (!node.getClientRects().length) return false;
          const area = node.closest('.card-price');
          if (area && area.clientWidth && area.scrollWidth > area.clientWidth + 1) return true;
          const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT); let text; const positions = [];
          while ((text = walker.nextNode())) for (let i = 0; i < text.length; i++) if (/[0-9\u06f0-\u06f9\u0660-\u0669]/.test(text.data[i])) { const range = document.createRange(); range.setStart(text, i); range.setEnd(text, i + 1); positions.push(range.getBoundingClientRect().top); }
          return new Set(positions).size > 1;
        }).length);
        if (problems) throw new Error(`${width}: ordinary product prices require horizontal scrolling`);
      };
      await page.evaluate(() => document.fonts.ready);
      await checkPrices(page);
      await page.screenshot({ path: `${out}/${width}-product-simple.png` });
      await page.goto(variable.url, { waitUntil: 'networkidle' });
      const variation = page.locator('form.variations_form');
      if (!await variation.isVisible()) throw new Error('Native variation form missing');
      for (const select of await variation.locator('select').all()) {
        const options = await select.locator('option:not([value=""])').all();
        if (!options.length) throw new Error('No real variation option');
        await select.selectOption(await options[0].getAttribute('value'));
      }
      await variation.locator('input.variation_id').waitFor({ state: 'attached' });
      await page.waitForFunction(() => Number(document.querySelector('input.variation_id')?.value) > 0);
      await checkPrices(page);
      await page.screenshot({ path: `${out}/${width}-product-variable.png` });
      await page.goto('http://localhost/wp5/shop/', { waitUntil: 'networkidle' });
      const ordering = page.locator('select.orderby');
      await Promise.all([page.waitForURL(/orderby=date/), ordering.selectOption('date')]); await page.waitForLoadState('networkidle');
      if (!page.url().includes('orderby=date')) throw new Error('Native sort was not applied');
      const pagination = page.locator('.woocommerce-pagination a.next');
      if (await pagination.count()) { await pagination.click(); await page.waitForLoadState('networkidle'); if (!/page\/2|paged=2/.test(page.url())) throw new Error('Pagination failed'); }
      await page.goto('http://localhost/wp5/?s=%D9%86%D9%85%D9%88%D9%86%D9%87&post_type=product', { waitUntil: 'networkidle' });
      if (!await page.locator('.pousta-card').count()) throw new Error('Product search returned no demo products');
      const button = page.locator('.pousta-card [data-wishlist-toggle]').first();
      await button.waitFor({ state: 'visible' });
      await page.waitForFunction(() => !document.querySelector('.pousta-card [data-wishlist-toggle]')?.disabled);
      await button.click();
      await page.waitForFunction(() => document.querySelector('.pousta-card [data-wishlist-toggle]')?.getAttribute('aria-pressed') === 'true');
      await page.locator('[data-drawer="pousta-wishlist"]').filter({ visible: true }).first().click();
      const wishlist = page.locator('#pousta-wishlist');
      await wishlist.locator('.pousta-card').first().waitFor();
      await checkPrices(wishlist);
      await wishlist.screenshot({ path: `${out}/${width}-wishlist-populated.png` });
      await wishlist.locator('[data-wishlist-toggle]').first().click();
      await wishlist.getByText('هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.').waitFor();
      await wishlist.screenshot({ path: `${out}/${width}-wishlist-empty.png` });
      console.log(`${width}: simple, native variation, sort, search, pagination when available and wishlist add/remove passed.`);
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

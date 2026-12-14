/* Focused responsive checks; screenshots are private and contain public storefront content. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b1-correction';
const sections = ['new-arrivals', 'categories', 'shop-by-concern', 'shop-by-skin', 'shop-by-budget', 'seasonal-collection', 'bundles', 'featured-brand', 'meet-the-team', 'consultation-hub', 'magazine'];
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
        const dots = page.locator('[data-hero-dot]');
        const slides = page.locator('.home-slide');
        if (await slides.count() !== 3 || await dots.count() !== 3) throw new Error('Expected three configured demo slides');
        for (let index = 0; index < 3; index++) {
          await dots.nth(index).click();
          const slide = slides.nth(index);
          if (await dots.nth(index).getAttribute('aria-pressed') !== 'true') throw new Error('Hero pagination failed');
          for (const selector of ['.home-eyebrow', '.home-accent', '.home-photo-label', '.home-action-secondary']) {
            if (!await slide.locator(selector).isVisible()) throw new Error(`Missing ${selector} on slide ${index + 1}`);
          }
          if (!String(await slide.locator('.home-action-secondary').getAttribute('href')).endsWith('#skin-quiz')) throw new Error('Unexpected secondary destination');
          await slide.locator('img').evaluateAll(images => Promise.all(images.map(image => image.decode().catch(() => {}))));
          await slide.screenshot({ path: `${out}/${width}-hero-slide-${index + 1}.png` });
        }
        await slides.nth(2).locator('.home-action-secondary').click();
        if (!page.url().endsWith('#skin-quiz')) throw new Error('Secondary hero action did not navigate to quiz');
        await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
        for (const id of sections) {
          const section = page.locator(`#${id}`);
          if (await section.isVisible()) {
            await section.scrollIntoViewIfNeeded();
            await section.locator('img').evaluateAll(images => Promise.all(images.map(image => image.decode().catch(() => {}))));
            await section.screenshot({ path: `${out}/${width}-${id}.png` });
          }
        }
        await page.locator('footer').first().screenshot({ path: `${out}/${width}-footer.png` });
        for (const id of ['shop-by-concern', 'shop-by-skin', 'shop-by-budget']) {
          const links = page.locator(`#${id} .home-terms a`);
          if (await links.count() > 1) {
            const label = (await links.nth(1).textContent()).trim();
            await links.nth(1).click();
            const selected = page.locator(`#${id} .home-terms a[aria-current="true"]`);
            if ((await selected.textContent()).trim() !== label) throw new Error(`${id}: selection did not persist`);
          }
        }
        await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
        const quiz = page.locator('#skin-quiz [data-drawer="pousta-quiz"]');
        await quiz.focus();
        if (!await quiz.evaluate(element => element.matches(':focus-visible'))) throw new Error('Quiz entry lacks visible keyboard focus');
        await quiz.press('Enter');
        if (!await page.locator('#pousta-quiz[open]').isVisible()) throw new Error('Quiz dialog did not open');
        await page.keyboard.press('Escape');
        await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
        if (!await page.locator('#pousta-routine[open]').isVisible()) throw new Error('Routine dialog did not open');
        await page.keyboard.press('Escape');
      }
      console.log(JSON.stringify({ width, overflow, collisions, errors, external }));
      await page.close();
    }
    for (const width of [390, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      await page.route(/^https?:/, route => route.abort());
      await page.goto('file:///C:/Users/mmhhs/Downloads/New%20folder%20(3)/_8/code.html', { waitUntil: 'domcontentloaded' });
      await page.screenshot({ path: `${out}/${width}-reference-first-fold.png` });
      for (const id of sections) {
        const section = page.locator(`#${id}`);
        if (await section.isVisible()) await section.screenshot({ path: `${out}/${width}-reference-${id}.png` });
      }
      await page.locator('footer').first().screenshot({ path: `${out}/${width}-reference-footer.png` });
      await page.close();
    }
    const pairs = [];
    for (const width of [390, 1280]) for (const id of [...sections, 'footer']) {
      if (fs.existsSync(`${out}/${width}-${id}.png`) && fs.existsSync(`${out}/${width}-reference-${id}.png`)) pairs.push(`<h2>${width} — ${id}</h2><div><figure><figcaption>Reference; remote images blocked</figcaption><img src="${width}-reference-${id}.png"></figure><figure><figcaption>Actual local storefront</figcaption><img src="${width}-${id}.png"></figure></div>`);
    }
    const hero = [390, 1280].map(width => `<h2>${width} — hero and first fold</h2><p><a href="${width}-reference-first-fold.png">Reference first fold</a> · <a href="${width}-first-fold.png">Actual first fold</a> · <a href="${width}-hero-slide-1.png">Slide 1</a> · <a href="${width}-hero-slide-2.png">Slide 2</a> · <a href="${width}-hero-slide-3.png">Slide 3</a> · <a href="${width}-hero-fallback.png">Minimal fallback</a></p>`).join('');
    fs.writeFileSync(`${out}/index.html`, `<!doctype html><meta charset="utf-8"><title>Pousta correction evidence</title><style>body{font:16px sans-serif}div{display:flex;gap:12px;align-items:start}figure{margin:0;flex:1;min-width:0}img{width:100%;height:auto}</style><h1>Correction 01 visual evidence</h1><p>Actual component captures and original reference. External reference media were blocked. Images were not modified. The bundle panel has one real item; other captures show multiple items.</p>${hero}${pairs.join('')}`);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

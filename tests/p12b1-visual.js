/* Reference and real-site review; reference network assets are deliberately blocked. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b1-review';
const base = 'http://localhost/wp5/';
const reference = 'file:///C:/Users/mmhhs/Downloads/New%20folder%20(3)/_8/code.html';
const sections = ['hero', 'trust-bar', 'categories', 'flash-deals', 'promotional-banners', 'popular-brands', 'best-sellers', 'new-arrivals', 'shop-by-concern', 'shop-by-skin', 'shop-by-budget', 'our-story', 'institute', 'seasonal-collection', 'skin-quiz', 'routine-builder', 'magazine'];
fs.mkdirSync(out, { recursive: true });
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const findings = [];
  try {
    for (const width of [360, 390, 430, 768, 1024, 1280, 1440]) {
      const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const page = await context.newPage();
      const errors = []; const external = [];
      page.on('pageerror', (error) => errors.push(error.message));
      page.on('request', (request) => { const url = new URL(request.url()); if (/^https?:/.test(url.protocol) && url.hostname !== 'localhost') external.push(url.origin); });
      await page.goto(base, { waitUntil: 'networkidle' });
      await page.evaluate(() => document.fonts.ready);
      const typography = await page.evaluate(() => ({ rtl: document.documentElement.dir === 'rtl', regular: document.fonts.check('400 16px YekanBakh'), bold: document.fonts.check('700 16px YekanBakh') }));
      if (!typography.rtl || !typography.regular || !typography.bold) throw new Error(`RTL or local font unavailable at ${width}`);
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
      const collisions = await page.locator('.pousta-card').evaluateAll((cards) => cards.filter((card) => {
        const price = card.querySelector('.card-price'); const action = card.querySelector('.card-add, .card-options');
        if (!price || !action) return false;
        const a = price.getBoundingClientRect(); const b = action.getBoundingClientRect();
        return a.width && a.height && b.width && b.height && a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
      }).length);
      if (width === 360 || width === 430) {
        const stress = await page.evaluate(() => {
          const source = document.querySelector('.pousta-card--simple');
          if (!source) return { missing: true };
          const card = source.cloneNode(true);
          card.style.cssText = 'position:fixed;top:-2000px;width:150px';
          const price = card.querySelector('.card-price');
          price.innerHTML = '<span class="amount">۱۲۳۴۵۶۷۸۹۰۱۲۳۴۵۶۷۸۹ ریال</span>';
          card.querySelector('.card-copy h2, .card-copy h3').textContent = 'عنوان طولانی فارسی و Latin Brand Name برای آزمایش چیدمان';
          document.body.append(card);
          const action = card.querySelector('.card-add'); const a = price.getBoundingClientRect(); const b = action.getBoundingClientRect();
          const result = { overflow: price.scrollWidth > price.clientWidth, collision: a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top };
          card.remove(); return result;
        });
        if (stress.missing || stress.overflow || stress.collision) throw new Error(`Synthetic long-price layout failed at ${width}: ${JSON.stringify(stress)}`);
      }
      if (width === 390 || width === 1280) {
        await page.screenshot({ path: `${out}/${width}-actual-header.png` });
        for (const id of sections) {
          const section = page.locator(`#${id}`);
          if (!await section.count() || !await section.isVisible()) continue;
          await section.evaluate((node) => node.scrollIntoView({ block: 'start', behavior: 'instant' }));
          await page.waitForTimeout(200);
          const ready = await page.evaluate(async () => {
            const visible = [...document.images].filter((image) => { const box = image.getBoundingClientRect(); return box.bottom > 0 && box.top < innerHeight && box.right > 0 && box.left < innerWidth; });
            return Promise.race([Promise.all(visible.map((image) => image.decode().then(() => true).catch(() => false))).then((values) => values.every(Boolean)), new Promise((resolve) => setTimeout(() => resolve(false), 8000))]);
          });
          if (!ready) throw new Error(`Visible images did not load for ${width} ${id}`);
          await page.screenshot({ path: `${out}/${width}-actual-${id}.png` });
        }
        await page.locator('footer').scrollIntoViewIfNeeded();
        await page.screenshot({ path: `${out}/${width}-actual-footer.png` });
        const dots = page.locator('[data-hero-dot]');
        if (await dots.count() > 1) {
          await dots.nth(1).click();
          await page.waitForFunction(() => document.querySelector('[data-hero-dot="1"]')?.getAttribute('aria-pressed') === 'true');
        }
        const quizButton = page.locator('[data-drawer="pousta-quiz"]');
        await quizButton.click();
        const quiz = page.locator('#pousta-quiz');
        await page.keyboard.press('Escape');
        if (!await quizButton.evaluate((element) => document.activeElement === element)) throw new Error('Quiz opener focus was not restored');
        await quizButton.click();
        const contrast = await quiz.locator('[data-quiz-progress]').evaluate((node) => {
          const parse = (value) => value.match(/[\d.]+/g).slice(0, 3).map(Number);
          const light = (rgb) => rgb.reduce((sum, value, index) => { const x = value / 255; return sum + [0.2126, 0.7152, 0.0722][index] * (x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4); }, 0);
          const a = light(parse(getComputedStyle(node).color)); const b = light(parse(getComputedStyle(node.closest('dialog')).backgroundColor));
          return (Math.max(a, b) + .05) / (Math.min(a, b) + .05);
        });
        if (contrast < 4.5) throw new Error('Quiz progress contrast is below 4.5:1');
        await page.screenshot({ path: `${out}/${width}-actual-quiz-open.png` });
        await quiz.locator('[data-quiz-next]').click();
        await quiz.locator('input[value="hydration"]').check();
        const labelContrast = await quiz.evaluate((dialog) => {
          const color = (value) => value.match(/[\d.]+/g).slice(0, 3).map(Number);
          const luminance = (rgb) => rgb.reduce((sum, value, index) => { const x = value / 255; return sum + [0.2126, 0.7152, 0.0722][index] * (x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4); }, 0);
          const ratio = (node) => { const style = getComputedStyle(node); const a = luminance(color(style.color)); const b = luminance(color(style.backgroundColor)); return (Math.max(a, b) + .05) / (Math.min(a, b) + .05); };
          return [...dialog.querySelectorAll('[data-quiz-stage="2"] label')].map(ratio);
        });
        if (labelContrast.some((ratio) => ratio < 4.5)) throw new Error('Quiz option or budget label contrast is below 4.5:1');
        await page.screenshot({ path: `${out}/${width}-actual-quiz-stage2.png` });
        await quiz.locator('[data-quiz-stage="2"] [data-quiz-back]').click();
        if (!await quiz.locator('[data-quiz-stage="1"]').isVisible()) throw new Error('Quiz back did not restore stage 1');
        await quiz.locator('[data-quiz-next]').click();
        if (!await quiz.locator('input[value="hydration"]').isChecked()) throw new Error('Quiz back lost the selection');
        await quiz.locator('button[type="submit"]').click();
        await quiz.locator('[data-quiz-stage="3"]:visible').waitFor();
        await quiz.locator('[data-quiz-catalog]:visible').waitFor({ timeout: 20000 });
        await page.screenshot({ path: `${out}/${width}-actual-quiz-result.png` });
        await quiz.locator('[data-quiz-restart]').click();
        if (!await quiz.locator('[data-quiz-stage="1"]').isVisible()) throw new Error('Quiz restart did not restore stage 1');
        await quiz.locator('[data-quiz-next]').click();
        await quiz.locator('input[value="hydration"]').check();
        await quiz.locator('button[type="submit"]').click();
        await quiz.locator('[data-quiz-catalog]:visible').waitFor({ timeout: 20000 });
        await quiz.locator('[data-routine-from-quiz]').click();
        await page.locator('#pousta-routine[open]').waitFor();
        await page.keyboard.press('Escape');
      }
      findings.push({ width, overflow, collisions, errors, external });
      console.log(`${width}: overflow=${overflow}, card collisions=${collisions}, errors=${errors.length}, external=${external.length}`);
      await context.close();
    }
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const page = await context.newPage();
      await page.route(/^https?:/, (route) => route.abort());
      await page.goto(reference, { waitUntil: 'domcontentloaded' });
      await page.screenshot({ path: `${out}/${width}-reference-header.png` });
      for (const id of sections) {
        const section = page.locator(`#${id}`);
        if (!await section.count() || !await section.isVisible()) continue;
        await section.evaluate((node) => node.scrollIntoView({ block: 'start', behavior: 'instant' }));
        await page.screenshot({ path: `${out}/${width}-reference-${id}.png` });
      }
      await page.locator('footer').first().scrollIntoViewIfNeeded();
      await page.screenshot({ path: `${out}/${width}-reference-footer.png` });
      await context.close();
    }
    fs.writeFileSync(`${out}/results.json`, JSON.stringify(findings, null, 2));
    const rows = [];
    for (const width of [390, 1280]) for (const section of ['header', ...sections, 'footer']) {
      const a = `${width}-reference-${section}.png`; const b = `${width}-actual-${section}.png`; const before = `${width}-before-${section}.png`;
      const earlier = fs.existsSync(`${out}/${before}`) ? `<figure><figcaption>Before (P12-A)</figcaption><img src="${before}"></figure>` : '';
      if (fs.existsSync(`${out}/${a}`) && fs.existsSync(`${out}/${b}`)) rows.push(`<h2>${width}: ${section}</h2><div><figure><figcaption>Reference (remote assets blocked)</figcaption><img src="${a}"></figure>${earlier}<figure><figcaption>Actual local storefront</figcaption><img src="${b}"></figure></div>`);
    }
    fs.writeFileSync(`${out}/index.html`, `<!doctype html><meta charset="utf-8"><title>Pousta B1 comparison</title><style>body{font:16px sans-serif}div{display:flex;gap:12px}figure{margin:0;flex:1;min-width:0}img{width:100%;height:auto}</style><h1>Reference and actual viewport captures</h1><p>Original reference images are unavailable because external asset requests were blocked. No screenshots were altered.</p>${rows.join('')}`);
    if (findings.some((entry) => entry.overflow || entry.collisions || entry.errors.length || entry.external.length)) process.exitCode = 1;
  } finally { await browser.close(); }
})().catch((error) => { console.error(error.message); process.exitCode = 1; });

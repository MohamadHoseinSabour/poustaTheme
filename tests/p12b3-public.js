/* Focused public editorial and homepage visual checks, local development only. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b3-review';
fs.mkdirSync(out, { recursive: true });
(async () => {
 const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
 try {
  for (const width of [390, 1280]) {
   const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
   const page = await context.newPage(), errors = [], external = [];
   page.on('pageerror', error => errors.push(error.message));
   page.on('request', request => { const u = new URL(request.url()); if (/^https?:$/.test(u.protocol) && u.hostname !== 'localhost') external.push(u.hostname); });
   const capture = async (name, target) => { if (target) { const el = page.locator(target).first(); if (!await el.count() || !await el.isVisible()) { console.log(`${width} ${name}: absent`); return; } await el.scrollIntoViewIfNeeded(); } await page.evaluate(() => document.fonts.ready); await page.screenshot({ path: `${out}/${width}-${name}.png` }); };
   const check = async name => { const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth); if (overflow || errors.length || external.length) throw new Error(`${width} ${name}: overflow=${overflow} errors=${errors.join(',')} external=${external.join(',')}`); };
   await page.goto('http://localhost/wp5/my-account/', { waitUntil: 'networkidle' }); await page.locator('main [data-pousta-auth]').waitFor(); await capture('account-guest'); await check('guest account');
   await page.goto('http://localhost/wp5/?pousta_journal=1', { waitUntil: 'networkidle' }); await capture('magazine');
   const second = page.locator('a.page-numbers').filter({ hasText: '2' }).first();
   if (await second.count()) { await second.click(); if (!/[?&](journal_page|paged)=2/.test(page.url())) throw new Error('Magazine pagination did not preserve page'); await page.goto('http://localhost/wp5/?pousta_journal=1', { waitUntil: 'networkidle' }); }
   await page.locator('.editorial-category-filter summary').click();
   const category = page.locator('.editorial-chips[aria-label] a').nth(1); if (await category.count()) { await category.click(); await page.locator('.editorial-category-filter [aria-current="page"]').waitFor(); await capture('magazine-category'); }
   const categoryId = await page.locator('input[name="journal_category"]').inputValue();
   const search = page.locator('#journal-search'); await search.fill('pousta-no-match-417'); await search.press('Enter'); await page.getByText('نوشته‌ای مطابق جستجوی شما پیدا نشد.').waitFor(); if (new URL(page.url()).searchParams.get('journal_category') !== categoryId) throw new Error('Search lost category filter'); await capture('magazine-empty');
   await page.goto('http://localhost/wp5/?pousta_journal=1', { waitUntil: 'networkidle' });
   const tag = page.locator('.editorial-wrap section .editorial-chips a').first();
   if (await tag.count()) { await tag.click(); await page.locator('.editorial-chips [aria-current="page"]').first().waitFor(); await capture('magazine-tag'); }
   await check('magazine');
   await page.goto('http://localhost/wp5/?p=62', { waitUntil: 'networkidle' }); await capture('article');
   const toc = page.locator('.editorial-toc'); if (await toc.count()) { const link = toc.locator('a').first(); const href = await link.getAttribute('href'); if (!await page.locator(`[id="${href.slice(1)}"]`).count()) throw new Error('TOC target missing'); await capture('article-toc', '.editorial-toc'); await link.click(); if (!page.url().endsWith(href)) throw new Error('TOC navigation failed'); }
   await capture('article-related', '.editorial-products, .editorial-grid'); await check('article');
   await page.goto('http://localhost/wp5/?page_id=773', { waitUntil: 'networkidle' }); await capture('about'); await capture('about-institute', '#institute'); await capture('about-team', '#team'); await capture('consultation', '#consultation'); await capture('footer', '.site-footer'); await check('about');
   await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' }); await capture('home-consultation', '#consultation-hub'); await capture('home-team', '#meet-the-team'); await capture('home-institute', '#institute'); await capture('home-magazine', '#magazine'); await capture('home-brands', '#popular-brands'); await check('home');
   const footerLinks = await page.locator('.site-footer a[href]').evaluateAll(nodes => [...new Set(nodes.map(node => node.href))]);
   for (const href of footerLinks) { const url = new URL(href); if (url.hostname !== 'localhost' || !/^https?:$/.test(url.protocol)) continue; const response = await context.request.get(url.href); if (response.status() >= 400) throw new Error(`Footer destination ${url.pathname}: ${response.status()}`); }
   await page.locator('#consultation-hub a').first().click();
   if (!page.url().endsWith('#consultation') || !await page.locator('#consultation').count()) throw new Error('Consultation entry did not reach the form');
   for (const ref of ['_1', '_2', '_3', '_4', '_8', 'ui_ux']) {
    await page.route('https://**/*', route => route.abort());
    await page.goto(`file:///C:/Users/mmhhs/Downloads/New%20folder%20(3)/${ref}/code.html`, { waitUntil: 'domcontentloaded' });
    await page.screenshot({ path: `${out}/${width}-reference-${ref}.png` });
    const targets = { _1: ['#institute', '#team'], _2: ['article.store-section', '#comments'], _3: ['.blog-hero-card', '.wp-tag-cloud'], _4: ['.wc-myacc-header', '.wc-myacc-nav'], _8: ['#consultation-hub', '#meet-the-team', '#magazine', '#footer'] };
    for (const selector of targets[ref] || []) {
      const target = page.locator(selector).first();
      if (await target.count() && await target.isVisible()) {
        await target.scrollIntoViewIfNeeded();
        await page.screenshot({ path: `${out}/${width}-reference-${ref}-${selector.replace(/[^a-z0-9]+/gi, '-')}.png` });
      }
    }
   }
   console.log(`${width}: public pages, search, anchors, network and reference captures checked`);
   await context.close();
  }
 } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

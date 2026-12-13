'use strict';
// Guest-only local screenshots. Files are private and excluded from Git.
const fs = require('fs'), os = require('os'), path = require('path');
const crypto = require('crypto'), { spawnSync } = require('child_process');
const { chromium } = require('@playwright/test');
const dir = path.join(os.homedir(), '.codex', 'pousta-p10d-review');
const marker = crypto.randomBytes(12).toString('hex');
function fixture(operation) {
  const result = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar', '--path=X:/apps/wamp/www/wp5', 'eval-file', path.join(__dirname, 'p10d-taxonomy.php')], { input: JSON.stringify({ operation, marker }), encoding: 'utf8', windowsHide: true });
  if (result.status !== 0) throw new Error('Taxonomy fixture failed: ' + operation);
  return JSON.parse(result.stdout);
}
(async () => {
  fs.mkdirSync(dir, { recursive: true });
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  let created = false;
  try {
    const data = fixture('create'); created = true;
    for (const width of [390, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 844 } });
      const errors = []; page.on('pageerror', error => errors.push(error.message));
      const check = async () => { if (await page.evaluate(() => document.documentElement.scrollWidth > innerWidth || getComputedStyle(document.documentElement).direction !== 'rtl')) throw new Error('RTL or overflow regression at ' + width); };
      await page.goto('http://localhost/wp5/?pousta_journal=1', { waitUntil: 'networkidle' });
      await check();
      if (width === 390) {
        const category = page.locator('nav.editorial-chips a').filter({ hasText: data.slug });
        if (!await category.count()) throw new Error('No category available for combined filter test');
        await page.locator('#journal-search').fill('پوست');
        await Promise.all([page.waitForURL(/journal_search/), page.locator('.editorial-search button').click()]);
        await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), category.click()]);
        const tag = page.locator('section .editorial-chips a').filter({ hasText: data.slug }).last();
        const tagLink = await tag.getAttribute('href');
        const tagUrl = new URL(tagLink);
        if (tagUrl.searchParams.get('journal_category') !== String(data.category) || tagUrl.searchParams.get('journal_search') !== 'پوست') throw new Error('Category/search was not retained in tag link');
        await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), tag.click()]);
        const categoryLink = await page.locator('nav.editorial-chips a').filter({ hasText: data.slug }).getAttribute('href');
        const categoryUrl = new URL(categoryLink);
        if (categoryUrl.searchParams.get('journal_tag') !== String(data.tag) || categoryUrl.searchParams.get('journal_search') !== 'پوست') throw new Error('Tag/search was not retained in category link');
        await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('.editorial-search a').click()]);
        if (new URL(page.url()).searchParams.has('journal_tag') || new URL(page.url()).searchParams.has('journal_category') || new URL(page.url()).searchParams.has('journal_search')) throw new Error('Filter reset failed');
        fixture('cleanup'); created = false;
        await page.reload({ waitUntil: 'networkidle' });
      }
      const article = await page.locator('.editorial-card a').first().getAttribute('href');
      if (!article) throw new Error('No published article for review.');
      await page.screenshot({ path: path.join(dir, `magazine-${width}.png`), fullPage: true, mask: [page.locator('.editorial-meta')] });
      await page.goto(article, { waitUntil: 'networkidle' });
      await check();
      await page.screenshot({ path: path.join(dir, `article-${width}.png`), fullPage: true, mask: [page.locator('.editorial-meta')] });
      await page.goto('http://localhost/wp5/pousta-about/', { waitUntil: 'networkidle' });
      await check();
      const masked = [page.locator('#contact > p'), page.locator('#contact a[href]'), page.locator('.about-links'), page.locator('.about-team')];
      await page.screenshot({ path: path.join(dir, `about-${width}.png`), fullPage: true, mask: masked });
      await page.locator('#contact').screenshot({ path: path.join(dir, `contact-${width}.png`), mask: masked });
      await page.locator('#consultation').screenshot({ path: path.join(dir, `consultation-${width}.png`) });
      await page.locator('#consult-name').focus(); await page.keyboard.press('Tab');
      if (errors.length || !(await page.locator('#consult-mobile').evaluate(element => document.activeElement === element && getComputedStyle(element).outlineStyle !== 'none'))) throw new Error('Browser or keyboard focus regression at ' + width);
      await page.close();
    }
    console.log('Guest magazine, article, about, contact and form screenshots captured at 390 and 1280.');
  } finally { if (created) fixture('cleanup'); await browser.close(); }
})().catch(error => { console.error(String(error.message).split('\n')[0]); process.exitCode = 1; });

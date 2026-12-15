/* Identified disposable article exercises real TOC anchors and explicit product selection. */
const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');
const crypto = require('crypto');
const marker = 'p12b3-' + crypto.randomBytes(10).toString('hex');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b3-review';
function fixture(action, id = '') {
 const p = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar','--path=X:/apps/wamp/www/wp5','eval-file','tests/p12b3-editorial-fixture.php'], { env: { ...process.env, POUSTA_B3_MARKER: marker, POUSTA_B3_ACTION: action, POUSTA_B3_ID: id }, encoding: 'utf8', windowsHide: true });
 if (p.status !== 0) throw new Error(`Fixture ${action} failed: ${p.stderr}`);
 return p.stdout.trim();
}
(async () => {
 const id = fixture('create'); if (!/^\d+$/.test(id)) throw new Error('Fixture identifier invalid');
 let browser;
 try {
  browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  for (const width of [390,1280]) {
   const page = await browser.newPage({ viewport: {width, height:900}, reducedMotion:'reduce' });
   await page.goto('http://localhost/wp5/?pousta_journal=1', { waitUntil:'networkidle' });
   const tag = page.locator('.editorial-chips a').filter({ hasText: marker }); await tag.waitFor(); await tag.click();
   if (!await page.locator('.editorial-chips [aria-current="page"]').filter({ hasText: marker }).count() || !await page.locator('.editorial-card').filter({ hasText: marker }).count()) throw new Error('Native tag filter failed');
   await page.screenshot({path:`${out}/${width}-magazine-tag.png`});
   await page.goto(`http://localhost/wp5/?p=${id}`, { waitUntil:'networkidle' });
   const toc = page.locator('.editorial-toc'); await toc.waitFor();
   if (await toc.locator('a').count() !== 2 || await page.locator('#existing-anchor').count() !== 1) throw new Error('Article headings or authored anchor missing');
   for (const link of await toc.locator('a').all()) { const href = await link.getAttribute('href'); if (await page.locator(`[id="${href.slice(1)}"]`).count() !== 1) throw new Error('TOC target not unique'); await link.click(); if (!page.url().endsWith(href)) throw new Error('TOC navigation failed'); }
   await toc.scrollIntoViewIfNeeded(); await page.screenshot({path:`${out}/${width}-article-toc-fixture.png`});
   const products = page.locator('.editorial-products'); await products.waitFor(); await products.scrollIntoViewIfNeeded(); await page.screenshot({path:`${out}/${width}-article-products-fixture.png`});
   if (await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth)) throw new Error('Article overflow');
   await page.close(); console.log(`${width}: native TOC, authored anchor and selected product passed`);
  }
 } finally { if (browser) await browser.close(); console.log(fixture('cleanup',id)); }
})().catch(error => { console.error(error.message); process.exitCode=1; });

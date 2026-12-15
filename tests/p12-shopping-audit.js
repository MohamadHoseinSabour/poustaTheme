/* Local guest audit: capture live UI and remove only the identified test session. */
const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');
const fs = require('fs');
const assert = require('assert');
const base = 'http://localhost/wp5';
const out = 'C:/Users/mmhhs/.codex/pousta-p12-audit';

(async () => {
  fs.mkdirSync(out, { recursive: true });
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      let identity;
      try {
        const page = await context.newPage();
        await page.goto(`${base}/`, { waitUntil: 'domcontentloaded' });
        const discovery = await (await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin: 'dry', concern: 'hydration', time: 'both', budget: null } })).json();
        const item = discovery.slots.flatMap((slot) => slot.items).find((candidate) => candidate.choices.some((choice) => choice.id === 0));
        assert(item, 'No existing eligible simple product for the guest cart');
        const opener = width === 390 ? page.locator('.bottom-routine') : page.locator('#routine-builder [data-drawer="pousta-routine"]');
        await opener.click();
        const drawer = page.locator('#pousta-routine');
        await drawer.locator('select[name="skin"]').selectOption('dry');
        await drawer.locator('select[name="concern"]').selectOption('hydration');
        await drawer.locator('button[type="submit"]').click();
        await drawer.getByText('روتین صبح', { exact: true }).waitFor();
        await drawer.locator('.routine-slot').first().scrollIntoViewIfNeeded();
        await page.screenshot({ path: `${out}/${width}-routine-populated.png` });
        await drawer.getByText('روتین شب', { exact: true }).scrollIntoViewIfNeeded();
        await page.screenshot({ path: `${out}/${width}-routine-pm.png` });
        await page.keyboard.press('Escape');
        const toggle = page.locator(`[data-wishlist-toggle="${item.id}"]`).first();
        if (await toggle.count()) {
          await toggle.waitFor({ state: 'visible' });
          await page.waitForFunction((id) => !document.querySelector(`[data-wishlist-toggle="${id}"]`).disabled, item.id);
          await toggle.click();
          const wish = page.locator('[data-drawer="pousta-wishlist"]').filter({ visible: true }).first();
          await wish.click();
          await page.locator('#pousta-wishlist [data-wishlist-products] .pousta-card').first().waitFor();
          await page.screenshot({ path: `${out}/${width}-wishlist-populated.png` });
          await page.keyboard.press('Escape');
        }
        const cartUrl = await page.locator('[data-routine]').getAttribute('data-cart');
        const initial = await context.request.get(`${base}/wp-json/wc/store/v1/cart`);
        const nonce = initial.headers().nonce;
        const boot = await (await context.request.post(`${base}/wp-admin/admin-ajax.php`, { headers: { Origin: 'http://localhost' }, form: { action: 'pousta_routine_bootstrap' } })).json();
        assert(boot.success, 'Guest session bootstrap failed');
        const cookie = (await context.cookies()).find((entry) => entry.name.startsWith('wp_woocommerce_session_'));
        assert(cookie, 'Guest session cookie missing');
        let decoded = cookie.value;
        for (let i = 0; i < 3 && !decoded.includes('|'); i += 1) decoded = decodeURIComponent(decoded);
        identity = { session: decoded.split('|')[0], token: boot.data.token, operations: [boot.data.operation] };
        const added = await context.request.post(`${base}/wp-json/wc/store/v1/cart/add-item`, { headers: { Nonce: nonce, Origin: 'http://localhost' }, data: { id: item.id, quantity: 1 } });
        assert(added.ok(), `Guest cart add HTTP ${added.status()}`);
        await page.goto(cartUrl, { waitUntil: 'domcontentloaded' });
        await page.locator('.wc-block-cart-items__row, .shop_table .cart_item').first().waitFor({ timeout: 30000 });
        await page.locator('.wc-block-components-totals-item__value, .cart_totals .amount').first().waitFor({ timeout: 30000 });
        await page.waitForFunction(() => !document.querySelector('.wc-block-components-skeleton, .wc-block-cart__skeleton, .is-loading'));
        await page.evaluate(() => document.fonts.ready);
        await page.screenshot({ path: `${out}/${width}-cart-populated.png` });
        await page.goto(`${base}/?page_id=10`, { waitUntil: 'domcontentloaded' });
        await page.evaluate(() => document.fonts.ready);
        await page.screenshot({ path: `${out}/${width}-checkout-guest-populated.png`, mask: [page.locator('input, textarea, #customer_details')] });
        console.log(`${width}: populated native cart and guest checkout entry captured; no order submitted.`);
      } finally {
        if (identity) {
          const clean = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar', '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-clean.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify(identity), encoding: 'utf8', windowsHide: true });
          if (clean.status !== 0) throw new Error(`Identified guest session cleanup failed (${clean.status}).`);
          console.log(clean.stdout.trim());
        }
        await context.close();
      }
    }
  } finally { await browser.close(); }
})().catch((error) => { console.error(error.message); process.exitCode = 1; });

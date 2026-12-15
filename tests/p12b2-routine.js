/* Real native cart, replay recovery and targeted cleanup of the generated guest session. */
const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b2-review';
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 } });
      const page = await context.newPage();
      let authPromise;
      page.on('response', response => { if ((response.request().postData() || '').includes('action=pousta_routine_bootstrap')) authPromise = response.json(); });
      try {
        await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
        await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
        const dialog = page.locator('#pousta-routine');
        await dialog.locator('select[name="skin"]').selectOption('dry');
        await dialog.locator('select[name="concern"]').selectOption('hydration');
        await dialog.locator('button[type="submit"]').click();
        await dialog.getByText('روتین صبح', { exact: true }).waitFor();
        const slot = dialog.locator('.routine-slot').first();
        if (await slot.locator('select').first().locator('option').count() > 1) await slot.locator('select').first().selectOption({ index: 1 });
        await slot.locator('input[type="number"]').fill('2');
        await dialog.screenshot({ path: `${out}/${width}-routine-quantity.png` });
        let dropped = false;
        await page.route('**/wp-admin/admin-ajax.php', async route => {
          if (!dropped && (route.request().postData() || '').includes('action=pousta_routine_add')) { dropped = true; await route.fetch(); await route.abort(); }
          else await route.continue();
        });
        await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
        await dialog.getByRole('status').filter({ hasText: 'نتیجه دریافت نشد' }).waitFor({ timeout: 20000 });
        await dialog.getByRole('status').scrollIntoViewIfNeeded();
        await page.screenshot({ path: `${out}/${width}-routine-recovery-status.png` });
        await dialog.getByRole('button', { name: 'سبد را بررسی کردم؛ بازنشانی روتین' }).scrollIntoViewIfNeeded();
        await dialog.getByRole('button', { name: 'سبد را بررسی کردم؛ بازنشانی روتین' }).focus();
        if (!await dialog.getByRole('button', { name: 'سبد را بررسی کردم؛ بازنشانی روتین' }).evaluate(node => node === document.activeElement)) throw new Error('Recovery reset not keyboard reachable');
        await page.screenshot({ path: `${out}/${width}-routine-recovery-reset.png` });
        await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
        const status = dialog.getByRole('status').filter({ hasText: 'محصول افزوده شد' });
        await status.waitFor({ timeout: 20000 });
        if ((await status.innerText()).startsWith('0 ')) throw new Error('No routine item added');
        await dialog.screenshot({ path: `${out}/${width}-routine-success.png` });
        await page.keyboard.press('Escape');
        await page.locator('[data-drawer="pousta-cart"]').first().click();
        await page.locator('#pousta-cart').screenshot({ path: `${out}/${width}-mini-cart.png` });
        const cart = await (await context.request.get('http://localhost/wp5/wp-json/wc/store/v1/cart')).json();
        if (!cart.items.length) throw new Error('Native cart is empty after routine');
        await page.goto('http://localhost/wp5/cart/', { waitUntil: 'networkidle' });
        await page.locator('.wc-block-cart-items__row, .shop_table .cart_item').first().waitFor();
        await page.waitForFunction(() => !document.querySelector('.wc-block-components-skeleton, .wc-block-cart__skeleton, .is-loading'));
        await page.locator('.wc-block-components-totals-item__value, .cart_totals .amount').first().waitFor();
        await page.waitForFunction(() => [...document.querySelectorAll('[class*="skeleton"]')].every(node => !node.getClientRects().length));
        await page.screenshot({ path: `${out}/${width}-cart-populated.png` });
        await page.goto('http://localhost/wp5/checkout/', { waitUntil: 'networkidle' });
        await page.locator('[data-pousta-auth], .pousta-auth-required').first().waitFor();
        if (!/checkout|my-account/.test(page.url())) throw new Error('Unexpected guest checkout redirect');
        await page.screenshot({ path: `${out}/${width}-guest-checkout.png` });
        console.log(`${width}: real cart, lost-response retry and generated session checked.`);
      } finally {
        if (authPromise) {
          const auth = (await authPromise).data;
          const cookie = (await context.cookies()).find(entry => entry.name.startsWith('wp_woocommerce_session_'));
          if (!cookie || !auth) throw new Error('Cannot identify guest session for cleanup');
          let value = cookie.value;
          for (let i = 0; i < 3 && !value.includes('|'); i++) value = decodeURIComponent(value);
          const identity = { session: value.split('|')[0], token: auth.token, operations: [auth.operation] };
          const clean = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar', '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-clean.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify(identity), encoding: 'utf8', windowsHide: true });
          if (clean.status !== 0) throw new Error('Identified guest cleanup failed');
          console.log(clean.stdout.trim());
        }
        await context.close();
      }
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

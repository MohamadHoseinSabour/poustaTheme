/* Exercise the real card link with a fresh guest session and scoped cleanup. */
const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');
const assert = require('assert');
const base = 'http://localhost/wp5';
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 } });
      let identity;
      try {
        const page = await context.newPage();
        await page.goto(`${base}/`, { waitUntil: 'domcontentloaded' });
        const boot = await (await context.request.post(`${base}/wp-admin/admin-ajax.php`, { headers: { Origin: 'http://localhost' }, form: { action: 'pousta_routine_bootstrap' } })).json();
        assert(boot.success, 'Guest session bootstrap failed');
        const cookie = (await context.cookies()).find((entry) => entry.name.startsWith('wp_woocommerce_session_'));
        assert(cookie, 'Guest session cookie missing');
        let decoded = cookie.value;
        for (let i = 0; i < 3 && !decoded.includes('|'); i += 1) decoded = decodeURIComponent(decoded);
        identity = { session: decoded.split('|')[0], token: boot.data.token, operations: [boot.data.operation] };
        const add = page.locator('.home-products .card-add').first();
        await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), add.click()]);
        const cart = await (await context.request.get(`${base}/wp-json/wc/store/v1/cart`)).json();
        assert(cart.items.length > 0, 'The actual product-card add link did not populate the cart');
        console.log(`${width}: actual card add link populated native cart.`);
      } finally {
        if (identity) {
          const result = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar', '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-clean.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify(identity), encoding: 'utf8', windowsHide: true });
          if (result.status !== 0) throw new Error('Identified guest-session cleanup failed');
          console.log(result.stdout.trim());
        }
        await context.close();
      }
    }
  } finally { await browser.close(); }
})().catch((error) => { console.error(error.message); process.exitCode = 1; });

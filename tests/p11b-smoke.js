const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 } });
      const page = await context.newPage();
      const external = [];
      const errors = [];
      let authPromise;
      page.on('response', (response) => {
        if ((response.request().postData() || '').includes('action=pousta_routine_bootstrap')) authPromise = response.json();
      });
      page.on('request', (r) => { if (/^https?:/.test(r.url()) && new URL(r.url()).host !== 'localhost') external.push(new URL(r.url()).origin); });
      page.on('pageerror', (e) => errors.push(e.message));
      await page.goto('http://localhost/wp5/', { waitUntil: 'domcontentloaded' });
      const quiz = page.locator('[data-quiz]');
      await quiz.locator('input[value="normal"]').check();
      await quiz.locator('[data-quiz-next]').click();
      await quiz.locator('input[value="oil"]').check();
      await quiz.locator('button[type="submit"]').click();
      await quiz.locator('[data-quiz-catalog]:visible').waitFor();
      await quiz.locator('[data-routine-from-quiz]').click();
      const dialog = page.locator('#pousta-routine');
      if (await dialog.locator('select[name="skin"]').inputValue() !== 'normal' || await dialog.locator('select[name="concern"]').inputValue() !== 'oil') throw new Error('Transient quiz transfer failed');
      await page.keyboard.press('Escape');
      await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
      await dialog.locator('select[name="skin"]').selectOption('dry');
      await dialog.locator('select[name="concern"]').selectOption('hydration');
      await dialog.locator('select[name="time"]').selectOption('both');
      await dialog.locator('button[type="submit"]').click();
      await dialog.getByText('روتین صبح', { exact: true }).waitFor();
      if (await dialog.locator('.routine-slot').count() !== 5) throw new Error('Expected five ordered slots');
      let dropped = false;
      await page.route('**/wp-admin/admin-ajax.php', async (route) => {
        if (!dropped && (route.request().postData() || '').includes('action=pousta_routine_add')) {
          dropped = true;
          await route.fetch();
          await route.abort();
        } else await route.continue();
      });
      await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
      await dialog.getByRole('status').filter({ hasText: 'نتیجه دریافت نشد' }).waitFor({ timeout: 20000 });
      await page.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11c-review/${width}-lost-response.png` });
      await page.keyboard.press('Escape');
      await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
      await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
      await dialog.getByRole('status').filter({ hasText: 'محصول افزوده شد' }).waitFor({ timeout: 20000 });
      const status = await dialog.getByRole('status').innerText();
      if (status.startsWith('0 ')) throw new Error(`No product added: ${status}`);
      if (!(await page.locator('[data-routine-minicart]').innerText()).trim()) throw new Error('Mini cart is empty');
      const nativeCart = await (await context.request.get('http://localhost/wp5/wp-json/wc/store/v1/cart')).json();
      if (nativeCart.items.length !== 3 || nativeCart.items.some((item) => item.quantity !== 1) || nativeCart.items_count !== 3) throw new Error('Shared morning/evening products were not deduplicated');
      const itemSum = nativeCart.items.reduce((sum, item) => sum + Number(item.totals.line_total), 0);
      if (itemSum !== Number(nativeCart.totals.total_items)) throw new Error('Native cart item total is inconsistent');
      if ((await page.locator('.shell-cart .cart-count').innerText()).trim() !== new Intl.NumberFormat('fa-IR').format(nativeCart.items_count)) throw new Error('Header cart count not refreshed');
      const metrics = await page.evaluate(() => { const drawer = document.querySelector('#pousta-routine'); return { dir: document.documentElement.dir, overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth, drawerOverflow: drawer.scrollWidth > drawer.clientWidth }; });
      if (metrics.dir !== 'rtl' || metrics.overflow || metrics.drawerOverflow || external.length || errors.length) throw new Error(JSON.stringify({ metrics, external, errors }));
      await dialog.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11b-${width}.png` });
      await page.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11c-review/${width}-full-success.png` });
      await page.keyboard.press('Escape');
      if (await dialog.isVisible()) throw new Error('Escape did not close drawer');
      if (!(await page.locator('#routine-builder [data-drawer="pousta-routine"]').evaluate((el) => el === document.activeElement))) throw new Error('Focus did not return to routine opener');
      await page.goto(await dialog.locator('[data-routine]').getAttribute('data-cart'), { waitUntil: 'domcontentloaded' });
      await page.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11c-review/${width}-native-cart.png` });
      console.log(`${width}: routine UI, native guest cart, RTL and overflow passed (${status})`);
      const auth = (await authPromise).data;
      const sessionCookie = (await context.cookies()).find((cookie) => cookie.name.startsWith('wp_woocommerce_session_'));
      let decoded = sessionCookie.value;
      for (let i = 0; i < 3 && !decoded.includes('|'); i += 1) decoded = decodeURIComponent(decoded);
      const identity = { session: decoded.split('|')[0], token: auth.token, operations: [auth.operation] };
      const clean = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar', '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-clean.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify(identity), encoding: 'utf8', windowsHide: true });
      if (clean.status !== 0) throw new Error(`Fixture cleanup failed (${clean.status}).`);
      await context.close();
    }
  } finally { await browser.close(); }
})().catch((e) => { console.error(e); process.exitCode = 1; });

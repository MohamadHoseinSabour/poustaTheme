/* Focused quiz contrast and populated guest checkout evidence on the local site. */
const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b2-minor';
const fs = require('fs');
fs.mkdirSync(out, { recursive: true });
const luminance = rgb => {
  const channels = rgb.match(/\d+/g).slice(0, 3).map(Number).map(value => {
    const x = value / 255;
    return x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
};
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const page = await context.newPage();
      let authPromise;
      page.on('response', response => { if ((response.request().postData() || '').includes('action=pousta_routine_bootstrap')) authPromise = response.json(); });
      try {
        await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
        await page.locator('#skin-quiz [data-drawer="pousta-quiz"]').click();
        const quiz = page.locator('#pousta-quiz');
        for (const empty of [false, true]) {
          if (empty) await quiz.locator('[data-quiz-restart]').click();
          await quiz.locator('input[value="normal"]').check();
          await quiz.locator('[data-quiz-next]').click();
          await quiz.locator('input[value="oil"]').check();
          if (empty) await quiz.locator('input[name="budget"]').fill('0.01');
          const reply = page.waitForResponse(response => response.url().includes('/pousta/v1/quiz') && response.request().method() === 'POST');
          await quiz.locator('button[type="submit"]').click();
          const data = await (await reply).json();
          const link = quiz.locator('[data-quiz-catalog]');
          await link.waitFor({ state: 'visible' });
          const cards = await quiz.locator('[data-quiz-result] .pousta-card').count();
          if (empty ? cards !== 0 : cards === 0) throw new Error(`Unexpected quiz result count ${cards}`);
          const dest = new URL(await link.getAttribute('href'), page.url());
          if (dest.href !== data.url || !dest.pathname.endsWith('/shop/') || !dest.searchParams.has('pousta_skin') || !dest.searchParams.has('pousta_concern') || (empty && dest.searchParams.get('max_price') !== '0.01')) throw new Error(`Invalid filtered destination ${dest.href}`);
          await link.scrollIntoViewIfNeeded();
          await page.keyboard.press('Tab');
          await link.focus();
          const style = await link.evaluate(el => ({ color: getComputedStyle(el).color, background: getComputedStyle(el.closest('dialog')).backgroundColor, outline: getComputedStyle(el).outlineStyle, width: getComputedStyle(el).outlineWidth, focused: document.activeElement === el }));
          const a = luminance(style.color), b = luminance(style.background);
          const contrast = (Math.max(a, b) + .05) / (Math.min(a, b) + .05);
          if (contrast < 4.5 || !style.focused || style.outline === 'none' || parseFloat(style.width) < 2) throw new Error(`Quiz link contrast/focus failed: ${JSON.stringify(style)} ${contrast}`);
          await page.screenshot({ path: `${out}/${width}-quiz-${empty ? 'empty' : 'populated'}.png` });
          console.log(`${width} quiz ${empty ? 'empty' : 'populated'}: ${contrast.toFixed(2)}:1; destination and focus passed`);
        }
        await page.keyboard.press('Escape');
        await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
        const routine = page.locator('#pousta-routine');
        await routine.locator('select[name="skin"]').selectOption('dry');
        await routine.locator('select[name="concern"]').selectOption('hydration');
        await routine.locator('button[type="submit"]').click();
        await routine.getByText('روتین صبح', { exact: true }).waitFor();
        await routine.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
        const status = routine.getByRole('status').filter({ hasText: 'محصول افزوده شد' });
        await status.waitFor({ timeout: 20000 });
        if ((await status.innerText()).startsWith('0 ')) throw new Error('No product was added');
        const cart = await (await context.request.get('http://localhost/wp5/wp-json/wc/store/v1/cart')).json();
        if (!cart.items.length) throw new Error('Guest cart is empty');
        await page.goto('http://localhost/wp5/checkout/', { waitUntil: 'networkidle' });
        if (!new URL(page.url()).pathname.endsWith('/checkout/')) throw new Error(`Checkout redirected: ${page.url()}`);
        const gate = page.locator('main [data-pousta-auth][data-return*="checkout"]');
        await gate.waitFor({ state: 'visible' });
        if (!await gate.locator('[data-auth-phone]').isVisible()) throw new Error('OTP phone form missing');
        const denied = await context.request.get('http://localhost/wp5/wp-json/wc/store/v1/checkout');
        if (denied.status() !== 401) throw new Error(`Guest Store API checkout not blocked: ${denied.status()}`);
        const still = await (await context.request.get('http://localhost/wp5/wp-json/wc/store/v1/cart')).json();
        if (!still.items.length) throw new Error('Cart not preserved at OTP gate');
        await gate.scrollIntoViewIfNeeded();
        await page.screenshot({ path: `${out}/${width}-guest-checkout.png` });
        console.log(`${width} checkout: ${cart.items.length} native cart item(s), OTP gate, 401 and cart preservation passed`);
      } finally {
        if (authPromise) {
          const auth = (await authPromise).data;
          const cookie = (await context.cookies()).find(entry => entry.name.startsWith('wp_woocommerce_session_'));
          if (!cookie || !auth) throw new Error('Cannot identify disposable guest session');
          let value = cookie.value;
          for (let i = 0; i < 3 && !value.includes('|'); i++) value = decodeURIComponent(value);
          const identity = { session: value.split('|')[0], token: auth.token, operations: [auth.operation] };
          const clean = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar', '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-clean.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify(identity), encoding: 'utf8', windowsHide: true });
          if (clean.status !== 0) throw new Error(`Identified guest cleanup failed: ${clean.stderr}`);
          console.log(clean.stdout.trim());
        }
        await context.close();
      }
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

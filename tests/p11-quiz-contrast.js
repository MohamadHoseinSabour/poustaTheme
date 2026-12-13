/* Focused local visual check. Creates and removes only its own guest cart session. */
const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');
const fs = require('fs');
const assert = require('assert');

const base = 'http://localhost/wp5';
const directory = 'C:/Users/mmhhs/.codex/pousta-p11-quiz-correction';
fs.mkdirSync(directory, { recursive: true });

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 } });
      let identity;
      try {
        const page = await context.newPage();
        await page.goto(`${base}/`, { waitUntil: 'domcontentloaded' });
        await page.evaluate(() => document.fonts.ready);
        const quiz = page.locator('[data-quiz]');
        const measure = async (locator) => locator.evaluate((element) => {
          const parse = (value) => value.match(/[\d.]+/g).map(Number);
          const background = (node) => {
            for (let current = node; current; current = current.parentElement) {
              const color = parse(getComputedStyle(current).backgroundColor);
              if (color.length < 4 || color[3] === 1) return color.slice(0, 3);
            }
            return [255, 255, 255];
          };
          const luminance = (rgb) => rgb.reduce((sum, value, index) => {
            const channel = value / 255;
            return sum + [0.2126, 0.7152, 0.0722][index] * (channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4);
          }, 0);
          const style = getComputedStyle(element);
          const fg = parse(style.color).slice(0, 3);
          const bg = background(element);
          const values = [luminance(fg), luminance(bg)].sort((a, b) => b - a);
          const focusValues = [luminance(parse(style.outlineColor).slice(0, 3)), luminance(bg)].sort((a, b) => b - a);
          const outer = background(element.parentElement);
          const outerValues = [luminance(parse(style.outlineColor).slice(0, 3)), luminance(outer)].sort((a, b) => b - a);
          const borderValues = [luminance(parse(style.borderTopColor).slice(0, 3)), luminance(bg)].sort((a, b) => b - a);
          return { text: element.innerText, fg: style.color, bg: `rgb(${bg.join(', ')})`, ratio: (values[0] + 0.05) / (values[1] + 0.05), outline: style.outlineColor, outlineStyle: style.outlineStyle, focusRatio: (focusValues[0] + 0.05) / (focusValues[1] + 0.05), outerFocusRatio: (outerValues[0] + 0.05) / (outerValues[1] + 0.05), borderRatio: (borderValues[0] + 0.05) / (borderValues[1] + 0.05) };
        });
        const check = async (locator, description) => {
          const value = await measure(locator);
          assert(value.ratio >= 4.5, `${description} contrast ${value.ratio.toFixed(2)}: ${value.fg} on ${value.bg}`);
          console.log(`${width} ${description}: ${value.fg} on ${value.bg}, ${value.ratio.toFixed(2)}:1`);
        };
        await check(quiz.locator('[data-quiz-progress]'), 'progress');
        for (const label of await quiz.locator('[data-quiz-stage="1"] label').all()) await check(label, 'stage 1 option');
        const border = await measure(quiz.locator('[data-quiz-stage="1"] label').first());
        assert(border.borderRatio >= 3, `Option border contrast ${border.borderRatio.toFixed(2)} is below 3:1`);
        console.log(`${width} option border: ${border.borderRatio.toFixed(2)}:1`);
        await quiz.locator('input[value="dry"]').check();
        await check(quiz.locator('input[value="dry"]').locator('..'), 'selected option');
        await quiz.locator('input[value="dry"]').focus();
        await page.keyboard.press('ArrowDown');
        const focused = quiz.locator('input[name="skin"]:focus-visible');
        assert(await focused.count(), 'Radio focus indicator was not keyboard-visible');
        const focusInfo = await measure(focused);
        assert.notStrictEqual(focusInfo.outlineStyle, 'none', 'Radio focus outline missing');
        assert(focusInfo.focusRatio >= 3, `Radio focus contrast ${focusInfo.focusRatio.toFixed(2)} is below 3:1`);
        console.log(`${width} radio focus: ${focusInfo.outline} against ${focusInfo.bg}, ${focusInfo.focusRatio.toFixed(2)}:1`);
        const outerFocus = await measure(focused.locator('..'));
        assert.notStrictEqual(outerFocus.outlineStyle, 'none', 'Option focus outline missing');
        assert(outerFocus.outerFocusRatio >= 3, `Option outline contrast ${outerFocus.outerFocusRatio.toFixed(2)} is below 3:1`);
        console.log(`${width} option outer focus: ${outerFocus.outerFocusRatio.toFixed(2)}:1`);
        await quiz.screenshot({ path: `${directory}/${width}-quiz-stage-1.png` });
        await quiz.locator('[data-quiz-next]').click();
        for (const label of await quiz.locator('[data-quiz-stage="2"] label').all()) await check(label, 'stage 2 option or budget');
        await check(quiz.locator('#pousta-quiz-budget'), 'budget input');
        const submit = quiz.locator('button[type="submit"]');
        await check(submit, 'submit button');
        await submit.evaluate((button) => { button.disabled = true; });
        await check(submit, 'disabled button');
        await submit.evaluate((button) => { button.disabled = false; });
        const disabled = quiz.locator('input[value="hydration"]');
        await disabled.evaluate((input) => { input.disabled = true; });
        await check(disabled.locator('..'), 'disabled option');
        await check(disabled, 'disabled input');
        await disabled.evaluate((input) => { input.disabled = false; });
        await disabled.check();
        await check(disabled.locator('..'), 'selected stage 2 option');
        await quiz.screenshot({ path: `${directory}/${width}-quiz-stage-2.png` });
        await quiz.locator('button[type="submit"]').click();
        await quiz.locator('[data-quiz-catalog]:visible').waitFor({ timeout: 20000 });
        await page.evaluate(() => document.fonts.ready);
        const firstCard = quiz.locator('[data-quiz-result] .pousta-card').first();
        if (await firstCard.count()) await check(firstCard.locator('.card-copy a').first(), 'result product link');
        await quiz.screenshot({ path: `${directory}/${width}-quiz-stage-3.png` });

        const discovery = await (await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin: 'dry', concern: 'hydration', time: 'both', budget: null } })).json();
        const item = discovery.slots.flatMap((slot) => slot.items).find((candidate) => candidate.choices.some((choice) => choice.id === 0));
        assert(item, 'No public simple demo product available for cart screenshot');
        const cartUrl = await page.locator('[data-routine]').getAttribute('data-cart');
        const initialCart = await context.request.get(`${base}/wp-json/wc/store/v1/cart`);
        const nonce = initialCart.headers().nonce;
        const bootstrapResponse = await context.request.post(`${base}/wp-admin/admin-ajax.php`, { headers: { Origin: 'http://localhost' }, form: { action: 'pousta_routine_bootstrap' } });
        const bootstrap = await bootstrapResponse.json();
        assert(bootstrap.success, 'Cart fixture bootstrap failed');
        const cookie = (await context.cookies()).find((entry) => entry.name.startsWith('wp_woocommerce_session_'));
        assert(cookie, 'Guest cart cookie missing');
        let decoded = cookie.value;
        for (let i = 0; i < 3 && !decoded.includes('|'); i += 1) decoded = decodeURIComponent(decoded);
        identity = { session: decoded.split('|')[0], token: bootstrap.data.token, operations: [bootstrap.data.operation] };
        const added = await context.request.post(`${base}/wp-json/wc/store/v1/cart/add-item`, { headers: { Nonce: nonce, Origin: 'http://localhost' }, data: { id: item.id, quantity: 1 } });
        assert(added.ok(), `Native cart addition failed: ${added.status()}`);
        const actualCart = await added.json();
        assert(actualCart.items.length > 0 && Number(actualCart.totals.total_items) >= 0, 'Native cart missing item or totals');
        await page.goto(cartUrl, { waitUntil: 'domcontentloaded' });
        await page.locator('.wc-block-cart-items__row, .shop_table .cart_item').first().waitFor({ timeout: 30000 });
        await page.locator('.wc-block-components-totals-item__value, .cart_totals .amount').first().waitFor({ timeout: 30000 });
        await page.waitForFunction(() => !document.querySelector('.wc-block-components-skeleton, .wc-block-cart__skeleton, .is-loading'));
        await page.evaluate(() => document.fonts.ready);
        const rendered = await page.locator('body').innerText();
        assert(rendered.includes(item.name), 'Loaded cart does not show the actual product');
        await page.screenshot({ path: `${directory}/${width}-native-cart-loaded.png`, fullPage: true });
        console.log(`${width} native cart: real item, prices and totals rendered; no loading skeleton.`);
      } finally {
        if (identity) {
          const clean = spawnSync('X:/apps/wamp/bin/php/php8.2.29/php.exe', ['X:/apps/wamp/bin/wp-cli/wp-cli.phar', '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-clean.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify(identity), encoding: 'utf8', windowsHide: true });
          if (clean.status !== 0) throw new Error(`Identified guest cart cleanup failed (${clean.status}).`);
          console.log(clean.stdout.trim());
        }
        await context.close();
      }
    }
  } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });

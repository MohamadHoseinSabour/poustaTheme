/* P12-C focused functional regressions covering media, shopping, cart/coupon, checkout, quiz/routine, account and editorial. */
'use strict';
const fs = require('fs');
const os = require('os');
const path = require('path');
const crypto = require('crypto');
const net = require('net');
const { spawn, spawnSync } = require('child_process');
const { chromium } = require('@playwright/test');

const root = path.resolve(__dirname, '..');
const php = 'X:/apps/wamp/bin/php/php8.2.29/php.exe';
const cli = 'X:/apps/wamp/bin/wp-cli/wp-cli.phar';
const wp = 'X:/apps/wamp/www/wp5';
const base = 'http://localhost/wp5';
const outDir = 'C:/Users/mmhhs/.codex/pousta-p12c-review';
fs.mkdirSync(outDir, { recursive: true });

function check(cond, msg) {
  if (!cond) throw new Error(msg);
}

function cleanGuestSession(sessionId) {
  if (!sessionId || !/^t_[a-f0-9]{30}$/.test(sessionId)) return;
  spawnSync(php, [cli, '--path=' + wp, 'eval', `wc_load_cart(); if ( WC()->session instanceof WC_Session_Handler ) { WC()->session->delete_session( '${sessionId}' ); }`], { encoding: 'utf8', windowsHide: true });
}

async function waitImagesIn(locator) {
  await locator.evaluateAll(async (imgs) => {
    await Promise.all(imgs.map((img) => {
      if (img.complete && img.naturalWidth > 0) return null;
      return new Promise((res) => {
        img.addEventListener('load', res, { once: true });
        img.addEventListener('error', res, { once: true });
        setTimeout(res, 6000);
      });
    }));
  });
}

async function runPublicShoppingAndMedia(browser) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  const errors = [];
  const external = [];
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('request', (r) => {
    try {
      const u = new URL(r.url());
      if (/^https?:$/.test(u.protocol) && u.hostname !== 'localhost') external.push(u.hostname);
    } catch (_) {}
  });

  const marker = crypto.randomBytes(16).toString('hex');
  const couponCode = 'p09b-' + crypto.randomBytes(10).toString('hex');
  const couponEnv = { ...process.env, WP_ENVIRONMENT_TYPE: 'local', POUSTA_OTP_IDENTITY_KEY: crypto.randomBytes(32).toString('hex') };
  const couponInput = { phone: '09912345678', ip: '127.0.0.1', marker, coupon: couponCode };
  let sessionId = '';
  let couponCreated = false;

  try {
    // 1. Homepage hero, fonts, below-fold media, quiz & routine.
    await page.goto(`${base}/`, { waitUntil: 'networkidle' });
    await page.evaluate(() => document.fonts.ready);
    const fontsOk = await page.evaluate(() => document.fonts.check('400 14px YekanBakh') && document.fonts.check('700 14px YekanBakh'));
    check(fontsOk, 'Local YekanBakh 400/700 fonts did not load');

    const heroImg = await page.locator('#hero .home-slide').first().locator('img').first().evaluate((img) => ({
      complete: img.complete,
      naturalWidth: img.naturalWidth,
      loading: img.getAttribute('loading'),
      fetchpriority: img.getAttribute('fetchpriority'),
    }));
    check(heroImg.complete && heroImg.naturalWidth > 0 && heroImg.loading === 'eager' && heroImg.fetchpriority === 'high', `Unexpected hero image state: ${JSON.stringify(heroImg)}`);

    for (const section of ['#our-story', '#customer-gallery', '#magazine']) {
      const el = page.locator(section);
      await el.scrollIntoViewIfNeeded();
      await waitImagesIn(el.locator('img'));
      const broken = await el.locator('img').evaluateAll((imgs) => imgs.filter((i) => !i.complete || i.naturalWidth === 0).length);
      check(broken === 0, `${section} had ${broken} broken/unloaded images after scroll`);
    }
    await page.locator('#magazine').scrollIntoViewIfNeeded();
    await page.screenshot({ path: `${outDir}/1280-home-magazine-verified.png` });
    console.log('Homepage hero, fonts, below-fold lazy media (#magazine/#our-story/#customer-gallery) passed');

    // Quiz -> Routine entry.
    await page.locator('#consultation-hub [data-drawer="pousta-quiz"]').click();
    const quiz = page.locator('#pousta-quiz');
    await quiz.waitFor({ state: 'visible' });
    await quiz.locator('input[value="dry"]').check();
    await quiz.locator('[data-quiz-next]').click();
    await quiz.locator('input[value="hydration"]').check();
    await quiz.locator('button[type="submit"]').click();
    await quiz.locator('[data-quiz-catalog]').waitFor({ state: 'visible' });
    await quiz.locator('[data-routine-from-quiz]').click();
    const routine = page.locator('#pousta-routine');
    await routine.waitFor({ state: 'visible' });
    await routine.locator('[data-routine] button[type="submit"]').click();
    await routine.getByText('روتین صبح', { exact: true }).waitFor();
    await page.keyboard.press('Escape');
    console.log('Quiz and routine drawer entry passed');

    // 2. Shop filtering.
    await page.goto(`${base}/shop/`, { waitUntil: 'networkidle' });
    await page.locator('.catalog-filter-button').click();
    const filterDrawer = page.locator('#pousta-filters');
    await filterDrawer.waitFor({ state: 'visible' });
    const concernSelect = filterDrawer.locator('select[name="pousta_concern"]');
    const firstOpt = await concernSelect.locator('option:not([value=""])').first().getAttribute('value');
    check(firstOpt, 'No shop concern filter option found');
    await concernSelect.selectOption(firstOpt);
    await Promise.all([page.waitForURL(/pousta_concern=/), filterDrawer.locator('.catalog-apply').click()]);
    check((await page.locator('.pousta-card').count()) > 0, 'Filtered shop returned zero products');
    console.log('Shop filtering passed');

    // 3. Simple & variable product purchase + product images + wishlist + mini-cart.
    await page.goto(`${base}/product/%d9%86%d9%85%d9%88%d9%86%d9%87-%d9%86%d9%85%d8%a7%db%8c%d8%b4%db%8c-%d9%85%d8%b1%d8%b7%d9%88%d8%a8%da%a9%d9%86%d9%86%d8%af%d9%87-1/`, { waitUntil: 'networkidle' });
    const simpleImgOk = await page.locator('.woocommerce-product-gallery img').first().evaluate((img) => img.complete && img.naturalWidth > 0);
    check(simpleImgOk, 'Simple product gallery image failed to load');
    await page.locator('form.cart button[type="submit"]').click();
    await page.waitForLoadState('networkidle');

    // Extract WC guest session cookie for guaranteed cleanup.
    const sessCookie = (await ctx.cookies()).find((c) => c.name.startsWith('wp_woocommerce_session_'));
    if (sessCookie) {
      let val = sessCookie.value;
      for (let i = 0; i < 3 && !val.includes('|'); i++) val = decodeURIComponent(val);
      sessionId = val.split('|')[0];
    }

    // Variable product.
    await page.goto(`${base}/product/%d9%86%d9%85%d9%88%d9%86%d9%87-%d9%86%d9%85%d8%a7%db%8c%d8%b4%db%8c-%d8%b6%d8%af%d8%a2%d9%81%d8%aa%d8%a7%d8%a8-2/`, { waitUntil: 'networkidle' });
    const varImgOk = await page.locator('.woocommerce-product-gallery img').first().evaluate((img) => img.complete && img.naturalWidth > 0);
    check(varImgOk, 'Variable product gallery image failed to load');
    const varForm = page.locator('form.variations_form');
    for (const sel of await varForm.locator('select').all()) {
      const opt = await sel.locator('option:not([value=""])').first().getAttribute('value');
      await sel.selectOption(opt);
    }
    await page.waitForFunction(() => Number(document.querySelector('input.variation_id')?.value) > 0);
    await varForm.locator('button.single_add_to_cart_button').click();
    await page.waitForLoadState('networkidle');

    // Wishlist toggle & drawer check.
    const wishBtn = page.locator('.pousta-product-wish').first();
    await page.waitForFunction(() => !document.querySelector('.pousta-product-wish')?.disabled);
    await wishBtn.click();
    await page.waitForFunction(() => document.querySelector('.pousta-product-wish')?.getAttribute('aria-pressed') === 'true');
    await page.locator('[data-drawer="pousta-wishlist"]').filter({ visible: true }).first().click();
    await page.locator('#pousta-wishlist .pousta-card').first().waitFor();
    await page.locator('#pousta-wishlist [data-wishlist-toggle]').first().click();
    await page.locator('#pousta-wishlist').getByText('هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.').waitFor();
    await page.keyboard.press('Escape');

    // Mini-cart check.
    await page.locator('[data-drawer="pousta-cart"]').filter({ visible: true }).first().click();
    await page.locator('#pousta-cart .woocommerce-mini-cart-item').first().waitFor();
    await page.keyboard.press('Escape');
    console.log('Simple & variable product purchase, product images, wishlist, and mini-cart passed');

    // 4. Populated native cart, quantity and coupon behavior.
    const createdCoupon = spawnSync(php, [cli, '--path=' + wp, 'eval-file', path.join(root, 'tests/p09-http-db.php')], {
      env: couponEnv, input: JSON.stringify({ mode: 'coupon-create', ...couponInput }), encoding: 'utf8', windowsHide: true,
    });
    check(createdCoupon.status === 0 && createdCoupon.stdout.trim() === 'created', 'Failed creating disposable test coupon');
    couponCreated = true;

    await page.goto(`${base}/cart/`, { waitUntil: 'networkidle' });
    await page.locator('.wc-block-cart-items__row').first().waitFor({ timeout: 20000 });
    const qtyInput = page.locator('.wc-block-components-quantity-selector__input').first();
    const initialQty = Number(await qtyInput.inputValue());
    const qtyInc = page.locator('.wc-block-components-quantity-selector__button--plus').first();
    const updateWait = page.waitForResponse((r) => r.request().method() === 'POST' && /wc\/store\/v1\/(batch|cart\/update-item)/.test(r.url()));
    await qtyInc.click();
    const updateResp = await updateWait;
    check(updateResp.ok(), `Cart quantity update failed HTTP ${updateResp.status()}`);
    await page.waitForFunction((expected) => Number(document.querySelector('.wc-block-components-quantity-selector__input')?.value) === expected, initialQty + 1);

    const couponToggle = page.locator('.wc-block-components-totals-coupon .wc-block-components-panel__button').first();
    if (await couponToggle.count()) await couponToggle.click();
    await page.locator('.wc-block-components-totals-coupon input').first().fill(couponCode);
    const couponWait = page.waitForResponse((r) => r.request().method() === 'POST' && /wc\/store\/v1\/(batch|cart\/apply-coupon)/.test(r.url()));
    await page.locator('.wc-block-components-totals-coupon__button').first().click();
    const couponResp = await couponWait;
    check(couponResp.ok(), `Coupon apply failed HTTP ${couponResp.status()}`);
    await page.locator('.wc-block-components-totals-discount').waitFor({ timeout: 15000 });
    console.log('Populated native cart quantity update and coupon behavior passed');

    // 5. Guest OTP checkout gate.
    await page.goto(`${base}/checkout/`, { waitUntil: 'networkidle' });
    await page.locator('main [data-pousta-auth][data-return*="checkout"]').waitFor({ state: 'visible' });
    const denied = await ctx.request.get(`${base}/wp-json/wc/store/v1/checkout`);
    check(denied.status() === 401, `Guest Store API checkout expected 401, got ${denied.status()}`);
    console.log('Guest OTP checkout gate and 401 Store API protection passed');

    // 6. Editorial pages & verified article-related image capture.
    await page.goto(`${base}/?pousta_journal=1`, { waitUntil: 'networkidle' });
    await waitImagesIn(page.locator('.editorial-wrap img'));
    const magBroken = await page.locator('.editorial-wrap img').evaluateAll((imgs) => imgs.filter((i) => !i.complete || i.naturalWidth === 0).length);
    check(magBroken === 0, `Magazine had ${magBroken} unloaded images`);

    await page.goto(`${base}/?p=62`, { waitUntil: 'networkidle' });
    const rel = page.locator('.editorial-grid').first();
    await rel.scrollIntoViewIfNeeded();
    await waitImagesIn(rel.locator('img'));
    const artBroken = await page.locator('.editorial-wrap img').evaluateAll((imgs) => imgs.filter((i) => !i.complete || i.naturalWidth === 0).length);
    check(artBroken === 0, `Article had ${artBroken} unloaded images`);
    await page.screenshot({ path: `${outDir}/1280-article-related-verified.png` });
    console.log('Editorial magazine and article media verification passed');

    check(errors.length === 0 && external.length === 0, `Browser errors=${errors.join(',')} external=${external.join(',')}`);
  } finally {
    if (couponCreated) {
      spawnSync(php, [cli, '--path=' + wp, 'eval-file', path.join(root, 'tests/p09-http-db.php')], {
        env: couponEnv, input: JSON.stringify({ mode: 'coupon-remove', ...couponInput }), encoding: 'utf8', windowsHide: true,
      });
    }
    cleanGuestSession(sessionId);
    await ctx.close();
  }
}

async function runAuthCheckoutAndAccount(browser) {
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'pousta-p12c-auth-'));
  const theme = path.join(temp, 'poustaTheme');
  const sink = path.join(temp, 'delivery');
  const key = crypto.randomBytes(32).toString('hex');
  const token = crypto.randomBytes(32).toString('hex');
  const phone = '099' + String(crypto.randomInt(10000000, 99999999));
  const ip = '127.' + [1, 2, 3].map(() => crypto.randomInt(1, 255)).join('.');
  const env = { ...process.env, WP_ENVIRONMENT_TYPE: 'local', POUSTA_OTP_IDENTITY_KEY: key };
  let server, context, baseline, flow = '';
  const db = (data) => {
    const r = spawnSync(php, [cli, '--path=' + wp, 'eval-file', path.join(root, 'tests/p09-http-db.php')], {
      env, input: JSON.stringify({ phone, ip, ...data }), encoding: 'utf8', windowsHide: true,
    });
    if (r.status !== 0) throw new Error('p09-http-db failed: ' + r.stderr);
    return r.stdout.trim();
  };

  try {
    baseline = JSON.parse(db({ mode: 'baseline' }));
    fs.mkdirSync(theme);
    fs.cpSync(path.join(root, 'inc'), path.join(theme, 'inc'), { recursive: true });
    for (const f of fs.readdirSync(root).filter((n) => n.endsWith('.php') || n === 'style.css')) fs.copyFileSync(path.join(root, f), path.join(theme, f));
    for (const d of ['assets', 'template-parts', 'woocommerce']) if (fs.existsSync(path.join(root, d))) fs.cpSync(path.join(root, d), path.join(theme, d), { recursive: true });
    const copy = path.join(theme, 'inc', 'otp.php');
    const src = fs.readFileSync(copy, 'utf8');
    const from = "defined( 'WP_CLI' ) && WP_CLI && defined( 'POUSTA_LOCAL_OTP_TEST' )";
    const to = "defined( 'POUSTA_HTTP_TEST_HARNESS' ) && POUSTA_HTTP_TEST_HARNESS && defined( 'POUSTA_LOCAL_OTP_TEST' )";
    fs.writeFileSync(copy, src.replace(from, to), { mode: 0o600 });

    const port = await new Promise((resolve, reject) => {
      const s = net.createServer(); s.once('error', reject);
      s.listen(0, '127.0.0.1', () => { const p = s.address().port; s.close(() => resolve(p)); });
    });
    const origin = `http://localhost:${port}`;
    server = spawn(php, ['-S', `127.0.0.1:${port}`, path.join(root, 'tests/p09-http-router.php')], {
      env: { ...env, POUSTA_HTTP_TEST_TOKEN: token, POUSTA_HTTP_TEST_THEME: theme, POUSTA_HTTP_TEST_HOME: `${origin}/wp5`, POUSTA_HTTP_TEST_SITEURL: baseline.siteurl, POUSTA_HTTP_TEST_WP_ROOT: wp, POUSTA_HTTP_TEST_IP: ip, POUSTA_HTTP_TEST_SINK: sink, POUSTA_HTTP_TEST_PURCHASE: '' },
      windowsHide: true, stdio: 'ignore',
    });
    for (let i = 0; i < 100; i++) {
      const ok = await new Promise((r) => { const s = net.connect(port, '127.0.0.1'); s.once('connect', () => { s.destroy(); r(true); }); s.once('error', () => r(false)); });
      if (ok) break;
      await new Promise((r) => setTimeout(r, 50));
    }

    context = await browser.newContext({ viewport: { width: 390, height: 900 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token } });
    const page = await context.newPage();
    await page.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded' });
    await page.locator('#pousta-phone').fill(phone);
    await page.locator('[data-auth-phone] button[type=submit]').click();
    await page.locator('[data-auth-code]:visible').waitFor();
    flow = (await context.cookies()).find((e) => e.name === 'pousta_otp_flow')?.value || '';
    const code = fs.readFileSync(sink, 'utf8'); fs.unlinkSync(sink);
    await page.locator('#pousta-code').fill(code);
    await Promise.all([page.waitForURL(/my-account/), page.locator('[data-auth-code] button[type=submit]').click()]);
    await page.locator('.pousta-account-hero').waitFor();
    await page.locator('.pousta-account-tiles').waitFor();

    const cart = await context.request.get(`${origin}/wp5/index.php?rest_route=/wc/store/v1/cart`);
    await context.request.post(`${origin}/wp5/index.php?rest_route=/wc/store/v1/cart/add-item`, {
      headers: { Nonce: cart.headers().nonce, Origin: origin },
      data: { id: baseline.variation, quantity: 1 },
    });
    await page.goto(`${origin}/wp5/checkout/`, { waitUntil: 'networkidle' });
    await page.locator('form.checkout').waitFor({ state: 'visible' });
    const notice = await page.locator('main, .woocommerce').first().textContent();
    check(notice && notice.includes('روش ارسال'), 'Authenticated checkout missing expected shipping configuration notice');
    console.log('Authenticated account dashboard and checkout shipping notice passed (no order created)');
  } finally {
    if (context) await context.close();
    if (server && server.exitCode === null) {
      server.kill();
      await Promise.race([new Promise((r) => server.once('exit', r)), new Promise((r) => setTimeout(r, 2000))]);
    }
    if (baseline) check(db({ mode: 'cleanup', flow, users: baseline.users }) === 'clean', 'Customer cleanup failed');
    fs.rmSync(temp, { recursive: true, force: true });
  }
}

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    await runPublicShoppingAndMedia(browser);
    await runAuthCheckoutAndAccount(browser);
  } finally {
    await browser.close();
  }
})().catch((err) => { console.error(err); process.exitCode = 1; });

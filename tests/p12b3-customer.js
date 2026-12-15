/* Isolated local OTP customer audit. No order, real delivery, or public bypass. */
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
const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'pousta-p12-http-'));
const theme = path.join(temp, 'poustaTheme');
const sink = path.join(temp, 'delivery');
const out = 'C:/Users/mmhhs/.codex/pousta-p12b3-review';
fs.mkdirSync(out, { recursive: true });
const key = crypto.randomBytes(32).toString('hex');
const token = crypto.randomBytes(32).toString('hex');
const phone = '099' + String(crypto.randomInt(10000000, 99999999));
const ip = '127.' + [1, 2, 3].map(() => crypto.randomInt(1, 255)).join('.');
const env = { ...process.env, WP_ENVIRONMENT_TYPE: 'local', POUSTA_OTP_IDENTITY_KEY: key };
let server, browser, context, baseline, flow = '', userId = 0, routine;
function check(value, message) { if (!value) throw new Error(message); }
function db(data) {
  const result = spawnSync(php, [cli, '--path=' + wp, 'eval-file', path.join(root, 'tests/p09-http-db.php')], { env, input: JSON.stringify({ phone, ip, ...data }), encoding: 'utf8', windowsHide: true });
  if (result.status !== 0) throw new Error('Private fixture bookkeeping rejected the operation.');
  return result.stdout.trim();
}
async function unusedPort() {
  return new Promise((resolve, reject) => { const listener = net.createServer(); listener.once('error', reject); listener.listen(0, '127.0.0.1', () => { const port = listener.address().port; listener.close(() => resolve(port)); }); });
}
async function main() {
  baseline = JSON.parse(db({ mode: 'baseline' }));
  check(baseline.variation, 'No existing purchasable demo variation available.');
  fs.mkdirSync(theme);
  fs.cpSync(path.join(root, 'inc'), path.join(theme, 'inc'), { recursive: true });
  for (const file of fs.readdirSync(root).filter((name) => name.endsWith('.php') || name === 'style.css')) fs.copyFileSync(path.join(root, file), path.join(theme, file));
  for (const dir of ['assets', 'template-parts', 'woocommerce']) if (fs.existsSync(path.join(root, dir))) fs.cpSync(path.join(root, dir), path.join(theme, dir), { recursive: true });
  const copy = path.join(theme, 'inc', 'otp.php');
  const source = fs.readFileSync(copy, 'utf8');
  const from = "defined( 'WP_CLI' ) && WP_CLI && defined( 'POUSTA_LOCAL_OTP_TEST' )";
  const to = "defined( 'POUSTA_HTTP_TEST_HARNESS' ) && POUSTA_HTTP_TEST_HARNESS && defined( 'POUSTA_LOCAL_OTP_TEST' )";
  check(source.split(from).length === 2, 'The guarded test provider changed; refuse to continue.');
  fs.writeFileSync(copy, source.replace(from, to), { mode: 0o600 });
  const port = await unusedPort();
  const origin = `http://localhost:${port}`;
  const childEnv = { ...env, POUSTA_HTTP_TEST_TOKEN: token, POUSTA_HTTP_TEST_THEME: theme, POUSTA_HTTP_TEST_HOME: `${origin}/wp5`, POUSTA_HTTP_TEST_SITEURL: baseline.siteurl, POUSTA_HTTP_TEST_WP_ROOT: wp, POUSTA_HTTP_TEST_IP: ip, POUSTA_HTTP_TEST_SINK: sink, POUSTA_HTTP_TEST_PURCHASE: '' };
  server = spawn(php, ['-S', `127.0.0.1:${port}`, path.join(root, 'tests/p09-http-router.php')], { env: childEnv, windowsHide: true, stdio: 'ignore' });
  browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  context = await browser.newContext({ viewport: { width: 390, height: 900 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token } });
  const page = await context.newPage();
  await page.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.locator('#pousta-phone').fill(phone);
  await page.locator('[data-auth-phone] button[type=submit]').click();
  await page.locator('[data-auth-code]:visible').waitFor();
  for (const width of [390, 1280]) {
    await page.setViewportSize({ width, height: 900 });
    await page.screenshot({ path: `${out}/${width}-account-otp.png`, mask: [page.locator('input, textarea, select, #wpadminbar')], maskColor: '#d9d9d9' });
  }
  flow = (await context.cookies()).find((entry) => entry.name === 'pousta_otp_flow')?.value || '';
  check(/^[a-f0-9]{64}$/.test(flow) && fs.existsSync(sink), 'Guarded synthetic delivery unavailable.');
  const code = fs.readFileSync(sink, 'utf8');
  fs.unlinkSync(sink);
  check(/^[0-9]{6}$/.test(code), 'Synthetic challenge format invalid.');
  await page.locator('#pousta-code').fill(code);
  await Promise.all([page.waitForURL(/my-account/), page.locator('[data-auth-code] button[type=submit]').click()]);
  await page.locator('.woocommerce-MyAccount-navigation').waitFor();
  const probe = await context.request.post(`${origin}/wp5/wp-admin/admin-ajax.php`, { form: { action: 'pousta_http_probe' } });
  const data = (await probe.json()).data;
  userId = data.id;
  check(userId && data.proof && !baseline.users.includes(userId), 'A genuine disposable customer proof was not issued.');
  const boot = (await (await context.request.post(`${origin}/wp5/wp-admin/admin-ajax.php`, { headers: { Origin: origin }, form: { action: 'pousta_routine_bootstrap' } })).json()).data;
  const cookie = (await context.cookies()).find((entry) => entry.name.startsWith('wp_woocommerce_session_'));
  check(boot && cookie, 'Customer cart bootstrap unavailable.');
  let decoded = cookie.value;
  for (let i = 0; i < 3 && !decoded.includes('|'); i += 1) decoded = decodeURIComponent(decoded);
  routine = { user_id: userId, session: decoded.split('|')[0], token: boot.token, operation: boot.operation };
  const cart = await context.request.get(`${origin}/wp5/index.php?rest_route=/wc/store/v1/cart`);
  const added = await context.request.post(`${origin}/wp5/index.php?rest_route=/wc/store/v1/cart/add-item`, { headers: { Nonce: cart.headers().nonce, Origin: origin }, data: { id: baseline.variation, quantity: 1 } });
  check(added.ok(), `Cart addition failed HTTP ${added.status()}`);
  for (const width of [360, 390, 430, 1280]) {
    await page.setViewportSize({ width, height: 900 });
    for (const [name, route, required] of [
      ['account', '/my-account/', '.woocommerce-MyAccount-navigation'],
      ['orders', '/my-account/orders/', '.woocommerce-MyAccount-content'],
      ['addresses', '/my-account/edit-address/', '.woocommerce-MyAccount-content'],
      ['profile', '/my-account/edit-account/', 'form.edit-account'],
      ['wishlist-account', '/my-account/?pousta-wishlist=1', '[data-wishlist-view]'],

    ].filter(([name]) => !process.env.POUSTA_P12_CUSTOMER_PAGE || process.env.POUSTA_P12_CUSTOMER_PAGE.split(',').includes(name))) {
      await page.goto(`${origin}/wp5${route}`, { waitUntil: 'domcontentloaded' });
      await page.locator(required).first().waitFor({ timeout: 20000 });
      if (name === 'checkout') {
        await page.waitForLoadState('networkidle', { timeout: 20000 });
        await page.waitForFunction(() => !document.querySelector('.blockUI.blockOverlay, .woocommerce-checkout-review-order.processing'), { timeout: 20000 });
      }
      await page.evaluate(() => document.fonts.ready);
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
      check(!overflow, `${width} ${name}: document overflow`);
      const links = page.locator('.woocommerce-MyAccount-navigation a');
      for (let i = 0; i < await links.count(); i++) { const link = links.nth(i); await link.focus(); check(await link.evaluate(el => { const r = el.getBoundingClientRect(); return document.activeElement === el && r.left >= 0 && r.right <= innerWidth && getComputedStyle(el).outlineStyle !== 'none'; }), `${width} account nav ${i} unavailable`); }
      if (name === 'account' || name === 'checkout') {
        await page.keyboard.press('Tab');
        const accessibility = await page.evaluate(() => {
          const active = document.activeElement;
          const visible = (node) => node.getClientRects().length > 0;
          const unlabeled = [...document.querySelectorAll('main input:not([type="hidden"]), main select, main textarea')].filter((node) => visible(node) && !node.labels?.length && !node.getAttribute('aria-label') && !node.getAttribute('aria-labelledby')).length;
          return { focusedTag: active?.tagName, focusVisible: active?.matches(':focus-visible'), outlineStyle: active ? getComputedStyle(active).outlineStyle : '', unlabeledVisibleFields: unlabeled };
        });
        console.log(`${width} customer ${name} accessibility sample: ${JSON.stringify(accessibility)}`);
      }
      await page.screenshot({ path: `${out}/${width}-customer-${name}.png`, mask: [page.locator('input, textarea, select, address, .woocommerce-MyAccount-content p, #customer_details, .woocommerce-order-overview, #wpadminbar')], maskColor: '#d9d9d9' });
      console.log(`${width} customer ${name}: rendered; document overflow ${overflow}.`);
    }
  }
  await page.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded' });
  await page.locator('.woocommerce-MyAccount-navigation .woocommerce-MyAccount-navigation-link--customer-logout a').click();
  await page.locator('main [data-pousta-auth]').waitFor({ timeout: 20000 });
  console.log('Native logout returned to the account OTP gate.');
}
(async () => {
  let failed;
  try { await main(); } catch (error) { failed = error; }
  finally {
    if (context) await context.close();
    if (browser) await browser.close();
    if (server && server.exitCode === null) { server.kill(); await Promise.race([new Promise((resolve) => server.once('exit', resolve)), new Promise((resolve) => setTimeout(resolve, 3000))]); }
    let cleanupFailed = false;
    if (routine && baseline) { try { check(db({ mode: 'p11b-routine-cleanup', users: baseline.users, ...routine }) === 'clean', 'Customer session cleanup failed.'); } catch (error) { failed ||= error; cleanupFailed = true; } }
    if (baseline && !cleanupFailed) { try { check(db({ mode: 'cleanup', flow, users: baseline.users }) === 'clean', 'Customer fixture cleanup failed.'); } catch (error) { failed ||= error; cleanupFailed = true; } }
    if (cleanupFailed) {
      fs.writeFileSync(path.join(temp, 'recovery.json'), JSON.stringify({ key, phone, ip, flow, baseline, userId, routine }), { mode: 0o600 });
      console.error(`Private recovery data retained in ${temp}`);
    } else {
      try { const resolved = fs.realpathSync(temp); const base = fs.realpathSync(os.tmpdir()); if (path.dirname(resolved).toLowerCase() !== base.toLowerCase() || !path.basename(resolved).startsWith('pousta-p12-http-')) throw new Error('Unsafe temporary path'); fs.rmSync(resolved, { recursive: true, force: true }); } catch (error) { failed ||= error; console.error(`Temporary directory remains: ${temp}`); }
    }
  }
  if (failed) { console.error('Customer audit failed; inspect the private local fixture without exposing challenge values.'); process.exitCode = 1; }
  else console.log('Disposable OTP customer, cart session and private fixture cleaned; no order created.');
})();

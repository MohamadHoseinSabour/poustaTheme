/* Focused P12-B3 correction checks for the account dashboard and homepage consultation hub. */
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
const out = 'C:/Users/mmhhs/.codex/pousta-p12b3-review';
fs.mkdirSync(out, { recursive: true });

function check(value, message) {
  if (!value) throw new Error(message);
}

async function unusedPort() {
  return new Promise((resolve, reject) => {
    const listener = net.createServer();
    listener.once('error', reject);
    listener.listen(0, '127.0.0.1', () => {
      const port = listener.address().port;
      listener.close(() => resolve(port));
    });
  });
}

async function waitReady(port) {
  for (let i = 0; i < 100; i += 1) {
    const ok = await new Promise((resolve) => {
      const socket = net.connect(port, '127.0.0.1');
      socket.once('connect', () => { socket.destroy(); resolve(true); });
      socket.once('error', () => resolve(false));
    });
    if (ok) return;
    await new Promise((resolve) => setTimeout(resolve, 50));
  }
  throw new Error('Loopback test server did not become ready');
}

async function checkPublicConsultation(browser) {
  for (const width of [390, 1280]) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
    const page = await context.newPage();
    const errors = [];
    const external = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('request', (request) => {
      const u = new URL(request.url());
      if (/^https?:$/.test(u.protocol) && u.hostname !== 'localhost') external.push(u.hostname);
    });
    try {
      await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
      const hub = page.locator('#consultation-hub');
      await hub.waitFor({ state: 'visible' });
      await hub.scrollIntoViewIfNeeded();
      await page.evaluate(() => document.fonts.ready);

      const hubStyle = await hub.evaluate((el) => ({
        bg: getComputedStyle(el).backgroundColor,
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
        heading: el.querySelector('#consult-heading')?.textContent?.trim() || '',
      }));
      check(hubStyle.bg === 'rgb(231, 235, 217)', `${width} consultation-hub bg expected pale olive, got ${hubStyle.bg}`);
      check(!hubStyle.overflow, `${width} homepage document overflow`);
      check(hubStyle.heading.length > 0, `${width} consultation-hub heading missing`);

      const quizBtn = hub.locator('button[data-drawer="pousta-quiz"]');
      const consultLink = hub.locator('a.home-action-secondary');
      check((await quizBtn.count()) === 1 && (await quizBtn.isVisible()), `${width} quiz trigger missing`);
      check((await consultLink.count()) === 1 && (await consultLink.isVisible()), `${width} consultation link missing`);

      await quizBtn.focus();
      check(await quizBtn.evaluate((el) => document.activeElement === el && getComputedStyle(el).outlineStyle !== 'none'), `${width} quiz button focus not visible`);
      await consultLink.focus();
      check(await consultLink.evaluate((el) => document.activeElement === el && getComputedStyle(el).outlineStyle !== 'none'), `${width} consultation link focus not visible`);
      await page.evaluate(() => { if (document.activeElement instanceof HTMLElement) document.activeElement.blur(); });

      await page.screenshot({ path: `${out}/${width}-home-consultation.png` });

      await quizBtn.click();
      const quizDialog = page.locator('#pousta-quiz');
      await quizDialog.waitFor({ state: 'visible' });
      check((await quizBtn.getAttribute('aria-expanded')) === 'true', `${width} quiz trigger aria-expanded not true`);
      await page.keyboard.press('Escape');
      await quizDialog.waitFor({ state: 'hidden' });
      check(await quizBtn.evaluate((el) => document.activeElement === el), `${width} focus not restored to quiz trigger`);

      await consultLink.click();
      await page.waitForURL(/#consultation/);
      await page.locator('#consultation .consultation-form').waitFor({ state: 'visible' });
      check(errors.length === 0 && external.length === 0, `${width} errors=${errors.join(',')} external=${external.join(',')}`);
      console.log(`${width} consultation-hub: pale olive panel, both real actions, keyboard focus, quiz open/escape, and consultation form navigation passed`);
    } finally {
      await context.close();
    }
  }
}

async function checkCustomerDashboardAndGating(browser) {
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'pousta-p12b3c-http-'));
  const theme = path.join(temp, 'poustaTheme');
  const sink = path.join(temp, 'delivery');
  const key = crypto.randomBytes(32).toString('hex');
  const token = crypto.randomBytes(32).toString('hex');
  const phone = '099' + String(crypto.randomInt(10000000, 99999999));
  const ip = '127.' + [1, 2, 3].map(() => crypto.randomInt(1, 255)).join('.');
  const env = { ...process.env, WP_ENVIRONMENT_TYPE: 'local', POUSTA_OTP_IDENTITY_KEY: key };
  let server, context, baseline, flow = '';

  function db(data) {
    const result = spawnSync(php, [cli, '--path=' + wp, 'eval-file', path.join(root, 'tests/p09-http-db.php')], {
      env,
      input: JSON.stringify({ phone, ip, ...data }),
      encoding: 'utf8',
      windowsHide: true,
    });
    if (result.status !== 0) throw new Error('Private fixture bookkeeping rejected the operation.');
    return result.stdout.trim();
  }

  let failed;
  try {
    baseline = JSON.parse(db({ mode: 'baseline' }));
    fs.mkdirSync(theme);
    fs.cpSync(path.join(root, 'inc'), path.join(theme, 'inc'), { recursive: true });
    for (const file of fs.readdirSync(root).filter((name) => name.endsWith('.php') || name === 'style.css')) {
      fs.copyFileSync(path.join(root, file), path.join(theme, file));
    }
    for (const dir of ['assets', 'template-parts', 'woocommerce']) {
      if (fs.existsSync(path.join(root, dir))) fs.cpSync(path.join(root, dir), path.join(theme, dir), { recursive: true });
    }
    const copy = path.join(theme, 'inc', 'otp.php');
    const source = fs.readFileSync(copy, 'utf8');
    const from = "defined( 'WP_CLI' ) && WP_CLI && defined( 'POUSTA_LOCAL_OTP_TEST' )";
    const to = "defined( 'POUSTA_HTTP_TEST_HARNESS' ) && POUSTA_HTTP_TEST_HARNESS && defined( 'POUSTA_LOCAL_OTP_TEST' )";
    check(source.split(from).length === 2, 'The guarded test provider changed; refuse to continue.');
    fs.writeFileSync(copy, source.replace(from, to), { mode: 0o600 });

    const routerPath = path.join(temp, 'router.php');
    let router = fs.readFileSync(path.join(root, 'tests/p09-http-router.php'), 'utf8');
    router = router.replace(
      "$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );",
      "$filter( 'option_pousta_sections', static function ( $value ) { $hide = $_SERVER['HTTP_X_POUSTA_DISABLE_SECTION'] ?? ''; if ( $hide && is_array( $value ) ) { $value[ $hide ] = false; } return $value; }, 2 );\n$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );"
    );
    fs.writeFileSync(routerPath, router);

    const port = await unusedPort();
    const origin = `http://localhost:${port}`;
    const childEnv = {
      ...env,
      POUSTA_HTTP_TEST_TOKEN: token,
      POUSTA_HTTP_TEST_THEME: theme,
      POUSTA_HTTP_TEST_HOME: `${origin}/wp5`,
      POUSTA_HTTP_TEST_SITEURL: baseline.siteurl,
      POUSTA_HTTP_TEST_WP_ROOT: wp,
      POUSTA_HTTP_TEST_IP: ip,
      POUSTA_HTTP_TEST_SINK: sink,
      POUSTA_HTTP_TEST_PURCHASE: '',
    };
    server = spawn(php, ['-S', `127.0.0.1:${port}`, routerPath], { env: childEnv, windowsHide: true, stdio: 'ignore' });
    await waitReady(port);

    // Check section-enablement gating so no dead quiz trigger appears when skin-quiz is disabled.
    const gatedContext = await browser.newContext({ viewport: { width: 390, height: 900 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token, 'X-Pousta-Disable-Section': 'skin-quiz' } });
    const gatedPage = await gatedContext.newPage();
    await gatedPage.goto(`${origin}/wp5/`, { waitUntil: 'domcontentloaded' });
    check((await gatedPage.locator('#consultation-hub').count()) === 1, 'consultation-hub vanished when only skin-quiz was disabled');
    check((await gatedPage.locator('#consultation-hub [data-drawer="pousta-quiz"]').count()) === 0, 'Dead quiz button appeared when skin-quiz section is disabled');
    check((await gatedPage.locator('#consultation-hub a.home-action-secondary').count()) === 1, 'Human consultation link missing when skin-quiz is disabled');
    await gatedContext.close();

    const hubOffContext = await browser.newContext({ viewport: { width: 390, height: 900 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token, 'X-Pousta-Disable-Section': 'consultation-hub' } });
    const hubOffPage = await hubOffContext.newPage();
    await hubOffPage.goto(`${origin}/wp5/`, { waitUntil: 'domcontentloaded' });
    check((await hubOffPage.locator('#consultation-hub').count()) === 0, 'consultation-hub rendered despite being disabled');
    await hubOffContext.close();
    console.log('Section enablement gating (skin-quiz off and consultation-hub off) passed without dead actions');

    // Guarded simulated-OTP customer dashboard flow.
    context = await browser.newContext({ viewport: { width: 390, height: 900 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token } });
    const page = await context.newPage();
    await page.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.locator('#pousta-phone').fill(phone);
    await page.locator('[data-auth-phone] button[type=submit]').click();
    await page.locator('[data-auth-code]:visible').waitFor();

    flow = (await context.cookies()).find((entry) => entry.name === 'pousta_otp_flow')?.value || '';
    check(/^[a-f0-9]{64}$/.test(flow) && fs.existsSync(sink), 'Guarded synthetic delivery unavailable.');
    const code = fs.readFileSync(sink, 'utf8');
    fs.unlinkSync(sink);
    check(/^[0-9]{6}$/.test(code), 'Synthetic challenge format invalid.');

    await page.locator('#pousta-code').fill(code);
    await Promise.all([page.waitForURL(/my-account/), page.locator('[data-auth-code] button[type=submit]').click()]);
    await page.locator('.pousta-account-hero').waitFor();

    const probe = await context.request.post(`${origin}/wp5/wp-admin/admin-ajax.php`, { form: { action: 'pousta_http_probe' } });
    const data = (await probe.json()).data;
    check(data.id && data.proof && !baseline.users.includes(data.id), 'A genuine disposable customer proof was not issued.');

    for (const width of [360, 390, 430, 1280]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded' });
      await page.locator('.pousta-account-tiles').waitFor();
      await page.evaluate(() => document.fonts.ready);

      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
      check(!overflow, `${width} account dashboard overflow`);

      const navCount = await page.locator('.woocommerce-MyAccount-navigation a').count();
      check(navCount >= 5, `${width} native navigation links unexpected count ${navCount}`);

      const greeting = await page.locator('#pousta-account-greeting').textContent();
      check(greeting && !greeting.includes('pousta_'), `${width} generated login identifier leaked in greeting`);
      const subtitle = await page.locator('.pousta-account-hero-sub').textContent();
      check(subtitle && !subtitle.includes('pousta_'), `${width} generated login identifier leaked in subtitle`);

      const logout = page.locator('.pousta-account-logout');
      await logout.focus();
      check(await logout.evaluate((el) => document.activeElement === el && getComputedStyle(el).outlineStyle !== 'none'), `${width} dashboard logout focus not visible`);

      const tiles = page.locator('.pousta-account-tile');
      check((await tiles.count()) === 4, `${width} expected 4 shortcut tiles, got ${await tiles.count()}`);
      const hrefs = [];
      for (let i = 0; i < 4; i += 1) {
        const tile = tiles.nth(i);
        await tile.focus();
        check(await tile.evaluate((el) => document.activeElement === el && getComputedStyle(el).outlineStyle !== 'none'), `${width} shortcut tile ${i} focus not visible`);
        hrefs.push(await tile.getAttribute('href'));
      }
      check(
        hrefs[0].includes('/orders') && hrefs[1].includes('/edit-address') && hrefs[2].includes('/edit-account') && hrefs[3].includes('pousta-wishlist=1'),
        `${width} unexpected shortcut destinations: ${JSON.stringify(hrefs)}`
      );

      if (width === 390 || width === 1280) {
        await page.evaluate(() => { if (document.activeElement instanceof HTMLElement) document.activeElement.blur(); });
        await page.locator('main, #main-content').first().scrollIntoViewIfNeeded();
        await page.screenshot({
          path: `${out}/${width}-customer-account.png`,
          mask: [page.locator('[data-pousta-account-identity], input, textarea, select, address, #wpadminbar')],
          maskColor: '#d9d9d9',
        });
      }
      console.log(`${width} customer account dashboard: greeting panel, intro, 4 shortcut tiles, focus and no overflow passed`);
    }

    // Verify all 4 shortcut links navigate to their genuine native WooCommerce/wishlist views, then test logout.
    for (const [idx, expectedSelector] of [
      [0, '.woocommerce-MyAccount-content'],
      [1, '.woocommerce-MyAccount-content'],
      [2, 'form.edit-account'],
      [3, '[data-wishlist-view]'],
    ]) {
      await page.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded' });
      await page.locator('.pousta-account-tile').nth(idx).click();
      await page.locator(expectedSelector).first().waitFor({ timeout: 20000 });
    }
    await page.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded' });
    await page.locator('.pousta-account-logout').click();
    await page.locator('main [data-pousta-auth]').waitFor({ timeout: 20000 });
    console.log('All 4 dashboard shortcut destinations and hero logout passed');
  } catch (error) {
    failed = error;
  } finally {
    if (context) await context.close();
    if (server && server.exitCode === null) {
      server.kill();
      await Promise.race([new Promise((resolve) => server.once('exit', resolve)), new Promise((resolve) => setTimeout(resolve, 3000))]);
    }
    let cleanupFailed = false;
    if (baseline) {
      try {
        check(db({ mode: 'cleanup', flow, users: baseline.users }) === 'clean', 'Customer fixture cleanup failed.');
      } catch (error) {
        failed ||= error;
        cleanupFailed = true;
      }
    }
    if (cleanupFailed) {
      fs.writeFileSync(path.join(temp, 'recovery.json'), JSON.stringify({ key, phone, ip, flow, baseline }), { mode: 0o600 });
      console.error(`Private recovery data retained in ${temp}`);
    } else {
      try {
        const resolved = fs.realpathSync(temp);
        const base = fs.realpathSync(os.tmpdir());
        if (path.dirname(resolved).toLowerCase() !== base.toLowerCase() || !path.basename(resolved).startsWith('pousta-p12b3c-http-')) {
          throw new Error('Unsafe temporary path');
        }
        fs.rmSync(resolved, { recursive: true, force: true });
      } catch (error) {
        failed ||= error;
        console.error(`Temporary directory remains: ${temp}`);
      }
    }
  }
  if (failed) throw failed;
}

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    await checkPublicConsultation(browser);
    await checkCustomerDashboardAndGating(browser);
  } finally {
    await browser.close();
  }
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});

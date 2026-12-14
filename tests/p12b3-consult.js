'use strict';
// Loopback-only isolated HTTP checks. No credentials or personal data are persisted.
const fs = require('fs');
const os = require('os');
const path = require('path');
const net = require('net');
const crypto = require('crypto');
const { spawn, spawnSync } = require('child_process');
const { chromium } = require('@playwright/test');

const root = path.resolve(__dirname, '..');
const php = 'X:/apps/wamp/bin/php/php8.2.29/php.exe';
const wp = 'X:/apps/wamp/bin/wp-cli/wp-cli.phar';
const wpRoot = 'X:/apps/wamp/www/wp5';
const marker = crypto.randomBytes(12).toString('hex');
const secret = crypto.randomBytes(32).toString('hex');
const password = crypto.randomBytes(24).toString('hex');
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'pousta-p10c-http-'));
const name = 'P10C-' + marker;
const mobile = '099' + String(crypto.randomInt(10000000, 99999999));
let mobile2 = '099' + String(crypto.randomInt(10000000, 99999999));
while (mobile2 === mobile) mobile2 = '099' + String(crypto.randomInt(10000000, 99999999));
const ip = '127.' + [1, 2, 3].map(() => crypto.randomInt(1, 255)).join('.');
const screenshots = path.join(os.homedir(), '.codex', 'pousta-p12b3-review');
const snapshot = path.join(tmp, 'settings-' + marker + '.bin');
const tokens = [], receipts = [];
let server, server2, browser, created = false, settingsStarted = false;

function fixture(operation) {
  const result = spawnSync(php, [wp, '--path=' + wpRoot, 'eval-file', path.join(__dirname, 'p10c-http-db.php')], {
    input: JSON.stringify({ operation, marker, password, mobile, mobile2, ip, tokens, receipts, snapshot }), encoding: 'utf8', windowsHide: true,
  });
  if (result.status !== 0) throw new Error('Fixture database command failed: ' + result.stderr);
  return JSON.parse(result.stdout);
}
function check(ok, message) { if (!ok) throw new Error(message); }
async function port() {
  return new Promise((resolve, reject) => {
    const socket = net.createServer();
    socket.on('error', reject);
    socket.listen(0, '127.0.0.1', () => { const n = socket.address().port; socket.close(() => resolve(n)); });
  });
}
async function ready(n) {
  for (let attempt = 0; attempt < 100; attempt++) {
    const connected = await new Promise(resolve => {
      const socket = net.connect(n, '127.0.0.1');
      socket.once('connect', () => { socket.destroy(); resolve(true); });
      socket.once('error', () => resolve(false));
    });
    if (connected) return;
    await new Promise(resolve => setTimeout(resolve, 50));
  }
  throw new Error('Test server did not start');
}
(async () => {
  try {
    created = true;
    const userCount = fixture('inspect').users_total;
    const n = await port();
    const base = `http://127.0.0.1:${n}/wp5`;
    let router = fs.readFileSync(path.join(__dirname, 'p09-http-router.php'), 'utf8');
    router = router.replace("return 0 === strpos( $_SERVER['REQUEST_URI'] ?? '', '/wp5/wp-login.php' ) ? getenv( 'POUSTA_HTTP_TEST_HOME' ) : false;", "return getenv( 'POUSTA_HTTP_TEST_HOME' );");
    router = router.replace("$asset_roots = array(", "$asset_roots = array(\n '/wp5/wp-admin/css/' => $wp_root . '/wp-admin/css/',\n '/wp5/wp-admin/js/' => $wp_root . '/wp-admin/js/',\n '/wp5/wp-admin/images/' => $wp_root . '/wp-admin/images/',");
    router = router.replace("} elseif ( '/wp5/wp-admin/admin-ajax.php' === $path ) {", "} elseif ( in_array( $path, array( '/wp5/wp-admin/admin.php', '/wp5/wp-admin/admin-post.php', '/wp5/wp-admin/options.php', '/wp5/wp-admin/async-upload.php', '/wp5/wp-admin/load-scripts.php', '/wp5/wp-admin/load-styles.php' ), true ) ) {\n\t$_SERVER['SCRIPT_NAME'] = $path;\n\t$_SERVER['SCRIPT_FILENAME'] = $wp_root . substr( $path, 4 );\n\trequire $_SERVER['SCRIPT_FILENAME'];\n} elseif ( '/wp5/wp-admin/admin-ajax.php' === $path ) {");
    router = router.replace("$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );", "$filter( 'wp_insert_post_empty_content', static function ( $empty, $postarr ) { return ( isset( $_SERVER['HTTP_X_POUSTA_FORCE_FAILURE'] ) && '1' === $_SERVER['HTTP_X_POUSTA_FORCE_FAILURE'] && ( $postarr['post_type'] ?? '' ) === 'pousta_consultation' ) ? true : $empty; }, 2 );\n$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );");
    router = router.replace("$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );", "$filter( 'init', static function () { if ( '1' !== ( $_SERVER['HTTP_X_POUSTA_FAIL_RECEIPT'] ?? '' ) ) { return; } add_action( 'all', static function () { $hook = current_filter(); $prefix = 'pre_set_transient_pousta_consult_receipt_'; if ( 0 !== strpos( $hook, $prefix ) ) { return; } $key = substr( $hook, strlen( 'pre_set_transient_' ) ); add_filter( 'pre_option__transient_' . $key, static function () { return 1; } ); add_filter( 'pre_option__transient_timeout_' . $key, static function () { return 1; } ); add_filter( 'pre_update_option__transient_timeout_' . $key, static function () { return 1; } ); } ); } );\n$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );");
    router = router.replace("$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );", `$filter( 'set_transient', static function ( $key, $value ) { if ( 0 === strpos( $key, 'pousta_consult_rate_' ) ) { file_put_contents( getenv( 'POUSTA_HTTP_TEST_SINK' ) . '.rates', $key . ' ' . $value . PHP_EOL, FILE_APPEND ); } }, 2 );\n$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );`);
    const routerPath = path.join(tmp, 'router.php');
    fs.writeFileSync(routerPath, router);
    const env = { ...process.env, POUSTA_HTTP_TEST_TOKEN: secret, POUSTA_HTTP_TEST_THEME: root, POUSTA_HTTP_TEST_HOME: base, POUSTA_HTTP_TEST_SITEURL: base, POUSTA_HTTP_TEST_WP_ROOT: wpRoot, POUSTA_HTTP_TEST_IP: ip, POUSTA_HTTP_TEST_SINK: path.join(tmp, 'sink') };
    server = spawn(php, ['-S', `127.0.0.1:${n}`, routerPath], { windowsHide: true, stdio: 'ignore', env });
    browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
    const context = await browser.newContext({ extraHTTPHeaders: { 'X-Pousta-Test-Token': secret }, viewport: { width: 390, height: 844 } });
    const page = await context.newPage();
    page.setDefaultNavigationTimeout(20000);
    await page.goto(base + '/pousta-about/', { waitUntil: 'domcontentloaded' });
    await page.locator('#consultation').scrollIntoViewIfNeeded();
    check(await page.locator('.consultation-form').count() === 1, 'Form missing');
    check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Mobile overflow');
    await page.evaluate(() => document.fonts.ready);
    fs.mkdirSync(screenshots, { recursive: true });
    await page.locator('#consultation').screenshot({ path: path.join(screenshots, 'public-390.png'), animations: 'disabled' });
    const noReceipt = await page.locator('.consultation-form').evaluate(form => Object.fromEntries(new FormData(form)));
    tokens.push(noReceipt.token);
    Object.assign(noReceipt, { name, mobile: mobile2, concern: 'P10C receipt failure', consent: '1' });
    const receiptFailure = await context.request.post(base + '/wp-admin/admin-post.php', { form: noReceipt, headers: { Origin: `http://127.0.0.1:${n}`, 'X-Pousta-Fail-Receipt': '1' }, maxRedirects: 0 });
    check(receiptFailure.status() === 200 && (await receiptFailure.text()).includes('درخواست شما ثبت شد') && fixture('inspect').consent[0] === true, 'Receipt failure did not preserve a consented successful record');
    const receiptReplay = await context.request.post(base + '/wp-admin/admin-post.php', { form: noReceipt, headers: { Origin: `http://127.0.0.1:${n}` }, maxRedirects: 0 });
    check(receiptReplay.status() === 303 && fixture('inspect').ids.length === 1, 'Receipt failure replay duplicated record');
    fixture('clear');
    await page.reload({ waitUntil: 'domcontentloaded' });
    await page.locator('#consult-name').focus();
    await page.keyboard.press('Tab');
    check(await page.locator('#consult-mobile').evaluate(element => document.activeElement === element), 'Keyboard field navigation failed');
    check(await page.locator('#consult-mobile').evaluate(element => getComputedStyle(element).outlineStyle !== 'none'), 'Keyboard focus is not visible');
    await page.locator('#consult-name').fill(name);
    await page.locator('#consult-mobile').fill(mobile);
    await page.locator('#consult-concern').fill('P10C synthetic <script>alert(1)</script>');
    await page.locator('[name=consent]').check();
    const fields = await page.locator('.consultation-form').evaluate(form => Object.fromEntries(new FormData(form)));
    tokens.push(fields.token);
    const withoutConsent = { ...fields }; delete withoutConsent.consent;
    const rejected = await context.request.post(base + '/wp-admin/admin-post.php', { form: withoutConsent, headers: { Origin: `http://127.0.0.1:${n}` }, maxRedirects: 0 });
    check(rejected.status() === 303 && fixture('inspect').ids.length === 0, 'Missing consent accepted');
    const invalidNonceForm = { ...fields, _wpnonce: 'invalid' };
    await context.request.post(base + '/wp-admin/admin-post.php', { form: invalidNonceForm, headers: { Origin: `http://127.0.0.1:${n}` }, maxRedirects: 0 });
    check(fixture('inspect').ids.length === 0, 'Invalid public nonce accepted');
    const failedSave = await context.request.post(base + '/wp-admin/admin-post.php', { form: fields, headers: { Origin: `http://127.0.0.1:${n}`, 'X-Pousta-Force-Failure': '1' }, maxRedirects: 0 });
    check(failedSave.headers().location.includes('consultation_result=error') && fixture('inspect').ids.length === 0, 'Persistence failure showed success');
    await page.goto(failedSave.headers().location, { waitUntil: 'domcontentloaded' });
    await page.locator('#consultation [role=alert]').waitFor({ state: 'visible' });
    await page.locator('#consultation [role=alert]').scrollIntoViewIfNeeded();
    await page.evaluate(() => { document.documentElement.scrollLeft = 0; document.body.scrollLeft = 0; });
    await page.screenshot({ path: path.join(screenshots, 'failure-390.png') });
    await page.goto(base + '/pousta-about/', { waitUntil: 'domcontentloaded' });
    await page.locator('#consult-name').fill(name);
    await page.locator('#consult-mobile').fill(mobile);
    await page.locator('#consult-concern').fill('P10C synthetic <script>alert(1)</script>');
    await page.locator('[name=consent]').check();
    const acceptedFields = await page.locator('.consultation-form').evaluate(form => Object.fromEntries(new FormData(form)));
    tokens.push(acceptedFields.token);
    await Promise.all([page.waitForURL(/consultation_result=/), page.locator('.consultation-form button').click()]);
    await page.locator('#consultation [role=status]').waitFor({ timeout: 15000 });
    await page.locator('#consultation [role=status]').scrollIntoViewIfNeeded();
    await page.evaluate(() => { document.documentElement.scrollLeft = 0; document.body.scrollLeft = 0; });
    check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Receipt viewport overflow');
    await page.screenshot({ path: path.join(screenshots, 'success-390.png') });
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.locator('#consultation [role=status]').scrollIntoViewIfNeeded();
    await page.screenshot({ path: path.join(screenshots, 'success-1280.png') });
    await page.setViewportSize({ width: 390, height: 844 });
    receipts.push(new URL(page.url()).searchParams.get('consultation_result'));
    check(await page.locator('#consultation [role=status]').count() === 1, 'Success receipt missing');
    check(fixture('inspect').ids.length === 1, 'Real private record missing');
    check(fixture('inspect').users_total === userCount, 'Consultation changed user count');
    console.log('Isolated consultation consent, error and success presentation checked; synthetic record only.');
  } finally {
    if (browser) await browser.close();
    if (server) server.kill();
    if (server2) server2.kill();
    if (settingsStarted) { fixture('settings_record'); fixture('settings_restore'); settingsStarted = false; }
    if (created) fixture('cleanup');
    const resolved = fs.realpathSync(tmp); const base = fs.realpathSync(os.tmpdir()); if (path.dirname(resolved).toLowerCase() !== base.toLowerCase() || !path.basename(resolved).startsWith('pousta-p10c-http-')) throw new Error('Unsafe temporary path'); fs.rmSync(resolved, { recursive: true, force: true });
  }
})().catch(error => { console.error(String(error.message).split('\n')[0]); process.exitCode = 1; });

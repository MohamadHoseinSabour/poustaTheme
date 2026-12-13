'use strict';
// Isolated local media-interface exercise with reversible settings and marked fixtures.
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
const snapshot = path.join(tmp, 'settings-' + marker + '.bin');
const name = 'P10C-' + marker;
const mobile = '099' + String(crypto.randomInt(10000000, 99999999));
const mobile2 = '099' + String(crypto.randomInt(10000000, 99999999));
const ip = '127.' + [1, 2, 3].map(() => crypto.randomInt(1, 255)).join('.');
let server, browser, created = false, started = false;
let stage = 'fixture';
function fixture(operation) {
  const run = spawnSync(php, [wp, '--path=' + wpRoot, 'eval-file', path.join(__dirname, 'p10c-http-db.php')], { input: JSON.stringify({ operation, marker, password, mobile, mobile2, ip, tokens: [], receipts: [], snapshot }), encoding: 'utf8', windowsHide: true });
  if (run.status !== 0) throw new Error('Fixture failed: ' + operation);
  return JSON.parse(run.stdout);
}
function check(condition, message) { if (!condition) throw new Error(message); }
async function port() { return new Promise((resolve, reject) => { const socket = net.createServer(); socket.on('error', reject); socket.listen(0, '127.0.0.1', () => { const p = socket.address().port; socket.close(() => resolve(p)); }); }); }
(async () => {
  try {
    fixture('create'); created = true;
    const n = await port(); const base = `http://127.0.0.1:${n}/wp5`;
    let router = fs.readFileSync(path.join(__dirname, 'p09-http-router.php'), 'utf8');
    router = router.replace("return 0 === strpos( $_SERVER['REQUEST_URI'] ?? '', '/wp5/wp-login.php' ) ? getenv( 'POUSTA_HTTP_TEST_HOME' ) : false;", "return getenv( 'POUSTA_HTTP_TEST_HOME' );");
    router = router.replace("$asset_roots = array(", "$asset_roots = array(\n '/wp5/wp-admin/css/' => $wp_root . '/wp-admin/css/',\n '/wp5/wp-admin/js/' => $wp_root . '/wp-admin/js/',\n '/wp5/wp-admin/images/' => $wp_root . '/wp-admin/images/',");
    router = router.replace("} elseif ( '/wp5/wp-admin/admin-ajax.php' === $path ) {", "} elseif ( in_array( $path, array( '/wp5/wp-admin/admin.php', '/wp5/wp-admin/admin-post.php', '/wp5/wp-admin/options.php', '/wp5/wp-admin/post.php', '/wp5/wp-admin/async-upload.php', '/wp5/wp-admin/load-scripts.php', '/wp5/wp-admin/load-styles.php' ), true ) ) {\n $_SERVER['SCRIPT_NAME'] = $path;\n $_SERVER['SCRIPT_FILENAME'] = $wp_root . substr( $path, 4 );\n require $_SERVER['SCRIPT_FILENAME'];\n} elseif ( '/wp5/wp-admin/admin-ajax.php' === $path ) {");
    router = router.replace("$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );", "$filter( 'use_block_editor_for_post_type', '__return_false' );\n$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );");
    const routerPath = path.join(tmp, 'router.php'); fs.writeFileSync(routerPath, router);
    server = spawn(php, ['-S', `127.0.0.1:${n}`, routerPath], { windowsHide: true, stdio: 'ignore', env: { ...process.env, POUSTA_HTTP_TEST_TOKEN: secret, POUSTA_HTTP_TEST_THEME: root, POUSTA_HTTP_TEST_HOME: base, POUSTA_HTTP_TEST_SITEURL: base, POUSTA_HTTP_TEST_WP_ROOT: wpRoot, POUSTA_HTTP_TEST_IP: ip, POUSTA_HTTP_TEST_SINK: path.join(tmp, 'sink') } });
    browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
    const context = await browser.newContext({ extraHTTPHeaders: { 'X-Pousta-Test-Token': secret }, viewport: { width: 1280, height: 800 } });
    const page = await context.newPage(); page.setDefaultTimeout(12000); page.setDefaultNavigationTimeout(25000);
    page.on('dialog', dialog => { if (dialog.type() === 'beforeunload') { console.log('Editor beforeunload confirmation'); return dialog.accept(); } return dialog.dismiss(); });
    const errors = [], posts = []; page.on('pageerror', e => errors.push(e.message));
    page.on('request', request => { if (request.method() === 'POST') posts.push(new URL(request.url()).pathname); });
    stage = 'login'; await page.goto(base + '/wp-login.php', { waitUntil: 'domcontentloaded' });
    await page.locator('#user_login').fill('p10c_' + marker); await page.locator('#user_pass').fill(password);
    await Promise.all([page.waitForURL(/wp-admin/), page.locator('#wp-submit').click()]);
    const review = path.join(os.homedir(), '.codex', 'pousta-p10d-review'); fs.mkdirSync(review, { recursive: true });
    if (process.env.POUSTA_EDITOR_ONLY !== '1') {
    fixture('settings_begin'); started = true;
    stage = 'media settings'; await page.goto(base + '/wp-admin/admin.php?page=pousta-settings&tab=media', { waitUntil: 'load' });
    stage = 'open picker'; await page.locator('.pousta-pick[data-kind="text/vtt"]').click();
    const modal = page.locator('.media-modal'); await modal.waitFor({ state: 'visible' });
    console.log('Picker menu:', (await modal.locator('.media-menu').innerText()).replace(/\s+/g, ' '));
    console.log('Picker tabs:', (await modal.locator('.media-router').innerText()).replace(/\s+/g, ' '));
    stage = 'upload tab'; await modal.locator('.media-router').getByText(/بارگذاری|Upload/).click();
    const file = path.join(tmp, name + '.vtt'); fs.writeFileSync(file, 'WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nSynthetic caption\n');
    stage = 'upload'; await page.locator('input[type=file]').last().setInputFiles(file);
    stage = 'select'; await modal.getByRole('button', { name: /گزینش|انتخاب|Select/ }).last().click();
    const selected = await page.locator('input[name="pousta_media[caption_id]"]').inputValue(); check(Number(selected) > 0, 'Caption not selected');
    await page.locator('.pousta-field').filter({ has: page.locator('input[name="pousta_media[caption_id]"]') }).screenshot({ path: path.join(review, 'settings-caption-1280.png') });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.locator('.pousta-field').filter({ has: page.locator('input[name="pousta_media[caption_id]"]') }).screenshot({ path: path.join(review, 'settings-caption-390.png') });
    stage = 'save'; const form = page.locator('form').filter({ has: page.locator('input[name="pousta_media[caption_id]"]') });
    await Promise.all([page.waitForURL(/settings-updated/), form.locator('[type=submit]').click()]);
    fixture('settings_record');
    check(await page.locator('input[name="pousta_media[caption_id]"]').inputValue() === selected, 'Caption selection did not persist');
    stage = 'restore'; fixture('settings_restore'); started = false;
    console.log('Authorized media picker uploaded, selected, saved and reloaded synthetic WebVTT; original settings restored.');
    }
    const editorial = fixture('editorial_begin');
    stage = 'article editor'; await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto(base + '/wp-admin/post.php?post=' + editorial.post + '&action=edit', { waitUntil: 'load' });
    const box = page.locator('#pousta-editorial-products');
    stage = 'product control'; await box.locator('.select2-selection').click();
    stage = 'product text';
    const productSearch = box.locator('.select2-search__field');
    await productSearch.fill('');
    await productSearch.pressSequentially(editorial.product_name, { delay: 20 });
    check((await productSearch.inputValue()).length >= 3, 'Product search term was not entered');
    stage = 'product result';
    await page.locator('.select2-results__option').filter({ hasText: editorial.product_name }).first().click();
    await box.screenshot({ path: path.join(review, 'article-product-selection-1280.png') });
    await page.setViewportSize({ width: 390, height: 844 });
    await box.screenshot({ path: path.join(review, 'article-product-selection-390.png') });
    await page.setViewportSize({ width: 1280, height: 800 });
    stage = 'save product'; await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#save-post').click()]);
    check(await page.locator('#pousta-editorial-products option:checked').count() === 1, 'Selected product did not persist');
    await page.reload({ waitUntil: 'load' });
    stage = 'remove product'; await page.locator('#pousta-editorial-products .select2-selection__choice__remove').first().click();
    await page.keyboard.press('Escape');
    console.log('Product removal: selected=' + await page.locator('#pousta-editorial-products option:checked').count() + ', save enabled=' + await page.locator('#save-post').isEnabled() + ', class=' + await page.locator('#save-post').getAttribute('class') + ', browser errors=' + errors.length);
    console.log('Editor form:', JSON.stringify(await page.locator('#post').evaluate(form => ({ valid: form.checkValidity(), invalid: Array.from(form.elements).filter(element => element.willValidate && !element.validity.valid).map(element => element.name || element.id) }))));
    console.log('Box controls:', JSON.stringify(await page.locator('#pousta-editorial-products').locator('button').allTextContents()));
    try {
      await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#save-post').click()]);
    } catch (error) {
      console.log('Save diagnostic:', JSON.stringify({ posts: posts.slice(-5), path: new URL(page.url()).pathname, errors: errors.length }));
      throw error;
    }
    check(await page.locator('#pousta-editorial-products option:checked').count() === 0, 'Product removal did not persist');
    console.log('Article product search, selection, save, reload and removal passed in the native editor.');
    if (errors.length) console.log('Browser errors: ' + errors.length);
  } finally {
    if (browser) await browser.close(); if (server) server.kill();
    if (started) { fixture('settings_record'); fixture('settings_restore'); }
    if (created) fixture('cleanup');
    fs.rmSync(tmp, { recursive: true, force: true });
  }
})().catch(error => { console.error('Stage ' + stage + ': ' + String(error.message).split('\n')[0]); process.exitCode = 1; });

'use strict';
const fs = require('fs'), os = require('os'), path = require('path'), net = require('net'), crypto = require('crypto');
const { spawn, spawnSync } = require('child_process'), { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '..'), tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'pousta-p10d-roles-'));
const php = 'X:/apps/wamp/bin/php/php8.2.29/php.exe', wp = 'X:/apps/wamp/bin/wp-cli/wp-cli.phar', wpRoot = 'X:/apps/wamp/www/wp5';
const marker = crypto.randomBytes(12).toString('hex'), password = crypto.randomBytes(24).toString('hex'), secret = crypto.randomBytes(32).toString('hex');
let server, browser, created = false;
function fixture(operation) {
  const r = spawnSync(php, [wp, '--path=' + wpRoot, 'eval-file', path.join(__dirname, 'p10d-roles-fixture.php')], { input: JSON.stringify({ operation, marker, password }), encoding: 'utf8', windowsHide: true });
  if (r.status !== 0) throw new Error('Role fixture failed: ' + operation);
  return JSON.parse(r.stdout);
}
async function port() { return new Promise((resolve, reject) => { const s = net.createServer(); s.on('error', reject); s.listen(0, '127.0.0.1', () => { const n = s.address().port; s.close(() => resolve(n)); }); }); }
(async () => {
  try {
    const data = fixture('create'); created = true;
    const n = await port(), base = `http://127.0.0.1:${n}/wp5`;
    let router = fs.readFileSync(path.join(__dirname, 'p09-http-router.php'), 'utf8');
    router = router.replace("return 0 === strpos( $_SERVER['REQUEST_URI'] ?? '', '/wp5/wp-login.php' ) ? getenv( 'POUSTA_HTTP_TEST_HOME' ) : false;", "return getenv( 'POUSTA_HTTP_TEST_HOME' );");
    router = router.replace("} elseif ( '/wp5/wp-admin/admin-ajax.php' === $path ) {", "} elseif ( in_array( $path, array( '/wp5/wp-admin/admin.php', '/wp5/wp-admin/post.php', '/wp5/xmlrpc.php' ), true ) ) {\n $_SERVER['SCRIPT_NAME'] = $path;\n $_SERVER['SCRIPT_FILENAME'] = $wp_root . substr( $path, 4 );\n require $_SERVER['SCRIPT_FILENAME'];\n} elseif ( '/wp5/wp-admin/admin-ajax.php' === $path ) {");
    const routerPath = path.join(tmp, 'router.php'); fs.writeFileSync(routerPath, router);
    server = spawn(php, ['-S', `127.0.0.1:${n}`, routerPath], { windowsHide: true, stdio: 'ignore', env: { ...process.env, POUSTA_HTTP_TEST_TOKEN: secret, POUSTA_HTTP_TEST_THEME: root, POUSTA_HTTP_TEST_HOME: base, POUSTA_HTTP_TEST_SITEURL: base, POUSTA_HTTP_TEST_WP_ROOT: wpRoot, POUSTA_HTTP_TEST_IP: '127.0.0.7', POUSTA_HTTP_TEST_SINK: path.join(tmp, 'sink') } });
    browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
    for (const role of ['editor', 'author', 'shop_manager', 'customer', 'subscriber']) {
      const context = await browser.newContext({ extraHTTPHeaders: { 'X-Pousta-Test-Token': secret } });
      const page = await context.newPage(); page.setDefaultNavigationTimeout(20000);
      await page.route('**/*', route => ['image', 'stylesheet', 'font', 'script'].includes(route.request().resourceType()) ? route.abort() : route.continue());
      await page.goto(base + '/wp-login.php', { waitUntil: 'domcontentloaded' });
      await page.locator('#user_login').fill(data.prefix + '-' + role); await page.locator('#user_pass').fill(password);
      await Promise.all([page.waitForURL(/wp-admin/), page.locator('#wp-submit').click()]);
      for (const route of ['/wp-admin/admin.php?page=pousta-consultations&request=' + data.id, '/wp-admin/post.php?post=' + data.id + '&action=edit', '/wp-json/wp/v2/pousta_consultation/' + data.id]) {
        const response = await context.request.get(base + route, { maxRedirects: 0 });
        if (response.status() < 300 || (await response.text()).includes('synthetic private data')) throw new Error(role + ' accessed a private native path');
      }
      for (const method of ['wp.getPost', 'wp.editPost', 'wp.deletePost']) {
        const extra = method === 'wp.editPost' ? '<param><value><struct><member><name>post_title</name><value><string>altered</string></value></member></struct></value></param>' : '';
        const xml = `<?xml version="1.0"?><methodCall><methodName>${method}</methodName><params><param><value><int>0</int></value></param><param><value><string>${data.prefix}-${role}</string></value></param><param><value><string>${password}</string></value></param><param><value><int>${data.id}</int></value></param>${extra}</params></methodCall>`;
        const response = await context.request.post(base + '/xmlrpc.php', { data: xml, headers: { 'Content-Type': 'text/xml' } });
        const body = await response.text();
        if (!body.includes('<fault>') || body.includes('synthetic private data')) throw new Error(role + ' accessed a private XML-RPC record');
      }
      await context.close();
    }
    if (fixture('inspect').records !== 1) throw new Error('Unauthorized requests changed the record');
    console.log('Five non-admin roles denied direct admin, native post edit, REST and XML-RPC HTTP paths.');
  } finally { if (browser) await browser.close(); if (server) server.kill(); if (created) fixture('cleanup'); fs.rmSync(tmp, { recursive: true, force: true }); }
})().catch(error => { console.error(String(error.message).split('\n')[0]); process.exitCode = 1; });

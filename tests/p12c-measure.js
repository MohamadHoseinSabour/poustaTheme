/* P12-C reproducible local performance baseline and verification harness. */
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
const outDir = 'C:/Users/mmhhs/.codex/pousta-p12c-review';
fs.mkdirSync(outDir, { recursive: true });

const phaseArg = process.argv.find((a) => a.startsWith('--phase=')) || '--phase=before';
const phase = phaseArg.split('=')[1];
const SAMPLES = Number((process.argv.find((a) => a.startsWith('--samples=')) || '--samples=3').split('=')[1]);

const URLS = {
  home: 'http://localhost/wp5/',
  shop: 'http://localhost/wp5/shop/',
  product: 'http://localhost/wp5/product/%d9%86%d9%85%d9%88%d9%86%d9%87-%d9%86%d9%85%d8%a7%db%8c%d8%b4%db%8c-%d8%b6%d8%af%d8%a2%d9%81%d8%aa%d8%a7%d8%a8-2/',
  magazine: 'http://localhost/wp5/?pousta_journal=1',
  article: 'http://localhost/wp5/?p=62',
  cartEmpty: 'http://localhost/wp5/cart/',
};

function median(values) {
  const nums = values.filter((v) => typeof v === 'number' && Number.isFinite(v)).sort((a, b) => a - b);
  if (!nums.length) return null;
  const mid = Math.floor(nums.length / 2);
  return nums.length % 2 ? nums[mid] : Math.round(((nums[mid - 1] + nums[mid]) / 2) * 100) / 100;
}

function classifySource(url) {
  if (url.includes('/themes/poustaTheme/')) return 'theme';
  if (url.includes('/plugins/woocommerce/')) return 'woocommerce';
  if (url.includes('/plugins/')) return 'plugin';
  if (url.includes('/wp-includes/') || url.includes('/wp-admin/')) return 'wp-core';
  if (url.includes('/wp-content/uploads/')) return 'uploads';
  return 'document-or-api';
}

function cleanGuestSession(sessionId) {
  if (!sessionId || !/^t_[a-f0-9]{30}$/.test(sessionId)) return;
  const phpCode = `
    wc_load_cart();
    if ( WC()->session instanceof WC_Session_Handler ) {
      WC()->session->delete_session( '${sessionId}' );
      echo 'cleaned';
    }
  `;
  spawnSync(php, [cli, '--path=' + wp, 'eval', phpCode], { encoding: 'utf8', windowsHide: true });
}

async function measureOneLoad(browser, url, width, options = {}) {
  const contextOptions = {
    viewport: { width, height: 900 },
    reducedMotion: 'reduce',
    ...(options.extraHTTPHeaders ? { extraHTTPHeaders: options.extraHTTPHeaders } : {}),
  };
  const context = await browser.newContext(contextOptions);
  if (options.cookies && options.cookies.length) {
    await context.addCookies(options.cookies);
  }
  const page = await context.newPage();
  const cdp = await context.newCDPSession(page);
  await cdp.send('Network.enable');
  await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });

  await page.addInitScript(() => {
    window.__p12c = { lcp: null, cls: 0 };
    try {
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
          window.__p12c.lcp = Math.round(entry.startTime * 100) / 100;
        }
      }).observe({ type: 'largest-contentful-paint', buffered: true });
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
          if (!entry.hadRecentInput) window.__p12c.cls += entry.value;
        }
      }).observe({ type: 'layout-shift', buffered: true });
    } catch (_) {}
  });

  const requests = new Map();
  const pageErrors = [];
  const consoleErrors = [];
  const external = new Set();
  const failed = [];

  page.on('pageerror', (err) => pageErrors.push(err.message));
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
  });

  cdp.on('Network.requestWillBeSent', (params) => {
    const u = params.request.url;
    try {
      const parsed = new URL(u);
      if (/^https?:$/.test(parsed.protocol) && !['localhost', '127.0.0.1'].includes(parsed.hostname)) {
        external.add(parsed.hostname);
      }
    } catch (_) {}
    requests.set(params.requestId, {
      url: u,
      type: params.type || 'Other',
      status: 0,
      transferBytes: 0,
      mimeType: '',
      failed: false,
    });
  });
  cdp.on('Network.responseReceived', (params) => {
    const rec = requests.get(params.requestId);
    if (rec) {
      rec.status = params.response.status;
      rec.mimeType = params.response.mimeType || '';
      if (params.type) rec.type = params.type;
      if (params.response.status >= 400) failed.push({ url: rec.url, status: params.response.status });
    }
  });
  cdp.on('Network.loadingFinished', (params) => {
    const rec = requests.get(params.requestId);
    if (rec) rec.transferBytes = params.encodedDataLength || 0;
  });
  cdp.on('Network.loadingFailed', (params) => {
    const rec = requests.get(params.requestId);
    if (rec) {
      rec.failed = true;
      failed.push({ url: rec.url, error: params.errorText });
    }
  });

  await page.goto(url, { waitUntil: 'networkidle', timeout: 45000 });
  if (options.waitForSelector) {
    await page.locator(options.waitForSelector).first().waitFor({ timeout: 20000 }).catch(() => {});
  }
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(500);

  const perf = await page.evaluate(() => {
    const nav = performance.getEntriesByType('navigation')[0];
    const res = performance.getEntriesByType('resource');
    const byUrl = {};
    for (const r of res) {
      if (!byUrl[r.name]) byUrl[r.name] = { encodedBodySize: 0, decodedBodySize: 0, duration: 0 };
      byUrl[r.name].encodedBodySize += r.encodedBodySize || 0;
      byUrl[r.name].decodedBodySize += r.decodedBodySize || 0;
      byUrl[r.name].duration = Math.max(byUrl[r.name].duration, Math.round(r.duration * 100) / 100);
    }
    return {
      ttfb: nav ? Math.round((nav.responseStart - nav.requestStart) * 100) / 100 : null,
      dcl: nav ? Math.round(nav.domContentLoadedEventEnd * 100) / 100 : null,
      load: nav ? Math.round(nav.loadEventEnd * 100) / 100 : null,
      docEncoded: nav ? (nav.encodedBodySize || 0) : 0,
      docDecoded: nav ? (nav.decodedBodySize || 0) : 0,
      lcp: window.__p12c.lcp,
      cls: Math.round((window.__p12c.cls || 0) * 10000) / 10000,
      byUrl,
    };
  });

  let totalRequests = 0;
  let totalTransfer = 0;
  let totalEncoded = 0;
  const byType = {};
  const bySource = {};
  const assets = [];

  for (const rec of requests.values()) {
    if (rec.url.startsWith('data:') || rec.url.startsWith('blob:')) continue;
    totalRequests += 1;
    totalTransfer += rec.transferBytes;
    const timing = perf.byUrl[rec.url];
    const encoded = rec.type === 'Document' ? perf.docEncoded : (timing ? timing.encodedBodySize : 0);
    totalEncoded += encoded;

    const t = rec.type || 'Other';
    if (!byType[t]) byType[t] = { count: 0, transferBytes: 0, encodedBytes: 0 };
    byType[t].count += 1;
    byType[t].transferBytes += rec.transferBytes;
    byType[t].encodedBytes += encoded;

    const src = classifySource(rec.url);
    if (!bySource[src]) bySource[src] = { count: 0, transferBytes: 0, encodedBytes: 0 };
    bySource[src].count += 1;
    bySource[src].transferBytes += rec.transferBytes;
    bySource[src].encodedBytes += encoded;

    assets.push({
      url: rec.url.replace(/^http:\/\/localhost(:\d+)?\/wp5/, ''),
      type: t,
      source: src,
      status: rec.status,
      transferBytes: rec.transferBytes,
      encodedBytes: encoded,
    });
  }

  assets.sort((a, b) => b.transferBytes - a.transferBytes);
  await context.close();

  return {
    width,
    totalRequests,
    totalTransferBytes: totalTransfer,
    totalEncodedBytes: totalEncoded,
    ttfbMs: perf.ttfb,
    dclMs: perf.dcl,
    loadMs: perf.load,
    lcpMs: perf.lcp,
    cls: perf.cls,
    byType,
    bySource,
    topAssets: assets.slice(0, 25),
    pageErrors,
    consoleErrors,
    external: [...external],
    failed,
  };
}

function summarize(runs) {
  const getType = (r, t, k) => (r.byType[t] ? r.byType[t][k] : 0);
  return {
    samples: runs.length,
    totalRequests: median(runs.map((r) => r.totalRequests)),
    totalTransferBytes: median(runs.map((r) => r.totalTransferBytes)),
    totalEncodedBytes: median(runs.map((r) => r.totalEncodedBytes)),
    jsCount: median(runs.map((r) => getType(r, 'Script', 'count'))),
    jsTransferBytes: median(runs.map((r) => getType(r, 'Script', 'transferBytes'))),
    jsEncodedBytes: median(runs.map((r) => getType(r, 'Script', 'encodedBytes'))),
    cssCount: median(runs.map((r) => getType(r, 'Stylesheet', 'count'))),
    cssTransferBytes: median(runs.map((r) => getType(r, 'Stylesheet', 'transferBytes'))),
    cssEncodedBytes: median(runs.map((r) => getType(r, 'Stylesheet', 'encodedBytes'))),
    imgCount: median(runs.map((r) => getType(r, 'Image', 'count'))),
    imgTransferBytes: median(runs.map((r) => getType(r, 'Image', 'transferBytes'))),
    fontCount: median(runs.map((r) => getType(r, 'Font', 'count'))),
    fontTransferBytes: median(runs.map((r) => getType(r, 'Font', 'transferBytes'))),
    ttfbMs: median(runs.map((r) => r.ttfbMs)),
    dclMs: median(runs.map((r) => r.dclMs)),
    loadMs: median(runs.map((r) => r.loadMs)),
    lcpMs: median(runs.map((r) => r.lcpMs)),
    cls: median(runs.map((r) => r.cls)),
    errorsCount: runs.reduce((s, r) => s + r.pageErrors.length + r.failed.length, 0),
    externalOrigins: [...new Set(runs.flatMap((r) => r.external))],
    lastSampleSourceBreakdown: runs[runs.length - 1].bySource,
    lastSampleTopAssets: runs[runs.length - 1].topAssets,
  };
}

async function createPopulatedGuestCookies(browser) {
  const ctx = await browser.newContext();
  const cart = await ctx.request.get('http://localhost/wp5/wp-json/wc/store/v1/cart');
  const res = await ctx.request.post('http://localhost/wp5/wp-json/wc/store/v1/cart/add-item', {
    headers: { Nonce: cart.headers().nonce, Origin: 'http://localhost' },
    data: { id: 42, quantity: 1 },
  });
  if (!res.ok()) throw new Error(`Failed creating populated guest cart: ${res.status()}`);
  const cookies = await ctx.cookies();
  const sessCookie = cookies.find((c) => c.name.startsWith('wp_woocommerce_session_'));
  let sessionId = '';
  if (sessCookie) {
    let val = sessCookie.value;
    for (let i = 0; i < 3 && !val.includes('|'); i += 1) val = decodeURIComponent(val);
    sessionId = val.split('|')[0];
  }
  await ctx.close();
  return { cookies, sessionId };
}

async function measureAuthCheckout(browser) {
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'pousta-p12c-http-'));
  const theme = path.join(temp, 'poustaTheme');
  const sink = path.join(temp, 'delivery');
  const key = crypto.randomBytes(32).toString('hex');
  const token = crypto.randomBytes(32).toString('hex');
  const phone = '099' + String(crypto.randomInt(10000000, 99999999));
  const ip = '127.' + [1, 2, 3].map(() => crypto.randomInt(1, 255)).join('.');
  const env = { ...process.env, WP_ENVIRONMENT_TYPE: 'local', POUSTA_OTP_IDENTITY_KEY: key };
  let server, baseline, flow = '';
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
    for (const file of fs.readdirSync(root).filter((n) => n.endsWith('.php') || n === 'style.css')) {
      fs.copyFileSync(path.join(root, file), path.join(theme, file));
    }
    for (const dir of ['assets', 'template-parts', 'woocommerce']) {
      if (fs.existsSync(path.join(root, dir))) fs.cpSync(path.join(root, dir), path.join(theme, dir), { recursive: true });
    }
    const copy = path.join(theme, 'inc', 'otp.php');
    const src = fs.readFileSync(copy, 'utf8');
    const from = "defined( 'WP_CLI' ) && WP_CLI && defined( 'POUSTA_LOCAL_OTP_TEST' )";
    const to = "defined( 'POUSTA_HTTP_TEST_HARNESS' ) && POUSTA_HTTP_TEST_HARNESS && defined( 'POUSTA_LOCAL_OTP_TEST' )";
    fs.writeFileSync(copy, src.replace(from, to), { mode: 0o600 });

    const port = await new Promise((resolve, reject) => {
      const s = net.createServer();
      s.once('error', reject);
      s.listen(0, '127.0.0.1', () => { const p = s.address().port; s.close(() => resolve(p)); });
    });
    const origin = `http://localhost:${port}`;
    server = spawn(php, ['-S', `127.0.0.1:${port}`, path.join(root, 'tests/p09-http-router.php')], {
      env: {
        ...env,
        POUSTA_HTTP_TEST_TOKEN: token,
        POUSTA_HTTP_TEST_THEME: theme,
        POUSTA_HTTP_TEST_HOME: `${origin}/wp5`,
        POUSTA_HTTP_TEST_SITEURL: baseline.siteurl,
        POUSTA_HTTP_TEST_WP_ROOT: wp,
        POUSTA_HTTP_TEST_IP: ip,
        POUSTA_HTTP_TEST_SINK: sink,
        POUSTA_HTTP_TEST_PURCHASE: '',
      },
      windowsHide: true,
      stdio: 'ignore',
    });
    for (let i = 0; i < 100; i++) {
      const ok = await new Promise((resolve) => {
        const s = net.connect(port, '127.0.0.1');
        s.once('connect', () => { s.destroy(); resolve(true); });
        s.once('error', () => resolve(false));
      });
      if (ok) break;
      await new Promise((r) => setTimeout(r, 50));
    }

    const authCtx = await browser.newContext({ extraHTTPHeaders: { 'X-Pousta-Test-Token': token } });
    const authPage = await authCtx.newPage();
    await authPage.goto(`${origin}/wp5/my-account/`, { waitUntil: 'domcontentloaded' });
    await authPage.locator('#pousta-phone').fill(phone);
    await authPage.locator('[data-auth-phone] button[type=submit]').click();
    await authPage.locator('[data-auth-code]:visible').waitFor();
    flow = (await authCtx.cookies()).find((e) => e.name === 'pousta_otp_flow')?.value || '';
    const code = fs.readFileSync(sink, 'utf8');
    fs.unlinkSync(sink);
    await authPage.locator('#pousta-code').fill(code);
    await Promise.all([authPage.waitForURL(/my-account/), authPage.locator('[data-auth-code] button[type=submit]').click()]);
    await authPage.locator('.pousta-account-hero').waitFor();
    const cart = await authCtx.request.get(`${origin}/wp5/index.php?rest_route=/wc/store/v1/cart`);
    await authCtx.request.post(`${origin}/wp5/index.php?rest_route=/wc/store/v1/cart/add-item`, {
      headers: { Nonce: cart.headers().nonce, Origin: origin },
      data: { id: baseline.variation, quantity: 1 },
    });
    const cookies = await authCtx.cookies();
    await authCtx.close();

    const results = {};
    for (const width of [390, 1280]) {
      const runs = [];
      for (let i = 0; i < SAMPLES; i += 1) {
        runs.push(await measureOneLoad(browser, `${origin}/wp5/checkout/`, width, {
          cookies,
          extraHTTPHeaders: { 'X-Pousta-Test-Token': token },
          waitForSelector: 'form.checkout',
        }));
      }
      results[width] = summarize(runs);
    }
    return results;
  } finally {
    if (server && server.exitCode === null) {
      server.kill();
      await Promise.race([new Promise((r) => server.once('exit', r)), new Promise((r) => setTimeout(r, 2000))]);
    }
    if (baseline) db({ mode: 'cleanup', flow, users: baseline.users });
    fs.rmSync(temp, { recursive: true, force: true });
  }
}

async function diagnoseBlankImages(browser) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  const cdp = await contextCdp(ctx, page);
  await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
  const beforeScroll = await page.evaluate(() => [...document.querySelectorAll('#magazine img')].map((img) => ({
    src: img.currentSrc || img.getAttribute('src'),
    loading: img.getAttribute('loading'),
    complete: img.complete,
    naturalWidth: img.naturalWidth,
    widthAttr: img.getAttribute('width'),
    heightAttr: img.getAttribute('height'),
  })));
  await page.locator('#magazine').scrollIntoViewIfNeeded();
  const immediateAfterScroll = await page.evaluate(() => [...document.querySelectorAll('#magazine img')].map((img) => ({
    src: img.currentSrc || img.getAttribute('src'),
    complete: img.complete,
    naturalWidth: img.naturalWidth,
  })));
  await page.evaluate(async () => {
    await Promise.all([...document.querySelectorAll('#magazine img')].map((img) => {
      if (img.complete && img.naturalWidth > 0) return null;
      return new Promise((res) => { img.addEventListener('load', res, { once: true }); img.addEventListener('error', res, { once: true }); setTimeout(res, 5000); });
    }));
  });
  const afterLoad = await page.evaluate(() => [...document.querySelectorAll('#magazine img')].map((img) => ({
    src: img.currentSrc || img.getAttribute('src'),
    complete: img.complete,
    naturalWidth: img.naturalWidth,
    rect: img.getBoundingClientRect().toJSON(),
  })));

  await page.goto('http://localhost/wp5/?p=62', { waitUntil: 'networkidle' });
  const articleBefore = await page.evaluate(() => [...document.querySelectorAll('.editorial-grid img, .editorial-products img')].map((img) => ({
    src: img.currentSrc || img.getAttribute('src'),
    loading: img.getAttribute('loading'),
    complete: img.complete,
    naturalWidth: img.naturalWidth,
  })));
  const rel = page.locator('.editorial-grid, .editorial-products').first();
  if (await rel.count()) await rel.scrollIntoViewIfNeeded();
  await page.evaluate(async () => {
    await Promise.all([...document.querySelectorAll('.editorial-grid img, .editorial-products img')].map((img) => {
      if (img.complete && img.naturalWidth > 0) return null;
      return new Promise((res) => { img.addEventListener('load', res, { once: true }); img.addEventListener('error', res, { once: true }); setTimeout(res, 5000); });
    }));
  });
  const articleAfter = await page.evaluate(() => [...document.querySelectorAll('.editorial-grid img, .editorial-products img')].map((img) => ({
    src: img.currentSrc || img.getAttribute('src'),
    complete: img.complete,
    naturalWidth: img.naturalWidth,
  })));
  await ctx.close();
  return { homeMagazine: { beforeScroll, immediateAfterScroll, afterLoad }, articleRelated: { articleBefore, articleAfter } };
}

async function contextCdp(ctx, page) {
  const cdp = await ctx.newCDPSession(page);
  await cdp.send('Network.enable');
  await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
  return cdp;
}

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const report = { phase, samplesPerRoute: SAMPLES, routes: {}, blankImageDiagnosis: null };
  try {
    for (const [name, url] of Object.entries(URLS)) {
      report.routes[name] = {};
      for (const width of [390, 1280]) {
        const runs = [];
        for (let i = 0; i < SAMPLES; i += 1) {
          runs.push(await measureOneLoad(browser, url, width));
        }
        report.routes[name][width] = summarize(runs);
        console.log(`${name} @${width}: req=${report.routes[name][width].totalRequests} transfer=${report.routes[name][width].totalTransferBytes} enc=${report.routes[name][width].totalEncodedBytes} js=${report.routes[name][width].jsCount}/${report.routes[name][width].jsTransferBytes} css=${report.routes[name][width].cssCount}/${report.routes[name][width].cssTransferBytes} ttfb=${report.routes[name][width].ttfbMs}ms lcp=${report.routes[name][width].lcpMs}ms cls=${report.routes[name][width].cls}`);
      }
    }

    report.routes.cartPopulated = {};
    report.routes.checkoutGuest = {};
    for (const width of [390, 1280]) {
      const cartRuns = [];
      const guestRuns = [];
      for (let i = 0; i < SAMPLES; i += 1) {
        const guest = await createPopulatedGuestCookies(browser);
        try {
          cartRuns.push(await measureOneLoad(browser, 'http://localhost/wp5/cart/', width, { cookies: guest.cookies }));
          guestRuns.push(await measureOneLoad(browser, 'http://localhost/wp5/checkout/', width, { cookies: guest.cookies, waitForSelector: '[data-pousta-auth]' }));
        } finally {
          cleanGuestSession(guest.sessionId);
        }
      }
      report.routes.cartPopulated[width] = summarize(cartRuns);
      report.routes.checkoutGuest[width] = summarize(guestRuns);
      console.log(`cartPopulated @${width}: req=${report.routes.cartPopulated[width].totalRequests} transfer=${report.routes.cartPopulated[width].totalTransferBytes} js=${report.routes.cartPopulated[width].jsCount} css=${report.routes.cartPopulated[width].cssCount}`);
      console.log(`checkoutGuest @${width}: req=${report.routes.checkoutGuest[width].totalRequests} transfer=${report.routes.checkoutGuest[width].totalTransferBytes} js=${report.routes.checkoutGuest[width].jsCount} css=${report.routes.checkoutGuest[width].cssCount}`);
    }

    report.routes.checkoutAuthLoopback = await measureAuthCheckout(browser);
    for (const width of [390, 1280]) {
      console.log(`checkoutAuthLoopback @${width}: req=${report.routes.checkoutAuthLoopback[width].totalRequests} transfer=${report.routes.checkoutAuthLoopback[width].totalTransferBytes} js=${report.routes.checkoutAuthLoopback[width].jsCount} css=${report.routes.checkoutAuthLoopback[width].cssCount}`);
    }

    if (phase === 'before') {
      report.blankImageDiagnosis = await diagnoseBlankImages(browser);
      console.log('Blank image diagnosis:', JSON.stringify(report.blankImageDiagnosis, null, 2));
    }

    fs.writeFileSync(path.join(outDir, `${phase}.json`), JSON.stringify(report, null, 2));
    console.log(`Saved ${path.join(outDir, `${phase}.json`)}`);
  } finally {
    await browser.close();
  }
})().catch((err) => { console.error(err); process.exitCode = 1; });

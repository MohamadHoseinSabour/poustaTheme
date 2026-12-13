/* Owner-assisted login: no credentials, cookies, page contents or consultation rows are logged. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const folder = 'C:/Users/mmhhs/.codex/pousta-p12-audit';
fs.mkdirSync(folder, { recursive: true });

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: false });
  try {
    const context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
    const page = await context.newPage();
    await page.goto('http://localhost/wp5/wp-admin/', { waitUntil: 'domcontentloaded' });
    console.log('Owner-assisted Edge window is open; waiting for local admin login.');
    await page.waitForURL(/\/wp-admin\/(?!.*wp-login)/, { timeout: 300000 });
    for (const [name, url] of [['settings', 'http://localhost/wp5/wp-admin/admin.php?page=pousta-settings'], ['consultation', 'http://localhost/wp5/wp-admin/admin.php?page=pousta-consultations']]) {
      const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
      await page.evaluate(() => document.fonts.ready);
      const heading = await page.locator('.wrap h1').first().innerText().catch(() => 'unavailable');
      const mask = page.locator('#wpadminbar, #adminmenuwrap, input, textarea, select, img, .pousta-media-name, .widefat tbody, .notice, .updated, .error');
      await page.screenshot({ path: `${folder}/admin-${name}-redacted.png`, mask: [mask] });
      console.log(`Admin ${name}: HTTP ${response.status()}, heading ${heading}; private fields masked.`);
    }
    await context.close();
    console.log('Owner-assisted admin audit complete.');
  } finally { await browser.close(); }
})().catch((error) => { console.error(`Owner-assisted admin audit failed: ${error.message}`); process.exitCode = 1; });

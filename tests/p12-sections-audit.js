/* Capture previously uninspected homepage sections; public context only. */
const { chromium } = require('@playwright/test');
const fs = require('fs');
const out = 'C:/Users/mmhhs/.codex/pousta-p12-audit';
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const page = await context.newPage();
      await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
      const ids = await page.locator('main section[id]').evaluateAll((sections) => sections.map((section) => section.id));
      const captured = [];
      for (const id of ids) {
        if (!/^[a-z0-9-]+$/.test(id) || fs.existsSync(`${out}/${width}-home-${id}.png`)) continue;
        const section = page.locator(`#${id}`);
        if (!(await section.isVisible())) continue;
        await section.scrollIntoViewIfNeeded();
        const ready = await section.evaluate(async (node) => Promise.race([
          Promise.all([...node.querySelectorAll('img')].map((image) => image.decode().then(() => true).catch(() => false))).then((items) => items.every(Boolean)),
          new Promise((resolve) => setTimeout(() => resolve(false), 5000)),
        ]));
        if (!ready) { console.log(`${width} ${id}: images not ready; skipped evidence`); continue; }
        await page.screenshot({ path: `${out}/${width}-home-${id}.png` });
        captured.push(id);
      }
      console.log(`${width} previously uninspected visible sections: ${captured.join(', ')}`);
      await context.close();
    }
  } finally { await browser.close(); }
})().catch((error) => { console.error(error.message); process.exitCode = 1; });

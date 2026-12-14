/* Read-only checks against actual catalog, home, quiz and product prices. */
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [360, 390, 430]) {
      const page = await browser.newPage({ viewport: { width, height: 700 }, reducedMotion: 'reduce' });
      for (const path of ['', 'shop/']) {
        await page.goto(`http://localhost/wp5/${path}`, { waitUntil: 'networkidle' });
        const failures = await page.locator('.card-price').evaluateAll(nodes => nodes.filter(node => node.clientWidth && node.scrollWidth > node.clientWidth + 1).length);
        if (failures) throw new Error(`${width} ${path || 'home'}: ${failures} price regions require scrolling`);
      }
      const stress = await page.locator('.pousta-card--simple').first().evaluate(card => {
        const sample = card.cloneNode(true); sample.style.cssText = 'position:fixed;top:-2000px;width:150px';
        const price = sample.querySelector('.card-price');
        price.innerHTML = '<span class="amount">1234567890123456789</span>';
        document.body.append(sample);
        const amount = price.querySelector('.amount');
        const range = document.createRange(); const text = amount.firstChild; const tops = [];
        for (let i = 0; i < text.length; i++) { range.setStart(text, i); range.setEnd(text, i + 1); tops.push(range.getBoundingClientRect().top); }
        const a = price.getBoundingClientRect(), b = sample.querySelector('.card-add').getBoundingClientRect();
        const result = { split: new Set(tops).size !== 1, collision: a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top, scroll: price.scrollWidth > price.clientWidth };
        sample.remove(); return result;
      });
      if (stress.split || stress.collision) throw new Error(`Long-price stress failed: ${JSON.stringify(stress)}`);
      await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
      await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
      const dialog = page.locator('#pousta-routine');
      await dialog.locator('select[name="skin"]').selectOption('dry');
      await dialog.locator('button[type="submit"]').click();
      await dialog.locator('.routine-slot').first().waitFor();
      await dialog.getByRole('button', { name: 'رفتن به جمع و افزودن به سبد' }).click();
      if (!await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).evaluate(node => node === document.activeElement)) throw new Error('Summary shortcut did not focus action');
      console.log(`${width}: home/shop ordinary prices and routine summary shortcut passed`);
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

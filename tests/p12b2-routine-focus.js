/* Test real dialog focus geometry with short viewport and enlarged text. */
const { chromium } = require('@playwright/test');
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    for (const width of [390, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 600 }, reducedMotion: 'reduce' });
      await page.goto('http://localhost/wp5/', { waitUntil: 'networkidle' });
      await page.addStyleTag({ content: '#pousta-routine { font-size: 150%; }' });
      await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
      const dialog = page.locator('#pousta-routine');
      await dialog.locator('[name="skin"]').selectOption('dry');
      for (const period of ['am', 'pm', 'both']) {
        await dialog.locator('[name="time"]').selectOption(period);
        await dialog.locator('button[type="submit"]').click();
        await dialog.locator('.routine-slot').first().waitFor();
        const first = dialog.locator('.routine-slot').first().locator('select, input').first();
        const last = dialog.locator('.routine-slot').last().locator('select, input').last();
        for (const control of [first, last, dialog.locator('.routine-jump')]) {
          if (!await control.count()) continue;
          await control.focus();
          const check = await control.evaluate(node => {
            const bounds = node.getBoundingClientRect(), dialogBounds = node.closest('dialog').getBoundingClientRect();
            return { focused: node === document.activeElement, visible: bounds.top >= dialogBounds.top && bounds.bottom <= dialogBounds.bottom, ring: getComputedStyle(node).outlineStyle !== 'none' };
          });
          if (!check.focused || !check.visible) throw new Error(`${width} ${period}: ${JSON.stringify(check)}`);
        }
        await dialog.locator('.routine-jump').click();
        if (!await dialog.locator('.routine-summary button').evaluate(node => node === document.activeElement)) throw new Error('Summary shortcut focus failed');
      }
      await page.keyboard.press('Escape');
      if (!await page.locator('#routine-builder [data-drawer="pousta-routine"]').evaluate(node => node === document.activeElement)) throw new Error('Dialog opener focus not restored');
      console.log(`${width}: short viewport, enlarged text, AM/PM and focus geometry passed`);
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

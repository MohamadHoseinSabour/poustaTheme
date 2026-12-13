const { chromium } = require('@playwright/test');
const assert = require('assert');

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    let discoveries = 0;
    await page.route('**/wp-json/pousta/v1/routine', async (route) => {
      discoveries += 1;
      if (discoveries === 1) await new Promise((resolve) => setTimeout(resolve, 800));
      try { await route.continue(); } catch (_) { /* Aborted discovery is expected. */ }
    });
    let attempts = 0;
    const payloads = [];
    await page.route('**/wp-admin/admin-ajax.php', async (route) => {
      const body = new URLSearchParams(route.request().postData() || '');
      if (body.get('action') === 'pousta_routine_bootstrap') {
        await route.fulfill({ json: { success: true, data: { token: 'test-token', operation: 'test-operation' } } });
      } else if (body.get('action') === 'pousta_routine_add') {
        payloads.push(JSON.parse(body.get('payload'))); attempts += 1;
        if (attempts === 1) { await new Promise((resolve) => setTimeout(resolve, 300)); await route.abort(); }
        else await route.fulfill({ json: { success: true, data: { state: 'complete', items: payloads[0].items.map(() => ({ ok: true, message: 'افزوده شد' })), count: 1, mini_cart: '' } } });
      } else await route.continue();
    });
    await page.goto('http://localhost/wp5/');
    await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
    const dialog = page.locator('#pousta-routine');
    const form = dialog.locator('[data-routine]');
    await form.locator('select[name="skin"]').selectOption('dry');
    await form.locator('button[type="submit"]').click();
    await page.evaluate(() => document.dispatchEvent(new CustomEvent('pousta:routine-preferences', { detail: { skin: 'normal', preference: 'oil', budget: '' } })));
    await form.locator('button[type="submit"]').click();
    await page.waitForTimeout(1000);
    assert.strictEqual(await form.locator('select[name="skin"]').inputValue(), 'normal');
    assert.strictEqual(await form.locator('select[name="concern"]').inputValue(), 'oil');
    await page.keyboard.press('Escape');
    await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
    await form.locator('select[name="skin"]').selectOption('dry');
    await form.locator('select[name="concern"]').selectOption('hydration');
    await form.locator('button[type="submit"]').click();
    await dialog.getByText('روتین صبح', { exact: true }).waitFor();
    await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
    await page.evaluate(() => document.dispatchEvent(new CustomEvent('pousta:routine-preferences', { detail: { skin: 'oily', preference: 'oil', budget: '' } })));
    await dialog.getByRole('status').filter({ hasText: 'نتیجه دریافت نشد' }).waitFor();
    await page.keyboard.press('Escape');
    await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
    await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
    await dialog.getByRole('status').filter({ hasText: 'محصول افزوده شد' }).waitFor();
    assert.deepStrictEqual(payloads[1], payloads[0], 'Lost-response retry changed operation payload');
    assert.strictEqual(await form.locator('select[name="skin"]').inputValue(), 'dry', 'Pending result was discarded on preference transfer');
    await dialog.getByRole('button', { name: 'سبد را بررسی کردم؛ بازنشانی روتین' }).click();
    assert.strictEqual(await form.locator('select[name="skin"]').inputValue(), 'oily');
    assert(await form.locator('button[type="submit"]').isEnabled(), 'Reset left controls disabled');
    await page.unroute('**/wp-json/pousta/v1/routine');
    const choice = (value) => ({ id: 123, attributes: { attribute_format: value }, label: value, price: 125, price_text: '125', max: 20 });
    const item = { id: 456, name: 'محصول آزمون', url: '#', image: '', reason: '', max: 20, choices: [choice('small'), choice('Large Size')] };
    await page.route('**/wp-json/pousta/v1/routine', (route) => route.fulfill({ json: { slots: [
      { period: 'am', slot: 'cleanser', items: [item] }, { period: 'pm', slot: 'cleanser', items: [item] }, { period: 'pm', slot: 'moisturizer', items: [item] },
    ] } }));
    await form.locator('button[type="submit"]').click();
    await dialog.getByText('روتین صبح', { exact: true }).waitFor();
    const slots = dialog.locator('.routine-slot');
    await slots.nth(0).locator('input[type="number"]').fill('2');
    await slots.nth(1).locator('input[type="number"]').fill('3');
    await slots.nth(2).locator('select').last().selectOption('1');
    const subtotal = await dialog.locator('p').filter({ hasText: 'جمع تقریبی محصولات انتخابی' }).innerText();
    assert(subtotal.includes('500'), `Distinct wildcard subtotal or max quantity incorrect: ${subtotal}`);
    await dialog.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
    await dialog.getByRole('status').filter({ hasText: 'محصول افزوده شد' }).waitFor();
    assert.strictEqual(payloads[2].items.length, 2, 'Different wildcard attributes collapsed or identical items duplicated');
    assert.deepStrictEqual(payloads[2].items.map((entry) => entry.quantity), [3, 1], 'Identical items did not use the greater selected quantity');
    console.log('Delayed discovery, transfer, drawer reopen and lost-response retry UI passed (mocked cart transport).');
  } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });

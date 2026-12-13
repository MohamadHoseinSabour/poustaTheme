const { chromium } = require('@playwright/test');
const { spawnSync } = require('child_process');
const assert = require('assert');
const crypto = require('crypto');
const origin = 'http://localhost';
const base = `${origin}/wp5`;
const php = 'X:/apps/wamp/bin/php/php8.2.29/php.exe';
const phar = 'X:/apps/wamp/bin/wp-cli/wp-cli.phar';

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const contexts = [];
  const identities = [];
  const marker = crypto.randomBytes(12).toString('hex');
  let fixturesCreated = false;
  const fixture = (input) => {
    const run = spawnSync(php, [phar, '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-fixtures.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify({ marker, ...input }), encoding: 'utf8', windowsHide: true });
    if (run.status !== 0) throw new Error(`Fixture operation ${input.mode} failed: ${run.status}; marker ${marker}`);
    return run.stdout.trim();
  };
  const ajax = (context, action, data, originHeader = origin) => context.request.post(`${base}/wp-admin/admin-ajax.php`, { headers: { Origin: originHeader }, form: { action, ...(data ? { payload: JSON.stringify(data) } : {}) } });
  const bootstrap = async (context, identity) => {
    const response = await ajax(context, 'pousta_routine_bootstrap');
    const value = await response.json();
    assert(response.ok() && value.success, 'bootstrap failed');
    identity.token = value.data.token;
    identity.operations.push(value.data.operation);
    const cookies = await context.cookies();
    const cookie = cookies.find((c) => c.name.startsWith('wp_woocommerce_session_'));
    assert(cookie, 'WC session cookie missing');
    let decoded = cookie.value;
    for (let i = 0; i < 3 && !decoded.includes('||'); i += 1) decoded = decodeURIComponent(decoded);
    identity.session = decoded.split('|')[0];
    return value.data;
  };
  const cart = async (context) => (await context.request.get(`${base}/wp-json/wc/store/v1/cart`)).json();
  try {
    const fixtureData = JSON.parse(fixture({ mode: 'create' })); fixturesCreated = true;
    const context = await browser.newContext(); contexts.push(context);
    const other = await browser.newContext(); contexts.push(other);
    const identity = { operations: [] }; identities.push(identity);
    const otherIdentity = { operations: [] }; identities.push(otherIdentity);
    const response = await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin: 'dry', concern: 'hydration', time: 'both', budget: null } });
    const routine = await response.json();
    assert.deepStrictEqual(routine.slots.map((slot) => `${slot.period}:${slot.slot}`), ['am:cleanser', 'am:moisturizer', 'am:sunscreen', 'pm:cleanser', 'pm:moisturizer'], 'Routine slot order incorrect');
    const routineIds = routine.slots.flatMap((slot) => slot.items.map((candidate) => candidate.id));
    assert(!routineIds.includes(fixtureData.ambiguous) && !routineIds.includes(fixtureData.obsolete) && !routineIds.includes(fixtureData.obsolete_time), 'Contradictory/obsolete metadata accepted');
    const unknownResponse = await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin: 'unknown', concern: 'hydration', time: 'both', budget: null } });
    const unknown = await unknownResponse.json();
    const unknownIds = unknown.slots.flatMap((slot) => slot.items.map((candidate) => candidate.id));
    assert(unknownIds.includes(fixtureData.all) && !unknownIds.includes(fixtureData.simple), 'Unknown skin did not require suitable-all');
    for (const skin of ['dry', 'oily', 'normal', 'combination']) {
      const selectedSkin = await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin, concern: 'hydration', time: 'am', budget: null } });
      assert.strictEqual(selectedSkin.status(), 200, `Skin ${skin} rejected`);
      assert.deepStrictEqual((await selectedSkin.json()).slots.map((slot) => slot.slot), ['cleanser', 'moisturizer', 'sunscreen']);
    }
    const evening = await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin: 'dry', concern: 'hydration', time: 'pm', budget: null } });
    assert.deepStrictEqual((await evening.json()).slots.map((slot) => slot.slot), ['cleanser', 'moisturizer']);
    const budgetResponse = await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin: 'dry', concern: 'hydration', time: 'both', budget: '99' } });
    assert(!(await budgetResponse.json()).slots.flatMap((slot) => slot.items.map((candidate) => candidate.id)).includes(fixtureData.all), 'Over-budget routine candidate accepted');
    const candidates = routine.slots.filter((slot) => slot.period === 'am' && slot.items.length);
    const first = candidates.find((slot) => slot.items[0].choices.some((c) => !c.id));
    const second = candidates.find((slot) => slot !== first && slot.items[0].choices.some((c) => !c.id));
    assert(first && second, 'Two real simple demo products required');
    const item = (slot) => {
      const product = slot.items[0]; const choice = product.choices.find((c) => !c.id);
      return { product: product.id, variation: choice.id, attributes: choice.attributes, quantity: 1, period: slot.period, step: slot.slot };
    };
    const a = item(first); const b = item(second);
    const page = await context.newPage();
    await page.goto(`${base}/`, { waitUntil: 'domcontentloaded' });
    await page.locator('#routine-builder [data-drawer="pousta-routine"]').click();
    const drawer = page.locator('#pousta-routine');
    await drawer.locator('select[name="skin"]').selectOption('dry');
    await drawer.locator('button[type="submit"]').click();
    await drawer.getByText('روتین صبح', { exact: true }).waitFor();
    const slot = drawer.locator('.routine-slot').first();
    const products = slot.locator('label').first().locator('select');
    assert((await products.locator('option').count()) > 1, 'No alternative product in fixture slot');
    if (process.env.POUSTA_P11C_VISUAL === '1') {
      const names = await products.locator('option').allTextContents();
      const variableIndex = names.findIndex((name) => name.includes('Pousta P11B disposable variable'));
      assert(variableIndex >= 0, 'Variable fixture missing from visible slot');
      await products.selectOption({ index: variableIndex });
      await slot.locator('select').last().selectOption({ index: 1 });
      for (const width of [390, 1280]) {
        await page.setViewportSize({ width, height: 900 });
        await slot.locator('select').last().scrollIntoViewIfNeeded();
        await page.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11c-review/${width}-variable.png` });
        await drawer.locator('p').filter({ hasText: 'جمع تقریبی محصولات انتخابی' }).scrollIntoViewIfNeeded();
        await page.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11c-review/${width}-subtotal.png` });
      }
      fixture({ mode: 'stock', id: fixtureData.wildcard });
      const bootstrapResponse = page.waitForResponse((response) => (response.request().postData() || '').includes('action=pousta_routine_bootstrap'));
      await drawer.getByRole('button', { name: 'افزودن انتخاب‌ها به سبد خرید' }).click();
      const uiAuth = (await (await bootstrapResponse).json()).data;
      identity.token = uiAuth.token; identity.operations.push(uiAuth.operation);
      const sessionCookie = (await context.cookies()).find((cookie) => cookie.name.startsWith('wp_woocommerce_session_'));
      let decoded = sessionCookie.value;
      for (let i = 0; i < 3 && !decoded.includes('|'); i += 1) decoded = decodeURIComponent(decoded);
      identity.session = decoded.split('|')[0];
      await drawer.getByRole('status').filter({ hasText: 'موارد ناموفق' }).waitFor({ timeout: 20000 });
      for (const width of [390, 1280]) {
        await page.setViewportSize({ width, height: 900 });
        await drawer.getByRole('status').scrollIntoViewIfNeeded();
        await page.screenshot({ path: `C:/Users/mmhhs/.codex/pousta-p11c-review/${width}-partial-success.png` });
      }
      fixture({ mode: 'stock-reset', id: fixtureData.wildcard });
    }
    await products.selectOption({ index: 1 });
    assert.strictEqual(await products.inputValue(), '1', 'Alternative selection failed');
    const enabled = slot.locator('input[type="checkbox"]');
    await enabled.uncheck(); assert(!(await enabled.isChecked()), 'Deselection failed');
    await page.keyboard.press('Escape');
    await page.goto(`${base}/?add-to-cart=${a.product}`, { waitUntil: 'domcontentloaded' });
    const cartBeforeCoupon = await context.request.get(`${base}/wp-json/wc/store/v1/cart`);
    const nonce = cartBeforeCoupon.headers().nonce;
    const couponResult = await context.request.post(`${base}/wp-json/wc/store/v1/cart/apply-coupon`, { headers: { Nonce: nonce, Origin: origin }, data: { code: fixtureData.coupon } });
    assert(couponResult.ok(), 'Native coupon application failed');
    const baseline = await cart(context);
    assert(baseline.items.some((line) => line.id === a.product), 'Native pre-existing cart item missing');
    assert(baseline.coupons.some((line) => line.code === fixtureData.coupon), 'Coupon missing');
    const simultaneousBootstrap = await Promise.all([bootstrap(context, identity), bootstrap(context, identity)]);
    const auth = simultaneousBootstrap[0];
    assert(simultaneousBootstrap.every((entry) => entry.token === auth.token), 'Concurrent bootstrap changed the session token');
    const otherAuth = await bootstrap(other, otherIdentity);
    const payload = { ...auth, skin: 'dry', concern: 'hydration', time: 'both', budget: null, items: [b, { ...a, quantity: 999 }] };
    const foreign = await ajax(context, 'pousta_routine_add', payload, 'http://foreign.invalid');
    assert.strictEqual(foreign.status(), 403, 'foreign origin accepted');
    const cross = await ajax(other, 'pousta_routine_add', payload);
    assert.strictEqual(cross.status(), 403, 'cross-session token accepted');
    const firstAdd = await ajax(context, 'pousta_routine_add', payload);
    const result = await firstAdd.json();
    assert(result.success && result.data.state === 'complete' && result.data.items[0].ok && !result.data.items[1].ok, 'partial outcome incorrect');
    const after = await cart(context);
    assert(after.items.some((line) => line.id === a.product) && after.items.some((line) => line.id === b.product), 'cart items not preserved');
    assert(after.coupons.some((line) => line.code === fixtureData.coupon), 'Coupon was not preserved');
    const replay = await (await ajax(context, 'pousta_routine_add', payload)).json();
    const afterReplay = await cart(context);
    assert.deepStrictEqual(replay.data.items, result.data.items, 'replay outcome changed');
    assert.deepStrictEqual(afterReplay.items.map((v) => [v.key, v.quantity]), after.items.map((v) => [v.key, v.quantity]), 'replay changed cart');
    const changedReplay = await (await ajax(context, 'pousta_routine_add', { ...payload, items: [{ ...b, quantity: 2 }] })).json();
    assert.strictEqual(changedReplay.data.state, 'rejected', 'changed operation payload was accepted');
    assert.deepStrictEqual((await cart(context)).items.map((v) => [v.key, v.quantity]), after.items.map((v) => [v.key, v.quantity]), 'changed replay altered cart');
    const ledgerState = (mode) => {
      const result = spawnSync(php, [phar, '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11c-ledger.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify({ mode, session: identity.session, token: identity.token, operation: auth.operation }), encoding: 'utf8', windowsHide: true });
      assert.strictEqual(result.status, 0, `Ledger fixture ${mode} failed`);
    };
    ledgerState('interrupted');
    assert.strictEqual((await (await ajax(context, 'pousta_routine_add', payload)).json()).data.state, 'processing', 'Interrupted operation replay was not blocked');
    ledgerState('expired');
    try { assert.strictEqual((await (await ajax(context, 'pousta_routine_add', payload)).json()).data.state, 'expired', 'Expired operation accepted'); }
    finally { ledgerState('restore'); }
    const next = await bootstrap(context, identity);
    const retry = { ...next, skin: 'dry', concern: 'hydration', time: 'both', budget: null, items: [{ ...a, quantity: 1 }] };
    const concurrent = await Promise.all([ajax(context, 'pousta_routine_add', retry), ajax(context, 'pousta_routine_add', retry)]);
    const concurrentResults = await Promise.all(concurrent.map((r) => r.json()));
    assert(concurrentResults.every((r) => r.success && r.data.items[0].ok), 'concurrent result mismatch');
    const finalCart = await cart(context);
    const afterQty = after.items.find((line) => line.id === a.product).quantity;
    assert.strictEqual(finalCart.items.find((line) => line.id === a.product).quantity, afterQty + 1, 'concurrent operation duplicated cart addition');
    const one = await bootstrap(context, identity);
    const two = await bootstrap(context, identity);
    const makePayload = (issued, entry) => ({ ...issued, skin: 'dry', concern: 'hydration', time: 'both', budget: null, items: [entry] });
    const parallel = await Promise.all([ajax(context, 'pousta_routine_add', makePayload(one, a)), ajax(context, 'pousta_routine_add', makePayload(two, b))]);
    const parallelResults = await Promise.all(parallel.map((r) => r.json()));
    assert(parallelResults.every((r) => r.success && r.data.items[0].ok), 'different concurrent operations failed');
    const afterParallel = await cart(context);
    for (const product of [a.product, b.product]) assert.strictEqual(afterParallel.items.find((line) => line.id === product).quantity, finalCart.items.find((line) => line.id === product).quantity + 1, 'concurrent cart update was lost');
    let overlapCart = afterParallel;
    for (let attempt = 0; attempt < 4; attempt += 1) {
      const overlapAuth = await bootstrap(context, identity);
      const nativeCart = await context.request.get(`${base}/wp-json/wc/store/v1/cart`);
      const nativeNonce = nativeCart.headers().nonce;
      const aLine = overlapCart.items.find((line) => line.id === a.product);
      const bQuantity = overlapCart.items.find((line) => line.id === b.product).quantity;
      const overlapping = await Promise.all([
        ajax(context, 'pousta_routine_add', makePayload(overlapAuth, b)),
        context.request.post(`${base}/wp-json/wc/store/v1/cart/update-item`, { headers: { Nonce: nativeNonce, Origin: origin }, data: { key: aLine.key, quantity: aLine.quantity + 1 } }),
      ]);
      assert((await overlapping[0].json()).data.items[0].ok && overlapping[1].ok(), 'Overlapping native cart operation failed');
      overlapCart = await cart(context);
      assert.strictEqual(overlapCart.items.find((line) => line.id === a.product).quantity, aLine.quantity + 1, 'Native cart update was lost');
      assert.strictEqual(overlapCart.items.find((line) => line.id === b.product).quantity, bQuantity + 1, 'Routine cart update was lost');
      assert(overlapCart.coupons.some((line) => line.code === fixtureData.coupon), 'Coupon lost during concurrent update');
    }
    const couponAuth = await bootstrap(context, identity);
    const couponNonce = (await context.request.get(`${base}/wp-json/wc/store/v1/cart`)).headers().nonce;
    const previousB = overlapCart.items.find((line) => line.id === b.product).quantity;
    const couponOverlap = await Promise.all([
      ajax(context, 'pousta_routine_add', makePayload(couponAuth, b)),
      context.request.post(`${base}/wp-json/wc/store/v1/cart/remove-coupon`, { headers: { Nonce: couponNonce, Origin: origin }, data: { code: fixtureData.coupon } }),
    ]);
    assert((await couponOverlap[0].json()).data.items[0].ok && couponOverlap[1].ok(), 'Overlapping coupon removal failed');
    const couponCart = await cart(context);
    assert(!couponCart.coupons.some((line) => line.code === fixtureData.coupon), 'Concurrent coupon removal was lost');
    assert.strictEqual(couponCart.items.find((line) => line.id === b.product).quantity, previousB + 1, 'Routine addition was lost during coupon removal');
    const corrupted = await ajax(other, 'pousta_routine_add', { ...otherAuth, token: 'invalid', skin: 'dry', concern: 'hydration', time: 'both', budget: null, items: [a] });
    assert.strictEqual(corrupted.status(), 403, 'invalid secret accepted');
    const fixtureRoutine = await (await context.request.post(`${base}/wp-json/pousta/v1/routine`, { data: { skin: 'dry', concern: 'hydration', time: 'am', budget: null } })).json();
    const selected = fixtureRoutine.slots.flatMap((slot) => slot.items).find((candidate) => candidate.id === fixtureData.parent);
    assert(selected, 'Fixture variable product not suggested');
    const v = selected.choices.find((choice) => choice.id === fixtureData.child);
    assert(v, 'Available variation missing');
    const wildcard = selected.choices.find((choice) => choice.id === fixtureData.wildcard && choice.attributes.attribute_format === 'Large Size');
    assert(wildcard, 'Valid wildcard variation combination missing');
    const baseItem = { product: fixtureData.parent, variation: v.id, attributes: v.attributes, quantity: 1, period: 'am', step: 'cleanser' };
    const submitOne = async (entry, ceiling = null) => {
      const issued = await bootstrap(context, identity);
      const res = await ajax(context, 'pousta_routine_add', { ...issued, skin: 'dry', concern: 'hydration', time: 'am', budget: ceiling, items: [entry] });
      const data = await res.json(); assert(data.success && data.data.state === 'complete', 'Fixture operation failed'); return data.data.items[0];
    };
    assert(!(await submitOne({ ...baseItem, product: fixtureData.simple })).ok, 'Wrong-parent variation accepted');
    assert(!(await submitOne({ ...baseItem, attributes: { attribute_format: 'wrong' } })).ok, 'Wrong attributes accepted');
    assert(!(await submitOne(baseItem, '119')).ok, 'Over-budget variation accepted');
    assert((await submitOne(baseItem, '120')).ok, 'Valid variation rejected');
    assert((await submitOne({ ...baseItem, variation: wildcard.id, attributes: wildcard.attributes }, '125')).ok, 'Valid wildcard variation rejected');
    const wildcardSmall = selected.choices.find((choice) => choice.id === fixtureData.wildcard && choice.attributes.attribute_format === 'small');
    assert(wildcardSmall, 'Second wildcard option missing');
    assert((await submitOne({ ...baseItem, variation: wildcardSmall.id, attributes: wildcardSmall.attributes }, '125')).ok, 'Distinct wildcard selection rejected');
    const batchAuth = await bootstrap(context, identity);
    const wildcardBatch = [wildcard, wildcardSmall].map((choice) => ({ ...baseItem, variation: choice.id, attributes: choice.attributes }));
    const batchResult = await (await ajax(context, 'pousta_routine_add', { ...batchAuth, skin: 'dry', concern: 'hydration', time: 'am', budget: '125', items: wildcardBatch })).json();
    assert(batchResult.success && batchResult.data.items.every((entry) => entry.ok), 'Distinct wildcard choices in one operation were collapsed');
    assert(!(await submitOne({ ...baseItem, quantity: 2 })).ok, 'Insufficient remaining stock accepted');
    fixture({ mode: 'stock', id: fixtureData.child });
    assert(!(await submitOne(baseItem)).ok, 'Changed unavailable variation accepted');
    const single = { product: fixtureData.sold, variation: 0, attributes: [], quantity: 2, period: 'am', step: 'cleanser' };
    assert(!(await submitOne(single)).ok, 'Sold-individually product accepted quantity two');
    assert((await submitOne({ ...single, quantity: 1 })).ok, 'Sold-individually quantity one rejected');
    assert(!(await submitOne({ ...single, quantity: 1 })).ok, 'Sold-individually product added twice');
    fixture({ mode: 'price', id: fixtureData.simple });
    assert(!(await submitOne({ ...single, product: fixtureData.simple, quantity: 1 }, '150')).ok, 'Changed price over budget accepted');
    console.log('Actual HTTP guest cart: origin/session denial, partial success, replay, retry, concurrent same operation, existing cart/coupon, variation, stock, price and sold-individually checks passed.');
  } finally {
    let cleanupError = null;
    for (const identity of identities) {
      if (!identity.session || !identity.token || !identity.operations.length) continue;
      const clean = spawnSync(php, [phar, '--path=X:/apps/wamp/www/wp5', 'eval-file', 'tests/p11b-clean.php'], { env: { ...process.env, POUSTA_DEMO_ALLOW: 'local-development' }, input: JSON.stringify(identity), encoding: 'utf8', windowsHide: true });
      if (clean.status !== 0) { cleanupError = `Fixture cleanup failed (status ${clean.status}; session length ${identity.session.length}; operation count ${identity.operations.length}).`; continue; }
      console.log(clean.stdout.trim());
    }
    for (const context of contexts) await context.close();
    await browser.close();
    if (fixturesCreated) fixture({ mode: 'cleanup' });
    if (cleanupError) throw new Error(cleanupError);
  }
})().catch((error) => { console.error(error); process.exitCode = 1; });

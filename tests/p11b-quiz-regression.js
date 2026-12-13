const { chromium } = require('@playwright/test');
const assert = require('assert');

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const disabled = await browser.newContext({ javaScriptEnabled: false });
    const pageWithoutJs = await disabled.newPage();
    await pageWithoutJs.goto('http://localhost/wp5/');
    assert.strictEqual(await pageWithoutJs.locator('[data-quiz]').getAttribute('method'), 'post', 'No-JS form can submit quiz answers via GET');
    await disabled.close();
    const page = await browser.newPage();
    let count = 0;
    await page.route('**/wp-json/pousta/v1/quiz', async (route) => {
      count += 1;
      if (count === 1) await new Promise((resolve) => setTimeout(resolve, 900));
      try { await route.continue(); } catch (_) { /* An obsolete request can be aborted. */ }
    });
    await page.goto('http://localhost/wp5/');
    const quiz = page.locator('[data-quiz]');
    await quiz.locator('input[value="dry"]').check();
    await quiz.locator('[data-quiz-next]').click();
    await quiz.locator('input[value="hydration"]').check();
    await quiz.locator('button[type="submit"]').click();
    await quiz.locator('[data-quiz-back]').last().click();
    await quiz.locator('input[value="oil"]').check();
    await quiz.locator('button[type="submit"]').click();
    await quiz.locator('[data-quiz-catalog]:visible').waitFor();
    await page.waitForTimeout(1100);
    assert((await quiz.locator('[data-quiz-summary]').innerText()).includes('کنترل چربی'), 'An old response replaced the current selection');
    await page.close();
    console.log('No-JS form method and stale quiz response rejection passed.');
  } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });

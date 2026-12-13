/* The drawer keeps preferences and choices in memory only. */
(() => {
  const form = document.querySelector('[data-routine]');
  if (!form) return;
  const results = form.querySelector('[data-routine-results]');
  const labels = { cleanser: 'شوینده', moisturizer: 'مرطوب‌کننده', sunscreen: 'ضدآفتاب' };
  let version = 0;
  let request;
  const node = (tag, text) => { const el = document.createElement(tag); if (text) el.textContent = text; return el; };
  const money = (value) => {
    const parts = value.toFixed(Number(form.dataset.decimals)).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, form.dataset.thousand);
    const amount = parts.join(form.dataset.decimal);
    return form.dataset.format.replace('%1$s', form.dataset.currency).replace('%2$s', amount);
  };
  document.addEventListener('pousta:routine-preferences', (event) => {
    const data = event.detail;
    form.elements.skin.value = data.skin;
    form.elements.concern.value = data.preference;
    form.elements.budget.value = data.budget || '';
    results.replaceChildren();
  });
  form.addEventListener('change', (event) => {
    if (event.target.closest('[data-routine-results]')) return;
    version += 1;
    if (request) request.abort();
    results.replaceChildren();
  });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const thisVersion = ++version;
    if (request) request.abort();
    request = new AbortController();
    results.textContent = 'در حال بررسی محصولات…';
    try {
      const response = await fetch(form.dataset.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ skin: form.elements.skin.value, concern: form.elements.concern.value, time: form.elements.time.value, budget: form.elements.budget.value || null }), signal: request.signal });
      if (!response.ok) throw new Error('request failed');
      const data = await response.json();
      if (version !== thisVersion) return;
      results.replaceChildren();
      if (form.elements.skin.value === 'unknown') results.append(node('p', 'چون نوع پوست مشخص نشده، فقط محصولات دارای برچسب «مناسب همهٔ انواع پوست» نمایش داده می‌شوند.'));
      const selected = [];
      let operation = null;
      let token = null;
      let pendingBatch = null;
      let pendingPreferences = null;
      let inFlight = false;
      let previousPeriod = '';
      const total = node('p');
      const refresh = () => {
        const unique = new Map();
        selected.forEach((entry) => {
          if (!entry.enabled.checked || !entry.item || !entry.choice) return;
          const key = `${entry.item.id}:${entry.choice.id}`;
          const qty = Math.max(1, Math.min(entry.choice.max || 20, Number(entry.quantity.value) || 1));
          const current = unique.get(key);
          if (!current || current.qty < qty) unique.set(key, { price: entry.choice.price, qty });
        });
        const sum = [...unique.values()].reduce((amount, item) => amount + item.price * item.qty, 0);
        total.textContent = `جمع تقریبی محصولات انتخابی: ${money(sum)}؛ هزینهٔ ارسال، مالیات و تخفیف در سبد محاسبه می‌شود.`;
      };
      data.slots.forEach((slot) => {
        if (slot.period !== previousPeriod) { results.append(node('h3', slot.period === 'am' ? 'روتین صبح' : 'روتین شب')); previousPeriod = slot.period; }
        const panel = node('section'); panel.className = 'routine-slot';
        panel.append(node('h4', labels[slot.slot]));
        if (!slot.items.length) { panel.append(node('p', 'محصول مناسب با مشخصات و بودجهٔ انتخابی پیدا نشد؛ این مرحله خالی می‌ماند.')); results.append(panel); return; }
        const selectLabel = node('label', 'انتخاب محصول');
        const select = node('select');
        slot.items.forEach((item, index) => { const option = node('option', item.name); option.value = String(index); select.append(option); });
        selectLabel.append(select); panel.append(selectLabel);
        const detail = node('div'); panel.append(detail);
        const enabledLabel = node('label'); const enabled = node('input'); enabled.type = 'checkbox'; enabled.checked = true;
        enabledLabel.append(enabled, document.createTextNode(' انتخاب این محصول')); panel.append(enabledLabel);
        const quantityLabel = node('label', 'تعداد'); const quantity = node('input'); quantity.type = 'number'; quantity.min = '1'; quantity.max = '20'; quantity.value = '1'; quantityLabel.append(quantity); panel.append(quantityLabel);
        const entry = { enabled, quantity, item: null, choice: null, period: slot.period, slot: slot.slot };
        selected.push(entry);
        const displayItem = () => {
          const item = slot.items[Number(select.value)]; entry.item = item;
          detail.replaceChildren();
          if (item.image) { const img = node('img'); img.src = item.image; img.alt = ''; detail.append(img); }
          const link = node('a', item.name); link.href = item.url; detail.append(link, node('p', item.reason));
          const variationLabel = node('label', item.choices.length > 1 || item.choices[0].id ? 'انتخاب تنوع' : 'محصول');
          const variation = node('select');
          item.choices.forEach((choice, index) => { const option = node('option', `${choice.label || item.name} — ${choice.price_text}`); option.value = String(index); variation.append(option); });
          variationLabel.append(variation); detail.append(variationLabel);
          const setChoice = () => { entry.choice = item.choices[Number(variation.value)]; quantity.max = String(Math.min(item.max, entry.choice.max || 20)); if (Number(quantity.value) > Number(quantity.max)) quantity.value = quantity.max; refresh(); };
          variation.addEventListener('change', setChoice); setChoice();
        };
        select.addEventListener('change', displayItem); enabled.addEventListener('change', refresh); quantity.addEventListener('input', refresh);
        displayItem(); results.append(panel);
      });
      results.append(total);
      const add = node('button', 'افزودن انتخاب‌ها به سبد خرید'); add.type = 'button';
      const status = node('p'); status.setAttribute('role', 'status');
      const cartLink = node('a', 'مشاهده سبد خرید'); cartLink.href = form.dataset.cart;
      const close = node('button', 'ادامه خرید'); close.type = 'button';
      close.addEventListener('click', () => form.closest('dialog')?.close());
      const lockControls = (locked) => {
        form.querySelectorAll('select, input, button[type="submit"]').forEach((control) => { control.disabled = locked || control.dataset.routineCompleted === '1'; });
      };
      const ajax = async (action, payload) => {
        const body = new URLSearchParams({ action });
        if (payload) body.set('payload', JSON.stringify(payload));
        const response = await fetch(form.dataset.ajax, { method: 'POST', body, credentials: 'same-origin', cache: 'no-store' });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.data?.message || 'درخواست سبد انجام نشد.');
        return data.data;
      };
      add.addEventListener('click', async () => {
        if (inFlight) return;
        const groups = new Map();
        let invalidQuantity = false;
        selected.forEach((entry) => {
          if (!entry.enabled.checked || !entry.item || !entry.choice) return;
          const key = `${entry.item.id}:${entry.choice.id}`;
          const quantity = Number(entry.quantity.value);
          if (!Number.isInteger(quantity) || quantity < 1 || quantity > Number(entry.quantity.max)) { invalidQuantity = true; return; }
          const current = groups.get(key);
          if (current) { current.item.quantity = Math.max(current.item.quantity, quantity); current.entries.push(entry); }
          else groups.set(key, { item: { product: entry.item.id, variation: entry.choice.id, attributes: entry.choice.attributes, quantity, step: entry.slot, period: entry.period }, entries: [entry] });
        });
        if (invalidQuantity && !pendingBatch) { status.textContent = 'تعداد یکی از محصولات معتبر نیست.'; return; }
        if (!groups.size && !pendingBatch) { status.textContent = 'ابتدا یک محصول و تعداد معتبر انتخاب کنید.'; return; }
        const batch = pendingBatch || [...groups.values()];
        inFlight = true; add.disabled = true; lockControls(true); status.textContent = 'در حال افزودن به سبد…';
        try {
          if (!operation) {
            const auth = await ajax('pousta_routine_bootstrap'); operation = auth.operation; token = auth.token; pendingBatch = batch;
            pendingPreferences = { skin: form.elements.skin.value, concern: form.elements.concern.value, time: form.elements.time.value, budget: form.elements.budget.value || null };
          }
          const result = await ajax('pousta_routine_add', { token, operation, ...pendingPreferences, items: batch.map((group) => group.item) });
          if (result.state !== 'complete') { status.textContent = 'وضعیت این درخواست قطعی نیست. پیش از اقدام دوباره سبد خرید را بررسی کنید.'; return; }
          let successes = 0;
          result.items.forEach((outcome, index) => { if (outcome.ok && batch[index]) { successes += 1; batch[index].entries.forEach((entry) => { entry.enabled.checked = false; entry.enabled.dataset.routineCompleted = '1'; }); } });
          const descriptions = result.items.map((outcome, index) => `${batch[index]?.entries[0]?.item.name || 'محصول'}: ${outcome.message}`).join('؛ ');
          status.textContent = `${successes} از ${batch.length} محصول افزوده شد. ${descriptions} ${successes < batch.length ? 'موارد ناموفق را بررسی و دوباره تلاش کنید.' : ''}`;
          const mini = document.querySelector('[data-routine-minicart]'); if (mini) mini.innerHTML = result.mini_cart;
          const cartButton = document.querySelector('.shell-cart');
          if (cartButton) { let badge = cartButton.querySelector('.cart-count'); if (!badge) { badge = node('span'); badge.className = 'cart-count'; cartButton.append(badge); } badge.textContent = new Intl.NumberFormat('fa-IR').format(result.count); badge.hidden = !result.count; }
          operation = null; token = null; pendingBatch = null; pendingPreferences = null; lockControls(false); refresh();
        } catch (error) { status.textContent = 'نتیجه دریافت نشد؛ برای دریافت نتیجهٔ همان درخواست دوباره تلاش کنید یا سبد را بررسی کنید.'; if (!operation) lockControls(false); }
        finally { inFlight = false; add.disabled = false; }
      });
      results.append(node('p', 'محصول مشترک صبح و شب یک بار با بیشترین تعداد انتخاب‌شده افزوده می‌شود.'), add, status, cartLink, close);
      refresh();
    } catch (error) { if (error.name !== 'AbortError' && version === thisVersion) results.textContent = 'دریافت روتین ممکن نشد. دوباره تلاش کنید.'; }
  });
})();

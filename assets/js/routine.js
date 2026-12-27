/* The drawer keeps preferences and choices in memory only. */
(() => {
  const form = document.querySelector('[data-routine]');
  if (!form) return;
  const results = form.querySelector('[data-routine-results]');
  const labels = { cleanser: 'شوینده', moisturizer: 'مرطوب‌کننده', sunscreen: 'ضدآفتاب' };
  let version = 0;
  let request;
  let cartPending = false;
  let queuedPreferences = null;
  const identity = (item, choice) => JSON.stringify([item.id, choice.id, Object.entries(choice.attributes || {}).sort(([a], [b]) => a.localeCompare(b))]);
  const applyPreferences = (data) => {
    version += 1;
    if (request) request.abort();
    form.elements.skin.value = data.skin;
    form.elements.concern.value = data.preference;
    form.elements.budget.value = data.budget || '';
    results.replaceChildren();
  };
  const node = (tag, text) => { const el = document.createElement(tag); if (text) el.textContent = text; return el; };
  const money = (value) => {
    const parts = value.toFixed(Number(form.dataset.decimals)).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, form.dataset.thousand);
    const amount = parts.join(form.dataset.decimal);
    const format = form.dataset.format.replace(/(%[12]\$s)(?=%[12]\$s)/g, '$1\u00a0');
    return format.replace('%1$s', `\u2068${form.dataset.currency}\u2069`).replace('%2$s', `\u2068${amount}\u2069`);
  };
  document.addEventListener('pousta:routine-preferences', (event) => {
    const data = event.detail;
    if (cartPending) { queuedPreferences = data; return; }
    applyPreferences(data);
  });
  form.addEventListener('change', (event) => {
    if (event.target.closest('[data-routine-results]')) return;
    version += 1;
    if (request) request.abort();
    results.replaceChildren();
  });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (cartPending) return;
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
      if (form.elements.skin.value === 'unknown') { const disclaimer = node('p', 'چون نوع پوست مشخص نشده، فقط محصولات دارای برچسب «مناسب همهٔ انواع پوست» نمایش داده می‌شوند.'); disclaimer.className = 'routine-disclaimer'; results.append(disclaimer); }
      const selected = [];
      let operation = null;
      let token = null;
      let pendingBatch = null;
      let pendingPreferences = null;
      let inFlight = false;
      let previousPeriod = '';
      let periodGroup;
      let add;
      const total = node('p');
      const jump = node('button', 'رفتن به جمع و افزودن به سبد');
      jump.type = 'button'; jump.className = 'routine-jump';
      jump.addEventListener('click', () => { if (add) (add.disabled ? total : add).focus(); });
      total.tabIndex = -1;
      results.append(jump);
      const refresh = () => {
        const unique = new Map();
        selected.forEach((entry) => {
          if (!entry.enabled.checked || !entry.item || !entry.choice) return;
          const key = identity(entry.item, entry.choice);
          const qty = Math.max(1, Math.min(entry.choice.max || 20, Number(entry.quantity.value) || 1));
          const current = unique.get(key);
          if (!current || current.qty < qty) unique.set(key, { price: entry.choice.price, qty });
        });
        const sum = [...unique.values()].reduce((amount, item) => amount + item.price * item.qty, 0);
        total.textContent = `جمع تقریبی محصولات انتخابی: ${money(sum)}؛ هزینهٔ ارسال، مالیات و تخفیف در سبد محاسبه می‌شود.`;
        if (add && !cartPending) add.disabled = unique.size === 0;
      };
      data.slots.forEach((slot) => {
        if (slot.period !== previousPeriod) { periodGroup = node('div'); periodGroup.className = `routine-period routine-period--${slot.period}`; periodGroup.append(node('h3', slot.period === 'am' ? 'روتین صبح' : 'روتین شب')); results.append(periodGroup); previousPeriod = slot.period; }
        const panel = node('section'); panel.className = 'routine-slot';
        panel.append(node('h4', labels[slot.slot]));
        if (!slot.items.length) { panel.append(node('p', 'محصول مناسب با مشخصات و بودجهٔ انتخابی پیدا نشد؛ این مرحله خالی می‌ماند.')); periodGroup.append(panel); return; }
        const selectLabel = node('label', 'انتخاب محصول');
        const select = node('select');
        slot.items.forEach((item, index) => { const option = node('option', item.name); option.value = String(index); select.append(option); });
        selectLabel.append(select); panel.append(selectLabel);
        const detail = node('div'); detail.className = 'routine-product'; panel.append(detail);
        const controls = node('div'); controls.className = 'routine-slot-controls';
        const enabledLabel = node('label'); enabledLabel.className = 'routine-check'; const enabled = node('input'); enabled.type = 'checkbox'; enabled.checked = true;
        enabledLabel.append(enabled, document.createTextNode(' انتخاب این محصول'));
        const quantityLabel = node('label', 'تعداد'); quantityLabel.className = 'routine-qty'; const quantity = node('input'); quantity.type = 'number'; quantity.min = '1'; quantity.max = '20'; quantity.value = '1'; quantityLabel.append(quantity);
        controls.append(enabledLabel, quantityLabel);
        panel.append(controls);
        const entry = { enabled, quantity, item: null, choice: null, period: slot.period, slot: slot.slot };
        selected.push(entry);
        const displayItem = () => {
          const item = slot.items[Number(select.value)]; entry.item = item;
          detail.replaceChildren();
          detail.classList.toggle('routine-product--no-image', !item.image);
          if (item.image) { const img = node('img'); img.src = item.image; img.alt = ''; detail.append(img); }
          const link = node('a', item.name); link.href = item.url; detail.append(link, node('p', item.reason));
          const price = node('strong'); price.className = 'routine-price'; detail.append(price);
          if (item.choices.length === 1 && !item.choices[0].id) {
            entry.choice = item.choices[0]; price.textContent = entry.choice.price_text;
            quantity.max = String(Math.min(item.max, entry.choice.max || 20));
            if (Number(quantity.value) > Number(quantity.max)) quantity.value = quantity.max;
            refresh(); return;
          }
          const variationLabel = node('label', 'انتخاب تنوع');
          variationLabel.className = 'routine-variation';
          const variation = node('select');
          item.choices.forEach((choice, index) => { const option = node('option', `${choice.label || item.name} — ${choice.price_text}`); option.value = String(index); variation.append(option); });
          variationLabel.append(variation); detail.append(variationLabel);
          const setChoice = () => { entry.choice = item.choices[Number(variation.value)]; price.textContent = entry.choice.price_text; quantity.max = String(Math.min(item.max, entry.choice.max || 20)); if (Number(quantity.value) > Number(quantity.max)) quantity.value = quantity.max; refresh(); };
          variation.addEventListener('change', setChoice); setChoice();
        };
        select.addEventListener('change', displayItem); enabled.addEventListener('change', refresh); quantity.addEventListener('input', refresh);
        displayItem(); periodGroup.append(panel);
      });
      const summary = node('div'); summary.className = 'routine-summary'; summary.append(total);
      add = node('button', 'افزودن انتخاب‌ها به سبد خرید'); add.type = 'button'; add.className = 'routine-add';
      const status = node('div'); status.className = 'routine-status'; status.setAttribute('role', 'status');
      const cartLink = node('a', 'مشاهده سبد خرید'); cartLink.href = form.dataset.cart; cartLink.className = 'routine-btn-secondary';
      const reset = node('button', 'سبد را بررسی کردم؛ بازنشانی روتین'); reset.type = 'button'; reset.className = 'routine-reset'; reset.hidden = true;
      const close = node('button', 'ادامه خرید'); close.type = 'button'; close.className = 'routine-btn-secondary';
      const secondaryActions = node('div'); secondaryActions.className = 'routine-secondary-actions';
      secondaryActions.append(cartLink, close);
      const sharedNote = node('p', 'محصول مشترک صبح و شب یک بار با بیشترین تعداد انتخاب‌شده افزوده می‌شود.');
      sharedNote.className = 'routine-shared-note';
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
          const key = identity(entry.item, entry.choice);
          const quantity = Number(entry.quantity.value);
          if (!Number.isInteger(quantity) || quantity < 1 || quantity > Number(entry.quantity.max)) { invalidQuantity = true; return; }
          const current = groups.get(key);
          if (current) { current.item.quantity = Math.max(current.item.quantity, quantity); current.entries.push(entry); }
          else groups.set(key, { item: { product: entry.item.id, variation: entry.choice.id, attributes: entry.choice.attributes, quantity, step: entry.slot, period: entry.period }, entries: [entry] });
        });
        if (invalidQuantity && !pendingBatch) { status.textContent = 'تعداد یکی از محصولات معتبر نیست.'; return; }
        if (!groups.size && !pendingBatch) { status.textContent = 'ابتدا یک محصول و تعداد معتبر انتخاب کنید.'; return; }
        const batch = pendingBatch || [...groups.values()];
        inFlight = true; cartPending = true; add.disabled = true; lockControls(true); status.textContent = 'در حال افزودن به سبد…';
        try {
          if (!operation) {
            const auth = await ajax('pousta_routine_bootstrap'); operation = auth.operation; token = auth.token; pendingBatch = batch;
            pendingPreferences = { skin: form.elements.skin.value, concern: form.elements.concern.value, time: form.elements.time.value, budget: form.elements.budget.value || null };
          }
          const result = await ajax('pousta_routine_add', { token, operation, ...pendingPreferences, items: batch.map((group) => group.item) });
          if (result.state !== 'complete') {
            const states = { processing: 'درخواست قبلی ناتمام است و نتیجهٔ آن قطعی نیست.', expired: 'مهلت این درخواست تمام شده است.', rejected: 'درخواست با عملیات قبلی مطابقت ندارد و رد شد.' };
            status.textContent = `${states[result.state] || 'وضعیت درخواست نامشخص است.'} سبد خرید را بررسی کنید و سپس روتین را بازنشانی کنید.`;
            reset.hidden = false; return;
          }
          let successes = 0;
          result.items.forEach((outcome, index) => { if (outcome.ok && batch[index]) { successes += 1; batch[index].entries.forEach((entry) => { entry.enabled.checked = false; entry.enabled.dataset.routineCompleted = '1'; }); } });
          const heading = node('p', `${successes} از ${batch.length} محصول افزوده شد.`);
          const details = node('ul');
          result.items.forEach((outcome, index) => details.append(node('li', `${batch[index]?.entries[0]?.item.name || 'محصول'}: ${outcome.message}`)));
          status.replaceChildren(heading, details);
          if (successes < batch.length) status.append(node('p', 'موارد ناموفق را بررسی و دوباره تلاش کنید.'));
          const mini = document.querySelector('[data-routine-minicart]'); if (mini) mini.innerHTML = result.mini_cart;
          const cartButton = document.querySelector('.shell-cart');
          if (cartButton) { let badge = cartButton.querySelector('.cart-count'); if (!badge) { badge = node('span'); badge.className = 'cart-count'; cartButton.append(badge); } badge.textContent = new Intl.NumberFormat('fa-IR').format(result.count); badge.hidden = !result.count; }
          operation = null; token = null; pendingBatch = null; pendingPreferences = null; cartPending = false; reset.hidden = !queuedPreferences; lockControls(false); refresh();
          if (queuedPreferences) status.append(node('p', 'انتخاب جدید آزمون آماده است؛ پس از بررسی نتیجه، روتین را بازنشانی کنید.'));
        } catch (error) { status.textContent = 'نتیجه دریافت نشد؛ برای دریافت نتیجهٔ همان درخواست دوباره تلاش کنید یا سبد را بررسی و روتین را بازنشانی کنید.'; reset.hidden = false; if (!operation) { cartPending = false; lockControls(false); } }
        finally { inFlight = false; add.disabled = !pendingBatch && !selected.some((entry) => entry.enabled.checked); }
      });
      reset.addEventListener('click', () => {
        if (inFlight) return;
        operation = null; token = null; pendingBatch = null; pendingPreferences = null; cartPending = false;
        form.querySelectorAll('select, input, button[type="submit"]').forEach((control) => { control.disabled = false; });
        if (queuedPreferences) { const queued = queuedPreferences; queuedPreferences = null; applyPreferences(queued); }
        else { version += 1; results.replaceChildren(); }
      });
      summary.append(add);
      results.append(sharedNote, summary, status, reset, secondaryActions);
      refresh();
    } catch (error) { if (error.name !== 'AbortError' && version === thisVersion) results.textContent = 'دریافت روتین ممکن نشد. دوباره تلاش کنید.'; }
  });
})();

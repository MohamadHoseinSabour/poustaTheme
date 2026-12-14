/* Transient quiz choices remain in this page only. */
(() => {
  const form = document.querySelector('[data-quiz]');
  if (!form) return;
  const stages = [...form.querySelectorAll('[data-quiz-stage]')];
  const progress = form.querySelector('[data-quiz-progress]');
  const result = form.querySelector('[data-quiz-result]');
  const summary = form.querySelector('[data-quiz-summary]');
  const catalog = form.querySelector('[data-quiz-catalog]');
  form.querySelector('[data-routine-from-quiz]').addEventListener('click', () => {
    const dialog = form.closest('dialog');
    if (dialog && dialog.open) dialog.close();
  }, true);
  form.querySelector('[data-routine-from-quiz]').addEventListener('click', () => {
    const skin = form.querySelector('input[name="skin"]:checked');
    const preference = form.querySelector('input[name="preference"]:checked');
    if (skin && preference) document.dispatchEvent(new CustomEvent('pousta:routine-preferences', { detail: { skin: skin.value, preference: preference.value, budget: form.elements.budget.value } }));
  });
  let stage = 1;
  let controller;
  let requestVersion = 0;
  const invalidate = () => { requestVersion += 1; if (controller) controller.abort(); };
  form.addEventListener('change', invalidate);
  const show = (number) => {
    stage = number;
    stages.forEach((element) => { element.hidden = Number(element.dataset.quizStage) !== number; });
    progress.textContent = `مرحله ${number} از ۳`;
    const target = stages[number - 1].querySelector('h3, legend');
    if (target) { target.setAttribute('tabindex', '-1'); target.focus(); }
  };
  form.querySelector('[data-quiz-next]').addEventListener('click', () => show(2));
  form.querySelectorAll('[data-quiz-back]').forEach((button) => button.addEventListener('click', () => {
    invalidate();
    show(stage - 1);
  }));
  form.querySelector('[data-quiz-restart]').addEventListener('click', () => {
    invalidate();
    form.reset();
    result.replaceChildren();
    summary.textContent = '';
    show(1);
  });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (stage === 1) { show(2); return; }
    const skin = form.querySelector('input[name="skin"]:checked');
    const preference = form.querySelector('input[name="preference"]:checked');
    if (!skin || !preference || !form.elements.budget.checkValidity()) { form.reportValidity(); return; }
    summary.textContent = `${skin.parentElement.textContent.trim()} · ${preference.parentElement.textContent.trim()}`;
    result.textContent = 'در حال دریافت پیشنهادها…';
    catalog.hidden = true;
    show(3);
    invalidate();
    controller = new AbortController();
    const thisRequest = requestVersion;
    try {
      const budget = form.elements.budget.value;
      const response = await fetch(form.dataset.endpoint, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ skin: skin.value, preference: preference.value, budget: budget || null }), signal: controller.signal,
      });
      if (!response.ok) throw new Error('request failed');
      const data = await response.json();
      if (thisRequest !== requestVersion || stage !== 3) return;
      result.innerHTML = data.count ? data.html : '<p>با اطلاعات فعلی محصول مناسبی پیدا نشد. ممکن است مشخصات برخی محصولات هنوز کامل نباشد.</p>';
      document.dispatchEvent(new Event('pousta:cards-added'));
      catalog.href = data.url;
      catalog.hidden = false;
    } catch (error) {
      if (error.name !== 'AbortError' && thisRequest === requestVersion && stage === 3) result.textContent = 'دریافت پیشنهادها ممکن نشد. به مرحله قبل برگردید و دوباره تلاش کنید.';
    }
  });
})();

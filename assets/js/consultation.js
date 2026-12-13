document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('.consultation-form');
  if (!form) return;
  const button = form.querySelector('button[type="submit"]');
  const originalText = button ? button.textContent : '';
  let submitting = false;
  form.addEventListener('submit', (event) => {
    if (submitting) {
      event.preventDefault();
      return;
    }
    submitting = true;
    if (button) {
      button.setAttribute('aria-disabled', 'true');
      button.textContent = 'در حال ثبت درخواست…';
    }
  });
  window.addEventListener('pageshow', () => {
    submitting = false;
    if (button) {
      button.removeAttribute('aria-disabled');
      button.textContent = originalText;
    }
  });
});

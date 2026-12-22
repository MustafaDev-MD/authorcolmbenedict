(() => {
  const form = document.getElementById('contactForm');
  if (!form || !window.fetch || !window.FormData) return;

  const submit = form.querySelector('[type="submit"]');
  const nav = document.querySelector('.site-nav');
  const feedback = form.querySelector('#contactFeedback');
  const notice = feedback.querySelector('.alert');
  const dismiss = notice.querySelector('.btn-close');
  const icons = { success: 'check-circle-fill', warning: 'exclamation-triangle-fill', danger: 'exclamation-circle-fill' };

  dismiss.hidden = false;
  notice.classList.add('alert-dismissible');
  dismiss.addEventListener('click', () => {
    notice.hidden = true;
    submit.focus({ preventScroll: true });
  });

  // The logo and menu wrap to two lines on small screens.
  function positionNotice() {
    feedback.style.top = ((nav?.offsetHeight || 0) + 10) + 'px';
  }
  if (nav && window.ResizeObserver) new ResizeObserver(positionNotice).observe(nav);

  function showNotice(type, message) {
    feedback.classList.add('fixed-top');
    positionNotice();
    notice.className = 'alert alert-' + type + ' alert-dismissible shadow rounded-3 mb-0';
    notice.querySelector('i').className = 'bi bi-' + icons[type] + ' me-1';
    notice.querySelector('span').textContent = message;
    notice.hidden = false;
  }

  function setSending(busy) {
    submit.disabled = busy;
    submit.firstElementChild.hidden = busy;
    submit.lastElementChild.hidden = !busy;
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;

    const data = new FormData(form);
    notice.hidden = true;
    setSending(true);
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: data
      });
      const result = await response.json();
      if (!['success', 'warning', 'danger'].includes(result.type) || !result.message) {
        throw new Error('Invalid contact response');
      }
      // A saved enquiry can still have a notification warning. Keep any new edits.
      if (response.ok && result.type !== 'danger') {
        for (const field of form.querySelectorAll('.form-control')) {
          if (field.value === data.get(field.name)) field.value = '';
        }
      }
      if (result.csrf) form.elements.csrf.value = result.csrf;
      showNotice(result.type, result.message);
    } catch {
      showNotice('danger', 'We couldn’t confirm your submission. Check your connection and try again.');
    } finally {
      setSending(false);
    }
  });
})();

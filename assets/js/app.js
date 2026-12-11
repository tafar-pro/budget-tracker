(() => {
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm || 'Are you sure?')) event.preventDefault();
    });
  });

  const button = document.querySelector('[data-theme-toggle]');
  if (!button) return;
  button.addEventListener('click', async () => {
    const root = document.documentElement;
    const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    root.dataset.theme = theme;
    button.setAttribute('aria-pressed', String(theme === 'dark'));
    try {
      const response = await fetch(`${window.APP_BASE_URL}/theme.php`, {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
        body: JSON.stringify({theme, csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || window.CSRF_TOKEN})
      });
      if (!response.ok) throw new Error('Theme could not be saved');
    } catch (error) {
      root.dataset.theme = theme === 'dark' ? 'light' : 'dark';
      button.setAttribute('aria-pressed', String(root.dataset.theme === 'dark'));
    }
  });
})();

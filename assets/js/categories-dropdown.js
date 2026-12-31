document.addEventListener('DOMContentLoaded', function () {
  const dropdowns = document.querySelectorAll('.custom-select');

  dropdowns.forEach(function (dropdown) {
    const trigger = dropdown.querySelector('.custom-select-trigger');
    const menu = dropdown.querySelector('.custom-select-menu');
    const hiddenInput = dropdown.querySelector('input[type="hidden"]');
    const labelSpan = trigger.querySelector('.selected-label');
    const options = dropdown.querySelectorAll('.custom-select-option');
    const searchInput = dropdown.querySelector('.custom-select-search');
    const noResults = dropdown.querySelector('.custom-select-no-results');

    dropdown.addEventListener('click', function (event) { event.stopPropagation(); });

    // Hap / mbyll dropdown
    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      document.querySelectorAll('.custom-select.open').forEach(function (d) {
        if (d !== dropdown) d.classList.remove('open');
      });
      dropdown.classList.toggle('open');
      if (searchInput && dropdown.classList.contains('open')) {
        if (menu) menu.scrollTop = 0;
        trigger.setAttribute('aria-expanded', 'true');
        searchInput.focus();
      } else {
        trigger.setAttribute('aria-expanded', 'false');
      }
    });

    // Zgjedhja e opsionit
    options.forEach(function (opt) {
      opt.addEventListener('click', function () {
        const val = opt.dataset.value;
        const label = opt.dataset.label;
        const emoji = opt.querySelector('.emoji')?.textContent || '';

        if (hiddenInput) hiddenInput.value = val;
        if (labelSpan) labelSpan.textContent = (emoji ? emoji + ' ' : '') + label;
        if (searchInput) searchInput.value = '';
        options.forEach(o => { o.style.display = 'flex'; });
        if (noResults) noResults.hidden = true;

        options.forEach(o => o.classList.remove('selected'));
        opt.classList.add('selected');
        dropdown.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
      });
    });

    // Kërkimi brenda dropdown-it
    if (searchInput) {
      searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') event.preventDefault();
        if (event.key === 'Escape') {
          event.preventDefault();
          dropdown.classList.remove('open');
          trigger.setAttribute('aria-expanded', 'false');
          trigger.focus();
        }
      });
      searchInput.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        let visible = 0;
        options.forEach(function (opt) {
          const matches = opt.textContent.toLowerCase().includes(q);
          opt.style.display = matches ? 'flex' : 'none';
          if (matches && opt.dataset.value) visible++;
        });
        if (noResults) noResults.hidden = !q || visible > 0;
      });
    }
  });

  // Mbyll kur kliko jashtë
  document.addEventListener('click', function () {
    document.querySelectorAll('.custom-select.open').forEach(d => {
      d.classList.remove('open');
      d.querySelector('.custom-select-trigger')?.setAttribute('aria-expanded', 'false');
    });
  });

  // Mbyll me ESC
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.custom-select.open').forEach(d => d.classList.remove('open'));
      document.querySelectorAll('.custom-select-trigger[aria-expanded="true"]').forEach(trigger => trigger.setAttribute('aria-expanded', 'false'));
    }
  });
});

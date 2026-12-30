document.addEventListener('DOMContentLoaded', function () {
  const dropdowns = document.querySelectorAll('.custom-select');

  dropdowns.forEach(function (dropdown) {
    const trigger = dropdown.querySelector('.custom-select-trigger');
    const menu = dropdown.querySelector('.custom-select-menu');
    const hiddenInput = dropdown.querySelector('input[type="hidden"]');
    const labelSpan = trigger.querySelector('.selected-label');
    const options = dropdown.querySelectorAll('.custom-select-option');
    const searchInput = dropdown.querySelector('.custom-select-search');

    // Hap / mbyll dropdown
    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      document.querySelectorAll('.custom-select.open').forEach(function (d) {
        if (d !== dropdown) d.classList.remove('open');
      });
      dropdown.classList.toggle('open');
      if (searchInput && dropdown.classList.contains('open')) {
        searchInput.focus();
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

        options.forEach(o => o.classList.remove('selected'));
        opt.classList.add('selected');
        dropdown.classList.remove('open');
      });
    });

    // Kërkimi brenda dropdown-it
    if (searchInput) {
      searchInput.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        options.forEach(function (opt) {
          const text = opt.textContent.toLowerCase();
          opt.style.display = text.includes(q) ? 'flex' : 'none';
        });
      });
    }
  });

  // Mbyll kur kliko jashtë
  document.addEventListener('click', function () {
    document.querySelectorAll('.custom-select.open').forEach(d => d.classList.remove('open'));
  });

  // Mbyll me ESC
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.custom-select.open').forEach(d => d.classList.remove('open'));
    }
  });
});
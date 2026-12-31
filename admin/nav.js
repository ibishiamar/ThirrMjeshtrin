(function () {
  var sidebar = document.querySelector('.admin-sidebar');
  var toggle = document.querySelector('.admin-nav-toggle');
  var nav = document.querySelector('.admin-nav');
  if (!sidebar || !toggle || !nav) return;

  function setOpen(open) {
    sidebar.classList.toggle('is-nav-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Mbyll navigimin' : 'Hap navigimin');
  }

  toggle.addEventListener('click', function () {
    setOpen(!sidebar.classList.contains('is-nav-open'));
  });

  nav.addEventListener('click', function (event) {
    if (event.target.closest('a') && window.innerWidth <= 900) setOpen(false);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') setOpen(false);
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth > 900) setOpen(false);
  });
})();

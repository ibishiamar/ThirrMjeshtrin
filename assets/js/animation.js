/* ============================================================
   ThirrMjeshtrin — JS për animacione ekstra (v2)
   ============================================================ */
(function () {
  'use strict';

  // ===== HEADER STICKY SHADOW =====
  var header = document.querySelector('.site-header');
  if (header) {
    var lastScroll = 0;
    window.addEventListener('scroll', function () {
      var y = window.scrollY;
      if (y > 20) header.classList.add('scrolled');
      else header.classList.remove('scrolled');
      lastScroll = y;
    }, { passive: true });
  }

  // ===== TILT 3D NË KARTELAT E MJESHTËRVE =====
  if (window.matchMedia('(hover: hover)').matches) {
    document.querySelectorAll('.artisan-card').forEach(function (card) {
      card.addEventListener('mousemove', function (e) {
        var rect = card.getBoundingClientRect();
        var x = e.clientX - rect.left;
        var y = e.clientY - rect.top;
        var cx = rect.width / 2;
        var cy = rect.height / 2;
        var rotateX = ((y - cy) / cy) * -5;
        var rotateY = ((x - cx) / cx) * 5;
        card.style.transform =
          'perspective(1000px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY +
          'deg) translateY(-8px) scale(1.02)';
      });
      card.addEventListener('mouseleave', function () {
        card.style.transform = '';
      });
    });
  }

  // ===== MAGNETIC BUTTONS =====
  if (window.matchMedia('(hover: hover)').matches) {
    document.querySelectorAll('.btn-primary').forEach(function (btn) {
      btn.addEventListener('mousemove', function (e) {
        var rect = btn.getBoundingClientRect();
        var x = e.clientX - rect.left - rect.width / 2;
        var y = e.clientY - rect.top - rect.height / 2;
        btn.style.transform =
          'translate(' + (x * 0.15) + 'px, ' + (y * 0.15 - 3) + 'px)';
      });
      btn.addEventListener('mouseleave', function () {
        btn.style.transform = '';
      });
    });
  }

  // ===== COUNTER ANIMATION (numrat në hero-stats) =====
  function animateCounter(el, target, duration) {
    duration = duration || 1500;
    var start = 0;
    var startTime = null;
    function step(timestamp) {
      if (!startTime) startTime = timestamp;
      var progress = Math.min((timestamp - startTime) / duration, 1);
      var eased = 1 - Math.pow(1 - progress, 3); // easeOutCubic
      el.textContent = Math.round(eased * target);
      if (progress < 1) requestAnimationFrame(step);
      else el.textContent = target;
    }
    requestAnimationFrame(step);
  }

  if ('IntersectionObserver' in window) {
    var counterIO = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var el = entry.target;
          var target = parseInt(el.textContent, 10);
          if (!isNaN(target) && target > 0) {
            el.textContent = '0';
            animateCounter(el, target, 1600);
          }
          counterIO.unobserve(el);
        }
      });
    }, { threshold: 0.5 });

    document.querySelectorAll('.hero-stat strong').forEach(function (el) {
      counterIO.observe(el);
    });
  }

  // ===== TYPEWRITER PËR TITULLIN E HERO =====
  var heroLead = document.querySelector('.hero-content .lead');
  if (heroLead && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var text = heroLead.textContent.trim();
    if (text.length < 200) {
      heroLead.textContent = '';
      heroLead.style.minHeight = '3em';
      var i = 0;
      setTimeout(function () {
        var interval = setInterval(function () {
          heroLead.textContent = text.slice(0, i++);
          if (i > text.length) clearInterval(interval);
        }, 25);
      }, 700);
    }
  }

  // ===== STAGGER ANIMATION NË KARTELAT E REJA =====
  document.querySelectorAll('.artisan-card').forEach(function (card, i) {
    card.style.setProperty('--delay', (i * 0.06) + 's');
  });

  // ===== FLOATING PARTICLES (dekorative në hero) =====
  function createParticle() {
    var hero = document.querySelector('.hero-premium');
    if (!hero) return;
    var p = document.createElement('span');
    p.style.cssText =
      'position:absolute;width:6px;height:6px;border-radius:50%;' +
      'background:rgba(224,174,59,0.4);pointer-events:none;z-index:0;' +
      'left:' + (Math.random() * 100) + '%;' +
      'top:' + (Math.random() * 100) + '%;' +
      'animation:floatY ' + (3 + Math.random() * 4) + 's ease-in-out infinite;' +
      'animation-delay:' + (Math.random() * 2) + 's;';
    hero.appendChild(p);
    setTimeout(function () { p.remove(); }, 10000);
  }
  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    setInterval(createParticle, 1200);
  }

})();
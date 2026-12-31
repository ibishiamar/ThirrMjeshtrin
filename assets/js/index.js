(function () {
  'use strict';

  // ===== SPLASH SCREEN =====
  (function initSplash() {
    var splashShown = sessionStorage.getItem('splashShown');
    var splash = document.getElementById('splash-screen');
    if (!splash) return;
    if (splashShown === 'true') {
      splash.style.display = 'none';
      document.body.classList.remove('splash-active');
    } else {
      document.body.classList.add('splash-active');
      setTimeout(function () {
        splash.classList.add('splash-hide');
        setTimeout(function () {
          splash.style.display = 'none';
          document.body.classList.remove('splash-active');
        }, 600);
        sessionStorage.setItem('splashShown', 'true');
      }, 2200);
    }
  })();

  // ===== MAP SIZE ON THEME CHANGE =====
  window.addEventListener('themechange', function () {
    if (window.__leafletMap) {
      setTimeout(function () { window.__leafletMap.invalidateSize(); }, 250);
    }
  });

  // ===== MOBILE MENU =====
  var menuToggle = document.getElementById('menuToggle');
  var mainNav = document.getElementById('mainNav');
  if (menuToggle && mainNav) {
    menuToggle.addEventListener('click', function () {
      var open = mainNav.classList.toggle('open');
      menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    mainNav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () {
        mainNav.classList.remove('open');
        menuToggle.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // ===== SMOOTH SCROLL =====
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var id = a.getAttribute('href');
      if (id.length > 1) {
        var target = document.querySelector(id);
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    });
  });

  // ===== FADE-IN ON SCROLL =====
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.hero-content, .category-card-premium, .stat-card-premium, .step').forEach(function (el) {
      io.observe(el);
    });
  }

  // ===== ARTISAN CARD CLICK =====
  document.querySelectorAll('.artisan-card').forEach(function (card) {
    var go = function () { if (card.dataset.href) window.location.href = card.dataset.href; };
    card.addEventListener('click', function (e) {
      if (e.target.closest('a.btn-call')) return;
      go();
    });
    card.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); }
    });
  });

  // ===== TRACK EVENT =====
  window.trackEvent = function (artisanId, eventType) {
    try {
      fetch('event_track.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'artisan_id=' + encodeURIComponent(artisanId) + '&event_type=' + encodeURIComponent(eventType)
      }).catch(function () {});
    } catch (e) {}
  };

  // ===== CATEGORY CUSTOM DROPDOWN =====
  (function initCategoryDropdown() {
    var dropdown = document.getElementById('categoryDropdown');
    if (!dropdown) return;

    var trigger = dropdown.querySelector('.custom-select-trigger');
    var menu = dropdown.querySelector('.custom-select-menu');
    var hiddenInput = dropdown.querySelector('input[name="category"]');
    var labelSpan = trigger.querySelector('.selected-label');
    var options = dropdown.querySelectorAll('.custom-select-option');
    var searchInput = dropdown.querySelector('.custom-select-search');

    // Do not let clicks inside the popup reach the document-level closer.
    dropdown.addEventListener('click', function (e) { e.stopPropagation(); });

    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      document.querySelectorAll('.custom-select.open').forEach(function (d) {
        if (d !== dropdown) d.classList.remove('open');
      });
      dropdown.classList.toggle('open');
      if (searchInput && dropdown.classList.contains('open')) {
        menu.scrollTop = 0;
        searchInput.focus();
      }
    });

    options.forEach(function (opt) {
      opt.addEventListener('click', function () {
        var val = opt.dataset.value;
        var label = opt.dataset.label;
        var emojiEl = opt.querySelector('.emoji');
        var emoji = emojiEl ? emojiEl.textContent : '';

        hiddenInput.value = val;
        labelSpan.textContent = (emoji ? emoji + ' ' : '') + label;
        if (searchInput) searchInput.value = '';
        options.forEach(function (o) { o.style.display = 'flex'; });

        options.forEach(function (o) { o.classList.remove('selected'); });
        opt.classList.add('selected');
        dropdown.classList.remove('open');
      });
    });

    if (searchInput) {
      searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') e.preventDefault();
        if (e.key === 'Escape') {
          e.preventDefault();
          dropdown.classList.remove('open');
          trigger.focus();
        }
      });
      searchInput.addEventListener('input', function () {
        var q = this.value.toLowerCase().trim();
        options.forEach(function (opt) {
          opt.style.display = opt.textContent.toLowerCase().includes(q) ? 'flex' : 'none';
        });
      });
    }

    document.addEventListener('click', function () {
      document.querySelectorAll('.custom-select.open').forEach(function (d) { d.classList.remove('open'); });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.custom-select.open').forEach(function (d) { d.classList.remove('open'); });
      }
    });
  })();

  // ===== MAP & GEOLOCATION =====
  if (typeof L === 'undefined') return;
  var mapEl = document.getElementById('map');
  if (!mapEl) return;

  var defaultCenter = [42.4597, 21.7139];
  var map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true }).setView(defaultCenter, 10);
  window.__leafletMap = map;

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors',
    maxZoom: 19
  }).addTo(map);

  function refreshMapSize() {
    setTimeout(function () { if (map) map.invalidateSize(); }, 250);
  }
  var themeObserver = new MutationObserver(function (mutations) {
    mutations.forEach(function (m) {
      if (m.attributeName === 'class' || m.attributeName === 'data-theme') refreshMapSize();
    });
  });
  themeObserver.observe(document.documentElement, { attributes: true });
  if (document.body) themeObserver.observe(document.body, { attributes: true });

  var goldIcon = L.divIcon({
    className: 'custom-marker-gold',
    html: '<div class="marker-pin"><span class="marker-icon">🔧</span></div>',
    iconSize: [44, 56], iconAnchor: [22, 56], popupAnchor: [0, -56]
  });
  var userIcon = L.divIcon({
    className: 'custom-marker-user',
    html: '<div class="user-pulse-marker"></div>',
    iconSize: [24, 24], iconAnchor: [12, 12], popupAnchor: [0, -12]
  });

  var artisanData = [];
  document.querySelectorAll('.artisan-card').forEach(function (card) {
    var lat = parseFloat(card.dataset.lat);
    var lng = parseFloat(card.dataset.lng);
    if (isNaN(lat) || isNaN(lng)) return;

    var data = {
      id: card.dataset.id, card: card, lat: lat, lng: lng,
      title: card.dataset.title, company: card.dataset.company,
      category: card.dataset.category, city: card.dataset.city,
      price: card.dataset.price, phone: card.dataset.phone,
      photo: card.dataset.photo, href: card.dataset.href
    };

    var popupHtml =
      '<div class="map-popup">' +
        (data.photo ? '<div class="popup-image"><img src="' + data.photo + '" alt="' + data.title + '"></div>'
                    : '<div class="popup-image popup-no-photo">🔧</div>') +
        '<div class="popup-body">' +
          (data.company ? '<p class="popup-company">' + data.company + '</p>' : '') +
          '<h4 class="popup-title">' + data.title + '</h4>' +
          (data.category ? '<p class="popup-meta">🛠️ ' + data.category + '</p>' : '') +
          (data.city ? '<p class="popup-meta">📍 ' + data.city + '</p>' : '') +
          (data.price ? '<p class="popup-price">' + data.price + '</p>' : '') +
          '<div class="popup-actions">' +
            '<a href="' + data.href + '" class="popup-btn popup-btn-primary">👁️ Shiko detajet</a>' +
            (data.phone ? '<a href="tel:' + data.phone + '" class="popup-btn popup-btn-call">📞</a>' : '') +
          '</div>' +
        '</div>' +
      '</div>';

    var marker = L.marker([lat, lng], { icon: goldIcon, riseOnHover: true })
      .addTo(map)
      .bindPopup(popupHtml, { maxWidth: 280, className: 'gold-popup', closeButton: true });

    marker.on('click', function () {
      setTimeout(function () {
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        card.classList.add('highlight-card');
        setTimeout(function () { card.classList.remove('highlight-card'); }, 2000);
      }, 300);
    });

    data.marker = marker;
    artisanData.push(data);
  });

  if (artisanData.length > 0) {
    var group = L.featureGroup(artisanData.map(function (d) { return d.marker; }));
    map.fitBounds(group.getBounds().pad(0.2));
  } else {
    map.setView(defaultCenter, 11);
  }

  // GEOLOCATION
  var locateBtn = document.getElementById('locateBtn');
  var resetBtn = document.getElementById('resetBtn');
  var distanceInfo = document.getElementById('distanceInfo');
  var distanceText = document.getElementById('distanceText');
  var userMarker = null;

  function calculateDistance(lat1, lng1, lat2, lng2) {
    var R = 6371;
    var dLat = (lat2 - lat1) * Math.PI / 180;
    var dLng = (lng2 - lng1) * Math.PI / 180;
    var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }
  function formatDistance(km) {
    if (km < 1) return Math.round(km * 1000) + ' m';
    return km.toFixed(1) + ' km';
  }

  if (locateBtn) {
    locateBtn.addEventListener('click', function () {
      if (!navigator.geolocation) { alert('Shfletuesi yt nuk mbështet geolokacionin.'); return; }
      locateBtn.textContent = '⏳ Duke kërkuar...';
      locateBtn.disabled = true;

      navigator.geolocation.getCurrentPosition(
        function (position) {
          var userLat = position.coords.latitude;
          var userLng = position.coords.longitude;

          if (userMarker) map.removeLayer(userMarker);
          userMarker = L.marker([userLat, userLng], { icon: userIcon })
            .addTo(map).bindPopup('<strong>📍 Ti je këtu</strong>').openPopup();

          artisanData.forEach(function (item) {
            var dist = calculateDistance(userLat, userLng, item.lat, item.lng);
            item.distance = dist;

            var distEl = item.card.querySelector('.distance-badge-card');
            var valEl = item.card.querySelector('.distance-value');
            if (distEl && valEl) {
              distEl.style.display = 'inline-flex';
              valEl.textContent = formatDistance(dist);
            }

            var popup = item.marker.getPopup();
            if (popup) {
              var popupEl = popup.getElement();
              if (popupEl) {
                var bodyDiv = popupEl.querySelector('.popup-body');
                if (bodyDiv && !bodyDiv.querySelector('.popup-distance')) {
                  var distP = document.createElement('p');
                  distP.className = 'popup-distance';
                  distP.textContent = '📏 ' + formatDistance(dist);
                  bodyDiv.insertBefore(distP, bodyDiv.querySelector('.popup-actions'));
                }
              }
            }
          });

          artisanData.sort(function (a, b) { return a.distance - b.distance; });
          var grid = document.getElementById('artisansGrid');
          if (grid) artisanData.forEach(function (item) { grid.appendChild(item.card); });

          var allPoints = [[userLat, userLng]].concat(artisanData.map(function (d) { return [d.lat, d.lng]; }));
          if (allPoints.length > 1) map.fitBounds(L.latLngBounds(allPoints).pad(0.2));
          else map.setView([userLat, userLng], 12);

          distanceInfo.style.display = 'flex';
          if (artisanData.length > 0) {
            distanceText.textContent = 'Mjeshtri më i afërt është ' + formatDistance(artisanData[0].distance) + ' larg teje.';
          } else {
            distanceText.textContent = 'Nuk ka mjeshtër të publikuar momentalisht.';
          }

          locateBtn.textContent = '📍 Lokacioni u gjet';
          locateBtn.disabled = false;
        },
        function () {
          alert('Nuk mundëm të gjenim lokacionin. Kontrollo lejet e shfletuesit.');
          locateBtn.textContent = '📍 Gjej lokacionin tim';
          locateBtn.disabled = false;
        }
      );
    });
  }

  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      if (userMarker) { map.removeLayer(userMarker); userMarker = null; }
      document.querySelectorAll('.distance-badge-card').forEach(function (el) { el.style.display = 'none'; });
      if (distanceInfo) distanceInfo.style.display = 'none';
      document.querySelectorAll('.popup-distance').forEach(function (el) { el.remove(); });

      var grid = document.getElementById('artisansGrid');
      if (grid) document.querySelectorAll('.artisan-card').forEach(function (card) { grid.appendChild(card); });

      if (artisanData.length > 0) {
        var group = L.featureGroup(artisanData.map(function (d) { return d.marker; }));
        map.fitBounds(group.getBounds().pad(0.2));
      } else {
        map.setView(defaultCenter, 10);
      }

      locateBtn.textContent = '📍 Gjej lokacionin tim';
      locateBtn.disabled = false;
    });
  }
})();

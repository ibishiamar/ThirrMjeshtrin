(function () {
    'use strict';

    var form = document.getElementById('publishForm');
    if (!form) return;

    var titleEl = document.getElementById('title');
    var categoryEl = document.getElementById('category_id');
    var cityEl = document.getElementById('city_id');
    var companyEl = document.getElementById('company_name');
    var descEl = document.getElementById('description');
    var priceEl = document.getElementById('price_from');
    var counterEl = document.querySelector('[data-counter-for="description"]');

    function updateCounter() {
        if (!counterEl || !descEl) return;
        var len = descEl.value.length;
        counterEl.textContent = len + ' / 1500';
    }
    if (descEl) {
        descEl.addEventListener('input', updateCounter);
        updateCounter();
    }

    // Dropzone
    var dropzone = document.getElementById('dropzone');
    var photoInput = document.getElementById('photoInput');
    var photoPreview = document.getElementById('photoPreview');
    var photoCount = document.getElementById('photoCount');
    var selectedFiles = [];
    var MAX = 10;

    function renderThumbs() {
        if (!photoPreview) return;
        photoPreview.innerHTML = '';
        selectedFiles.forEach(function (file, idx) {
            var url = URL.createObjectURL(file);
            var thumb = document.createElement('div');
            thumb.className = 'photo-thumb';
            thumb.innerHTML = '<img src="' + url + '" alt="Foto ' + (idx + 1) + '">' +
                (idx === 0 ? '<span class="main-tag">KRYESORE</span>' : '') +
                '<button type="button" class="remove-photo" data-idx="' + idx + '">✕</button>';
            photoPreview.appendChild(thumb);
        });
        if (photoCount) photoCount.textContent = selectedFiles.length;
        updatePreviewMedia();
    }

    function updatePreviewMedia() {
        var pm = document.getElementById('previewMedia');
        if (!pm) return;
        if (selectedFiles.length > 0) {
            pm.innerHTML = '<img src="' + URL.createObjectURL(selectedFiles[0]) + '" alt="Preview">';
        } else {
            pm.innerHTML = '<span class="no-photo">🔧</span>';
        }
    }

    function addFiles(list) {
        Array.prototype.slice.call(list || []).forEach(function (file) {
            if (selectedFiles.length >= MAX) return;
            if (!file.type.startsWith('image/')) return;
            if (file.size > 5 * 1024 * 1024) return;
            selectedFiles.push(file);
        });
        renderThumbs();
    }

    if (photoPreview) {
        photoPreview.addEventListener('click', function (e) {
            var btn = e.target.closest('.remove-photo');
            if (!btn) return;
            var idx = parseInt(btn.dataset.idx, 10);
            if (!isNaN(idx)) {
                selectedFiles.splice(idx, 1);
                renderThumbs();
            }
        });
    }

    if (dropzone) {
        dropzone.addEventListener('click', function () { photoInput && photoInput.click(); });
        ['dragenter', 'dragover'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.add('dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.remove('dragover'); });
        });
        dropzone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files);
        });
    }

    if (photoInput) {
        photoInput.addEventListener('change', function () {
            addFiles(photoInput.files);
            photoInput.value = '';
        });
    }

    // Live preview
    function updatePreview() {
        var pTitle = document.getElementById('previewTitle');
        var pCompany = document.getElementById('previewCompany');
        var pCategory = document.getElementById('previewCategory');
        var pCity = document.getElementById('previewCity');
        var pPrice = document.getElementById('previewPrice');
        var pDesc = document.getElementById('previewDesc');

        if (pTitle) pTitle.textContent = (titleEl && titleEl.value.trim()) || 'Titulli i shërbimit';
        if (pCompany) pCompany.textContent = (companyEl && companyEl.value.trim()) || '';
        if (pCategory) {
            var opt = categoryEl && categoryEl.options[categoryEl.selectedIndex];
            pCategory.textContent = '🛠️ ' + (opt && opt.value ? opt.textContent.trim() : 'Kategoria');
        }
        if (pCity) {
            var copt = cityEl && cityEl.options[cityEl.selectedIndex];
            pCity.textContent = '📍 ' + (copt && copt.value ? copt.textContent.trim() : 'Qyteti');
        }
        if (pPrice) {
            var p = priceEl && priceEl.value.trim();
            if (p) { pPrice.hidden = false; pPrice.textContent = Number(p).toLocaleString('sq-RS') + '+ RSD'; }
            else { pPrice.hidden = true; }
        }
        if (pDesc) pDesc.textContent = (descEl && descEl.value.trim()) || 'Përshkrimi...';
    }

    [titleEl, categoryEl, cityEl, companyEl, descEl, priceEl].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });
    updatePreview();

    // Submit
    form.addEventListener('submit', function (e) {
        var confirmEl = document.getElementById('confirmTerms');
        if (confirmEl && !confirmEl.checked) {
            alert('Duhet të konfirmosh kushtet para publikimit.');
            e.preventDefault();
            confirmEl.focus();
            return;
        }
        try {
            var dt = new DataTransfer();
            selectedFiles.forEach(function (f) { dt.items.add(f); });
            photoInput.files = dt.files;
        } catch (err) {}
        var btn = document.getElementById('publishBtn');
        if (btn) { btn.disabled = true; btn.textContent = '⏳ Duke publikuar...'; }
    });
})();
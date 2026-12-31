/* ============================================================
   ThirrMjeshtrin — Publish Form JS (large photos + automatic resize)
   Drag & drop, preview, foto deri në 10, sinkronizim me DataTransfer
   ============================================================ */

(function () {
    'use strict';

    const MAX_PHOTOS = 10;
    const MAX_SIZE = 40 * 1024 * 1024; // PHP request limit is 50MB
    const MAX_DIMENSION = 2560;
    const COMPRESS_AT = 5 * 1024 * 1024;

    const dropzone = document.getElementById('photoDropzone');
    const fileInput = document.getElementById('photoInput');
    const photoGrid = document.getElementById('photoGrid');
    const photoCounter = document.getElementById('photoCounter');
    const photoInputHidden = document.getElementById('photoInputHidden');

    if (dropzone && fileInput && photoGrid) {
        let selectedFiles = [];

        dropzone.addEventListener('click', function (e) {
            if (e.target.closest('.photo-dropzone-btn')) return;
            fileInput.click();
        });

        ['dragenter', 'dragover'].forEach(evt => {
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach(evt => {
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            });
        });
        dropzone.addEventListener('drop', e => {
            const files = Array.from(e.dataTransfer.files);
            handleFiles(files);
        });

        fileInput.addEventListener('change', e => {
            const files = Array.from(e.target.files);
            handleFiles(files);
        });

        function syncInputFiles() {
            const dt = new DataTransfer();
            selectedFiles.forEach(file => dt.items.add(file));
            fileInput.files = dt.files;

            if (photoInputHidden) {
                photoInputHidden.value = selectedFiles.length;
            }
        }

        async function handleFiles(files) {
            const remaining = MAX_PHOTOS - selectedFiles.length;
            const toAdd = files.slice(0, remaining);

            for (const file of toAdd) {
                if (!file.type.startsWith('image/')) {
                    alert('Skedari "' + file.name + '" nuk njihet si fotografi.');
                    continue;
                }
                if (file.size > MAX_SIZE) {
                    alert('Skedari "' + file.name + '" është mbi 40MB. Zgjidh një kopje më të vogël.');
                    continue;
                }
                try {
                    selectedFiles.push(await preparePhoto(file));
                } catch (error) {
                    // Keep browser-supported images even when canvas conversion is unavailable.
                    if (file.size <= MAX_SIZE && ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif', 'image/bmp'].includes(file.type)) {
                        selectedFiles.push(file);
                    } else {
                        alert('Nuk munda ta lexoj fotografinë "' + file.name + '". Ruaje si JPG, PNG ose WEBP dhe provo përsëri.');
                    }
                }
            }

            syncInputFiles();
            renderPhotos();
        }

        async function preparePhoto(file) {
            if (!window.createImageBitmap || file.type === 'image/gif') return file;
            const bitmap = await createImageBitmap(file);
            const largestSide = Math.max(bitmap.width, bitmap.height);
            if (file.size <= COMPRESS_AT && largestSide <= MAX_DIMENSION) {
                bitmap.close();
                return file;
            }

            const scale = Math.min(1, MAX_DIMENSION / largestSide);
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));
            const context = canvas.getContext('2d', { alpha: false });
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            bitmap.close();

            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.88));
            if (!blob) return file;
            const baseName = file.name.replace(/\.[^.]+$/, '') || 'foto';
            return new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
        }

        function renderPhotos() {
            photoGrid.innerHTML = '';
            selectedFiles.forEach((file, index) => {
                const url = URL.createObjectURL(file);
                const item = document.createElement('div');
                item.className = 'photo-item';
                item.draggable = true;
                item.dataset.index = index;
                item.innerHTML = `
                    ${index === 0 ? '<span class="photo-item-primary">Kryesore</span>' : ''}
                    <img src="${url}" alt="Foto ${index + 1}">
                    <button type="button" class="photo-item-remove" title="Fshi">×</button>
                `;
                item.querySelector('.photo-item-remove').addEventListener('click', e => {
                    e.stopPropagation();
                    selectedFiles.splice(index, 1);
                    syncInputFiles();
                    renderPhotos();
                });
                photoGrid.appendChild(item);
            });

            if (photoCounter) {
                photoCounter.textContent = selectedFiles.length + ' / ' + MAX_PHOTOS + ' foto';
                photoCounter.classList.toggle('full', selectedFiles.length >= MAX_PHOTOS);
            }

            let dragIndex = null;
            photoGrid.querySelectorAll('.photo-item').forEach(item => {
                item.addEventListener('dragstart', () => {
                    dragIndex = parseInt(item.dataset.index);
                    item.classList.add('dragging');
                });
                item.addEventListener('dragend', () => {
                    item.classList.remove('dragging');
                });
                item.addEventListener('dragover', e => e.preventDefault());
                item.addEventListener('drop', e => {
                    e.preventDefault();
                    const dropIndex = parseInt(item.dataset.index);
                    if (dragIndex !== null && dragIndex !== dropIndex) {
                        const [moved] = selectedFiles.splice(dragIndex, 1);
                        selectedFiles.splice(dropIndex, 0, moved);
                        syncInputFiles();
                        renderPhotos();
                    }
                    dragIndex = null;
                });
            });
        }

        window.getSelectedFiles = () => selectedFiles;
    }

    // ============ PREVIEW ============
    const previewBtn = document.getElementById('previewBtn');
    const previewModal = document.getElementById('previewModal');
    const previewClose = document.getElementById('previewClose');

    if (previewBtn && previewModal) {
        previewBtn.addEventListener('click', function () {
            buildPreview();
            previewModal.classList.add('open');
            document.body.style.overflow = 'hidden';
        });

        previewClose.addEventListener('click', function () {
            previewModal.classList.remove('open');
            document.body.style.overflow = '';
        });

        previewModal.addEventListener('click', function (e) {
            if (e.target === previewModal) {
                previewModal.classList.remove('open');
                document.body.style.overflow = '';
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && previewModal.classList.contains('open')) {
                previewModal.classList.remove('open');
                document.body.style.overflow = '';
            }
        });
    }

    function buildPreview() {
        const title = document.querySelector('[name="title"]')?.value || 'Titulli i shërbimit';
        const company = document.querySelector('[name="company_name"]')?.value || '';
        const desc = document.querySelector('[name="description"]')?.value || 'Përshkrimi do të shfaqet këtu...';
        const phone = document.querySelector('[name="phone"]')?.value || '060 123 456';
        const price = document.querySelector('[name="price_from"]')?.value || '';
        const category = document.querySelector('[name="category_id"]')?.selectedOptions[0]?.textContent || 'Kategoria';
        const city = document.querySelector('[name="city_id"]')?.selectedOptions[0]?.textContent || 'Qyteti';

        const previewTitle = document.getElementById('previewTitle');
        const previewCompany = document.getElementById('previewCompany');
        const previewDesc = document.getElementById('previewDesc');
        const previewPhone = document.getElementById('previewPhone');
        const previewPrice = document.getElementById('previewPrice');
        const previewCategory = document.getElementById('previewCategory');
        const previewCity = document.getElementById('previewCity');
        const previewCountry = document.getElementById('previewCountry');
        const previewMainImage = document.getElementById('previewMainImage');
        const previewGallery = document.getElementById('previewGallery');

        if (previewTitle) previewTitle.textContent = title;
        if (previewCompany) previewCompany.textContent = company;
        if (previewDesc) previewDesc.textContent = desc;
        if (previewPhone) previewPhone.textContent = phone;
        if (previewPrice) previewPrice.textContent = price ? price + '+ RSD' : '';
        if (previewCategory) previewCategory.textContent = category;
        if (previewCity) previewCity.textContent = city;
        if (previewCountry) previewCountry.textContent = 'Serbia';

        if (previewMainImage && previewGallery) {
            previewGallery.innerHTML = '';
            const files = typeof window.getSelectedFiles === 'function' ? window.getSelectedFiles() : [];
            if (files.length > 0) {
                previewMainImage.src = URL.createObjectURL(files[0]);
                files.forEach((file, idx) => {
                    const url = URL.createObjectURL(file);
                    const img = document.createElement('img');
                    img.src = url;
                    img.classList.toggle('active', idx === 0);
                    img.addEventListener('click', () => {
                        previewMainImage.src = url;
                        previewGallery.querySelectorAll('img').forEach(i => i.classList.remove('active'));
                        img.classList.add('active');
                    });
                    previewGallery.appendChild(img);
                });
            } else {
                previewMainImage.src = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="400" height="240"><rect fill="%23F5F0E1" width="400" height="240"/><text x="50%" y="50%" font-size="60" text-anchor="middle" dy=".3em" fill="%23B8860B">🔧</text></svg>';
            }
        }
    }
})();

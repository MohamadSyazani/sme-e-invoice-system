@php
    $existingImagePath = $existingImagePath ?? null;
    $hasLocalImage = $hasLocalImage ?? ($existingImagePath && \Illuminate\Support\Facades\Storage::disk('public')->exists($existingImagePath));
    $existingImageUrl = $existingImageUrl ?? ($hasLocalImage ? asset('storage/' . $existingImagePath) : '');
    $previewUrl = old('retrieved_image_path') ? asset('storage/' . old('retrieved_image_path')) : $existingImageUrl;
@endphp

<input type="hidden" name="retrieved_image_path" id="retrieved_image_path_input" value="{{ old('retrieved_image_path') }}">

<div class="p-3 rounded-4 border bg-light bg-opacity-50 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <div class="fw-bold small text-dark"><i class="bi bi-images text-primary me-1"></i>Automated Product Image Search (Optional)</div>
            <small class="text-muted">Upload a product photo or click Find Product Image to search and choose one. If left blank, a clean category icon is shown automatically.</small>
        </div>
        <button type="button" id="btn_open_image_picker" class="btn btn-sm btn-primary fw-semibold" onclick="openProductImagePicker()">
            <i class="bi bi-search me-1"></i> Find Product Image
        </button>
    </div>

    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1" for="image_search_brand">Brand (Search Helper Only)</label>
            <input type="text" id="image_search_brand" class="form-control form-control-sm bg-white" placeholder="e.g. Bosch, Nippon, YTL, Stanley">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1" for="image_search_model">Model Number (Search Helper Only)</label>
            <input type="text" id="image_search_model" class="form-control form-control-sm bg-white" placeholder="e.g. GSB 13 RE, Class D 20mm">
        </div>
        <div class="col-md-4">
            <div id="retrieved_image_preview_box" class="{{ $previewUrl ? '' : 'd-none' }} d-flex align-items-center gap-2 p-2 rounded-3 bg-white border">
                <img id="retrieved_image_preview_img"
                     src="{{ $previewUrl }}"
                     alt="Selected product preview"
                     style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px; border: 1px solid #E2E8F0;">
                <div class="flex-grow-1 min-w-0">
                    <div class="small fw-semibold text-truncate" id="retrieved_image_preview_label">
                        {{ old('retrieved_image_path') ? 'Retrieved Image Ready' : ($hasLocalImage ? 'Current Saved Photo' : 'Category Fallback Icon') }}
                    </div>
                    <button type="button" id="btn_clear_retrieved_image" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" style="font-size: 0.74rem;" onclick="clearRetrievedImageSelection()">
                        Clear / Switch to Manual Upload
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Product Image Picker -->
<div class="modal fade" id="productImagePickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-2">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-card-image text-primary me-2"></i>Select Product Image</h6>
                    <small class="text-muted" id="image_picker_query_meta">Searching licensed stock & hardware catalogs...</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-1">
                <div id="image_picker_fallback_notice" class="alert alert-info py-2 px-3 small rounded-3 d-none mb-3"></div>
                <div id="image_picker_error_box" class="alert alert-danger py-2 px-3 small rounded-3 d-none mb-3"></div>

                <div id="image_picker_loading" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Querying Openverse, Pixabay &amp; Pexels...</div>
                </div>

                <div id="image_picker_results" class="row g-3"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function initProductImagePicker() {
    const searchEndpoint = @json(route('products.images.search'));
    const importEndpoint = @json(route('products.images.import'));
    const csrfToken = @json(csrf_token());

    function getFieldValue(selector) {
        const el = document.querySelector(selector);
        return el ? String(el.value || '').trim() : '';
    }

    function showPickerError(message) {
        const errBox = document.getElementById('image_picker_error_box');
        if (!errBox) return;
        errBox.textContent = message;
        errBox.classList.remove('d-none');
    }

    function hidePickerAlerts() {
        const errBox = document.getElementById('image_picker_error_box');
        const fallbackBox = document.getElementById('image_picker_fallback_notice');
        if (errBox) {
            errBox.classList.add('d-none');
            errBox.textContent = '';
        }
        if (fallbackBox) {
            fallbackBox.classList.add('d-none');
            fallbackBox.textContent = '';
        }
    }

    window.clearRetrievedImageSelection = function () {
        const hiddenInput = document.getElementById('retrieved_image_path_input');
        const previewBox = document.getElementById('retrieved_image_preview_box');
        const previewImg = document.getElementById('retrieved_image_preview_img');
        const manualFileInput = document.querySelector('input[name="image"]');

        if (hiddenInput) hiddenInput.value = '';
        if (previewImg) previewImg.removeAttribute('src');
        if (previewBox) previewBox.classList.add('d-none');
        if (manualFileInput) manualFileInput.focus();
    };

    function renderCandidates(candidates) {
        const resultsGrid = document.getElementById('image_picker_results');
        if (!resultsGrid) return;
        resultsGrid.replaceChildren();

        if (!Array.isArray(candidates) || candidates.length === 0) {
            const emptyCol = document.createElement('div');
            emptyCol.className = 'col-12 text-center py-5 text-muted small';
            emptyCol.textContent = 'No suitable licensed images found. Try adjusting Brand/Model or upload a manual photo instead.';
            resultsGrid.appendChild(emptyCol);
            return;
        }

        candidates.forEach((item) => {
            const col = document.createElement('div');
            col.className = 'col-sm-6 col-md-4';

            const card = document.createElement('div');
            card.className = 'card h-100 border shadow-none rounded-4 overflow-hidden';

            const thumbWrap = document.createElement('div');
            thumbWrap.style.height = '145px';
            thumbWrap.style.backgroundColor = '#F8FAFC';
            thumbWrap.className = 'd-flex align-items-center justify-content-center p-2';

            const img = document.createElement('img');
            img.src = item.thumbnail_url || item.full_url;
            img.alt = item.title || 'Candidate product photo';
            img.style.maxWidth = '100%';
            img.style.maxHeight = '100%';
            img.style.objectFit = 'contain';
            img.loading = 'lazy';
            thumbWrap.appendChild(img);
            card.appendChild(thumbWrap);

            const body = document.createElement('div');
            body.className = 'card-body p-2 d-flex flex-column justify-content-between';

            const metaTop = document.createElement('div');
            const titleEl = document.createElement('div');
            titleEl.className = 'fw-semibold small text-truncate mb-1';
            titleEl.title = item.title || '';
            titleEl.textContent = item.title || 'Product Photo';

            const badgesRow = document.createElement('div');
            badgesRow.className = 'd-flex flex-wrap gap-1 mb-2';

            const providerBadge = document.createElement('span');
            providerBadge.className = 'badge bg-light text-primary border';
            providerBadge.style.fontSize = '0.68rem';
            providerBadge.textContent = (item.provider || 'api').toUpperCase();

            const resBadge = document.createElement('span');
            resBadge.className = 'badge bg-light text-secondary border';
            resBadge.style.fontSize = '0.68rem';
            resBadge.textContent = `${item.width || 0}×${item.height || 0}`;

            const licenseBadge = document.createElement('span');
            licenseBadge.className = 'badge bg-light text-success border';
            licenseBadge.style.fontSize = '0.68rem';
            licenseBadge.textContent = item.license || 'CC';

            badgesRow.appendChild(providerBadge);
            badgesRow.appendChild(resBadge);
            badgesRow.appendChild(licenseBadge);

            metaTop.appendChild(titleEl);
            metaTop.appendChild(badgesRow);
            body.appendChild(metaTop);

            const useBtn = document.createElement('button');
            useBtn.type = 'button';
            useBtn.className = 'btn btn-sm btn-primary w-100 fw-semibold';
            useBtn.textContent = 'Use This Image';
            useBtn.addEventListener('click', () => importSelectedImage(item.full_url, useBtn));

            body.appendChild(useBtn);
            card.appendChild(body);
            col.appendChild(card);
            resultsGrid.appendChild(col);
        });
    }

    async function importSelectedImage(imageUrl, triggerBtn) {
        hidePickerAlerts();
        const hiddenInput = document.getElementById('retrieved_image_path_input');
        const previousTmpPath = hiddenInput ? String(hiddenInput.value || '').trim() : '';

        if (triggerBtn) {
            triggerBtn.disabled = true;
            triggerBtn.textContent = 'Importing...';
        }

        try {
            const response = await fetch(importEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    image_url: imageUrl,
                    previous_tmp_path: previousTmpPath || null
                })
            });

            const data = await response.json();
            if (!response.ok || data.status !== 'success') {
                showPickerError(data.message || 'Unable to import selected image.');
                if (triggerBtn) {
                    triggerBtn.disabled = false;
                    triggerBtn.textContent = 'Use This Image';
                }
                return;
            }

            if (hiddenInput) {
                hiddenInput.value = data.tmp_path || '';
            }

            const manualFileInput = document.querySelector('input[name="image"]');
            if (manualFileInput) {
                manualFileInput.value = '';
            }

            const previewBox = document.getElementById('retrieved_image_preview_box');
            const previewImg = document.getElementById('retrieved_image_preview_img');
            const previewLabel = document.getElementById('retrieved_image_preview_label');
            if (previewImg) previewImg.src = data.preview_url || '';
            if (previewLabel) previewLabel.textContent = 'Retrieved Image Ready';
            if (previewBox) previewBox.classList.remove('d-none');

            const modalEl = document.getElementById('productImagePickerModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
        } catch (err) {
            showPickerError(err.message || 'Network error while importing image.');
            if (triggerBtn) {
                triggerBtn.disabled = false;
                triggerBtn.textContent = 'Use This Image';
            }
        }
    }

    window.openProductImagePicker = async function () {
        hidePickerAlerts();
        const name = getFieldValue('input[name="name"]');
        const category = getFieldValue('input[name="category"]');
        const brand = getFieldValue('#image_search_brand');
        const modelNumber = getFieldValue('#image_search_model');

        if (!name) {
            alert('Please enter a Product Name first before searching for an image.');
            return;
        }

        const modalEl = document.getElementById('productImagePickerModal');
        const loadingEl = document.getElementById('image_picker_loading');
        const resultsEl = document.getElementById('image_picker_results');
        const metaEl = document.getElementById('image_picker_query_meta');
        const fallbackEl = document.getElementById('image_picker_fallback_notice');

        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        if (resultsEl) resultsEl.replaceChildren();
        if (loadingEl) loadingEl.classList.remove('d-none');
        if (metaEl) metaEl.textContent = `Searching images for "${name}"...`;

        try {
            const response = await fetch(searchEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    name: name,
                    brand: brand || null,
                    model_number: modelNumber || null,
                    category: category || null
                })
            });

            const data = await response.json();
            if (loadingEl) loadingEl.classList.add('d-none');

            if (!response.ok || data.status !== 'success') {
                showPickerError(data.message || 'Image search failed.');
                return;
            }

            if (metaEl) {
                const matched = data.matched_query ? `Query: "${data.matched_query}"` : 'Search complete';
                const providers = Array.isArray(data.providers_used) && data.providers_used.length > 0
                    ? ` • Sources: ${data.providers_used.join(', ')}`
                    : '';
                metaEl.textContent = `${matched}${providers}`;
            }

            if (data.used_fallback_query && fallbackEl) {
                fallbackEl.textContent = `Showing broader results for "${data.matched_query}" after narrower brand/model queries returned insufficient matches.`;
                fallbackEl.classList.remove('d-none');
            }

            renderCandidates(data.candidates || []);
        } catch (err) {
            if (loadingEl) loadingEl.classList.add('d-none');
            showPickerError(err.message || 'Unable to reach image search endpoint.');
        }
    };
})();
</script>

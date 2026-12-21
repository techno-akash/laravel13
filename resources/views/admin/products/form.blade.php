@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Product' : 'Add Product')

@section('content')
    @php
        $hasOldInput = session()->hasOldInput();
        $selectedIds = collect($hasOldInput ? old('attribute_values', []) : ($product->exists ? $product->attributeValues->modelKeys() : []))
            ->filter(fn ($id) => is_scalar($id))->map(fn ($id) => (int) $id)->all();
        $existingVariations = $product->exists ? $product->variations->keyBy('id') : collect();
        $variationRows = $hasOldInput ? (array) old('variations', []) : $existingVariations->map(fn ($variation) => [
            'id' => $variation->id,
            'sku' => $variation->sku,
            'price' => $variation->price,
            'compare_at_price' => $variation->compare_at_price,
            'stock' => $variation->stock,
            'attribute_value_ids' => $variation->attributeValues->modelKeys(),
        ])->all();
        $variationRows = collect($variationRows)->filter(fn ($row) => is_array($row))->map(function ($row, $index) use ($existingVariations, $errors) {
            $id = filter_var($row['id'] ?? null, FILTER_VALIDATE_INT);
            $row['id'] = $id ?: null;
            $row['image_url'] = $existingVariations->get($id)?->url();
            $row['has_error'] = $errors->get("variations.$index.*") !== [];

            return $row;
        })->values();
        $currentType = old('type', $product->type ?: 'simple');
        $imageAccept = '.jpg,.jpeg,.png,.webp,.avif,.gif,.bmp';
    @endphp

    <div class="page-head">
        <h1>{{ $product->exists ? 'Edit Product' : 'Add Product' }}</h1>
        <a href="{{ route('admin.products.index') }}" class="btn ghost"><x-icon name="back" /> Back to Products</a>
    </div>

    <form action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        method="POST" enctype="multipart/form-data">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <details class="product-form-section" open>
            <summary class="product-form-summary" id="product-details-heading">Product Details</summary>
            <fieldset aria-labelledby="product-details-heading">
                <div class="form-stack">
                    <div class="field">
                        <label>Name</label>
                        <input type="text" name="name" value="{{ old('name', $product->name) }}">
                        @error('name') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label>SKU</label>
                        <input type="text" name="sku" maxlength="100" value="{{ old('sku', $product->sku) }}" placeholder="e.g. SKU-1001">
                        <small class="muted">Optional unique stock keeping unit. Shoppers can search by SKU.</small>
                        @error('sku') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label>Description</label>
                        <textarea name="description" rows="4">{{ old('description', $product->description) }}</textarea>
                        @error('description') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label for="category-id">Category</label>
                        <select name="category_id" id="category-id">
                            <option value="">Uncategorized</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label>Product Type</label>
                            <select name="type" id="product-type">
                                <option value="simple" @selected($currentType === 'simple')>Simple Product</option>
                                <option value="variable" @selected($currentType === 'variable')>Variable Product</option>
                            </select>
                            @error('type') <small>{{ $message }}</small> @enderror
                        </div>

                        <div class="field">
                            <label>Featured</label>
                            <label class="check-row" style="padding-top:9px;">
                                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
                                Featured Product
                            </label>
                        </div>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label>Price</label>
                            <input type="number" step="0.01" id="product-price" name="price" value="{{ old('price', $product->price) }}">
                            <small class="muted">For variable products this is the default price used when generating variations.</small>
                            @error('price') <small>{{ $message }}</small> @enderror
                        </div>

                        <div class="field">
                            <label>Stock</label>
                            <input type="number" id="product-stock" name="stock" value="{{ old('stock', $product->stock) }}">
                            <small class="muted">For variable products this is the default stock used when generating variations.</small>
                            @error('stock') <small>{{ $message }}</small> @enderror
                        </div>
                    </div>
                    <div class="field" id="product-compare-at" @if ($currentType === 'variable') hidden @endif>
                        <label for="product-compare-at-price">Original Price (Optional)</label>
                        <input type="number" id="product-compare-at-price" name="compare_at_price" min="0" step="0.01"
                            value="{{ old('compare_at_price', $product->isVariable() ? null : $product->compare_at_price) }}"
                            @disabled($currentType === 'variable')>
                        @error('compare_at_price') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
            </fieldset>
        </details>

        <details class="product-form-section">
            <summary class="product-form-summary" id="attribute-heading">Attributes</summary>
            <fieldset aria-labelledby="attribute-heading">
                <p class="muted" style="margin-top:0;">
                    Search and add the attributes you want for this product, then tick the options to assign.
                    Manage reusable attributes from <a href="{{ route('admin.attributes.index') }}">Attributes</a>.
                </p>

                @if ($attributes->isNotEmpty())
                    <div class="attr-picker field">
                        <div class="attr-search">
                            <input type="text" id="attribute-input" role="combobox" aria-label="Search attributes"
                                aria-autocomplete="list" aria-expanded="false" aria-controls="attribute-options"
                                autocomplete="off" placeholder="Search Attributes…">
                        </div>
                        <div class="attr-dropdown" hidden>
                            <div id="attribute-options" role="listbox" aria-label="Available attributes">
                                @foreach ($attributes as $attribute)
                                    <div id="attribute-option-{{ $attribute->id }}" class="attr-result" role="option"
                                        aria-selected="false" data-attribute-id="{{ $attribute->id }}">
                                        {{ $attribute->name }}
                                    </div>
                                @endforeach
                            </div>
                            <div class="attr-empty muted" role="status" hidden></div>
                        </div>
                    </div>
                @endif

                <div id="attribute-blocks">
                    @forelse ($attributes as $attribute)
                        @php
                            $selectedCount = $attribute->values->filter(fn ($value) => in_array($value->id, $selectedIds, true))->count();
                        @endphp
                        <details class="attr-group" data-attribute-id="{{ $attribute->id }}"
                            data-attribute-name="{{ $attribute->name }}"
                            @if (! $selectedCount) hidden @endif>
                            <summary class="attr-summary">
                                <span>{{ $attribute->name }}</span>
                                <small class="muted attr-count">{{ $selectedCount }} selected</small>
                            </summary>
                            <div class="attr-body">
                                <div class="attr-options">
                                    @forelse ($attribute->values as $value)
                                        <label class="check-row attr-option">
                                            <input type="checkbox" name="attribute_values[]" value="{{ $value->id }}"
                                                class="attr-value" data-label="{{ $value->value }}" @checked(in_array($value->id, $selectedIds, true))>
                                            @if ($attribute->type === 'color' && $value->hex)
                                                <span class="swatch" style="background:{{ $value->hex }}"></span>
                                            @endif
                                            {{ $value->value }}
                                        </label>
                                    @empty
                                        <span class="muted">No options yet.</span>
                                    @endforelse
                                </div>
                                <button type="button" class="btn small ghost remove-attribute"><x-icon name="trash" /> Remove</button>
                            </div>
                        </details>
                    @empty
                        <p class="muted" style="margin:0;">
                            No attributes yet. <a href="{{ route('admin.attributes.create') }}">Create an Attribute</a>.
                        </p>
                    @endforelse
                </div>
            </fieldset>
        </details>

        <details class="product-form-section" id="variable-section" @if ($currentType !== 'variable') hidden @elseif ($errors->get('variations*')) open @endif>
            <summary class="product-form-summary" id="variations-heading">Variations</summary>
            <fieldset aria-labelledby="variations-heading" @disabled($currentType !== 'variable')>
                <p class="muted">
                    Tick the options to use, then generate combinations or add a variation manually.
                    Removing an option also removes its variations when you save.
                </p>

                <div class="variation-actions">
                    <button type="button" id="generate-variations" class="btn small"><x-icon name="grid" /> Generate Combinations</button>
                    <button type="button" id="add-variation" class="btn small"><x-icon name="plus" /> Add Variation</button>
                </div>
                <p class="muted" id="variation-status" role="status" hidden></p>

                @foreach ($errors->get('variations*') as $messages)
                    @foreach ($messages as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                @endforeach
                @if ($errors->any() && $hasOldInput && $variationRows->isNotEmpty())
                    <p class="muted">If you selected new variation images, select the files again before saving.</p>
                @endif

                <div id="variation-rows" class="variation-rows"></div>
                <template id="variation-template">
                    <details class="variation-item">
                        <summary class="variation-summary">
                            <span class="variation-label"></span>
                            <span class="variation-price-preview"></span>
                        </summary>
                        <div class="variation-body">
                            <input type="hidden" data-field="id">
                            <div class="variation-selects"></div>
                            <small class="variation-error muted" hidden></small>
                            <div class="variation-fields">
                                <label class="field">SKU
                                    <input type="text" data-field="sku" maxlength="100">
                                </label>
                                <label class="field">Price
                                    <input type="number" data-field="price" step="0.01" min="0" required>
                                </label>
                                <label class="field">Original Price (Optional)
                                    <input type="number" data-field="compare_at_price" step="0.01" min="0">
                                </label>
                                <label class="field">Stock
                                    <input type="number" data-field="stock" min="0" required>
                                </label>
                            </div>
                            <label class="field">Variation Image
                                <input type="file" data-field="image" accept="{{ $imageAccept }}">
                            </label>
                            <div class="variation-image" hidden>
                                <img alt="Variation image preview">
                                <label class="check-row" hidden>
                                    <input type="checkbox" data-field="remove_image" value="1">
                                    Remove Current Image
                                </label>
                            </div>
                            <button type="button" class="btn small ghost remove-variation"><x-icon name="trash" /> Remove Variation</button>
                        </div>
                    </details>
                </template>
            </fieldset>
        </details>

        <details class="product-form-section" @if ($errors->get('images*')) open @endif>
            <summary class="product-form-summary" id="add-images-heading">Add Images</summary>
            <fieldset aria-labelledby="add-images-heading">
                <div class="field">
                    <label>Upload Images (Multiple Allowed)</label>
                    <input type="file" name="images[]" multiple accept="{{ $imageAccept }}">
                    <small class="muted">Accepted: JPG, JPEG, PNG, WEBP, AVIF, GIF, BMP (max 4MB each).</small>
                    @error('images.*') <small>{{ $message }}</small> @enderror
                </div>

                <div id="image-preview" class="image-preview"></div>
            </fieldset>
        </details>

        <details class="product-form-section" @if ($errors->hasAny(['seo_title', 'seo_description'])) open @endif>
            <summary class="product-form-summary" id="product-seo-heading">SEO</summary>
            <fieldset aria-labelledby="product-seo-heading">
                @include('partials.seo-fields', ['record' => $product])
            </fieldset>
        </details>

        <div class="form-actions">
            <button type="submit" class="btn primary"><x-icon name="check" /> {{ $product->exists ? 'Update Product' : 'Create Product' }}</button>
            <a href="{{ route('admin.products.index') }}" class="btn ghost">Cancel</a>
        </div>
    </form>

    @if ($product->exists && $product->images->isNotEmpty())
        <section class="section">
            <div class="page-head">
                <h2 style="margin:0;">Current Images</h2>
                <span id="order-status" class="muted" style="opacity:0;transition:opacity .2s;">Order saved</span>
            </div>

            <p class="muted">Drag images with the mouse to reorder. The first image is the main image shown on the store.</p>

            <div id="current-images" class="image-preview sortable"
                data-reorder-url="{{ route('admin.products.images.reorder', $product) }}">
                @foreach ($product->images as $image)
                    <div class="preview-item sort-item" draggable="true" data-id="{{ $image->id }}">
                        <img src="{{ $image->url() }}" alt="">
                        @if ($loop->first)
                            <span class="badge main-badge" style="display:inline-block;margin-top:4px;">Main</span>
                        @endif
                        <form action="{{ route('admin.products.images.destroy', [$product, $image]) }}" method="POST"
                            style="margin-top:6px;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn small ghost"><x-icon name="trash" /> Remove</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const type = document.getElementById('product-type');
            const variableSection = document.getElementById('variable-section');
            const variableFields = variableSection.querySelector('fieldset');
            const compareAt = document.getElementById('product-compare-at');
            const blocks = document.getElementById('attribute-blocks');
            const attributeBlocks = Array.from(blocks.querySelectorAll('.attr-group'));
            const rows = document.getElementById('variation-rows');
            const template = document.getElementById('variation-template');
            const variationStatus = document.getElementById('variation-status');
            let nextIndex = 0;

            type.addEventListener('change', function () {
                const isVariable = type.value === 'variable';
                variableSection.hidden = variableFields.disabled = !isVariable;
                compareAt.hidden = compareAt.querySelector('input').disabled = isVariable;
            });

            const attributeInput = document.getElementById('attribute-input');

            if (attributeInput) {
                const dropdown = document.querySelector('.attr-dropdown');
                const empty = dropdown.querySelector('.attr-empty');
                const blocksById = new Map(attributeBlocks.map(block => [block.dataset.attributeId, block]));
                const options = Array.from(dropdown.querySelectorAll('.attr-result'));
                let matches = [];
                let activeOption = null;

                function highlight(option) {
                    activeOption?.setAttribute('aria-selected', 'false');
                    activeOption = option ?? null;

                    if (activeOption) {
                        activeOption.setAttribute('aria-selected', 'true');
                        attributeInput.setAttribute('aria-activedescendant', activeOption.id);
                        activeOption.scrollIntoView({ block: 'nearest' });
                    } else {
                        attributeInput.removeAttribute('aria-activedescendant');
                    }
                }

                function showOptions() {
                    const search = attributeInput.value.trim().toLowerCase();
                    const available = options.filter(option => blocksById.get(option.dataset.attributeId).hidden);
                    matches = available.filter(option => option.textContent.trim().toLowerCase().includes(search));

                    highlight(null);
                    options.forEach(option => option.hidden = !matches.includes(option));
                    empty.hidden = matches.length > 0;
                    empty.textContent = available.length ? 'No matching attributes.' : 'All attributes are added.';
                    dropdown.hidden = false;
                    attributeInput.setAttribute('aria-expanded', 'true');
                }

                function closeOptions() {
                    dropdown.hidden = true;
                    attributeInput.setAttribute('aria-expanded', 'false');
                    highlight(null);
                }

                function addAttribute(option) {
                    const block = blocksById.get(option.dataset.attributeId);
                    block.hidden = false;
                    block.open = true;
                    attributeInput.value = '';
                    closeOptions();
                    (block.querySelector('.attr-value') ?? block.querySelector('.remove-attribute')).focus();
                }

                attributeInput.addEventListener('focus', showOptions);
                attributeInput.addEventListener('click', () => {
                    if (dropdown.hidden) {
                        showOptions();
                    }
                });
                attributeInput.addEventListener('input', showOptions);
                attributeInput.addEventListener('blur', closeOptions);
                dropdown.addEventListener('mousedown', event => {
                    if (event.target.closest('.attr-result')) {
                        event.preventDefault();
                    }
                });
                dropdown.addEventListener('click', event => {
                    const option = event.target.closest('.attr-result');
                    if (option) {
                        addAttribute(option);
                    }
                });

                attributeInput.addEventListener('keydown', event => {
                    if (event.isComposing) {
                        return;
                    }

                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault();
                        if (dropdown.hidden) {
                            showOptions();
                        }
                        const index = matches.indexOf(activeOption);
                        const next = event.key === 'ArrowDown'
                            ? Math.min(index + 1, matches.length - 1)
                            : (index < 0 ? matches.length - 1 : Math.max(index - 1, 0));
                        highlight(matches[next]);
                    } else if (event.key === 'Enter') {
                        event.preventDefault();
                        if (!dropdown.hidden && activeOption) {
                            addAttribute(activeOption);
                        }
                    } else if (event.key === 'Escape' && !dropdown.hidden) {
                        event.preventDefault();
                        closeOptions();
                    }
                });
            }

            function assignedGroups(includeUnassigned = false) {
                return attributeBlocks.flatMap(block => {
                    const checked = Array.from(block.querySelectorAll('.attr-value:checked'));
                    if (!checked.length) {
                        return [];
                    }

                    const unchecked = includeUnassigned ? Array.from(block.querySelectorAll('.attr-value:not(:checked)')) : [];
                    return [{ name: block.dataset.attributeName, options: [...checked, ...unchecked] }];
                });
            }

            function selectedValues(row) {
                return Array.from(row.querySelectorAll('.variation-value'), select => select.value).filter(Boolean);
            }

            function updateSummary(row) {
                const labels = Array.from(row.querySelectorAll('.variation-value'), select => select.selectedOptions[0])
                    .filter(option => option && option.value)
                    .map(option => option.text);
                row.querySelector('.variation-label').textContent = labels.join(' / ') || 'Choose variation options';
                const price = Number(row.querySelector('[data-field="price"]').value);
                row.querySelector('.variation-price-preview').textContent = '$' + price.toFixed(2);
            }

            function updateOptions(row, groups, ids) {
                const container = row.querySelector('.variation-selects');
                container.replaceChildren();

                for (const group of groups) {
                    const label = document.createElement('label');
                    label.className = 'field';
                    label.textContent = group.name;

                    const select = document.createElement('select');
                    select.className = 'variation-value';
                    select.name = 'variations[' + row.dataset.index + '][attribute_value_ids][]';
                    select.required = true;
                    select.add(new Option('Select ' + group.name, ''));

                    for (const option of group.options) {
                        select.add(new Option(option.dataset.label, option.value, false, ids.includes(option.value)));
                    }

                    if (!group.options.some(option => ids.includes(option.value))) {
                        select.value = group.options.length === 1 ? group.options[0].value : '';
                    }

                    label.appendChild(select);
                    container.appendChild(label);
                }

                updateSummary(row);
            }

            function showStatus(message) {
                variationStatus.textContent = message;
                variationStatus.hidden = !message;
            }

            function removeRow(row) {
                row.dispatchEvent(new Event('variation:remove'));
                row.remove();
            }

            function combinationKey(ids) {
                return ids.slice().sort().join(':');
            }

            function validateCombinations() {
                const used = new Set();

                for (const row of rows.children) {
                    const selects = Array.from(row.querySelectorAll('.variation-value'));
                    const ids = selectedValues(row);
                    const complete = ids.length > 0 && ids.length === selects.length;
                    const key = combinationKey(ids);
                    const duplicate = complete && used.has(key);
                    const message = duplicate ? 'This combination already exists. Choose different options or remove this row.' : '';
                    const error = row.querySelector('.variation-error');
                    error.textContent = message;
                    error.hidden = !duplicate;
                    selects[0]?.setCustomValidity(message);

                    if (complete) {
                        used.add(key);
                    }
                }
            }

            function* unusedCombinations(groups) {
                const existing = new Set(Array.from(rows.children, row => combinationKey(selectedValues(row))));

                function* expand(index, ids) {
                    if (index === groups.length) {
                        if (!existing.has(combinationKey(ids))) {
                            yield ids;
                        }
                        return;
                    }

                    for (const option of groups[index].options) {
                        yield* expand(index + 1, [...ids, option.value]);
                    }
                }

                yield* expand(0, []);
            }

            function syncRows(removedIds) {
                const groups = assignedGroups();
                let removed = 0;

                for (const row of Array.from(rows.children)) {
                    const ids = selectedValues(row);
                    if (!groups.length || ids.some(id => removedIds.includes(id))) {
                        removeRow(row);
                        removed++;
                    } else {
                        updateOptions(row, groups, ids);
                    }
                }

                validateCombinations();
                showStatus(removed ? removed + ' variation(s) removed from this edit. Save to apply.' : '');
            }

            blocks.addEventListener('change', function (event) {
                if (event.target.matches('.attr-value')) {
                    updateAttributeCount(event.target.closest('.attr-group'));
                    syncRows(event.target.checked ? [] : [event.target.value]);
                }
            });

            function updateAttributeCount(block) {
                const count = block.querySelectorAll('.attr-value:checked').length;
                block.querySelector('.attr-count').textContent = count + ' selected';
            }

            blocks.querySelectorAll('.remove-attribute').forEach(function (button) {
                button.addEventListener('click', function () {
                    const block = button.closest('.attr-group');
                    const checked = Array.from(block.querySelectorAll('.attr-value:checked'));
                    checked.forEach(option => option.checked = false);
                    updateAttributeCount(block);
                    block.open = false;
                    block.hidden = true;
                    syncRows(checked.map(option => option.value));
                    document.getElementById('attribute-heading').focus({ preventScroll: true });
                });
            });

            function createRow(groups, data, open) {
                const row = template.content.firstElementChild.cloneNode(true);
                row.dataset.index = nextIndex++;
                row.open = open || data.has_error;

                for (const field of row.querySelectorAll('[data-field]')) {
                    const key = field.dataset.field;
                    field.name = 'variations[' + row.dataset.index + '][' + key + ']';
                    if (key === 'remove_image') {
                        field.checked = data.remove_image === '1' || data.remove_image === 1;
                    } else if (key !== 'image') {
                        field.value = data[key] ?? '';
                    }
                }

                const image = row.querySelector('[data-field="image"]');
                const removeImage = row.querySelector('[data-field="remove_image"]');
                const preview = row.querySelector('.variation-image');
                const thumbnail = preview.querySelector('img');
                let objectUrl;

                function refreshImage() {
                    if (objectUrl) {
                        URL.revokeObjectURL(objectUrl);
                    }
                    objectUrl = image.files[0] ? URL.createObjectURL(image.files[0]) : undefined;
                    const source = objectUrl || (!removeImage.checked && data.image_url);
                    preview.hidden = !source && !data.image_url;
                    thumbnail.hidden = !source;
                    if (source) {
                        thumbnail.src = source;
                    } else {
                        thumbnail.removeAttribute('src');
                    }
                    removeImage.closest('label').hidden = !data.image_url;
                }

                image.addEventListener('change', refreshImage);
                removeImage.addEventListener('change', refreshImage);
                row.addEventListener('variation:remove', function () {
                    if (objectUrl) {
                        URL.revokeObjectURL(objectUrl);
                    }
                });
                row.addEventListener('input', () => updateSummary(row));
                row.querySelector('.remove-variation').addEventListener('click', function () {
                    removeRow(row);
                    validateCombinations();
                });

                const ids = Array.isArray(data.attribute_value_ids) ? data.attribute_value_ids.map(String) : [];
                updateOptions(row, groups, ids);
                refreshImage();
                rows.appendChild(row);
            }

            for (const data of {{ Js::from($variationRows) }}) {
                createRow(assignedGroups(), data, false);
            }
            validateCombinations();

            rows.addEventListener('change', function (event) {
                if (event.target.matches('.variation-value')) {
                    validateCombinations();
                }
            });

            function defaults() {
                return {
                    price: document.getElementById('product-price').value || '0',
                    stock: document.getElementById('product-stock').value || '0'
                };
            }

            document.getElementById('add-variation').addEventListener('click', function () {
                let groups = assignedGroups();
                if (!groups.length) {
                    showStatus('Tick at least one attribute option first.');
                    return;
                }

                let ids = unusedCombinations(groups).next().value;
                let addedOptions = [];
                if (!ids) {
                    const available = assignedGroups(true);
                    ids = unusedCombinations(available).next().value;
                    if (!ids) {
                        showStatus('Every available combination already has a variation.');
                        return;
                    }

                    addedOptions = available.flatMap(group => group.options)
                        .filter(option => !option.checked && ids.includes(option.value));
                    for (const option of addedOptions) {
                        option.checked = true;
                        updateAttributeCount(option.closest('.attr-group'));
                    }
                    syncRows([]);
                    groups = assignedGroups();
                }

                createRow(groups, { ...defaults(), attribute_value_ids: ids }, true);
                rows.lastElementChild.querySelector('.variation-value').focus();
                validateCombinations();
                showStatus(addedOptions.length
                    ? 'Added to product attributes: ' + addedOptions.map(option => option.dataset.label).join(', ') + '.'
                    : '');
            });

            document.getElementById('generate-variations').addEventListener('click', function () {
                const groups = assignedGroups();
                if (!groups.length) {
                    showStatus('Tick at least one attribute option first.');
                    return;
                }

                let added = 0;

                for (const ids of unusedCombinations(groups)) {
                    createRow(groups, { ...defaults(), attribute_value_ids: ids }, false);
                    added++;
                }

                validateCombinations();
                showStatus(added ? added + ' variation(s) added.' : 'All selected combinations already have variations.');
            });

            type.form.addEventListener('invalid', function (event) {
                event.target.closest('.product-form-section')?.setAttribute('open', '');
                event.target.closest('.variation-item')?.setAttribute('open', '');
            }, true);

            var input = document.querySelector('input[type="file"][name="images[]"]');
            var preview = document.getElementById('image-preview');
            var objectUrls = [];

            if (input && preview) {
                input.addEventListener('change', function () {
                    objectUrls.forEach(function (url) {
                        URL.revokeObjectURL(url);
                    });
                    objectUrls = [];
                    preview.innerHTML = '';

                    Array.from(input.files).forEach(function (file) {
                        if (!file.type.startsWith('image/')) {
                            return;
                        }

                        var url = URL.createObjectURL(file);
                        objectUrls.push(url);

                        var item = document.createElement('div');
                        item.className = 'preview-item';

                        var img = document.createElement('img');
                        img.src = url;
                        img.alt = file.name;

                        var caption = document.createElement('small');
                        caption.textContent = file.name;

                        item.appendChild(img);
                        item.appendChild(caption);
                        preview.appendChild(item);
                    });
                });
            }

            var list = document.getElementById('current-images');

            if (!list) {
                return;
            }

            var status = document.getElementById('order-status');
            var dragEl = null;

            list.querySelectorAll('[draggable]').forEach(function (el) {
                el.addEventListener('dragstart', function () {
                    dragEl = el;
                    el.classList.add('dragging');
                });

                el.addEventListener('dragend', function () {
                    el.classList.remove('dragging');
                    dragEl = null;
                    updateMainBadge();
                    persistOrder();
                });

                el.addEventListener('dragover', function (event) {
                    event.preventDefault();

                    if (!dragEl || dragEl === el) {
                        return;
                    }

                    var rect = el.getBoundingClientRect();
                    var after = (event.clientY - rect.top) > (rect.height / 2);

                    list.insertBefore(dragEl, after ? el.nextSibling : el);
                });
            });

            function updateMainBadge() {
                var items = Array.from(list.querySelectorAll('[data-id]'));

                items.forEach(function (el, index) {
                    var badge = el.querySelector('.main-badge');

                    if (index === 0 && !badge) {
                        badge = document.createElement('span');
                        badge.className = 'badge main-badge';
                        badge.textContent = 'Main';
                        badge.style.display = 'inline-block';
                        badge.style.marginTop = '4px';
                        var form = el.querySelector('form');
                        el.insertBefore(badge, form);
                    } else if (index !== 0 && badge) {
                        badge.remove();
                    }
                });
            }

            function persistOrder() {
                var order = Array.from(list.querySelectorAll('[data-id]')).map(function (el) {
                    return parseInt(el.dataset.id, 10);
                });

                fetch(list.dataset.reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ order: order })
                }).then(function (response) {
                    if (response.ok && status) {
                        status.style.opacity = '1';
                        setTimeout(function () {
                            status.style.opacity = '0';
                        }, 1500);
                    }
                });
            }
        });
    </script>
@endsection

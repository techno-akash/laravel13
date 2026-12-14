@extends('layouts.admin')

@section('title', $attribute->exists ? 'Edit attribute' : 'Add attribute')

@section('content')
    <div class="page-head">
        <h1 style="margin:0;">{{ $attribute->exists ? 'Edit attribute' : 'Add attribute' }}</h1>
        <a href="{{ route('admin.attributes.index') }}" class="btn ghost"><x-icon name="back" /> Back to attributes</a>
    </div>

    @php
        $rows = session()->hasOldInput() ? (array) old('options', []) : ($attribute->exists
            ? $attribute->values->map(fn ($value) => ['id' => $value->id, 'value' => $value->value, 'hex' => $value->hex])->all()
            : [['value' => '', 'hex' => '']]);
    @endphp

    <form action="{{ $attribute->exists ? route('admin.attributes.update', $attribute) : route('admin.attributes.store') }}"
        method="POST">
        @csrf
        @if ($attribute->exists)
            @method('PUT')
        @endif

        <fieldset>
            <legend>Attribute details</legend>
            <div class="form-stack">
                <div class="field-row">
                    <div class="field">
                        <label>Name</label>
                        <input type="text" name="name" value="{{ old('name', $attribute->name) }}"
                            placeholder="e.g. Color, Size">
                        @error('name') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label>Type</label>
                        <select name="type">
                            <option value="text" @selected(old('type', $attribute->type) === 'text')>Text</option>
                            <option value="color" @selected(old('type', $attribute->type) === 'color')>Color</option>
                        </select>
                        @error('type') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Options</legend>
            @if ($attribute->exists)
                <p class="muted">Removing an option also removes it from products and deletes variations that use it.</p>
            @endif
            <div id="option-rows" class="option-rows">
                @foreach ($rows as $index => $row)
                    <div class="option-row">
                        <input type="hidden" name="options[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}">
                        <input type="text" name="options[{{ $index }}][value]" value="{{ $row['value'] ?? '' }}"
                            placeholder="Option value (e.g. Red)">
                        <input type="text" name="options[{{ $index }}][hex]" value="{{ $row['hex'] ?? '' }}"
                            placeholder="Hex color (optional, e.g. #e11d48)">
                        <button type="button" class="btn small ghost remove-option"><x-icon name="trash" /> Remove</button>
                    </div>
                @endforeach
            </div>
            <template id="option-row-template">
                <div class="option-row">
                    <input type="hidden" data-option-field="id">
                    <input type="text" data-option-field="value" placeholder="Option value (e.g. Red)">
                    <input type="text" data-option-field="hex" placeholder="Hex color (optional, e.g. #e11d48)">
                    <button type="button" class="btn small ghost remove-option"><x-icon name="trash" /> Remove</button>
                </div>
            </template>
            @foreach ($errors->get('options*') as $messages)
                @foreach ($messages as $message)
                    <small>{{ $message }}</small>
                @endforeach
            @endforeach
            <button type="button" id="add-option" class="btn small" style="margin-top:10px;"><x-icon name="plus" /> Add option</button>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn primary"><x-icon name="check" /> {{ $attribute->exists ? 'Update attribute' : 'Create attribute' }}</button>
            <a href="{{ route('admin.attributes.index') }}" class="btn ghost">Cancel</a>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var rows = document.getElementById('option-rows');
            var add = document.getElementById('add-option');
            var template = document.getElementById('option-row-template');
            var nextIndex = {{ max([-1, ...array_keys($rows)]) + 1 }};

            function bindRemove(button) {
                button.addEventListener('click', function () {
                    button.closest('.option-row').remove();
                });
            }

            rows.querySelectorAll('.remove-option').forEach(bindRemove);

            add.addEventListener('click', function () {
                var row = template.content.firstElementChild.cloneNode(true);
                row.querySelectorAll('[data-option-field]').forEach(function (field) {
                    field.name = 'options[' + nextIndex + '][' + field.dataset.optionField + ']';
                });

                rows.appendChild(row);
                bindRemove(row.querySelector('.remove-option'));
                nextIndex++;
            });
        });
    </script>
@endsection

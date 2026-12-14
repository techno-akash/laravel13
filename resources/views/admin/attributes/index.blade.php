@extends('layouts.admin')

@section('title', 'Attributes')

@section('content')
    <div class="page-head">
        <h1>Attributes</h1>
        <a href="{{ route('admin.attributes.create') }}" class="btn primary"><x-icon name="plus" /> Add Attribute</a>
    </div>

    <x-admin-results :paginator="$attributes" label="Attributes" noun="attribute" empty="No matching attributes.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.attributes.index')" :filters="$filters"
                placeholder="Search Name or Option"
                :sort-options="['' => 'Name A–Z', 'name-desc' => 'Name Z–A', 'options' => 'Most Options']">
                <select name="type" aria-label="Attribute type">
                    <option value="">All Types</option>
                    <option value="text" @selected(($filters['type'] ?? '') === 'text')>Text</option>
                    <option value="color" @selected(($filters['type'] ?? '') === 'color')>Color</option>
                </select>
            </x-admin-table-filters>
        </x-slot:controls>

        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Options</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attributes as $attribute)
                    <tr>
                        <td>{{ $attribute->name }}</td>
                        <td>{{ ucfirst($attribute->type) }}</td>
                        <td>{{ $attribute->values_count }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.attributes.edit', $attribute) }}" class="btn small"><x-icon name="edit" /> Edit</a>
                                <form action="{{ route('admin.attributes.destroy', $attribute) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn small ghost"><x-icon name="trash" /> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection

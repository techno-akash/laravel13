@extends('layouts.admin')

@section('title', 'Attributes')

@section('content')
    <div class="page-head">
        <h1 style="margin:0;">Attributes</h1>
        <a href="{{ route('admin.attributes.create') }}" class="btn primary"><x-icon name="plus" /> Add attribute</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Options</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attributes as $attribute)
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
                @empty
                    <tr>
                        <td colspan="4" class="muted">No attributes yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

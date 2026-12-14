@extends('layouts.admin')

@section('title', 'Pages')

@section('content')
    <div class="page-head">
        <h1>Pages</h1>
        <a href="{{ route('admin.pages.create') }}" class="btn primary"><x-icon name="plus" /> Add page</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Title</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($pages as $page)
                    <tr>
                        <td>{{ $page->title }}</td>
                        <td>{{ $page->is_published ? 'Published' : 'Draft' }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.pages.edit', $page) }}" class="btn small"><x-icon name="edit" /> Edit</a>
                                @if ($page->is_published)
                                    <a href="{{ route('pages.show', ['page' => $page->slug]) }}" class="btn small ghost">View page <x-icon name="forward" /></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No pages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $pages->links() }}
@endsection

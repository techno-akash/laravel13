@extends('layouts.admin')

@section('title', 'Pages')

@section('content')
    <div class="page-head">
        <h1>Pages</h1>
        <a href="{{ route('admin.pages.create') }}" class="btn primary"><x-icon name="plus" /> Add Page</a>
    </div>

    <x-admin-results :paginator="$pages" label="Pages" noun="page" empty="No matching pages.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.pages.index')" :filters="$filters"
                placeholder="Search Title or Slug"
                :sort-options="['' => 'Recently Updated', 'title' => 'Title A–Z', 'oldest' => 'Least Recently Updated']">
                <select name="status" aria-label="Publication status">
                    <option value="">All Statuses</option>
                    <option value="published" @selected(($filters['status'] ?? '') === 'published')>Published</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft</option>
                </select>
            </x-admin-table-filters>
        </x-slot:controls>

        <table>
            <thead><tr><th>Title</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach ($pages as $page)
                    <tr>
                        <td>{{ $page->title }}</td>
                        <td>{{ $page->is_published ? 'Published' : 'Draft' }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.pages.edit', $page) }}" class="btn small"><x-icon name="edit" /> Edit</a>
                                @if ($page->is_published)
                                    <a href="{{ route('pages.show', ['page' => $page->slug]) }}" class="btn small ghost">View Page <x-icon name="forward" /></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection

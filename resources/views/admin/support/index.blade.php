@extends('layouts.admin')

@section('title', 'Support inbox')

@section('content')
    <div class="page-head">
        <div>
            <h1>Support inbox</h1>
            <p class="muted support-page-sub">Reply to customer conversations about orders, returns, products and payments.</p>
        </div>
        <div class="support-admin-summary">
            <span class="badge">{{ $supportAdminUnread ?? 0 }} unread</span>
        </div>
    </div>

    <div class="support-admin-toolbar">
        <nav class="support-admin-tabs" aria-label="Conversation filters">
            @foreach (['all' => 'All', 'open' => 'Open', 'closed' => 'Closed'] as $key => $label)
                <a href="{{ route('admin.support.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $filters['q'] ?? null])) }}"
                    @if (($filters['status'] ?? 'all') === $key || ($key === 'all' && empty($filters['status']))) aria-current="page" @endif>
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('admin.support.index') }}" class="support-admin-search">
            @if (filled($filters['status'] ?? null))
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, email or #id"
                aria-label="Search conversations">
            <button type="submit" class="btn small">Search</button>
            @if (filled($filters['q'] ?? null))
                <a href="{{ route('admin.support.index', array_filter(['status' => $filters['status'] ?? null])) }}"
                    class="btn small ghost">Clear</a>
            @endif
        </form>
    </div>

    <div class="support-admin-list-wrap" data-admin-support-list
        data-list-url="{{ route('admin.support.list', array_filter([
            'status' => $filters['status'] ?? null,
            'q' => $filters['q'] ?? null,
            'page' => request()->integer('page') ?: null,
        ])) }}">
        @include('admin.support.partials.list', ['conversations' => $conversations, 'activeId' => null])
    </div>
@endsection

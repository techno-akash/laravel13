@extends('layouts.admin')

@section('title', 'Laravel Logs')

@section('content')
    <div class="page-head">
        <h1>Laravel Logs</h1>
        <a href="{{ route('admin.settings.edit') }}" class="btn ghost"><x-icon name="back" /> Back to settings</a>
    </div>

    @if ($dates)
        <form class="filter-bar" method="GET" action="{{ route('admin.settings.logs') }}">
            <select name="date" aria-label="Log date">
                @foreach ($dates as $option)
                    <option value="{{ $option }}" @selected($date === $option)>{{ $option === 'legacy' ? 'Legacy log' : $option }}</option>
                @endforeach
            </select>
            <select name="level" aria-label="Log level">
                <option value="all">All levels</option>
                @foreach ($levels as $option)
                    <option value="{{ $option }}" @selected($level === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn"><x-icon name="filter" /> Filter</button>
        </form>

        <p class="muted">Up to {{ $entryLimit }} entries from the latest 512 KiB, newest first. Log time uses {{ config('app.timezone') }}.</p>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Time</th><th>Level</th><th>Message summary</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="log-timestamp">{{ $entry['time'] }}</td>
                            <td><span class="badge">{{ ucfirst($entry['level']) }}</span></td>
                            <td class="log-message">{{ $entry['message'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted">No matching entries in the recent log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <p class="muted">No Laravel log files yet.</p>
    @endif
@endsection

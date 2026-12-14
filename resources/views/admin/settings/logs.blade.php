@extends('layouts.admin')

@section('title', 'Laravel Logs')

@section('content')
    <div class="page-head">
        <h1>Laravel Logs</h1>
        <a href="{{ route('admin.settings.edit') }}" class="btn ghost"><x-icon name="back" /> Back to Settings</a>
    </div>

    <x-admin-results :paginator="$entries" label="Laravel log entries" noun="entry"
        :empty="$dates ? 'No matching entries in the recent log.' : 'No Laravel log files yet.'">
        @if ($dates)
            <x-slot:controls>
                <x-admin-table-filters :action="route('admin.settings.logs')" :filters="$filters"
                    placeholder="Search Log Messages" :sort-options="['' => 'Newest First', 'oldest' => 'Oldest First']">
                    <select name="date" aria-label="Log date">
                        @foreach ($dates as $option)
                            <option value="{{ $option }}" @selected($date === $option)>{{ $option === 'legacy' ? 'Legacy Log' : $option }}</option>
                        @endforeach
                    </select>
                    <select name="level" aria-label="Log level">
                        <option value="all">All Levels</option>
                        @foreach ($levels as $option)
                            <option value="{{ $option }}" @selected($level === $option)>{{ ucfirst($option) }}</option>
                        @endforeach
                    </select>
                </x-admin-table-filters>
            </x-slot:controls>
            <x-slot:note>
                Up to {{ $entryLimit }} matching entries from the latest 512 KiB of the selected log. Log time uses {{ config('app.timezone') }}.
            </x-slot:note>
        @endif

        <table>
            <thead><tr><th>Time</th><th>Level</th><th>Message summary</th></tr></thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td class="log-timestamp">{{ $entry['time'] }}</td>
                        <td><span class="badge">{{ ucfirst($entry['level']) }}</span></td>
                        <td class="log-message">{{ $entry['message'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection

@extends('layouts.admin')

@section('title', 'Returns')

@section('content')
    <div class="page-head">
        <h1>Returns &amp; Exchanges</h1>
    </div>

    <x-admin-results :paginator="$returns" label="Return requests" noun="request" empty="No return requests found.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.returns.index')" :filters="$filters"
                placeholder="Order ID, Customer or Reason"
                :sort-options="['' => 'Newest First', 'oldest' => 'Oldest First']">
                <select name="status" aria-label="Return status">
                    <option value="">All Statuses</option>
                    @foreach (\App\Models\OrderReturn::STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </x-admin-table-filters>
        </x-slot:controls>

        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Reason</th>
                    <th>Requested</th>
                    <th>Status &amp; note</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($returns as $return)
                    <tr>
                        <td>
                            <a href="{{ route('admin.orders.show', $return->order) }}">#{{ $return->order->id }}</a>
                            <br><small class="muted">{{ $return->order->statusLabel() }}</small>
                        </td>
                        <td>
                            {{ $return->order->name }}
                            <br><small class="muted">{{ $return->order->email }}</small>
                        </td>
                        <td style="max-width:280px;">{{ $return->reason }}</td>
                        <td>
                            {{ $return->created_at->format('M d, Y') }}
                            @if ($return->resolved_at)
                                <br><small class="muted">Resolved {{ $return->resolved_at->format('M d, Y') }}</small>
                            @endif
                        </td>
                        <td>
                            <form action="{{ route('admin.returns.update', $return) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <div class="field">
                                    <select name="status" aria-label="Return status for order #{{ $return->order->id }}">
                                        @foreach (\App\Models\OrderReturn::STATUSES as $status)
                                            <option value="{{ $status }}" @selected($return->status === $status)>{{ ucfirst($status) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field" style="margin-top:6px;">
                                    <input type="text" name="admin_note" value="{{ $return->admin_note }}"
                                        placeholder="Note to customer" maxlength="1000" aria-label="Admin note">
                                </div>
                                <button type="submit" class="btn small primary" style="margin-top:6px;"><x-icon name="check" /> Update</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection

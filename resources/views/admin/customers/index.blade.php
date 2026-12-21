@extends('layouts.admin')

@section('title', 'Customers')

@section('content')
    <div class="page-head">
        <h1>Customers</h1>
    </div>

    <x-admin-results :paginator="$customers" label="Customers" noun="customer" empty="No customers found.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.customers.index')" :filters="$filters"
                placeholder="Name, Email or Mobile"
                :sort-options="['' => 'Newest First', 'orders' => 'Most Orders', 'spent' => 'Highest Spend']" />
        </x-slot:controls>

        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Orders</th>
                    <th>Total spent</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($customers as $customer)
                    <tr>
                        <td>
                            <strong>{{ $customer->name }}</strong>
                            <br><small class="muted">{{ $customer->email }}</small>
                        </td>
                        <td>{{ $customer->mobile ?: '—' }}</td>
                        <td>{{ $customer->orders_count }}</td>
                        <td>${{ number_format((float) ($customer->total_spent ?? 0), 2) }}</td>
                        <td>{{ $customer->created_at?->format('M d, Y') }}</td>
                        <td>
                            <a href="{{ route('admin.customers.show', $customer) }}" class="btn small ghost">View <x-icon name="forward" /></a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection

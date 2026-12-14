@extends('layouts.admin')

@section('title', 'Coupons')

@section('content')
    <div class="page-head">
        <h1 style="margin:0;">Coupons</h1>
        <a href="{{ route('admin.coupons.create') }}" class="btn primary"><x-icon name="plus" /> Add coupon</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Type</th>
                    <th>Value</th>
                    <th>Min total</th>
                    <th>Expires</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($coupons as $coupon)
                    <tr>
                        <td>{{ $coupon->code }}</td>
                        <td>{{ $coupon->type }}</td>
                        <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : '$'.$coupon->value }}</td>
                        <td>${{ number_format((float) $coupon->min_total, 2) }}</td>
                        <td>{{ $coupon->expires_at?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ $coupon->is_active ? 'Yes' : 'No' }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn small"><x-icon name="edit" /> Edit</a>
                                <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn small ghost"><x-icon name="trash" /> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">No coupons yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $coupons->links() }}</div>
@endsection

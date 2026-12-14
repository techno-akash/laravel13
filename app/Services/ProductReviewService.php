<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ProductReviewService
{
    public function canReview(User $user, Product $product): bool
    {
        return $user->orders()
            ->where('status', 'delivered')
            ->where(fn (Builder $orders): Builder => $orders->where('payment_status', 'paid')->orWhere('payment_method', 'cod'))
            ->whereHas('items', fn (Builder $items): Builder => $items->where('product_id', $product->id))
            ->exists();
    }

    /** @param array{rating: int|string, comment: string} $data */
    public function save(User $user, Product $product, array $data): void
    {
        abort_unless($this->canReview($user, $product), 403);

        ProductReview::query()->upsert([[
            'product_id' => $product->id,
            'user_id' => $user->id,
            'rating' => (int) $data['rating'],
            'comment' => $data['comment'],
        ]], ['product_id', 'user_id'], ['rating', 'comment', 'updated_at']);
    }
}

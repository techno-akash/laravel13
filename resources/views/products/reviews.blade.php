<section class="section product-reviews" id="reviews" aria-labelledby="reviews-heading">
    <div class="page-head">
        <h2 id="reviews-heading">Customer reviews</h2>
        @if ($reviews->total())
            <p class="review-overview"><span aria-hidden="true">★</span> {{ number_format($averageRating, 1) }} / 5
                <span class="muted">from {{ $reviews->total() }} {{ Str::plural('review', $reviews->total()) }}</span>
            </p>
        @endif
    </div>

    @if ($canReview)
        <form action="{{ route('products.reviews.store', $product) }}" method="POST" class="review-form">
            @csrf
            <fieldset>
                <legend>{{ $ownReview ? 'Edit your review' : 'Write a review' }}</legend>
                @if ($ownReview && ! $ownReview->is_visible)
                    <p class="muted">Your review is currently hidden from the storefront.</p>
                @endif
                <div class="form-stack">
                    <div class="field">
                        <label for="review-rating">Rating</label>
                        <select id="review-rating" name="rating" required>
                            <option value="">Choose a rating</option>
                            @foreach ([5, 4, 3, 2, 1] as $rating)
                                <option value="{{ $rating }}" @selected((string) old('rating', $ownReview?->rating) === (string) $rating)>
                                    {{ $rating }} {{ Str::plural('star', $rating) }}
                                </option>
                            @endforeach
                        </select>
                        @error('rating') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="field">
                        <label for="review-comment">Your review</label>
                        <textarea id="review-comment" name="comment" rows="3" maxlength="1500" required>{{ old('comment', $ownReview?->comment) }}</textarea>
                        @error('comment') <small>{{ $message }}</small> @enderror
                    </div>
                    <button type="submit" class="btn primary"><x-icon name="check" /> Save review</button>
                </div>
            </fieldset>
        </form>
    @else
        <p class="muted">Customers can write a review after delivery.</p>
    @endif

    <div class="review-list">
        @forelse ($reviews as $review)
            <article class="review-entry">
                <div class="review-entry-head">
                    <strong>{{ Str::before(trim($review->user->name), ' ') }}</strong>
                    <span aria-label="{{ $review->rating }} out of 5 stars" class="review-stars">
                        <span aria-hidden="true">{{ str_repeat('★', $review->rating).str_repeat('☆', 5 - $review->rating) }}</span>
                    </span>
                    <span class="muted">Verified purchase</span>
                </div>
                <p>{{ $review->comment }}</p>
                @if (auth()->id() === $review->user_id || auth()->user()?->is_admin)
                    <form action="{{ route('products.reviews.destroy', [$product, $review]) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn small ghost"><x-icon name="trash" /> Remove review</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="muted">No reviews yet.</p>
        @endforelse
    </div>
    {{ $reviews->links() }}
</section>

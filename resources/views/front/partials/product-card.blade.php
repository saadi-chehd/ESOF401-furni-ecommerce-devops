<article class="f-card">
    <div class="f-card__media">
        <a href="{{ route('front.product.show', $product->id) }}" aria-label="{{ $product->title }}">
            <img src="{{ $product->image_url }}"
                 alt="{{ $product->title }}"
                 class="f-card__img"
                 loading="lazy">
        </a>

        @if((int) $product->stock <= 0)
            <span class="f-card__badge f-card__badge--muted">Sold Out</span>
        @elseif($product->has_discount)
            <span class="f-card__badge">-{{ (int) $product->discount }}%</span>
        @endif

        @if((int) $product->stock > 0)
            <div class="f-card__quickadd">
                <form action="{{ route('cart.add', $product->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="f-card__quickadd-btn">Add to Bag</button>
                </form>
            </div>
        @endif
    </div>

    <div class="f-card__body">
        <div class="f-card__meta">
            <h3 class="f-card__title">
                <a href="{{ route('front.product.show', $product->id) }}">{{ $product->title }}</a>
            </h3>

            <div class="f-card__price-wrap">
                @if($product->has_discount)
                    <span class="f-card__price f-card__price--sale">${{ number_format($product->effective_price, 0) }}</span>
                    <span class="f-card__price--old">${{ number_format((float) $product->price, 0) }}</span>
                @else
                    <span class="f-card__price">${{ number_format((float) $product->price, 0) }}</span>
                @endif
            </div>
        </div>

        @if($product->category)
            <div class="f-card__category">
                <a href="{{ route('front.category', $product->category->id) }}">{{ $product->category->title }}</a>
            </div>
        @endif
    </div>
</article>

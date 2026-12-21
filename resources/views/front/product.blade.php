@extends('layouts.home')

@section('title', $product->title.' — Furni')
@section('description', $product->description ?? $product->title)

@section('content')
    <section class="f-pdp">
        <div class="f-container">
            <nav class="f-breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('front.home') }}">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('front.products.index') }}">Shop All</a>
                @if($product->category)
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('front.category', $product->category->id) }}">{{ $product->category->title }}</a>
                @endif
                <span aria-hidden="true">/</span>
                <span>{{ $product->title }}</span>
            </nav>

            <div class="f-pdp__grid">
                <div class="f-gallery">
                    <div class="f-gallery__main">
                        <img src="{{ $product->image_url }}"
                             alt="{{ $product->title }}"
                             data-gallery-main>
                    </div>

                    <div class="f-gallery__thumbs" role="group" aria-label="Product gallery views">
                        <button type="button"
                                class="f-gallery__thumb is-active"
                                data-gallery-thumb
                                data-src="{{ $product->image_url }}"
                                data-crop="false"
                                aria-label="Full view of {{ $product->title }}">
                            <img src="{{ $product->image_url }}" alt="{{ $product->title }} full view">
                        </button>
                        <button type="button"
                                class="f-gallery__thumb is-crop"
                                data-gallery-thumb
                                data-src="{{ $product->image_url }}"
                                data-crop="true"
                                aria-label="Detail view of {{ $product->title }}">
                            <img src="{{ $product->image_url }}" alt="{{ $product->title }} material close-up">
                        </button>
                        <button type="button"
                                class="f-gallery__thumb"
                                data-gallery-thumb
                                data-src="{{ asset('images/editorial/story-craftsmanship.jpg') }}"
                                data-crop="false"
                                aria-label="Workshop material finish">
                            <img src="{{ asset('images/editorial/story-craftsmanship.jpg') }}" alt="Oak joinery and linen finish">
                        </button>
                    </div>
                </div>

                <div>
                    @if($product->category)
                        <a href="{{ route('front.category', $product->category->id) }}" class="f-pdp__cat">
                            {{ $product->category->title }}
                        </a>
                    @endif

                    <h1 class="f-pdp__title">{{ $product->title }}</h1>

                    <div class="f-pdp__price-row">
                        @if($product->has_discount)
                            <span class="f-pdp__price" style="color: var(--accent-clay);">${{ number_format($product->effective_price, 2) }}</span>
                            <span class="f-pdp__price--old">${{ number_format((float) $product->price, 2) }}</span>
                            <span class="f-pdp__savings">Save {{ (int) $product->discount }}%</span>
                        @else
                            <span class="f-pdp__price">${{ number_format((float) $product->price, 2) }}</span>
                        @endif
                    </div>

                    @if((int) $product->stock <= 0)
                        <div class="f-stock f-stock--out">Currently out of stock</div>
                    @elseif((int) $product->stock <= 5)
                        <div class="f-stock f-stock--low">Low stock &mdash; {{ (int) $product->stock }} remaining</div>
                    @else
                        <div class="f-stock f-stock--in">In stock &mdash; ready to dispatch ({{ (int) $product->stock }} available)</div>
                    @endif

                    @if($product->description)
                        <p class="f-pdp__desc">{{ $product->description }}</p>
                    @endif

                    <form action="{{ route('cart.add', $product->id) }}" method="POST" class="f-buy-form">
                        @csrf
                        <div class="f-qty" data-qty>
                            <button type="button" class="f-qty__btn" data-qty-dec aria-label="Decrease quantity">&minus;</button>
                            <label for="pdp-quantity" class="sr-only">Quantity</label>
                            <input id="pdp-quantity"
                                   type="number"
                                   name="quantity"
                                   value="1"
                                   min="1"
                                   max="{{ max(1, (int) $product->stock) }}"
                                   class="f-qty__input"
                                   @disabled((int) $product->stock <= 0)>
                            <button type="button" class="f-qty__btn" data-qty-inc aria-label="Increase quantity">+</button>
                        </div>

                        <button type="submit"
                                class="f-btn f-btn--primary"
                                @disabled((int) $product->stock <= 0)>
                            {{ (int) $product->stock > 0 ? 'Add to Bag' : 'Out of Stock' }}
                        </button>
                    </form>

                    <div class="f-accordion">
                        <div class="f-accordion__item is-open">
                            <button type="button" class="f-accordion__trigger" data-accordion-trigger aria-expanded="true">
                                <span>Craftsmanship &amp; Specifications</span>
                                <span class="f-accordion__icon" aria-hidden="true">+</span>
                            </button>
                            <div class="f-accordion__panel">
                                {{ $product->detail ?: 'Crafted from solid FSC-certified timber and natural tactile textiles selected for everyday durability and calm aging.' }}
                            </div>
                        </div>

                        <div class="f-accordion__item">
                            <button type="button" class="f-accordion__trigger" data-accordion-trigger aria-expanded="false">
                                <span>Delivery &amp; 30-Day Home Trial</span>
                                <span class="f-accordion__icon" aria-hidden="true">+</span>
                            </button>
                            <div class="f-accordion__panel">
                                In-stock pieces dispatch within 3–5 business days. Enjoy complimentary white-glove delivery on orders over $750 and easy returns within 30 days of arrival.
                            </div>
                        </div>

                        <div class="f-accordion__item">
                            <button type="button" class="f-accordion__trigger" data-accordion-trigger aria-expanded="false">
                                <span>Material Care</span>
                                <span class="f-accordion__icon" aria-hidden="true">+</span>
                            </button>
                            <div class="f-accordion__panel">
                                Wipe oiled timber with a soft, dry lint-free cloth and avoid prolonged direct sunlight or harsh solvents. Natural stone and woven linen benefit from gentle seasonal dusting.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if(isset($relatedProducts) && $relatedProducts->count())
        <section class="f-section f-section--linen">
            <div class="f-container">
                <div class="f-section-head">
                    <div>
                        <h2 class="f-section-head__title">You May Also Like</h2>
                        <p class="f-section-head__sub">Complementary silhouettes sharing similar proportions and natural finishes.</p>
                    </div>
                    <a href="{{ route('front.products.index') }}" class="f-link-arrow">
                        View All
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>

                <div class="f-product-grid">
                    @foreach($relatedProducts as $related)
                        @include('front.partials.product-card', ['product' => $related])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

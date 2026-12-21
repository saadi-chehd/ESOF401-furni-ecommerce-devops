@extends('layouts.home')

@section('title', 'Shopping Bag — Furni')

@section('content')
    <section class="f-page-section">
        <div class="f-container">
            <nav class="f-breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('front.home') }}">Home</a>
                <span aria-hidden="true">/</span>
                <span>Shopping Bag</span>
            </nav>

            <h1 class="f-page-title">Shopping Bag</h1>

            @error('quantity')
                <div class="f-flash f-flash--error" role="alert" style="margin-bottom: 1.5rem;">
                    <span>{{ $message }}</span>
                </div>
            @enderror

            @if($cartItems->count())
                @php
                    $grandTotal = 0;
                @endphp

                <div class="f-commerce-grid">
                    <div class="f-cart-list">
                        @foreach($cartItems as $item)
                            @php
                                $unitPrice = $item->product->effective_price;
                                $lineTotal = round($unitPrice * (int) $item->quantity, 2);
                                $grandTotal += $lineTotal;
                            @endphp

                            <div class="f-cart-item">
                                <a href="{{ route('front.product.show', $item->product->id) }}">
                                    <img src="{{ $item->product->image_url }}"
                                         alt="{{ $item->product->title }}"
                                         class="f-cart-item__img">
                                </a>

                                <div>
                                    <h2 class="f-cart-item__title">
                                        <a href="{{ route('front.product.show', $item->product->id) }}">{{ $item->product->title }}</a>
                                    </h2>
                                    <div class="f-cart-item__meta tabular">
                                        ${{ number_format($unitPrice, 2) }} each
                                        @if($item->product->has_discount)
                                            <span style="text-decoration: line-through; margin-left: 0.35rem;">${{ number_format((float) $item->product->price, 2) }}</span>
                                        @endif
                                        @if($item->product->category)
                                            &middot; {{ $item->product->category->title }}
                                        @endif
                                    </div>

                                    <div class="f-cart-item__controls">
                                        <form action="{{ route('cart.update', $item->id) }}" method="POST" style="display: inline-flex; align-items: center; gap: 0.75rem;">
                                            @csrf
                                            <div class="f-qty" data-qty>
                                                <button type="button" class="f-qty__btn" data-qty-dec aria-label="Decrease quantity">&minus;</button>
                                                <label for="qty-{{ $item->id }}" class="sr-only">Quantity for {{ $item->product->title }}</label>
                                                <input id="qty-{{ $item->id }}"
                                                       type="number"
                                                       name="quantity"
                                                       min="1"
                                                       max="{{ max(1, (int) $item->product->stock) }}"
                                                       value="{{ $item->quantity }}"
                                                       class="f-qty__input">
                                                <button type="button" class="f-qty__btn" data-qty-inc aria-label="Increase quantity">+</button>
                                            </div>
                                            <button type="submit" class="f-text-btn">Update</button>
                                        </form>

                                        <form action="{{ route('cart.remove', $item->id) }}" method="POST" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="f-text-btn f-text-btn--danger">Remove</button>
                                        </form>
                                    </div>
                                </div>

                                <div class="f-cart-item__total">${{ number_format($lineTotal, 2) }}</div>
                            </div>
                        @endforeach
                    </div>

                    <aside class="f-summary" aria-label="Order summary">
                        <h2 class="f-summary__title">Order Summary</h2>

                        <div style="padding-top: 0.75rem;">
                            <div class="f-summary__row">
                                <span>Subtotal</span>
                                <span>${{ number_format($grandTotal, 2) }}</span>
                            </div>
                            <div class="f-summary__row">
                                <span>Delivery</span>
                                <span>{{ $grandTotal >= 750 ? 'Complimentary' : 'Calculated at checkout' }}</span>
                            </div>
                            <div class="f-summary__row f-summary__row--total">
                                <span>Estimated Total</span>
                                <span>${{ number_format($grandTotal, 2) }}</span>
                            </div>
                        </div>

                        <div style="margin-top: 1.5rem; display: grid; gap: 0.75rem;">
                            <a href="{{ route('checkout') }}" class="f-btn f-btn--primary f-btn--full">Proceed to Checkout</a>
                            <a href="{{ route('front.products.index') }}" class="f-btn f-btn--outline f-btn--full">Continue Shopping</a>
                        </div>
                    </aside>
                </div>
            @else
                <div class="f-empty">
                    <h2 class="f-empty__title">Your bag is currently empty</h2>
                    <p class="f-empty__desc">Explore our living, dining, bedroom, and lighting collections to begin curating your space.</p>
                    <div style="margin-top: 1.5rem;">
                        <a href="{{ route('front.products.index') }}" class="f-btn f-btn--primary">Shop Collection</a>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection

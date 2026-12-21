@extends('layouts.home')

@section('title', 'Checkout — Furni')

@section('content')
    <section class="f-page-section">
        <div class="f-container">
            <nav class="f-breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('front.home') }}">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('cart.index') }}">Shopping Bag</a>
                <span aria-hidden="true">/</span>
                <span>Checkout</span>
            </nav>

            <h1 class="f-page-title">Checkout</h1>

            <form action="{{ route('place.order') }}" method="POST">
                @csrf

                <div class="f-commerce-grid">
                    <div class="f-form-grid">
                        <div>
                            <label class="f-label" for="checkout-name">Full Name</label>
                            <input id="checkout-name"
                                   type="text"
                                   name="name"
                                   class="f-input"
                                   required
                                   value="{{ old('name', auth()->user()->name) }}">
                            @error('name')
                                <p class="f-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                            <div>
                                <label class="f-label" for="checkout-email">Email Address</label>
                                <input id="checkout-email"
                                       type="email"
                                       name="email"
                                       class="f-input"
                                       required
                                       value="{{ old('email', auth()->user()->email) }}">
                                @error('email')
                                    <p class="f-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="f-label" for="checkout-phone">Phone (Optional)</label>
                                <input id="checkout-phone"
                                       type="text"
                                       name="phone"
                                       class="f-input"
                                       value="{{ old('phone') }}">
                                @error('phone')
                                    <p class="f-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label class="f-label" for="checkout-address">Delivery Address</label>
                            <textarea id="checkout-address"
                                      name="address"
                                      class="f-textarea"
                                      rows="3"
                                      required>{{ old('address') }}</textarea>
                            @error('address')
                                <p class="f-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="f-form-row">
                            <div>
                                <label class="f-label" for="checkout-city">City</label>
                                <input id="checkout-city"
                                       type="text"
                                       name="city"
                                       class="f-input"
                                       value="{{ old('city') }}"
                                       placeholder="City">
                            </div>

                            <div>
                                <label class="f-label" for="checkout-country">Country</label>
                                <input id="checkout-country"
                                       type="text"
                                       name="country"
                                       class="f-input"
                                       value="{{ old('country') }}"
                                       placeholder="Country">
                            </div>

                            <div>
                                <label class="f-label" for="checkout-zip">ZIP Code</label>
                                <input id="checkout-zip"
                                       type="text"
                                       name="zip_code"
                                       class="f-input"
                                       value="{{ old('zip_code') }}"
                                       placeholder="Postal code">
                            </div>
                        </div>
                    </div>

                    <aside class="f-summary" aria-label="Order summary">
                        <h2 class="f-summary__title">Order Summary</h2>

                        <div class="f-summary__items">
                            @foreach($cartItems as $item)
                                <div class="f-summary__item">
                                    <img src="{{ $item->product->image_url }}" alt="{{ $item->product->title }}">
                                    <div>
                                        <div style="color: var(--ink-primary); font-weight: 500;">{{ $item->product->title }}</div>
                                        <div style="color: var(--ink-muted); font-size: 0.8rem;">Qty {{ $item->quantity }}</div>
                                    </div>
                                    <div class="tabular">${{ number_format(($item->product ? $item->product->effective_price : (float) $item->price) * (int) $item->quantity, 2) }}</div>
                                </div>
                            @endforeach
                        </div>

                        <div class="f-summary__row">
                            <span>Subtotal</span>
                            <span>${{ number_format((float) $subtotal, 2) }}</span>
                        </div>
                        <div class="f-summary__row">
                            <span>Shipping</span>
                            <span>{{ (float) $shippingPrice == 0.0 ? 'Free' : '$'.number_format((float) $shippingPrice, 2) }}</span>
                        </div>
                        <div class="f-summary__row f-summary__row--total">
                            <span>Total</span>
                            <span>${{ number_format((float) $total, 2) }}</span>
                        </div>

                        <button type="submit" class="f-btn f-btn--primary f-btn--full" style="margin-top: 1.5rem;">
                            Place Order
                        </button>
                    </aside>
                </div>
            </form>
        </div>
    </section>
@endsection

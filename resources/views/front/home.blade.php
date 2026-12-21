@extends('layouts.home')

@section('title', $title ?? 'Furni — Modern Scandinavian Furniture & Objects')
@section('description', $message ?? 'Quiet forms, enduring natural materials, and Scandinavian furniture crafted to live with.')

@section('content')
    {{-- 1. Hero Section --}}
    <section class="f-hero">
        <div class="f-container">
            <div class="f-hero__grid">
                <div class="f-hero__copy">
                    <h1 class="f-hero__title">
                        Quiet forms for <em>calm, lasting</em> interiors.
                    </h1>
                    <p class="f-hero__desc">
                        Architectural Scandinavian furniture shaped from solid European oak, American walnut, Roman travertine, and undyed natural linen. Built to age with warmth rather than replace.
                    </p>
                    <div class="f-hero__actions">
                        <a href="{{ route('front.products.index') }}" class="f-btn f-btn--primary">
                            Shop Collection
                        </a>
                        <a href="#categories" class="f-btn f-btn--outline">
                            Explore Rooms
                        </a>
                    </div>
                    <div class="f-hero__notes">
                        <div>
                            <div class="f-hero__note-title">FSC Timber</div>
                            <div class="f-hero__note-text">European white oak, ash &amp; solid walnut</div>
                        </div>
                        <div>
                            <div class="f-hero__note-title">30-Day Trial</div>
                            <div class="f-hero__note-text">Experience each piece in your own light</div>
                        </div>
                        <div>
                            <div class="f-hero__note-title">10-Year Frame</div>
                            <div class="f-hero__note-text">Traditional joinery built for generations</div>
                        </div>
                    </div>
                </div>

                <div class="f-hero__media">
                    <img src="{{ asset('images/editorial/hero-living-room.jpg') }}"
                         alt="Sunlit Scandinavian living room featuring a warm ivory bouclé sofa and Roman travertine coffee table"
                         class="f-hero__img"
                         fetchpriority="high">
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Featured Categories --}}
    <section class="f-section f-section--surface" id="categories">
        <div class="f-container">
            <div class="f-section-head">
                <div>
                    <h2 class="f-section-head__title">Shop by Room &amp; Category</h2>
                    <p class="f-section-head__sub">
                        Seven cohesive categories proportioned to work effortlessly together across quiet modern homes.
                    </p>
                </div>
                <a href="{{ route('front.products.index') }}" class="f-link-arrow">
                    View Full Catalogue
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
            </div>

            <div class="f-cat-grid">
                @foreach($categories->take(7) as $cat)
                    <a class="f-cat-card" href="{{ route('front.category', $cat->id) }}">
                        <div class="f-cat-card__media">
                            <img src="{{ $cat->image_url }}"
                                 alt="{{ $cat->title }}"
                                 class="f-cat-card__img"
                                 loading="lazy">
                        </div>
                        <div class="f-cat-card__meta">
                            <span class="f-cat-card__title">{{ $cat->title }}</span>
                            <span class="f-cat-card__count">{{ $cat->products_count ?? $cat->products()->count() }} pieces</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. Best-Selling Products --}}
    <section class="f-section">
        <div class="f-container">
            <div class="f-section-head">
                <div>
                    <h2 class="f-section-head__title">Signature Best Sellers</h2>
                    <p class="f-section-head__sub">
                        The foundational seating and dining silhouettes most frequently chosen for homes and architectural studios.
                    </p>
                </div>
                <a href="{{ route('front.products.index') }}" class="f-link-arrow">
                    Shop All Furniture
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
            </div>

            <div class="f-product-grid">
                @foreach($bestSellers as $product)
                    @include('front.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Promotional Editorial Banner --}}
    <section class="f-banner" aria-label="Seasonal dining and living offer">
        <div class="f-banner__content">
            <h2 class="f-banner__title">The Autumn Edit &mdash; Up to 20% Off Selected Pieces</h2>
            <p class="f-banner__desc">
                Warm walnut dining tables, hand-knotted undyed wool rugs, and diffused rice paper lighting gathered for shorter days and slower evenings around the table.
            </p>
            <div class="f-banner__actions">
                <a href="{{ route('front.products.index', ['sale' => 1]) }}" class="f-btn f-btn--light">
                    Shop Seasonal Offers
                </a>
                <a href="{{ route('front.products.index') }}" class="f-btn f-btn--light-outline">
                    Browse Catalogue
                </a>
            </div>
        </div>
        <div class="f-banner__media">
            <img src="{{ asset('images/editorial/promo-autumn-collection.jpg') }}"
                 alt="Moody Nordic dining room with solid American walnut dining table and linen pendant lamp"
                 class="f-banner__img"
                 loading="lazy">
        </div>
    </section>

    {{-- 5. New Arrivals --}}
    <section class="f-section f-section--surface">
        <div class="f-container">
            <div class="f-section-head">
                <div>
                    <h2 class="f-section-head__title">New Arrivals</h2>
                    <p class="f-section-head__sub">
                        Recently introduced storage, natural textiles, and sculpted objects from our latest workshop release.
                    </p>
                </div>
                <a href="{{ route('front.products.index', ['sort' => 'newest']) }}" class="f-link-arrow">
                    Explore Newest
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
            </div>

            <div class="f-product-grid">
                @foreach($newArrivals as $product)
                    @include('front.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. Curated Furniture Collection --}}
    <section class="f-section f-section--linen" id="collections">
        <div class="f-container">
            <div class="f-split">
                <div class="f-split__sticky">
                    <div class="f-split__media">
                        <img src="{{ asset('images/editorial/curated-sanctuary.jpg') }}"
                             alt="Serene Nordic bedroom interior with solid oak platform bed and rice paper lantern"
                             class="f-split__img"
                             loading="lazy">
                    </div>
                </div>

                <div>
                    <h2 class="f-split__title">The Quiet Sanctuary Edit</h2>
                    <p class="f-split__desc">
                        A room feels restful when every surface shares the same quiet temperature. Pair oiled pale timber with translucent stone lighting, slatted storage, and tactile ceramic vessels that absorb rather than bounce the afternoon light.
                    </p>

                    <div class="f-product-grid f-product-grid--2" style="margin-top: 2.25rem;">
                        @foreach($curatedCollection as $product)
                            @include('front.partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 7. Brand Story --}}
    <section class="f-section f-section--surface" id="story">
        <div class="f-container">
            <div class="f-split f-split--center">
                <div>
                    <h2 class="f-split__title">Made Slowly, Built to Stay</h2>
                    <p class="f-split__desc">
                        Furni began with a straightforward conviction: everyday furniture should earn its floor space for decades. We collaborate with small timber and textile workshops to strip away excess ornament, letting honest wood grain, tactile weave, and balanced proportion define the room.
                    </p>

                    <div class="f-pillars">
                        <div>
                            <div class="f-pillar__title">Honest Solid Materials</div>
                            <p class="f-pillar__desc">Quarter-sawn white oak, kiln-dried walnut, unfilled Roman travertine, and heavyweight Belgian flax linen.</p>
                        </div>
                        <div>
                            <div class="f-pillar__title">Repairable Joinery</div>
                            <p class="f-pillar__desc">Traditional mortise-and-tenon assembly and removable slipcovers ensure pieces can be refinished rather than discarded.</p>
                        </div>
                        <div>
                            <div class="f-pillar__title">Zero-VOC Finishes</div>
                            <p class="f-pillar__desc">Every surface is sealed with plant-based hardwax oil that protects against daily wear while preserving raw matte texture.</p>
                        </div>
                    </div>

                    <div style="margin-top: 2rem;">
                        <a href="{{ route('front.products.index') }}" class="f-btn f-btn--outline">Explore the Workshop Collection</a>
                    </div>
                </div>

                <div class="f-split__media">
                    <img src="{{ asset('images/editorial/story-craftsmanship.jpg') }}"
                         alt="Close-up of solid European white oak mortise-and-tenon joinery and woven oatmeal linen on a sunlit workbench"
                         class="f-split__img"
                         loading="lazy">
                </div>
            </div>
        </div>
    </section>

    {{-- 8. Newsletter Subscription --}}
    <section class="f-section f-section--linen" id="newsletter">
        <div class="f-container">
            <div class="f-newsletter">
                <div>
                    <h2 class="f-newsletter__title">Notes From the Studio</h2>
                    <p class="f-newsletter__desc">
                        Receive occasional dispatches when new furniture editions leave the workshop, plus seasonal archive releases and interior care notes.
                    </p>
                </div>

                <div>
                    <form action="{{ route('front.newsletter.subscribe') }}" method="POST" class="f-newsletter__form">
                        @csrf
                        <label for="newsletter-email" class="sr-only">Email address</label>
                        <input id="newsletter-email"
                               type="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               placeholder="Your email address"
                               class="f-input f-newsletter__input">
                        <button type="submit" class="f-btn f-btn--primary">Subscribe</button>
                    </form>

                    @error('email')
                        <p class="f-field-error" role="alert">{{ $message }}</p>
                    @enderror

                    @if(session('newsletter_success'))
                        <p class="f-field-success" role="status">{{ session('newsletter_success') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

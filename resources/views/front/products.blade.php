@extends('layouts.home')

@php
    $activeCategory = $category ?? null;
    $activeSearch = $search ?? '';
    $activeSort = $sort ?? 'featured';
    $activeSale = $onlySale ?? false;
    $allCategories = $categories ?? $headerCategories;
    $totalCount = method_exists($products, 'total') ? $products->total() : $products->count();
@endphp

@section('title', $activeCategory ? $activeCategory->title.' — Furni' : 'Shop All Furniture — Furni')
@section('description', $activeCategory?->description ?? 'Browse modern Scandinavian sofas, chairs, dining tables, beds, lighting, storage, and decorative objects.')

@section('content')
    <section class="f-catalog-head">
        <div class="f-container">
            <nav class="f-breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('front.home') }}">Home</a>
                <span aria-hidden="true">/</span>
                @if($activeCategory)
                    <a href="{{ route('front.products.index') }}">Shop All</a>
                    <span aria-hidden="true">/</span>
                    <span>{{ $activeCategory->title }}</span>
                @else
                    <span>Shop All</span>
                @endif
            </nav>

            <h1 class="f-catalog-head__title">
                @if($activeCategory)
                    {{ $activeCategory->title }}
                @elseif($activeSale)
                    Seasonal Offers
                @elseif($activeSearch !== '')
                    Search: “{{ $activeSearch }}”
                @else
                    All Furniture &amp; Objects
                @endif
            </h1>
            <p class="f-catalog-head__desc">
                @if($activeCategory && $activeCategory->description)
                    {{ $activeCategory->description }}
                @elseif($activeSale)
                    Limited seasonal reductions across selected seating, lighting, tables, and hand-knotted wool textiles.
                @else
                    Every piece in our collection is crafted from enduring natural materials and proportioned for calm modern living.
                @endif
            </p>
        </div>
    </section>

    <section class="f-page-section" style="padding-top: 0;">
        <div class="f-container">
            <div class="f-toolbar">
                <div class="f-pills" role="navigation" aria-label="Filter by category">
                    <a href="{{ route('front.products.index', array_filter(['search' => $activeSearch ?: null, 'sort' => $activeSort !== 'featured' ? $activeSort : null])) }}"
                       class="f-pill {{ ! $activeCategory && ! $activeSale ? 'is-active' : '' }}">
                        All
                    </a>
                    @foreach($allCategories as $catPill)
                        <a href="{{ route('front.category', array_merge(['category' => $catPill->id], array_filter(['search' => $activeSearch ?: null, 'sort' => $activeSort !== 'featured' ? $activeSort : null]))) }}"
                           class="f-pill {{ $activeCategory && $activeCategory->id === $catPill->id ? 'is-active' : '' }}">
                            <span>{{ $catPill->title }}</span>
                            @if(isset($catPill->products_count))
                                <span class="f-pill__count">{{ $catPill->products_count }}</span>
                            @endif
                        </a>
                    @endforeach
                    <a href="{{ route('front.products.index', array_filter(['sale' => 1, 'search' => $activeSearch ?: null, 'sort' => $activeSort !== 'featured' ? $activeSort : null])) }}"
                       class="f-pill {{ $activeSale ? 'is-active' : '' }}">
                        On Sale
                    </a>
                </div>

                <div class="f-toolbar__controls">
                    <form action="{{ $activeCategory ? route('front.category', $activeCategory->id) : route('front.products.index') }}"
                          method="GET"
                          class="f-toolbar__search">
                        @if($activeSale)
                            <input type="hidden" name="sale" value="1">
                        @endif
                        @if($activeSort !== 'featured')
                            <input type="hidden" name="sort" value="{{ $activeSort }}">
                        @endif
                        <label for="catalog-search" class="sr-only">Search catalogue</label>
                        <input id="catalog-search"
                               type="search"
                               name="search"
                               value="{{ $activeSearch }}"
                               placeholder="Search pieces, wood, material..."
                               class="f-input"
                               style="padding: 0.58rem 0.9rem;">
                        <button type="submit" class="f-btn f-btn--outline" style="padding: 0.58rem 1.2rem;">Search</button>
                    </form>

                    <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;">
                        <span class="f-result-count">{{ $totalCount }} {{ Str::plural('piece', $totalCount) }}</span>

                        <form action="{{ $activeCategory ? route('front.category', $activeCategory->id) : route('front.products.index') }}"
                              method="GET"
                              class="f-toolbar__sort">
                            @if($activeSearch !== '')
                                <input type="hidden" name="search" value="{{ $activeSearch }}">
                            @endif
                            @if($activeSale)
                                <input type="hidden" name="sale" value="1">
                            @endif
                            <label for="catalog-sort">Sort</label>
                            <select id="catalog-sort" name="sort" class="f-select" onchange="this.form.submit()">
                                <option value="featured" @selected($activeSort === 'featured')>Featured</option>
                                <option value="newest" @selected($activeSort === 'newest')>Newest Arrivals</option>
                                <option value="price_asc" @selected($activeSort === 'price_asc')>Price: Low to High</option>
                                <option value="price_desc" @selected($activeSort === 'price_desc')>Price: High to Low</option>
                            </select>
                        </form>
                    </div>
                </div>
            </div>

            @if($products->count())
                <div class="f-product-grid">
                    @foreach($products as $product)
                        @include('front.partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                @if(method_exists($products, 'hasPages') && $products->hasPages())
                    <nav class="f-pagination" aria-label="Pagination">
                        @if($products->onFirstPage())
                            <span class="f-page-link is-disabled">Previous</span>
                        @else
                            <a class="f-page-link" href="{{ $products->previousPageUrl() }}">Previous</a>
                        @endif

                        @foreach($products->getUrlRange(1, $products->lastPage()) as $page => $url)
                            @if($page === $products->currentPage())
                                <span class="f-page-link is-active" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="f-page-link" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if($products->hasMorePages())
                            <a class="f-page-link" href="{{ $products->nextPageUrl() }}">Next</a>
                        @else
                            <span class="f-page-link is-disabled">Next</span>
                        @endif
                    </nav>
                @endif
            @else
                <div class="f-empty">
                    <h2 class="f-empty__title">No matching pieces found</h2>
                    <p class="f-empty__desc">Try clearing your search term or switching to another room category.</p>
                    <div style="margin-top: 1.5rem;">
                        <a href="{{ route('front.products.index') }}" class="f-btn f-btn--primary">Reset Filters</a>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection

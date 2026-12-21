<div class="f-announcement">
    Complimentary white-glove delivery on orders over $750 &nbsp;&middot;&nbsp; 30-day home trial on all furniture
</div>

<header class="f-header">
    <div class="f-container f-header__inner">
        <a class="f-brand" href="{{ route('front.home') }}" aria-label="Furni Home">
            Furni<span class="f-brand__dot">.</span>
        </a>

        <nav aria-label="Primary navigation">
            <ul class="f-nav">
                <li>
                    <a class="f-nav__link"
                       href="{{ route('front.products.index') }}"
                       @if(request()->routeIs('front.products.index') && ! request()->has('sort')) aria-current="page" @endif>
                        Shop All
                    </a>
                </li>

                <li class="f-nav__item--dropdown" data-dropdown>
                    <button type="button"
                            class="f-nav__link"
                            data-dropdown-toggle
                            aria-expanded="false"
                            aria-haspopup="true">
                        Categories
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>

                    <ul class="f-dropdown" role="menu">
                        @foreach($headerCategories as $navCategory)
                            <li role="none">
                                <a class="f-dropdown__link"
                                   role="menuitem"
                                   href="{{ route('front.category', $navCategory->id) }}">
                                    <span>{{ $navCategory->title }}</span>
                                    @if(isset($navCategory->products_count))
                                        <span class="f-dropdown__count">{{ $navCategory->products_count }}</span>
                                    @endif
                                </a>
                            </li>
                            @foreach($navCategory->children as $childCategory)
                                <li role="none">
                                    <a class="f-dropdown__link f-dropdown__link--child"
                                       role="menuitem"
                                       href="{{ route('front.category', $childCategory->id) }}">
                                        {{ $childCategory->title }}
                                    </a>
                                </li>
                            @endforeach
                        @endforeach
                        <li class="f-dropdown__sep" role="separator"></li>
                        <li role="none">
                            <a class="f-dropdown__link"
                               role="menuitem"
                               href="{{ route('front.products.index', ['sale' => 1]) }}">
                                <span>Seasonal Offers</span>
                                <span class="f-dropdown__count">&rarr;</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li>
                    <a class="f-nav__link"
                       href="{{ route('front.products.index', ['sort' => 'newest']) }}"
                       @if(request()->query('sort') === 'newest') aria-current="page" @endif>
                        New Arrivals
                    </a>
                </li>

                <li>
                    <a class="f-nav__link" href="{{ route('front.home') }}#collections">
                        Collections
                    </a>
                </li>

                <li>
                    <a class="f-nav__link" href="{{ route('front.home') }}#story">
                        Our Story
                    </a>
                </li>
            </ul>
        </nav>

        <div class="f-header__actions">
            <button type="button"
                    class="f-icon-btn"
                    data-search-open
                    aria-label="Search products">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-3.5-3.5"/>
                </svg>
            </button>

            @auth
                <div class="f-account" data-dropdown>
                    <button type="button"
                            class="f-icon-btn"
                            data-dropdown-toggle
                            aria-expanded="false"
                            aria-label="Account menu">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 20c1.6-3.8 5-6 8-6s6.4 2.2 8 6"/>
                        </svg>
                    </button>

                    <ul class="f-dropdown f-dropdown--right" role="menu">
                        <li class="f-dropdown__meta">
                            <div class="f-dropdown__name">{{ Auth::user()->name }}</div>
                            <div class="f-dropdown__email">{{ Auth::user()->email }}</div>
                        </li>
                        @if(Auth::user()->hasRole('admin'))
                            <li role="none">
                                <a class="f-dropdown__link" role="menuitem" href="{{ route('admin.index') }}">Admin Studio</a>
                            </li>
                        @endif
                        <li role="none">
                            <a class="f-dropdown__link" role="menuitem" href="{{ route('profile.edit') }}">My Profile</a>
                        </li>
                        <li role="none">
                            <a class="f-dropdown__link" role="menuitem" href="{{ route('cart.index') }}">Shopping Bag</a>
                        </li>
                        <li class="f-dropdown__sep" role="separator"></li>
                        <li role="none">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="f-dropdown__link f-dropdown__danger" role="menuitem">
                                    Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a class="f-auth-link" href="{{ route('login') }}">Sign In</a>
                <a class="f-auth-link" href="{{ route('register') }}">Register</a>
            @endauth

            <a class="f-icon-btn" href="{{ route('cart.index') }}" aria-label="Shopping bag">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path d="M6 8h12l1 12H5L6 8Z"/>
                    <path d="M9 8V6a3 3 0 0 1 6 0v2"/>
                </svg>
                @if(($headerCartCount ?? 0) > 0)
                    <span class="f-bag-count">{{ $headerCartCount }}</span>
                @endif
            </a>

            <button type="button"
                    class="f-icon-btn f-mobile-toggle"
                    data-drawer-open
                    aria-label="Open menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>
    </div>
</header>

<div class="f-backdrop" data-backdrop></div>

<div class="f-search-bar" data-search-bar role="dialog" aria-label="Search Furni catalog">
    <div class="f-container">
        <form class="f-search-bar__form" action="{{ route('front.products.index') }}" method="GET">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="m20 20-3.5-3.5"/>
            </svg>
            <label for="header-search-input" class="sr-only">Search furniture</label>
            <input id="header-search-input"
                   type="search"
                   name="search"
                   value="{{ request('search') }}"
                   class="f-search-bar__input"
                   data-search-input
                   placeholder="Search sofas, oak chairs, travertine tables, lighting...">
            <button type="submit" class="f-btn f-btn--primary">Search</button>
            <button type="button" class="f-icon-btn" data-search-close aria-label="Close search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </form>
    </div>
</div>

<aside class="f-drawer" data-drawer aria-label="Mobile navigation">
    <div class="f-drawer__head">
        <a class="f-brand" href="{{ route('front.home') }}">Furni<span class="f-brand__dot">.</span></a>
        <button type="button" class="f-icon-btn" data-drawer-close aria-label="Close menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <ul class="f-drawer__list">
        <li><a class="f-drawer__link" href="{{ route('front.home') }}">Home</a></li>
        <li><a class="f-drawer__link" href="{{ route('front.products.index') }}">Shop All</a></li>
        <li><a class="f-drawer__link" href="{{ route('front.products.index', ['sort' => 'newest']) }}">New Arrivals</a></li>
        <li><a class="f-drawer__link" href="{{ route('front.home') }}#collections">Collections</a></li>
        <li><a class="f-drawer__link" href="{{ route('front.home') }}#story">Our Story</a></li>
    </ul>

    <div>
        <div class="f-footer__heading" style="color: var(--ink-muted); margin-bottom: 0.75rem;">Shop by Room</div>
        <ul class="f-drawer__sublist">
            @foreach($headerCategories as $mobileCategory)
                <li>
                    <a class="f-drawer__sublink" href="{{ route('front.category', $mobileCategory->id) }}">
                        {{ $mobileCategory->title }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div style="margin-top: auto; padding-top: 1.5rem; border-top: 1px solid var(--border-hairline); display: grid; gap: 0.75rem;">
        @auth
            <a class="f-btn f-btn--outline f-btn--full" href="{{ route('profile.edit') }}">My Profile</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="f-btn f-btn--primary f-btn--full">Sign Out</button>
            </form>
        @else
            <a class="f-btn f-btn--primary f-btn--full" href="{{ route('login') }}">Sign In</a>
            <a class="f-btn f-btn--outline f-btn--full" href="{{ route('register') }}">Create Account</a>
        @endauth
    </div>
</aside>

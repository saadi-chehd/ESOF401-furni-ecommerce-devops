<footer class="f-footer">
    <div class="f-container">
        <div class="f-footer__grid">
            <div>
                <a class="f-footer__brand" href="{{ route('front.home') }}">Furni<span class="f-brand__dot">.</span></a>
                <p class="f-footer__about">
                    Architectural Scandinavian furniture and everyday objects built from FSC-certified European oak, American walnut, Roman travertine, and undyed natural textiles.
                </p>
            </div>

            <div>
                <div class="f-footer__heading">Collections</div>
                <ul class="f-footer__list">
                    <li><a class="f-footer__link" href="{{ route('front.products.index') }}">Shop All Furniture</a></li>
                    <li><a class="f-footer__link" href="{{ route('front.products.index', ['sort' => 'newest']) }}">New Arrivals</a></li>
                    <li><a class="f-footer__link" href="{{ route('front.products.index', ['sale' => 1]) }}">Seasonal Offers</a></li>
                    @foreach($headerCategories->take(4) as $footCat)
                        <li><a class="f-footer__link" href="{{ route('front.category', $footCat->id) }}">{{ $footCat->title }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <div class="f-footer__heading">Studio</div>
                <ul class="f-footer__list">
                    <li><a class="f-footer__link" href="{{ route('front.home') }}#story">Our Story &amp; Craft</a></li>
                    <li><a class="f-footer__link" href="{{ route('front.home') }}#collections">Curated Sanctuary</a></li>
                    <li><a class="f-footer__link" href="{{ route('front.home') }}#newsletter">Journal Newsletter</a></li>
                    <li><a class="f-footer__link" href="{{ route('cart.index') }}">Shopping Bag</a></li>
                </ul>
            </div>

            <div>
                <div class="f-footer__heading">Account &amp; Care</div>
                <ul class="f-footer__list">
                    @auth
                        <li><a class="f-footer__link" href="{{ route('profile.edit') }}">My Profile</a></li>
                        @if(Auth::user()->hasRole('admin'))
                            <li><a class="f-footer__link" href="{{ route('admin.index') }}">Admin Studio</a></li>
                        @endif
                    @else
                        <li><a class="f-footer__link" href="{{ route('login') }}">Sign In</a></li>
                        <li><a class="f-footer__link" href="{{ route('register') }}">Create Account</a></li>
                    @endauth
                    <li><a class="f-footer__link" href="{{ route('front.products.index') }}">Delivery &amp; 30-Day Trial</a></li>
                    <li><a class="f-footer__link" href="{{ route('front.home') }}#story">Material Care Guide</a></li>
                </ul>
            </div>
        </div>

        <div class="f-footer__bottom">
            <span>&copy; {{ date('Y') }} Furni. All rights reserved.</span>
            <span>Thoughtfully designed furniture for calm, lasting interiors.</span>
        </div>
    </div>
</footer>

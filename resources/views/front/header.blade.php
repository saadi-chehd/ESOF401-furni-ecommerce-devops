<nav class="custom-navbar navbar navbar navbar-expand-md navbar-dark bg-dark" arial-label="Furni navigation bar">

    <div class="container">
        <a class="navbar-brand" href="index.html">Furni<span>.</span></a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarsFurni" aria-controls="navbarsFurni" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarsFurni">
            <ul class="custom-navbar-nav navbar-nav ms-auto mb-2 mb-md-0">
                <style>
                    .dropdown-menu {
                        min-width: 250px;
                        background: #112b21;
                        border: none;
                        border-radius: 12px;
                        box-shadow: 0 10px 25px rgba(0,0,0,.12);
                    }

                    .dropdown-item {
                        color: #333 !important;
                    }

                    .dropdown-item:hover {
                        background: #3b5d50;
                        color: white !important;
                    }
                </style>

                <li class="nav-item active">
                    <a class="nav-link" href="{{ route('front.home') }}">
                        Home
                    </a>
                </li>

                <li class="nav-item dropdown">

                    <a class="nav-link dropdown-toggle"
                       href="#"
                       id="categoriesDropdown"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">
                        Categories
                    </a>

                    <ul class="dropdown-menu">

                        @foreach($headerCategories as $category)

                            <li>
                                <a class="px-3 py-2 fw-bold dropdown-item"
                                      href="{{ route('front.category', $category->id) }}">
                                    {{ $category->title }}
                                </a>
                            </li>

                            @foreach($category->children as $child)

                                <li>
                                    <a class="dropdown-item ps-4 text-dark" href="{{ route('front.category', $child->id)}} }}">
                                        └ {{ $child->title }}
                                    </a>
                                </li>

                            @endforeach

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                        @endforeach

                    </ul>

                </li>

                <li>
                    <a class="nav-link" href="#">About Us</a>
                </li>

                <li>
                    <a class="nav-link" href="#">Services</a>
                </li>

                <li>
                    <a class="nav-link" href="#">Blog</a>
                </li>

                <li>
                    <a class="nav-link" href="#">Contact Us</a>
                </li>
            </ul>

            <ul class="custom-navbar-cta navbar-nav mb-2 mb-md-0 ms-5">
                <li><a class="nav-link" href="#"><img src="{{asset('assets')}}/images/user.svg"></a></li>
                <li><a class="nav-link" href="{{route('cart.index')}}"><img src="{{asset('assets')}}/images/cart.svg"></a></li>
            </ul>
        </div>
    </div>

</nav>

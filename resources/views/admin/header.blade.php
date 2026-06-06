<!--begin::Header-->
<nav class="app-header navbar navbar-expand"
     style="background:#3f5f45;">

    <div class="container-fluid">

        <!-- Left Side -->
        <ul class="navbar-nav">

            <li class="nav-item">
                <a class="nav-link text-white"
                   data-lte-toggle="sidebar"
                   href="#"
                   role="button">
                    <i class="bi bi-list"></i>
                </a>
            </li>

            <li class="nav-item d-none d-md-block">
                <a href="{{ route('front.home') }}"
                   target="_blank"
                   class="nav-link text-white">
                    Visit Website
                </a>
            </li>

        </ul>

        <!-- Right Side -->
        <ul class="navbar-nav ms-auto">

            <li class="nav-item">
                <span class="nav-link text-white">
                    <i class="bi bi-box-seam"></i>
                    {{ \App\Models\Order::count() }}
                </span>
            </li>

            <li class="nav-item">
                <span class="nav-link text-white">
                    <i class="bi bi-people"></i>
                    {{ \App\Models\User::count() }}
                </span>
            </li>

            <li class="nav-item">
                <span class="nav-link text-white">
                    <i class="bi bi-bag"></i>
                    {{ \App\Models\Product::count() }}
                </span>
            </li>

            <!-- Fullscreen -->
            <li class="nav-item">
                <a class="nav-link text-white"
                   href="#"
                   data-lte-toggle="fullscreen">

                    <i data-lte-icon="maximize"
                       class="bi bi-arrows-fullscreen"></i>

                    <i data-lte-icon="minimize"
                       class="bi bi-fullscreen-exit"
                       style="display:none"></i>

                </a>
            </li>

            <!-- User -->
            <li class="nav-item dropdown">

                <a href="#"
                   class="nav-link dropdown-toggle text-white"
                   data-bs-toggle="dropdown">

                    <i class="bi bi-person-circle me-1"></i>

                    {{ Auth::user()->name }}

                </a>

                <ul class="dropdown-menu dropdown-menu-end">

                    <li>
                        <span class="dropdown-item-text fw-bold">
                            {{ Auth::user()->email }}
                        </span>
                    </li>

                    <li>
                        <hr class="dropdown-divider">
                    </li>

                    <li>

                        <form method="POST"
                              action="{{ route('logout') }}">

                            @csrf

                            <button type="submit"
                                    class="dropdown-item text-danger">

                                <i class="bi bi-box-arrow-right me-2"></i>
                                Logout

                            </button>

                        </form>

                    </li>

                </ul>

            </li>

        </ul>

    </div>

</nav>
<!--end::Header-->

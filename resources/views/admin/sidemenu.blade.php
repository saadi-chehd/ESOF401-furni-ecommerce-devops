<!--begin::Sidebar-->
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark"
       style="background-color:#1f2f24 !important;">

    <!--begin::Sidebar Brand-->
    <div class="sidebar-brand" style="border-bottom:1px solid rgba(255,255,255,0.08);">
        <a href="{{asset('assets')}}/admin/index.html" class="brand-link">

            <img
                src="{{asset('assets')}}/admin/assets/img/AdminLTELogo.png"
                alt="AdminLTE Logo"
                class="brand-image opacity-75 shadow"
            />

            <span class="brand-text fw-light" style="color:#d9e6dd;">
                Admin Panel
            </span>

        </a>
    </div>
    <!--end::Sidebar Brand-->

    <!--begin::Sidebar Wrapper-->
    <div class="sidebar-wrapper">
        <nav class="mt-2">

            <ul class="nav sidebar-menu flex-column"
                data-lte-toggle="treeview"
                role="navigation"
                aria-label="Main navigation"
                data-accordion="false"
                id="navigation">

                <li class="nav-item menu-open">
                    <a href="{{ route('admin.index') }}" class="nav-link active"
                       style="background-color:#2f4a3a; color:#ffffff;">
                        <i class="nav-icon bi bi-speedometer"></i>
                        <p>Homepage</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{route("admin.categories.index")}}"
                       class="nav-link"
                       style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-palette"></i>
                        <p>Categories</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{route("admin.products.index")}}" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-palette"></i>
                        <p>Products</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="#" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-palette"></i>
                        <p>Reviews</p>
                    </a>
                </li>

                <li class="nav-item menu-open">
                    <a href="{{route('admin.orders.index')}}" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-box-seam-fill"></i>
                        <p>Orders <i class="nav-arrow bi bi-chevron-right"></i></p>
                    </a>

                    <ul class="nav nav-treeview">

                        <li class="nav-item">
                            <a href="{{ route('admin.orders.status','New') }}" class="nav-link" style="color:#c8d8cc;">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>New Orders</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.orders.status','Accepted') }}" class="nav-link" style="color:#c8d8cc;">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Accepted Orders</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.orders.status','OnShipping') }}" class="nav-link" style="color:#c8d8cc;">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>On Shipping Orders</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.orders.status','Completed') }}" class="nav-link" style="color:#c8d8cc;">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Completed Orders</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.orders.status','Cancelled') }}" class="nav-link" style="color:#c8d8cc;">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Cancelled Orders</p>
                            </a>
                        </li>

                    </ul>
                </li>

                <li class="nav-header" style="color:#9fb3a8;">OTHERS</li>

                <li class="nav-item">
                    <a href="#" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-question-circle-fill"></i>
                        <p>Contact Messages</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="#" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-question-circle-fill"></i>
                        <p>FAQ</p>
                    </a>
                </li>

                <li class="nav-header" style="color:#9fb3a8;">PREFERENCES</li>

                <li class="nav-item">
                    <a href="#" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-circle text-danger"></i>
                        <p>Settings</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{route("admin.users.index")}}" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-circle text-warning"></i>
                        <p>Users</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="#" class="nav-link" style="color:#d9e6dd;">
                        <i class="nav-icon bi bi-circle text-info"></i>
                        <p>Informational</p>
                    </a>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button type="submit" class="btn btn-outline-danger">
                           Logout
                        </button>
                    </form>
                </li>

            </ul>

        </nav>
    </div>
    <!--end::Sidebar Wrapper-->
</aside>
<!--end::Sidebar-->

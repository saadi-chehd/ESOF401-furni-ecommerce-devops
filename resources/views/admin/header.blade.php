<!--begin::Header-->
<nav class="app-header navbar navbar-expand" style="background:#3f5f45;">
    <!--begin::Container-->
    <div class="container-fluid">

        <!--begin::Start Navbar Links-->
        <ul class="navbar-nav">

            <li class="nav-item">
                <a class="nav-link text-white" data-lte-toggle="sidebar" href="#" role="button">
                    <i class="bi bi-list"></i>
                </a>
            </li>

            <li class="nav-item d-none d-md-block">
                <a href="{{ route('admin.index') }}" class="nav-link text-white">Home</a>
            </li>

        </ul>
        <!--end::Start Navbar Links-->

        <!--begin::End Navbar Links-->
        <ul class="navbar-nav ms-auto">

            <!-- Search -->
            <li class="nav-item">
                <a class="nav-link text-white" data-widget="navbar-search" href="#" role="button">
                    <i class="bi bi-search"></i>
                </a>
            </li>

            <!-- Messages -->
            <li class="nav-item dropdown">
                <a class="nav-link text-white" data-bs-toggle="dropdown" href="#">
                    <i class="bi bi-chat-text"></i>
                    <span class="navbar-badge badge text-bg-danger">3</span>
                </a>

                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                    <span class="dropdown-item dropdown-header">3 Messages</span>
                    <div class="dropdown-divider"></div>

                    <a href="#" class="dropdown-item">
                        <div class="d-flex">
                            <img src="{{asset('assets')}}/admin/assets/img/user1-128x128.jpg"
                                 class="img-size-50 rounded-circle me-3">

                            <div>
                                <h3 class="dropdown-item-title">Brad Diesel</h3>
                                <p class="fs-7">Call me whenever...</p>
                            </div>
                        </div>
                    </a>

                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item dropdown-footer">See All Messages</a>
                </div>
            </li>

            <!-- Notifications -->
            <li class="nav-item dropdown">
                <a class="nav-link text-white" data-bs-toggle="dropdown" href="#">
                    <i class="bi bi-bell-fill"></i>
                    <span class="navbar-badge badge text-bg-warning">15</span>
                </a>

                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                    <span class="dropdown-item dropdown-header">15 Notifications</span>
                    <div class="dropdown-divider"></div>

                    <a href="#" class="dropdown-item">
                        <i class="bi bi-envelope me-2"></i> 4 new messages
                    </a>

                    <div class="dropdown-divider"></div>

                    <a href="#" class="dropdown-item dropdown-footer">See All</a>
                </div>
            </li>

            <!-- Fullscreen -->
            <li class="nav-item">
                <a class="nav-link text-white" href="#" data-lte-toggle="fullscreen">
                    <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                    <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display:none"></i>
                </a>
            </li>

            <!-- User Menu -->
            <li class="nav-item dropdown user-menu">

                <a href="#" class="nav-link dropdown-toggle text-white" data-bs-toggle="dropdown">
                    <img src="{{asset('assets')}}/admin/assets/img/user2-160x160.jpg"
                         class="user-image rounded-circle shadow"
                         alt="User Image">
                    <span class="d-none d-md-inline">Admin</span>
                </a>

                <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">

                    <li class="user-header" style="background:#4f6f52; color:white;">
                        <img src="{{asset('assets')}}/admin/assets/img/user2-160x160.jpg"
                             class="rounded-circle shadow">

                        <p>
                            Admin Panel
                            <small>Logged in</small>
                        </p>
                    </li>

                    <li class="user-footer">
                        <a href="#" class="btn btn-outline-secondary btn-sm">Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button type="submit" class="btn btn-outline-danger float-end">
                                Logout
                            </button>
                        </form>

                    </li>

                </ul>
            </li>

        </ul>
        <!--end::End Navbar Links-->

    </div>
    <!--end::Container-->
</nav>
<!--end::Header-->

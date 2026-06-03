<!doctype html>
<html lang="en">
<head>

    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />

    <title>@yield('title', 'Admin Panel')</title>

    <!-- AdminLTE -->
    <link rel="stylesheet" href="{{asset('assets')}}/admin/css/adminlte.css" />

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- OverlayScrollbars -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css">

    <!-- THEME STYLE -->
    <style>
        :root {
            --main-green: #4F6F52;
            --secondary-green: #739072;
            --soft-bg: #F5F5F0;
            --accent: #D2E3C8;
        }

        body {
            background-color: var(--soft-bg) !important;
        }

        /* SIDEBAR */
        .main-sidebar {
            background-color: var(--main-green) !important;
        }

        .nav-sidebar .nav-link {
            color: white !important;
        }

        .nav-sidebar .nav-link:hover {
            background-color: var(--secondary-green) !important;
            color: white !important;
        }

        /* TOP NAVBAR */
        .main-header.navbar {
            background-color: var(--secondary-green) !important;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        /* CONTENT AREA */
        .content-wrapper {
            background-color: var(--soft-bg);
            padding: 15px;
        }

        /* BUTTONS */
        .btn-primary {
            background-color: var(--main-green) !important;
            border: none !important;
        }

        .btn-primary:hover {
            background-color: #3e5a43 !important;
        }

        /* CARDS */
        .card {
            border-radius: 12px;
        }

        /* SUCCESS ALERT */
        .alert-success {
            background-color: var(--accent) !important;
            border: none;
            color: #2d3a2f;
        }
    </style>

    @yield('head')

</head>

<body class="layout-fixed sidebar-expand-lg">

<div class="app-wrapper">

    {{-- HEADER --}}
    @include('admin.header')

    {{-- SIDEBAR --}}
    @include('admin.sidemenu')

    {{-- CONTENT --}}
    <div class="content-wrapper">

        @if(session('success'))
            <div class="container-fluid mt-3">
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        @yield('content')

    </div>

    {{-- FOOTER --}}
    @include('admin.footer')

</div>

<!-- SCRIPTS -->
<script src="{{asset('assets')}}/admin/js/adminlte.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/browser/overlayscrollbars.browser.es6.min.js"></script>

<script>
    const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';

    document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);

        if (sidebarWrapper && OverlayScrollbarsGlobal?.OverlayScrollbars) {
            OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                scrollbars: {
                    theme: 'os-theme-light',
                    autoHide: 'leave',
                    clickScroll: true,
                },
            });
        }
    });
</script>

</body>
</html>

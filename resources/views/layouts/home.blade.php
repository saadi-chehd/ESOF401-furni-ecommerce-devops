<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'Furni — Modern Scandinavian furniture and architectural objects crafted from solid oak, walnut, travertine, and natural linen.')">
    <meta name="keywords" content="@yield('keywords', 'Scandinavian furniture, solid oak, modern living room, dining table, lighting, minimalist decor')">
    <title>@yield('title', 'Furni — Modern Scandinavian Furniture & Objects')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baskervville:ital@0;1&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/furni.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @section('header')
        @include('front.header')
    @show

    @if(session('success'))
        <div class="f-container f-flash-wrap">
            <div class="f-flash f-flash--success" role="status">
                <span>{{ session('success') }}</span>
                <button type="button" class="f-flash__close" data-flash-close aria-label="Dismiss notification">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="f-container f-flash-wrap">
            <div class="f-flash f-flash--error" role="alert">
                <span>{{ session('error') }}</span>
                <button type="button" class="f-flash__close" data-flash-close aria-label="Dismiss notification">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    @section('footer')
        @include('front.footer')
    @show

    <script src="{{ asset('assets/js/furni.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

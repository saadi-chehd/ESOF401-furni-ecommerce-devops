<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Furni') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baskervville:ital@0;1&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="{{ asset('assets/css/furni.css') }}" rel="stylesheet">
</head>
<body>
    <div class="f-auth">
        <div class="f-auth__media">
            <img src="{{ asset('images/editorial/auth-interior.jpg') }}"
                 alt="Sunlit Scandinavian entryway with natural oak console and stoneware vase">
            <div class="f-auth__caption">
                <h2>Objects made to live with.</h2>
                <p>Save your bag, track studio orders, and manage your Furni account.</p>
            </div>
        </div>

        <div class="f-auth__panel">
            <div class="f-auth__inner">
                <a href="{{ route('front.home') }}" class="f-auth__brand">
                    Furni<span class="f-brand__dot">.</span>
                </a>

                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="author" content="Untree.co">
    <link rel="shortcut icon" href="favicon.png">
    <title>@yield('title')</title>
    <title>@yield('keywords')</title>
    <title>@yield('description')</title>
    @section('head')

        <link href="{{asset('assets')}}/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
        <link href="{{asset('assets')}}/css/tiny-slider.css" rel="stylesheet">
        <link href="{{asset('assets')}}/css/style.css" rel="stylesheet">
    @show
</head>
<body>
@if(session('success'))
    <div class="container mt-4">
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    </div>
@endif
@section('header')
    @include('front.header')
@show
@yield('slider')

@yield('content')

@section('footer')
    @include('front.footer')
@show
<script src="{{asset('assets')}}/js/bootstrap.bundle.min.js"></script>
<script src="{{asset('assets')}}/js/tiny-slider.js"></script>
<script src="{{asset('assets')}}/js/custom.js"></script>
</body>
</html>

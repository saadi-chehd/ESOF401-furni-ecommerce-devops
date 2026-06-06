<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="font-sans antialiased">

    <div class="min-h-screen flex items-center justify-center"
         style="
        background:#eff2f1;
        overflow:hidden;
     ">

        ```
        <!-- Decorative Circles -->
        <div style="
    position:absolute;
    width:500px;
    height:500px;
    background:rgba(59,93,80,.08);
    border-radius:50%;
    top:-200px;
    left:-150px;
"></div>

        <div style="
    position:absolute;
    width:400px;
    height:400px;
    background:rgba(59,93,80,.05);
    border-radius:50%;
    bottom:-150px;
    right:-100px;
"></div>

        <div class="container mx-auto px-4">

            <div class="row flex items-center justify-center">

                <!-- Left Side -->
                <div class="hidden lg:block w-1/2 text-center">

                    <h1
                        style="
                font-size:60px;
                font-weight:700;
                color:#3b5d50;
                line-height:1.1;
                "
                    >
                        Furni Admin
                    </h1>

                    <p
                        style="
                color:#6a6a6a;
                font-size:18px;
                margin-top:15px;
                "
                    >
                        Furniture Management Dashboard
                    </p>

                    <img
                        src="{{asset('assets')}}/images/couch.png"
                        class="mx-auto mt-8"
                        style="
                    max-width:650px;
                    filter:drop-shadow(0 20px 30px rgba(0,0,0,.15));
                "
                    >

                </div>

                <!-- Right Side -->
                <div class="w-full lg:w-1/3">

                    <div
                        style="
                    background:white;
                    padding:40px;
                    border-radius:25px;
                    box-shadow:0 20px 50px rgba(0,0,0,.08);
                "
                    >

                        <div class="text-center mb-6">

                            <h2
                                style="
                        color:#3b5d50;
                        font-size:32px;
                        font-weight:700;
                        "
                            >
                                Welcome Back
                            </h2>

                            <p style="color:#777;">
                                Sign in to continue
                            </p>

                        </div>

                        {{ $slot }}

                    </div>

                </div>

            </div>

        </div>
        ```

    </div>

    </body>


</html>

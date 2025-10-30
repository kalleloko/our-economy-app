<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <!-- Scripts -->
    <script id="ekon-app-data">
        window.app = {!! json_encode([
            'csrfToken' => csrf_token(),
            'url' => url('/'),
            'apiBase' => url('/api/'),
        ]) !!};
        @if(session()->has('open-modal'))
            window.preOpenModal = @json( session('open-modal') );
        @endif
    </script>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div id="app">
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">
                    {{ config('app.name', 'Laravel') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">

                    </ul>

                    @include('layouts.navbar-right')

                </div>
            </div>
        </nav>

        <main class="pt-4 pb-5">
            <div class="container">
                <div class="row justify-content-center">
                    @if ($errors->any() && !session()->has('open-modal'))
                        <div class="alert alert-danger">
                            <ul class="list-unstyled">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($success ?? false)
                        <div class="alert alert-success">
                            <p>{{ $success }}</p>
                        </div>
                    @endif
                </div>
            </div>
            @yield('content')
        </main>
    </div>
    @include('layouts.footer')
    @include('layouts.modal')
    @livewireScripts
</body>
</html>

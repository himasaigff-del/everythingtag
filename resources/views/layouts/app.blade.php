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
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="antialiased">
    <div id="app" class="min-h-screen flex flex-col">
    <header class="sticky-top bg-white shadow-sm">
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">
                    {{ config('app.name', 'Laravel') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <!--@if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif-->

                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">
                        @auth
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('blogs.index') }}">Blogs</a>
                            </li>
                        @endauth
                    </ul>

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                  <!--  Added Profile Image beside Username -->
                                    <img src="{{ Auth::user()->profile_image_url }}"
                                        alt="Profile"
                                        class="rounded-circle me-2"
                                        style="width:32px; height:32px; object-fit:cover;">

                                    <span>{{ Auth::user()->name }}</span>    
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    {{ __('Update Profile') }}
                                    </a>
                                    @role('admin')
                                        <a class="nav-link" href="{{ route('admin.users.index') }}">Manage Users</a>
                                    @endrole
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>
                                    

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                    @can('viewAny', App\Models\User::class) {{-- if using policies --}}
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('admin.users.index') }}">Manage Users</a>
                        </li>
                    @endcan

                    @role('Admin')
                        <div class="mt-3">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-primary">Manage Users</a>
                        </div>
                    @endrole


                </div>
            </div>
        </nav>
        </header>
        <main class="py-4">
            @yield('content')
        </main>
        

        <footer class="w-full border-t text-center py-4 text-sm text-gray-600">
            <hr>    
            <div class="max-w-screen-lg mx-auto px-4">
                By registering, you agree to our
                <a href="https://www.globalfastfit.com/terms" target="_blank" rel="noopener" class="underline hover:text-gray-800">Terms and Conditions</a>
                and
                <a href="https://www.globalfastfit.com/privacy-policy" target="_blank" rel="noopener" class="underline hover:text-gray-800">Privacy Policy</a>.
            </div>
        </footer>


    </div>
    @stack('scripts')

</body>
</html>

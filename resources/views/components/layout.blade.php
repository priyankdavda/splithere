@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4f46e5">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <script>
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('theme'); } catch (e) {}
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    @vite(['resources/js/app.js'])
</head>
<body>
<nav class="navbar app-nav sticky-top mb-4 d-print-none">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 mb-0" href="{{ route('groups.index') }}">
            <span class="brand-mark">S</span>{{ config('app.name') }}
        </a>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="theme-toggle" aria-label="Switch between light and dark mode" title="Light / dark">
                <span class="theme-icon-light">☀️</span><span class="theme-icon-dark">🌙</span>
            </button>
            @auth
                <a class="btn btn-sm btn-primary d-none d-sm-inline-flex" href="{{ route('groups.create') }}">+ New group</a>
                <x-notification-bell />
                <div class="dropdown">
                    <button class="btn btn-sm p-0 border-0 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        <x-avatar :name="auth()->user()->name" :user="auth()->user()" :size="34" />
                        <span class="small fw-semibold d-none d-md-inline">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->email }}</span></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}">My profile</a></li>
                        <li><a class="dropdown-item d-sm-none" href="{{ route('groups.create') }}">+ New group</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button class="dropdown-item text-danger">Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a class="btn btn-sm btn-outline-primary" href="{{ route('login') }}">Log in</a>
                <a class="btn btn-sm btn-primary" href="{{ route('register') }}">Register</a>
            @endauth
        </div>
    </div>
</nav>
<main class="container pb-5">
    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{ $slot }}
</main>
<footer class="text-center text-muted small pb-4 d-print-none">{{ config('app.name') }} · split bills, not friendships</footer>
</body>
</html>

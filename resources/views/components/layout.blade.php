@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070a14">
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
<body class="{{ auth()->check() ? 'has-rail' : '' }}">
<div class="ambient" aria-hidden="true"></div>
@auth
<aside class="rail d-print-none" aria-label="Main">
    <a class="rail-brand" href="{{ route('groups.index') }}" aria-label="{{ config('app.name') }}"><span class="brand-mark">S</span></a>
    <nav class="rail-links">
        <a class="rail-link {{ request()->routeIs('groups.*') && ! request()->routeIs('groups.create') ? 'is-active' : '' }}" href="{{ route('groups.index') }}" title="Groups" aria-label="Groups">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>
            <span class="rail-text">Groups</span>
        </a>
        <a class="rail-link {{ request()->routeIs('groups.create') ? 'is-active' : '' }}" href="{{ route('groups.create') }}" title="New group" aria-label="New group">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><path d="M12 8v8M8 12h8"/></svg>
            <span class="rail-text">New</span>
        </a>
        <a class="rail-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}" href="{{ route('notifications.index') }}" title="Notifications" aria-label="Notifications">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 1112 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9z"/><path d="M10 20a2 2 0 004 0"/></svg>
            <span class="rail-text">Alerts</span>
        </a>
        <a class="rail-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}" title="My profile" aria-label="My profile">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
            <span class="rail-text">Profile</span>
        </a>
    </nav>
    <button type="button" class="rail-link rail-theme" id="theme-toggle" aria-label="Switch between light and dark mode" title="Light / dark">
        <span class="theme-icon-light">☀️</span><span class="theme-icon-dark">🌙</span>
        <span class="rail-text theme-icon-light">Light</span><span class="rail-text theme-icon-dark">Dark</span>
    </button>
</aside>
@endauth
<nav class="navbar app-nav sticky-top mb-4 d-print-none">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 mb-0" href="{{ route('groups.index') }}">
            <span class="brand-mark">S</span>{{ config('app.name') }}
        </a>
        <div class="d-flex align-items-center gap-2">
            @guest
                <button type="button" class="btn btn-sm btn-outline-secondary" id="theme-toggle" aria-label="Switch between light and dark mode" title="Light / dark">
                    <span class="theme-icon-light">☀️</span><span class="theme-icon-dark">🌙</span>
                </button>
            @endguest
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
        <div class="alert alert-success alert-dismissible fade show border-0 shadow flash-toast" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow flash-toast" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{ $slot }}
</main>
<footer class="text-center text-muted small pb-4 d-print-none">
    <div>{{ config('app.name') }} · split bills, not friendships</div>
    <div class="powered-by">Powered by <strong>Omvantara</strong></div>
</footer>
</body>
</html>

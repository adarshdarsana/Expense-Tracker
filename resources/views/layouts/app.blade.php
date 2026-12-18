<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Expense Tracker'))</title>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    <div id="app" class="d-flex flex-column flex-grow-1">
        <nav class="navbar navbar-expand-lg bg-body border-bottom shadow-sm sticky-top">
            <div class="container">
                <a class="navbar-brand fw-bold d-flex align-items-center gap-2 text-primary" href="{{ auth()->check() ? route('dashboard') : url('/') }}">
                    <i class="bi bi-wallet2 fs-4"></i>
                    <span>{{ config('app.name', 'Expense Tracker') }}</span>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNavbar">
                    @auth
                        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('dashboard') }}">
                                    <i class="bi bi-speedometer2 me-1"></i>Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('expenses.*') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('expenses.index') }}">
                                    <i class="bi bi-receipt-cutoff me-1"></i>Expenses
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('categories.*') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('categories.index') }}">
                                    <i class="bi bi-tags me-1"></i>Categories
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('budgets.*') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('budgets.index') }}">
                                    <i class="bi bi-pie-chart me-1"></i>Budgets
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('recurring-expenses.*') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('recurring-expenses.index') }}">
                                    <i class="bi bi-arrow-repeat me-1"></i>Recurring
                                </a>
                            </li>
                        </ul>
                    @else
                        <ul class="navbar-nav me-auto"></ul>
                    @endauth

                    <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                        @auth
                            <li class="nav-item">
                                <a href="{{ route('expenses.create') }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-plus-lg me-1"></i>Add Expense
                                </a>
                            </li>
                        @endauth

                        <li class="nav-item">
                            <button type="button" id="theme-toggle-btn" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1" title="Toggle dark mode">
                                <i id="theme-toggle-icon" class="bi bi-moon-stars-fill"></i>
                                <span id="theme-toggle-label" class="d-lg-none">Dark</span>
                            </button>
                        </li>

                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif
                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="btn btn-primary btn-sm" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle d-flex align-items-center gap-1" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-person-circle"></i>
                                    <span>{{ Auth::user()->name }}</span>
                                </a>

                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <li>
                                        <form action="{{ route('logout') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="bi bi-box-arrow-right me-1"></i>{{ __('Logout') }}
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <main class="py-4 flex-grow-1">
            <div class="container">
                <x-alert />
                @yield('content')
            </div>
        </main>

        <footer class="bg-body border-top py-3 mt-auto">
            <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center text-muted small gap-2">
                <span>&copy; {{ date('Y') }} {{ config('app.name', 'Expense Tracker') }}. Currency: INR (₹).</span>
                <span>Built with Laravel &amp; Bootstrap 5</span>
            </div>
        </footer>
    </div>

    <x-delete-modal />
</body>
</html>
